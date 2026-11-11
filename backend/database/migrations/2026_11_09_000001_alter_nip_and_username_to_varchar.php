<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Cek data lama sebelum migrasi: batalkan jika ada USERNAME > 18 karakter
        $longUsers = DB::select("SELECT USERNAME FROM USERS WHERE LENGTH(TRIM(USERNAME)) > 18");
        if (! empty($longUsers)) {
            $usernames = array_map(fn ($row) => $row->USERNAME, $longUsers);
            throw new \RuntimeException(
                'Migrasi dibatalkan! Ditemukan data USERNAME dengan panjang > 18 karakter: ['.implode(', ', $usernames).']. Harap perbaiki data terlebih dahulu.'
            );
        }

        // 2. Rapikan spasi padding (TRIM) data lama sebelum perubahan tipe data
        DB::statement("UPDATE PEGAWAI SET NIP = TRIM(NIP)");
        DB::statement("UPDATE PEGAWAI SET NOMER_HP = TRIM(NOMER_HP) WHERE NOMER_HP IS NOT NULL");
        DB::statement("UPDATE USERS SET USERNAME = TRIM(USERNAME)");

        // 3. Ubah kolom pada tabel PEGAWAI
        // NIP: CHAR(18) -> VARCHAR(18) (unique index AK_AK_PEGAWAI_NIP tetap dipertahankan)
        // NOMER_HP: VARCHAR(13) -> VARCHAR(15)
        Schema::table('PEGAWAI', function (Blueprint $table) {
            $table->string('NIP', 18)->change();
            $table->string('NOMER_HP', 15)->nullable()->change();
        });

        // 4. Ubah kolom pada tabel USERS
        // USERNAME: VARCHAR(50) -> VARCHAR(18) (unique index AK_AK_USERS_USERNAME tetap dipertahankan)
        Schema::table('USERS', function (Blueprint $table) {
            $table->string('USERNAME', 18)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kembalikan kolom tabel USERS ke tipe dan panjang sebelumnya
        Schema::table('USERS', function (Blueprint $table) {
            $table->string('USERNAME', 50)->change();
        });

        // Kembalikan kolom tabel PEGAWAI ke tipe dan panjang sebelumnya
        Schema::table('PEGAWAI', function (Blueprint $table) {
            $table->char('NIP', 18)->change();
            $table->string('NOMER_HP', 13)->nullable()->change();
        });
    }
};
