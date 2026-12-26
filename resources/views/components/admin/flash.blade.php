@if (session('success'))
    <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.150ms
        class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50/80 px-4 py-3 text-sm text-emerald-900">
        <div class="flex items-start gap-2.5">
            <i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
        <button type="button" @click="show = false" aria-label="Tutup notifikasi"
            class="rounded-md p-0.5 text-emerald-700/70 hover:bg-emerald-100 hover:text-emerald-900">
            <i data-lucide="x" class="h-4 w-4"></i>
        </button>
    </div>
@endif

@if (session('error'))
    <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.150ms
        class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-red-200 bg-red-50/80 px-4 py-3 text-sm text-red-800">
        <div class="flex items-start gap-2.5">
            <i data-lucide="alert-circle" class="mt-0.5 h-4 w-4 shrink-0 text-red-600"></i>
            <span>{{ session('error') }}</span>
        </div>
        <button type="button" @click="show = false" aria-label="Tutup notifikasi"
            class="rounded-md p-0.5 text-red-700/70 hover:bg-red-100 hover:text-red-900">
            <i data-lucide="x" class="h-4 w-4"></i>
        </button>
    </div>
@endif
