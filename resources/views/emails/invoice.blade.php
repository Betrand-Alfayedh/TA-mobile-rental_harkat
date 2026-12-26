@php
    $rp = fn($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
    $noInvoice = 'INV-' . $booking->id . '-' . str_pad((string) $pembayaran->id, 4, '0', STR_PAD_LEFT);
    $tglTerbayar = $pembayaran->tanggal_pembayaran
        ? \Carbon\Carbon::parse($pembayaran->tanggal_pembayaran)->format('d M Y H:i')
        : now()->format('d M Y H:i');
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Pembayaran - Harkat Rent Car</title>
</head>

<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border:1px solid #e2e8f0; border-radius:16px; overflow:hidden;">
                    {{-- Header --}}
                    <tr>
                        <td style="padding:26px 32px 20px 32px; border-bottom:1px solid #e2e8f0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="vertical-align:middle;">
                                        <div style="font-size:19px; font-weight:700; color:#0f172a; letter-spacing:-0.3px;">Harkat Rent Car</div>
                                        <div style="font-size:12px; color:#64748b; margin-top:2px;">Layanan Rental Mobil Terpercaya Yogyakarta</div>
                                    </td>
                                    <td align="right" style="vertical-align:middle;">
                                        <span style="display:inline-block; padding:6px 14px; background-color:#ecfdf5; border:1px solid #bbf7d0; border-radius:8px; font-size:11px; font-weight:700; color:#059669; letter-spacing:0.5px;">
                                            TERBAYAR
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:28px 32px;">
                            <div style="font-size:18px; font-weight:700; color:#0f172a; margin-bottom:8px;">Invoice Pembayaran</div>
                            <p style="margin:0 0 20px 0; font-size:14px; line-height:1.6; color:#334155;">
                                Halo <strong>{{ $booking->user->name }}</strong>, terima kasih telah melakukan pembayaran. Berikut ringkasan transaksi Anda:
                            </p>

                            {{-- Meta box --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; margin-bottom:22px;">
                                <tr>
                                    <td style="padding:14px 18px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;">
                                            <tr>
                                                <td style="padding:4px 0; color:#64748b;">No. Invoice</td>
                                                <td align="right" style="padding:4px 0; font-weight:700; color:#0f172a;">{{ $noInvoice }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0; color:#64748b;">No. Pesanan</td>
                                                <td align="right" style="padding:4px 0; font-weight:700; color:#0f172a;">#{{ $booking->id }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0; color:#64748b;">Metode Pembayaran</td>
                                                <td align="right" style="padding:4px 0; font-weight:600; color:#0f172a;">{{ $metodeNama }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0; color:#64748b;">Jenis Pembayaran</td>
                                                <td align="right" style="padding:4px 0; font-weight:600; color:#0f172a;">{{ $pembayaran->jenis_text }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:8px 0 2px 0; border-top:1px solid #e2e8f0; color:#64748b;">Tanggal Terbayar</td>
                                                <td align="right" style="padding:8px 0 2px 0; border-top:1px solid #e2e8f0; font-weight:700; color:#16a34a;">{{ $tglTerbayar }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            {{-- Rincian Armada --}}
                            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; color:#94a3b8; margin-bottom:10px;">
                                Rincian Armada
                            </div>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; margin-bottom:20px;">
                                @foreach ($booking->details as $detail)
                                    @php
                                        $mulai = $detail->tanggal_sewa ? \Carbon\Carbon::parse($detail->tanggal_sewa)->format('d M Y H:i') : '-';
                                        $selesai = $detail->tanggal_kembali ? \Carbon\Carbon::parse($detail->tanggal_kembali)->format('d M Y H:i') : '-';
                                    @endphp
                                    <tr>
                                        <td style="padding:10px 0; border-top:1px solid #e2e8f0; font-size:13px;">
                                            <div style="font-weight:700; color:#0f172a;">{{ $detail->mobil->nama_mobil ?? 'Mobil' }}</div>
                                            <div style="font-size:12px; color:#64748b; margin-top:2px;">
                                                {{ $detail->pakai_supir ? 'Dengan Supir' : 'Lepas Kunci' }} &middot; {{ $mulai }} &ndash; {{ $selesai }}
                                            </div>
                                        </td>
                                        <td align="right" style="padding:10px 0; border-top:1px solid #e2e8f0; font-size:13px; font-weight:600; color:#0f172a; white-space:nowrap;">
                                            {{ $detail->lama_sewa }} hari
                                        </td>
                                    </tr>
                                @endforeach
                            </table>

                            {{-- Ringkasan Nominal --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #e2e8f0; padding-top:12px; font-size:13px;">
                                <tr>
                                    <td style="padding:4px 0; color:#64748b;">Total Harga Sewa</td>
                                    <td align="right" style="padding:4px 0; font-weight:600; color:#0f172a;">{{ $rp($booking->total_harga) }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:4px 0; color:#64748b;">Uang Muka (DP 50%)</td>
                                    <td align="right" style="padding:4px 0; font-weight:600; color:#0f172a;">{{ $rp($booking->uang_muka) }}</td>
                                </tr>
                                @if ((int) ($booking->nominal_deposit ?? 0) > 0)
                                    <tr>
                                        <td style="padding:4px 0; color:#64748b;">Deposit Jaminan</td>
                                        <td align="right" style="padding:4px 0; font-weight:600; color:#0f172a;">{{ $rp($booking->nominal_deposit) }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="padding:12px 0 4px 0; border-top:1px solid #e2e8f0; font-size:15px; font-weight:700; color:#0f172a;">Total Bayar</td>
                                    <td align="right" style="padding:12px 0 4px 0; border-top:1px solid #e2e8f0; font-size:17px; font-weight:700; color:#059669;">{{ $rp($pembayaran->jumlah) }}</td>
                                </tr>
                            </table>

                            <p style="margin:20px 0 24px 0; font-size:13px; line-height:1.6; color:#64748b;">
                                Invoice lengkap dalam format <strong>PDF</strong> sudah terlampir pada email ini.
                            </p>

                            {{-- Button --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center">
                                        <a href="{{ route('booking.index') }}"
                                            style="display:inline-block; padding:12px 28px; background-color:#0f172a; color:#ffffff; text-decoration:none; font-size:14px; font-weight:600; border-radius:10px;">
                                            Lihat Detail Booking
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="padding:18px 32px; background-color:#f8fafc; border-top:1px solid #e2e8f0; text-align:center; font-size:11.5px; line-height:1.6; color:#94a3b8;">
                            <strong style="color:#475569;">Harkat Rent Car</strong> &middot; WA: +6285222521995<br>
                            Jl. KH Ali Maksum No. 04, Palemsewu, Panggungharjo, Sewon, Bantul, DIY 55188
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
