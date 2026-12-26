@extends('layouts.admin')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl">Pelanggan</h1>
            <p class="mt-1 text-sm text-hk-mute">Daftar akun pelanggan terdaftar pada aplikasi dan layanan walk-in.</p>
        </div>
        <a href="{{ route('admin.pelanggan.create') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-hk-ink px-4 py-2.5 text-sm font-medium text-white hover:bg-black">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Tambah Pelanggan
        </a>
    </div>

    <x-admin.flash />

    <div class="overflow-x-auto rounded-2xl">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>No. Telepon</th>
                    <th>Alamat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pelanggans as $pelanggan)
                    <tr class="{{ $pelanggan->aktif ? '' : 'opacity-60' }}">
                        <td class="mono text-hk-mute">{{ $loop->iteration }}</td>
                        <td class="font-medium text-hk-ink">
                            {{ $pelanggan->name }}
                            @unless ($pelanggan->aktif)
                                <span class="ml-1.5 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">Nonaktif</span>
                            @endunless
                        </td>
                        <td class="mono whitespace-nowrap">{{ $pelanggan->no_hp ?: '-' }}</td>
                        <td>{{ $pelanggan->alamat ?: '-' }}</td>
                        <td class="whitespace-nowrap">
                            <div class="flex items-center gap-2.5">
                                <a href="{{ route('admin.pelanggan.show', $pelanggan->id) }}" title="Lihat Detail"
                                    class="rounded-lg p-1 hover:bg-hk-panel">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                                <a href="{{ route('admin.pelanggan.edit', $pelanggan->id) }}" title="Edit"
                                    class="rounded-lg p-1 hover:bg-hk-panel">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </a>
                                <x-admin.aktif-button :url="route('admin.pelanggan.aktif', $pelanggan->id)" :aktif="$pelanggan->aktif" :nama="$pelanggan->name" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="!py-10 text-center text-hk-mute">Belum ada data pelanggan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
