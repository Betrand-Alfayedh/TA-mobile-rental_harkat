<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\MasterMobil;
use App\Models\Mobil;
use App\Models\Pembayaran;
use App\Models\TipeMobil;
use App\Models\User;
use App\Notifications\DendaKeterlambatanNotification;
use App\Services\BookingService;
use App\Services\JemputService;
use App\Services\PembayaranService;
use App\Services\PengembalianService;
use App\Services\RekapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DepositTest extends TestCase
{
    use RefreshDatabase;

    private function buatMobil(string $namaTipe, int $deposit, int $hargaSewa = 400000): Mobil
    {
        $tipe   = TipeMobil::create(['nama_tipe' => $namaTipe, 'nominal_deposit' => $deposit]);
        $master = MasterMobil::create(['nama' => 'Model ' . $namaTipe, 'tipe_id' => $tipe->id]);

        return Mobil::factory()->create([
            'master_mobil_id' => $master->id,
            'harga_sewa'      => $hargaSewa,
            'harga_all_in'    => $hargaSewa + 200000,
            'status'          => Mobil::STATUS_TERSEDIA,
            'status_approval' => Mobil::APPROVAL_APPROVED,
        ]);
    }

    private function customerLengkap(): User
    {
        return User::factory()->create([
            'role'      => 4,
            'alamat'    => 'Jl. Kaliurang',
            'no_hp'     => '08123456789',
            'asal_kota' => 'Bandung',
        ]);
    }

    public function test_lepas_kunci_dengan_opsi_deposit_membuat_tagihan_sesuai_kelas_dan_tidak_masuk_omzet(): void
    {
        Mail::fake();
        Storage::fake('public');

        $customer = $this->customerLengkap();
        $admin    = User::factory()->create(['role' => 2]);
        $mobil    = $this->buatMobil('MPV', 750000, 500000);

        Sanctum::actingAs($customer);
        $res = $this->postJson('/api/bookings', [
            'asal_kota' => 2,
            'nama_kota' => 'Bandung',
            'jaminan'   => Booking::JAMINAN_DEPOSIT,
            'mobils'    => [[
                'mobil_id'        => $mobil->id,
                'tanggal_sewa'    => now()->addDays(2)->format('Y-m-d H:i:s'),
                'tanggal_kembali' => now()->addDays(4)->format('Y-m-d H:i:s'),
                'pakai_supir'     => 0,
            ]],
        ])->assertCreated();

        $booking = Booking::findOrFail($res->json('data.id'));
        $this->assertSame(1000000, (int) $booking->total_harga);
        $this->assertSame(500000, (int) $booking->uang_muka);
        $this->assertSame(750000, (int) $booking->nominal_deposit);

        $deposit = $booking->deposit;
        $this->assertNotNull($deposit);
        $this->assertSame(Pembayaran::JENIS_DEPOSIT, (int) $deposit->jenis);
        $this->assertSame(750000, (int) $deposit->jumlah);

        // Upload bukti deposit langsung (tanpa perlu menunggu DP)
        $this->post("/api/bookings/{$booking->id}/pembayaran/upload", [
            'bukti_bayar'   => UploadedFile::fake()->image('dep.png'),
            'pembayaran_id' => $deposit->id,
        ], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame(2, (int) $deposit->fresh()->status_pembayaran);

        // Jemput ditolak bila deposit belum diverifikasi (walau DP sudah lunas)
        $dp = $booking->pembayaranDp;
        $dp->update(['status_pembayaran' => 1, 'tanggal_pembayaran' => now()]);
        $this->expectException(\DomainException::class);
        app(JemputService::class)->konfirmasi($booking->details->first());
    }

    public function test_deposit_dipotong_denda_dan_rekap_memisahkan_deposit_dari_pendapatan(): void
    {
        Mail::fake();
        $customer = $this->customerLengkap();
        $admin    = User::factory()->create(['role' => 2]);
        $mobil    = $this->buatMobil('City Car', 250000, 350000);

        $booking = app(BookingService::class)->create($customer->id, [
            'asal_kota' => 2,
            'nama_kota' => 'Jakarta',
            'jaminan'   => Booking::JAMINAN_DEPOSIT,
            'mobils'    => [[
                'mobil_id'        => $mobil->id,
                'tanggal_sewa'    => now()->addDays(1)->format('Y-m-d H:i:s'),
                'tanggal_kembali' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'pakai_supir'     => 0,
            ]],
        ]);

        $svc = app(PembayaranService::class);
        $svc->tandaiLunas($booking->pembayaranDp, 2, $admin);
        $svc->tandaiLunas($booking->deposit, 2, $admin);
        $this->assertSame(Booking::DEPOSIT_DITAHAN, (int) $booking->fresh()->status_deposit);

        // Rekap: deposit tidak boleh masuk pendapatan.total
        $rekap = app(RekapService::class)->bulanan(now()->format('Y-m'));
        $this->assertSame((int) $booking->uang_muka, $rekap['pendapatan']['dp']);
        $this->assertSame(250000, $rekap['pendapatan']['deposit_ditahan']);
        $this->assertSame((int) $booking->uang_muka, $rekap['pendapatan']['total']);

        // Jemput berhasil setelah DP & deposit lunas
        $detail = $booking->details->first();
        app(JemputService::class)->konfirmasi($detail);

        // Terlambat 6 jam => denda Rp 300.000; potong deposit Rp 250.000, sisa Rp 50.000 masuk pelunasan
        $pelSebelum = (int) $booking->fresh()->pelunasan->jumlah;
        app(PengembalianService::class)->catat($detail->id, [
            'tanggal_kembali_aktual' => \Carbon\Carbon::parse($detail->tanggal_kembali)->addHours(6)->format('Y-m-d H:i:s'),
            'kondisi'                => 1,
        ], null, $admin);

        $booking->refresh();
        $this->assertSame(250000, (int) $booking->potongan_deposit);
        $this->assertSame(0, $booking->sisa_refund_deposit);
        $this->assertSame($pelSebelum + 50000, (int) $booking->pelunasan->jumlah);

        // Admin tandai deposit selesai dikembalikan
        $this->actingAs($admin)
            ->put(route('admin.booking.refundDeposit', $booking->id))
            ->assertSessionHas('success');
        $this->assertSame(Booking::DEPOSIT_DIKEMBALIKAN, (int) $booking->fresh()->status_deposit);
    }

    public function test_dengan_supir_dan_jaminan_motor_tidak_dikenakan_deposit(): void
    {
        Mail::fake();
        $customer = $this->customerLengkap();
        $mobil    = $this->buatMobil('Mini Bus', 1750000, 1100000);

        $bSupir = app(BookingService::class)->create($customer->id, [
            'asal_kota' => 2,
            'nama_kota' => 'Surabaya',
            'jaminan'   => Booking::JAMINAN_DEPOSIT,
            'mobils'    => [[
                'mobil_id'        => $mobil->id,
                'tanggal_sewa'    => now()->addDays(2)->format('Y-m-d H:i:s'),
                'tanggal_kembali' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'pakai_supir'     => 1,
            ]],
        ]);
        $this->assertSame(0, (int) $bSupir->nominal_deposit);
        $this->assertNull($bSupir->deposit);

        $bMotor = app(BookingService::class)->create($customer->id, [
            'asal_kota' => 1,
            'jaminan'   => Booking::JAMINAN_MOTOR,
            'mobils'    => [[
                'mobil_id'        => $mobil->id,
                'tanggal_sewa'    => now()->addDays(5)->format('Y-m-d H:i:s'),
                'tanggal_kembali' => now()->addDays(6)->format('Y-m-d H:i:s'),
                'pakai_supir'     => 0,
            ]],
        ]);
        $this->assertSame(0, (int) $bMotor->nominal_deposit);
        $this->assertNull($bMotor->deposit);
    }

    public function test_denda_terpisah_tampil_di_api_dan_kirim_notifikasi_email_ke_customer(): void
    {
        Mail::fake();
        Notification::fake();
        Storage::fake('public');

        $customer = $this->customerLengkap();
        $admin    = User::factory()->create(['role' => 2]);
        $mobil    = $this->buatMobil('City Car', 250000, 350000);

        $booking = app(BookingService::class)->create($customer->id, [
            'asal_kota' => 1,
            'jaminan'   => Booking::JAMINAN_MOTOR,
            'mobils'    => [[
                'mobil_id'        => $mobil->id,
                'tanggal_sewa'    => now()->addDays(1)->format('Y-m-d H:i:s'),
                'tanggal_kembali' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'pakai_supir'     => 0,
            ]],
        ]);

        $svc = app(PembayaranService::class);
        $svc->tandaiLunas($booking->pembayaranDp, 2, $admin);
        // Pelunasan dilunasi lebih dulu sebelum mobil dikembalikan
        $svc->tandaiLunas($booking->fresh()->pelunasan, 2, $admin);

        $detail = $booking->details->first();
        app(JemputService::class)->konfirmasi($detail);

        // Terlambat 3 jam => denda Rp 150.000 dibuat sebagai tagihan terpisah + email denda dikirim
        app(PengembalianService::class)->catat($detail->id, [
            'tanggal_kembali_aktual' => \Carbon\Carbon::parse($detail->tanggal_kembali)->addHours(3)->format('Y-m-d H:i:s'),
            'kondisi'                => 1,
        ], null, $admin);

        Notification::assertSentTo($customer, DendaKeterlambatanNotification::class, function ($n) {
            return $n->potonganDeposit === 0 && $n->sisaTagihanDenda === 150000;
        });

        // Relasi pelunasan & GET /api/bookings kini memunculkan tagihan denda yang belum lunas
        Sanctum::actingAs($customer);
        $res = $this->getJson('/api/bookings')->assertOk();
        $res->assertJsonPath('data.0.pelunasan.jumlah', 150000);
        $res->assertJsonPath('data.0.pelunasan.status_pembayaran', 0);
        $res->assertJsonPath('data.0.pelunasan.keterangan', 'Denda keterlambatan');

        // Customer bisa langsung unggah bukti bayar denda dari aplikasi
        $dendaId = $res->json('data.0.pelunasan.id');
        $this->post("/api/bookings/{$booking->id}/pembayaran/upload", [
            'bukti_bayar'   => UploadedFile::fake()->image('denda.png'),
            'pembayaran_id' => $dendaId,
        ], ['Accept' => 'application/json'])->assertOk();
    }
}
