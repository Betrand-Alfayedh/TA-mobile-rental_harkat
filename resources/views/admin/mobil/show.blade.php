@extends('layouts.admin')

@section('content')
    @php
        $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
        $tipe = $mobil->masterMobil?->tipe;
        $deposit = (int) ($tipe?->nominal_deposit ?? 0);
        $coverUrl = $mobil->gambar ? asset('gambar_mobil/' . $mobil->gambar) : null;
    @endphp

    <div class="mx-auto max-w-5xl" x-data="{ preview: @js($coverUrl) }">
        <a href="{{ route('admin.mobil.index') }}" class="inline-flex items-center gap-1.5 text-sm text-hk-mute hover:text-hk-ink">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali ke Unit Mobil
        </a>

        <div class="mb-6 mt-2 flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl">{{ $mobil->nama_mobil }}</h1>
                    <span class="rounded-full px-2.5 py-0.5 text-xs {{ $mobil->status_badge_class }}">
                        {{ $mobil->status_text }}
                    </span>
                    @unless ($mobil->aktif)
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-600">Nonaktif</span>
                    @endunless
                </div>
                <p class="mt-1 text-sm text-hk-mute">
                    <span class="mono font-medium text-hk-ink">{{ $mobil->plat_nomor ?? '-' }}</span>
                    &middot; {{ $mobil->merk }} &middot; {{ $mobil->tahun }}
                    @if ($tipe)
                        &middot; {{ $tipe->nama_tipe }}
                    @endif
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('admin.mobil.edit', $mobil->id) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-hk-ink px-4 py-2.5 text-sm font-medium text-white hover:bg-black">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                    Edit unit
                </a>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
            {{-- Foto utama, galeri & jadwal booking aktif --}}
            <div class="space-y-6 lg:col-span-7">
            <div class="panel">
                <span class="label">Foto kendaraan</span>
                <div class="panel-card overflow-hidden p-4">
                    <div class="flex aspect-[16/10] w-full items-center justify-center overflow-hidden rounded-xl border border-hk-line bg-hk-panel/60">
                        <template x-if="preview">
                            <img :src="preview" alt="{{ $mobil->nama_mobil }}" class="h-full w-full object-cover">
                        </template>
                        <template x-if="!preview">
                            <div class="flex flex-col items-center gap-2 text-hk-mute">
                                <i data-lucide="car" class="h-8 w-8"></i>
                                <span class="text-xs">Foto kendaraan belum tersedia</span>
                            </div>
                        </template>
                    </div>

                    @if ($mobil->images->count())
                        <div class="mt-4">
                            <div class="label mb-2">Galeri foto ({{ $mobil->images->count() + ($coverUrl ? 1 : 0) }})</div>
                            <div class="grid grid-cols-4 gap-2.5 sm:grid-cols-5">
                                @if ($coverUrl)
                                    <button type="button" @click="preview = @js($coverUrl)"
                                        :class="preview === @js($coverUrl) ? 'ring-2 ring-hk-ink border-hk-ink' : 'border-hk-line opacity-80 hover:opacity-100'"
                                        class="aspect-[4/3] overflow-hidden rounded-lg border bg-hk-panel transition">
                                        <img src="{{ $coverUrl }}" alt="Foto utama" class="h-full w-full object-cover">
                                    </button>
                                @endif
                                @foreach ($mobil->images as $img)
                                    @php $imgUrl = asset('mobil_images_additionals/' . $img->image_path); @endphp
                                    <button type="button" @click="preview = @js($imgUrl)"
                                        :class="preview === @js($imgUrl) ? 'ring-2 ring-hk-ink border-hk-ink' : 'border-hk-line opacity-80 hover:opacity-100'"
                                        class="aspect-[4/3] overflow-hidden rounded-lg border bg-hk-panel transition">
                                        <img src="{{ $imgUrl }}" alt="Foto tambahan" class="h-full w-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Jadwal booking aktif untuk unit ini --}}
            <div class="panel">
                <span class="label">Jadwal booking aktif ({{ $bookingAktif->count() }})</span>
                <div class="panel-card divide-y divide-hk-line">
                    @forelse ($bookingAktif as $dtl)
                        @php
                            $b = $dtl->booking;
                            $isOngoing = (int) $b->status === \App\Models\Booking::STATUS_ONGOING;
                        @endphp
                        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 text-sm">
                            <div>
                                <div class="font-medium text-hk-ink">
                                    Pesanan #{{ $b->id }} &middot; {{ $b->user->name ?? '-' }}
                                </div>
                                <div class="mt-0.5 text-xs text-hk-mute">
                                    {{ \Carbon\Carbon::parse($dtl->tanggal_sewa)->translatedFormat('d M Y H:i') }}
                                    &rarr;
                                    {{ \Carbon\Carbon::parse($dtl->tanggal_kembali)->translatedFormat('d M Y H:i') }}
                                    ({{ $dtl->lama_sewa }} hari)
                                </div>
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $isOngoing ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $isOngoing ? 'Sedang berjalan' : 'Booked' }}
                            </span>
                        </div>
                    @empty
                        <div class="px-4 py-6 text-center text-xs text-hk-mute">
                            Tidak ada jadwal booking aktif pada unit ini.
                        </div>
                    @endforelse
                </div>
            </div>
            </div>

            {{-- Informasi & tarif --}}
            <div class="space-y-6 lg:col-span-5">
                <div class="panel">
                    <span class="label">Tarif sewa &amp; jaminan</span>
                    <div class="panel-card divide-y divide-hk-line">
                        <div class="flex items-baseline justify-between gap-3 px-4 py-3.5">
                            <div>
                                <div class="text-sm font-medium text-hk-ink">Lepas kunci</div>
                                <div class="text-xs text-hk-mute">Tanpa sopir, per 24 jam</div>
                            </div>
                            <div class="mono text-base font-semibold text-hk-ink">{{ $rp($mobil->harga_sewa) }}</div>
                        </div>
                        <div class="flex items-baseline justify-between gap-3 px-4 py-3.5">
                            <div>
                                <div class="text-sm font-medium text-hk-ink">All in</div>
                                <div class="text-xs text-hk-mute">Termasuk sopir, per 24 jam</div>
                            </div>
                            <div class="mono text-base font-semibold text-hk-ink">
                                {{ $mobil->harga_all_in ? $rp($mobil->harga_all_in) : '-' }}
                            </div>
                        </div>
                        <div class="flex items-baseline justify-between gap-3 px-4 py-3.5">
                            <div>
                                <div class="text-sm font-medium text-hk-ink">Deposit jaminan</div>
                                <div class="text-xs text-hk-mute">Kelas {{ $tipe?->nama_tipe ?? '-' }} (dikembalikan)</div>
                            </div>
                            <div class="mono text-base font-semibold text-hk-ink">{{ $rp($deposit) }}</div>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <span class="label">Identitas unit</span>
                    <div class="panel-card p-4">
                        <dl class="divide-y divide-hk-line text-sm">
                            <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                                <dt class="text-hk-mute">Model</dt>
                                <dd class="font-medium text-hk-ink">{{ $mobil->nama_mobil }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                                <dt class="text-hk-mute">Jenis</dt>
                                <dd class="font-medium text-hk-ink">{{ $tipe?->nama_tipe ?? '-' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                                <dt class="text-hk-mute">Plat nomor</dt>
                                <dd class="mono font-medium text-hk-ink">{{ $mobil->plat_nomor ?? '-' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                                <dt class="text-hk-mute">Merek</dt>
                                <dd class="font-medium text-hk-ink">{{ $mobil->merk }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                                <dt class="text-hk-mute">Tahun</dt>
                                <dd class="mono font-medium text-hk-ink">{{ $mobil->tahun }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                                <dt class="text-hk-mute">Status unit</dt>
                                <dd>
                                    <span class="rounded-full px-2.5 py-0.5 text-xs {{ $mobil->status_badge_class }}">
                                        {{ $mobil->status_text }}
                                    </span>
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
