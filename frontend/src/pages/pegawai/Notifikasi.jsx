import { useState } from 'react';
import { Bell, CheckCheck } from 'lucide-react';
import api, { API, getErrorMessage } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { formatWaktu } from '../../lib/format';
import { EVENT_NOTIF_BERUBAH } from '../../components/NotifBell';
import { PageHeader, Panel, Button, StatusBadge, AlertBanner, EmptyState, PageLoading, PageError, cx } from '../../components/dashboard';
import Pagination from '../../components/Pagination';

const TAB = [
  { key: 'semua', label: 'Semua' },
  { key: 'belum', label: 'Belum dibaca' },
];

export default function Notifikasi() {
  const [halaman, setHalaman] = useState(1);
  const [tab, setTab] = useState('semua');
  const [galat, setGalat] = useState('');
  const [sibuk, setSibuk] = useState(false);
  const daftar = useApiData(`${API}/notifikasi`, { page: halaman });

  const semua = daftar.data?.data ?? [];
  const tampil = tab === 'belum' ? semua.filter((n) => !n.is_read) : semua;
  const belumDibaca = semua.filter((n) => !n.is_read).length;

  const perbarui = () => {
    daftar.reload();
    window.dispatchEvent(new Event(EVENT_NOTIF_BERUBAH));
  };

  const jalankan = async (fn, gagal) => {
    setSibuk(true);
    setGalat('');
    try {
      await fn();
      perbarui();
    } catch (err) {
      setGalat(getErrorMessage(err, gagal));
    } finally {
      setSibuk(false);
    }
  };

  const tandai = (id) => jalankan(() => api.patch(`${API}/notifikasi/${id}/dibaca`), 'Notifikasi gagal ditandai dibaca.');
  const tandaiSemua = () => jalankan(() => api.patch(`${API}/notifikasi/baca-semua`), 'Notifikasi gagal ditandai dibaca.');

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Notifikasi" subtitle="Pemberitahuan terkait pengajuan KGB Anda" />
      {galat && <AlertBanner tone="red" badge="Gagal" title={galat} />}

      <Panel
        title="Pusat Notifikasi"
        subtitle={belumDibaca ? `${belumDibaca} belum dibaca pada halaman ini` : 'Semua notifikasi pada halaman ini sudah dibaca'}
        action={<Button variant="ghost" icon={CheckCheck} onClick={tandaiSemua} disabled={sibuk || belumDibaca === 0}>Tandai semua dibaca</Button>}
        flush
      >
        <div className="flex gap-1 border-b border-line px-6 max-sm:px-4" role="tablist" aria-label="Filter notifikasi">
          {TAB.map((t) => (
            <button
              key={t.key} type="button" role="tab" aria-selected={tab === t.key} onClick={() => setTab(t.key)}
              className={cx(
                'border-b-2 px-3 py-2.5 text-[13px] font-semibold focus-visible:outline-2 focus-visible:outline-sky',
                tab === t.key ? 'border-royal text-royal' : 'border-transparent text-muted hover:text-navy',
              )}
            >
              {t.label}
            </button>
          ))}
        </div>

        {daftar.loading && <PageLoading />}
        {daftar.error && <PageError message={daftar.error} onRetry={daftar.reload} />}
        {!daftar.loading && !daftar.error && (tampil.length === 0
          ? <EmptyState>{tab === 'belum' ? 'Tidak ada notifikasi yang belum dibaca.' : 'Belum ada notifikasi.'}</EmptyState>
          : (
            <ul>
              {tampil.map((n) => (
                <li key={n.id_notifikasi} className={cx('flex items-start gap-3 border-b border-surface px-6 py-4 last:border-0 max-sm:px-4', !n.is_read && 'bg-royal-soft/30')}>
                  <span className={cx('mt-0.5 inline-flex size-9 shrink-0 items-center justify-center rounded-lg', n.is_read ? 'bg-surface text-muted' : 'bg-royal-soft text-royal')}>
                    <Bell size={18} aria-hidden="true" />
                  </span>
                  <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-2">
                      <p className={cx('text-sm text-navy', !n.is_read && 'font-semibold')}>{n.judul}</p>
                      {!n.is_read && <StatusBadge tone="red">Baru</StatusBadge>}
                    </div>
                    <p className="mt-0.5 text-[13px] wrap-anywhere text-ink">{n.pesan}</p>
                    <p className="mt-1 text-xs text-muted">{formatWaktu(n.created_at)}</p>
                  </div>
                  {!n.is_read && (
                    <Button variant="ghost" disabled={sibuk} onClick={() => tandai(n.id_notifikasi)} aria-label={`Tandai dibaca: ${n.judul}`}>
                      Tandai dibaca
                    </Button>
                  )}
                </li>
              ))}
            </ul>
          ))}
        <Pagination meta={daftar.data?.meta} onChange={setHalaman} />
      </Panel>
    </div>
  );
}
