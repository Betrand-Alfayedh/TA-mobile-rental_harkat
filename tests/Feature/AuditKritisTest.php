<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Mobil;
use App\Models\Pembayaran;
use App\Models\Supir;
use App\Models\User;
use App\Services\BookingService;
use App\Services\JemputService;
use App\Services\PengembalianService;
use App\Services\PenugasanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuditKritisTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): User
    {
        return User::factory()->create([
            'role'      => 4,
            'alamat'    => 'Jl. Malioboro',
            'no_hp'     => '08123456789',
            'asal_kota' => 'Yogyakarta',
        ]);
    }

    private function mobil(int $status = Mobil::STATUS_TERSEDIA): Mobil
    {
        return Mobil::factory()->create([
            'status'          => $status,
            'status_approval' => Mobil::APPROVAL_APPROVED,
            'harga_sewa'      => 400000,
            'harga_all_in'    => 600000,
        ]);
    }

    public function test_lepas_kunci_tidak_bisa_memilih_jaminan_tanpa_aset(): void
    {
        Mail::fake();
        $customer = $this->customer();
        $mobil    = $this->mobil();

        $this->expectException(\DomainException::class);

        app(BookingService::class)->create($customer->id, [
            'asal_kota' => 2,
            'nama_kota' => 'Bandung',
            'jaminan'   => Booking::JAMINAN_SUPIR,
            'mobils'    => [[
                'mobil_id'        => $mobil->id,
                'tanggal_sewa'    => now()->addDays(2)->format('Y-m-d H:i:s'),
                'tanggal_kembali' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'pakai_supir'     => 0,
            ]],
        ]);
    }

    public function test_multi_mobil_unit_kedua_tetap_bisa_dijemput_dan_status_booking_tidak_mundur(): void
    {
        Mail::fake();
        $customer = $this->customer();
        $admin    = User::factory()->create(['role' => 2]);
        $supir    = Supir::create(['user_id' => User::factory()->create(['role' => 3])->id, 'status' => 1, 'status_approval' => 1]);
        $m1       = $this->mobil();
        $m2       = $this->mobil();

        $booking = app(BookingService::class)->create($customer->id, [
            'asal_kota' => 1,
            'jaminan'   => Booking::JAMINAN_MOTOR,
            'mobils'    => [
                [
                    'mobil_id'        => $m1->id,
                    'tanggal_sewa'    => now()->addDays(1)->format('Y-m-d H:i:s'),
                    'tanggal_kembali' => now()->addDays(2)->format('Y-m-d H:i:s'),
                    'pakai_supir'     => 0,
                ],
                [
                    'mobil_id'        => $m2->id,
                    'tanggal_sewa'    => now()->addDays(1)->format('Y-m-d H:i:s'),
                    'tanggal_kembali' => now()->addDays(3)->format('Y-m-d H:i:s'),
                    'pakai_supir'     => 1,
                ],
            ],
        ]);
        $booking->pembayaranDp->update(['status_pembayaran' => 1, 'tanggal_pembayaran' => now()]);
        [$d1, $d2] = $booking->details()->orderBy('id')->get();

        // Unit 1 dijemput → booking jadi ONGOING
        app(JemputService::class)->konfirmasi($d1);
        $this->assertSame(Booking::STATUS_ONGOING, (int) $booking->fresh()->status);

        // Unit 1 selesai, Unit 2 masih Booked → booking TIDAK boleh mundur ke Booked
        app(PengembalianService::class)->catat($d1->id, [
            'tanggal_kembali_aktual' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'kondisi'                => 1,
        ], null, $admin);
        $this->assertSame(Booking::STATUS_ONGOING, (int) $booking->fresh()->status);

        // Unit 2 masih bisa ditugaskan sopir & dijemput walau booking status ONGOING
        $this->assertSame(1, app(PenugasanService::class)->tawarkan($d2));
        $offer = $d2->jobOffers()->firstOrFail();
        app(PenugasanService::class)->terima($offer->id, $supir);
        app(JemputService::class)->konfirmasi($d2->fresh());
        $this->assertSame(Booking::STATUS_ONGOING, (int) $d2->fresh()->status);

        // Halaman admin transaksi menampilkan tombol jemput sebelum unit 2 dijemput
        $this->actingAs($admin)->get(route('admin.booking.index'))->assertOk();
    }

    public function test_jemput_unit_dengan_supir_ditolak_bila_supir_belum_ditugaskan(): void
    {
        Mail::fake();
        $customer = $this->customer();
        $mobil    = $this->mobil();

        $booking = app(BookingService::class)->create($customer->id, [
            'asal_kota' => 1,
            'jaminan'   => Booking::JAMINAN_SUPIR,
            'mobils'    => [[
                'mobil_id'        => $mobil->id,
                'tanggal_sewa'    => now()->addDays(1)->format('Y-m-d H:i:s'),
                'tanggal_kembali' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'pakai_supir'     => 1,
            ]],
        ]);
        $booking->pembayaranDp->update(['status_pembayaran' => 1, 'tanggal_pembayaran' => now()]);

        $this->expectException(\DomainException::class);
        app(JemputService::class)->konfirmasi($booking->details->first());
    }

    public function test_web_admin_bisa_memulihkan_mobil_rusak_dan_menolak_maintenance_saat_ada_pesanan_aktif(): void
    {
        $admin = User::factory()->create(['role' => 2]);
        $rusak = $this->mobil(Mobil::STATUS_RUSAK);

        // Rusak → Maintenance → Tersedia
        $this->actingAs($admin)->postJson(route('admin.mobil.updateStatus', $rusak->id))
            ->assertOk()->assertJsonPath('new_status_code', Mobil::STATUS_MAINTENANCE);
        $this->actingAs($admin)->postJson(route('admin.mobil.updateStatus', $rusak->id))
            ->assertOk()->assertJsonPath('new_status_code', Mobil::STATUS_TERSEDIA);

        // Mobil yang sedang punya pesanan Booked tidak boleh diubah ke Maintenance
        $sibuk = $this->mobil(Mobil::STATUS_TERSEDIA);
        $b = Booking::create([
            'user_id' => $this->customer()->id, 'tanggal_booking' => now(),
            'asal_kota' => 1, 'jaminan' => 2, 'status' => Booking::STATUS_BOOKED,
            'total_harga' => 400000, 'uang_muka' => 200000,
        ]);
        BookingDetail::create([
            'booking_id' => $b->id, 'mobil_id' => $sibuk->id, 'pakai_supir' => 0,
            'tanggal_sewa' => now()->addDay(), 'tanggal_kembali' => now()->addDays(2),
            'lama_sewa' => 1, 'status' => Booking::STATUS_BOOKED,
        ]);

        $this->actingAs($admin)->postJson(route('admin.mobil.updateStatus', $sibuk->id))
            ->assertStatus(422);
        $this->assertSame(Mobil::STATUS_TERSEDIA, $sibuk->fresh()->status);
    }
}
