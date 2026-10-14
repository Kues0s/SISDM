import { AlertCircle } from 'lucide-react';
import { API } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { formatTanggal, LABEL_STATUS_PENGAJUAN } from '../../lib/format';
import { STATUS_TONE } from '../../lib/pengajuan';
import { PageHeader, Panel, Button, StatusBadge, AlertBanner, DataTable, EmptyState, PageLoading, PageError } from '../../components/dashboard';

const FINAL = ['disetujui_verifikator', 'ditolak'];

function tampilanBerkas(berkas) {
  if (!berkas) return { tone: 'gray', label: 'Belum diunggah' };
  if (berkas.status_verifikasi === 'valid') return { tone: 'green', label: 'Valid' };
  if (berkas.status_verifikasi === 'revisi') return { tone: 'orange', label: 'Perlu revisi' };
  return { tone: 'blue', label: 'Menunggu verifikasi' };
}

function KartuAktif({ p }) {
  const items = [...(p.persyaratan_pengajuan ?? [])].sort((a, b) => a.urutan - b.urutan);
  const valid = items.filter((i) => i.berkas_terkini?.status_verifikasi === 'valid').length;
  return (
    <Panel
      title={`Pengajuan #${p.id_pengajuan} • ${p.periode_pengajuan?.nama_periode ?? '—'}`}
      subtitle={`Target TMT ${formatTanggal(p.detail_kgb?.tmt_kgb_diajukan)} • ${valid} dari ${items.length} berkas valid`}
      action={<StatusBadge tone={STATUS_TONE[p.status_pengajuan] ?? 'gray'} dot>{LABEL_STATUS_PENGAJUAN[p.status_pengajuan] ?? p.status_pengajuan}</StatusBadge>}
    >
      {p.status_pengajuan === 'perlu_perbaikan' && (
        <div className="mb-4">
          <AlertBanner tone="orange" icon={AlertCircle} badge="Catatan Verifikator" title={p.catatan_verifikator || 'Verifikator meminta perbaikan berkas.'} />
        </div>
      )}
      <ul className="flex flex-col">
        {items.map((i) => {
          const t = tampilanBerkas(i.berkas_terkini);
          return (
            <li key={i.id_item} className="flex flex-wrap items-center justify-between gap-2 border-b border-surface py-2.5 text-sm last:border-0">
              <span className="text-navy">{i.nama_persyaratan}</span>
              <StatusBadge tone={t.tone}>{t.label}</StatusBadge>
            </li>
          );
        })}
      </ul>
      <div className="mt-4 flex justify-end">
        <Button to={`/pegawai/pengajuan/${p.id_pengajuan}`}>
          {['draft', 'perlu_perbaikan'].includes(p.status_pengajuan) ? 'Lanjutkan Pengajuan' : 'Lihat Detail'}
        </Button>
      </div>
    </Panel>
  );
}

export default function StatusRiwayat() {
  const daftar = useApiData(`${API}/pengajuan`, { per_page: 100 });
  const semua = daftar.data?.data ?? [];
  const aktif = semua.filter((p) => !FINAL.includes(p.status_pengajuan));
  const selesai = semua.filter((p) => FINAL.includes(p.status_pengajuan));

  const columns = [
    { key: 'id', header: 'No.', render: (r) => <strong className="font-semibold text-navy">#{r.id_pengajuan}</strong> },
    { key: 'periode', header: 'Periode', render: (r) => r.periode_pengajuan?.nama_periode ?? '—' },
    { key: 'tmt', header: 'Target TMT', render: (r) => formatTanggal(r.detail_kgb?.tmt_kgb_diajukan) },
    { key: 'tgl', header: 'Tgl Diajukan', render: (r) => formatTanggal(r.tanggal_pengajuan) },
    {
      key: 'status', header: 'Hasil',
      render: (r) => <StatusBadge tone={STATUS_TONE[r.status_pengajuan]} dot>{LABEL_STATUS_PENGAJUAN[r.status_pengajuan]}</StatusBadge>,
    },
    { key: 'catatan', header: 'Catatan', className: 'max-w-xs wrap-anywhere', render: (r) => r.catatan_verifikator || '—' },
    { key: 'aksi', header: '', align: 'right', render: (r) => <Button variant="ghost" to={`/pegawai/pengajuan/${r.id_pengajuan}`}>Detail</Button> },
  ];

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Status & Riwayat KGB" subtitle="Pantau progres verifikasi dan hasil pengajuan" />
      {daftar.loading && <PageLoading />}
      {daftar.error && <PageError message={daftar.error} onRetry={daftar.reload} />}

      {!daftar.loading && !daftar.error && (
        <>
          {aktif.length === 0 ? (
            <Panel title="Pengajuan Berjalan">
              <EmptyState>Tidak ada pengajuan yang sedang berjalan.</EmptyState>
              <div className="flex justify-center"><Button to="/pegawai/pengajuan">Ke Pengajuan KGB</Button></div>
            </Panel>
          ) : aktif.map((p) => <KartuAktif key={p.id_pengajuan} p={p} />)}

          <Panel title="Riwayat Pengajuan" subtitle="Pengajuan yang sudah diputuskan verifikator." flush>
            <DataTable columns={columns} rows={selesai} rowKey="id_pengajuan" empty="Belum ada pengajuan yang diputuskan." caption="Riwayat pengajuan KGB" />
          </Panel>
        </>
      )}
    </div>
  );
}
