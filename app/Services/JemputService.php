<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Mobil;
use Illuminate\Support\Facades\DB;

class JemputService
{
    /** Konfirmasi unit dijemput: butuh DP (+ deposit bila ada) terverifikasi dan sopir bila pakai supir. */
    public function konfirmasi(BookingDetail $detail): BookingDetail
    {
        return DB::transaction(function () use ($detail) {
            $detail  = BookingDetail::with(['mobil', 'booking.pembayaranDp', 'booking.deposit'])->lockForUpdate()->findOrFail($detail->id);
            $mobil   = $detail->mobil;
            $booking = $detail->booking;

            // Ketersediaan ditentukan oleh tanggal booking, bukan status global "dibooking".
            $error = match (true) {
                ! $mobil || ! $booking => 'Data mobil atau booking tidak ditemukan.',
                (int) $booking->status === Booking::STATUS_CANCELED => 'Booking sudah dibatalkan.',
                (int) $detail->status !== Booking::STATUS_BOOKED => 'Unit ini tidak dalam status booked (sudah dijemput, selesai, atau dibatalkan).',
                (int) $booking->pembayaranDp?->status_pembayaran !== 1 => 'DP belum diverifikasi. Verifikasi pembayaran DP terlebih dahulu.',
                $booking->deposit && (int) $booking->deposit->status_pembayaran !== 1 => 'Uang jaminan (deposit) belum diverifikasi. Verifikasi pembayaran deposit terlebih dahulu.',
                (bool) $detail->pakai_supir && ! $detail->supir_id => 'Unit ini dipesan dengan supir. Tugaskan supir terlebih dahulu sebelum konfirmasi jemput.',
                ! in_array($mobil->status, [Mobil::STATUS_TERSEDIA, Mobil::STATUS_DIBOOKING], true) => 'Mobil sedang disewa atau tidak tersedia.',
                default => null,
            };

            if ($error) {
                throw new \DomainException($error);
            }

            $mobil->update(['status' => Mobil::STATUS_DISEWA]);
            $detail->update(['status' => Booking::STATUS_ONGOING]); // observer menyesuaikan status booking

            return $detail;
        });
    }
}
