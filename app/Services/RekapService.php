<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Mobil;
use App\Models\Pembayaran;
use App\Models\Pengembalian;
use Carbon\Carbon;

/**
 * Rekap operasional bulanan. Pesanan dibatalkan tidak dihitung sebagai sewa;
 * pendapatan dihitung dari pembayaran yang benar-benar lunas pada bulan itu (dasar kas).
 */
class RekapService
{
    /** @param string $bulan format Y-m, mis. 2026-10 */
    public function bulanan(string $bulan): array
    {
        $awal  = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $pesanan = Booking::whereBetween('tanggal_booking', [$awal, $akhir])
            ->selectRaw('status, COUNT(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        $lunas = Pembayaran::where('status_pembayaran', 1)
            ->whereBetween('tanggal_pembayaran', [$awal, $akhir])
            ->selectRaw('jenis, SUM(jumlah) as total')->groupBy('jenis')->pluck('total', 'jenis');

        $denda = (int) Pengembalian::whereBetween('tanggal_kembali_aktual', [$awal, $akhir])->sum('nominal_denda');

        // Unit sewa yang mulai pada bulan itu dan tidak dibatalkan.
        $unit = BookingDetail::with('mobil.masterMobil')
            ->whereBetween('tanggal_sewa', [$awal, $akhir])
            ->where('status', '!=', Booking::STATUS_CANCELED)
            ->get();

        $perMobil = $unit->groupBy('mobil_id')->map(fn ($g) => [
            'mobil_id'    => $g->first()->mobil_id,
            'nama'        => $g->first()->mobil?->masterMobil?->nama,
            'plat_nomor'  => $g->first()->mobil?->plat_nomor,
            'jumlah_sewa' => $g->count(),
            'total_hari'  => (int) $g->sum('lama_sewa'),
        ])->sortByDesc('jumlah_sewa')->values();

        $totalArmada = Mobil::count();
        $hariBulan   = $awal->daysInMonth;

        return [
            'bulan' => $bulan,
            'pesanan' => [
                'total'      => (int) $pesanan->sum(),
                'booked'     => (int) ($pesanan[Booking::STATUS_BOOKED] ?? 0),
                'berjalan'   => (int) ($pesanan[Booking::STATUS_ONGOING] ?? 0),
                'selesai'    => (int) ($pesanan[Booking::STATUS_DONE] ?? 0),
                'dibatalkan' => (int) ($pesanan[Booking::STATUS_CANCELED] ?? 0),
            ],
            'pendapatan' => [
                'dp'              => (int) ($lunas[Pembayaran::JENIS_DP] ?? 0),
                'pelunasan'       => (int) ($lunas[Pembayaran::JENIS_PELUNASAN] ?? 0),
                'total'           => (int) (($lunas[Pembayaran::JENIS_DP] ?? 0) + ($lunas[Pembayaran::JENIS_PELUNASAN] ?? 0)),
                'deposit_ditahan' => (int) ($lunas[Pembayaran::JENIS_DEPOSIT] ?? 0),
                'denda_tercatat'  => $denda,
            ],
            'armada' => [
                'total_unit_disewa' => $unit->count(),
                'total_hari_sewa'   => (int) $unit->sum('lama_sewa'),
                'utilisasi_persen'  => $totalArmada > 0 ? round($unit->sum('lama_sewa') / ($totalArmada * $hariBulan) * 100, 1) : 0.0,
                'per_mobil'         => $perMobil,
            ],
        ];
    }

    /**
     * Seri perbandingan pendapatan & pesanan beberapa bulan terakhir sampai bulan tujuan.
     * Dipakai di Dashboard utama (6 bulan terakhir).
     */
    public function trenBulanan(?string $sampaiBulan = null, int $jumlahBulan = 6): array
    {
        $jumlahBulan = max(2, min(24, $jumlahBulan));
        $akhir = ($sampaiBulan ? Carbon::createFromFormat('Y-m', $sampaiBulan) : now())->endOfMonth();
        $awal  = $akhir->copy()->startOfMonth()->subMonths($jumlahBulan - 1);

        return $this->bangunSeri($awal, $jumlahBulan, $akhir->format('Y-m'));
    }

    /**
     * Seri 12 bulan penuh (Jan-Des) pada tahun tertentu.
     * Dipakai di Rekap Bulanan agar admin mudah membandingkan antar bulan dalam satu tahun.
     */
    public function trenTahunan(int $tahun, ?string $bulanAktif = null): array
    {
        $awal = Carbon::create($tahun, 1, 1)->startOfMonth();

        return $this->bangunSeri($awal, 12, $bulanAktif ?? now()->format('Y-m'));
    }

    private function bangunSeri(Carbon $awal, int $jumlahBulan, string $bulanAktif): array
    {
        $akhir = $awal->copy()->addMonths($jumlahBulan - 1)->endOfMonth();

        // Siapkan slot setiap bulan agar bulan tanpa transaksi tetap muncul bernilai 0.
        $slot = [];
        for ($i = 0; $i < $jumlahBulan; $i++) {
            $m   = $awal->copy()->addMonths($i);
            $key = $m->format('Y-m');
            $slot[$key] = [
                'bulan'      => $key,
                'label'      => $m->copy()->locale('id')->translatedFormat('M Y'),
                'label_pendek' => $m->copy()->locale('id')->translatedFormat('M'),
                'dp'         => 0,
                'pelunasan'  => 0,
                'total'      => 0,
                'pesanan'    => 0,
            ];
        }

        // Pendapatan kas aktual: hanya DP & Pelunasan lunas (deposit bukan pendapatan).
        $pembayarans = Pembayaran::query()
            ->select(['tanggal_pembayaran', 'jenis', 'jumlah'])
            ->where('status_pembayaran', 1)
            ->whereIn('jenis', [Pembayaran::JENIS_DP, Pembayaran::JENIS_PELUNASAN])
            ->whereBetween('tanggal_pembayaran', [$awal, $akhir])
            ->get();

        foreach ($pembayarans as $p) {
            if (! $p->tanggal_pembayaran) {
                continue;
            }
            $key = $p->tanggal_pembayaran->format('Y-m');
            if (! isset($slot[$key])) {
                continue;
            }
            $jumlah = (int) $p->jumlah;
            if ((int) $p->jenis === Pembayaran::JENIS_DP) {
                $slot[$key]['dp'] += $jumlah;
            } else {
                $slot[$key]['pelunasan'] += $jumlah;
            }
            $slot[$key]['total'] += $jumlah;
        }

        // Jumlah pesanan aktif/selesai per bulan (tidak menghitung yang dibatalkan).
        $bookings = Booking::query()
            ->select(['tanggal_booking'])
            ->where('status', '!=', Booking::STATUS_CANCELED)
            ->whereBetween('tanggal_booking', [$awal, $akhir])
            ->get();

        foreach ($bookings as $b) {
            if (! $b->tanggal_booking) {
                continue;
            }
            $key = Carbon::parse($b->tanggal_booking)->format('Y-m');
            if (isset($slot[$key])) {
                $slot[$key]['pesanan']++;
            }
        }

        $items = array_values($slot);
        $totalPeriode = array_sum(array_column($items, 'total'));

        // Hitung perbandingan bulan aktif terhadap bulan sebelumnya (jika masih ada di rentang atau lewat query ringan).
        $nilaiAktif = $slot[$bulanAktif]['total'] ?? 0;
        $bulanSebelumnya = Carbon::createFromFormat('Y-m', $bulanAktif)->subMonth();
        $keySebelumnya = $bulanSebelumnya->format('Y-m');
        if (isset($slot[$keySebelumnya])) {
            $nilaiSebelumnya = $slot[$keySebelumnya]['total'];
        } else {
            $nilaiSebelumnya = (int) Pembayaran::where('status_pembayaran', 1)
                ->whereIn('jenis', [Pembayaran::JENIS_DP, Pembayaran::JENIS_PELUNASAN])
                ->whereBetween('tanggal_pembayaran', [$bulanSebelumnya->copy()->startOfMonth(), $bulanSebelumnya->copy()->endOfMonth()])
                ->sum('jumlah');
        }

        $perubahanPersen = null;
        if ($nilaiSebelumnya > 0) {
            $perubahanPersen = round((($nilaiAktif - $nilaiSebelumnya) / $nilaiSebelumnya) * 100, 1);
        } elseif ($nilaiAktif > 0) {
            $perubahanPersen = 100.0;
        }

        return [
            'bulan_aktif'      => $bulanAktif,
            'tahun'            => (int) substr($bulanAktif, 0, 4),
            'total_periode'    => $totalPeriode,
            'bulan_ini'        => $nilaiAktif,
            'bulan_sebelumnya' => $nilaiSebelumnya,
            'perubahan_persen' => $perubahanPersen,
            'items'            => $items,
        ];
    }
}
