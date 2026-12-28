@extends('layouts.admin')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl">Pesanan Sewa</h1>
            <p class="mt-1 text-sm text-hk-mute">Klik baris pesanan untuk melihat detail unit, konfirmasi jemput, atau kelola deposit.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.laporan') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-hk-line bg-white px-4 py-2.5 text-sm font-medium text-hk-ink hover:bg-hk-panel">
                <i data-lucide="file-down" class="h-4 w-4"></i>
                Unduh Laporan PDF
            </a>
            <a href="{{ route('admin.booking.create') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-hk-ink px-4 py-2.5 text-sm font-medium text-white hover:bg-black">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Buat Pesanan
            </a>
        </div>
    </div>

    <x-admin.flash />

    <form method="GET" action="{{ route('admin.booking.index') }}" class="mb-5 flex flex-wrap items-center gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama pelanggan atau nomor pesanan"
            class="w-72 px-3.5 py-2 text-sm">
        <select name="status" class="px-3.5 py-2 text-sm">
            <option value="">Semua status</option>
            @foreach ([1 => 'Booked', 2 => 'On going', 3 => 'Done', 0 => 'Canceled'] as $kode => $nama)
                <option value="{{ $kode }}" @selected(request('status') !== null && request('status') !== '' && (int) request('status') === $kode)>{{ $nama }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl bg-hk-ink px-4 py-2 text-sm font-medium text-white hover:bg-black">Cari</button>
        @if (request()->filled('q') || request()->filled('status'))
            <a href="{{ route('admin.booking.index') }}" class="px-2 text-sm text-hk-mute hover:text-hk-ink">Reset filter</a>
        @endif
    </form>

    <div class="overflow-x-auto rounded-2xl">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Pelanggan</th>
                    <th>Asal Kota</th>
                    <th>Unit</th>
                    <th>Jaminan</th>
                    <th class="!text-right">Uang Muka</th>
                    <th class="!text-right">Total Harga</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookings as $booking)
                    <tr class="cursor-pointer"
                        onclick="document.getElementById('detail-{{ $booking->id }}').classList.toggle('hidden')">
                        <td class="mono font-medium text-hk-ink">#{{ $booking->id }}</td>
                        <td class="font-medium text-hk-ink">{{ $booking->user->name ?? '-' }}</td>
                        <td>{{ $booking->asal_kota_label }}</td>
                        <td class="mono">{{ $booking->details->count() }}</td>
                        <td>
                            <div>{{ $booking->jaminan_label }}</div>
                            @if ($booking->nominal_deposit > 0)
                                <div class="mt-0.5 text-xs text-hk-mute">
                                    Deposit <span class="mono">{{ $booking->nominal_deposit_rp }}</span> &middot; {{ $booking->status_deposit_label }}
                                    @if ($booking->potongan_deposit > 0)
                                        (potong Rp {{ number_format((int) $booking->potongan_deposit, 0, ',', '.') }})
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="mono whitespace-nowrap text-right">{{ $booking->uang_muka_rp }}</td>
                        <td class="mono whitespace-nowrap text-right font-medium text-hk-ink">{{ $booking->total_harga_rp }}</td>
                        <td class="whitespace-nowrap">{!! $booking->status_badge !!}</td>
                    </tr>

                    {{-- Detail unit & aksi pesanan --}}
                    <tr id="detail-{{ $booking->id }}" class="hidden">
                        <td colspan="8" class="!bg-hk-panel/60 !p-4">
                            <div class="overflow-x-auto">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Mobil</th>
                                            <th>Sopir</th>
                                            <th>Jadwal Sewa</th>
                                            <th>Status Unit</th>
                                            <th>Mulai Sewa</th>
                                            <th>Kondisi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($booking->details as $detail)
                                            <tr>
                                                <td class="font-medium text-hk-ink">{{ $detail->mobil->masterMobil->nama ?? '-' }}</td>
                                                <td>
                                                    <x-pakai-supir-label :pakaiSupir="$detail->pakai_supir" :supir="$detail->supir"
                                                        :detail="$detail" />
                                                </td>
                                                <td class="whitespace-nowrap text-xs text-hk-mute">
                                                    {{ $detail->tanggal_mulai_format }} &ndash; {{ $detail->tanggal_selesai_format }}
                                                </td>
                                                <td class="whitespace-nowrap">{{ $detail->status_label }}</td>
                                                <td class="whitespace-nowrap">
                                                    @if ((int) $detail->status === \App\Models\Booking::STATUS_BOOKED && (int) $booking->status !== \App\Models\Booking::STATUS_CANCELED)
                                                        <form
                                                            action="{{ route('admin.booking.konfirmasiJemput', $detail->id) }}"
                                                            method="POST" class="konfirmasi-jemput-form inline">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="button"
                                                                class="konfirmasi-jemput-btn inline-flex items-center gap-1.5 rounded-lg bg-hk-ink px-3 py-1.5 text-xs font-medium text-white hover:bg-black"
                                                                data-customer="{{ $booking->user->name ?? '-' }}"
                                                                data-nama="{{ $detail->mobil->masterMobil->nama ?? '-' }}"
                                                                data-pakai-supir="{{ $detail->pakai_supir ? '1' : '0' }}"
                                                                data-supir="{{ $detail->supir?->user?->name ?? '' }}">
                                                                <i data-lucide="check" class="h-3.5 w-3.5 !stroke-white"></i>
                                                                {{ $detail->pakai_supir ? 'Konfirmasi Berangkat' : 'Konfirmasi Jemput' }}
                                                            </button>
                                                        </form>
                                                    @else
                                                        <span class="inline-block rounded-full px-2.5 py-0.5 text-xs {{ $detail->mobil->status_badge_class }}">
                                                            {{ $detail->mobil->status_text }}
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="whitespace-nowrap">
                                                    <a href="{{ route('admin.laporan-kondisi.show', $detail->id) }}"
                                                        class="text-xs font-medium text-hk-ink hover:underline">Laporan kondisi</a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                @if ((int) $booking->status_deposit === \App\Models\Booking::DEPOSIT_DITAHAN && in_array((int) $booking->status, [\App\Models\Booking::STATUS_DONE, \App\Models\Booking::STATUS_CANCELED], true))
                                    <form action="{{ route('admin.booking.refundDeposit', $booking->id) }}" method="POST"
                                        data-confirm="Tandai deposit sebesar Rp {{ number_format($booking->sisa_refund_deposit, 0, ',', '.') }} sudah dikembalikan ke pelanggan?"
                                        data-confirm-title="Kembalikan deposit?"
                                        data-confirm-ok="Ya, tandai dikembalikan">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-hk-ink px-3.5 py-1.5 text-xs font-medium text-white hover:bg-black">
                                            Kembalikan Deposit (Rp {{ number_format($booking->sisa_refund_deposit, 0, ',', '.') }})
                                        </button>
                                    </form>
                                @endif

                                @if ($booking->status == \App\Models\Booking::STATUS_BOOKED)
                                    <form action="{{ route('admin.booking.cancel', $booking->id) }}" method="POST"
                                        class="flex flex-wrap items-center gap-2"
                                        data-confirm="Batalkan pesanan #{{ $booking->id }}? Pelanggan akan menerima pemberitahuan lewat email."
                                        data-confirm-title="Batalkan pesanan?"
                                        data-confirm-ok="Ya, batalkan"
                                        data-confirm-danger="1">
                                        @csrf
                                        <input type="text" name="catatan" maxlength="200" placeholder="Alasan pembatalan (opsional)"
                                            class="w-64 px-3 py-1.5 text-xs">
                                        <button type="submit"
                                            class="rounded-lg border border-red-200 bg-white px-3.5 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50">
                                            Batalkan Pesanan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="!py-10 text-center text-hk-mute">
                            @if (request()->filled('q') || request()->filled('status'))
                                Tidak ada pesanan yang cocok. Ubah kata kunci atau pilih status lain.
                            @else
                                Belum ada pesanan. Buat pesanan pertama dengan tombol Buat Pesanan.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.konfirmasi-jemput-btn').forEach((btn) => {
                btn.addEventListener('click', function () {
                    const form = this.closest('form');
                    const url = form.action;
                    const csrfToken = form.querySelector('input[name="_token"]').value;
                    const namaMobil = this.dataset.nama;
                    const namaCustomer = this.dataset.customer;
                    const pakaiSupir = this.dataset.pakaiSupir === '1';
                    const namaSupir = (this.dataset.supir || '').trim();

                    const dialogTitle = pakaiSupir ? 'Konfirmasi keberangkatan?' : 'Konfirmasi penjemputan?';
                    const dialogHtml = pakaiSupir
                        ? `Konfirmasi bahwa <b>Sopir ${namaSupir || 'yang ditugaskan'}</b> telah membawa unit <b>${namaMobil}</b> untuk menjemput <b>${namaCustomer}</b>?`
                        : `Konfirmasi bahwa <b>${namaCustomer}</b> telah mengambil unit <b>${namaMobil}</b>?`;
                    const toastOk = pakaiSupir
                        ? `Keberangkatan unit ${namaMobil} bersama Sopir ${namaSupir || ''} dikonfirmasi.`
                        : `Unit ${namaMobil} telah dijemput oleh ${namaCustomer}.`;

                    window.hkConfirm({
                        title: dialogTitle,
                        html: dialogHtml,
                        icon: 'question',
                        confirmText: 'Ya, konfirmasi',
                    }).then((result) => {
                        if (!result.isConfirmed) return;

                        fetch(url, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({}),
                        })
                            .then((res) => res.json())
                            .then((data) => {
                                if (data.success) {
                                    window.hkToast(toastOk);

                                    const cell = btn.closest('td');
                                    const badge = document.createElement('span');
                                    badge.className = `inline-block rounded-full px-2.5 py-0.5 text-xs ${data.mobil_status_badge_class}`;
                                    badge.textContent = data.mobil_status_text;
                                    cell.innerHTML = '';
                                    cell.appendChild(badge);

                                    const detailRow = cell.closest('tr');
                                    detailRow.classList.add('bg-emerald-50/60');
                                    setTimeout(() => detailRow.classList.remove('bg-emerald-50/60'), 1200);
                                } else {
                                    window.hkAlert('Gagal konfirmasi', data.message || 'Terjadi kesalahan.');
                                }
                            })
                            .catch((err) => {
                                console.error(err);
                                window.hkAlert('Terjadi kesalahan', 'Tidak dapat menghubungi server.');
                            });
                    });
                });
            });
        });
    </script>
@endpush
