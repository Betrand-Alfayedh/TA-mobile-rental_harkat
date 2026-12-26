@extends('layouts.admin')

@section('content')
    @php
        $inp = 'mt-1.5 block w-full px-3.5 py-2.5 text-sm text-hk-ink';
    @endphp

    <div class="mx-auto max-w-4xl">
        <a href="{{ route('admin.booking.index') }}" class="inline-flex items-center gap-1.5 text-sm text-hk-mute hover:text-hk-ink">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali ke Pesanan Sewa
        </a>

        <div class="mb-6 mt-2">
            <h1 class="text-2xl">Laporan Kondisi Mobil</h1>
            <p class="mt-1 text-sm text-hk-mute">
                <span class="font-medium text-hk-ink">{{ $detail->mobil->masterMobil->nama ?? '-' }}</span>
                (<span class="mono">{{ $detail->mobil->plat_nomor ?? '-' }}</span>)
                &middot; {{ $detail->booking->user->name ?? '-' }}
                &middot; {{ $detail->status_label }}
            </p>
        </div>

        <x-admin.flash />

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50/80 px-4 py-3 text-sm text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid gap-6 md:grid-cols-2">
            @foreach ([1 => 'Sebelum sewa', 2 => 'Sesudah sewa'] as $jenis => $judul)
                @php $l = $laporans[$jenis] ?? null; @endphp
                <form method="POST" action="{{ route('admin.laporan-kondisi.store', $detail->id) }}"
                    enctype="multipart/form-data" class="panel">
                    @csrf
                    <input type="hidden" name="jenis" value="{{ $jenis }}">

                    <div class="flex items-center justify-between px-3 pb-2.5 pt-2">
                        <span class="label !p-0">{{ $judul }}</span>
                        @if ($l)
                            <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs text-green-700">Tercatat</span>
                        @else
                            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-600">Belum ada</span>
                        @endif
                    </div>

                    <div class="panel-card space-y-4 p-5">
                        <div>
                            <label class="label">Kondisi kendaraan</label>
                            <select name="kondisi" class="{{ $inp }}" required>
                                @foreach (\App\Models\LaporanKondisi::KONDISI as $v => $t)
                                    <option value="{{ $v }}" @selected(old('kondisi', $l?->kondisi) == $v)>{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="label">Catatan</label>
                            <textarea name="catatan" rows="3" maxlength="500" placeholder="Catatan kondisi fisik (opsional)"
                                class="{{ $inp }}">{{ old('catatan', $l?->catatan) }}</textarea>
                        </div>

                        @if ($l?->foto)
                            <div>
                                <div class="label mb-1.5">Foto tersimpan</div>
                                <img src="{{ asset('storage/' . $l->foto) }}" alt="Foto kondisi"
                                    class="max-h-56 w-full rounded-xl border border-hk-line object-cover">
                            </div>
                        @endif

                        <div>
                            <label class="label">{{ $l?->foto ? 'Ganti foto (opsional)' : 'Unggah foto (opsional)' }}</label>
                            <input type="file" name="foto" accept="image/jpeg,image/png"
                                class="mt-1.5 block w-full text-sm text-hk-mute file:mr-3 file:rounded-lg file:border file:border-hk-line file:bg-hk-panel file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-hk-ink hover:file:bg-hk-deep">
                        </div>

                        <button type="submit"
                            class="w-full rounded-xl bg-hk-ink px-4 py-2.5 text-sm font-medium text-white hover:bg-black">
                            Simpan laporan
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
@endsection
