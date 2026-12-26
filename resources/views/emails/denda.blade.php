@php
    $rp = fn($n) => 'Rp' . number_format((int) $n, 0, ',', '.');
    $totalDenda = (int) $pengembalian->nominal_denda;
    $jamTerlambat = $totalDenda > 0 ? (int) round($totalDenda / \App\Models\Pengembalian::DENDA_PER_JAM) : 0;
    $tglRencana = $detail->tanggal_kembali
        ? \Carbon\Carbon::parse($detail->tanggal_kembali)->translatedFormat('d F Y H:i')
        : '-';
    $tglAktual = ! empty($pengembalian->getAttributes()['tanggal_kembali_aktual'])
        ? $pengembalian->tanggal_kembali_aktual
        : '-';
    $tertutupDeposit = $sisaTagihanDenda <= 0;
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemberitahuan Denda Keterlambatan - Harkat Rent Car</title>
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
                                        <span style="display:inline-block; padding:6px 14px; background-color:#fef2f2; border:1px solid #fecaca; border-radius:8px; font-size:11px; font-weight:700; color:#dc2626; letter-spacing:0.5px;">
                                            DENDA KETERLAMBATAN
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:28px 32px;">
                            <div style="font-size:18px; font-weight:700; color:#0f172a; margin-bottom:8px;">Pemberitahuan Denda Keterlambatan</div>
                            <p style="margin:0 0 20px 0; font-size:14px; line-height:1.6; color:#334155;">
                                Halo <strong>{{ $booking->user->name }}</strong>, pengembalian kendaraan untuk pesanan <strong>#{{ $booking->id }}</strong> telah dicatat melewati batas waktu sewa. Berikut rincian denda keterlambatan Anda:
                            </p>

                            {{-- Detail Pengembalian --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; margin-bottom:22px;">
                                <tr>
                                    <td style="padding:14px 18px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;">
                                            <tr>
                                                <td style="padding:4px 0; color:#64748b;">No. Pesanan</td>
                                                <td align="right" style="padding:4px 0; font-weight:700; color:#0f172a;">#{{ $booking->id }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0; color:#64748b;">Unit Mobil</td>
                                                <td align="right" style="padding:4px 0; font-weight:600; color:#0f172a;">
                                                    {{ $detail->mobil->nama_mobil ?? 'Mobil' }}
                                                    @if ($detail->mobil?->plat_nomor)
                                                        ({{ $detail->mobil->plat_nomor }})
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0; color:#64748b;">Jadwal Kembali</td>
                                                <td align="right" style="padding:4px 0; font-weight:600; color:#0f172a;">{{ $tglRencana }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0; color:#64748b;">Kembali Aktual</td>
                                                <td align="right" style="padding:4px 0; font-weight:700; color:#dc2626;">{{ $tglAktual }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:8px 0 2px 0; border-top:1px solid #e2e8f0; color:#64748b;">Keterlambatan</td>
                                                <td align="right" style="padding:8px 0 2px 0; border-top:1px solid #e2e8f0; font-weight:700; color:#0f172a;">
                                                    {{ $jamTerlambat }} jam &times; {{ $rp(\App\Models\Pengembalian::DENDA_PER_JAM) }}
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            {{-- Rincian Nominal --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;">
                                <tr>
                                    <td style="padding:4px 0; color:#64748b;">Total Denda Keterlambatan</td>
                                    <td align="right" style="padding:4px 0; font-weight:600; color:#0f172a;">{{ $rp($totalDenda) }}</td>
                                </tr>
                                @if ($potonganDeposit > 0)
                                    <tr>
                                        <td style="padding:4px 0; color:#64748b;">Dipotong dari Deposit Jaminan</td>
                                        <td align="right" style="padding:4px 0; font-weight:600; color:#059669;">&minus; {{ $rp($potonganDeposit) }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="padding:12px 0 4px 0; border-top:1px solid #e2e8f0; font-size:15px; font-weight:700; color:#0f172a;">
                                        {{ $tertutupDeposit ? 'Status Denda' : 'Sisa Denda yang Harus Dibayar' }}
                                    </td>
                                    <td align="right" style="padding:12px 0 4px 0; border-top:1px solid #e2e8f0; font-size:17px; font-weight:700; color:{{ $tertutupDeposit ? '#059669' : '#dc2626' }};">
                                        {{ $tertutupDeposit ? 'Tertutup Deposit' : $rp($sisaTagihanDenda) }}
                                    </td>
                                </tr>
                            </table>

                            @if ($tertutupDeposit)
                                <p style="margin:20px 0 24px 0; font-size:13px; line-height:1.6; color:#64748b;">
                                    Seluruh denda telah dipotong dari uang deposit jaminan Anda. Sisa deposit (jika ada) akan dikembalikan oleh admin.
                                </p>
                            @else
                                <p style="margin:20px 0 24px 0; font-size:13px; line-height:1.6; color:#64748b;">
                                    Silakan segera lunasi tagihan denda tersebut melalui menu <strong>Booking</strong> di aplikasi Harkat Rent Car, atau bayar langsung kepada admin.
                                </p>
                            @endif

                            {{-- Button --}}
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center">
                                        <a href="{{ route('booking.index') }}"
                                            style="display:inline-block; padding:12px 28px; background-color:#0f172a; color:#ffffff; text-decoration:none; font-size:14px; font-weight:600; border-radius:10px;">
                                            {{ $tertutupDeposit ? 'Lihat Detail Booking' : 'Lihat & Bayar Tagihan' }}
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
