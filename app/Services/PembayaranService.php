<?php

namespace App\Services;

use App\Mail\InvoiceMail;
use App\Models\Booking;
use App\Models\Pembayaran;
use App\Models\User;
use App\Notifications\PembayaranDitolakNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Aturan pembayaran yang dipakai bersama oleh web admin dan API admin.
 * Semua pelanggaran aturan dilempar sebagai \DomainException (pesan siap tampil).
 */
class PembayaranService
{
    /** Pembayaran berstatus menunggu verifikasi (ada bukti) → lunas. */
    public function verifikasi(Pembayaran $pembayaran, ?User $oleh = null): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $oleh) {
            $locked = Pembayaran::with(['booking.user', 'booking.details.mobil', 'booking.pembayaranDp'])
                ->lockForUpdate()->findOrFail($pembayaran->id);

            if ((int) $locked->status_pembayaran !== 2 || ! $locked->foto_bukti) {
                throw new \DomainException('Pembayaran ini tidak dalam status menunggu verifikasi.');
            }
            if ((int) $locked->booking->status === Booking::STATUS_CANCELED) {
                throw new \DomainException('Booking sudah dibatalkan, pembayaran tidak dapat diverifikasi.');
            }
            if ((int) $locked->jenis === Pembayaran::JENIS_PELUNASAN && (int) $locked->booking->pembayaranDp?->status_pembayaran !== 1) {
                throw new \DomainException('Selesaikan pembayaran DP terlebih dahulu.');
            }

            return $this->selesaikanLocked($locked, null, $oleh);
        });
    }

    /** Admin menerima pembayaran langsung (mis. tunai) tanpa bukti unggahan. */
    public function tandaiLunas(Pembayaran $pembayaran, int $metode, ?User $oleh = null): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $metode, $oleh) {
            $locked = Pembayaran::with(['booking.user', 'booking.details.mobil', 'booking.pembayaranDp'])
                ->lockForUpdate()->findOrFail($pembayaran->id);
            $booking = $locked->booking;

            if ((int) $locked->status_pembayaran !== 0) {
                throw new \DomainException('Hanya pembayaran yang belum dibayar yang dapat ditandai lunas (yang sudah ada bukti: gunakan Verifikasi).');
            }
            if ((int) $booking->status === Booking::STATUS_CANCELED) {
                throw new \DomainException('Booking sudah dibatalkan.');
            }
            if ((int) $locked->jenis === Pembayaran::JENIS_PELUNASAN && (int) $booking->pembayaranDp?->status_pembayaran !== 1) {
                throw new \DomainException('Selesaikan pembayaran DP terlebih dahulu.');
            }

            return $this->selesaikanLocked($locked, $metode, $oleh);
        });
    }

    /** Kembalikan ke "belum bayar" agar pelanggan dapat mengunggah ulang. */
    public function tolak(Pembayaran $pembayaran, ?string $catatan = null, ?User $oleh = null): Pembayaran
    {
        $fotoLama = null;

        $locked = DB::transaction(function () use ($pembayaran, $catatan, $oleh, &$fotoLama) {
            $locked = Pembayaran::with(['booking.user', 'booking.details'])
                ->lockForUpdate()->findOrFail($pembayaran->id);

            if ((int) $locked->status_pembayaran !== 2) {
                throw new \DomainException('Hanya pembayaran yang menunggu verifikasi yang bisa ditolak.');
            }
            if ((int) $locked->booking->status === Booking::STATUS_CANCELED) {
                throw new \DomainException('Booking sudah dibatalkan, pembayaran tidak dapat ditolak.');
            }

            $booking = $locked->booking;

            if ((int) $locked->jenis === Pembayaran::JENIS_DP) {
                // Jatuh tempo DP diperpanjang supaya cron tidak langsung membatalkan booking yang baru ditolak.
                $awalSewa   = $booking->details->min('tanggal_sewa');
                $jatuhTempo = now()->addDay();
                if ($awalSewa) {
                    $jatuhTempo = $jatuhTempo->min(Carbon::parse($awalSewa)->subHours(2));
                }
                $jatuhTempo = $jatuhTempo->max($locked->jatuh_tempo ?? now())->max(now()->addHour());
            } else {
                // Non-DP (pelunasan/denda/deposit): beri tambahan minimal 1 hari tanpa terikat jadwal awal sewa.
                $jatuhTempo = now()->addDay()->max($locked->jatuh_tempo ?? now());
            }

            $fotoLama = $locked->foto_bukti;

            $locked->update([
                'status_pembayaran' => 0,
                'foto_bukti'        => null,
                'catatan_admin'     => $catatan,
                'dicatat_oleh'      => $oleh?->id,
                'jatuh_tempo'       => $jatuhTempo,
            ]);

            return $locked;
        });

        if ($fotoLama) {
            Storage::disk('public')->delete($fotoLama);
        }

        $locked->booking->user->notify(new PembayaranDitolakNotification($locked));

        return $locked;
    }

    /** Antrekan pengiriman invoice PDF ke pelanggan agar tidak memblokir respons HTTP. */
    public function kirimInvoice(Pembayaran $pembayaran): ?string
    {
        try {
            $booking = $pembayaran->booking;
            Mail::to($booking->user->email)->queue(new InvoiceMail($booking, $pembayaran));
        } catch (\Exception $e) {
            return $e->getMessage();
        }

        return null;
    }

    /** Tandai lunas (dipanggil di dalam transaksi dengan baris pembayaran terkunci). */
    private function selesaikanLocked(Pembayaran $pembayaran, ?int $metode, ?User $oleh): Pembayaran
    {
        $booking = $pembayaran->booking;

        $pembayaran->update([
            'status_pembayaran'  => 1,
            'metode_pembayaran'  => $metode ?? $pembayaran->metode_pembayaran,
            'tanggal_pembayaran' => $pembayaran->tanggal_pembayaran ?? now(),
            'dicatat_oleh'       => $oleh?->id,
        ]);

        if ((int) $pembayaran->jenis === Pembayaran::JENIS_DP) {
            Pembayaran::firstOrCreate(
                ['booking_id' => $booking->id, 'jenis' => Pembayaran::JENIS_PELUNASAN],
                [
                    'jumlah'            => $booking->total_harga - $pembayaran->jumlah,
                    'status_pembayaran' => 0,
                    'jatuh_tempo'       => $booking->details->max('tanggal_kembali'),
                ]
            );
        } elseif ((int) $pembayaran->jenis === Pembayaran::JENIS_DEPOSIT) {
            $booking->update(['status_deposit' => Booking::DEPOSIT_DITAHAN]);
        }

        return $pembayaran;
    }
}
