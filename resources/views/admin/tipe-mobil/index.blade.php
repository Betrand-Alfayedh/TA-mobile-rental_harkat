@extends('layouts.admin')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl">Jenis Mobil</h1>
            <p class="mt-1 text-sm text-hk-mute">Kategori kelas kendaraan dan nominal deposit jaminan per kelas.</p>
        </div>
        <a href="{{ route('admin.tipe-mobil.create') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-hk-ink px-4 py-2.5 text-sm font-medium text-white hover:bg-black">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Tambah Jenis Mobil
        </a>
    </div>

    <x-admin.flash />

    <div class="overflow-x-auto rounded-2xl">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Jenis</th>
                    <th class="!text-right">Nominal Deposit</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($types as $type)
                    <tr>
                        <td class="mono text-hk-mute">{{ $loop->iteration }}</td>
                        <td class="font-medium text-hk-ink">{{ $type->nama_tipe }}</td>
                        <td class="mono whitespace-nowrap text-right">
                            Rp {{ number_format((int) ($type->nominal_deposit ?? 0), 0, ',', '.') }}
                        </td>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('admin.tipe-mobil.edit', $type->id) }}" title="Edit"
                                class="inline-flex rounded-lg p-1 hover:bg-hk-panel">
                                <i data-lucide="pencil" class="h-4 w-4"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="!py-10 text-center text-hk-mute">Belum ada data jenis mobil.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
