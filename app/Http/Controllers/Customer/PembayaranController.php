<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PembayaranController extends Controller
{
    /** Booking hanya boleh diakses pemiliknya (404 agar keberadaan booking orang lain tidak terbongkar). */
    private function milikSendiri(Booking $booking): void
    {
        abort_unless($booking->user_id === Auth::id(), 404);
    }

    public function show(Request $request, Booking $booking)
    {
        $this->milikSendiri($booking);

        // Tanpa pembayaran_id = DP. Dengan pembayaran_id = tagihan lain milik booking ini (deposit/pelunasan).
        $pembayaran = $request->filled('pembayaran_id')
            ? Pembayaran::where('booking_id', $booking->id)->find($request->pembayaran_id)
            : $booking->pembayaranDp()->first();

        if (!$pembayaran) {
            return redirect()->route('booking.index')->with('error', 'Data pembayaran tidak ditemukan.');
        }

        return view('customer.pembayaran.index', compact('booking', 'pembayaran'));
    }
    public function uploadBukti(Request $request, Booking $booking)
    {
        $this->milikSendiri($booking);

        $request->validate([
            'bukti_bayar'       => 'required|image|mimes:jpg,jpeg,png|max:2048',
            'pembayaran_id'     => 'nullable|integer',
            'metode_pembayaran' => 'nullable|in:2,3',
        ]);

        $pembayaran = $request->filled('pembayaran_id')
            ? Pembayaran::where('booking_id', $booking->id)->find($request->pembayaran_id)
            : $booking->pembayaranDp;
        if (!$pembayaran) {
            abort(404, 'Data pembayaran tidak ditemukan.');
        }

        if ($alasan = $pembayaran->alasanTidakBisaUpload()) {
            return back()->with('error', $alasan);
        }

        $fotoLama = $pembayaran->foto_bukti;

        // Upload file
        $path = $request->file('bukti_bayar')->store('bukti_bayar', 'public');

        $pembayaran->update([
            'tanggal_pembayaran' => now(),
            'foto_bukti'         => $path,
            'status_pembayaran'  => 2, // pending
            'metode_pembayaran'  => (int) $request->input('metode_pembayaran', 2), // 2=Transfer, 3=QRIS
        ]);

        if ($fotoLama && $fotoLama !== $path) {
            Storage::disk('public')->delete($fotoLama);
        }

        return redirect()->route('booking.index')->with('success', 'Bukti pembayaran berhasil diupload, tunggu verifikasi admin.');
    }
}
