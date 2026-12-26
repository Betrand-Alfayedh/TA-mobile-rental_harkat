@extends('layouts.admin')

@section('content')
    @php
        $rp = fn($n) => 'Rp ' . number_format($n, 0, ',', '.');
        $badge = [
            0 => ['Belum dibayar', 'bg-gray-100 text-gray-700'],
            1 => ['Lunas', 'bg-green-100 text-green-700'],
            2 => ['Menunggu verifikasi', 'bg-amber-100 text-amber-700'],
        ];
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl">Pembayaran</h1>
        <p class="mt-1 text-sm text-hk-mute">Uang muka (DP), deposit jaminan, dan pelunasan dari setiap pesanan sewa.</p>
    </div>

    <x-admin.flash />

    <div class="overflow-x-auto rounded-2xl">
        <table>
            <thead>
                <tr>
                    <th>Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Jatuh tempo</th>
                    <th>Jenis</th>
                    <th class="!text-right">Jumlah</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $payment)
                    @php
                        $batal = $payment->booking->status == \App\Models\Booking::STATUS_CANCELED;
                        $st = (int) $payment->status_pembayaran;
                    @endphp
                    <tr>
                        <td>
                            <div class="font-semibold text-gray-900">#{{ $payment->booking->id }}</div>
                            <div class="whitespace-nowrap text-xs text-gray-500">{{ $payment->booking->tanggal_booking_format }}</div>
                        </td>
                        <td class="min-w-[8rem]">{{ $payment->booking->user->name }}</td>
                        <td class="min-w-[9rem]">{{ $payment->jatuh_tempo_format }}</td>
                        <td>
                            <span class="font-medium">{{ $payment->jenis_text }}</span>
                        </td>
                        <td class="whitespace-nowrap text-right font-semibold">{{ $rp($payment->jumlah) }}</td>
                        <td>
                            @if ($batal && $st !== 1)
                                <span class="inline-block whitespace-nowrap rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">Pesanan dibatalkan</span>
                            @else
                                <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge[$st][1] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ $badge[$st][0] ?? $payment->status_pembayaran_text }}
                                </span>
                            @endif
                            @if ($payment->foto_bukti)
                                <a href="{{ asset('storage/' . $payment->foto_bukti) }}" target="_blank"
                                    class="mt-1 block whitespace-nowrap text-xs font-medium text-hk-ink hover:underline">Lihat bukti bayar</a>
                            @endif
                        </td>
                        <td>
                            @if ($st == 2)
                                <div class="flex items-center gap-2">
                                    <form action="{{ route('admin.pembayaran.verifikasi', $payment->id) }}" method="POST"
                                        data-confirm="Verifikasi pembayaran ini? Pelanggan akan menerima invoice lewat email."
                                        data-confirm-title="Verifikasi pembayaran?"
                                        data-confirm-ok="Ya, verifikasi">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit"
                                            class="whitespace-nowrap rounded-lg bg-hk-ink px-3 py-1.5 text-xs font-medium text-white hover:bg-black">Verifikasi</button>
                                    </form>
                                    <button type="button"
                                        onclick="document.getElementById('tolak-{{ $payment->id }}').showModal()"
                                        class="rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50">Tolak</button>
                                </div>

                                <dialog id="tolak-{{ $payment->id }}" class="w-full max-w-md p-6">
                                    <form method="POST" action="{{ route('admin.pembayaran.tolak', $payment->id) }}">
                                        @csrf
                                        @method('PUT')
                                        <h3 class="text-lg font-semibold text-hk-ink">Tolak pembayaran</h3>
                                        <p class="mt-1 text-sm text-hk-mute">Pelanggan akan melihat catatan ini dan dapat mengunggah ulang bukti bayar.</p>
                                        <label class="label mt-4 mb-1.5 block">Alasan penolakan</label>
                                        <textarea name="catatan_admin" rows="3" class="w-full px-3 py-2 text-sm" placeholder="Contoh: Nominal transfer belum sesuai" required></textarea>
                                        <div class="mt-5 flex justify-end gap-2">
                                            <button type="button"
                                                onclick="document.getElementById('tolak-{{ $payment->id }}').close()"
                                                class="rounded-xl border border-hk-line bg-white px-4 py-2 text-sm font-medium text-hk-ink hover:bg-hk-panel">Batal</button>
                                            <button type="submit"
                                                class="rounded-xl bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">Tolak pembayaran</button>
                                        </div>
                                    </form>
                                </dialog>
                            @elseif ($st == 0 && !$batal)
                                <form action="{{ route('admin.pembayaran.lunas', $payment->id) }}" method="POST"
                                    class="flex flex-wrap items-center gap-2"
                                    data-confirm="Tandai pembayaran ini sudah lunas?"
                                    data-confirm-title="Tandai lunas?"
                                    data-confirm-ok="Ya, tandai lunas">
                                    @csrf
                                    @method('PUT')
                                    <select name="metode_pembayaran" class="px-2.5 py-1.5 text-xs">
                                        <option value="1">Tunai</option>
                                        <option value="2">Transfer</option>
                                        <option value="3">QRIS</option>
                                    </select>
                                    <button type="submit"
                                        class="whitespace-nowrap rounded-lg bg-hk-ink px-3 py-1.5 text-xs font-medium text-white hover:bg-black">Tandai lunas</button>
                                </form>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="!py-10 text-center text-gray-500">Belum ada pembayaran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
