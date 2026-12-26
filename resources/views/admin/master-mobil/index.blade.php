@extends('layouts.admin')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl">Model Mobil</h1>
            <p class="mt-1 text-sm text-hk-mute">Master model kendaraan beserta kelompok jenisnya.</p>
        </div>
        <a href="{{ route('admin.master-mobils.create') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-hk-ink px-4 py-2.5 text-sm font-medium text-white hover:bg-black">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Tambah Model Mobil
        </a>
    </div>

    <x-admin.flash />

    <div class="overflow-x-auto rounded-2xl">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Model</th>
                    <th>Jenis Mobil</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($masterMobils as $m)
                    <tr>
                        <td class="mono text-hk-mute">{{ $loop->iteration }}</td>
                        <td class="font-medium text-hk-ink">{{ $m->nama }}</td>
                        <td>
                            <select
                                class="tipe-select w-full max-w-xs cursor-pointer px-3 py-1.5 text-sm"
                                data-id="{{ $m->id }}"
                                data-nama="{{ $m->nama }}">
                                @foreach ($tipeMobils as $tipe)
                                    <option value="{{ $tipe->id }}" @selected($m->tipe_id == $tipe->id)>
                                        {{ $tipe->nama_tipe }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('admin.master-mobils.edit', $m->id) }}" title="Edit"
                                class="inline-flex rounded-lg p-1 hover:bg-hk-panel">
                                <i data-lucide="pencil" class="h-4 w-4"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="!py-10 text-center text-hk-mute">Belum ada data model mobil.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $masterMobils->links() }}
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.tipe-select').forEach((select) => {
                select.setAttribute('data-current', select.value);
                select.setAttribute('data-current-text', select.options[select.selectedIndex].text.trim());

                select.addEventListener('change', function () {
                    const id = this.dataset.id;
                    const tipeId = this.value;
                    const row = this.closest('tr');
                    const namaMobil = this.dataset.nama;
                    const newTipeText = this.options[this.selectedIndex].text.trim();
                    const oldTipeText = this.getAttribute('data-current-text');

                    window.hkConfirm({
                        title: 'Ubah jenis mobil?',
                        html: `Ubah jenis model <b>${namaMobil}</b> dari <b>${oldTipeText}</b> menjadi <b>${newTipeText}</b>?`,
                        icon: 'question',
                        confirmText: 'Ya, perbarui',
                    }).then((result) => {
                        if (!result.isConfirmed) {
                            this.value = this.getAttribute('data-current');
                            return;
                        }

                        fetch(`/admin/master-mobils/${id}/update-tipe`, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ tipe_id: tipeId }),
                        })
                            .then((res) => res.json())
                            .then((data) => {
                                if (data.success) {
                                    window.hkToast(data.message || 'Jenis mobil berhasil diperbarui.');
                                    row.classList.add('bg-emerald-50/60');
                                    setTimeout(() => row.classList.remove('bg-emerald-50/60'), 1200);
                                    this.setAttribute('data-current', tipeId);
                                    this.setAttribute('data-current-text', newTipeText);
                                } else {
                                    this.value = this.getAttribute('data-current');
                                    window.hkAlert('Gagal memperbarui', data.message || 'Terjadi kesalahan.');
                                }
                            })
                            .catch((err) => {
                                console.error(err);
                                this.value = this.getAttribute('data-current');
                                window.hkAlert('Terjadi kesalahan', 'Tidak dapat menghubungi server.');
                            });
                    });
                });
            });
        });
    </script>
@endpush
