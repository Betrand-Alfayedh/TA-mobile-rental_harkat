<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\PengembalianService;
use Illuminate\Http\Request;

class PengembalianController extends Controller
{
    public function index()
    {
        // Query berdasarkan Booking yang masih punya unit ONGOING agar tidak duplikat bila ada tagihan denda terpisah.
        $bookings = Booking::with([
                'user',
                'details' => fn ($d) => $d->where('status', Booking::STATUS_ONGOING)->with('mobil.masterMobil'),
            ])
            ->whereHas('details', fn ($d) => $d->where('status', Booking::STATUS_ONGOING))
            ->latest()
            ->get();

        return view('admin.pengembalian.index', compact('bookings'));
    }

    public function show($id)
    {
        $booking = Booking::with([
                'user',
                'details' => fn ($d) => $d->where('status', Booking::STATUS_ONGOING)->with('mobil.masterMobil'),
            ])
            ->findOrFail($id);

        return view('admin.pengembalian.show', compact('booking'));
    }

    public function store(Request $request, PengembalianService $service)
    {
        $request->validate([
            'booking_detail_id' => 'required|exists:booking_details,id',
            'tanggal_kembali_aktual' => 'required|date',
            'kondisi' => 'required|in:0,1',
            'catatan' => 'nullable|string',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        try {
            $service->catat(
                (int) $request->booking_detail_id,
                $request->only(['tanggal_kembali_aktual', 'kondisi', 'catatan']),
                $request->file('gambar'),
                auth()->user()
            );
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.pengembalian.index')
            ->with('success', 'Pengembalian berhasil dicatat.');
    }
}
