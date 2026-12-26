<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Mobil;
use App\Models\Pembayaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuditSedangTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_upload_bukti_menyimpan_metode_bayar_dan_menghapus_foto_lama(): void
    {
        Storage::fake('public');
        $cust = User::factory()->create(['role' => 4, 'email_verified_at' => now()]);
        $booking = Booking::create([
            'user_id' => $cust->id, 'tanggal_booking' => now(),
            'asal_kota' => 1, 'jaminan' => 2, 'status' => Booking::STATUS_BOOKED,
            'total_harga' => 400000, 'uang_muka' => 200000,
        ]);
        $dp = Pembayaran::create([
            'booking_id' => $booking->id, 'jenis' => 1, 'jumlah' => 200000,
            'status_pembayaran' => 0, 'jatuh_tempo' => now()->addDay(),
        ]);

        // Upload pertama dengan Transfer (2)
        $this->actingAs($cust)->post(route('pembayaran.upload', $booking->id), [
            'bukti_bayar'       => UploadedFile::fake()->image('tf1.jpg'),
            'pembayaran_id'     => $dp->id,
            'metode_pembayaran' => 2,
        ])->assertRedirect(route('booking.index'));

        $foto1 = $dp->fresh()->foto_bukti;
        $this->assertSame(2, (int) $dp->fresh()->metode_pembayaran);
        Storage::disk('public')->assertExists($foto1);

        // Upload ulang dengan QRIS (3) → file lama dihapus
        $this->actingAs($cust)->post(route('pembayaran.upload', $booking->id), [
            'bukti_bayar'       => UploadedFile::fake()->image('qris2.png'),
            'pembayaran_id'     => $dp->id,
            'metode_pembayaran' => 3,
        ])->assertRedirect(route('booking.index'));

        $this->assertSame(3, (int) $dp->fresh()->metode_pembayaran);
        Storage::disk('public')->assertMissing($foto1);
        Storage::disk('public')->assertExists($dp->fresh()->foto_bukti);
    }

    public function test_booking_web_profil_tidak_lengkap_redirect_ke_edit_profil(): void
    {
        $cust = User::factory()->create([
            'role' => 4, 'email_verified_at' => now(),
            'alamat' => null, 'no_hp' => null, 'asal_kota' => null,
        ]);

        $this->actingAs($cust)->post(route('booking.store'), [])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('error');
    }

    public function test_laporan_pdf_admin_menghasilkan_pdf_dan_mengecualikan_booking_batal(): void
    {
        $admin = User::factory()->create(['role' => 2]);
        $cust  = User::factory()->create(['role' => 4]);
        $mobil = Mobil::factory()->create(['harga_sewa' => 500000, 'harga_all_in' => 700000, 'status' => 1, 'status_approval' => 1]);

        // Booking dibatalkan (tidak boleh merusak laporan)
        $batal = Booking::create([
            'user_id' => $cust->id, 'tanggal_booking' => now(),
            'asal_kota' => 1, 'jaminan' => 2, 'status' => Booking::STATUS_CANCELED,
            'total_harga' => 9999999, 'uang_muka' => 5000000,
        ]);
        BookingDetail::create([
            'booking_id' => $batal->id, 'mobil_id' => $mobil->id, 'pakai_supir' => 0,
            'tanggal_sewa' => now()->addDay(), 'tanggal_kembali' => now()->addDays(2),
            'lama_sewa' => 1, 'status' => Booking::STATUS_CANCELED,
        ]);

        // Booking selesai + pembayaran lunas
        $aktif = Booking::create([
            'user_id' => $cust->id, 'tanggal_booking' => now()->subDays(2),
            'asal_kota' => 1, 'jaminan' => 2, 'status' => Booking::STATUS_DONE,
            'total_harga' => 700000, 'uang_muka' => 350000,
        ]);
        BookingDetail::create([
            'booking_id' => $aktif->id, 'mobil_id' => $mobil->id, 'pakai_supir' => 1,
            'tanggal_sewa' => now()->subDay(), 'tanggal_kembali' => now()->subHours(12),
            'lama_sewa' => 1, 'status' => Booking::STATUS_DONE,
        ]);
        Pembayaran::create([
            'booking_id' => $aktif->id, 'jenis' => 1, 'jumlah' => 350000,
            'status_pembayaran' => 1, 'jatuh_tempo' => now()->subDay(),
        ]);

        $res = $this->actingAs($admin)->get(route('admin.laporan'))->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $res->headers->get('content-type'));
    }

    public function test_badge_menunggu_verifikasi_tidak_menghitung_booking_batal(): void
    {
        $admin = User::factory()->create(['role' => 2]);
        $cust  = User::factory()->create(['role' => 4]);

        $bBatal = Booking::create([
            'user_id' => $cust->id, 'tanggal_booking' => now(),
            'asal_kota' => 1, 'jaminan' => 1, 'status' => Booking::STATUS_CANCELED,
            'total_harga' => 400000, 'uang_muka' => 200000,
        ]);
        Pembayaran::create([
            'booking_id' => $bBatal->id, 'jenis' => 1, 'jumlah' => 200000,
            'status_pembayaran' => 2, 'foto_bukti' => 'bukti_bayar/x.jpg', 'jatuh_tempo' => now()->addDay(),
        ]);

        $bAktif = Booking::create([
            'user_id' => $cust->id, 'tanggal_booking' => now(),
            'asal_kota' => 1, 'jaminan' => 1, 'status' => Booking::STATUS_BOOKED,
            'total_harga' => 400000, 'uang_muka' => 200000,
        ]);
        Pembayaran::create([
            'booking_id' => $bAktif->id, 'jenis' => 1, 'jumlah' => 200000,
            'status_pembayaran' => 2, 'foto_bukti' => 'bukti_bayar/y.jpg', 'jatuh_tempo' => now()->addDay(),
        ]);

        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.perlu_tindakan.pembayaran_menunggu_verifikasi', 1);
    }

    public function test_detail_mobil_api_menolak_mobil_nonaktif_dan_profil_menolak_user_nonaktif(): void
    {
        $nonaktif = Mobil::factory()->create(['status' => 1, 'status_approval' => 1, 'aktif' => false]);
        $pending  = Mobil::factory()->create(['status' => 1, 'status_approval' => Mobil::APPROVAL_PENDING, 'aktif' => true]);
        $aktif    = Mobil::factory()->create(['status' => 1, 'status_approval' => 1, 'aktif' => true]);

        $this->getJson("/api/mobils/{$nonaktif->id}")->assertNotFound();
        $this->getJson("/api/mobils/{$pending->id}")->assertNotFound();
        $this->getJson("/api/mobils/{$aktif->id}")->assertOk();

        // User nonaktif ditolak di /api/me & PUT /api/me
        $custOff = User::factory()->create(['role' => 4, 'aktif' => false]);
        Sanctum::actingAs($custOff);
        $this->getJson('/api/me')->assertForbidden();
        $this->putJson('/api/me', ['name' => 'Coba'])->assertForbidden();

        // User aktif mendapat role & role_name saat PUT /api/me
        $custOn = User::factory()->create(['role' => 4, 'aktif' => true]);
        Sanctum::actingAs($custOn);
        $this->putJson('/api/me', ['name' => 'Nama Baru'])
            ->assertOk()
            ->assertJsonPath('data.role', 4)
            ->assertJsonPath('data.role_name', 'Customer');
    }
}
