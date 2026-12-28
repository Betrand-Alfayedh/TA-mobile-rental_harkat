@extends('layouts.admin')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl">Unit Mobil</h1>
            <p class="mt-1 text-sm text-hk-mute">Daftar seluruh armada. Klik lencana status untuk mengganti antara Tersedia dan Maintenance.</p>
        </div>
        <a href="{{ route('admin.mobil.create') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-hk-ink px-4 py-2.5 text-sm font-medium text-white hover:bg-black">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Tambah Unit Mobil
        </a>
    </div>

    <x-admin.flash />

    <div class="overflow-x-auto rounded-2xl">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Mobil</th>
                    <th>Plat Nomor</th>
                    <th>Merek</th>
                    <th>Tahun</th>
                    <th class="!text-right">Harga Sewa</th>
                    <th class="!text-right">Harga All In</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($mobils as $mobil)
                    <tr class="{{ $mobil->aktif ? '' : 'opacity-60' }}">
                        <td class="mono text-hk-mute">{{ $loop->iteration }}</td>
                        <td class="whitespace-nowrap font-medium text-hk-ink">
                            {{ $mobil->masterMobil->nama ?? '-' }}
                            @unless ($mobil->aktif)
                                <span class="ml-1.5 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">Nonaktif</span>
                            @endunless
                        </td>
                        <td class="mono whitespace-nowrap text-hk-ink">{{ $mobil->plat_nomor }}</td>
                        <td class="whitespace-nowrap">{{ $mobil->merk }}</td>
                        <td class="mono whitespace-nowrap text-hk-mute">{{ $mobil->tahun }}</td>
                        <td class="mono whitespace-nowrap text-right">Rp {{ number_format($mobil->harga_sewa, 0, ',', '.') }}</td>
                        <td class="mono whitespace-nowrap text-right">Rp {{ number_format($mobil->harga_all_in, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap">
                            @if (in_array($mobil->status, [\App\Models\Mobil::STATUS_RUSAK, \App\Models\Mobil::STATUS_MAINTENANCE, \App\Models\Mobil::STATUS_TERSEDIA]))
                                <button type="button"
                                    class="badge-toggle cursor-pointer rounded-full px-2.5 py-1 text-xs transition hover:opacity-80 {{ $mobil->status_badge_class }}"
                                    data-id="{{ $mobil->id }}" data-status="{{ $mobil->status }}"
                                    data-nama="{{ $mobil->masterMobil->nama ?? $mobil->plat_nomor }}"
                                    title="Klik untuk ubah status">
                                    {{ $mobil->status_text }}
                                </button>
                            @else
                                <span class="inline-block rounded-full px-2.5 py-1 text-xs {{ $mobil->status_badge_class }}">
                                    {{ $mobil->status_text }}
                                </span>
                            @endif
                            @if (($mobil->booking_aktif_count ?? 0) > 0)
                                <div class="mt-1">
                                    <a href="{{ route('admin.mobil.show', $mobil->id) }}"
                                        class="inline-flex items-center gap-1 text-[11px] font-medium text-amber-700 hover:underline">
                                        {{ $mobil->booking_aktif_count }} jadwal booking aktif
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <div class="flex items-center gap-2.5">
                                <a href="{{ route('admin.mobil.show', $mobil->id) }}" title="Lihat Detail"
                                    class="rounded-lg p-1 hover:bg-hk-panel">
                                    <i data-lucide="eye" class="h-4 w-4"></i>
                                </a>
                                <a href="{{ route('admin.mobil.edit', $mobil->id) }}" title="Edit"
                                    class="rounded-lg p-1 hover:bg-hk-panel">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                </a>
                                <x-admin.aktif-button :url="route('admin.mobil.aktif', $mobil->id)" :aktif="$mobil->aktif" :nama="$mobil->plat_nomor" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="!py-10 text-center text-hk-mute">Belum ada data unit mobil.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.badge-toggle').forEach((badge) => {
                badge.addEventListener('click', function () {
                    const mobilId = this.dataset.id;
                    const currentStatus = this.dataset.status;
                    const namaMobil = this.dataset.nama;
                    const badgeEl = this;

                    const nextStatusText = currentStatus == "{{ \App\Models\Mobil::STATUS_RUSAK }}"
                        ? 'Maintenance'
                        : (currentStatus == "{{ \App\Models\Mobil::STATUS_MAINTENANCE }}" ? 'Tersedia' : 'Maintenance');

                    window.hkConfirm({
                        title: 'Ubah status mobil?',
                        html: `Ubah status unit <b>${namaMobil}</b> menjadi <b>${nextStatusText}</b>?`,
                        icon: 'warning',
                        confirmText: 'Ya, ubah status',
                    }).then((result) => {
                        if (!result.isConfirmed) return;

                        fetch(`/admin/mobil/update-status/${mobilId}`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                        })
                            .then((res) => res.json())
                            .then((data) => {
                                if (data.success) {
                                    badgeEl.textContent = data.new_status;
                                    badgeEl.dataset.status = data.new_status_code;
                                    badgeEl.className =
                                        `badge-toggle cursor-pointer rounded-full px-2.5 py-1 text-xs transition hover:opacity-80 ${data.badge_class}`;
                                    window.hkToast(`Status ${namaMobil} diperbarui ke ${data.new_status}.`);
                                } else {
                                    window.hkAlert('Gagal memperbarui', data.message ?? 'Terjadi kesalahan.');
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
