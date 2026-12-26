<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Concerns\RespondsJson;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Mobil;
use App\Models\Pembayaran;
use App\Models\Supir;

class DashboardApiController extends Controller
{
    use RespondsJson;

    /** GET /api/admin/dashboard — angka ringkas untuk beranda admin. */
    public function index()
    {
        $pesanan = Booking::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $armada  = Mobil::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $sopir   = Supir::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $aktif = fn () => BookingDetail::where('status', Booking::STATUS_BOOKED)
            ->whereHas('booking', fn ($b) => $b->where('status', '!=', Booking::STATUS_CANCELED));

        return $this->ok([
            'pesanan' => [
                'masuk_hari_ini' => Booking::whereDate('created_at', today())->count(),
                'booked'         => (int) ($pesanan[Booking::STATUS_BOOKED] ?? 0),
                'berjalan'       => (int) ($pesanan[Booking::STATUS_ONGOING] ?? 0),
                'selesai'        => (int) ($pesanan[Booking::STATUS_DONE] ?? 0),
                'dibatalkan'     => (int) ($pesanan[Booking::STATUS_CANCELED] ?? 0),
            ],
            'perlu_tindakan' => [
                'pembayaran_menunggu_verifikasi' => Pembayaran::where('status_pembayaran', 2)
                    ->whereHas('booking', fn ($b) => $b->where('status', '!=', Booking::STATUS_CANCELED))
                    ->count(),
                'perlu_penugasan_sopir' => $aktif()->where('pakai_supir', '>', 0)->whereNull('supir_id')
                    ->whereDoesntHave('jobOffers', fn ($o) => $o->where('status', 0))->count(),
                'jemput_hari_ini'       => $aktif()->whereDate('tanggal_sewa', today())->count(),
                'kembali_hari_ini'      => BookingDetail::where('status', Booking::STATUS_ONGOING)->whereDate('tanggal_kembali', today())->count(),
                'terlambat_kembali'     => BookingDetail::where('status', Booking::STATUS_ONGOING)->where('tanggal_kembali', '<', now())->count(),
            ],
            'armada' => [
                'total'       => (int) $armada->sum(),
                'tersedia'    => (int) ($armada[Mobil::STATUS_TERSEDIA] ?? 0),
                'disewa'      => (int) ($armada[Mobil::STATUS_DISEWA] ?? 0),
                'maintenance' => (int) ($armada[Mobil::STATUS_MAINTENANCE] ?? 0),
                'rusak'       => (int) ($armada[Mobil::STATUS_RUSAK] ?? 0),
            ],
            'sopir' => [
                'tersedia' => (int) ($sopir[1] ?? 0),
                'bertugas' => (int) ($sopir[2] ?? 0),
                'libur'    => (int) ($sopir[0] ?? 0),
            ],
        ]);
    }
}
