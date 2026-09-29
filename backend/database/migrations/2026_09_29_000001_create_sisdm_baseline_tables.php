<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. ROLES
        Schema::create('ROLES', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_ROLE', true);
            $table->char('KODE_ROLE', 4);
            $table->string('NAMA_ROLE', 50);

            $table->unique('KODE_ROLE', 'AK_AK_ROLES_KODE_ROLES');
        });

        // 2. UNIT_KERJA
        Schema::create('UNIT_KERJA', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_UNIT', true);
            $table->string('NAMA_UNIT', 128);
            $table->char('TIPE_UNIT', 4);
        });

        // 3. JABATAN
        Schema::create('JABATAN', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_JABATAN', true);
            $table->string('NAMA_JABATAN', 128);
            $table->string('JENIS_JABATAN', 64);
        });

        // 4. PANGKAT_GOLONGAN
        Schema::create('PANGKAT_GOLONGAN', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_PANGKAT', true);
            $table->string('NAMA_PANGKAT', 128);
            $table->string('GOLONGAN_RUANG', 128);
            $table->integer('URUTAN_TINGKAT');
        });

        // 5. JENIS_LAYANAN
        Schema::create('JENIS_LAYANAN', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_LAYANAN', true);
            $table->char('KODE_LAYANAN', 8);
            $table->string('NAMA_LAYANAN', 64);
            $table->string('KATEGORI', 128)->nullable();
            $table->string('STATUS_LAYANAN', 16)->default('nonaktif');

            $table->unique('KODE_LAYANAN', 'AK_AK_JENIS_LAYANAN_KODE_LAYANAN');
        });

        // 6. PEGAWAI
        Schema::create('PEGAWAI', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_PEGAWAI', true);
            $table->integer('ID_UNIT')->nullable();
            $table->integer('ID_JABATAN')->nullable();
            $table->integer('ID_PANGKAT')->nullable();
            $table->char('NIP', 18);
            $table->string('NAMA_PEGAWAI', 128);
            $table->string('TEMPAT_LAHIR', 50)->nullable();
            $table->date('TGL_LAHIR')->nullable();
            $table->string('JENIS_KELAMIN', 20)->nullable();
            $table->string('NOMER_HP', 13)->nullable();
            $table->date('TMT_KGB_TERAKHIR')->nullable();

            $table->unique('NIP', 'AK_AK_PEGAWAI_NIP');

            $table->foreign('ID_PANGKAT', 'FK_MEMPUNYAI')
                ->references('ID_PANGKAT')
                ->on('PANGKAT_GOLONGAN')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('ID_JABATAN', 'FK_MENJABAT')
                ->references('ID_JABATAN')
                ->on('JABATAN')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('ID_UNIT', 'FK_TERGABUNG')
                ->references('ID_UNIT')
                ->on('UNIT_KERJA')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        // 7. USERS
        Schema::create('USERS', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('USER_ID', true);
            $table->integer('ID_PEGAWAI');
            $table->integer('ID_ROLE');
            $table->string('USERNAME', 50);
            $table->string('EMAIL', 255)->nullable();
            $table->string('PASSWORD', 255);

            $table->unique('USERNAME', 'AK_AK_USERS_USERNAME');
            $table->unique('ID_PEGAWAI', 'AK_AK_USERS_PEGAWAI');

            $table->foreign('ID_ROLE', 'FK_MEMPUNYAI_PERAN')
                ->references('ID_ROLE')
                ->on('ROLES')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('ID_PEGAWAI', 'FK_PEGAWAI_MEMBUAT')
                ->references('ID_PEGAWAI')
                ->on('PEGAWAI')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        // 8. RIWAYAT_JABATAN
        Schema::create('RIWAYAT_JABATAN', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_RIWAYAT', true);
            $table->integer('ID_PEGAWAI');
            $table->integer('ID_JABATAN');
            $table->date('TMT_JABATAN');
            $table->string('NOMER_SK', 32);
            $table->date('TANGGAL_SK');
            $table->string('FILE_SK', 255)->nullable();

            $table->foreign('ID_JABATAN', 'FK_MEMILIKI_JABATAN')
                ->references('ID_JABATAN')
                ->on('JABATAN')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('ID_PEGAWAI', 'FK_MEMPUNYAI_RIWAYAT_JABATAN')
                ->references('ID_PEGAWAI')
                ->on('PEGAWAI')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        // 9. RIWAYAT_PANGKAT
        Schema::create('RIWAYAT_PANGKAT', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_RIWAYAT_PANGKAT', true);
            $table->integer('ID_PEGAWAI');
            $table->integer('ID_PANGKAT');
            $table->date('TMT_PANGKAT');
            $table->string('NOMER_SK', 32);
            $table->date('TANGGAL_SK');
            $table->string('FILE_SK', 255)->nullable();

            $table->foreign('ID_PEGAWAI', 'FK_MEMILIKI')
                ->references('ID_PEGAWAI')
                ->on('PEGAWAI')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('ID_PANGKAT', 'FK_MEMILIKI_GOLONGAN')
                ->references('ID_PANGKAT')
                ->on('PANGKAT_GOLONGAN')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        // 10. PERIODE_PENGAJUAN
        Schema::create('PERIODE_PENGAJUAN', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_PERIODE', true);
            $table->integer('ID_LAYANAN');
            $table->string('NAMA_PERIODE', 100);
            $table->smallInteger('TAHUN');
            $table->string('STATUS_PERIODE', 10)->default('DIBUKA');
            $table->dateTime('DITUTUP_PADA')->nullable();

            $table->foreign('ID_LAYANAN', 'FK_MEMILIKI_PERIODE')
                ->references('ID_LAYANAN')
                ->on('JENIS_LAYANAN')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        // 11. PERSYARATAN_MASTER
        Schema::create('PERSYARATAN_MASTER', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_PERSYARATAN', true);
            $table->integer('ID_LAYANAN');
            $table->string('NAMA_PERSYARATAN', 128);
            $table->boolean('WAJIB');
            $table->integer('URUTAN');

            $table->foreign('ID_LAYANAN', 'FK_DIMILIKI')
                ->references('ID_LAYANAN')
                ->on('JENIS_LAYANAN')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        // 12. TAHAPAN_APPROVAL
        Schema::create('TAHAPAN_APPROVAL', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_APPROVAL', true);
            $table->integer('ID_LAYANAN');
            $table->integer('ID_ROLE');
            $table->integer('URUTAN');
            $table->string('NAMA_TAHAP', 255);

            $table->foreign('ID_ROLE', 'FK_AKSES')
                ->references('ID_ROLE')
                ->on('ROLES')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('ID_LAYANAN', 'FK_TERDAPAT')
                ->references('ID_LAYANAN')
                ->on('JENIS_LAYANAN')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        // 13. PENGAJUAN
        Schema::create('PENGAJUAN', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_PENGAJUAN', true);
            $table->integer('ID_PEGAWAI');
            $table->integer('ID_PERIODE');
            $table->date('TANGGAL_PENGAJUAN')->nullable();
            $table->string('STATUS_PENGAJUAN', 32)->default('draft');
            $table->string('CATATAN_VERIFIKATOR', 255)->nullable();

            $table->foreign('ID_PEGAWAI', 'FK_DAPAT_MENGAJUKAN')
                ->references('ID_PEGAWAI')
                ->on('PEGAWAI')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('ID_PERIODE', 'FK_MENAMPUNG_PENGAJUAN')
                ->references('ID_PERIODE')
                ->on('PERIODE_PENGAJUAN')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        // 14. DETAIL_KGB
        Schema::create('DETAIL_KGB', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_PENGAJUAN');
            $table->integer('GAJI_POKOK_LAMA')->nullable();
            $table->date('TMT_KGB_DIAJUKAN')->nullable();
            $table->date('TMT_KGB_TERAKHIR')->nullable();

            $table->primary('ID_PENGAJUAN');

            $table->foreign('ID_PENGAJUAN', 'FK_MEMPUNYAI_DETAIL')
                ->references('ID_PENGAJUAN')
                ->on('PENGAJUAN')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        // 15. PERSYARATAN_PENGAJUAN
        Schema::create('PERSYARATAN_PENGAJUAN', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_ITEM', true);
            $table->integer('ID_PENGAJUAN');
            $table->integer('ID_PERSYARATAN');
            $table->string('NAMA_PERSYARATAN', 128);
            $table->boolean('WAJIB');
            $table->integer('URUTAN');
            $table->dateTime('DIBEKUKAN_PADA')->nullable();

            $table->unique(['ID_PENGAJUAN', 'ID_PERSYARATAN'], 'AK_AK_PENGAJUAN_PERSYARATAN');

            $table->foreign('ID_PERSYARATAN', 'FK_MEMEILIKI_PERSYARATAN_MASTER')
                ->references('ID_PERSYARATAN')
                ->on('PERSYARATAN_MASTER')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('ID_PENGAJUAN', 'FK_MEMLIKI_PERSYARATAN_PENGAJUAN')
                ->references('ID_PENGAJUAN')
                ->on('PENGAJUAN')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        // 16. DETAIL_BERKAS
        Schema::create('DETAIL_BERKAS', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_DETAIL_BERKAS', true);
            $table->integer('ID_ITEM');
            $table->string('FILE_PATH', 255);
            $table->string('STATUS_VERIFIKASI', 32)->default('menunggu_verifikasi');
            $table->integer('NOMER_VERSI');
            $table->dateTime('DIUNGGAH_PADA');
            $table->string('CATATAN', 255)->nullable();

            $table->unique(['ID_ITEM', 'NOMER_VERSI'], 'AK_AK_BERKAS_VERSI');

            $table->foreign('ID_ITEM', 'FK_MEMILIKI_VERIFIKASI_BERKAS')
                ->references('ID_ITEM')
                ->on('PERSYARATAN_PENGAJUAN')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        // 17. APPROVAL_LOG
        Schema::create('APPROVAL_LOG', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_APPROVAL_LOG', true);
            $table->integer('ID_PENGAJUAN');
            $table->integer('USER_ID');
            $table->integer('ID_APPROVAL');
            $table->string('KEPUTUSAN', 32);
            $table->string('CATATAN', 255)->nullable();
            $table->timestamp('WAKTU');

            $table->foreign('ID_PENGAJUAN', 'FK_MEMPUNYAI_APPROVAL')
                ->references('ID_PENGAJUAN')
                ->on('PENGAJUAN')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('USER_ID', 'FK_MENCATAT_APPROVAL_LOG')
                ->references('USER_ID')
                ->on('USERS')
                ->onDelete('restrict')
                ->onUpdate('restrict');
            $table->foreign('ID_APPROVAL', 'FK_TAHAPAN_LOG')
                ->references('ID_APPROVAL')
                ->on('TAHAPAN_APPROVAL')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        // 18. LOG_AKTIVITAS
        Schema::create('LOG_AKTIVITAS', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_LOG', true);
            $table->integer('USER_ID')->nullable();
            $table->string('AKTIVITAS', 255);
            $table->string('ENTITY_TYPE', 50)->nullable();
            $table->integer('ENTITY_ID')->nullable();
            $table->timestamp('WAKTU');

            $table->foreign('USER_ID', 'FK_MEMILIKI_LOG')
                ->references('USER_ID')
                ->on('USERS')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });

        // 19. NOTIFIKASI
        Schema::create('NOTIFIKASI', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->integer('ID_NOTIFIKASI', true);
            $table->integer('USER_ID');
            $table->string('JUDUL', 128);
            $table->string('PESAN', 255);
            $table->boolean('IS_READ')->default(false);
            $table->dateTime('CREATED_AT');

            $table->foreign('USER_ID', 'FK_MENDAPAT')
                ->references('USER_ID')
                ->on('USERS')
                ->onDelete('restrict')
                ->onUpdate('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('NOTIFIKASI');
        Schema::dropIfExists('LOG_AKTIVITAS');
        Schema::dropIfExists('APPROVAL_LOG');
        Schema::dropIfExists('DETAIL_BERKAS');
        Schema::dropIfExists('PERSYARATAN_PENGAJUAN');
        Schema::dropIfExists('DETAIL_KGB');
        Schema::dropIfExists('PENGAJUAN');
        Schema::dropIfExists('TAHAPAN_APPROVAL');
        Schema::dropIfExists('PERSYARATAN_MASTER');
        Schema::dropIfExists('PERIODE_PENGAJUAN');
        Schema::dropIfExists('RIWAYAT_PANGKAT');
        Schema::dropIfExists('RIWAYAT_JABATAN');
        Schema::dropIfExists('USERS');
        Schema::dropIfExists('PEGAWAI');
        Schema::dropIfExists('JENIS_LAYANAN');
        Schema::dropIfExists('PANGKAT_GOLONGAN');
        Schema::dropIfExists('JABATAN');
        Schema::dropIfExists('UNIT_KERJA');
        Schema::dropIfExists('ROLES');
    }
};
