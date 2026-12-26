@props(['url', 'aktif', 'nama'])

{{-- Data tidak dihapus; hanya dinonaktifkan atau diaktifkan kembali. --}}
<form method="POST" action="{{ $url }}" class="inline"
    data-confirm="{{ ($aktif ? 'Nonaktifkan ' : 'Aktifkan kembali ') . $nama . '?' }}"
    data-confirm-title="{{ $aktif ? 'Nonaktifkan data?' : 'Aktifkan kembali?' }}"
    data-confirm-ok="{{ $aktif ? 'Ya, nonaktifkan' : 'Ya, aktifkan' }}"
    data-confirm-danger="{{ $aktif ? '1' : '0' }}">
    @csrf
    @method('PATCH')
    <button type="submit" title="{{ $aktif ? 'Nonaktifkan' : 'Aktifkan kembali' }}"
        class="text-xs font-medium hover:underline {{ $aktif ? 'text-red-600' : 'text-hk-ink' }}">
        {{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }}
    </button>
</form>
