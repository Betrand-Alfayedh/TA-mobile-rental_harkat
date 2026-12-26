@extends('layouts.admin')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl">Pengembalian Mobil</h1>
        <p class="mt-1 text-sm text-hk-mute">Unit kendaraan yang sedang disewa dan siap diproses pengembaliannya.</p>
    </div>

    <x-admin.flash />

    <div class="overflow-x-auto rounded-2xl">
        <table>
            <thead>
                <tr>
                    <th>Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Unit Mobil</th>
                    <th>Jadwal Kembali</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookings as $booking)
                    <tr>
                        <td class="mono font-medium text-hk-ink">#{{ $booking->id }}</td>
                        <td class="font-medium text-hk-ink">{{ $booking->user->name }}</td>
                        <td>
                            <div class="space-y-1">
                                @foreach ($booking->details as $detail)
                                    <div>
                                        {{ $detail->mobil->nama_mobil }}
                                        <span class="mono text-xs text-hk-mute">({{ $detail->mobil->plat_nomor }})</span>
                                    </div>
                                @endforeach
                            </div>
                        </td>
                        <td class="whitespace-nowrap text-hk-mute">
                            <div class="space-y-1">
                                @foreach ($booking->details as $detail)
                                    <div>{{ $detail->tanggal_selesai_format }}</div>
                                @endforeach
                            </div>
                        </td>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('admin.pengembalian.show', $booking->id) }}"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-hk-ink px-3.5 py-1.5 text-xs font-medium text-white hover:bg-black">
                                Proses
                                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="!py-10 text-center text-hk-mute">
                            Tidak ada unit yang sedang disewa untuk dikembalikan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
