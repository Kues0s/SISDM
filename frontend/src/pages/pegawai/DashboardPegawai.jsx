import { AlertCircle, CalendarClock, ClipboardCheck, Eye, FileText, IdCard, RotateCcw, Upload } from 'lucide-react';
import { useAuth } from '../../context/AuthContext';
import useApiData from '../../hooks/useApiData';
import { API } from '../../lib/api';
import { formatTanggal, formatWaktu, selisihHari, LABEL_STATUS_PENGAJUAN } from '../../lib/format';
import {
  DashboardTemplate, Panel, WelcomeBanner, AlertBanner, Button, StatusBadge, EmptyState, PageLoading, PageError, buttonClass,
} from '../../components/dashboard';

/** Status berkas versi terkini -> tone + label. Tidak ada berkas = belum diunggah (bukan nilai database). */
function tampilanBerkas(berkas) {
  if (!berkas) return { tone: 'gray', label: 'Belum Diunggah' };
  if (berkas.status_verifikasi === 'valid') return { tone: 'green', label: 'Valid' };
  if (berkas.status_verifikasi === 'revisi') return { tone: 'orange', label: 'Perlu Perbaikan' };
  return { tone: 'blue', label: 'Menunggu Verifikasi' };
}

function BerkasList({ items, idPengajuan }) {
  const tautanPengajuan = `/pegawai/pengajuan/${idPengajuan}`;
  if (!items.length) return <EmptyState>Belum ada persyaratan pada pengajuan ini.</EmptyState>;
  return (
    <ul className="flex flex-col">
      {[...items].sort((a, b) => a.urutan - b.urutan).map((item) => {
        const berkas = item.berkas_terkini;
        const t = tampilanBerkas(berkas);
        const perbaikan = t.tone === 'orange';
        return (
          <li key={item.id_item} className="flex flex-wrap items-center justify-between gap-3 border-b border-surface py-3 last:border-0">
            <div className="flex min-w-0 gap-3">
              <FileText size={18} className={`mt-0.5 shrink-0 ${perbaikan ? 'text-red-500' : 'text-blue-500'}`} aria-hidden="true" />
              <div>
                <p className="text-sm text-navy"><strong className="font-semibold">{item.nama_persyaratan}</strong>{!item.wajib && ' (opsional)'}</p>
                {berkas && <p className="mt-0.5 text-xs text-muted">Versi {berkas.nomer_versi} • Diunggah {formatWaktu(berkas.diunggah_pada)}</p>}
                {perbaikan && (
                  <p className="mt-0.5 flex items-center gap-1 text-xs text-bad">
                    <AlertCircle size={12} aria-hidden="true" /> Catatan verifikator: {berkas.catatan || 'Mohon unggah ulang berkas ini.'}
                  </p>
                )}
              </div>
            </div>
            <div className="flex items-center gap-2">
              <StatusBadge tone={t.tone}>{t.label}</StatusBadge>
              {berkas && (
                <a
                  className={buttonClass('ghost')}
                  href={`${API}/berkas/${berkas.id_detail_berkas}/download`}
                  target="_blank"
                  rel="noreferrer"
                  aria-label={`Lihat berkas ${item.nama_persyaratan}`}
                >
                  <Eye size={15} aria-hidden="true" />
                </a>
              )}
              {perbaikan && <Button to={tautanPengajuan} icon={RotateCcw}>Ganti</Button>}
              {!berkas && <Button variant="ghost" to={tautanPengajuan} icon={Upload}>Unggah</Button>}
            </div>
          </li>
        );
      })}
    </ul>
  );
}

export default function DashboardPegawai() {
  const { user } = useAuth();
  const dash = useApiData(`${API}/dashboard`);
  const d = dash.data?.data;
  const idPengajuan = d?.pengajuan_aktif?.id_pengajuan;
  const detail = useApiData(idPengajuan ? `${API}/pengajuan/${idPengajuan}` : null);
  const master = useApiData(`${API}/persyaratan-master`);

  const tmt = d?.tmt_info;
  const pengajuan = d?.pengajuan_aktif;
  const sisaHari = selisihHari(tmt?.tmt_kgb_diajukan);
  const hariKePengingat = selisihHari(tmt?.tanggal_pengingat);
  const masukPengingat = tmt?.siap_diajukan && hariKePengingat !== null && hariKePengingat <= 0;
  const bermasalah = pengajuan && ['perlu_perbaikan', 'ditolak'].includes(pengajuan.status_pengajuan);
  const wajibMaster = (master.data?.data ?? []).filter((m) => m.wajib);
  const pangkat = user.pegawai?.pangkat_golongan;

  const alerts = d?.pegawai && (
    <>
      {!tmt.tmt_kgb_terakhir && (
        <AlertBanner
          tone="orange" icon={AlertCircle} badge="Data Belum Lengkap"
          title="TMT KGB terakhir belum tercatat sehingga target pengajuan belum dapat dihitung."
          description="Hubungi Admin Kepegawaian untuk melengkapinya."
        />
      )}
      {masukPengingat && (
        <AlertBanner
          tone="orange" icon={CalendarClock} badge="Pengingat KGB (H-3 Bulan)" meta={`Target TMT: ${formatTanggal(tmt.tmt_kgb_diajukan)}`}
          title={sisaHari >= 0
            ? 'Waktu pengajuan KGB Anda sudah mendekat. Persiapkan dan ajukan berkas persyaratan sekarang.'
            : 'Target TMT KGB Anda sudah terlewati. Segera ajukan berkas persyaratan.'}
          action={<Button to="/pegawai/pengajuan">▶ Ajukan KGB Sekarang</Button>}
        />
      )}
    </>
  );

  const stats = d?.pegawai && [
    {
      label: 'Pangkat / Golongan', value: pangkat?.golongan_ruang || '—', icon: IdCard, tone: 'blue', badge: 'Pangkat',
      sub: [pangkat?.nama_pangkat, user.jabatan].filter(Boolean).join(' • ') || '—',
    },
    {
      label: 'Target TMT KGB Berikutnya', value: formatTanggal(tmt.tmt_kgb_diajukan), icon: CalendarClock, tone: 'orange', badge: 'Otomatis +2 tahun', accent: true,
      sub: sisaHari === null ? tmt.status_dasar : sisaHari >= 0 ? `Tersisa ${sisaHari} hari` : `Terlewati ${Math.abs(sisaHari)} hari`,
    },
    {
      label: 'Status Pengajuan Terakhir', icon: ClipboardCheck, tone: bermasalah ? 'red' : 'blue', badge: 'Pengajuan', accent: bermasalah, emphasize: bermasalah,
      value: pengajuan ? LABEL_STATUS_PENGAJUAN[pengajuan.status_pengajuan] ?? pengajuan.status_pengajuan : 'Belum Ada',
      sub: pengajuan
        ? pengajuan.item_perlu_perbaikan_count > 0 ? `${pengajuan.item_perlu_perbaikan_count} berkas perlu diperbaiki` : `Periode ${pengajuan.periode.nama_periode}`
        : tmt.siap_diajukan ? 'Anda dapat membuat pengajuan' : 'Belum ada periode yang dibuka',
    },
  ];

  const main = d?.pegawai && (
    <Panel
      title="Daftar Berkas & Status Verifikasi Pengajuan KGB"
      subtitle={pengajuan ? `Periode: ${pengajuan.periode.nama_periode} • Pengajuan #${pengajuan.id_pengajuan}` : 'Belum ada pengajuan'}
      action={<Button variant="ghost" onClick={() => { dash.reload(); detail.reload(); }}>↻ Perbarui Status</Button>}
      flush
    >
      {!pengajuan && <EmptyState>Anda belum memiliki pengajuan KGB. Berkas akan tampil di sini setelah draf dibuat.</EmptyState>}
      {pengajuan && detail.loading && <PageLoading />}
      {pengajuan && detail.error && <PageError message={detail.error} onRetry={detail.reload} />}
      {pengajuan && !detail.loading && !detail.error && (
        <div className="px-6 pb-4 max-sm:px-4">
          <BerkasList items={detail.data?.data?.persyaratan_pengajuan ?? []} idPengajuan={idPengajuan} />
        </div>
      )}
    </Panel>
  );

  const aside = d?.pegawai && (
    <Panel title="Panduan & Persyaratan KGB" subtitle="Pengajuan KGB diperiksa langsung oleh Verifikator Kepegawaian BNNP Kalsel.">
      <p className="mb-2 text-[12.5px] text-muted"><strong className="font-semibold">Dokumen Wajib:</strong></p>
      {master.loading && <p className="text-xs text-muted">Memuat…</p>}
      {master.error && <p className="text-xs text-muted">Daftar persyaratan gagal dimuat.</p>}
      <ul className="flex flex-col">
        {wajibMaster.map((m) => <li key={m.id_persyaratan} className="border-b border-surface py-3 text-sm text-navy last:border-0">✓ {m.nama_persyaratan}</li>)}
      </ul>
    </Panel>
  );

  return (
    <DashboardTemplate
      title="Pegawai"
      subtitle="Sistem Informasi Kepegawaian BNNP Kalsel"
      loading={dash.loading}
      error={dash.error || (d && !d.pegawai ? d.pesan || 'Data pegawai belum ditautkan ke akun ini. Hubungi Admin Kepegawaian.' : '')}
      onRetry={dash.reload}
      banner={<WelcomeBanner title={`Selamat Datang, ${user.name}!`} subtitle="Sistem Informasi Kepegawaian & Kenaikan Gaji Berkala BNNP Kalsel" icon={FileText} />}
      alerts={alerts}
      stats={stats}
      main={main}
      aside={aside}
    />
  );
}
