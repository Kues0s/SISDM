/*==============================================================*/
/* DBMS name:      MySQL 5.0                                    */
/* Created on:     26/09/2026 22:22:06                          */
/*==============================================================*/


drop table if exists APPROVAL_LOG;

drop table if exists DETAIL_BERKAS;

drop table if exists DETAIL_KGB;

drop table if exists JABATAN;

drop table if exists JENIS_LAYANAN;

drop table if exists LOG_AKTIVITAS;

drop table if exists NOTIFIKASI;

drop table if exists PANGKAT_GOLONGAN;

drop table if exists PEGAWAI;

drop table if exists PENGAJUAN;

drop table if exists PERIODE_PENGAJUAN;

drop table if exists PERSYARATAN_MASTER;

drop table if exists PERSYARATAN_PENGAJUAN;

drop table if exists RIWAYAT_JABATAN;

drop table if exists RIWAYAT_PANGKAT;

drop table if exists ROLES;

drop table if exists TAHAPAN_APPROVAL;

drop table if exists UNIT_KERJA;

drop table if exists USERS;

/*==============================================================*/
/* Table: APPROVAL_LOG                                          */
/*==============================================================*/
create table APPROVAL_LOG
(
   ID_APPROVAL_LOG      int not null auto_increment,
   ID_PENGAJUAN         int not null,
   USER_ID              int not null,
   ID_APPROVAL          int not null,
   KEPUTUSAN            varchar(32) not null,
   CATATAN              varchar(255),
   WAKTU                timestamp not null,
   primary key (ID_APPROVAL_LOG)
);

/*==============================================================*/
/* Table: DETAIL_BERKAS                                         */
/*==============================================================*/
create table DETAIL_BERKAS
(
   ID_DETAIL_BERKAS     int not null auto_increment,
   ID_ITEM              int not null,
   FILE_PATH            varchar(255) not null,
   STATUS_VERIFIKASI    varchar(32) not null default 'menunggu_verifikasi',
   NOMER_VERSI          int not null,
   DIUNGGAH_PADA        datetime not null,
   CATATAN              varchar(255),
   primary key (ID_DETAIL_BERKAS),
   unique key AK_AK_BERKAS_VERSI (ID_ITEM, NOMER_VERSI)
);

/*==============================================================*/
/* Table: DETAIL_KGB                                            */
/*==============================================================*/
create table DETAIL_KGB
(
   ID_PENGAJUAN         int not null,
   GAJI_POKOK_LAMA      int,
   TMT_KGB_DIAJUKAN     date,
   TMT_KGB_TERAKHIR     date,
   primary key (ID_PENGAJUAN)
);

/*==============================================================*/
/* Table: JABATAN                                               */
/*==============================================================*/
create table JABATAN
(
   ID_JABATAN           int not null auto_increment,
   NAMA_JABATAN         varchar(128) not null,
   JENIS_JABATAN        varchar(64) not null,
   primary key (ID_JABATAN)
);

/*==============================================================*/
/* Table: JENIS_LAYANAN                                         */
/*==============================================================*/
create table JENIS_LAYANAN
(
   ID_LAYANAN           int not null auto_increment,
   KODE_LAYANAN         char(8) not null,
   NAMA_LAYANAN         varchar(64) not null,
   KATEGORI             varchar(128),
   STATUS_LAYANAN       varchar(16) not null default 'nonaktif',
   primary key (ID_LAYANAN),
   unique key AK_AK_JENIS_LAYANAN_KODE_LAYANAN (KODE_LAYANAN)
);

/*==============================================================*/
/* Table: LOG_AKTIVITAS                                         */
/*==============================================================*/
create table LOG_AKTIVITAS
(
   ID_LOG               int not null auto_increment,
   USER_ID              int,
   AKTIVITAS            varchar(255) not null,
   ENTITY_TYPE          varchar(50),
   ENTITY_ID            int,
   WAKTU                timestamp not null,
   primary key (ID_LOG)
);

/*==============================================================*/
/* Table: NOTIFIKASI                                            */
/*==============================================================*/
create table NOTIFIKASI
(
   ID_NOTIFIKASI        int not null auto_increment,
   USER_ID              int not null,
   JUDUL                varchar(128) not null,
   PESAN                varchar(255) not null,
   IS_READ              bool not null default 0,
   CREATED_AT           datetime not null,
   primary key (ID_NOTIFIKASI)
);

/*==============================================================*/
/* Table: PANGKAT_GOLONGAN                                      */
/*==============================================================*/
create table PANGKAT_GOLONGAN
(
   ID_PANGKAT           int not null auto_increment,
   NAMA_PANGKAT         varchar(128) not null,
   GOLONGAN_RUANG       varchar(128) not null,
   URUTAN_TINGKAT       int not null,
   primary key (ID_PANGKAT)
);

/*==============================================================*/
/* Table: PEGAWAI                                               */
/*==============================================================*/
create table PEGAWAI
(
   ID_PEGAWAI           int not null auto_increment,
   ID_UNIT              int,
   ID_JABATAN           int,
   ID_PANGKAT           int,
   NIP                  char(18) not null,
   NAMA_PEGAWAI         varchar(128) not null,
   TEMPAT_LAHIR         varchar(50),
   TGL_LAHIR            date,
   JENIS_KELAMIN        varchar(20),
   NOMER_HP             varchar(13),
   TMT_KGB_TERAKHIR     date,
   primary key (ID_PEGAWAI),
   unique key AK_AK_PEGAWAI_NIP (NIP)
);

/*==============================================================*/
/* Table: PENGAJUAN                                             */
/*==============================================================*/
create table PENGAJUAN
(
   ID_PENGAJUAN         int not null auto_increment,
   ID_PEGAWAI           int not null,
   ID_PERIODE           int not null,
   TANGGAL_PENGAJUAN    date,
   STATUS_PENGAJUAN     varchar(32) not null default 'draft',
   CATATAN_VERIFIKATOR  varchar(255),
   primary key (ID_PENGAJUAN)
);

/*==============================================================*/
/* Table: PERIODE_PENGAJUAN                                     */
/*==============================================================*/
create table PERIODE_PENGAJUAN
(
   ID_PERIODE           int not null auto_increment,
   ID_LAYANAN           int not null,
   NAMA_PERIODE         varchar(100) not null,
   TAHUN                smallint not null,
   STATUS_PERIODE       varchar(10) not null default 'DIBUKA',
   DITUTUP_PADA         datetime,
   primary key (ID_PERIODE)
);

/*==============================================================*/
/* Table: PERSYARATAN_MASTER                                    */
/*==============================================================*/
create table PERSYARATAN_MASTER
(
   ID_PERSYARATAN       int not null auto_increment,
   ID_LAYANAN           int not null,
   NAMA_PERSYARATAN     varchar(128) not null,
   WAJIB                bool not null,
   URUTAN               int not null,
   primary key (ID_PERSYARATAN)
);

/*==============================================================*/
/* Table: PERSYARATAN_PENGAJUAN                                 */
/*==============================================================*/
create table PERSYARATAN_PENGAJUAN
(
   ID_ITEM              int not null auto_increment,
   ID_PENGAJUAN         int not null,
   ID_PERSYARATAN       int not null,
   NAMA_PERSYARATAN     varchar(128) not null,
   WAJIB                bool not null,
   URUTAN               int not null,
   DIBEKUKAN_PADA       datetime,
   primary key (ID_ITEM),
   unique key AK_AK_PENGAJUAN_PERSYARATAN (ID_PENGAJUAN, ID_PERSYARATAN)
);

/*==============================================================*/
/* Table: RIWAYAT_JABATAN                                       */
/*==============================================================*/
create table RIWAYAT_JABATAN
(
   ID_RIWAYAT           int not null auto_increment,
   ID_PEGAWAI           int not null,
   ID_JABATAN           int not null,
   TMT_JABATAN          date not null,
   NOMER_SK             varchar(32) not null,
   TANGGAL_SK           date not null,
   FILE_SK              varchar(255),
   primary key (ID_RIWAYAT)
);

/*==============================================================*/
/* Table: RIWAYAT_PANGKAT                                       */
/*==============================================================*/
create table RIWAYAT_PANGKAT
(
   ID_RIWAYAT_PANGKAT   int not null auto_increment,
   ID_PEGAWAI           int not null,
   ID_PANGKAT           int not null,
   TMT_PANGKAT          date not null,
   NOMER_SK             varchar(32) not null,
   TANGGAL_SK           date not null,
   FILE_SK              varchar(255),
   primary key (ID_RIWAYAT_PANGKAT)
);

/*==============================================================*/
/* Table: ROLES                                                 */
/*==============================================================*/
create table ROLES
(
   ID_ROLE              int not null auto_increment,
   KODE_ROLE            char(4) not null,
   NAMA_ROLE            varchar(50) not null,
   primary key (ID_ROLE),
   unique key AK_AK_ROLES_KODE_ROLES (KODE_ROLE)
);

/*==============================================================*/
/* Table: TAHAPAN_APPROVAL                                      */
/*==============================================================*/
create table TAHAPAN_APPROVAL
(
   ID_APPROVAL          int not null auto_increment,
   ID_LAYANAN           int not null,
   ID_ROLE              int not null,
   URUTAN               int not null,
   NAMA_TAHAP           varchar(255) not null,
   primary key (ID_APPROVAL)
);

/*==============================================================*/
/* Table: UNIT_KERJA                                            */
/*==============================================================*/
create table UNIT_KERJA
(
   ID_UNIT              int not null auto_increment,
   NAMA_UNIT            varchar(128) not null,
   TIPE_UNIT            char(4) not null,
   primary key (ID_UNIT)
);

/*==============================================================*/
/* Table: USERS                                                 */
/*==============================================================*/
create table USERS
(
   USER_ID              int not null auto_increment,
   ID_PEGAWAI           int not null,
   ID_ROLE              int not null,
   USERNAME             varchar(50) not null,
   EMAIL                varchar(255),
   PASSWORD             varchar(255) not null,
   primary key (USER_ID),
   unique key AK_AK_USERS_USERNAME (USERNAME),
   unique key AK_AK_USERS_PEGAWAI (ID_PEGAWAI)
);

alter table APPROVAL_LOG add constraint FK_MEMPUNYAI_APPROVAL foreign key (ID_PENGAJUAN)
      references PENGAJUAN (ID_PENGAJUAN) on delete restrict on update restrict;

alter table APPROVAL_LOG add constraint FK_MENCATAT_APPROVAL_LOG foreign key (USER_ID)
      references USERS (USER_ID) on delete restrict on update restrict;

alter table APPROVAL_LOG add constraint FK_TAHAPAN_LOG foreign key (ID_APPROVAL)
      references TAHAPAN_APPROVAL (ID_APPROVAL) on delete restrict on update restrict;

alter table DETAIL_BERKAS add constraint FK_MEMILIKI_VERIFIKASI_BERKAS foreign key (ID_ITEM)
      references PERSYARATAN_PENGAJUAN (ID_ITEM) on delete restrict on update restrict;

alter table DETAIL_KGB add constraint FK_MEMPUNYAI_DETAIL foreign key (ID_PENGAJUAN)
      references PENGAJUAN (ID_PENGAJUAN) on delete restrict on update restrict;

alter table LOG_AKTIVITAS add constraint FK_MEMILIKI_LOG foreign key (USER_ID)
      references USERS (USER_ID) on delete restrict on update restrict;

alter table NOTIFIKASI add constraint FK_MENDAPAT foreign key (USER_ID)
      references USERS (USER_ID) on delete restrict on update restrict;

alter table PEGAWAI add constraint FK_MEMPUNYAI foreign key (ID_PANGKAT)
      references PANGKAT_GOLONGAN (ID_PANGKAT) on delete restrict on update restrict;

alter table PEGAWAI add constraint FK_MENJABAT foreign key (ID_JABATAN)
      references JABATAN (ID_JABATAN) on delete restrict on update restrict;

alter table PEGAWAI add constraint FK_TERGABUNG foreign key (ID_UNIT)
      references UNIT_KERJA (ID_UNIT) on delete restrict on update restrict;

alter table PENGAJUAN add constraint FK_DAPAT_MENGAJUKAN foreign key (ID_PEGAWAI)
      references PEGAWAI (ID_PEGAWAI) on delete restrict on update restrict;

alter table PENGAJUAN add constraint FK_MENAMPUNG_PENGAJUAN foreign key (ID_PERIODE)
      references PERIODE_PENGAJUAN (ID_PERIODE) on delete restrict on update restrict;

alter table PERIODE_PENGAJUAN add constraint FK_MEMILIKI_PERIODE foreign key (ID_LAYANAN)
      references JENIS_LAYANAN (ID_LAYANAN) on delete restrict on update restrict;

alter table PERSYARATAN_MASTER add constraint FK_DIMILIKI foreign key (ID_LAYANAN)
      references JENIS_LAYANAN (ID_LAYANAN) on delete restrict on update restrict;

alter table PERSYARATAN_PENGAJUAN add constraint FK_MEMEILIKI_PERSYARATAN_MASTER foreign key (ID_PERSYARATAN)
      references PERSYARATAN_MASTER (ID_PERSYARATAN) on delete restrict on update restrict;

alter table PERSYARATAN_PENGAJUAN add constraint FK_MEMLIKI_PERSYARATAN_PENGAJUAN foreign key (ID_PENGAJUAN)
      references PENGAJUAN (ID_PENGAJUAN) on delete restrict on update restrict;

alter table RIWAYAT_JABATAN add constraint FK_MEMILIKI_JABATAN foreign key (ID_JABATAN)
      references JABATAN (ID_JABATAN) on delete restrict on update restrict;

alter table RIWAYAT_JABATAN add constraint FK_MEMPUNYAI_RIWAYAT_JABATAN foreign key (ID_PEGAWAI)
      references PEGAWAI (ID_PEGAWAI) on delete restrict on update restrict;

alter table RIWAYAT_PANGKAT add constraint FK_MEMILIKI foreign key (ID_PEGAWAI)
      references PEGAWAI (ID_PEGAWAI) on delete restrict on update restrict;

alter table RIWAYAT_PANGKAT add constraint FK_MEMILIKI_GOLONGAN foreign key (ID_PANGKAT)
      references PANGKAT_GOLONGAN (ID_PANGKAT) on delete restrict on update restrict;

alter table TAHAPAN_APPROVAL add constraint FK_AKSES foreign key (ID_ROLE)
      references ROLES (ID_ROLE) on delete restrict on update restrict;

alter table TAHAPAN_APPROVAL add constraint FK_TERDAPAT foreign key (ID_LAYANAN)
      references JENIS_LAYANAN (ID_LAYANAN) on delete restrict on update restrict;

alter table USERS add constraint FK_MEMPUNYAI_PERAN foreign key (ID_ROLE)
      references ROLES (ID_ROLE) on delete restrict on update restrict;

alter table USERS add constraint FK_PEGAWAI_MEMBUAT foreign key (ID_PEGAWAI)
      references PEGAWAI (ID_PEGAWAI) on delete restrict on update restrict;

