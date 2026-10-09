import { useContext } from 'react';
import { createPortal } from 'react-dom';
import { TopbarSlotContext } from './topbarContext';
import { PageLoading, PageError, StatGrid } from './blocks';

/** Mengirim judul halaman ke topbar (slot disediakan MainLayout). */
export function PageHeader({ title, subtitle }) {
  const slot = useContext(TopbarSlotContext);
  if (!slot) return null;
  return createPortal(
    <div className="flex min-w-0 flex-col" data-testid="page-title">
      <h1 className="text-lg leading-tight font-bold text-royal">{title}</h1>
      {subtitle && <p className="text-xs text-muted">{subtitle}</p>}
    </div>,
    slot,
  );
}

/** Dua kolom: konten utama + kolom samping (menumpuk di layar sempit). */
export function Split({ main, aside }) {
  return (
    <div className="grid grid-cols-[minmax(0,2fr)_minmax(280px,1fr)] items-start gap-6 max-[1100px]:grid-cols-1">
      <div className="flex min-w-0 flex-col gap-6">{main}</div>
      {aside && <div className="flex min-w-0 flex-col gap-6">{aside}</div>}
    </div>
  );
}

/**
 * Kerangka dashboard untuk semua role.
 * Urutan tetap: [actions] → banner → alerts → stats → main | aside
 *
 * props:
 *  title, subtitle   judul di topbar
 *  loading, error, onRetry   status pengambilan data
 *  actions           node tombol di kanan atas konten
 *  banner            node (mis. <WelcomeBanner />)
 *  alerts            node / array node (mis. <AlertBanner />)
 *  stats             array props StatCard
 *  main, aside       node untuk dua kolom
 *  children          konten tambahan di bawah
 */
export default function DashboardTemplate({
  title, subtitle, loading = false, error = '', onRetry,
  actions, banner, alerts, stats, main, aside, children,
}) {
  return (
    <div className="flex min-w-0 flex-col gap-6" data-testid="dashboard-page">
      <PageHeader title={title} subtitle={subtitle} />
      {loading && <PageLoading />}
      {!loading && error && <PageError message={error} onRetry={onRetry} />}
      {!loading && !error && (
        <>
          {actions && <div className="flex flex-wrap justify-end gap-2">{actions}</div>}
          {banner}
          {alerts}
          {stats?.length > 0 && <StatGrid items={stats} />}
          {(main || aside) && <Split main={main} aside={aside} />}
          {children}
        </>
      )}
    </div>
  );
}
