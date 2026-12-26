<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Booking extends Model
{
    use HasFactory;

    /** 
     * ==============================
     *  Status Constants
     * ==============================
     */
    const STATUS_CANCELED = 0;
    const STATUS_BOOKED   = 1;
    const STATUS_ONGOING  = 2;
    const STATUS_DONE     = 3;

    const JAMINAN_DEPOSIT = 1; // KTP, SIM A & Deposit Uang
    const JAMINAN_MOTOR   = 2; // KTP, Motor & STNK
    const JAMINAN_SUPIR   = 3; // Tanpa jaminan aset (dengan supir)

    const DEPOSIT_TIDAK_ADA    = 0;
    const DEPOSIT_DITAHAN      = 1;
    const DEPOSIT_DIKEMBALIKAN = 2;

    /** 
     * ==============================
     *  Mass Assignment
     * ==============================
     */
    protected $fillable = [
        'user_id',
        'pakai_supir',
        'asal_kota',
        'nama_kota',
        'tanggal_booking',
        'status',       // 0=canceled, 1=booked, 2=ongoing, 3=done
        'jaminan',
        'uang_muka',
        'nominal_deposit',
        'potongan_deposit',
        'status_deposit',
        'total_harga',
    ];

    /** 
     * ==============================
     *  Appends (Virtual Attributes)
     * ==============================
     */
    protected $appends = [
        'asal_kota_label',
        'jaminan_label',
        'tanggal_booking_format',
        'total_harga_rp',
        'uang_muka_rp',
        'nominal_deposit_rp',
        'status_deposit_label',
        'status_label',
        'status_badge',
    ];

    /** 
     * ==============================
     *  Relationships
     * ==============================
     */
    /** Customer hanya boleh membatalkan sendiri selama masih "booked" serta DP & deposit belum dibayar/sedang diverifikasi. */
    public function canBeCanceledByCustomer(): bool
    {
        return (int) $this->status === self::STATUS_BOOKED
            && ! in_array((int) $this->pembayaranDp?->status_pembayaran, [1, 2], true)
            && (int) $this->status_deposit !== self::DEPOSIT_DITAHAN
            && ! in_array((int) $this->deposit?->status_pembayaran, [1, 2], true);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function details()
    {
        return $this->hasMany(BookingDetail::class);
    }
    public function pembayarans()
    {
        return $this->hasMany(Pembayaran::class);
    }
    public function pembayaranDp()
    {
        return $this->hasOne(Pembayaran::class)->where('jenis', 1);
    }
    public function pelunasan()
    {
        // Prioritaskan tagihan pelunasan/denda yang belum lunas (0/2) agar tagihan denda terpisah muncul di aplikasi.
        return $this->hasOne(Pembayaran::class)
            ->where('jenis', Pembayaran::JENIS_PELUNASAN)
            ->orderByRaw('CASE WHEN status_pembayaran = 1 THEN 1 ELSE 0 END')
            ->orderByDesc('id');
    }
    public function deposit()
    {
        return $this->hasOne(Pembayaran::class)->where('jenis', Pembayaran::JENIS_DEPOSIT);
    }


    /** 
     * ==============================
     *  Helpers (Static)
     * ==============================
     */
    public static function getStatusLabel($status): string
    {
        return match ($status) {
            self::STATUS_CANCELED => 'Canceled',
            self::STATUS_BOOKED   => 'Booked',
            self::STATUS_ONGOING  => 'On going',
            self::STATUS_DONE     => 'Done',
            default               => 'Unknown',
        };
    }

    /** 
     * ==============================
     *  Accessors
     * ==============================
     */

    // Label Kota
    protected function asalKotaLabel(): Attribute
    {
        return Attribute::get(
            fn() =>
            $this->asal_kota == 1 ? 'Yogyakarta' : $this->nama_kota
        );
    }
    protected function tanggalBookingFormat(): Attribute
    {
        return Attribute::get(fn() => $this->tanggal_booking
            ? Carbon::parse($this->tanggal_booking)->translatedFormat('l, d F Y H:i')
            : null);
    }

    // Label Jaminan
    protected function jaminanLabel(): Attribute
    {
        return Attribute::get(fn() => match ((int) $this->jaminan) {
            self::JAMINAN_DEPOSIT => 'KTP, SIM A & Deposit Uang',
            self::JAMINAN_MOTOR   => 'KTP, Motor & STNK',
            self::JAMINAN_SUPIR   => 'Tanpa Jaminan Aset (Dengan Supir)',
            default => '-',
        });
    }

    protected function nominalDepositRp(): Attribute
    {
        return Attribute::get(
            fn() => 'Rp ' . number_format((int) ($this->nominal_deposit ?? 0), 0, ',', '.')
        );
    }

    protected function statusDepositLabel(): Attribute
    {
        return Attribute::get(fn() => match ((int) $this->status_deposit) {
            self::DEPOSIT_DITAHAN      => 'Ditahan',
            self::DEPOSIT_DIKEMBALIKAN => ((int) $this->potongan_deposit > 0) ? 'Dikembalikan (Dipotong Denda)' : 'Dikembalikan Penuh',
            default                    => ((int) $this->nominal_deposit > 0) ? 'Menunggu Pembayaran' : 'Tidak Ada',
        });
    }

    public function getSisaRefundDepositAttribute(): int
    {
        return max(0, (int) $this->nominal_deposit - (int) $this->potongan_deposit);
    }

    // Format Harga
    protected function totalHargaRp(): Attribute
    {
        return Attribute::get(
            fn() =>
            $this->total_harga !== null
                ? 'Rp ' . number_format($this->total_harga, 0, ',', '.')
                : '-'
        );
    }

    protected function uangMukaRp(): Attribute
    {
        return Attribute::get(
            fn() =>
            $this->uang_muka !== null
                ? 'Rp ' . number_format($this->uang_muka, 0, ',', '.')
                : '-'
        );
    }

    // Status
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn() => self::getStatusLabel($this->status));
    }

    protected function statusBadge(): Attribute
    {
        return Attribute::get(fn() => match ($this->status) {
            self::STATUS_CANCELED => '<span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-700">Canceled</span>',
            self::STATUS_BOOKED   => '<span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-700">Booked</span>',
            self::STATUS_ONGOING  => '<span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-700">On going</span>',
            self::STATUS_DONE     => '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">Done</span>',
            default               => '<span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-700">Unknown</span>',
        });
    }
    // Accessor: status dihitung dari details
    protected function computedStatus(): Attribute
    {
        return Attribute::make(
            get: function () {
                $details = $this->details;

                if ($details->every(fn($d) => $d->status_detail === 0)) {
                    return 'Canceled';
                }

                if ($details->every(fn($d) => $d->status_detail === 3)) {
                    return 'Done';
                }

                if ($details->contains(fn($d) => $d->status_detail === 2)) {
                    return 'Ongoing';
                }

                return 'Booked'; // default kalau baru dibuat
            }
        );
    }
}
