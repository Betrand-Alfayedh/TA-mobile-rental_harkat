@extends('layouts.admin')

@section('content')
    @php
        $user = $supir->user;
        $foto = $supir->gambar ? asset('storage/' . $supir->gambar) : null;
    @endphp

    <div class="mx-auto max-w-3xl">
        <a href="{{ route('admin.supir.index') }}" class="inline-flex items-center gap-1.5 text-sm text-hk-mute hover:text-hk-ink">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali ke Sopir
        </a>

        <div class="mb-6 mt-2 flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl">{{ $user->name ?? '-' }}</h1>
                    <span class="rounded-full px-2.5 py-0.5 text-xs {{ $supir->status_badge_class }}">
                        {{ $supir->status_text }}
                    </span>
                    @unless ($user?->aktif)
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-600">Nonaktif</span>
                    @endunless
                </div>
                <p class="mt-1 text-sm text-hk-mute">{{ $user->email ?? '-' }}</p>
            </div>

            <a href="{{ route('admin.supir.edit', $supir->id) }}"
                class="inline-flex items-center gap-2 rounded-xl bg-hk-ink px-4 py-2.5 text-sm font-medium text-white hover:bg-black">
                <i data-lucide="pencil" class="h-4 w-4"></i>
                Edit sopir
            </a>
        </div>

        <div class="panel">
            <span class="label">Profil sopir</span>
            <div class="panel-card p-6">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-start">
                    <div class="shrink-0">
                        @if ($foto)
                            <img src="{{ $foto }}" alt="{{ $user->name ?? 'Foto sopir' }}"
                                class="h-36 w-36 rounded-2xl border border-hk-line object-cover">
                        @else
                            <div class="flex h-36 w-36 flex-col items-center justify-center gap-1.5 rounded-2xl border border-hk-line bg-hk-panel text-hk-mute">
                                <i data-lucide="user" class="h-8 w-8"></i>
                                <span class="text-xs">Tanpa foto</span>
                            </div>
                        @endif
                    </div>

                    <dl class="min-w-0 flex-1 divide-y divide-hk-line text-sm">
                        <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                            <dt class="text-hk-mute">Nama lengkap</dt>
                            <dd class="font-medium text-hk-ink">{{ $user->name ?? '-' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                            <dt class="text-hk-mute">Email</dt>
                            <dd class="text-hk-ink">{{ $user->email ?? '-' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                            <dt class="text-hk-mute">No. telepon</dt>
                            <dd class="mono text-hk-ink">{{ $user->no_hp ?? '-' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                            <dt class="shrink-0 text-hk-mute">Alamat</dt>
                            <dd class="text-right text-hk-ink">{{ $user->alamat ?: '-' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                            <dt class="text-hk-mute">Status tugas</dt>
                            <dd>
                                <span class="rounded-full px-2.5 py-0.5 text-xs {{ $supir->status_badge_class }}">
                                    {{ $supir->status_text }}
                                </span>
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                            <dt class="text-hk-mute">Status akun</dt>
                            <dd>
                                @if ($user?->aktif)
                                    <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs text-green-700">Aktif</span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-600">Nonaktif</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
