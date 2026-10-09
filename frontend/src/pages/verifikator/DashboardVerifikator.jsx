import { AlertTriangle, CheckCircle, FolderOpen, Search, XCircle } from 'lucide-react';
import useApiData from '../../hooks/useApiData';
import { API } from '../../lib/api';
import { formatTanggal, LABEL_STATUS_PENGAJUAN } from '../../lib/format';
import { DashboardTemplate, Panel, PanelLink, ActivityList, MetricList, Button } from '../../components/dashboard';

const TONE_BY_STATUS = { diajukan: 'blue', sedang_diverifikasi: 'orange', perlu_perbaikan: 'orange' };

export default function DashboardVerifikator() {
  const { data, loading, error, reload } = useApiData(`${API}/dashboard`);
  const d = data?.data;

  const stats = d && [
    { label: 'Diajukan', value: d.antrean.diajukan, icon: FolderOpen, tone: 'blue', badge: 'Butuh Verifikasi' },
    { label: 'Perlu Perbaikan', value: d.antrean.perlu_perbaikan, icon: AlertTriangle, tone: 'orange', badge: 'Menunggu Pegawai' },
    { label: 'Disetujui', value: d.hasil.disetujui, icon: CheckCircle, tone: 'green', badge: 'Lolos Verifikasi' },
    { label: 'Ditolak', value: d.hasil.ditolak, icon: XCircle, tone: 'red', badge: 'Tidak Lolos' },
  ];

  const main = d && (
    <Panel
      title="Antrean Pengajuan Terbaru"
      subtitle="5 pengajuan terbaru yang masih memerlukan tindakan"
      action={<PanelLink to="/verifikator/antrean">Lihat Semua Antrean →</PanelLink>}
    >
      <ActivityList
        empty="Tidak ada pengajuan dalam antrean."
        items={d.antrean_terbaru.map((a) => ({
          id: a.id_pengajuan,
          tone: TONE_BY_STATUS[a.status_pengajuan] ?? 'blue',
          title: <><strong>{a.nama_pegawai}</strong> — {LABEL_STATUS_PENGAJUAN[a.status_pengajuan] ?? a.status_pengajuan}</>,
          meta: `NIP ${a.nip} • ${a.unit_kerja || '—'} • Target TMT ${formatTanggal(a.target_tmt)} • #${a.id_pengajuan}`,
        }))}
      />
    </Panel>
  );

  const aside = d && (
    <Panel title="Ringkasan Antrean" subtitle="Pengajuan yang berada di tahap pemeriksaan">
      <MetricList
        items={[
          { label: 'Diajukan', value: d.antrean.diajukan, tone: 'blue' },
          { label: 'Sedang diverifikasi', value: d.antrean.sedang_diverifikasi, tone: 'blue' },
          { label: 'Perlu perbaikan', value: d.antrean.perlu_perbaikan, tone: 'orange' },
          { label: 'Periode dibuka', value: d.periode_aktif_count, tone: 'green' },
        ]}
      />
      <div className="mt-4">
        <Button variant="ghost" to="/verifikator/antrean" icon={Search}>Buka Antrean Verifikasi</Button>
      </div>
    </Panel>
  );

  return (
    <DashboardTemplate
      title="Dashboard Verifikator"
      subtitle="Monitoring status pengajuan dan validasi berkas KGB"
      loading={loading}
      error={error || (!loading && !d ? 'Data dashboard tidak tersedia.' : '')}
      onRetry={reload}
      stats={stats}
      main={main}
      aside={aside}
    />
  );
}
