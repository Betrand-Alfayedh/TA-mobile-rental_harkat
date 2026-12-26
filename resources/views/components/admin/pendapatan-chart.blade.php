@props([
    'tren',
    'judul' => 'Perbandingan Pendapatan Bulanan',
    'subjudul' => 'Pembayaran lunas (DP + Pelunasan), di luar deposit jaminan.',
    'tinggi' => 'h-64',
    'tautanRekap' => null,
])

@php
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $delta = $tren['perubahan_persen'];
    $payload = [
        'bulan_aktif' => $tren['bulan_aktif'],
        'items' => $tren['items'],
        'rekapUrl' => route('admin.rekap'),
    ];
    $jumlahBulan = count($tren['items']);
@endphp

<div class="panel min-w-0" data-hk-pendapatan-chart>
    <div class="flex flex-wrap items-center justify-between gap-2 px-3 pb-2.5 pt-2">
        <span class="label !p-0">{{ $judul }}</span>
        @if ($tautanRekap)
            <a href="{{ $tautanRekap }}" class="text-xs text-hk-mute hover:text-hk-ink">Lihat rekap bulanan</a>
        @else
            <span class="mono text-[11px] text-hk-mute">Klik batang untuk buka bulan</span>
        @endif
    </div>

    <div class="panel-card p-5">
        <div class="mb-5 flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-baseline gap-2.5">
                    <span class="mono text-2xl font-semibold tracking-tight text-hk-ink">
                        {{ $rp($tren['bulan_ini']) }}
                    </span>
                    @if ($delta !== null)
                        @php $naik = $delta >= 0; @endphp
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs {{ $naik ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                            {{ $naik ? '+' : '' }}{{ number_format($delta, 1, ',', '.') }}% vs bulan lalu
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-hk-mute">
                    {{ $subjudul }}
                    &middot; Total {{ $jumlahBulan }} bulan: <span class="mono font-medium text-hk-ink">{{ $rp($tren['total_periode']) }}</span>
                </p>
            </div>

            {{-- Pengalih tampilan grafik --}}
            <div class="inline-flex rounded-xl border border-hk-line bg-hk-panel p-0.5 text-xs font-medium">
                <button type="button" data-chart-mode="total"
                    class="rounded-[9px] bg-hk-ink px-3 py-1.5 text-white transition">
                    Total
                </button>
                <button type="button" data-chart-mode="rincian"
                    class="rounded-[9px] px-3 py-1.5 text-hk-mute transition hover:text-hk-ink">
                    DP &amp; Pelunasan
                </button>
                <button type="button" data-chart-mode="line"
                    class="rounded-[9px] px-3 py-1.5 text-hk-mute transition hover:text-hk-ink">
                    Tren Garis
                </button>
            </div>
        </div>

        <div class="relative w-full {{ $tinggi }}">
            <canvas aria-label="{{ $judul }}" role="img"></canvas>
        </div>

        <script type="application/json">@json($payload)</script>
    </div>
</div>
