Versi 1.3 • 26 September 2026 • Acuan database SiSDM_1.1.sql

Dokumen ini disusun untuk IPUN dan rekan pengembang agar pekerjaan dapat dilanjutkan dari rancangan database ke Laravel REST API, integrasi React, pengujian, dan serah terima. SiSDM membantu pegawai mengajukan KGB, mengetahui status, dan memperbaiki berkas. Verifikator memeriksa pengajuan dan memperoleh daftar yang disetujui dalam Excel untuk diproses di luar aplikasi.

**Kesimpulan pemeriksaan:** struktur SQL konsisten dengan rancangan terakhir dan dapat menjadi baseline implementasi. Pemeriksaan mencakup 19 tabel, 108 kolom, 24 foreign key, 18 kolom AUTO_INCREMENT, dan 7 UNIQUE KEY. File belum dijalankan pada server MySQL dalam penyusunan dokumen ini. Uji impor database kosong dan pengujian perilaku aplikasi tetap menjadi pekerjaan tahap pertama.

**Batas utama:** persetujuan verifikator berarti pengajuan lolos pemeriksaan internal. SiSDM tidak menghitung gaji baru, menerbitkan atau mencatat SK KGB baru, maupun memproses pembayaran gaji. Keluaran utama adalah Excel daftar pengajuan yang disetujui, termasuk informasi gaji pokok lama.

## Cara menggunakan dokumen

Baca bagian 1–4 untuk memahami tujuan dan kewenangan. Bagian 5–12 menjelaskan aturan yang harus diterapkan. Bagian 13–17 menjadi panduan API, antarmuka, pengujian, dan urutan kerja. Lampiran kamus data memuat seluruh atribut SQL beserta tipe, nullability, dan kuncinya.

Dokumen membedakan **keputusan terkonfirmasi**, **rancangan implementasi**, dan **hal yang belum diputuskan**. Rancangan implementasi memberi cara kerja yang dapat digunakan pengembang; bukan klaim bahwa kode atau fitur tersebut sudah tersedia. Bila dokumen lama bertentangan dengan keputusan terakhir yang dicatat di sini, gunakan keputusan terakhir. Perubahan scope berikutnya harus memperbarui PRD, model, migration, API, dan pengujian bersama-sama.

# Daftar isi

Bagian dapat dibuka melalui tautan judul atau panel Navigasi Word. Lampiran mengikuti SQL yang telah diperiksa.

[1 Tujuan produk dan batas keberhasilan](#tujuan-produk-dan-batas-keberhasilan)

[2 Keputusan terakhir dan hasil pemeriksaan SQL](#keputusan-terakhir-dan-hasil-pemeriksaan-sql)

[3 Aktor dan hak akses](#aktor-dan-hak-akses)

[4 Kebutuhan fungsional menurut aktor](#kebutuhan-fungsional-menurut-aktor)

[5 Persyaratan KGB dan validasi kelayakan](#persyaratan-kgb-dan-validasi-kelayakan)

[6 Periode pengajuan dan penutupan](#periode-pengajuan-dan-penutupan)

[7 TMT dan pengingat KGB](#tmt-dan-pengingat-kgb)

[8 Salinan persyaratan dan versi berkas](#salinan-persyaratan-dan-versi-berkas)

[9 Status dan keputusan verifikator](#status-dan-keputusan-verifikator)

[10 Transaksi dan pencegahan kesalahan bersamaan](#transaksi-dan-pencegahan-kesalahan-bersamaan)

[11 Database sebagai kontrak implementasi](#database-sebagai-kontrak-implementasi)

[12 Rancangan backend Laravel](#rancangan-backend-laravel)

[13 Kontrak API untuk implementasi](#kontrak-api-untuk-implementasi)

[14 Spesifikasi Excel dan dashboard](#spesifikasi-excel-dan-dashboard)

[15 Antarmuka dan kebutuhan nonfungsional](#antarmuka-dan-kebutuhan-nonfungsional)

[16 Pengujian dan kriteria penerimaan](#pengujian-dan-kriteria-penerimaan)

[17 Urutan pekerjaan dan serah terima](#urutan-pekerjaan-dan-serah-terima)

[18 Keputusan yang masih perlu ditutup](#keputusan-yang-masih-perlu-ditutup)

[19 Sumber dan jejak perubahan](#sumber-dan-jejak-perubahan)

[Lampiran A Kamus data SQL](#lampiran-a-kamus-data-sql)

[Lampiran B Pemetaan seluruh relasi](#lampiran-b-pemetaan-seluruh-relasi)

# 1 Tujuan produk dan batas keberhasilan

Pemeriksaan berkas dan pembuatan rekap masih manual. Pegawai sulit mengetahui apakah pengajuannya sedang diperiksa, perlu diperbaiki, atau sudah disetujui. SiSDM menyediakan satu tempat untuk data pengajuan, dokumen, hasil pemeriksaan, dan rekap hasil.

| **Hasil yang dituju** | **Bukti penerimaan** |
|----|----|
| Status dapat dipantau | Pegawai melihat status pengajuannya sendiri, catatan, dan tindakan yang diperbolehkan. |
| Koreksi berkas dapat ditelusuri | Berkas pengganti memiliki versi baru; versi lama dan hasil pemeriksaannya tetap ada. |
| Rekap tidak disusun ulang manual | Excel memuat seluruh hasil filter yang disetujui sesuai kewenangan pengguna. |
| Data antarpegawai terlindungi | API menolak akses ke pengajuan dan berkas pegawai lain. |
| Perubahan dapat ditelusuri | Pengiriman, pemeriksaan, keputusan, perubahan data penting, dan ekspor memiliki log. |

Tidak ditetapkan klaim penghematan waktu sebelum tersedia hasil uji proses manual dan uji coba pengguna. Waktu layanan administratif dalam SOP tidak dipakai sebagai target respons server.

## Ruang lingkup rilis

Rilis awal melayani pengajuan KGB internal BNNP Kalimantan Selatan. Data jenis layanan, unit BNNP atau BNNK, dan tahapan approval dipertahankan untuk pengembangan. Keberadaan tabel generik tidak berarti seluruh layanan atau alur BNNK sudah diimplementasikan.

Fitur yang dibangun mencakup autentikasi, pengelolaan akun dan data pegawai, master kepegawaian, riwayat jabatan dan pangkat, periode, persyaratan, pengajuan, unggahan versi berkas, verifikasi, keputusan, notifikasi dalam aplikasi, pengingat TMT, dashboard, audit, dan ekspor Excel. Pengingat dan dashboard lanjutan dapat dikerjakan setelah alur utama lulus uji.

Penerbitan surat usulan, disposisi berjenjang, penerbitan SK KGB, penghitungan nominal baru, payroll, tanda tangan elektronik, layanan kenaikan pangkat, serta aplikasi mobile tidak termasuk rilis ini. Surat Usulan Kasatker dibuat di luar SiSDM lalu diunggah sebagai persyaratan.

# 2 Keputusan terakhir dan hasil pemeriksaan SQL

## Keputusan yang harus dipertahankan

| **Pokok** | **Keputusan terkonfirmasi** |
|----|----|
| Teknologi | React JS untuk frontend, Laravel REST API untuk backend, MySQL 8.4.3 dengan InnoDB. Versi framework dan PHP dikunci ketika repository disiapkan. |
| Akhir proses | Keputusan verifikator dan rekap Excel. Tidak ada pencatatan SK KGB baru setelah persetujuan. |
| Detail KGB | ID pengajuan, gaji pokok lama, TMT KGB terakhir, dan TMT KGB diajukan. Gaji pokok baru dihapus. |
| Riwayat KGB | Entitas riwayat_kgb ditunda; jangan menambahkannya diam-diam saat coding. |
| Rumus TMT | Target pengajuan dihitung dua tahun kalender setelah TMT KGB terakhir. |
| Pengingat | Tiga bulan sebelum target TMT, memakai data pegawai agar dapat berjalan sebelum ada pengajuan. |
| Periode | Pengajuan tersedia sepanjang tahun selama dibuka. Saat ditutup, pengiriman dan perbaikan tidak diperbolehkan. |
| Persyaratan | Salinan persyaratan dibekukan per pengajuan pada pengiriman pertama yang berhasil. Bukan pembekuan seluruh periode. |
| SKP | Satu tahun kalender sebelum pengiriman pertama; predikat Baik atau Sangat Baik. |
| Berkas | Simpan waktu unggah dan nomor versi. Kolom petunjuk serta metadata tambahan tidak ditambahkan. |
| Keluaran | Excel .xlsx. PDF surat KGB bukan keluaran aplikasi. |

## Temuan struktural

Seluruh target foreign key ditemukan dan mengarah ke primary key dengan tipe INT yang cocok. Semua primary key wajib terisi. DETAIL_KGB memakai ID_PENGAJUAN sebagai primary key sekaligus foreign key tanpa AUTO_INCREMENT. Karena itu, satu pengajuan memiliki paling banyak satu detail KGB, dan setiap detail wajib memiliki pengajuan induk.

| **UNIQUE KEY yang sudah ada** | **Efek yang dijamin database** |
|----|----|
| ROLES.KODE_ROLE | Kode role tidak berulang. |
| PEGAWAI.NIP | NIP tidak berulang. |
| JENIS_LAYANAN.KODE_LAYANAN | Kode layanan tidak berulang. |
| USERS.USERNAME | Username tidak berulang. |
| USERS.ID_PEGAWAI | Satu pegawai paling banyak mempunyai satu akun. |
| PERSYARATAN_PENGAJUAN (ID_PENGAJUAN, ID_PERSYARATAN) | Satu master persyaratan hanya sekali dalam pengajuan yang sama. |
| DETAIL_BERKAS (ID_ITEM, NOMER_VERSI) | Nomor versi tidak berulang pada item persyaratan yang sama. |

Kunci gabungan membatasi pasangan nilai. ID_ITEM tetap boleh muncul pada beberapa versi, dan ID_PERSYARATAN boleh dipakai oleh banyak pengajuan. UNIQUE USERS.ID_PEGAWAI tidak mewajibkan semua pegawai mempunyai akun.

## Pekerjaan teknis sebelum database digunakan

**Impor awal.** SQL berisi 19 DROP TABLE. Gunakan database uji kosong yang berbeda dari database berisi data. Jangan menjadikan file ini skrip pembaruan rutin; urutan penghapusan juga dapat ditolak foreign key pada database yang sudah terisi struktur. Setelah baseline dibuat, perubahan berikutnya memakai migration berversi.

**Domain status.** SQL belum memiliki CHECK untuk membatasi daftar nilai domain. Terapkan allowlist dan transisi status di backend. Tambahkan CHECK pada migration penguatan agar penulisan SQL langsung juga menolak nilai di luar domain. MySQL 8.4 mendukung CHECK yang ditegakkan; CHECK tidak menggantikan otorisasi maupun aturan lintas tabel. \[T1\]

**Waktu dan konfigurasi.** Kolom WAKTU pada log serta waktu unggah dan notifikasi harus diisi backend; SQL tidak menetapkan default waktu otomatis. Jangan menambah ON UPDATE pada waktu log, karena waktu kejadian lama harus tetap. Tetapkan InnoDB dan utf8mb4 secara eksplisit dalam migration. Label MySQL 5.0 di komentar file adalah profil generator PowerDesigner, bukan versi server tujuan. \[T2\]

# 3 Aktor dan hak akses

Admin Kepegawaian memelihara data dan konfigurasi. Pegawai mengurus pengajuan miliknya. Verifikator memeriksa dan memutuskan. Satu akun pada baseline memiliki tepat satu role melalui USERS.ID_ROLE. Contoh kode seed yang direkomendasikan adalah ADMN, PGWI, dan VRFK; kode ini belum merupakan data yang sudah ada di SQL.

| **Kemampuan** | **Admin** | **Pegawai** | **Verifikator** |
|----|----|----|----|
| Login logout dan ubah sandi sendiri | Ya | Ya | Ya |
| Kelola akun dan data kepegawaian | Ya | Lihat milik sendiri | Lihat yang diperlukan untuk pemeriksaan |
| Kelola persyaratan dan periode | Ya | Lihat | Lihat |
| Buat dan perbaiki pengajuan | Tidak mewakili pegawai | Milik sendiri | Tidak melalui izin verifikasi |
| Baca berkas pengajuan | Tidak otomatis | Milik sendiri | Dalam cakupan pemeriksaan |
| Nilai berkas dan putuskan | Tidak | Tidak | Ya dengan larangan memeriksa diri sendiri |
| Lihat rekap administratif | Ya | Ringkasan sendiri | Rekap pemeriksaan |
| Ekspor hasil disetujui | Bukan izin bawaan | Tidak | Ya |
| Lihat log sistem | Ya | Timeline sendiri | Aktivitas pemeriksaan terkait |

Matriks ini menjadi rancangan izin minimum untuk implementasi. Admin dapat melihat metadata status untuk rekap tanpa otomatis memperoleh akses isi dokumen. Endpoint unduhan harus memeriksa izin setiap kali diakses; menyembunyikan tombol di React tidak cukup.

Tidak ada kolom penugasan verifikator per pengajuan. Pada baseline, antrean dibuka kepada role Verifikator dalam cakupan organisasi rilis awal. Transaksi dan pengecekan status mencegah keputusan ganda. Jangan menampilkan klaim “ditugaskan eksklusif kepada X” tanpa menambah rancangan penugasan.

Verifikator dengan ID_PEGAWAI yang sama dengan pemilik pengajuan tidak boleh memeriksa atau memutuskan. Bila hanya ada satu verifikator dan ia perlu mengajukan sendiri, penanganan operasional harus diputuskan sebelum kasus itu dipakai; sistem tidak boleh memberikan pengecualian persetujuan diri sendiri.

# 4 Kebutuhan fungsional menurut aktor

ID kebutuhan dipakai pada backlog, endpoint, dan skenario uji. P0 berarti perlu untuk alur sampai ekspor. P1 berarti dikerjakan setelah P0 stabil, tanpa menghapusnya dari rencana produk.

| **ID** | **Pelaku dan kebutuhan** | **Hasil yang harus tersedia** |
|:--:|----|----|
| UM01 P0 | Semua role melakukan autentikasi | Login, logout, sesi, ubah sandi, dan pembatasan akses API. |
| UM02 P0 | Sistem memberi notifikasi | Pengiriman dan perubahan status menghasilkan notifikasi untuk penerima yang sesuai. |
| UM03 P0 | Sistem mencatat audit | Tindakan penting menyimpan pelaku, objek, waktu, dan ringkasan yang dapat dibaca. |
| AD01 P0 | Admin mengelola akun | Akun terhubung ke pegawai dan role; username serta pegawai unik. |
| AD02 P0 | Admin mengelola pegawai | Identitas, unit, jabatan, pangkat, dan TMT terakhir dapat dicatat dan diperbarui. |
| AD03 P0 | Admin mengelola master | Unit kerja, jabatan, pangkat, dan jenis layanan dapat dipelihara. |
| AD04 P0 | Admin mengelola riwayat | Riwayat jabatan dan pangkat menyimpan TMT, nomor dan tanggal SK, serta berkas bila ada. |
| AD05 P0 | Admin mengelola persyaratan | Nama, wajib atau opsional, dan urutan dapat diatur per layanan. |
| AD06 P0 | Admin mengelola periode | Tahun, nama, buka atau tutup, dan waktu penutupan tersimpan. |
| AD07 P0 | Admin membaca audit | Log dapat dicari berdasarkan objek, pelaku, tindakan, dan tanggal. |
| AD08 P1 | Admin melihat rekap | Dashboard pegawai dan pengajuan serta laporan administratif sesuai filter. |
| PG01 P0 | Pegawai membaca profil | Data diri dan sumber TMT tampil; koreksi identitas diajukan kepada Admin. |
| PG02 P0 | Pegawai membaca syarat | Daftar persyaratan, target TMT, dan keadaan periode terlihat. |
| PG03 P0 | Pegawai membuat draf | Draf dapat disimpan dengan kelengkapan yang belum penuh. |
| PG04 P0 | Pegawai mengunggah berkas | File disimpan per item dan versi; kegagalan tidak menghapus versi sebelumnya. |
| PG05 P0 | Pegawai mengirim pengajuan | Pemeriksaan kelengkapan, pembekuan, dan perubahan ke diajukan dilakukan atomik. |
| PG06 P0 | Pegawai memantau dan memperbaiki | Catatan terlihat; perbaikan dan pengiriman ulang menggunakan ID pengajuan yang sama. |
| VF01 P0 | Verifikator membuka antrean | Cari NIP atau nama dan filter periode, unit, target TMT, serta status. |
| VF02 P0 | Verifikator memeriksa berkas | Nilai dan catatan melekat pada versi berkas yang diperiksa. |
| VF03 P0 | Verifikator memberi keputusan | Setujui, perlu perbaikan, atau tolak dengan validasi dan pencatatan keputusan. |
| VF04 P0 | Verifikator mengekspor hasil | Excel hanya berisi pengajuan disetujui yang masuk filter dan cakupan izin. |
| SY01 P1 | Sistem memberi pengingat | Pengingat H minus tiga bulan memakai TMT pegawai dan tidak dikirim berulang untuk target yang sama. |

# 5 Persyaratan KGB dan validasi kelayakan

Konfigurasi awal KGB berisi empat item wajib. Master tetap memungkinkan item opsional untuk kebutuhan berikutnya. Unggahan lengkap hanya membuktikan berkas tersedia; kelayakan substansi diperiksa manusia.

| **Item** | **Pemeriksaan verifikator** |
|----|----|
| SKP satu tahun sebelumnya | Tahun SKP = tahun pengiriman pertama dikurangi satu. Predikat diterima Baik atau Sangat Baik. |
| Surat KGB terakhir | Dokumen sesuai pegawai; TMT efektif dan gaji pokok lama yang dipakai aplikasi sesuai bukti. |
| Dokumen kenaikan pangkat terakhir | Identitas dan data pangkat sesuai dokumen yang berlaku. |
| Surat Usulan Kasatker | Surat yang disiapkan di luar sistem telah tersedia dan sesuai pengajuan. |

Tahun pengajuan diambil dari TANGGAL_PENGAJUAN pertama, bukan otomatis dari PERIODE_PENGAJUAN.TAHUN atau tahun target TMT. Contoh pengiriman pertama pada 2026 memerlukan SKP 2025. Pengiriman ulang pengajuan yang sama mempertahankan dasar tahun tersebut.

Schema tidak menyimpan kolom terstruktur tahun SKP atau predikat SKP. Verifikator membaca dokumen dan menyimpan hasil melalui STATUS_VERIFIKASI serta CATATAN pada versi berkas. Rancangan pencatatan: untuk SKP, catatan mencantumkan tahun dan predikat yang diperiksa, termasuk ketika valid. Backend memvalidasi keberadaan catatan, bukan mengklaim dapat memastikan isi SKP secara otomatis. OCR dan pemeriksaan keaslian dokumen tidak termasuk rilis.

Sebelum mengirim, wajib tersedia item wajib dari daftar yang berlaku, identitas pegawai yang diperlukan, TMT terakhir dan target TMT. Gaji pokok lama boleh kosong pada draf; dalam rancangan implementasi ini diwajibkan paling lambat sebelum persetujuan dan ekspor. Jika tim ingin mewajibkannya sejak pengiriman, ubah validasi dan skenario uji secara konsisten tanpa menjadikan kolom database NOT NULL untuk semua draf.

Rancangan izin pengisian gaji: Pegawai mengisi berdasarkan surat KGB terakhir pada draf atau tahap perbaikan. Verifikator mencocokkan dengan dokumen; bila salah, kembalikan untuk perbaikan. Admin memelihara TMT dasar pada data pegawai. Perubahan nominal tidak dihitung otomatis oleh sistem.

# 6 Periode pengajuan dan penutupan

JENIS_LAYANAN.STATUS_LAYANAN mengatur ketersediaan layanan dengan nilai aktif atau nonaktif. PERIODE_PENGAJUAN.STATUS_PERIODE mengatur periode dengan nilai DIBUKA atau DITUTUP. Pengiriman mensyaratkan layanan aktif dan periode DIBUKA. Nilai default SQL layanan adalah nonaktif; Admin atau seeder harus mengaktifkan KGB secara sengaja.

Periode dapat dibuka sepanjang tahun dan ditutup Admin. SQL tidak mempunyai tanggal pembukaan atau jadwal penutupan otomatis. DITUTUP_PADA mencatat saat penutupan dilakukan, bukan jadwal mendatang. UI menampilkan keadaan saat ini; jangan menjanjikan hitung mundur penutupan tanpa menambah fitur jadwal.

Saat ditutup, server menolak pengiriman pertama, penggantian data atau berkas perbaikan, dan pengiriman ulang. Rancangan implementasi juga mengunci pembuatan atau perubahan draf pada periode yang ditutup agar antarmuka konsisten. Hak membaca pengajuan lama tetap ada. Pengajuan tidak otomatis berubah menjadi ditolak.

Verifikator masih dapat memeriksa pengajuan yang telah masuk dan memberi keputusan sesudah penutupan. Bila hasilnya perlu_perbaikan, pegawai tetap tidak dapat memperbaiki selama periode ditutup. Penyelesaiannya menjadi keputusan operasional; tidak boleh diam-diam memindahkan pengajuan ke periode lain. Pembukaan kembali, bila disediakan, wajib berupa aksi Admin yang dicatat pada log dan mengosongkan DITUTUP_PADA sebagai keadaan saat ini; riwayat buka tutup tetap pada log.

Untuk rilis awal, direkomendasikan satu periode DIBUKA per layanan agar pilihan pegawai jelas. SQL tidak menjamin aturan ini. Validasi transaksi backend harus diterapkan bila kebijakan tersebut dipilih. Jangan menyamakan periode administratif dengan tanggal hak KGB pegawai.

# 7 TMT dan pengingat KGB

## Sumber tanggal

| **Data** | **Fungsi** |
|----|----|
| PEGAWAI.TMT_KGB_TERAKHIR | Dasar terkini untuk menghitung target dan pengingat sebelum ada pengajuan. Diperbarui Admin berdasarkan dokumen resmi. |
| DETAIL_KGB.TMT_KGB_TERAKHIR | Salinan dasar perhitungan untuk pengajuan tertentu. |
| DETAIL_KGB.TMT_KGB_DIAJUKAN | Target untuk pengajuan tersebut, dihitung dari salinan TMT terakhir ditambah dua tahun kalender. |
| DETAIL_KGB.GAJI_POKOK_LAMA | Nominal gaji dasar sebelum kenaikan yang diajukan, untuk informasi Excel. |

Tanggal terbit surat tidak dipakai sebagai TMT. Rumus yang telah dipilih adalah **TMT diajukan = TMT terakhir + 2 tahun kalender**. Contoh TMT terakhir 1 Februari 2024 menghasilkan target 1 Februari 2026 dan tanggal pengingat 1 November 2025.

Pada draf, data TMT diselaraskan dengan data pegawai dan ditinjau kembali sebelum pengiriman. Saat pengiriman pertama berhasil, kedua nilai TMT di DETAIL_KGB dipertahankan sebagai salinan pengajuan. Pembaruan TMT pada PEGAWAI kemudian tidak mengubah diam-diam pengajuan lama. Gaji pokok lama masih dapat dilengkapi atau dikoreksi melalui tahap perlu_perbaikan dengan audit; setelah keputusan final seluruh detail menjadi baca saja.

Persetujuan verifikator tidak mengubah PEGAWAI.TMT_KGB_TERAKHIR. Setelah proses di luar aplikasi selesai dan dasar resmi tersedia, Admin memperbarui TMT dasar secara manual. Aplikasi tetap tidak menyimpan metadata penerbitan SK KGB baru pada pengajuan. Riwayat perubahan administratif dapat dicatat melalui LOG_AKTIVITAS.

## Perilaku pengingat

Rancangan implementasi: proses harian menghitung target dari data pegawai lalu mengurangi tiga bulan kalender. Jika dasar TMT kosong, tampilkan informasi belum lengkap dan jangan mengirim pengingat berbasis tanggal perkiraan. Jika data baru masuk setelah tanggal pengingat terlewati, kirim sekali pada proses berikutnya.

Jangan mengirim pengingat untuk target yang telah memiliki pengajuan diajukan, sedang_diverifikasi, perlu_perbaikan, atau disetujui_verifikator. Draf boleh tetap diingatkan untuk dilengkapi. Tahun kabisat dan akhir bulan memakai operasi kalender dengan penyesuaian ke hari terakhir bulan tujuan; kebijakan ini merupakan rekomendasi teknis yang harus diuji.

Skema NOTIFIKASI belum mempunyai kunci deduplikasi pengingat. Implementasi berbasis skema ini dapat menggunakan event terstruktur ringkas pada LOG_AKTIVITAS, transaksi, dan kunci baris PEGAWAI: event reminder_kgb menyimpan target TMT dalam AKTIVITAS; cek event untuk pegawai dan target sebelum membuat notifikasi. Job harus memakai mekanisme yang sama ketika diulang. Untuk skala lebih besar, kunci unik khusus pengingat merupakan pengembangan schema, bukan fitur database yang sudah tersedia.

Pengingat menyatakan waktu pengajuan mendekat atau terlewati; tidak menyatakan pegawai otomatis berhak menerima kenaikan. Keputusan kelayakan tetap melalui verifikasi dokumen.

# 8 Salinan persyaratan dan versi berkas

## Pembekuan persyaratan per pengajuan

PERSYARATAN_MASTER menyimpan aturan yang berlaku saat ini. PERSYARATAN_PENGAJUAN menyimpan daftar untuk satu pengajuan beserta nama, wajib, dan urutannya. Salinan ini merupakan data persyaratan pengajuan, bukan log aktivitas biasa.

Saat draf dibuat, backend menyiapkan item persyaratan agar file dapat dihubungkan melalui ID_ITEM. DIBEKUKAN_PADA masih NULL. Selama draf, perubahan master harus diselaraskan sebelum pengiriman; syarat yang baru wajib ditampilkan kepada pegawai. Setelah kelengkapan lolos dan pengiriman berhasil, semua item diberi DIBEKUKAN_PADA pada transaksi yang sama.

Sesudah itu, perubahan nama, urutan, atau sifat wajib pada master tidak mengubah salinan pengajuan. Pengiriman ulang tetap memakai item dan waktu pembekuan pertama. Pegawai tidak mengirim sendiri ID_PEGAWAI, daftar syarat wajib, atau waktu pembekuan sebagai nilai yang dipercaya server.

Master yang sudah dirujuk tidak dapat dihapus karena foreign key RESTRICT. Schema belum mempunyai penanda aktif pada PERSYARATAN_MASTER. Mengubah nama atau wajib tetap dapat dilakukan; menghilangkan sebuah jenis syarat dari seluruh pengajuan baru secara penuh memerlukan kebijakan atau penambahan kolom status aktif. Jangan menyamakan WAJIB=false dengan menonaktifkan syarat: false berarti masih ditampilkan sebagai opsional.

## Penyimpanan berkas

Satu ID_ITEM dapat memiliki banyak DETAIL_BERKAS. Versi terkini adalah NOMER_VERSI terbesar untuk item tersebut. Pemeriksaan kelengkapan dan kelulusan hanya memakai versi terkini, bukan berkas lama yang pernah valid. Nomor versi dimulai dari 1 dan dinaikkan per item oleh backend; bukan AUTO_INCREMENT global.

Rancangan unggah dari PRD sebelumnya yang masih berupa usulan teknis: PDF, JPG, atau PNG, maksimal 10 MiB per file; dokumen beberapa halaman digabung menjadi satu PDF per item. Konfigurasi ukuran dan tipe harus diputuskan sebelum endpoint unggah dipublikasikan. Validasi dilakukan di server dengan pemeriksaan tipe isi, bukan ekstensi saja.

File disimpan di penyimpanan privat menggunakan nama yang dibuat server. FILE_PATH merupakan lokasi internal, bukan URL publik yang dikirim bebas ke frontend. Unduhan memakai endpoint berizin. Kata sandi, isi berkas, dan token sesi tidak disimpan dalam audit.

Unggahan baru hanya diterima saat draf atau perlu_perbaikan dan periode dibuka. Versi baru berstatus menunggu_verifikasi. Versi lama tidak ditimpa atau dihapus. Ketika perlu_perbaikan, batasi perubahan ke item yang diminta diperbaiki; item valid lain dipertahankan. Kekurangan file berarti belum ada baris versi, bukan status tambahan belum_upload.

Validasi dan penyimpanan file harus selesai sebelum metadata dianggap berhasil. Jika penulisan database gagal, bersihkan file baru yang belum terpakai. Jika penyimpanan file gagal, jangan menaikkan versi atau menghapus file lama. Setelah pengajuan disetujui atau ditolak, berkasnya bersifat baca saja.

# 9 Status dan keputusan verifikator

## Transisi pengajuan

| **Status asal** | **Aksi** | **Status hasil** | **Pemeriksaan utama** |
|----|----|----|----|
| Belum ada | Pegawai membuat draf | draft | Pegawai dan periode sesuai; layanan tersedia. |
| draft | Pegawai mengirim | diajukan | Syarat wajib tersedia, data valid, periode dibuka, pembekuan berhasil. |
| diajukan | Verifikator mulai | sedang_diverifikasi | Izin pemeriksa dan larangan pemeriksaan diri sendiri terpenuhi. |
| sedang_diverifikasi | Meminta koreksi | perlu_perbaikan | Catatan koreksi wajib dan item atau data yang salah disebutkan. |
| perlu_perbaikan | Pegawai kirim ulang | diajukan | Periode dibuka, perbaikan lengkap, ID dan salinan syarat tetap. |
| sedang_diverifikasi | Menyetujui | disetujui_verifikator | Semua item wajib versi terkini valid, data KGB lengkap, kelayakan dikonfirmasi. |
| sedang_diverifikasi | Menolak | ditolak | Alasan penolakan wajib. |

Status final adalah disetujui_verifikator dan ditolak. Tidak disediakan perubahan langsung status final melalui endpoint umum. Untuk memperbaiki kesalahan keputusan final diperlukan mekanisme koreksi yang dirancang terpisah, bukan mengedit nilai status di UI.

TANGGAL_PENGAJUAN diisi pada pengiriman pertama dan tidak ditimpa saat kirim ulang. Karena tipenya DATE, waktu pengiriman yang rinci dicatat di LOG_AKTIVITAS. CATATAN_VERIFIKATOR pada PENGAJUAN adalah catatan ringkas keputusan terakhir; sejarah keputusan tetap pada APPROVAL_LOG.

## Pemeriksaan dan approval

STATUS_VERIFIKASI pada DETAIL_BERKAS hanya menunggu_verifikasi, valid, atau revisi. Verifikator menilai versi terkini pada pengajuan yang sedang_diverifikasi. Catatan wajib ketika revisi; pemeriksaan SKP valid juga mencatat tahun dan predikat sebagai bukti pemeriksaan manual.

APPROVAL_LOG.KEPUTUSAN hanya disetujui, ditolak, atau perlu_perbaikan. Keputusan disetujui pada log dipetakan menjadi disetujui_verifikator pada PENGAJUAN. Jangan menggunakan satu daftar status untuk kedua kolom tersebut.

Rilis KGB menggunakan satu TAHAPAN_APPROVAL yang mengarah ke role Verifikator. Keberadaan tabel tahapan tidak menambah persetujuan Admin atau pejabat lain. Backend harus memastikan tahap yang dicatat sesuai layanan pengajuan melalui periode, sesuai role pengguna, dan sesuai urutan yang berlaku. Foreign key saja tidak menjamin kecocokan lintas relasi tersebut.

Persetujuan mensyaratkan semua persyaratan wajib memiliki versi terkini valid, TMT sesuai rumus, gaji pokok lama tersedia dan positif, serta profil penting untuk rekap lengkap. Verifikator menyatakan kelayakan setelah memeriksa SKP dan dokumen. Pada rancangan awal, berkas opsional yang sudah diunggah juga harus diperiksa agar tidak menyisakan hasil yang belum jelas sebelum keputusan.

# 10 Transaksi dan pencegahan kesalahan bersamaan

Validasi frontend membantu pengguna, tetapi seluruh aturan utama dijalankan ulang di backend. Beberapa aturan tidak dapat ditangani oleh foreign key atau UNIQUE KEY yang ada.

## Pengiriman pertama dan pengiriman ulang

1\. Autentikasi pengguna dan pastikan pengajuan miliknya serta statusnya dapat dikirim.

2\. Mulai transaksi; kunci baris pegawai, periode, dan pengajuan dengan urutan konsisten. Baca ulang status periode di dalam transaksi.

3\. Untuk pengiriman pertama, selaraskan draf dengan master yang dibaca secara konsisten. Operasi edit master dan submit harus menggunakan aturan penguncian yang sama pada layanan agar daftar tidak berubah di tengah pembekuan.

4\. Hitung target TMT dari sumber yang benar. Periksa tidak ada pengajuan aktif atau disetujui lain untuk pegawai dan target yang sama. Saat memeriksa, kecualikan pengajuan ini sendiri.

5\. Periksa versi terkini per item dan kelengkapan data. Isi snapshot dan tanggal pengiriman pertama bila belum ada; jangan menimpa pembekuan pada kirim ulang.

6\. Ubah status menjadi diajukan, catat event, dan buat notifikasi dalam transaksi yang sama. Jika satu bagian gagal, batalkan perubahan terkait.

Status yang memblokir duplikat mencakup draft yang telah mempunyai target, diajukan, sedang_diverifikasi, perlu_perbaikan, dan disetujui_verifikator. Draf tanpa target belum dapat dibedakan berdasarkan target; periksa ulang ketika target diisi dan saat submit. SQL belum mempunyai UNIQUE untuk aturan ini. Mengunci baris pegawai menyatukan pemeriksaan dan penulisan agar dua permintaan bersamaan tidak lolos.

Pengajuan baru setelah ditolak masih merupakan kebijakan yang perlu ditetapkan. Rekomendasi awal: boleh dengan ID baru selama periode dibuka dan tidak ada pengajuan aktif atau disetujui untuk target yang sama. Jangan otomatis mengganti status pengajuan ditolak menjadi draf.

## Keputusan dan unggahan bersamaan

Pada keputusan, kunci pengajuan lalu periksa ulang status, role, pemilik, tahap, dan hasil versi berkas terkini. Simpan perubahan PENGAJUAN, APPROVAL_LOG, LOG_AKTIVITAS, serta NOTIFIKASI secara atomik. Permintaan keputusan kedua pada status yang sudah berubah harus ditolak sebagai konflik tanpa membuat log keputusan ganda.

Pada unggahan, kunci item sebelum menentukan NOMER_VERSI berikutnya. UNIQUE (ID_ITEM, NOMER_VERSI) menjadi penjagaan tambahan. Penutupan periode dan pengiriman memakai kunci periode yang sama; jika penutupan sudah tersimpan lebih dulu, pengiriman ditolak. Semua aksi yang mengunci beberapa baris harus memakai urutan konsisten dan menangani retry deadlock secara terbatas.

# 11 Database sebagai kontrak implementasi

Gunakan nama tabel dan kolom fisik pada SQL secara konsisten, termasuk ejaan NOMER_VERSI dan NOMER_SK. Nama atribut respons API boleh snake_case huruf kecil dengan pemetaan yang jelas. Jangan membangun migration baru dengan nama berbeda tanpa menyelaraskan PDM dan tim frontend.

| **Kelompok** | **Tabel dan tanggung jawab** |
|----|----|
| Akses dan pegawai | USERS, ROLES, PEGAWAI, UNIT_KERJA, JABATAN, PANGKAT_GOLONGAN. |
| Riwayat pendukung | RIWAYAT_JABATAN dan RIWAYAT_PANGKAT; bukan riwayat KGB. |
| Konfigurasi layanan | JENIS_LAYANAN, PERIODE_PENGAJUAN, PERSYARATAN_MASTER, TAHAPAN_APPROVAL. |
| Transaksi pengajuan | PENGAJUAN, DETAIL_KGB, PERSYARATAN_PENGAJUAN, DETAIL_BERKAS. |
| Jejak dan komunikasi | APPROVAL_LOG, LOG_AKTIVITAS, NOTIFIKASI. |

Pengajuan mengetahui jenis layanan melalui PERIODE_PENGAJUAN.ID_LAYANAN. Detail berkas mengetahui pegawai melalui item persyaratan, pengajuan, lalu pegawai. Karena itu, ID_LAYANAN langsung pada pengajuan dan ID_PEGAWAI atau uploader tambahan pada berkas tidak diperlukan untuk baseline yang disepakati.

Semua foreign key pada SQL memakai ON DELETE RESTRICT dan ON UPDATE RESTRICT. Jangan menggantinya dengan CASCADE hanya untuk memudahkan tombol hapus. Pengajuan terkirim, keputusan, versi berkas, dan log tidak memiliki fitur hapus biasa. Hapus master hanya untuk data yang belum dirujuk dan memang keliru.

## Domain yang diterapkan backend dan migration

[TABLE]

Gunakan satu definisi enum atau konstanta aplikasi untuk setiap domain, lalu gunakan kembali pada validator dan response resource. Tambahan validasi: boolean hanya 0 atau 1, nomor versi minimal 1, urutan positif, tahun masuk akal sebagai tahun kalender, serta gaji pokok lama positif bila terisi. NIP diperlakukan sebagai string 18 digit, bukan angka perhitungan. Kolom GAJI_POKOK_LAMA tetap INT rupiah utuh sesuai schema; validasi batas INT dan jangan menerima pecahan yang dipotong diam-diam.

## Hal yang belum disimpan oleh schema

Baseline tidak menyimpan status aktif akun atau pegawai, snapshot identitas lengkap, hasil SKP terstruktur, penugasan pemeriksa eksklusif, status aktif persyaratan, ataupun kunci khusus pengingat. PRD ini tidak menganggap fitur itu otomatis tersedia. Kebutuhan tersebut dibahas pada bagian 18 sebelum diperluas.

Yang dibekukan saat pengiriman adalah persyaratan dan dasar TMT pengajuan. Nominal detail hanya dapat dikoreksi melalui alur perbaikan hingga keputusan final. Nama, unit, jabatan, dan pangkat masih dibaca dari PEGAWAI dan master terkini. Karena itu, ekspor ulang pengajuan lama dapat menampilkan identitas terkini setelah master berubah; jangan menjanjikan arsip identitas historis penuh dengan schema ini.

# 12 Rancangan backend Laravel

## Susunan tanggung jawab kode

| **Komponen** | **Tanggung jawab** |
|----|----|
| Controller | Menerima request, memanggil aksi bisnis, dan mengembalikan response. |
| Form Request | Validasi bentuk, tipe, panjang, nilai domain, dan kelengkapan input. |
| Policy dan middleware | Memeriksa autentikasi, role, kepemilikan, dan izin terhadap objek. |
| Service atau action | Menjalankan submit, pembekuan, perbaikan, keputusan, dan ekspor secara konsisten. |
| Eloquent model | Memetakan tabel, primary key, foreign key, cast, dan relasi eksplisit. |
| Scheduler | Menjalankan pengingat berkala dengan pencegahan duplikasi. |
| Resource API | Mengubah nama kolom fisik menjadi kontrak JSON dan menyaring informasi sensitif. |

Pemisahan ini merupakan rekomendasi implementasi, bukan kewajiban memakai pola repository atau arsitektur tambahan. Aturan bisnis tidak boleh hanya tersebar di controller atau komponen React.

## Pemetaan model

Eloquent perlu konfigurasi tabel dan primary key khusus karena schema menggunakan nama seperti PENGAJUAN dan ID_PENGAJUAN. Untuk model yang tidak mempunyai created_at dan updated_at standar, nonaktifkan timestamps otomatis dan isi waktu kejadian secara eksplisit. Model DETAIL_KGB harus menonaktifkan incrementing. Relasi perlu menyebut foreign key dan owner key yang benar. \[T3\]

class DetailKgb extends Model\
{\
protected \$table = 'DETAIL_KGB';\
protected \$primaryKey = 'ID_PENGAJUAN';\
public \$incrementing = false;\
public \$timestamps = false;\
}

USER_ID adalah primary key akun dan PASSWORD menyimpan hash. Sesuaikan model autentikasi agar membaca kolom PASSWORD, bukan mengasumsikan kolom password bawaan. Jangan memasukkan PASSWORD, FILE_PATH internal, atau data yang tidak berwenang ke respons. Gunakan allowlist atribut yang boleh ditulis; status, role, pemilik, tanggal pembekuan, dan keputusan tidak boleh diubah melalui mass assignment umum.

## Sesi dan lingkungan

Rancangan yang direkomendasikan untuk React milik aplikasi sendiri adalah autentikasi sesi cookie dengan Laravel Sanctum, perlindungan CSRF, HTTPS, cookie yang sesuai, serta origin yang diizinkan secara terbatas. Dokumentasi Sanctum membedakan mode SPA ini dari token API. Konfigurasi domain frontend dan backend ditetapkan sebelum integrasi. \[T4\]

Login menggunakan USERNAME dan kata sandi. Agar sesuai rancangan layar login NIP sebelumnya, rekomendasi awal adalah mengisi USERNAME dengan NIP saat akun dibuat. NIP tetap identitas pada PEGAWAI. Jangan menambahkan login email tanpa keputusan baru karena EMAIL pada baseline tidak unik dan opsional.

Tetapkan timezone bisnis Asia/Makassar untuk batas tanggal dan tampilan. Rekomendasi penyimpanan waktu kejadian adalah UTC dengan konversi WITA di API atau UI; koneksi MySQL dan proses terjadwal harus konsisten. Kolom DATE TMT tidak mengalami pergeseran zona waktu. Tahun SKP ditentukan dari tanggal pengiriman pertama dalam kalender bisnis WITA.

Versi Laravel, PHP, dependensi Excel, dan cara menyimpan session atau cache ditulis dalam README dan lockfile. Bila framework menambah tabel teknis untuk session, queue, atau migration, dokumentasikan terpisah dari 19 tabel bisnis. Jangan membuat tabel users bawaan kedua yang bertentangan dengan USERS.

# 13 Kontrak API untuk implementasi

Endpoint berikut adalah rancangan kontrak, belum merupakan API yang sudah dibuat. Prefix bisnis direkomendasikan /api/v1. Autentikasi cookie tetap memerlukan alur CSRF Sanctum di luar prefix tersebut. Seluruh endpoint bisnis membutuhkan sesi sah kecuali login.

Respons menggunakan JSON dengan data, message, dan meta bila perlu. Daftar mendukung pagination; filter divalidasi dan tidak boleh memperluas hak akses. Atribut input dan output memakai snake_case huruf kecil. File dikirim sebagai multipart/form-data. Tanggal kalender memakai YYYY-MM-DD, waktu kejadian memakai ISO 8601 dengan offset yang jelas, nominal rupiah memakai integer, dan NIP memakai string.

## Autentikasi dan data diri

| **Metode dan path** | **Input atau hasil** | **Izin** |
|----|----|----|
| POST /auth/login | username, password; membuat sesi dan mengembalikan profil role. | Tanpa sesi dengan pembatasan percobaan. |
| POST /auth/logout | Mengakhiri sesi aktif. | Semua role. |
| GET /me | Akun, role, dan pegawai terkait tanpa hash password. | Semua role. |
| PATCH /me/password | current_password, password, password_confirmation. | Pemilik sesi. |
| GET /me/pegawai | Profil dan dasar TMT milik pengguna. | Pemilik sesi. |

## Administrasi

| **Metode dan path** | **Input atau hasil** | **Izin** |
|----|----|----|
| GET POST /users | Daftar atau buat akun; id_pegawai, id_role, username, email opsional, password awal. | Admin. |
| PATCH /users/{id} | Ubah username, email, dan role yang sah; catat perubahan. | Admin. |
| POST /users/{id}/reset-password | Reset terkontrol sesuai prosedur identifikasi internal. | Admin. |
| GET POST /pegawai | Cari atau buat pegawai. | Admin; daftar pemeriksaan lewat endpoint verifikator. |
| GET PATCH /pegawai/{id} | Detail atau pembaruan identitas dan TMT dasar. | Admin; pembacaan terbatas menurut policy. |
| GET POST PATCH /unit-kerja, /jabatan, /pangkat-golongan | Operasi master; PATCH menggunakan /{id}. | Admin; pembacaan pilihan menurut kebutuhan. |
| GET POST PATCH /jenis-layanan | Konfigurasi layanan; perubahan memakai /{id}. | Admin. |
| GET POST PATCH /persyaratan-master | Nama, id_layanan, wajib, urutan; perubahan memakai /{id}. | Admin. |
| GET POST /periode-pengajuan | Daftar atau buat periode. | Admin menulis; role lain membaca yang berwenang. |
| POST /periode-pengajuan/{id}/tutup | Menutup dan mengisi ditutup_pada. | Admin. |
| POST /periode-pengajuan/{id}/buka | Membuka kembali dengan audit bila fitur ini dipakai. | Admin. |
| GET POST /pegawai/{id}/riwayat-jabatan | Riwayat serta dokumen dasar. Perubahan memakai ID riwayat. | Admin menulis; pembacaan terbatas. |
| GET POST /pegawai/{id}/riwayat-pangkat | Riwayat serta dokumen dasar. Perubahan memakai ID riwayat. | Admin menulis; pembacaan terbatas. |
| GET /log-aktivitas | Filter tanggal, user_id, entity_type, dan entity_id. | Admin. |

TAHAPAN_APPROVAL untuk KGB disiapkan melalui seeder satu tahap. UI pengaturan approval bertingkat bukan pekerjaan rilis awal. Penghapusan master yang belum dipakai dapat ditambahkan dengan policy; endpoint hapus tidak diberikan untuk transaksi dan audit.

## Pengajuan dan unggahan

| **Metode dan path** | **Input atau hasil** | **Izin** |
|----|----|----|
| GET /layanan | Layanan aktif, periode tersedia, dan persyaratan awal. | Pegawai. |
| GET /pengajuan | Daftar milik sendiri; Admin menerima metadata sesuai policy. | Sesuai role. |
| POST /pengajuan | id_periode; membuat draf, detail KGB, dan item persyaratan. Pemilik dari sesi. | Pegawai. |
| GET /pengajuan/{id} | Data pengajuan, detail, item, versi terkini, catatan, dan allowed_actions. | Pemilik atau pemeriksa berwenang. |
| PATCH /pengajuan/{id}/detail-kgb | gaji_pokok_lama; TMT dihitung server dari dasar yang berwenang. | Pemilik pada draf atau perbaikan yang diizinkan. |
| POST /pengajuan/{id}/items/{item}/berkas | file; backend menentukan versi dan waktu unggah. | Pemilik pada status yang dapat diubah. |
| GET /berkas/{id}/download | Unduhan privat setelah pemeriksaan hak terhadap pengajuan. | Pemilik atau verifikator berwenang. |
| POST /pengajuan/{id}/submit | Validasi, pembekuan pertama, dan status diajukan. | Pemilik draf. |
| POST /pengajuan/{id}/resubmit | Validasi perbaikan dan kembali ke diajukan. | Pemilik pada perlu_perbaikan. |
| GET /pengajuan/{id}/timeline | Ringkasan event dan keputusan, bukan semua log internal. | Pemilik atau pemeriksa. |

Jika TMT dasar salah, Pegawai meminta koreksi Admin. Backend tidak menerima target TMT bebas dari client. Untuk pengajuan yang sudah dibekukan, koreksi dasar TMT perlu alur koreksi khusus yang disepakati; baseline tidak mengubah target secara diam-diam lewat PATCH umum.

## Verifikasi dan keluaran

| **Metode dan path** | **Input atau hasil** | **Izin** |
|----|----|----|
| GET /verifikasi/pengajuan | Antrean sesuai cakupan, pencarian, dan filter. | Verifikator. |
| POST /verifikasi/pengajuan/{id}/mulai | Status diajukan menjadi sedang_diverifikasi. | Verifikator selain pemilik. |
| PATCH /verifikasi/berkas/{id} | status_verifikasi valid atau revisi dan catatan; hanya versi terkini. | Verifikator selain pemilik. |
| POST /verifikasi/pengajuan/{id}/keputusan | keputusan dan catatan; menjalankan seluruh validasi keputusan. | Verifikator selain pemilik. |
| GET /laporan/kgb-disetujui | Daftar hasil terfilter untuk ditinjau sebelum ekspor. | Verifikator. |
| GET /laporan/kgb-disetujui/export | Stream atau unduh .xlsx dari seluruh hasil filter berwenang. | Verifikator. |
| GET /notifikasi | Daftar notifikasi milik sesi. | Semua role. |
| PATCH /notifikasi/{id}/dibaca | Menandai notifikasi sendiri sebagai sudah dibaca. | Penerima. |
| GET /dashboard | Ringkasan sesuai role dan cakupan data. | Semua role. |

## Contoh kontrak tindakan

Contoh body keputusan pengembalian untuk perbaikan:

{\
"keputusan": "perlu_perbaikan",\
"catatan": "Unggah ulang SKP karena tahun dokumen belum sesuai."\
}

Contoh potongan respons detail, menggunakan data contoh:

{\
"data": {\
"id_pengajuan": 101,\
"status_pengajuan": "perlu_perbaikan",\
"periode_dibuka": true,\
"allowed_actions": \["upload_revision", "resubmit"\],\
"detail_kgb": {\
"tmt_kgb_terakhir": "2024-02-01",\
"tmt_kgb_diajukan": "2026-02-01",\
"gaji_pokok_lama": 3500000\
}\
}\
}

allowed_actions membantu frontend, tetapi backend tetap memvalidasi lagi saat aksi dijalankan. Nilai ID, nominal, dan tanggal di contoh bukan data pegawai sebenarnya.

| **Kode HTTP** | **Penggunaan yang disarankan** |
|----|----|
| 200 atau 201 | Aksi berhasil atau objek dibuat. |
| 401 | Sesi belum ada atau kedaluwarsa. |
| 403 | Pengguna tidak mempunyai izin. Untuk objek rahasia dapat digunakan 404 secara konsisten. |
| 404 | Objek tidak ditemukan atau disembunyikan oleh policy. |
| 409 | Status sudah berubah, periode tertutup, versi usang, atau pengajuan duplikat. |
| 422 | Input atau kelengkapan tidak memenuhi aturan; kembalikan errors per field atau item. |
| 413 atau 429 | File terlalu besar atau permintaan terlalu sering. |

Kode error bisnis sebaiknya stabil, misalnya PERIODE_DITUTUP, BERKAS_WAJIB_BELUM_LENGKAP, PENGAJUAN_DUPLIKAT, atau TRANSISI_TIDAK_DIIZINKAN. Pesan pengguna memakai bahasa Indonesia. Error tidak boleh mengungkap query SQL, password, atau path server.

# 14 Spesifikasi Excel dan dashboard

## Ekspor hasil verifikasi

Format yang disepakati adalah .xlsx dan mencakup gaji pokok lama. Urutan serta susunan kolom berikut merupakan rancangan untuk disepakati saat contoh Excel diperlihatkan kepada pengelola; belum ada template resmi Excel yang dilampirkan.

| **Kolom rancangan Excel** | **Sumber data** |
|----|----|
| Nomor urut | Nomor baris hasil ekspor. |
| ID pengajuan | PENGAJUAN.ID_PENGAJUAN. |
| NIP | PEGAWAI.NIP; ditulis sebagai teks agar 18 digit tidak berubah. |
| Nama pegawai | PEGAWAI.NAMA_PEGAWAI. |
| Unit kerja | UNIT_KERJA.NAMA_UNIT melalui PEGAWAI. |
| Jabatan | JABATAN.NAMA_JABATAN melalui PEGAWAI. |
| Pangkat dan golongan ruang | PANGKAT_GOLONGAN melalui PEGAWAI. |
| Periode dan tahun administrasi | PERIODE_PENGAJUAN. |
| Tanggal pengajuan pertama | PENGAJUAN.TANGGAL_PENGAJUAN. |
| TMT KGB terakhir | DETAIL_KGB.TMT_KGB_TERAKHIR. |
| TMT KGB diajukan | DETAIL_KGB.TMT_KGB_DIAJUKAN. |
| Gaji pokok lama | DETAIL_KGB.GAJI_POKOK_LAMA; angka rupiah tanpa nominal baru. |
| Status | Label Disetujui verifikator. |
| Waktu persetujuan | APPROVAL_LOG.WAKTU untuk keputusan disetujui yang sah. |
| Nama verifikator | APPROVAL_LOG.USER_ID menuju USERS lalu PEGAWAI. |

Ekspor selalu menambahkan filter status disetujui_verifikator pada server, meskipun client meminta status lain. Filter lain mencakup periode, unit, rentang tanggal pengajuan, dan target TMT. Seluruh hasil filter berwenang diekspor, bukan hanya halaman yang sedang terlihat di UI.

Header laporan mencantumkan judul, filter, waktu dibuat WITA, serta pengguna pembuat. Jumlah baris harus cocok dengan jumlah pengajuan yang diekspor; hindari baris ganda akibat join ke versi berkas atau log. Gunakan query dengan satu baris per pengajuan. Catat ekspor pada LOG_AKTIVITAS.

Teks dari pengguna ditulis sebagai teks literal agar tidak dijalankan sebagai formula spreadsheet. Nilai uang ditulis sebagai angka, tanggal memiliki format tanggal yang konsisten, dan NIP tidak boleh berubah menjadi notasi ilmiah. Tidak ada kolom gaji baru, nomor SK KGB baru, atau tanggal penerbitan SK KGB baru.

Batas historis schema berlaku: TMT, nominal detail, dan persyaratan pengajuan tetap; identitas master ditampilkan sesuai data saat ekspor. Jika instansi meminta cetak ulang yang identik dengan keadaan saat persetujuan, tambahkan snapshot identitas atau arsip keluaran melalui revisi terpisah. Jangan mengklaim kemampuan itu sudah tersedia.

## Dashboard

Dashboard Pegawai menampilkan status pengajuan sendiri, item perlu perbaikan, dan informasi target TMT. Dashboard Verifikator menampilkan antrean diajukan, sedang diverifikasi, perlu perbaikan, serta hasil disetujui atau ditolak. Dashboard Admin menampilkan rekap pegawai, data TMT belum lengkap, dan rekap administratif pengajuan sesuai kewenangan.

Semua angka harus berasal dari filter dan hak akses yang sama dengan daftar rinci. “Lolos verifikasi” tidak boleh diberi label “gaji telah naik”. Rekap administratif Admin tidak membuka izin ekspor hasil atau dokumen pribadi secara otomatis.

# 15 Antarmuka dan kebutuhan nonfungsional

## Layar yang perlu diintegrasikan

| **Role** | **Layar minimum** |
|----|----|
| Bersama | Login, profil atau ubah sandi, notifikasi, keadaan sesi berakhir dan akses ditolak. |
| Admin | Dashboard, akun, pegawai, master, riwayat jabatan dan pangkat, persyaratan, periode, log. |
| Pegawai | Profil, layanan dan persyaratan, draf, unggah per item, detail pengajuan, perbaikan, timeline. |
| Verifikator | Antrean, detail dan penampil berkas, hasil per versi, keputusan, daftar disetujui, ekspor. |

React harus menampilkan keadaan loading, kosong, berhasil, dan gagal pada daftar serta formulir. Ketika periode ditutup, tampilkan alasan tindakan terkunci. Permintaan submit atau keputusan yang berjalan menonaktifkan tombol sementara, tetapi backend tetap menangani klik ganda. Catatan verifikator ditampilkan dekat item yang perlu diperbaiki.

Form tidak meminta nilai yang dihitung server, seperti pemilik pengajuan, nomor versi, target TMT bebas, atau waktu pembekuan. Detail persyaratan membedakan belum diunggah, menunggu verifikasi, valid, dan perlu revisi tanpa menambahkan nilai domain database baru untuk belum diunggah.

## Keamanan dan kualitas layanan

Password disimpan sebagai hash memakai fasilitas framework. Seluruh query memakai binding atau ORM. Akses berkas privat, ekspor, dan data pegawai diperiksa pada server. Batasi percobaan login dan ukuran unggahan. Aplikasi produksi memakai HTTPS dan tidak menampilkan debug detail kepada pengguna.

Nama dan NIP pegawai, gaji, dokumen, serta catatan pemeriksaan merupakan data internal. Data contoh pengujian harus sintetis atau telah diizinkan penggunaannya. Log operasional tidak memuat isi dokumen, token, atau kata sandi.

Rancangan target uji awal, bukan hasil pengukuran: daftar dan detail terpagina merespons paling lama dua detik pada persentil 95 untuk data uji 1.000 pegawai dan 5.000 pengajuan dengan 20 pengguna aktif bersamaan. Ekspor 1.000 pengajuan ditargetkan selesai dalam 30 detik pada lingkungan uji yang dicatat. Ukuran beban ini perlu dikalibrasi dengan jumlah pengguna dan perangkat server nyata.

UI desktop menjadi prioritas, tetapi formulir tetap dapat dipakai pada layar kecil. Label status tidak hanya dibedakan dengan warna. Semua input memiliki label dan pesan error yang dapat dibaca. Lakukan backup database dan penyimpanan berkas bersama-sama, lalu uji restore pada lingkungan terpisah sebelum rilis. Jadwal dan masa retensi ditetapkan pemilik sistem.

# 16 Pengujian dan kriteria penerimaan

Pengujian menilai hasil yang terlihat dan integritas data. “Check Model tanpa error” dan “SQL berhasil diimpor” belum membuktikan seluruh aturan aplikasi. Gunakan MySQL yang sesuai target untuk uji constraint dan transaksi; pengujian hanya pada SQLite tidak cukup untuk menyatakan kompatibilitas MySQL.

| **ID dan kebutuhan** | **Skenario** | **Hasil yang wajib** |
|----|----|----|
| U01 UM01 AD01 | Buat akun kedua untuk pegawai sama atau username sama. | Database menolak; API memberi error jelas tanpa data parsial. |
| U02 UM01 PG06 | Pegawai A meminta detail atau file pegawai B. | Ditolak, termasuk lewat URL langsung. |
| U03 PG03 PG05 | Draf belum memiliki Surat Usulan Kasatker. | Draf dapat disimpan; pengiriman ditolak. |
| U04 PG04 PG05 | Empat file diunggah tetapi berasal dari jenis syarat yang sama. | Tetap dianggap belum lengkap; hitung per ID_ITEM wajib. |
| U05 AD05 PG05 | Admin mengubah master sebelum draf dikirim. | Draf memakai aturan terbaru sebelum submit berhasil. |
| U06 AD05 PG05 | Admin mengubah master setelah pengiriman pertama. | Item salinan dan waktu pembekuan pengajuan lama tetap. |
| U07 PG04 PG06 | Unggah ulang file yang diminta direvisi. | Versi bertambah; versi lama tetap; versi baru menunggu_verifikasi. |
| U08 VF02 VF03 | Versi lama valid tetapi versi terbaru belum diperiksa. | Persetujuan ditolak sampai versi terbaru valid. |
| U09 AD06 PG05 | Periode ditutup saat pegawai mengirim. | Hasil mengikuti urutan transaksi; jika tutup lebih dulu, submit ditolak. |
| U10 AD06 PG06 | Pengajuan perlu_perbaikan pada periode ditutup. | Data, unggah perbaikan, dan resubmit ditolak; membaca tetap boleh. |
| U11 VF03 | Menolak atau meminta revisi tanpa catatan. | Ditolak validasi; tidak ada keputusan parsial. |
| U12 VF02 VF03 | Verifikator adalah pegawai pemilik pengajuan. | Pemeriksaan dan keputusan ditolak. |
| U13 VF03 | Dua keputusan dikirim bersamaan. | Hanya satu perubahan sah; log dan notifikasi tidak ganda. |
| U14 PG05 | Dua pengajuan untuk pegawai dan target sama dikirim bersamaan. | Paling banyak satu pengajuan aktif atau disetujui lolos aturan. |
| U15 PG04 | Upload file baru gagal di storage atau database. | Tidak ada versi berhasil palsu; file lama tetap tersedia. |
| U16 PG05 VF02 | Pengiriman pertama 2026, perbaikan dilakukan kemudian. | Dasar SKP tetap tahun 2025 untuk ID pengajuan yang sama. |
| U17 AD02 SY01 | TMT terakhir kosong atau tanggal akhir bulan atau tahun kabisat. | Tidak membuat tanggal palsu; operasi kalender konsisten. |
| U18 VF03 AD02 | Verifikator menyetujui pengajuan. | TMT dasar PEGAWAI dan nominal gaji tidak otomatis naik. |
| U19 SY01 | Job pengingat dijalankan ulang untuk pegawai dan target sama. | Tidak membuat pengingat ganda. |
| U20 VF04 | Ekspor dengan pagination, filter, dan beberapa log atau versi file. | Seluruh hasil berwenang masuk sekali; hanya status disetujui. |
| U21 VF04 | NIP 18 digit, teks diawali tanda sama dengan, dan gaji lama diekspor. | NIP utuh sebagai teks; teks bukan formula; nominal lama benar. |
| U22 UM03 VF03 | Penulisan log atau notifikasi gagal saat keputusan. | Transaksi keputusan dibatalkan atau dipulihkan secara terkontrol tanpa status setengah jadi. |
| U23 AD03 | Hapus master yang telah dipakai. | Ditolak sesuai RESTRICT; pengajuan lama tetap utuh. |
| U24 UM01 | Logout, sesi kedaluwarsa, dan login gagal berulang. | Sesi tidak dapat dipakai lagi; pembatasan percobaan bekerja. |
| U25 UM03 | Nilai status di luar domain dikirim API dan SQL langsung sesudah migration CHECK. | Keduanya ditolak; default tetap sesuai rancangan. |

Sertakan satu alur penerimaan lengkap dengan data sintetis: Admin membuat pegawai dan akun, menyiapkan KGB serta periode, Pegawai membuat draf dan mengirim, Verifikator meminta revisi, Pegawai mengganti berkas dan mengirim ulang, Verifikator menyetujui, kemudian mengekspor Excel. Lampirkan hasil uji, respons API penting, dan contoh keluaran untuk ditinjau IPUN.

# 17 Urutan pekerjaan dan serah terima

Urutan berikut tidak menetapkan tanggal atau menjanjikan durasi. Rekan pengembang dapat mengubah estimasi setelah repository dan lingkungan diperiksa. Selesaikan kriteria keluar tiap tahap sebelum melanjutkan integrasi tahap berikutnya.

## Tahap 0 Validasi database

Di phpMyAdmin, buat database uji kosong dengan nama yang jelas terpisah, misalnya sisdm_dev_v13. Pastikan database itu terpilih sebelum mengimpor SiSDM_1.1.sql. Jangan mengimpor file berisi DROP TABLE ke database yang sudah berisi pekerjaan penting.

Periksa hasil impor: 19 tabel bisnis, 108 kolom, 24 foreign key, 18 AUTO_INCREMENT, dan 7 unique key tambahan di luar primary key. Gunakan SHOW CREATE TABLE untuk USERS, DETAIL_KGB, DETAIL_BERKAS, dan PERSYARATAN_PENGAJUAN. Jumlah itu diperiksa sebelum tabel teknis framework ditambahkan. Bila terjadi error, simpan pesan pertama dan perbaiki sumbernya, bukan melewati error lalu melanjutkan.

Hasil tahap: bukti impor pada MySQL 8.4.3, konfigurasi charset dan engine, serta catatan perbedaan bila ada. SQL lampiran tetap baseline; perubahan berikutnya diterapkan melalui migration.

## Tahap 1 Repository dan fondasi backend

Siapkan repository, branch kerja, .env.example tanpa rahasia, versi PHP dan Laravel, koneksi MySQL, serta README instalasi. Buat migration baseline yang sejalan dengan SQL dan migration penguatan domain. Pilih satu cara inisialisasi pada setiap database: jalankan migration pada database baru atau kelola baseline hasil impor; jangan menjalankan dua CREATE TABLE untuk tabel yang sama.

Buat model dengan nama tabel, primary key, relasi, dan timestamps yang benar. Buat seed tiga role, layanan KGB, empat persyaratan wajib, satu tahap verifikator, periode uji, dan akun sintetis. Seed tidak boleh berisi kredensial produksi atau password plaintext di database.

Hasil tahap: pengembang lain dapat menyiapkan database kosong mengikuti README dan memperoleh struktur yang sama. Semua perubahan schema berada pada version control.

## Tahap 2 Autentikasi dan administrasi

Implementasikan sesi, ubah sandi, policy role dan kepemilikan, akun, pegawai, master, riwayat, persyaratan, serta periode. Pastikan perubahan data penting menulis audit. Hak Admin tidak mencakup keputusan verifikator.

Hasil tahap: akun setiap role dapat login dan hanya menjalankan izin yang ditetapkan; Admin menyiapkan data pengajuan tanpa mengubah database secara manual.

## Tahap 3 Pengajuan dan unggahan

Implementasikan draf, perhitungan TMT, item salinan, storage privat, versi berkas, submit, pembekuan, dan aturan duplikat. Endpoint submit harus memakai transaksi dan penguncian yang diuji. Implementasikan perbaikan pada ID yang sama.

Hasil tahap: seluruh skenario pengiriman, pembekuan, versi, serta penutupan pada bagian 16 lulus uji sebelum frontend mengandalkan kontrak ini.

## Tahap 4 Verifikasi dan hasil

Implementasikan antrean, mulai pemeriksaan, penilaian versi, keputusan, approval log, notifikasi, dan Excel. Siapkan contoh Excel sintetis untuk memastikan nama serta urutan kolom sebelum dipakai instansi.

Hasil tahap: alur lengkap sampai persetujuan dan ekspor berjalan; tidak ada perubahan gaji atau pencatatan SK KGB baru secara otomatis.

## Tahap 5 Integrasi React dan fitur pelengkap

Hubungkan seluruh layar dengan API; selaraskan label status, allowed_actions, pesan error, dan filter. Tambahkan dashboard serta scheduler pengingat. Figma atau mockup menjadi acuan tampilan, sedangkan validasi dan hak akses tetap mengikuti PRD ini.

Hasil tahap: pengguna dapat menyelesaikan alur dari browser, termasuk kegagalan unggah, sesi berakhir, permintaan ganda, dan periode ditutup.

## Tahap 6 Uji penerimaan dan penerapan

Jalankan uji fungsi, akses, transaksi, Excel, backup dan restore, serta uji penerimaan dengan ketiga role. Konfigurasi produksi meliputi HTTPS, storage privat, scheduler, log error, secret di lingkungan, dan akun operasional. Periksa kembali batasan penonaktifan akun sebelum akses pegawai sungguhan diberikan.

Hasil tahap: daftar uji lulus, masalah tersisa tercatat, petunjuk penggunaan per role, petunjuk pengelolaan aplikasi, serta prosedur pemulihan dapat dijalankan. Penerapan ke lingkungan bersama dilakukan setelah hasil konkret ditinjau pemilik sistem.

## Paket yang diserahkan rekan pengembang

- Repository dan petunjuk menjalankannya dari lingkungan baru.

- Migration, seeder, dan diagram database yang telah diselaraskan bila ada perubahan.

- Spesifikasi API seperti OpenAPI atau koleksi request, termasuk contoh berhasil dan gagal.

- Hasil uji otomatis serta skenario uji penerimaan ketiga role.

- Contoh Excel sintetis dan aturan mapping kolomnya.

- Petunjuk scheduler, storage, backup dan restore, deployment, serta konfigurasi tanpa membagikan secret.

- Daftar fitur yang ditunda dan keputusan baru yang belum disetujui.

# 18 Keputusan yang masih perlu ditutup

Daftar ini tidak menunda penulisan fondasi backend. Pengembang mengerjakan keputusan yang sudah pasti sambil menyelesaikan pilihan yang berdampak pada fitur terkait. Rekomendasi di bawah bukan perubahan schema yang sudah dilakukan.

| **Topik** | **Keadaan sekarang dan langkah yang disarankan** |
|----|----|
| Format Excel resmi | .xlsx dan gaji lama sudah pasti. Tinjau contoh kolom bagian 14 dengan pengelola sebelum finalisasi template. |
| Upload | Batas PDF JPG PNG dan 10 MiB masih usulan dari PRD lama. Tetapkan konfigurasi sebelum endpoint dipakai pengguna. |
| Akun nonaktif | USERS belum memiliki penanda aktif. Jika penonaktifan dibutuhkan, revisi model dan migration dengan kolom status akun sebelum rilis; reset password tidak dianggap penonaktifan. |
| Persyaratan dihentikan | Tidak ada status aktif pada master syarat. Perubahan wajib atau nama didukung, penonaktifan jenis syarat perlu rancangan tambahan. |
| Pengajuan ulang setelah ditolak | Rekomendasi boleh membuat pengajuan baru dalam periode dibuka bila tidak ada target sama yang aktif atau disetujui. Sahkan sebelum fitur itu dibuka. |
| Pembukaan kembali periode | Rekomendasi tersedia sebagai aksi Admin yang diaudit. Pengajuan perlu_perbaikan tetap terkunci sampai ada keputusan pembukaan. |
| Snapshot identitas historis | Schema hanya membekukan persyaratan dan detail KGB. Jika keluaran lama harus identik, sepakati perluasan snapshot atau arsip. |
| Pengajuan pribadi Admin atau Verifikator | Akun hanya satu role dan hak pengajuan pada matriks untuk Pegawai. Jika diperlukan, tetapkan izin pengajuan pribadi tanpa membuka persetujuan diri sendiri. |
| Koreksi TMT yang sudah dibekukan | Baseline tidak mengubah target pengajuan terkirim melalui edit umum. Putuskan alur koreksi khusus bila kasus ini perlu dilayani. |
| Kapasitas dan operasional | Tetapkan jumlah pengguna, server, retensi berkas, backup, dan pemilik pengelolaan aplikasi sebelum penerapan. |

Fitur yang membutuhkan atribut baru harus diselaraskan dari CDM atau LDM, PDM, migration, hingga API. Jangan menyimpulkan bahwa semua kebutuhan lama otomatis dipenuhi karena jumlah tabel sekarang sudah lengkap.

# 19 Sumber dan jejak perubahan

## Acuan proyek

\[P1\] SiSDM_1.1.sql, dibuat 26 September 2026 pukul 22.22 sesuai header file. Ini menjadi acuan struktur fisik utama. Pemeriksaan dokumen ini bersifat statis dan tidak mengubah file tersebut.

\[P2\] SiSDM_PDM_1.1(1).pdm, dipakai untuk pencocokan nama tabel dan 108 kolom. Pembaruan UNIQUE KEY setelah versi PDM itu dinilai dari SQL terbaru, bukan diasumsikan sudah ada pada file PDM lama.

\[P3\] PRD SISDM KGB versi 1.2 tanggal 20 September 2026, SOP KGB, contoh keluaran KGB, poster persyaratan, dan klarifikasi lanjutan pengguna. Keputusan lanjutan tentang TMT dua tahun, penghapusan gaji baru, tidak mencatat SK KGB baru, dan schema akhir mengungguli usulan yang tidak sesuai di versi lama.

Perubahan penting versi 1.3 adalah penyelarasan kebutuhan terhadap 19 tabel aktual; pemisahan data yang dibekukan dari identitas master terkini; aturan TMT dan pengingat yang sudah dipilih; pencatatan batasan schema; serta penambahan kontrak API, skenario uji, dan tahapan serah terima backend sampai integrasi.

## Rujukan teknis

\[T1\] MySQL 8.4 Reference Manual, CHECK Constraints. <https://dev.mysql.com/doc/refman/8.4/en/create-table-check-constraints.html>

\[T2\] MySQL 8.4 Reference Manual, Automatic Initialization and Updating for TIMESTAMP and DATETIME. <https://dev.mysql.com/doc/refman/8.4/en/timestamp-initialization.html>

\[T3\] Laravel 12.x documentation, Eloquent Getting Started, bagian konfigurasi model, primary key, dan timestamps. <https://laravel.com/docs/12.x/eloquent>

\[T4\] Laravel 12.x documentation, Sanctum SPA Authentication. <https://laravel.com/docs/12.x/sanctum>

Rujukan diakses pada 26 September 2026. Versi dokumentasi Laravel di atas adalah rujukan perilaku yang diperiksa, bukan penetapan versi framework proyek. Pengembang harus mengunci versi yang dipakai dan menyesuaikan implementasi dengan dokumentasinya.

# Lampiran A Kamus data SQL

Kamus ini mengikuti 108 kolom dalam SQL. **Wajib** berarti NOT NULL pada database, bukan selalu wajib diisi manual oleh pengguna. Kolom otomatis atau foreign key sering diisi backend. Kolom opsional pada database tetap dapat diwajibkan oleh aturan aplikasi sebelum submit, persetujuan, atau ekspor.

PK berarti primary key, FK berarti foreign key, dan AI berarti AUTO_INCREMENT. Semua FK menggunakan RESTRICT untuk hapus dan ubah. UQ pada dua kolom berarti unik sebagai pasangan; lihat daftar lengkap pada bagian 2. Tipe, nama kolom, dan nilai default dipertahankan dari file SQL.

## A1 ROLES

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_ROLE | INT | Ya | PK dan AI. |
| KODE_ROLE | CHAR(4) | Ya | UQ. Kode role unik, maksimum empat karakter. |
| NAMA_ROLE | VARCHAR(50) | Ya | Nama role yang ditampilkan. |

## A2 USERS

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| USER_ID | INT | Ya | PK dan AI. |
| ID_PEGAWAI | INT | Ya | FK ke PEGAWAI. UQ. |
| ID_ROLE | INT | Ya | FK ke ROLES. |
| USERNAME | VARCHAR(50) | Ya | UQ. Identitas login unik. Rekomendasi akun awal memakai nilai NIP. |
| EMAIL | VARCHAR(255) | Tidak | Opsional dan tidak unik dalam SQL; bukan identitas login pada baseline. |
| PASSWORD | VARCHAR(255) | Ya | Hash password; dilarang disimpan plaintext atau dikirim dalam respons. |

## A3 UNIT KERJA

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_UNIT | INT | Ya | PK dan AI. |
| NAMA_UNIT | VARCHAR(128) | Ya | Nama unit kerja. |
| TIPE_UNIT | CHAR(4) | Ya | BNNP atau BNNK. Rilis awal tetap sesuai cakupan BNNP. |

## A4 JABATAN

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_JABATAN | INT | Ya | PK dan AI. |
| NAMA_JABATAN | VARCHAR(128) | Ya | Nama jabatan. |
| JENIS_JABATAN | VARCHAR(64) | Ya | struktural, fungsional, atau pelaksana. |

## A5 PANGKAT GOLONGAN

| **Atribut**    | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan**         |
|----------------|--------------|-----------|----------------------------------|
| ID_PANGKAT     | INT          | Ya        | PK dan AI.                       |
| NAMA_PANGKAT   | VARCHAR(128) | Ya        | Nama pangkat.                    |
| GOLONGAN_RUANG | VARCHAR(128) | Ya        | Golongan atau ruang.             |
| URUTAN_TINGKAT | INT          | Ya        | Urutan pangkat; integer positif. |

## A6 PEGAWAI

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_PEGAWAI | INT | Ya | PK dan AI. |
| ID_UNIT | INT | Tidak | FK ke UNIT_KERJA. |
| ID_JABATAN | INT | Tidak | FK ke JABATAN. |
| ID_PANGKAT | INT | Tidak | FK ke PANGKAT_GOLONGAN. |
| NIP | CHAR(18) | Ya | UQ. String 18 digit, unik; pertahankan digit utuh saat ekspor. |
| NAMA_PEGAWAI | VARCHAR(128) | Ya | Nama pegawai terkini. |
| TEMPAT_LAHIR | VARCHAR(50) | Tidak | Tempat lahir; boleh belum diisi. |
| TGL_LAHIR | DATE | Tidak | Tanggal lahir; boleh belum diisi. |
| JENIS_KELAMIN | VARCHAR(20) | Tidak | laki-laki atau perempuan; NULL diperbolehkan. |
| NOMER_HP | VARCHAR(13) | Tidak | String kontak maksimum 13 karakter, bukan angka perhitungan. |
| TMT_KGB_TERAKHIR | DATE | Tidak | Dasar terkini untuk target dan pengingat; Admin mengisi berdasarkan bukti. |

## A7 RIWAYAT JABATAN

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_RIWAYAT | INT | Ya | PK dan AI. |
| ID_PEGAWAI | INT | Ya | FK ke PEGAWAI. |
| ID_JABATAN | INT | Ya | FK ke JABATAN. |
| TMT_JABATAN | DATE | Ya | Tanggal mulai berlaku jabatan pada riwayat. |
| NOMER_SK | VARCHAR(32) | Ya | Nomor dokumen jabatan atau pangkat pada riwayat; bukan SK KGB baru. |
| TANGGAL_SK | DATE | Ya | Tanggal dokumen riwayat jabatan atau pangkat. |
| FILE_SK | VARCHAR(255) | Tidak | Lokasi privat dokumen riwayat; opsional. |

## A8 RIWAYAT PANGKAT

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_RIWAYAT_PANGKAT | INT | Ya | PK dan AI. |
| ID_PEGAWAI | INT | Ya | FK ke PEGAWAI. |
| ID_PANGKAT | INT | Ya | FK ke PANGKAT_GOLONGAN. |
| TMT_PANGKAT | DATE | Ya | Tanggal mulai berlaku pangkat pada riwayat. |
| NOMER_SK | VARCHAR(32) | Ya | Nomor dokumen jabatan atau pangkat pada riwayat; bukan SK KGB baru. |
| TANGGAL_SK | DATE | Ya | Tanggal dokumen riwayat jabatan atau pangkat. |
| FILE_SK | VARCHAR(255) | Tidak | Lokasi privat dokumen riwayat; opsional. |

## A9 JENIS LAYANAN

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_LAYANAN | INT | Ya | PK dan AI. |
| KODE_LAYANAN | CHAR(8) | Ya | UQ. Kode layanan unik. |
| NAMA_LAYANAN | VARCHAR(64) | Ya | Nama layanan yang ditampilkan. |
| KATEGORI | VARCHAR(128) | Tidak | Kelompok layanan; opsional. |
| STATUS_LAYANAN | VARCHAR(16) | Ya | Default 'nonaktif'. aktif atau nonaktif; aktivasi dilakukan sengaja. |

## A10 PERIODE PENGAJUAN

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_PERIODE | INT | Ya | PK dan AI. |
| ID_LAYANAN | INT | Ya | FK ke JENIS_LAYANAN. |
| NAMA_PERIODE | VARCHAR(100) | Ya | Label periode administratif. |
| TAHUN | SMALLINT | Ya | Tahun administratif; bukan tipe teks dan bukan otomatis tahun target TMT. |
| STATUS_PERIODE | VARCHAR(10) | Ya | Default 'DIBUKA'. DIBUKA atau DITUTUP; dibedakan dari status layanan. |
| DITUTUP_PADA | DATETIME | Tidak | Waktu penutupan aktual; NULL ketika dibuka. Bukan jadwal penutupan. |

## A11 PERSYARATAN MASTER

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_PERSYARATAN | INT | Ya | PK dan AI. |
| ID_LAYANAN | INT | Ya | FK ke JENIS_LAYANAN. |
| NAMA_PERSYARATAN | VARCHAR(128) | Ya | Nama jenis dokumen yang disyaratkan. |
| WAJIB | BOOL | Ya | Boolean 0 opsional atau 1 wajib; bukan status aktif. |
| URUTAN | INT | Ya | Urutan penampilan atau tahap; integer positif. |

## A12 TAHAPAN APPROVAL

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_APPROVAL | INT | Ya | PK dan AI. |
| ID_LAYANAN | INT | Ya | FK ke JENIS_LAYANAN. |
| ID_ROLE | INT | Ya | FK ke ROLES. |
| URUTAN | INT | Ya | Urutan penampilan atau tahap; integer positif. |
| NAMA_TAHAP | VARCHAR(255) | Ya | Nama tahap; KGB memakai satu tahap verifikator. |

## A13 PENGAJUAN

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_PENGAJUAN | INT | Ya | PK dan AI. |
| ID_PEGAWAI | INT | Ya | FK ke PEGAWAI. |
| ID_PERIODE | INT | Ya | FK ke PERIODE_PENGAJUAN. |
| TANGGAL_PENGAJUAN | DATE | Tidak | Tanggal pengiriman pertama; NULL pada draf. Tidak ditimpa saat resubmit. |
| STATUS_PENGAJUAN | VARCHAR(32) | Ya | Default 'draft'. Domain dan transisi pada bagian 9. Tidak boleh ditulis bebas dari client. |
| CATATAN_VERIFIKATOR | VARCHAR(255) | Tidak | Catatan ringkas keputusan terakhir. Riwayat keputusan ada di APPROVAL_LOG. |

## A14 DETAIL KGB

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_PENGAJUAN | INT | Ya | PK. FK ke PENGAJUAN. Tidak AI; nilainya mengikuti pengajuan induk. |
| GAJI_POKOK_LAMA | INT | Tidak | Gaji yang berlaku sebelum KGB ini; pada surat terakhir bisa disebut gaji pokok baru. Rupiah utuh; opsional pada draf, wajib positif sebelum persetujuan dan ekspor. |
| TMT_KGB_DIAJUKAN | DATE | Tidak | Target dari TMT terakhir ditambah dua tahun kalender; wajib sebelum pengiriman. |
| TMT_KGB_TERAKHIR | DATE | Tidak | Salinan dasar TMT pengajuan; wajib sebelum pengiriman. |

## A15 PERSYARATAN PENGAJUAN

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_ITEM | INT | Ya | PK dan AI. |
| ID_PENGAJUAN | INT | Ya | FK ke PENGAJUAN. Bagian UQ gabungan. |
| ID_PERSYARATAN | INT | Ya | FK ke PERSYARATAN_MASTER. Bagian UQ gabungan. |
| NAMA_PERSYARATAN | VARCHAR(128) | Ya | Salinan nama syarat, bukan pembacaan nama master secara dinamis setelah dibekukan. |
| WAJIB | BOOL | Ya | Salinan sifat wajib pada pengajuan; 0 opsional, 1 wajib. |
| URUTAN | INT | Ya | Salinan urutan persyaratan untuk pengajuan. |
| DIBEKUKAN_PADA | DATETIME | Tidak | NULL pada draf; diisi saat submit pertama dan dipertahankan. |

## A16 DETAIL BERKAS

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_DETAIL_BERKAS | INT | Ya | PK dan AI. |
| ID_ITEM | INT | Ya | FK ke PERSYARATAN_PENGAJUAN. Bagian UQ gabungan. |
| FILE_PATH | VARCHAR(255) | Ya | Lokasi privat file. Dibuat backend, bukan path bebas dari client. |
| STATUS_VERIFIKASI | VARCHAR(32) | Ya | Default 'menunggu_verifikasi'. menunggu_verifikasi, valid, revisi. Hanya hasil versi terkait. |
| NOMER_VERSI | INT | Ya | Bagian UQ gabungan. Mulai 1 per ID_ITEM. Pasangan ID_ITEM dan NOMER_VERSI unik. |
| DIUNGGAH_PADA | DATETIME | Ya | Diisi backend ketika unggah berhasil; bukan timestamp otomatis SQL. |
| CATATAN | VARCHAR(255) | Tidak | Hasil pemeriksaan versi ini; wajib untuk revisi. SKP mencatat tahun dan predikat. |

## A17 APPROVAL LOG

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_APPROVAL_LOG | INT | Ya | PK dan AI. |
| ID_PENGAJUAN | INT | Ya | FK ke PENGAJUAN. |
| USER_ID | INT | Ya | FK ke USERS. |
| ID_APPROVAL | INT | Ya | FK ke TAHAPAN_APPROVAL. |
| KEPUTUSAN | VARCHAR(32) | Ya | disetujui, ditolak, perlu_perbaikan. Tidak ada default keputusan. |
| CATATAN | VARCHAR(255) | Tidak | Wajib di aplikasi ketika perlu_perbaikan atau ditolak. |
| WAKTU | TIMESTAMP | Ya | Waktu keputusan, diisi backend dan tidak diperbarui otomatis. |

## A18 LOG AKTIVITAS

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_LOG | INT | Ya | PK dan AI. |
| USER_ID | INT | Tidak | FK ke USERS. Boleh NULL untuk kejadian sistem atau scheduler. |
| AKTIVITAS | VARCHAR(255) | Ya | Ringkasan event maksimal 255 karakter; gunakan format konsisten. |
| ENTITY_TYPE | VARCHAR(50) | Tidak | Jenis objek yang dicatat; merupakan referensi log generik. |
| ENTITY_ID | INT | Tidak | ID objek log; tidak memiliki FK ke setiap jenis objek. |
| WAKTU | TIMESTAMP | Ya | Waktu kejadian, diisi backend dan dipertahankan. |

## A19 NOTIFIKASI

| **Atribut** | **Tipe SQL** | **Wajib** | **Kunci dan penggunaan** |
|----|----|----|----|
| ID_NOTIFIKASI | INT | Ya | PK dan AI. |
| USER_ID | INT | Ya | FK ke USERS. |
| JUDUL | VARCHAR(128) | Ya | Judul notifikasi milik penerima. |
| PESAN | VARCHAR(255) | Ya | Isi notifikasi maksimal 255 karakter. |
| IS_READ | BOOL | Ya | Default 0. 0 belum dibaca, 1 dibaca. Hanya penerima dapat menandainya. |
| CREATED_AT | DATETIME | Ya | Waktu pembuatan diisi backend; tidak ada UPDATED_AT. |

# Lampiran B Pemetaan seluruh relasi

Daftar berikut memuat 24 foreign key aktual. Kolom terakhir menunjukkan jumlah induk untuk satu baris anak: 1 berarti wajib, 0 atau 1 berarti opsional. Nama primary key pada induk sama dengan nama kolom FK yang ditulis. Induk dapat belum mempunyai anak; umumnya dapat mempunyai banyak anak, kecuali relasi USERS ke PEGAWAI dan DETAIL_KGB ke PENGAJUAN yang membatasi anak paling banyak satu.

| **Entitas anak**      | **Kolom FK**   | **Entitas induk**     | **Jumlah induk** |
|-----------------------|----------------|-----------------------|------------------|
| APPROVAL_LOG          | ID_PENGAJUAN   | PENGAJUAN             | 1                |
| APPROVAL_LOG          | USER_ID        | USERS                 | 1                |
| APPROVAL_LOG          | ID_APPROVAL    | TAHAPAN_APPROVAL      | 1                |
| DETAIL_BERKAS         | ID_ITEM        | PERSYARATAN_PENGAJUAN | 1                |
| DETAIL_KGB            | ID_PENGAJUAN   | PENGAJUAN             | 1                |
| LOG_AKTIVITAS         | USER_ID        | USERS                 | 0 atau 1         |
| NOTIFIKASI            | USER_ID        | USERS                 | 1                |
| PEGAWAI               | ID_PANGKAT     | PANGKAT_GOLONGAN      | 0 atau 1         |
| PEGAWAI               | ID_JABATAN     | JABATAN               | 0 atau 1         |
| PEGAWAI               | ID_UNIT        | UNIT_KERJA            | 0 atau 1         |
| PENGAJUAN             | ID_PEGAWAI     | PEGAWAI               | 1                |
| PENGAJUAN             | ID_PERIODE     | PERIODE_PENGAJUAN     | 1                |
| PERIODE_PENGAJUAN     | ID_LAYANAN     | JENIS_LAYANAN         | 1                |
| PERSYARATAN_MASTER    | ID_LAYANAN     | JENIS_LAYANAN         | 1                |
| PERSYARATAN_PENGAJUAN | ID_PERSYARATAN | PERSYARATAN_MASTER    | 1                |
| PERSYARATAN_PENGAJUAN | ID_PENGAJUAN   | PENGAJUAN             | 1                |
| RIWAYAT_JABATAN       | ID_JABATAN     | JABATAN               | 1                |
| RIWAYAT_JABATAN       | ID_PEGAWAI     | PEGAWAI               | 1                |
| RIWAYAT_PANGKAT       | ID_PEGAWAI     | PEGAWAI               | 1                |
| RIWAYAT_PANGKAT       | ID_PANGKAT     | PANGKAT_GOLONGAN      | 1                |
| TAHAPAN_APPROVAL      | ID_ROLE        | ROLES                 | 1                |
| TAHAPAN_APPROVAL      | ID_LAYANAN     | JENIS_LAYANAN         | 1                |
| USERS                 | ID_ROLE        | ROLES                 | 1                |
| USERS                 | ID_PEGAWAI     | PEGAWAI               | 1                |
