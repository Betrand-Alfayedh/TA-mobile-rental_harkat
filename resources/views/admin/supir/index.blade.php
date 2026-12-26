@extends('layouts.admin')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl">Sopir</h1>
            <p class="mt-1 text-sm text-hk-mute">Daftar sopir aktif, status kesiapan, dan penugasan.</p>
        </div>
        <a href="{{ route('admin.supir.create') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-hk-ink px-4 py-2.5 text-sm font-medium text-white hover:bg-black">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Tambah Sopir
        </a>
    </div>

    <x-admin.flash />

    <div class="overflow-x-auto rounded-2xl">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>No. Telepon</th>
                    <th>Alamat</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($supirs as $supir)
                    <tr class="{{ $supir->user->aktif ? '' : 'opacity-60' }}">
                        <td class="mono text-hk-mute">{{ $loop->iteration }}</td>
                        <td class="whitespace-nowrap font-medium text-hk-ink">
                            {{ $supir->user->name }}
                            @unless ($supir->user->aktif)
                                <span class="ml-1.5 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">Nonaktif</span>
                            @endunless
                        </td>
                        <td class="whitespace-nowrap text-hk-mute">{{ $supir->user->email }}</td>
                        <td class="mono whitespace-nowrap">{{ $supir->user->no_hp ?: '-' }}</td>
                        <td>{{ $supir->user->alamat ?: '-' }}</td>
                        <td class="whitespace-nowrap">
                            <span class="inline-block rounded-full px-2.5 py-1 text-xs {{ $supir->status_badge_class }}">
                                {{ $supir->status_text }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap">
                            <div class="flex items-center gap-2.5">
                                <a href="{{ route('admin.supir.show', $supir->id) }}" title="Lihat Detail"
                                    class="rounded-lg p-1 hover:bg-hk-panel">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                                <a href="{{ route('admin.supir.edit', $supir->id) }}" title="Edit"
                                    class="rounded-lg p-1 hover:bg-hk-panel">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </a>
                                <x-admin.aktif-button :url="route('admin.supir.aktif', $supir->id)" :aktif="$supir->user->aktif" :nama="$supir->user->name" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="!py-10 text-center text-hk-mute">Belum ada data sopir.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
