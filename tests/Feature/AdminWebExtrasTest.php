<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\MasterMobil;
use App\Models\Mobil;
use App\Models\Pembayaran;
use App\Models\TipeMobil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Situs web admin: pesanan atas nama pelanggan, laporan PDF, serta jenis dan model mobil. */
class AdminWebExtrasTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 2]);
    }

    private function mobil(): Mobil
    {
        return Mobil::factory()->create(['status' => Mobil::STATUS_TERSEDIA, 'status_approval' => Mobil::APPROVAL_APPROVED]);
    }

    private function payload(User $pelanggan, Mobil $mobil, string $sewa, string $kembali): array
    {
        return [
            'pelanggan_id' => $pelanggan->id, 'asal_kota' => 1, 'jaminan' => 1,
            'mobils' => [['mobil_id' => $mobil->id, 'tanggal_sewa' => $sewa, 'tanggal_kembali' => $kembali, 'pakai_supir' => 0]],
        ];
    }

    private function waktu(string $modify): string
    {
        return now()->modify($modify)->format('Y-m-d\TH:i');
    }

    // ───────── Buat Pesanan oleh admin ─────────

    public function test_admin_creates_a_walk_in_booking_that_may_start_within_three_hours(): void
    {
        $pelanggan = User::factory()->create(['role' => 4]);
        $mobil = $this->mobil();

        $this->actingAs($this->admin())
            ->post(route('admin.booking.store'), $this->payload($pelanggan, $mobil, $this->waktu('+30 minutes'), $this->waktu('+2 days')))
            ->assertRedirect(route('admin.booking.index'))->assertSessionHas('success');

        $booking = Booking::where('user_id', $pelanggan->id)->firstOrFail();
        $this->assertSame(Booking::STATUS_BOOKED, (int) $booking->status);
        $this->assertSame((int) ($booking->total_harga / 2), (int) $booking->uang_muka);

        $dp = Pembayaran::where('booking_id', $booking->id)->firstOrFail();
        $this->assertTrue($dp->jatuh_tempo->greaterThanOrEqualTo(now()->addMinutes(59)), 'jatuh tempo DP minimal 1 jam dari sekarang');
    }

    public function test_admin_booking_rejects_a_past_start_and_a_return_before_the_start(): void
    {
        $pelanggan = User::factory()->create(['role' => 4]);
        $mobil = $this->mobil();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.booking.store'), $this->payload($pelanggan, $mobil, $this->waktu('-2 hours'), $this->waktu('+1 day')))
            ->assertSessionHasErrors('mobils.0.tanggal_sewa');

        $this->actingAs($admin)
            ->post(route('admin.booking.store'), $this->payload($pelanggan, $mobil, $this->waktu('+1 day'), $this->waktu('+1 hour')))
            ->assertSessionHasErrors('mobils.0.tanggal_kembali');

        $this->assertSame(0, Booking::count());
    }

    public function test_admin_booking_rejects_a_car_that_is_already_booked_on_those_dates(): void
    {
        $pelanggan = User::factory()->create(['role' => 4]);
        $mobil = $this->mobil();
        $admin = $this->admin();
        $data = $this->payload($pelanggan, $mobil, $this->waktu('+1 day'), $this->waktu('+3 days'));

        $this->actingAs($admin)->post(route('admin.booking.store'), $data)->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.booking.store'), $data)->assertSessionHasErrors('mobils');

        $this->assertSame(1, Booking::count());
    }

    public function test_admin_booking_rejects_an_inactive_customer_and_a_non_customer_account(): void
    {
        $mobil = $this->mobil();
        $admin = $this->admin();
        $nonaktif = User::factory()->create(['role' => 4, 'aktif' => false]);
        $sopir = User::factory()->create(['role' => 3]);

        $this->actingAs($admin)
            ->post(route('admin.booking.store'), $this->payload($nonaktif, $mobil, $this->waktu('+1 day'), $this->waktu('+2 days')))
            ->assertSessionHasErrors('pelanggan_id');
        $this->actingAs($admin)
            ->post(route('admin.booking.store'), $this->payload($sopir, $mobil, $this->waktu('+1 day'), $this->waktu('+2 days')))
            ->assertSessionHasErrors('pelanggan_id');

        $this->assertSame(0, Booking::count());
    }

    public function test_customer_cannot_create_a_booking_through_the_admin_site(): void
    {
        $pelanggan = User::factory()->create(['role' => 4]);

        $this->actingAs($pelanggan)
            ->post(route('admin.booking.store'), $this->payload($pelanggan, $this->mobil(), $this->waktu('+1 day'), $this->waktu('+2 days')));

        $this->assertSame(0, Booking::count());
    }

    // ───────── Laporan PDF ─────────

    public function test_admin_downloads_the_pdf_report_and_a_customer_cannot(): void
    {
        $this->actingAs($this->admin())->get(route('admin.laporan'))
            ->assertOk()->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition');

        $this->actingAs(User::factory()->create(['role' => 4]))->get(route('admin.laporan'))
            ->assertRedirect();
    }

    // ───────── Jenis dan model mobil ─────────

    public function test_admin_adds_and_edits_a_car_type(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.tipe-mobil.store'), ['nama_tipe' => 'Sedan'])->assertSessionHas('success');
        $tipe = TipeMobil::where('nama_tipe', 'Sedan')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.tipe-mobil.update', $tipe), ['nama_tipe' => 'Sedan Mewah'])->assertSessionHas('success');
        $this->assertSame('Sedan Mewah', $tipe->fresh()->nama_tipe);

        $this->actingAs($admin)->post(route('admin.tipe-mobil.store'), ['nama_tipe' => ''])->assertSessionHasErrors('nama_tipe');
    }

    public function test_admin_adds_a_car_model_and_a_duplicate_name_is_rejected(): void
    {
        $admin = $this->admin();
        $tipe = TipeMobil::create(['nama_tipe' => 'MPV']);

        $this->actingAs($admin)->post(route('admin.master-mobils.store'), ['nama' => 'Xenia', 'tipe_id' => $tipe->id])->assertSessionHas('success');
        $this->assertSame(1, MasterMobil::where('nama', 'Xenia')->count());

        $this->actingAs($admin)->post(route('admin.master-mobils.store'), ['nama' => 'Xenia', 'tipe_id' => $tipe->id])->assertSessionHasErrors('nama');
        $this->actingAs($admin)->post(route('admin.master-mobils.store'), ['nama' => 'Veloz', 'tipe_id' => 9999])->assertSessionHasErrors('tipe_id');
        $this->assertSame(1, MasterMobil::count());
    }
}
