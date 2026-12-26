<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Mobil;
use App\Models\Pembayaran;
use App\Models\User;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuditTinggiTest extends TestCase
{
    use RefreshDatabase;

    private function bookingDenganPembayaran(int $statusBooking = Booking::STATUS_BOOKED): Booking
    {
        $cust = User::factory()->create(['role' => 4]);

        return Booking::create([
            'user_id'         => $cust->id,
            'tanggal_booking' => now()->subDays(2),
            'asal_kota'       => 1,
            'jaminan'         => Booking::JAMINAN_DEPOSIT,
            'status'          => $statusBooking,
            'total_harga'     => 600000,
            'uang_muka'       => 300000,
            'nominal_deposit' => 250000,
        ]);
    }

    public function test_pembayaran_service_validasi_tolak_batal_verifikasi_pelunasan_dan_filter_deposit(): void
    {
        Mail::fake();
        Notification::fake();
        $admin = User::factory()->create(['role' => 2]);

        // 1) Tolak pada booking yang sudah dibatalkan → ditolak
        $bBatal = $this->bookingDenganPembayaran(Booking::STATUS_CANCELED);
        $pBatal = Pembayaran::create([
            'booking_id' => $bBatal->id, 'jenis' => Pembayaran::JENIS_DP,
            'jumlah' => 300000, 'status_pembayaran' => 2, 'foto_bukti' => 'bukti_bayar/a.jpg',
            'jatuh_tempo' => now()->addDay(),
        ]);
        try {
            app(PembayaranService::class)->tolak($pBatal, 'alasan', $admin);
            $this->fail('Seharusnya menolak tolak() pada booking batal.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('dibatalkan', $e->getMessage());
        }

        // 2) Verifikasi pelunasan sebelum DP lunas → ditolak
        $bAktif = $this->bookingDenganPembayaran();
        Pembayaran::create([
            'booking_id' => $bAktif->id, 'jenis' => Pembayaran::JENIS_DP,
            'jumlah' => 300000, 'status_pembayaran' => 0, 'jatuh_tempo' => now()->addDay(),
        ]);
        $pel = Pembayaran::create([
            'booking_id' => $bAktif->id, 'jenis' => Pembayaran::JENIS_PELUNASAN,
            'jumlah' => 300000, 'status_pembayaran' => 2, 'foto_bukti' => 'bukti_bayar/b.jpg',
            'jatuh_tempo' => now()->addDays(2),
        ]);
        try {
            app(PembayaranService::class)->verifikasi($pel, $admin);
            $this->fail('Seharusnya menolak verifikasi pelunasan saat DP belum lunas.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('DP terlebih dahulu', $e->getMessage());
        }

        // 3) API admin menerima filter jenis=3 (Deposit)
        Pembayaran::create([
            'booking_id' => $bAktif->id, 'jenis' => Pembayaran::JENIS_DEPOSIT,
            'jumlah' => 250000, 'status_pembayaran' => 0, 'jatuh_tempo' => now()->addDay(),
        ]);
        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/pembayaran?jenis=3')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.jenis', 3);
    }

    public function test_customer_tidak_bisa_self_cancel_saat_dp_pending_atau_deposit_sudah_diajukan(): void
    {
        // DP sedang menunggu verifikasi (2) → tidak boleh cancel sendiri
        $b1 = $this->bookingDenganPembayaran();
        Pembayaran::create([
            'booking_id' => $b1->id, 'jenis' => Pembayaran::JENIS_DP,
            'jumlah' => 300000, 'status_pembayaran' => 2, 'foto_bukti' => 'bukti_bayar/dp.jpg',
            'jatuh_tempo' => now()->addDay(),
        ]);
        $this->assertFalse($b1->fresh()->canBeCanceledByCustomer());

        Sanctum::actingAs($b1->user);
        $this->postJson("/api/bookings/{$b1->id}/cancel")->assertStatus(422);

        // DP belum dibayar tapi Deposit sudah ditahan / pending → tidak boleh cancel sendiri
        $b2 = $this->bookingDenganPembayaran();
        $b2->update(['status_deposit' => Booking::DEPOSIT_DITAHAN]);
        Pembayaran::create([
            'booking_id' => $b2->id, 'jenis' => Pembayaran::JENIS_DP,
            'jumlah' => 300000, 'status_pembayaran' => 0, 'jatuh_tempo' => now()->addDay(),
        ]);
        Pembayaran::create([
            'booking_id' => $b2->id, 'jenis' => Pembayaran::JENIS_DEPOSIT,
            'jumlah' => 250000, 'status_pembayaran' => 1, 'jatuh_tempo' => now()->addDay(),
        ]);
        $this->assertFalse($b2->fresh()->canBeCanceledByCustomer());
    }

    public function test_google_login_menolak_akun_nonaktif_dan_menerbitkan_token_berbatas_waktu(): void
    {
        config(['services.google.mobile_client_id' => 'test-aud']);

        // Akun nonaktif → 403
        User::factory()->create(['email' => 'off@example.test', 'role' => 4, 'aktif' => false]);
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud'            => 'test-aud',
                'email'          => 'off@example.test',
                'name'           => 'Nonaktif',
                'sub'            => 'sub-off',
                'email_verified' => 'true',
            ]),
        ]);
        $this->postJson('/api/auth/google/token', ['id_token' => 'fake'])->assertForbidden();

        // Akun baru → auto-verified + token 7 hari ber-ability customer
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud'            => 'test-aud',
                'email'          => 'baru@example.test',
                'name'           => 'Pelanggan Baru',
                'sub'            => 'sub-baru',
                'email_verified' => 'true',
            ]),
        ]);
        $this->postJson('/api/auth/google/token', ['id_token' => 'fake'])->assertOk();
        $baru = User::where('email', 'baru@example.test')->firstOrFail();
        $this->assertNotNull($baru->email_verified_at);
        $token = $baru->tokens()->firstOrFail();
        $this->assertNotNull($token->expires_at);
        $this->assertSame(['customer'], $token->abilities);
    }

    public function test_halaman_pengembalian_tidak_duplikat_dan_hanya_menampilkan_unit_ongoing(): void
    {
        $admin = User::factory()->create(['role' => 2]);
        $b     = $this->bookingDenganPembayaran(Booking::STATUS_ONGOING);
        $mDone = Mobil::factory()->create(['plat_nomor' => 'AB 7001 HA', 'status' => Mobil::STATUS_MAINTENANCE, 'status_approval' => 1]);
        $mOut  = Mobil::factory()->create(['plat_nomor' => 'AB 7002 HA', 'status' => Mobil::STATUS_DISEWA, 'status_approval' => 1]);

        // 2 baris jenis=2 (pelunasan + denda) — sebelumnya bikin halaman index duplikat
        Pembayaran::create(['booking_id' => $b->id, 'jenis' => 2, 'jumlah' => 300000, 'status_pembayaran' => 1, 'jatuh_tempo' => now()]);
        Pembayaran::create(['booking_id' => $b->id, 'jenis' => 2, 'jumlah' => 100000, 'status_pembayaran' => 0, 'keterangan' => 'Denda keterlambatan', 'jatuh_tempo' => now()->addDays(3)]);

        BookingDetail::create([
            'booking_id' => $b->id, 'mobil_id' => $mDone->id, 'pakai_supir' => 0,
            'tanggal_sewa' => now()->subDays(2), 'tanggal_kembali' => now()->subDay(),
            'lama_sewa' => 1, 'status' => Booking::STATUS_DONE,
        ]);
        BookingDetail::create([
            'booking_id' => $b->id, 'mobil_id' => $mOut->id, 'pakai_supir' => 0,
            'tanggal_sewa' => now()->subDays(2), 'tanggal_kembali' => now()->addDay(),
            'lama_sewa' => 3, 'status' => Booking::STATUS_ONGOING,
        ]);

        // Index hanya muncul 1 kali & hanya menampilkan unit ONGOING (AB 7002 HA)
        $index = $this->actingAs($admin)->get(route('admin.pengembalian.index'))->assertOk();
        $index->assertSee('AB 7002 HA')->assertDontSee('AB 7001 HA');

        // Show hanya menampilkan unit ONGOING di dropdown
        $show = $this->actingAs($admin)->get(route('admin.pengembalian.show', $b->id))->assertOk();
        $show->assertSee('AB 7002 HA')->assertDontSee('AB 7001 HA');
    }
}
