<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Pembayaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function generateLaporanAdmin()
    {
        // Pesanan aktif/selesai saja (tidak menghitung booking yang dibatalkan).
        $jumlahBooking = Booking::where('status', '!=', Booking::STATUS_CANCELED)->count();

        // Jumlah mobil unik yang pernah disewa (di luar pesanan batal).
        $jumlahMobil = BookingDetail::where('status', '!=', Booking::STATUS_CANCELED)
            ->distinct('mobil_id')->count('mobil_id');

        // Pendapatan kas aktual: hanya pembayaran DP & Pelunasan yang lunas (deposit dikecualikan).
        $totalPendapatan = (int) Pembayaran::where('status_pembayaran', 1)
            ->whereIn('jenis', [Pembayaran::JENIS_DP, Pembayaran::JENIS_PELUNASAN])
            ->sum('jumlah');

        // Rata-rata lama sewa memakai kolom lama_sewa (minimal 1 hari, bukan DATEDIFF yang bisa 0).
        $totalHari = (int) BookingDetail::where('status', '!=', Booking::STATUS_CANCELED)->sum('lama_sewa');
        $rataRataHari = $jumlahBooking > 0 ? round($totalHari / $jumlahBooking) : 0;

        $totalNilaiSewaAktif = (int) Booking::where('status', '!=', Booking::STATUS_CANCELED)->sum('total_harga');

        // Mobil paling sering dibooking (di luar pesanan batal, pakai kolom lama_sewa & pakai_supir).
        $mobilPalingSering = BookingDetail::select(
            'booking_details.mobil_id',
            DB::raw('COUNT(*) as jumlah'),
            DB::raw('SUM(booking_details.lama_sewa) as total_hari'),
            DB::raw('SUM(
            CASE
                WHEN booking_details.pakai_supir > 0
                    THEN mobils.harga_all_in * booking_details.lama_sewa
                ELSE mobils.harga_sewa * booking_details.lama_sewa
            END
        ) as total_pendapatan')
        )
            ->join('mobils', 'booking_details.mobil_id', '=', 'mobils.id')
            ->where('booking_details.status', '!=', Booking::STATUS_CANCELED)
            ->groupBy('booking_details.mobil_id')
            ->orderByDesc('jumlah')
            ->take(5)
            ->with('mobil.masterMobil')
            ->get();

        // Cari jumlah booking terbanyak
        $maxBooking = $mobilPalingSering->max('jumlah');

        // Ambil semua mobil dengan jumlah terbanyak
        $mobilTerpopuler = $mobilPalingSering->where('jumlah', $maxBooking);

        // Hitung persentase kontribusi nilai sewa tiap mobil
        foreach ($mobilTerpopuler as $item) {
            $item->kontribusi = $totalNilaiSewaAktif > 0
                ? round(($item->total_pendapatan / $totalNilaiSewaAktif) * 100, 2)
                : 0;
        }

        $pdf = Pdf::loadView('laporan.admin', compact(
            'jumlahBooking',
            'jumlahMobil',
            'totalPendapatan',
            'rataRataHari',
            'mobilTerpopuler'
        ));

        return $pdf->download('laporan_penyewaan_mobil_HarkatRentCar' . now()->format('Ymd_His') . '.pdf');
    }
}
