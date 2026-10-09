import { useMemo, useState } from 'react';
import { Activity, Bell, CheckCircle, ChevronRight, Users } from 'lucide-react';
import useApiData from '../../hooks/useApiData';
import { API } from '../../lib/api';
import { formatTanggal, formatWaktu, selisihHari, targetTmt } from '../../lib/format';
import {
  DashboardTemplate, Panel, DataTable, PersonCell, StatusBadge, SearchInput, ActivityList, MetricList, Button, EmptyState,
} from '../../components/dashboard';

const MAKS_PEGAWAI = 100;

/** Status pengingat dari target TMT (aturan PRD: pengingat H-3 bulan). */
function statusReminder(tmtTerakhir) {
  const target = targetTmt(tmtTerakhir);
  if (!target) return { tone: 'orange', label: 'TMT Belum Diisi', target: null, urut: Infinity };
  const hari = selisihHari(target);
  if (hari < 0) return { tone: 'red', label: `Terlewati ${Math.abs(hari)} hari`, target, urut: hari };
  if (hari <= 92) return { tone: 'red', label: `Jatuh Tempo · ${hari} hr`, target, urut: hari };
  if (hari <= 183) return { tone: 'orange', label: 'Mendekati', target, urut: hari };
  return { tone: 'gray', label: 'Belum Waktunya', target, urut: hari };
}

export default function DashboardAdmin() {
  const dash = useApiData(`${API}/dashboard`);
  const peg = useApiData(`${API}/pegawai`, { per_page: MAKS_PEGAWAI });
  const [cari, setCari] = useState('');
  const d = dash.data?.data;

  const baris = useMemo(() => {
    const q = cari.trim().toLowerCase();
    return (peg.data?.data ?? [])
      .map((p) => ({ ...p, reminder: statusReminder(p.tmt_kgb_terakhir) }))
      .filter((p) => !q || p.nama_pegawai.toLowerCase().includes(q) || p.nip.includes(q))
      .sort((a, b) => a.reminder.urut - b.reminder.urut);
  }, [peg.data, cari]);

  const totalPegawai = peg.data?.meta?.total ?? d?.rekap_pegawai.total_pegawai ?? 0;

  const columns = [
    {
      key: 'pegawai', header: 'Pegawai & NIP',
      render: (p) => (
        <PersonCell
          name={p.nama_pegawai}
          meta={`NIP ${p.nip}${p.pangkat_golongan ? ` • ${p.pangkat_golongan.golongan_ruang}` : ''}`}
        />
      ),
    },
    { key: 'unit', header: 'Unit Kerja', render: (p) => p.unit_kerja?.nama_unit || '—' },
    {
      key: 'tmt', header: 'KGB Terakhir / Target TMT',
      render: (p) => (
        <>
          <div>{formatTanggal(p.tmt_kgb_terakhir)}</div>
          <div className="text-xs whitespace-nowrap text-muted">Target: {formatTanggal(p.reminder.target)}</div>
        </>
      ),
    },
    { key: 'status', header: 'Status Reminder', render: (p) => <StatusBadge tone={p.reminder.tone} dot>{p.reminder.label}</StatusBadge> },
    {
      key: 'aksi', header: <span className="sr-only">Aksi</span>, align: 'right',
      render: (p) => (
        <Button variant="ghost" disabled aria-label={`Detail ${p.nama_pegawai}`}>
          <ChevronRight size={16} aria-hidden="true" />
        </Button>
      ),
    },
  ];

  const stats = d && [
    { label: 'Total Pegawai', value: d.rekap_pegawai.total_pegawai, icon: Users, tone: 'blue', sub: `${d.rekap_pegawai.total_users} akun terdaftar` },
    { label: 'TMT Belum Lengkap', value: d.data_tmt_belum_lengkap.total, icon: Bell, tone: 'red', emphasize: true, sub: 'Pegawai tanpa TMT KGB terakhir' },
    { label: 'Pengajuan Disetujui', value: d.rekap_pengajuan.disetujui, icon: CheckCircle, tone: 'green', sub: `dari ${d.rekap_pengajuan.total} pengajuan` },
    {
      label: 'Periode Dibuka', value: d.periode_aktif_count, icon: Activity, tone: 'navy',
      sub: `${d.rekap_pengajuan.diajukan + d.rekap_pengajuan.sedang_diverifikasi} pengajuan diproses`,
    },
  ];

  const main = d && (
    <Panel
      title="Monitoring Jatuh Tempo KGB"
      subtitle="Target TMT = TMT KGB terakhir + 2 tahun kalender; pengingat dikirim 3 bulan sebelumnya"
      action={<SearchInput value={cari} onChange={setCari} placeholder="Cari nama atau NIP" label="Cari pegawai" />}
      flush
    >
      <DataTable
        caption="Monitoring jatuh tempo KGB pegawai"
        columns={columns}
        rows={baris}
        rowKey="id_pegawai"
        loading={peg.loading}
        error={peg.error}
        onRetry={peg.reload}
        empty="Tidak ada pegawai yang cocok."
        footer={totalPegawai > MAKS_PEGAWAI
          ? `Menampilkan ${MAKS_PEGAWAI} dari ${totalPegawai} pegawai. Halaman Data Pegawai akan menampilkan seluruhnya.`
          : null}
      />
    </Panel>
  );

  const aside = d && (
    <>
      <Panel title="Distribusi Unit Kerja">
        {d.rekap_pegawai.per_unit.length === 0
          ? <EmptyState>Belum ada data.</EmptyState>
          : <MetricList items={d.rekap_pegawai.per_unit.map((u) => ({ label: u.NAMA_UNIT, value: `${u.total} Pegawai`, tone: 'blue' }))} />}
      </Panel>
      <Panel title="Log Aktivitas Terbaru">
        <ActivityList
          items={d.aktivitas_terbaru.map((l) => ({
            id: l.id_log, tone: 'blue', title: l.aktivitas, meta: `${l.pelaksana} • ${formatWaktu(l.waktu)}`,
          }))}
        />
      </Panel>
    </>
  );

  return (
    <DashboardTemplate
      title="Dashboard Admin Kepegawaian"
      subtitle="Ringkasan data pegawai dan pengajuan KGB"
      loading={dash.loading}
      error={dash.error || (!dash.loading && !d ? 'Data dashboard tidak tersedia.' : '')}
      onRetry={dash.reload}
      stats={stats}
      main={main}
      aside={aside}
    />
  );
}
