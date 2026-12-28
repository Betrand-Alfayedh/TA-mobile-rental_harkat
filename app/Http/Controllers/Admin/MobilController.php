<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\MasterMobil;
use App\Models\Mobil;
use App\Models\TipeMobil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class MobilController extends Controller
{
    public function index()
    {
        $mobils = Mobil::with(['masterMobil', 'images'])
            ->withCount([
                'bookingDetails as booking_aktif_count' => fn ($q) => $q->whereHas(
                    'booking',
                    fn ($b) => $b->whereIn('status', [Booking::STATUS_BOOKED, Booking::STATUS_ONGOING])
                ),
            ])
            ->get();

        return view('admin.mobil.index', compact('mobils'));
    }

    public function create()
    {
        $tipeMobil = TipeMobil::all();
        $masterMobils = MasterMobil::all();
        return view('admin.mobil.create', compact('tipeMobil', 'masterMobils'));
    }

    /** Aturan isian yang sama untuk tambah dan ubah; $ignoreId dipakai agar plat milik unit ini tidak dianggap kembar. */
    private function aturan(?int $ignoreId = null): array
    {
        return [
            'master_mobil_id' => 'required|exists:master_mobils,id',
            'plat_nomor' => [
                'required',
                'unique:mobils,plat_nomor' . ($ignoreId ? ',' . $ignoreId : ''),
                'regex:/^[A-Z]{1,2}\s\d{1,4}\s[A-Z]{1,3}$/',
            ],
            'merk' => 'required',
            'tahun' => 'required|digits:4|integer|min:1900|max:' . date('Y'),
            'harga_sewa' => 'required|numeric|min:0',
            'harga_all_in' => 'nullable|numeric|min:0',
            'gambar' => ($ignoreId ? 'nullable' : 'required') . '|image|mimes:jpeg,png,jpg,webp|max:8192',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:8192',
        ];
    }

    private function simpanGambarUtama(Request $request): string
    {
        $file = $request->file('gambar');
        $nama = $file->hashName(); // nama acak + ekstensi dari isi file, bukan dari klien
        $file->move(public_path('gambar_mobil'), $nama);

        return $nama;
    }

    private function simpanFotoTambahan(Request $request, Mobil $mobil): void
    {
        foreach ($request->file('images', []) as $img) {
            $nama = $img->hashName();
            $img->move(public_path('mobil_images_additionals'), $nama);
            $mobil->images()->create(['image_path' => $nama]);
        }
    }

    public function store(Request $request)
    {
        $request->validate($this->aturan());

        // Admin menambah unit secara langsung; tidak ada persetujuan lanjutan.
        $mobil = Mobil::create($request->only('master_mobil_id', 'plat_nomor', 'merk', 'tahun', 'harga_sewa', 'harga_all_in') + [
            'status' => Mobil::STATUS_TERSEDIA,
            'status_approval' => Mobil::APPROVAL_APPROVED,
            'gambar' => $this->simpanGambarUtama($request),
        ]);
        $this->simpanFotoTambahan($request, $mobil);

        return redirect()->route('admin.mobil.index')->with('success', 'Unit mobil berhasil ditambahkan.');
    }

    public function show(Mobil $mobil)
    {
        $mobil->load('masterMobil.tipe', 'images');
        $bookingAktif = $mobil->bookingDetails()
            ->with('booking.user')
            ->whereHas('booking', fn ($b) => $b->whereIn('status', [Booking::STATUS_BOOKED, Booking::STATUS_ONGOING]))
            ->orderBy('tanggal_sewa')
            ->get();

        return view('admin.mobil.show', compact('mobil', 'bookingAktif'));
    }

    public function edit(Mobil $mobil)
    {
        $mobilData = $mobil;
        $mobilData->load('images');
        $tipeMobil = TipeMobil::all();
        $masterMobils = MasterMobil::all();

        return view('admin.mobil.edit', compact('mobilData', 'masterMobils', 'tipeMobil'));
    }

    public function update(Request $request, Mobil $mobil)
    {
        $request->validate($this->aturan($mobil->id));

        $mobil->fill($request->only('master_mobil_id', 'plat_nomor', 'merk', 'tahun', 'harga_sewa', 'harga_all_in'));

        $gambarLama = null;
        if ($request->hasFile('gambar')) {
            $gambarLama = $mobil->gambar;
            $mobil->gambar = $this->simpanGambarUtama($request);
        }
        $mobil->save();

        if ($gambarLama) {
            File::delete(public_path('gambar_mobil/' . $gambarLama));
        }
        $this->simpanFotoTambahan($request, $mobil);

        return redirect()->route('admin.mobil.index')->with('success', 'Unit mobil berhasil diperbarui.');
    }

    public function updateStatus(Request $request, $id)
    {
        $mobil = Mobil::findOrFail($id);

        if ($mobil->status === Mobil::STATUS_DISEWA) {
            return response()->json(['success' => false, 'message' => 'Mobil sedang disewa; ubah status setelah dikembalikan.'], 400);
        }

        if ($request->filled('status')) {
            $target = (int) $request->input('status');
            if (! in_array($target, [Mobil::STATUS_TERSEDIA, Mobil::STATUS_MAINTENANCE, Mobil::STATUS_RUSAK], true)) {
                return response()->json(['success' => false, 'message' => 'Status tidak valid.'], 422);
            }
        } else {
            // Siklus cepat: Rusak → Maintenance → Tersedia ↔ Maintenance
            $target = match ($mobil->status) {
                Mobil::STATUS_RUSAK       => Mobil::STATUS_MAINTENANCE,
                Mobil::STATUS_MAINTENANCE => Mobil::STATUS_TERSEDIA,
                Mobil::STATUS_TERSEDIA    => Mobil::STATUS_MAINTENANCE,
                default                   => null,
            };
            if ($target === null) {
                return response()->json(['success' => false, 'message' => 'Status tidak bisa diubah.'], 400);
            }
        }

        // Tidak boleh menandai rusak/maintenance bila mobil masih punya pesanan aktif.
        if ($target !== Mobil::STATUS_TERSEDIA && $mobil->bookingDetails()
            ->whereIn('status', [\App\Models\Booking::STATUS_BOOKED, \App\Models\Booking::STATUS_ONGOING])->exists()) {
            return response()->json(['success' => false, 'message' => 'Mobil masih memiliki pesanan aktif; batalkan atau selesaikan dulu.'], 422);
        }

        $mobil->status = $target;
        $mobil->save();

        return response()->json([
            'success'         => true,
            'new_status'      => $mobil->status_text,
            'new_status_code' => $mobil->status,
            'badge_class'     => $mobil->status_badge_class,
        ]);
    }

    /** Unit tidak dihapus supaya riwayat pesanan dan invoice tetap utuh; cukup dinonaktifkan. */
    public function toggleAktif(Mobil $mobil)
    {
        if ($mobil->aktif) {
            $sibuk = $mobil->bookingDetails()
                ->whereIn('status', [\App\Models\Booking::STATUS_BOOKED, \App\Models\Booking::STATUS_ONGOING])->exists();
            if ($sibuk) {
                return back()->with('error', 'Unit masih punya pesanan yang berjalan. Batalkan atau selesaikan dulu sebelum dinonaktifkan.');
            }
        }

        $mobil->update(['aktif' => ! $mobil->aktif]);

        return back()->with('success', $mobil->aktif ? 'Unit diaktifkan kembali.' : 'Unit dinonaktifkan dan tidak tampil untuk pesanan baru.');
    }
}
