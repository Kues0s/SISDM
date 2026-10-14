import { useState } from 'react';
import { API } from '../../lib/api';
import usePagedList from '../../hooks/usePagedList';
import { formatWaktu } from '../../lib/format';
import { PageHeader, Panel, DataTable } from '../../components/dashboard';
import Pagination from '../../components/Pagination';

const gaya = 'rounded-md border border-line bg-white px-3 py-2 text-[13px] text-ink focus-visible:outline-2 focus-visible:outline-sky';
const ENTITAS = ['Pengajuan', 'USERS', 'PEGAWAI', 'RIWAYAT_JABATAN', 'RIWAYAT_PANGKAT', 'PERIODE_PENGAJUAN'];

export default function LogAdmin() {
  const [mulai, setMulai] = useState('');
  const [selesai, setSelesai] = useState('');
  const [entitas, setEntitas] = useState('');
  const terbalik = mulai && selesai && mulai > selesai;
  const daftar = usePagedList(
    `${API}/log-aktivitas`,
    { tanggal_mulai: mulai, tanggal_selesai: selesai, entity_type: entitas },
    20,
  );

  const columns = [
    { key: 'waktu', header: 'Waktu', className: 'whitespace-nowrap', render: (r) => formatWaktu(r.waktu) },
    { key: 'user', header: 'Pengguna', render: (r) => r.user?.username ?? (r.user_id ? `User #${r.user_id}` : 'Sistem') },
    { key: 'aktivitas', header: 'Aktivitas', className: 'wrap-anywhere', render: (r) => r.aktivitas },
    { key: 'entitas', header: 'Objek', className: 'whitespace-nowrap text-muted', render: (r) => [r.entity_type, r.entity_id && `#${r.entity_id}`].filter(Boolean).join(' ') || '—' },
  ];

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Log Aktivitas" subtitle="Jejak aktivitas pengguna di sistem" />
      <Panel title="Riwayat Aktivitas" flush>
        <div className="flex flex-wrap items-end gap-3 px-6 pb-3 max-sm:px-4">
          <label className="flex flex-col gap-1 text-xs font-medium text-muted">Dari tanggal<input type="date" value={mulai} onChange={(e) => setMulai(e.target.value)} className={gaya} /></label>
          <label className="flex flex-col gap-1 text-xs font-medium text-muted">Sampai tanggal<input type="date" value={selesai} onChange={(e) => setSelesai(e.target.value)} className={gaya} /></label>
          <label className="flex flex-col gap-1 text-xs font-medium text-muted">
            Objek
            <select value={entitas} onChange={(e) => setEntitas(e.target.value)} className={gaya}>
              <option value="">Semua</option>
              {ENTITAS.map((e) => <option key={e} value={e}>{e}</option>)}
            </select>
          </label>
          {terbalik && <p className="text-xs text-bad" role="alert">Tanggal awal tidak boleh melewati tanggal akhir.</p>}
        </div>
        <DataTable
          columns={columns} rows={daftar.rows} rowKey="id_log"
          loading={daftar.loading} error={daftar.error} onRetry={daftar.reload}
          empty="Tidak ada aktivitas." caption="Log aktivitas"
        />
        <Pagination meta={daftar.meta} onChange={daftar.setPage} />
      </Panel>
    </div>
  );
}
