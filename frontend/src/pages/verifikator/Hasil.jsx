import { useState } from 'react';
import { API } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { formatTanggal, formatWaktu } from '../../lib/format';
import { formatRupiah } from '../../lib/pengajuan';
import { PageHeader, Panel, Button, DataTable, PersonCell, cx } from '../../components/dashboard';
import Pagination from '../../components/Pagination';

const TAB = [
  { key: 'disetujui_verifikator', label: 'Disetujui' },
  { key: 'perlu_perbaikan', label: 'Perlu Perbaikan' },
  { key: 'ditolak', label: 'Ditolak' },
];

const KOLOM_AKSI = (idKey) => ({
  key: 'aksi', header: '', align: 'right',
  render: (r) => <Button variant="ghost" to={`/verifikator/pengajuan/${r[idKey]}`}>Lihat</Button>,
});

/** Disetujui: memakai endpoint laporan (sudah memuat nama, NIP, dan waktu persetujuan). */
function TabDisetujui() {
  const lap = useApiData(`${API}/laporan/kgb-disetujui`);
  const columns = [
    { key: 'pegawai', header: 'Pegawai & NIP', render: (r) => <PersonCell name={r.nama_pegawai} meta={`NIP ${r.nip}`} /> },
    { key: 'gol', header: 'Golongan', render: (r) => r.pangkat_golongan || '—' },
    { key: 'periode', header: 'Periode' },
    { key: 'tmt', header: 'TMT Diajukan', render: (r) => formatTanggal(r.tmt_kgb_diajukan) },
    { key: 'gaji', header: 'Gaji Pokok Lama', align: 'right', render: (r) => formatRupiah(r.gaji_pokok_lama) },
    { key: 'waktu', header: 'Disetujui', render: (r) => formatWaktu(r.waktu_persetujuan) },
    KOLOM_AKSI('id_pengajuan'),
  ];
  return (
    <DataTable
      columns={columns} rows={lap.data?.data ?? []} rowKey="id_pengajuan"
      loading={lap.loading} error={lap.error} onRetry={lap.reload}
      empty="Belum ada pengajuan yang disetujui." caption="Pengajuan disetujui"
    />
  );
}

/** Perlu perbaikan / ditolak: daftar pengajuan per status. */
function TabStatus({ status }) {
  const [halaman, setHalaman] = useState(1);
  const daftar = useApiData(`${API}/pengajuan`, { status_pengajuan: status, per_page: 15, page: halaman });
  const columns = [
    {
      key: 'pegawai', header: 'Pegawai & NIP',
      render: (r) => <PersonCell name={r.pegawai?.nama_pegawai ?? `Pegawai #${r.id_pegawai}`} meta={r.pegawai?.nip && `NIP ${r.pegawai.nip}`} />,
    },
    { key: 'periode', header: 'Periode', render: (r) => r.periode_pengajuan?.nama_periode ?? '—' },
    { key: 'tgl', header: 'Tgl Diajukan', render: (r) => formatTanggal(r.tanggal_pengajuan) },
    { key: 'catatan', header: 'Catatan Verifikator', className: 'max-w-xs wrap-anywhere', render: (r) => r.catatan_verifikator || '—' },
    KOLOM_AKSI('id_pengajuan'),
  ];
  return (
    <>
      <DataTable
        columns={columns} rows={daftar.data?.data ?? []} rowKey="id_pengajuan"
        loading={daftar.loading} error={daftar.error} onRetry={daftar.reload}
        empty="Tidak ada data." caption="Hasil verifikasi"
      />
      <Pagination meta={daftar.data?.meta} onChange={setHalaman} />
    </>
  );
}

export default function Hasil() {
  const [tab, setTab] = useState(TAB[0].key);
  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Hasil Verifikasi" subtitle="Riwayat pengajuan yang sudah diputuskan" />
      <Panel title="Riwayat Hasil Verifikasi" flush>
        <div className="flex gap-1 border-b border-line px-6 max-sm:px-4" role="tablist" aria-label="Hasil verifikasi">
          {TAB.map((t) => (
            <button
              key={t.key} type="button" role="tab" aria-selected={tab === t.key}
              onClick={() => setTab(t.key)}
              className={cx(
                'border-b-2 px-3 py-2.5 text-[13px] font-semibold focus-visible:outline-2 focus-visible:outline-sky',
                tab === t.key ? 'border-royal text-royal' : 'border-transparent text-muted hover:text-navy',
              )}
            >
              {t.label}
            </button>
          ))}
        </div>
        <div role="tabpanel">
          {tab === 'disetujui_verifikator' ? <TabDisetujui /> : <TabStatus key={tab} status={tab} />}
        </div>
      </Panel>
    </div>
  );
}
