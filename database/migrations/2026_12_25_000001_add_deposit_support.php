<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipe_mobils', function (Blueprint $table) {
            $table->unsignedBigInteger('nominal_deposit')->default(0)->after('nama_tipe');
        });

        // Isi nominal deposit bawaan per kelas kendaraan.
        $defaults = [
            'city car' => 250000,
            'mpv'      => 750000,
            'suv'      => 1250000,
            'mini bus' => 1750000,
        ];
        foreach (DB::table('tipe_mobils')->get(['id', 'nama_tipe']) as $tipe) {
            $key = strtolower(trim($tipe->nama_tipe));
            if (isset($defaults[$key])) {
                DB::table('tipe_mobils')->where('id', $tipe->id)->update(['nominal_deposit' => $defaults[$key]]);
            }
        }

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('nominal_deposit')->default(0)->after('uang_muka');
            $table->unsignedBigInteger('potongan_deposit')->default(0)->after('nominal_deposit');
            // 0 = tidak ada, 1 = ditahan, 2 = dikembalikan (selisihnya ada di potongan_deposit)
            $table->unsignedTinyInteger('status_deposit')->default(0)->after('potongan_deposit');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['nominal_deposit', 'potongan_deposit', 'status_deposit']);
        });

        Schema::table('tipe_mobils', function (Blueprint $table) {
            $table->dropColumn('nominal_deposit');
        });
    }
};
