import { useEffect, useState } from 'react';
import { API } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { formatTanggal, LABEL_STATUS_PENGAJUAN } from '../../lib/format';
import { STATUS_TONE } from '../../lib/pengajuan';
import { PageHeader, Panel, Button, StatusBadge, DataTable, SearchInput, PersonCell } from '../../components/dashboard';
import Pagination from '../../components/Pagination';

export default function Antrean() {
  const [cari, setCari] = useState('');
  const [kata, setKata] = useState('');
  const [halaman, setHalaman] = useState(1);

  // Tunda pencarian agar tidak memanggil API di setiap ketikan.
  useEffect(() => {
    const t = setTimeout(() => { setKata(cari.trim()); setHalaman(1); }, 350);
    return () => clearTimeout(t);
  }, [cari]);

  const antrean = useApiData(`${API}/verifikasi/pengajuan`, { per_page: 15, page: halaman, search: kata || undefined });
  const rows = antrean.data?.data ?? [];

  const columns = [
    {
      key: 'pegawai', header: 'Pegawai & NIP',
      render: (r) => <PersonCell name={r.pegawai?.nama_pegawai ?? `Pegawai #${r.id_pegawai}`} meta={r.pegawai?.nip && `NIP ${r.pegawai.nip}`} />,
    },
    {
      key: 'gol', header: 'Golongan / Unit',
      render: (r) => (
        <div>
          <p>{r.pegawai?.pangkat_golongan?.golongan_ruang ?? '—'}</p>
          <p className="text-xs text-muted">{r.pegawai?.unit_kerja?.nama_unit ?? ''}</p>
        </div>
      ),
    },
    { key: 'periode', header: 'Periode', render: (r) => r.periode_pengajuan?.nama_periode ?? '—' },
    { key: 'tgl', header: 'Tgl Diajukan', render: (r) => formatTanggal(r.tanggal_pengajuan) },
    { key: 'tmt', header: 'Target TMT', render: (r) => formatTanggal(r.detail_kgb?.tmt_kgb_diajukan) },
    {
      key: 'status', header: 'Status',
      render: (r) => <StatusBadge tone={STATUS_TONE[r.status_pengajuan] ?? 'gray'} dot>{LABEL_STATUS_PENGAJUAN[r.status_pengajuan] ?? r.status_pengajuan}</StatusBadge>,
    },
    {
      key: 'aksi', header: '', align: 'right',
      render: (r) => <Button to={`/verifikator/pengajuan/${r.id_pengajuan}`}>Periksa</Button>,
    },
  ];

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Antrean Verifikasi" subtitle="Pengajuan KGB yang menunggu pemeriksaan" />
      <Panel
        title="Daftar Pengajuan Masuk"
        subtitle="Diurutkan dari pengajuan terlama."
        action={<SearchInput value={cari} onChange={setCari} placeholder="Cari nama / NIP…" label="Cari pegawai" />}
        flush
      >
        <DataTable
          columns={columns} rows={rows} rowKey="id_pengajuan"
          loading={antrean.loading} error={antrean.error} onRetry={antrean.reload}
          empty={kata ? 'Tidak ada pengajuan yang cocok dengan pencarian.' : 'Tidak ada pengajuan dalam antrean.'}
          caption="Antrean verifikasi KGB"
        />
        <Pagination meta={antrean.data?.meta} onChange={setHalaman} />
      </Panel>
    </div>
  );
}
