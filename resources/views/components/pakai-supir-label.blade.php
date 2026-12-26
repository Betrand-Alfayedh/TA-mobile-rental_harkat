@props(['pakaiSupir', 'supir', 'detail'])

@if ($pakaiSupir == 0)
    <span class="inline-block rounded-full bg-gray-100 px-2.5 py-0.5 text-xs text-gray-700">
        Tanpa Sopir
    </span>
@elseif ($pakaiSupir == 2 || ($pakaiSupir == 1 && !$supir && $detail->menunggu_supir))
    <span class="inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-xs text-amber-700">
        Menunggu sopir
    </span>
@elseif ($pakaiSupir == 1 && !$supir)
    <div class="flex flex-wrap items-center gap-1.5">
        <span class="inline-block rounded-full bg-blue-100 px-2.5 py-0.5 text-xs text-blue-700">
            Belum ditugaskan
        </span>
        <form action="{{ route('admin.assignJob', ['bookingDtl' => $detail->id]) }}" method="POST"
            data-confirm="Kirim penawaran tugas ke semua sopir yang siap?"
            data-confirm-title="Tugaskan sopir?"
            data-confirm-ok="Ya, kirim tugas"
            class="inline-block">
            @csrf
            <button type="submit"
                class="rounded-lg bg-hk-ink px-2.5 py-1 text-xs font-medium text-white hover:bg-black">
                Tugaskan
            </button>
        </form>
    </div>
@elseif ($pakaiSupir == 1 && $detail->supir?->user?->name)
    <span class="inline-block rounded-full bg-green-100 px-2.5 py-0.5 text-xs text-green-700">
        Sopir: {{ $detail->supir->user->name }}
    </span>
@endif
