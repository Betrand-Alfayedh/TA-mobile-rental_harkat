<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\LaporanKondisi;
use App\Models\Mobil;
use App\Models\Pembayaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Situs web admin: verifikasi dan penolakan bukti pembayaran, serta laporan kondisi kendaraan. */
class AdminWebBuktiLaporanTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 2]);
    }

    /** Pesanan satu unit dengan tagihan DP; $dp: 0 belum bayar, 2 menunggu verifikasi (ada bukti). */
    private function pesanan(int $dp = 2, int $status = Booking::STATUS_BOOKED): BookingDetail
    {
        $pelanggan = User::factory()->create(['role' => 4]);
        $mobil = Mobil::factory()->create(['status' => Mobil::STATUS_TERSEDIA, 'status_approval' => Mobil::APPROVAL_APPROVED]);
        $booking = Booking::create(['user_id' => $pelanggan->id, 'tanggal_booking' => now()->subDay(), 'asal_kota' => 1,
            'jaminan' => 1, 'status' => $status, 'total_harga' => 200000, 'uang_muka' => 100000]);
        Pembayaran::create(['booking_id' => $booking->id, 'jenis' => 1, 'jumlah' => 100000, 'status_pembayaran' => $dp,
            'foto_bukti' => $dp === 2 ? 'bukti_bayar/bukti.jpg' : null, 'jatuh_tempo' => now()->addDays(2)]);

        return BookingDetail::create(['booking_id' => $booking->id, 'mobil_id' => $mobil->id, 'pakai_supir' => 0,
            'tanggal_sewa' => now()->addDays(3), 'tanggal_kembali' => now()->addDays(4), 'lama_sewa' => 1, 'status' => $status]);
    }

    private function dp(BookingDetail $detail): Pembayaran
    {
        return Pembayaran::where('booking_id', $detail->booking_id)->where('jenis', 1)->firstOrFail();
    }

    // ───────── verifikasi bukti ─────────

    public function test_admin_verifies_a_payment_proof_and_the_pelunasan_bill_is_created(): void
    {
        Mail::fake();
        $detail = $this->pesanan(2);

        $this->actingAs($this->admin())->put(route('admin.pembayaran.verifikasi', $this->dp($detail)))->assertSessionHas('success');

        $this->assertSame(1, (int) $this->dp($detail)->status_pembayaran);
        $this->assertSame(1, Pembayaran::where('booking_id', $detail->booking_id)->where('jenis', 2)->count());
    }

    public function test_verification_is_refused_without_a_proof_or_for_a_canceled_booking(): void
    {
        Mail::fake();
        $admin = $this->admin();

        $tanpaBukti = $this->pesanan(0);
        $this->actingAs($admin)->put(route('admin.pembayaran.verifikasi', $this->dp($tanpaBukti)))->assertSessionHas('error');
        $this->assertSame(0, (int) $this->dp($tanpaBukti)->status_pembayaran);

        $batal = $this->pesanan(2, Booking::STATUS_CANCELED);
        $this->actingAs($admin)->put(route('admin.pembayaran.verifikasi', $this->dp($batal)))->assertSessionHas('error');
        $this->assertSame(2, (int) $this->dp($batal)->status_pembayaran);
    }

    // ───────── penolakan bukti ─────────

    public function test_admin_rejects_a_proof_with_a_reason_and_the_customer_can_pay_again(): void
    {
        Mail::fake();
        $detail = $this->pesanan(2);

        $this->actingAs($this->admin())
            ->put(route('admin.pembayaran.tolak', $this->dp($detail)), ['catatan_admin' => 'Nominal tidak sesuai'])
            ->assertSessionHas('error');

        $dp = $this->dp($detail);
        $this->assertSame(0, (int) $dp->status_pembayaran);
        $this->assertSame('Nominal tidak sesuai', $dp->catatan_admin);
    }

    public function test_only_a_payment_waiting_for_verification_can_be_rejected(): void
    {
        Mail::fake();
        $detail = $this->pesanan(0);

        $this->actingAs($this->admin())->put(route('admin.pembayaran.tolak', $this->dp($detail)), ['catatan_admin' => 'x'])
            ->assertSessionHas('error');
        $this->assertSame(0, (int) $this->dp($detail)->status_pembayaran);
    }

    public function test_a_customer_cannot_verify_or_reject_payments_on_the_admin_site(): void
    {
        Mail::fake();
        $detail = $this->pesanan(2);
        $pelanggan = User::factory()->create(['role' => 4]);

        $this->actingAs($pelanggan)->put(route('admin.pembayaran.verifikasi', $this->dp($detail)));
        $this->actingAs($pelanggan)->put(route('admin.pembayaran.tolak', $this->dp($detail)));

        $this->assertSame(2, (int) $this->dp($detail)->status_pembayaran);
    }

    // ───────── laporan kondisi ─────────

    public function test_admin_saves_a_before_report_with_a_photo_and_resending_replaces_it(): void
    {
        Storage::fake('public');
        $detail = $this->pesanan(1);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.laporan-kondisi.store', $detail),
            ['jenis' => 1, 'kondisi' => 1, 'catatan' => 'Mulus', 'foto' => UploadedFile::fake()->image('a.jpg')])->assertSessionHas('success');
        $laporan = LaporanKondisi::where('booking_detail_id', $detail->id)->where('jenis', 1)->firstOrFail();
        $fotoLama = $laporan->foto;
        Storage::disk('public')->assertExists($fotoLama);

        $this->actingAs($admin)->post(route('admin.laporan-kondisi.store', $detail),
            ['jenis' => 1, 'kondisi' => 2, 'catatan' => 'Ada lecet', 'foto' => UploadedFile::fake()->image('b.jpg')])->assertSessionHas('success');

        $this->assertSame(1, LaporanKondisi::where('booking_detail_id', $detail->id)->where('jenis', 1)->count());
        $laporan = $laporan->fresh();
        $this->assertSame(2, (int) $laporan->kondisi);
        Storage::disk('public')->assertMissing($fotoLama);
        Storage::disk('public')->assertExists($laporan->foto);
    }

    public function test_an_after_report_needs_the_unit_to_be_picked_up_first(): void
    {
        Storage::fake('public');
        $detail = $this->pesanan(1);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.laporan-kondisi.store', $detail), ['jenis' => 2, 'kondisi' => 1])
            ->assertSessionHas('error');
        $this->assertSame(0, LaporanKondisi::count());

        $detail->update(['status' => Booking::STATUS_ONGOING]);
        $this->actingAs($admin)->post(route('admin.laporan-kondisi.store', $detail), ['jenis' => 2, 'kondisi' => 1])
            ->assertSessionHas('success');
        $this->assertSame(1, LaporanKondisi::where('jenis', 2)->count());
    }

    public function test_a_report_for_a_canceled_booking_is_refused(): void
    {
        Storage::fake('public');
        $detail = $this->pesanan(0, Booking::STATUS_CANCELED);

        $this->actingAs($this->admin())->post(route('admin.laporan-kondisi.store', $detail), ['jenis' => 1, 'kondisi' => 1])
            ->assertSessionHas('error');
        $this->assertSame(0, LaporanKondisi::count());
    }

    public function test_report_input_is_validated_and_the_page_opens(): void
    {
        Storage::fake('public');
        $detail = $this->pesanan(1);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.laporan-kondisi.store', $detail), ['jenis' => 1, 'kondisi' => 9])
            ->assertSessionHasErrors('kondisi');
        $this->actingAs($admin)->post(route('admin.laporan-kondisi.store', $detail),
            ['jenis' => 1, 'kondisi' => 1, 'foto' => UploadedFile::fake()->create('b.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('foto');
        $this->assertSame(0, LaporanKondisi::count());

        $this->actingAs($admin)->get(route('admin.laporan-kondisi.show', $detail))->assertOk();
    }
}
