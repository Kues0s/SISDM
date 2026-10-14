import { API } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { LABEL_STATUS_PENGAJUAN } from '../../lib/format';
import { PageHeader, Panel, StatGrid, DataTable, AlertBanner, PageLoading, PageError } from '../../components/dashboard';

const BATAS = 100;
const URUT = ['draft', 'diajukan', 'sedang_diverifikasi', 'perlu_perbaikan', 'disetujui_verifikator', 'ditolak'];
const TONE = { draft: 'gray', diajukan: 'blue', sedang_diverifikasi: 'blue', perlu_perbaikan: 'orange', disetujui_verifikator: 'green', ditolak: 'red' };

/**
 * Rekap pengajuan per status dan per periode, dihitung di browser dari daftar pengajuan.
 * Ekspor Excel resmi tersedia di akun Verifikator (endpoint laporan dibatasi untuk peran itu).
 */
export default function LaporanAdmin() {
  const daftar = useApiData(`${API}/pengajuan`, { per_page: BATAS });
  const rows = daftar.data?.data ?? [];
  const total = daftar.data?.meta?.total ?? rows.length;

  const hitung = (list) => Object.fromEntries(URUT.map((s) => [s, list.filter((r) => r.status_pengajuan === s).length]));
  const perStatus = hitung(rows);

  const periodeMap = new Map();
  for (const r of rows) {
    const nama = r.periode_pengajuan?.nama_periode ?? `Periode #${r.id_periode}`;
    if (!periodeMap.has(r.id_periode)) periodeMap.set(r.id_periode, { id: r.id_periode, nama, list: [] });
    periodeMap.get(r.id_periode).list.push(r);
  }
  const perPeriode = [...periodeMap.values()].map((p) => ({ id: p.id, nama: p.nama, jumlah: p.list.length, ...hitung(p.list) }));

  const stats = URUT.map((s) => ({ label: LABEL_STATUS_PENGAJUAN[s], value: perStatus[s], tone: TONE[s] }));
  const columns = [
    { key: 'nama', header: 'Periode' },
    { key: 'jumlah', header: 'Total', align: 'right' },
    ...URUT.map((s) => ({ key: s, header: LABEL_STATUS_PENGAJUAN[s], align: 'right' })),
  ];

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Laporan" subtitle="Rekapitulasi pengajuan KGB" />
      {daftar.loading && <PageLoading />}
      {daftar.error && <PageError message={daftar.error} onRetry={daftar.reload} />}
      {!daftar.loading && !daftar.error && (
        <>
          {total > BATAS && (
            <AlertBanner tone="orange" badge="Data Terbatas" title={`Rekap dihitung dari ${BATAS} pengajuan terbaru dari total ${total}.`} />
          )}
          <StatGrid items={stats} />
          <Panel title="Rekap per Periode" flush>
            <DataTable columns={columns} rows={perPeriode} rowKey="id" empty="Belum ada pengajuan." caption="Rekap pengajuan per periode" />
          </Panel>
          <AlertBanner
            tone="blue" badge="Ekspor Excel"
            title="Daftar KGB yang disetujui (.xlsx) diunduh melalui akun Verifikator, menu Ekspor Laporan."
          />
        </>
      )}
    </div>
  );
}
