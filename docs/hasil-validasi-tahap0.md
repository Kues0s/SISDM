# Laporan Hasil Validasi Database - Tahap 0

**Tanggal & Waktu:** 29 September 2026  
**Basis Data:** `sisdm_dev_v13`  
**Sumber Skema:** `docs/SiSDM_1.1.sql` (tanpa perubahan/modifikasi)  
**Versi Mesin Database:** MySQL Community Server 8.4.3 (Win64 on x86_64)

---

## 1. Ringkasan Kuantitatif Skema

Hasil query verifikasi melalui `information_schema`:

| Komponen | Target PRD | Hasil Verifikasi | Status |
|---|:---:|:---:|:---:|
| **Jumlah Tabel** | 19 | 19 | Sesuai |
| **Jumlah Kolom** | 108 | 108 | Sesuai |
| **Jumlah Foreign Key** | 24 | 24 | Sesuai |
| **Aturan FK (ON DELETE & UPDATE)** | RESTRICT | RESTRICT (24/24) | Sesuai |
| **Jumlah Kolom AUTO_INCREMENT** | 18 | 18 | Sesuai |
| **Jumlah Unique Key di Luar PK** | 7 | 7 | Sesuai |

---

## 2. Rincian Unique Key di Luar Primary Key (7 Constraints)

| No | Nama Tabel | Nama Constraint Unique | Kolom |
|:--:|---|---|---|
| 1 | `DETAIL_BERKAS` | `AK_AK_BERKAS_VERSI` | `ID_ITEM`, `NOMER_VERSI` |
| 2 | `JENIS_LAYANAN` | `AK_AK_JENIS_LAYANAN_KODE_LAYANAN` | `KODE_LAYANAN` |
| 3 | `PEGAWAI` | `AK_AK_PEGAWAI_NIP` | `NIP` |
| 4 | `PERSYARATAN_PENGAJUAN` | `AK_AK_PENGAJUAN_PERSYARATAN` | `ID_PENGAJUAN`, `ID_PERSYARATAN` |
| 5 | `ROLES` | `AK_AK_ROLES_KODE_ROLES` | `KODE_ROLE` |
| 6 | `USERS` | `AK_AK_USERS_PEGAWAI` | `ID_PEGAWAI` |
| 7 | `USERS` | `AK_AK_USERS_USERNAME` | `USERNAME` |

---

## 3. Rincian Engine dan Charset Seluruh Tabel (19 Tabel)

Seluruh 19 tabel menggunakan **Engine InnoDB** dan **Charset utf8mb4** (Collation `utf8mb4_unicode_ci`):

| No | Nama Tabel | Engine | Charset | Collation | Jumlah Kolom | AUTO_INCREMENT |
|:--:|---|:---:|:---:|:---:|:---:|---|
| 1 | `APPROVAL_LOG` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 7 | `ID_APPROVAL_LOG` |
| 2 | `DETAIL_BERKAS` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 7 | `ID_DETAIL_BERKAS` |
| 3 | `DETAIL_KGB` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 4 | *(Tidak ada / PK mengikuti `ID_PENGAJUAN`)* |
| 4 | `JABATAN` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 3 | `ID_JABATAN` |
| 5 | `JENIS_LAYANAN` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 5 | `ID_LAYANAN` |
| 6 | `LOG_AKTIVITAS` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 6 | `ID_LOG` |
| 7 | `NOTIFIKASI` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 6 | `ID_NOTIFIKASI` |
| 8 | `PANGKAT_GOLONGAN` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 4 | `ID_PANGKAT` |
| 9 | `PEGAWAI` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 11 | `ID_PEGAWAI` |
| 10 | `PENGAJUAN` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 6 | `ID_PENGAJUAN` |
| 11 | `PERIODE_PENGAJUAN` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 6 | `ID_PERIODE` |
| 12 | `PERSYARATAN_MASTER` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 5 | `ID_PERSYARATAN` |
| 13 | `PERSYARATAN_PENGAJUAN` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 7 | `ID_ITEM` |
| 14 | `RIWAYAT_JABATAN` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 7 | `ID_RIWAYAT` |
| 15 | `RIWAYAT_PANGKAT` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 7 | `ID_RIWAYAT_PANGKAT` |
| 16 | `ROLES` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 3 | `ID_ROLE` |
| 17 | `TAHAPAN_APPROVAL` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 5 | `ID_APPROVAL` |
| 18 | `UNIT_KERJA` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 3 | `ID_UNIT` |
| 19 | `USERS` | InnoDB | utf8mb4 | utf8mb4_unicode_ci | 6 | `USER_ID` |
| **Total** | **19 Tabel** | - | - | - | **108 Kolom** | **18 AUTO_INCREMENT** |

*Catatan: Tidak ditemukan tabel dengan engine selain InnoDB atau charset selain utf8mb4.*

---

## 4. Ringkasan DDL (`SHOW CREATE TABLE`) Tabel Kunci

### A. Tabel `USERS`
```sql
CREATE TABLE `users` (
  `USER_ID` int NOT NULL AUTO_INCREMENT,
  `ID_PEGAWAI` int NOT NULL,
  `ID_ROLE` int NOT NULL,
  `USERNAME` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `EMAIL` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `PASSWORD` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`USER_ID`),
  UNIQUE KEY `AK_AK_USERS_USERNAME` (`USERNAME`),
  UNIQUE KEY `AK_AK_USERS_PEGAWAI` (`ID_PEGAWAI`),
  KEY `FK_MEMPUNYAI_PERAN` (`ID_ROLE`),
  CONSTRAINT `FK_MEMPUNYAI_PERAN` FOREIGN KEY (`ID_ROLE`) REFERENCES `roles` (`ID_ROLE`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `FK_PEGAWAI_MEMBUAT` FOREIGN KEY (`ID_PEGAWAI`) REFERENCES `pegawai` (`ID_PEGAWAI`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
- **Karakteristik:** `USER_ID` bertindak sebagai PK. Memiliki relasi 1-to-1 dengan `PEGAWAI` melalui Unique Key `AK_AK_USERS_PEGAWAI`. Relasi ke `ROLES` dan `PEGAWAI` keduanya `RESTRICT`.

### B. Tabel `DETAIL_KGB`
```sql
CREATE TABLE `detail_kgb` (
  `ID_PENGAJUAN` int NOT NULL,
  `GAJI_POKOK_LAMA` int DEFAULT NULL,
  `TMT_KGB_DIAJUKAN` date DEFAULT NULL,
  `TMT_KGB_TERAKHIR` date DEFAULT NULL,
  PRIMARY KEY (`ID_PENGAJUAN`),
  CONSTRAINT `FK_MEMPUNYAI_DETAIL` FOREIGN KEY (`ID_PENGAJUAN`) REFERENCES `pengajuan` (`ID_PENGAJUAN`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
- **Karakteristik:** Tidak memiliki kolom `AUTO_INCREMENT`. `ID_PENGAJUAN` adalah Primary Key sekaligus Foreign Key ke tabel `PENGAJUAN`, memastikan relasi 1-ke-maksimal-1. Tidak ada kolom gaji pokok baru.

### C. Tabel `DETAIL_BERKAS`
```sql
CREATE TABLE `detail_berkas` (
  `ID_DETAIL_BERKAS` int NOT NULL AUTO_INCREMENT,
  `ID_ITEM` int NOT NULL,
  `FILE_PATH` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `STATUS_VERIFIKASI` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu_verifikasi',
  `NOMER_VERSI` int NOT NULL,
  `DIUNGGAH_PADA` datetime NOT NULL,
  `CATATAN` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`ID_DETAIL_BERKAS`),
  UNIQUE KEY `AK_AK_BERKAS_VERSI` (`ID_ITEM`,`NOMER_VERSI`),
  CONSTRAINT `FK_MEMILIKI_VERIFIKASI_BERKAS` FOREIGN KEY (`ID_ITEM`) REFERENCES `persyaratan_pengajuan` (`ID_ITEM`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
- **Karakteristik:** Menyimpan versi berkas per item melalui composite unique key `AK_AK_BERKAS_VERSI (ID_ITEM, NOMER_VERSI)`. Default status verifikasi `menunggu_verifikasi`.

### D. Tabel `PERSYARATAN_PENGAJUAN`
```sql
CREATE TABLE `persyaratan_pengajuan` (
  `ID_ITEM` int NOT NULL AUTO_INCREMENT,
  `ID_PENGAJUAN` int NOT NULL,
  `ID_PERSYARATAN` int NOT NULL,
  `NAMA_PERSYARATAN` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `WAJIB` tinyint(1) NOT NULL,
  `URUTAN` int NOT NULL,
  `DIBEKUKAN_PADA` datetime DEFAULT NULL,
  PRIMARY KEY (`ID_ITEM`),
  UNIQUE KEY `AK_AK_PENGAJUAN_PERSYARATAN` (`ID_PENGAJUAN`,`ID_PERSYARATAN`),
  KEY `FK_MEMEILIKI_PERSYARATAN_MASTER` (`ID_PERSYARATAN`),
  CONSTRAINT `FK_MEMEILIKI_PERSYARATAN_MASTER` FOREIGN KEY (`ID_PERSYARATAN`) REFERENCES `persyaratan_master` (`ID_PERSYARATAN`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `FK_MEMLIKI_PERSYARATAN_PENGAJUAN` FOREIGN KEY (`ID_PENGAJUAN`) REFERENCES `pengajuan` (`ID_PENGAJUAN`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
- **Karakteristik:** Menyimpan snapshot persyaratan per pengajuan. Memiliki composite unique key `AK_AK_PENGAJUAN_PERSYARATAN (ID_PENGAJUAN, ID_PERSYARATAN)` dan kolom `DIBEKUKAN_PADA` yang terisi saat submit pertama.

---

## 5. Rincian Seluruh 24 Foreign Key

Semua foreign key menggunakan `ON DELETE RESTRICT` dan `ON UPDATE RESTRICT`:

1. `APPROVAL_LOG.ID_PENGAJUAN` &rarr; `PENGAJUAN.ID_PENGAJUAN` (`FK_MEMPUNYAI_APPROVAL`)
2. `APPROVAL_LOG.USER_ID` &rarr; `USERS.USER_ID` (`FK_MENCATAT_APPROVAL_LOG`)
3. `APPROVAL_LOG.ID_APPROVAL` &rarr; `TAHAPAN_APPROVAL.ID_APPROVAL` (`FK_TAHAPAN_LOG`)
4. `DETAIL_BERKAS.ID_ITEM` &rarr; `PERSYARATAN_PENGAJUAN.ID_ITEM` (`FK_MEMILIKI_VERIFIKASI_BERKAS`)
5. `DETAIL_KGB.ID_PENGAJUAN` &rarr; `PENGAJUAN.ID_PENGAJUAN` (`FK_MEMPUNYAI_DETAIL`)
6. `LOG_AKTIVITAS.USER_ID` &rarr; `USERS.USER_ID` (`FK_MEMILIKI_LOG`)
7. `NOTIFIKASI.USER_ID` &rarr; `USERS.USER_ID` (`FK_MENDAPAT`)
8. `PEGAWAI.ID_PANGKAT` &rarr; `PANGKAT_GOLONGAN.ID_PANGKAT` (`FK_MEMPUNYAI`)
9. `PEGAWAI.ID_JABATAN` &rarr; `JABATAN.ID_JABATAN` (`FK_MENJABAT`)
10. `PEGAWAI.ID_UNIT` &rarr; `UNIT_KERJA.ID_UNIT` (`FK_TERGABUNG`)
11. `PENGAJUAN.ID_PEGAWAI` &rarr; `PEGAWAI.ID_PEGAWAI` (`FK_DAPAT_MENGAJUKAN`)
12. `PENGAJUAN.ID_PERIODE` &rarr; `PERIODE_PENGAJUAN.ID_PERIODE` (`FK_MENAMPUNG_PENGAJUAN`)
13. `PERIODE_PENGAJUAN.ID_LAYANAN` &rarr; `JENIS_LAYANAN.ID_LAYANAN` (`FK_MEMILIKI_PERIODE`)
14. `PERSYARATAN_MASTER.ID_LAYANAN` &rarr; `JENIS_LAYANAN.ID_LAYANAN` (`FK_DIMILIKI`)
15. `PERSYARATAN_PENGAJUAN.ID_PERSYARATAN` &rarr; `PERSYARATAN_MASTER.ID_PERSYARATAN` (`FK_MEMEILIKI_PERSYARATAN_MASTER`)
16. `PERSYARATAN_PENGAJUAN.ID_PENGAJUAN` &rarr; `PENGAJUAN.ID_PENGAJUAN` (`FK_MEMLIKI_PERSYARATAN_PENGAJUAN`)
17. `RIWAYAT_JABATAN.ID_JABATAN` &rarr; `JABATAN.ID_JABATAN` (`FK_MEMILIKI_JABATAN`)
18. `RIWAYAT_JABATAN.ID_PEGAWAI` &rarr; `PEGAWAI.ID_PEGAWAI` (`FK_MEMPUNYAI_RIWAYAT_JABATAN`)
19. `RIWAYAT_PANGKAT.ID_PEGAWAI` &rarr; `PEGAWAI.ID_PEGAWAI` (`FK_MEMILIKI`)
20. `RIWAYAT_PANGKAT.ID_PANGKAT` &rarr; `PANGKAT_GOLONGAN.ID_PANGKAT` (`FK_MEMILIKI_GOLONGAN`)
21. `TAHAPAN_APPROVAL.ID_ROLE` &rarr; `ROLES.ID_ROLE` (`FK_AKSES`)
22. `TAHAPAN_APPROVAL.ID_LAYANAN` &rarr; `JENIS_LAYANAN.ID_LAYANAN` (`FK_TERDAPAT`)
23. `USERS.ID_ROLE` &rarr; `ROLES.ID_ROLE` (`FK_MEMPUNYAI_PERAN`)
24. `USERS.ID_PEGAWAI` &rarr; `PEGAWAI.ID_PEGAWAI` (`FK_PEGAWAI_MEMBUAT`)

---

## 6. Kesimpulan Validasi

Skema database pada [docs/SiSDM_1.1.sql](SiSDM_1.1.sql) telah diimpor ke database `sisdm_dev_v13` pada MySQL 8.4.3 tanpa ada error dan memenuhi 100% kriteria kontraktual baseline PRD Bagian 2 dan Bagian 17.
