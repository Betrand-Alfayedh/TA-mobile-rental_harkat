// Aset panel admin dimuat dari bundel sendiri (tanpa CDN), supaya tampilan tetap utuh saat offline.
import '@fontsource-variable/geist';
import '@fontsource-variable/geist-mono';
import Swal from 'sweetalert2';
import {
    Chart,
    BarController,
    LineController,
    BarElement,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
    Filler,
} from 'chart.js';

Chart.register(
    BarController,
    LineController,
    BarElement,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
    Filler
);

// Preset SweetAlert2 yang senada dengan tema monokrom hangat panel admin.
const HkSwal = Swal.mixin({
    buttonsStyling: true,
    reverseButtons: true,
    focusCancel: true,
});

window.Swal = HkSwal;

/** Dialog konfirmasi seragam (menggantikan window.confirm bawaan browser). */
window.hkConfirm = ({
    title = 'Konfirmasi tindakan',
    text = '',
    html = null,
    icon = 'question',
    confirmText = 'Ya, lanjutkan',
    cancelText = 'Batal',
    danger = false,
} = {}) => {
    const opts = {
        title,
        icon,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        customClass: danger ? { confirmButton: 'hk-swal-danger' } : {},
    };
    if (html) {
        opts.html = html;
    } else {
        opts.text = text;
    }
    return HkSwal.fire(opts);
};

/** Notifikasi toast ringkas di kanan atas. */
window.hkToast = (title, icon = 'success') =>
    HkSwal.fire({
        toast: true,
        position: 'top-end',
        icon,
        title,
        showConfirmButton: false,
        timer: 2600,
        timerProgressBar: true,
    });

/** Dialog peringatan/galat ringkas. */
window.hkAlert = (title, text = '', icon = 'error') =>
    HkSwal.fire({
        title,
        text,
        icon,
        confirmButtonText: 'Mengerti',
    });

// Intersep semua form dengan atribut data-confirm agar memakai modal Harkat, bukan confirm() bawaan browser.
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') {
        return;
    }
    e.preventDefault();
    const danger = form.dataset.confirmDanger === '1';
    window.hkConfirm({
        title: form.dataset.confirmTitle || 'Konfirmasi',
        text: form.dataset.confirm,
        icon: danger ? 'warning' : 'question',
        confirmText: form.dataset.confirmOk || (danger ? 'Ya, lanjutkan' : 'Ya, simpan'),
        danger,
    }).then((res) => {
        if (res.isConfirmed) {
            form.dataset.confirmed = '1';
            form.submit();
        }
    });
});

// ── Grafik interaktif perbandingan pendapatan bulanan (Chart.js, 100% offline) ──
const formatRupiah = (n) => 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');

const formatRingkas = (n) => {
    const v = Number(n) || 0;
    if (v === 0) return 'Rp 0';
    if (Math.abs(v) >= 1_000_000_000) return 'Rp ' + (v / 1_000_000_000).toFixed(1).replace(/\.0$/, '').replace('.', ',') + ' M';
    if (Math.abs(v) >= 1_000_000) return 'Rp ' + (v / 1_000_000).toFixed(1).replace(/\.0$/, '').replace('.', ',') + ' jt';
    if (Math.abs(v) >= 1_000) return 'Rp ' + Math.round(v / 1_000) + ' rb';
    return 'Rp ' + v;
};

function bangunKonfigurasiGrafik(canvas, payload, mode) {
    const items = payload.items || [];
    const labels = items.map((i) => (items.length > 8 ? i.label_pendek : i.label));
    const bulanAktif = payload.bulan_aktif;
    const isLine = mode === 'line';
    const isStacked = mode === 'rincian';

    let datasets;
    if (isStacked) {
        datasets = [
            {
                label: 'Uang Muka (DP)',
                data: items.map((i) => i.dp),
                backgroundColor: '#A8A59E',
                hoverBackgroundColor: '#86847D',
                borderRadius: { topLeft: 0, topRight: 0, bottomLeft: 4, bottomRight: 4 },
                maxBarThickness: 36,
            },
            {
                label: 'Pelunasan',
                data: items.map((i) => i.pelunasan),
                backgroundColor: '#17171A',
                hoverBackgroundColor: '#000000',
                borderRadius: { topLeft: 7, topRight: 7, bottomLeft: 0, bottomRight: 0 },
                maxBarThickness: 36,
            },
        ];
    } else if (isLine) {
        const ctx = canvas.getContext('2d');
        const grad = ctx.createLinearGradient(0, 0, 0, canvas.parentElement?.clientHeight || 240);
        grad.addColorStop(0, 'rgba(23, 23, 26, 0.14)');
        grad.addColorStop(1, 'rgba(23, 23, 26, 0.0)');
        datasets = [
            {
                label: 'Total Pendapatan',
                data: items.map((i) => i.total),
                borderColor: '#17171A',
                backgroundColor: grad,
                borderWidth: 2.25,
                tension: 0.32,
                fill: true,
                pointRadius: items.map((i) => (i.bulan === bulanAktif ? 5.5 : 3.5)),
                pointHoverRadius: 6.5,
                pointBackgroundColor: items.map((i) => (i.bulan === bulanAktif ? '#17171A' : '#FFFFFF')),
                pointBorderColor: '#17171A',
                pointBorderWidth: 2,
            },
        ];
    } else {
        datasets = [
            {
                label: 'Total Pendapatan',
                data: items.map((i) => i.total),
                backgroundColor: items.map((i) => (i.bulan === bulanAktif ? '#17171A' : '#D5D1C8')),
                hoverBackgroundColor: items.map((i) => (i.bulan === bulanAktif ? '#000000' : '#5B5A55')),
                borderRadius: 8,
                borderSkipped: 'bottom',
                maxBarThickness: 40,
            },
        ];
    }

    return {
        type: isLine ? 'line' : 'bar',
        data: { labels, datasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            animation: { duration: 420 },
            onHover: (event, elements) => {
                if (payload.rekapUrl) {
                    event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
                }
            },
            onClick: (_, elements) => {
                if (!elements.length || !payload.rekapUrl) return;
                const item = items[elements[0].index];
                if (item?.bulan) {
                    window.location.href = `${payload.rekapUrl}?bulan=${encodeURIComponent(item.bulan)}`;
                }
            },
            plugins: {
                legend: {
                    display: isStacked,
                    position: 'top',
                    align: 'end',
                    labels: {
                        boxWidth: 10,
                        boxHeight: 10,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        color: '#5B5A55',
                        font: { family: "'Geist Variable', Geist, sans-serif", size: 12 },
                    },
                },
                tooltip: {
                    backgroundColor: '#17171A',
                    titleColor: '#FFFFFF',
                    bodyColor: '#E5E5E5',
                    footerColor: '#A8A59E',
                    padding: 12,
                    cornerRadius: 10,
                    displayColors: isStacked,
                    titleFont: { family: "'Geist Variable', Geist, sans-serif", size: 12, weight: '600' },
                    bodyFont: { family: "'Geist Mono Variable', 'Geist Mono', monospace", size: 12 },
                    footerFont: { family: "'Geist Variable', Geist, sans-serif", size: 11 },
                    callbacks: {
                        title: (ctx) => items[ctx[0].dataIndex]?.label || '',
                        label: (ctx) => {
                            if (isStacked) {
                                return ` ${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}`;
                            }
                            const it = items[ctx.dataIndex];
                            return [
                                `Total: ${formatRupiah(it.total)}`,
                                `DP: ${formatRupiah(it.dp)} · Pelunasan: ${formatRupiah(it.pelunasan)}`,
                            ];
                        },
                        footer: (ctx) => {
                            const it = items[ctx[0].dataIndex];
                            const hint = payload.rekapUrl ? ' · Klik untuk lihat rekap' : '';
                            return `${it.pesanan} pesanan aktif${hint}`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    stacked: isStacked,
                    grid: { display: false },
                    border: { display: false },
                    ticks: {
                        color: (ctx) => (items[ctx.index]?.bulan === bulanAktif ? '#17171A' : '#86847D'),
                        font: (ctx) => ({
                            family: "'Geist Mono Variable', 'Geist Mono', monospace",
                            size: 11,
                            weight: items[ctx.index]?.bulan === bulanAktif ? '600' : '400',
                        }),
                    },
                },
                y: {
                    stacked: isStacked,
                    beginAtZero: true,
                    border: { display: false },
                    grid: { color: '#EFEDE8' },
                    ticks: {
                        maxTicksLimit: 5,
                        color: '#86847D',
                        font: { family: "'Geist Mono Variable', 'Geist Mono', monospace", size: 11 },
                        callback: (val) => formatRingkas(val),
                    },
                },
            },
        },
    };
}

function initAllPendapatanCharts() {
    document.querySelectorAll('[data-hk-pendapatan-chart]').forEach((wrap) => {
        const canvas = wrap.querySelector('canvas');
        const scriptEl = wrap.querySelector('script[type="application/json"]');
        if (!canvas || !scriptEl) return;

        let payload;
        try {
            payload = JSON.parse(scriptEl.textContent);
        } catch (err) {
            console.error('Gagal membaca data grafik pendapatan:', err);
            return;
        }

        let currentMode = 'total';
        let chart = new Chart(canvas, bangunKonfigurasiGrafik(canvas, payload, currentMode));

        wrap.querySelectorAll('[data-chart-mode]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const nextMode = btn.dataset.chartMode;
                if (nextMode === currentMode) return;
                currentMode = nextMode;

                wrap.querySelectorAll('[data-chart-mode]').forEach((b) => {
                    const active = b.dataset.chartMode === currentMode;
                    b.classList.toggle('bg-hk-ink', active);
                    b.classList.toggle('text-white', active);
                    b.classList.toggle('text-hk-mute', !active);
                    b.classList.toggle('hover:text-hk-ink', !active);
                });

                chart.destroy();
                chart = new Chart(canvas, bangunKonfigurasiGrafik(canvas, payload, currentMode));
            });
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAllPendapatanCharts);
} else {
    initAllPendapatanCharts();
}
