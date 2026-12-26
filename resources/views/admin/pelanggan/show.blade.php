@extends('layouts.admin')

@section('content')
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('admin.pelanggan.index') }}" class="inline-flex items-center gap-1.5 text-sm text-hk-mute hover:text-hk-ink">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali ke Pelanggan
        </a>

        <div class="mb-6 mt-2 flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl">{{ $pelanggan->name }}</h1>
                    @if ($pelanggan->aktif)
                        <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs text-green-700">Aktif</span>
                    @else
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-600">Nonaktif</span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-hk-mute">{{ $pelanggan->email }}</p>
            </div>

            <a href="{{ route('admin.pelanggan.edit', $pelanggan->id) }}"
                class="inline-flex items-center gap-2 rounded-xl bg-hk-ink px-4 py-2.5 text-sm font-medium text-white hover:bg-black">
                <i data-lucide="pencil" class="h-4 w-4"></i>
                Edit pelanggan
            </a>
        </div>

        <div class="panel">
            <span class="label">Data pelanggan</span>
            <div class="panel-card p-5">
                <dl class="divide-y divide-hk-line text-sm">
                    <div class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                        <dt class="text-hk-mute">Nama lengkap</dt>
                        <dd class="font-medium text-hk-ink">{{ $pelanggan->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                        <dt class="text-hk-mute">Email</dt>
                        <dd class="text-hk-ink">{{ $pelanggan->email }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                        <dt class="text-hk-mute">No. telepon</dt>
                        <dd class="mono text-hk-ink">{{ $pelanggan->no_hp ?: '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-3 first:pt-0 last:pb-0">
                        <dt class="shrink-0 text-hk-mute">Alamat</dt>
                        <dd class="text-right text-hk-ink">{{ $pelanggan->alamat ?: '-' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
@endsection
