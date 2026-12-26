@php
    $rp = fn($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
    $noInvoice = 'INV-' . $booking->id . '-' . str_pad((string) $pembayaran->id, 4, '0', STR_PAD_LEFT);
    $tglInvoice = $booking->tanggal_booking
        ? \Carbon\Carbon::parse($booking->tanggal_booking)->format('d M Y H:i')
        : now()->format('d M Y H:i');
    $tglJatuhTempo = $pembayaran->jatuh_tempo
        ? \Carbon\Carbon::parse($pembayaran->jatuh_tempo)->format('d M Y H:i')
        : '-';
    $tglTerbayar = $pembayaran->tanggal_pembayaran
        ? \Carbon\Carbon::parse($pembayaran->tanggal_pembayaran)->format('d M Y H:i')
        : now()->format('d M Y H:i');

    $status = (int) $pembayaran->status_pembayaran;
    [$badgeText, $badgeBg, $badgeBorder, $badgeColor] = match ($status) {
        1       => ['TERBAYAR', '#ecfdf5', '#bbf7d0', '#059669'],
        2       => ['MENUNGGU VERIFIKASI', '#fffbeb', '#fde68a', '#d97706'],
        default => ['BELUM BAYAR', '#f8fafc', '#cbd5e1', '#475569'],
    };

    $metodeCode = match ((int) $pembayaran->metode_pembayaran) {
        1       => 'TUNAI',
        2       => 'TRANSFER',
        3       => 'QRIS',
        default => 'BAYAR',
    };
    $metodeNama = match ((int) $pembayaran->metode_pembayaran) {
        1       => 'Tunai (Cash)',
        2       => 'Transfer Bank Mandiri',
        3       => 'QRIS',
        default => $pembayaran->metode_pembayaran_text ?? '-',
    };
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $noInvoice }}</title>
    <style>
        @page {
            margin: 34px 40px;
        }

        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #0f172a;
            margin: 0;
            padding: 0;
            line-height: 1.45;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .muted {
            color: #64748b;
        }

        .label-upper {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 0.9px;
            color: #94a3b8;
            text-transform: uppercase;
            margin: 0 0 8px 0;
        }

        .divider {
            border: 0;
            border-top: 1px solid #e2e8f0;
            margin: 22px 0 24px 0;
        }

        .brand-title {
            font-size: 19px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: -0.3px;
        }

        .brand-sub {
            font-size: 10px;
            color: #64748b;
            margin-top: 3px;
        }

        .brand-contact {
            font-size: 9px;
            color: #64748b;
            margin-top: 2px;
        }

        .invoice-heading {
            font-size: 25px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.5px;
            margin: 0 0 8px 0;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 16px;
            border-radius: 8px;
            font-size: 10.5px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .meta-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background-color: #f8fafc;
            padding: 13px 16px;
        }

        .meta-table td {
            padding: 3.5px 0;
            font-size: 10.5px;
        }

        .meta-key {
            color: #64748b;
        }

        .meta-val {
            text-align: right;
            font-weight: bold;
            color: #0f172a;
        }

        .meta-divider td {
            padding: 7px 0 3px 0;
            border-top: 1px solid #e2e8f0;
        }

        .pay-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 13px 16px;
            background-color: #ffffff;
        }

        .pay-icon-box {
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            background-color: #f8fafc;
            text-align: center;
            padding: 10px 8px;
            font-size: 10px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.6px;
        }

        .items-table {
            margin-top: 22px;
        }

        .items-table th {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 0.7px;
            color: #94a3b8;
            text-transform: uppercase;
            padding: 0 6px 10px 6px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        .items-table th.text-right {
            text-align: right;
        }

        .items-table th.text-center {
            text-align: center;
        }

        .items-table td {
            padding: 13px 6px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
            font-size: 11px;
        }

        .item-name {
            font-weight: bold;
            color: #0f172a;
            font-size: 11.5px;
        }

        .item-sub {
            font-size: 9.5px;
            color: #64748b;
            margin-top: 3px;
        }

        .summary-wrap {
            margin-top: 16px;
        }

        .summary-table td {
            padding: 4.5px 6px;
            font-size: 10.5px;
        }

        .summary-key {
            color: #64748b;
        }

        .summary-val {
            text-align: right;
            font-weight: bold;
            color: #0f172a;
        }

        .summary-total td {
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
            font-size: 13px;
            font-weight: bold;
        }

        .total-amount {
            text-align: right;
            font-size: 15px;
            font-weight: bold;
            color: #059669;
        }

        .footer {
            margin-top: 42px;
            padding-top: 14px;
            border-top: 1px solid #f1f5f9;
            font-size: 9px;
            color: #94a3b8;
            text-align: center;
            line-height: 1.6;
        }
    </style>
</head>

<body>
    {{-- Header --}}
    <table>
        <tr>
            <td style="width: 62%; vertical-align: top;">
                <table>
                    <tr>
                        <td style="width: 36px; vertical-align: middle; padding-right: 8px;">
                            <div style="width: 28px; padding: 6px 0; border-radius: 14px; background-color: #16a34a; color: #ffffff; text-align: center; line-height: 16px; font-size: 11px; font-weight: bold; letter-spacing: 0.3px;">HK</div>
                        </td>
                        <td style="vertical-align: middle;">
                            <span class="brand-title">Harkat Rent Car</span>
                        </td>
                    </tr>
                </table>
                <div class="brand-sub">Layanan Rental Mobil Terpercaya Yogyakarta</div>
                <div class="brand-contact">WA: +6285222521995 &nbsp;|&nbsp; {{ config('mail.from.address') }}</div>
            </td>
            <td style="width: 38%; vertical-align: top; text-align: right;">
                <div class="invoice-heading">INVOICE</div>
                <span class="status-badge"
                    style="background-color: {{ $badgeBg }}; border: 1px solid {{ $badgeBorder }}; color: {{ $badgeColor }};">
                    {{ $badgeText }}
                </span>
            </td>
        </tr>
    </table>

    <hr class="divider">

    {{-- Ditagihkan Kepada & Metadata Invoice --}}
    <table>
        <tr>
            <td style="width: 46%; vertical-align: top; padding-right: 18px;">
                <div class="label-upper">Ditagihkan Kepada</div>
                <div style="font-size: 14.5px; font-weight: bold; color: #0f172a; margin-bottom: 5px;">
                    {{ $booking->user->name }}
                </div>
                <div style="font-size: 10.5px; color: #64748b; margin-bottom: 3px;">
                    Email : {{ $booking->user->email }}
                </div>
                @if ($booking->user->no_hp)
                    <div style="font-size: 10.5px; color: #64748b; margin-bottom: 3px;">
                        No. HP : {{ $booking->user->no_hp }}
                    </div>
                @endif
                <div style="font-size: 10.5px; color: #64748b;">
                    Jaminan : {{ $booking->jaminan_label }}
                </div>
            </td>
            <td style="width: 54%; vertical-align: top;">
                <div class="meta-card">
                    <table class="meta-table">
                        <tr>
                            <td class="meta-key">No. Invoice</td>
                            <td class="meta-val">{{ $noInvoice }}</td>
                        </tr>
                        <tr>
                            <td class="meta-key">No. Pesanan</td>
                            <td class="meta-val">#{{ $booking->id }}</td>
                        </tr>
                        <tr>
                            <td class="meta-key">Tanggal Invoice</td>
                            <td class="meta-val">{{ $tglInvoice }}</td>
                        </tr>
                        <tr>
                            <td class="meta-key" style="padding-bottom: 8px;">Batas Pembayaran</td>
                            <td class="meta-val" style="padding-bottom: 8px;">{{ $tglJatuhTempo }}</td>
                        </tr>
                        <tr class="meta-divider">
                            <td class="meta-key">Tanggal Terbayar</td>
                            <td class="meta-val" style="color: #16a34a;">{{ $tglTerbayar }}</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    {{-- Informasi Pembayaran --}}
    <div style="margin-top: 24px;">
        <div class="label-upper">Informasi Pembayaran</div>
        <div class="pay-card">
            <table>
                <tr>
                    <td style="width: 82px; vertical-align: middle; padding-right: 16px;">
                        <div class="pay-icon-box">{{ $metodeCode }}</div>
                    </td>
                    <td style="vertical-align: middle;">
                        <div style="font-size: 14px; font-weight: bold; color: #0f172a;">{{ $metodeNama }}</div>
                        <div style="font-size: 10px; color: #64748b; margin-top: 2px;">
                            Jenis Pembayaran: {{ $pembayaran->jenis_text }}
                            @if ($pembayaran->keterangan)
                                &middot; {{ $pembayaran->keterangan }}
                            @endif
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    {{-- Rincian Item --}}
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 7%;">No</th>
                <th style="width: 45%;">Item</th>
                <th class="text-right" style="width: 18%;">Harga / Hari</th>
                <th class="text-center" style="width: 12%;">Lama</th>
                <th class="text-right" style="width: 18%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($booking->details as $detail)
                @php
                    $tarif = $detail->mobil?->getHargaPerHari((bool) $detail->pakai_supir) ?? 0;
                    $subtotal = $tarif * max(1, (int) $detail->lama_sewa);
                    $mulai = $detail->tanggal_sewa ? \Carbon\Carbon::parse($detail->tanggal_sewa)->format('d M Y H:i') : '-';
                    $selesai = $detail->tanggal_kembali ? \Carbon\Carbon::parse($detail->tanggal_kembali)->format('d M Y H:i') : '-';
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        <div class="item-name">{{ $detail->mobil->nama_mobil ?? 'Mobil' }}</div>
                        <div class="item-sub">
                            {{ $detail->pakai_supir ? 'Dengan Supir' : 'Lepas Kunci' }}
                            @if ($detail->mobil?->plat_nomor)
                                &middot; {{ $detail->mobil->plat_nomor }}
                            @endif
                        </div>
                        <div class="item-sub">{{ $mulai }} &ndash; {{ $selesai }}</div>
                    </td>
                    <td class="text-right">{{ $rp($tarif) }}</td>
                    <td class="text-center">{{ $detail->lama_sewa }} hari</td>
                    <td class="text-right">{{ $rp($subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Ringkasan Total --}}
    <table class="summary-wrap">
        <tr>
            <td style="width: 48%;"></td>
            <td style="width: 52%;">
                <table class="summary-table">
                    <tr>
                        <td class="summary-key">Subtotal Sewa</td>
                        <td class="summary-val">{{ $rp($booking->total_harga) }}</td>
                    </tr>
                    <tr>
                        <td class="summary-key">Uang Muka (DP 50%)</td>
                        <td class="summary-val">{{ $rp($booking->uang_muka) }}</td>
                    </tr>
                    @if ((int) ($booking->nominal_deposit ?? 0) > 0)
                        <tr>
                            <td class="summary-key">Deposit Jaminan</td>
                            <td class="summary-val">{{ $rp($booking->nominal_deposit) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="summary-key" style="padding-bottom: 8px;">Jenis Pembayaran</td>
                        <td class="summary-val" style="padding-bottom: 8px;">{{ $pembayaran->jenis_text }}</td>
                    </tr>
                    <tr class="summary-total">
                        <td style="color: #0f172a;">Total Bayar</td>
                        <td class="total-amount">{{ $rp($pembayaran->jumlah) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="footer">
        Jl. KH Ali Maksum No. 04, Palemsewu, Panggungharjo, Sewon, Bantul, DIY 55188<br>
        Invoice ini diterbitkan secara elektronik oleh sistem Harkat Rent Car dan sah tanpa tanda tangan.
    </div>
</body>

</html>
