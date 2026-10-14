import { useState } from 'react';
import { API } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import usePagedList from '../../hooks/usePagedList';
import { formatTanggal, LABEL_STATUS_PENGAJUAN } from '../../lib/format';
import { STATUS_TONE } from '../../lib/pengajuan';
import { PageHeader, Panel, Button, StatusBadge, DataTable, PersonCell, cx } from '../../components/dashboard';
import Pagination from '../../components/Pagination';

const TAB = [
  { key: '', label: 'Semua' },
  { key: 'draft', label: 'Draf' },
  { key: 'diajukan', label: 'Diajukan' },
  { key: 'sedang_diverifikasi', label: 'Diverifikasi' },
  { key: 'perlu_perbaikan', label: 'Perlu Perbaikan' },
  { key: 'disetujui_verifikator', label: 'Disetujui' },
  { key: 'ditolak', label: 'Ditolak' },
];
const gaya = 'rounded-md border border-line bg-white px-3 py-2 text-[13px] text-ink focus-visible:outline-2 focus-visible:outline-sky';

export default function KgbAdmin() {
  const [status, setStatus] = useState('');
  const [periode, setPeriode] = useState('');
  const periodes = useApiData(`${API}/periode-pengajuan`).data?.data ?? [];
  const daftar = usePagedList(`${API}/pengajuan`, { status_pengajuan: status, id_periode: periode });

  const columns = [
    { key: 'no', header: 'No.', render: (r) => <strong className="font-semibold text-navy">#{r.id_pengajuan}</strong> },
    {
      key: 'p', header: 'Pegawai',
      render: (r) => <PersonCell name={r.pegawai?.nama_pegawai ?? `Pegawai #${r.id_pegawai}`} meta={r.pegawai?.nip && `NIP ${r.pegawai.nip}`} />,
    },
    { key: 'per', header: 'Periode', render: (r) => r.periode_pengajuan?.nama_periode ?? '—' },
    { key: 'tmt', header: 'Target TMT', render: (r) => formatTanggal(r.detail_kgb?.tmt_kgb_diajukan) },
    { key: 'tgl', header: 'Tgl Diajukan', render: (r) => formatTanggal(r.tanggal_pengajuan) },
    {
      key: 'b', header: 'Berkas wajib',
      render: (r) => {
        const wajib = (r.persyaratan_pengajuan ?? []).filter((i) => i.wajib);
        return `${wajib.filter((i) => i.berkas_terkini).length}/${wajib.length}`;
      },
    },
    { key: 's', header: 'Status', render: (r) => <StatusBadge tone={STATUS_TONE[r.status_pengajuan] ?? 'gray'} dot>{LABEL_STATUS_PENGAJUAN[r.status_pengajuan] ?? r.status_pengajuan}</StatusBadge> },
    { key: 'aksi', header: '', align: 'right', render: (r) => <Button variant="ghost" to={`/admin/kgb/${r.id_pengajuan}`}>Lihat</Button> },
  ];

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Data KGB" subtitle="Seluruh pengajuan KGB (hanya baca)" />
      <Panel title="Rekap Pengajuan KGB" subtitle="Admin memantau data. Verifikasi dilakukan oleh Verifikator." flush>
        <div className="flex flex-wrap items-center justify-between gap-3 px-6 pb-3 max-sm:px-4">
          <div className="flex flex-wrap gap-1" role="tablist" aria-label="Status pengajuan">
            {TAB.map((t) => (
              <button
                key={t.key} type="button" role="tab" aria-selected={status === t.key} onClick={() => setStatus(t.key)}
                className={cx(
                  'rounded-full border px-3 py-1 text-xs font-semibold focus-visible:outline-2 focus-visible:outline-sky',
                  status === t.key ? 'border-royal bg-royal text-white' : 'border-line bg-white text-muted hover:text-navy',
                )}
              >
                {t.label}
              </button>
            ))}
          </div>
          <select value={periode} onChange={(e) => setPeriode(e.target.value)} className={gaya} aria-label="Filter periode">
            <option value="">Semua periode</option>
            {periodes.map((p) => <option key={p.id_periode} value={p.id_periode}>{p.nama_periode} ({p.tahun})</option>)}
          </select>
        </div>
        <DataTable
          columns={columns} rows={daftar.rows} rowKey="id_pengajuan"
          loading={daftar.loading} error={daftar.error} onRetry={daftar.reload}
          empty="Tidak ada pengajuan." caption="Data pengajuan KGB"
        />
        <Pagination meta={daftar.meta} onChange={daftar.setPage} />
      </Panel>
    </div>
  );
}
