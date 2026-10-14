import { useParams } from 'react-router-dom';
import { ArrowLeft, Eye, FileText } from 'lucide-react';
import { API } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { formatTanggal, formatWaktu, LABEL_STATUS_PENGAJUAN } from '../../lib/format';
import { LABEL_KEPUTUSAN, STATUS_TONE, formatRupiah } from '../../lib/pengajuan';
import {
  PageHeader, Panel, Button, StatusBadge, ActivityList, EmptyState, PageLoading, PageError, PersonCell, buttonClass,
} from '../../components/dashboard';

function tampilan(berkas) {
  if (!berkas) return { tone: 'gray', label: 'Belum diunggah' };
  if (berkas.status_verifikasi === 'valid') return { tone: 'green', label: 'Valid' };
  if (berkas.status_verifikasi === 'revisi') return { tone: 'orange', label: 'Perlu revisi' };
  return { tone: 'blue', label: 'Menunggu verifikasi' };
}

/** Detail pengajuan versi baca-saja untuk Admin (tanpa aksi pengajuan/verifikasi). */
export default function KgbDetailAdmin() {
  const { id } = useParams();
  const detail = useApiData(`${API}/pengajuan/${id}`);
  const timeline = useApiData(`${API}/pengajuan/${id}/timeline`);
  const p = detail.data?.data;
  const items = [...(p?.persyaratan_pengajuan ?? [])].sort((a, b) => a.urutan - b.urutan);

  const riwayat = (timeline.data?.data ?? []).map((e, i) => ({
    id: i,
    tone: e.tipe === 'approval_log' ? (e.keputusan === 'disetujui' ? 'green' : e.keputusan === 'ditolak' ? 'red' : 'orange') : 'blue',
    title: e.tipe === 'approval_log' ? (LABEL_KEPUTUSAN[e.keputusan] ?? e.keputusan) : e.aktivitas,
    meta: [formatWaktu(e.waktu), e.catatan].filter(Boolean).join(' • '),
  }));

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title={p ? `Pengajuan KGB #${p.id_pengajuan}` : 'Pengajuan KGB'} subtitle="Tampilan baca-saja untuk Admin" />
      <div><Button variant="ghost" to="/admin/kgb" icon={ArrowLeft}>Kembali ke Data KGB</Button></div>
      {detail.loading && <PageLoading />}
      {detail.error && <PageError message={detail.error} onRetry={detail.reload} />}

      {p && (
        <>
          <Panel
            title="Ringkasan"
            subtitle={`Periode ${p.periode_pengajuan?.nama_periode ?? '—'} • Diajukan ${formatTanggal(p.tanggal_pengajuan)}`}
            action={<StatusBadge tone={STATUS_TONE[p.status_pengajuan] ?? 'gray'} dot>{LABEL_STATUS_PENGAJUAN[p.status_pengajuan] ?? p.status_pengajuan}</StatusBadge>}
          >
            <PersonCell
              name={p.pegawai?.nama_pegawai ?? `Pegawai #${p.id_pegawai}`}
              meta={[p.pegawai?.nip && `NIP ${p.pegawai.nip}`, p.pegawai?.unit_kerja?.nama_unit].filter(Boolean).join(' • ')}
            />
            <dl className="mt-5 grid grid-cols-[repeat(auto-fit,minmax(170px,1fr))] gap-4 text-sm">
              {[
                ['TMT KGB terakhir', formatTanggal(p.detail_kgb?.tmt_kgb_terakhir)],
                ['Target TMT diajukan', formatTanggal(p.detail_kgb?.tmt_kgb_diajukan)],
                ['Gaji pokok lama', formatRupiah(p.detail_kgb?.gaji_pokok_lama)],
                ['Catatan verifikator', p.catatan_verifikator],
              ].map(([k, v]) => (
                <div key={k}><dt className="text-xs text-muted">{k}</dt><dd className="mt-0.5 font-semibold wrap-anywhere text-navy">{v || '—'}</dd></div>
              ))}
            </dl>
          </Panel>

          <Panel title="Berkas Persyaratan">
            {items.length === 0 ? <EmptyState>Belum ada persyaratan.</EmptyState> : (
              <ul className="flex flex-col">
                {items.map((it) => {
                  const b = it.berkas_terkini;
                  const t = tampilan(b);
                  return (
                    <li key={it.id_item} className="flex flex-wrap items-center justify-between gap-3 border-b border-surface py-3 last:border-0">
                      <div className="flex min-w-0 gap-3">
                        <FileText size={18} className="mt-0.5 shrink-0 text-royal" aria-hidden="true" />
                        <div>
                          <p className="text-sm text-navy"><strong className="font-semibold">{it.nama_persyaratan}</strong>{!it.wajib && <span className="ml-1 text-xs text-muted">(opsional)</span>}</p>
                          {b && <p className="mt-0.5 text-xs text-muted">Versi {b.nomer_versi} • {formatWaktu(b.diunggah_pada)}{b.catatan ? ` • ${b.catatan}` : ''}</p>}
                        </div>
                      </div>
                      <div className="flex items-center gap-2">
                        <StatusBadge tone={t.tone}>{t.label}</StatusBadge>
                        {b && (
                          <a className={buttonClass('ghost')} href={`${API}/berkas/${b.id_detail_berkas}/download`} target="_blank" rel="noreferrer" aria-label={`Lihat berkas ${it.nama_persyaratan}`}>
                            <Eye size={15} aria-hidden="true" />
                          </a>
                        )}
                      </div>
                    </li>
                  );
                })}
              </ul>
            )}
          </Panel>

          <Panel title="Riwayat Proses">
            {timeline.loading && <PageLoading />}
            {timeline.error && <PageError message={timeline.error} onRetry={timeline.reload} />}
            {!timeline.loading && !timeline.error && <ActivityList items={riwayat} empty="Belum ada riwayat proses." />}
          </Panel>
        </>
      )}
    </div>
  );
}
