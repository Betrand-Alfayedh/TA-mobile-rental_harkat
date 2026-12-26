@extends('layouts.admin')

@section('content')
    @php $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.'); @endphp

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl">Rekap Bulanan</h1>
            <p class="mt-1 text-sm text-hk-mute">Ringkasan pesanan, pendapatan terverifikasi, dan utilisasi armada.</p>
        </div>

        <form method="GET" class="flex items-center gap-2">
            <input type="month" name="bulan" value="{{ $bulan }}" class="px-3 py-2 text-sm">
            <button type="submit"
                class="rounded-xl bg-hk-ink px-4 py-2 text-sm font-medium text-white hover:bg-black">
                Tampilkan
            </button>
        </form>
    </div>

    {{-- Ringkasan jumlah pesanan --}}
    <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        @foreach (['total' => 'Total pesanan', 'booked' => 'Booked', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $k => $l)
            <div class="panel">
                <div class="panel-card p-4">
                    <div class="label">{{ $l }}</div>
                    <div class="mono mt-2.5 text-3xl font-semibold tracking-tight text-hk-ink">
                        {{ $rekap['pesanan'][$k] }}
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Grafik perbandingan pendapatan 12 bulan pada tahun terpilih --}}
    <div class="mb-6">
        <x-admin.pendapatan-chart
            :tren="$tren"
            :judul="'Perbandingan pendapatan tahun ' . $tren['tahun']"
            subjudul="Bulan terpilih disorot gelap (kas lunas DP + Pelunasan)"
            tinggi="h-72"
        />
    </div>

    {{-- Pendapatan & Armada --}}
    <div class="mb-6 grid gap-6 md:grid-cols-2">
        <div class="panel">
            <span class="label">Pendapatan (pembayaran lunas)</span>
            <div class="panel-card p-5">
                <dl class="divide-y divide-hk-line text-sm">
                    <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0">
                        <dt class="text-hk-mute">Uang muka (DP)</dt>
                        <dd class="mono font-medium text-hk-ink">{{ $rp($rekap['pendapatan']['dp']) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-hk-mute">Pelunasan</dt>
                        <dd class="mono font-medium text-hk-ink">{{ $rp($rekap['pendapatan']['pelunasan']) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3 font-semibold">
                        <dt class="text-hk-ink">Total pendapatan</dt>
                        <dd class="mono text-base text-hk-ink">{{ $rp($rekap['pendapatan']['total']) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5 text-hk-mute">
                        <dt>Deposit ditahan (bukan pendapatan)</dt>
                        <dd class="mono">{{ $rp($rekap['pendapatan']['deposit_ditahan'] ?? 0) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5 last:pb-0 text-hk-mute">
                        <dt>Denda tercatat</dt>
                        <dd class="mono">{{ $rp($rekap['pendapatan']['denda_tercatat']) }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="panel">
            <span class="label">Utilisasi armada</span>
            <div class="panel-card p-5">
                <dl class="divide-y divide-hk-line text-sm">
                    <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0">
                        <dt class="text-hk-mute">Unit disewa</dt>
                        <dd class="mono font-semibold text-hk-ink">{{ $rekap['armada']['total_unit_disewa'] }} unit</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-hk-mute">Total hari sewa</dt>
                        <dd class="mono font-semibold text-hk-ink">{{ $rekap['armada']['total_hari_sewa'] }} hari</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5 last:pb-0">
                        <dt class="text-hk-mute">Tingkat utilisasi</dt>
                        <dd class="mono text-base font-semibold text-hk-ink">{{ $rekap['armada']['utilisasi_persen'] }}%</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    {{-- Performa per mobil --}}
    <div class="panel">
        <span class="label">Aktivitas per unit mobil</span>
        <div class="panel-card overflow-hidden">
            <div class="overflow-x-auto">
                <table style="box-shadow:none;border-radius:0">
                    <thead>
                        <tr>
                            <th>Mobil</th>
                            <th>Plat nomor</th>
                            <th class="!text-right">Jumlah sewa</th>
                            <th class="!text-right">Total hari</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekap['armada']['per_mobil'] as $m)
                            <tr>
                                <td class="font-medium text-hk-ink">{{ $m['nama'] ?? '-' }}</td>
                                <td class="mono text-hk-mute">{{ $m['plat_nomor'] ?? '-' }}</td>
                                <td class="mono text-right">{{ $m['jumlah_sewa'] }}</td>
                                <td class="mono text-right">{{ $m['total_hari'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="!py-10 text-center text-hk-mute">
                                    Tidak ada penyewaan tercatat pada bulan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
