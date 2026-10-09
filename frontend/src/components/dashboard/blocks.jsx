import { Link } from 'react-router-dom';
import { Search } from 'lucide-react';
import { buttonClass, cx, getInitials, tone } from './utils';

/* ---------- Status halaman ---------- */
export function PageLoading({ label = 'Memuat data…' }) {
  return (
    <div className="flex flex-col items-center justify-center gap-2.5 px-5 py-9 text-center text-sm text-muted" role="status" aria-live="polite">
      <div className="size-7 animate-spin rounded-full border-[3px] border-line border-t-royal motion-reduce:[animation-duration:3s]" />
      <span>{label}</span>
    </div>
  );
}

export function PageError({ message, onRetry }) {
  return (
    <div className="flex flex-col items-center justify-center gap-2.5 px-5 py-9 text-center text-sm text-bad" role="alert" data-testid="page-error">
      <span>{message}</span>
      {onRetry && <Button variant="ghost" onClick={onRetry}>Coba lagi</Button>}
    </div>
  );
}

export function EmptyState({ children = 'Belum ada data.' }) {
  return <div className="px-5 py-9 text-center text-sm text-muted">{children}</div>;
}

/* ---------- Tombol / tautan ---------- */
/** Tombol atau tautan (bila `to` diisi). variant: primary | ghost | danger */
export function Button({ variant = 'primary', to, icon: Icon, className, children, ...rest }) {
  const kelas = cx(buttonClass(variant), className);
  const isi = (
    <>
      {Icon && <Icon size={15} aria-hidden="true" />}
      {children}
    </>
  );
  if (to) return <Link to={to} className={kelas} {...rest}>{isi}</Link>;
  return <button type="button" className={kelas} {...rest}>{isi}</button>;
}

/* ---------- Badge ---------- */
export function StatusBadge({ tone: nama = 'gray', dot = false, children }) {
  const t = tone(nama);
  return (
    <span
      className={cx(
        'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-[11.5px] font-semibold',
        t.fg, t.soft,
        dot && cx("before:size-1.5 before:rounded-full before:content-['']", t.dot),
      )}
    >
      {children}
    </span>
  );
}

/* ---------- Banner ---------- */
export function WelcomeBanner({ title, subtitle, icon: Icon }) {
  return (
    <section className="flex items-center justify-between gap-4 rounded-card bg-linear-to-r from-royal to-[#2a6fc6] px-9 py-8 max-sm:px-5 max-sm:py-6">
      <div>
        <h2 className="text-2xl font-bold text-white max-sm:text-xl">{title}</h2>
        {subtitle && <p className="mt-1.5 text-sm text-white/90">{subtitle}</p>}
      </div>
      {Icon && <Icon size={64} className="shrink-0 text-white opacity-30 max-sm:hidden" aria-hidden="true" />}
    </section>
  );
}

/** Pengingat / peringatan. `action` berupa node (mis. <Button />). */
export function AlertBanner({ tone: nama = 'orange', icon: Icon, badge, meta, title, description, action }) {
  const t = tone(nama);
  return (
    <section
      className={cx('flex items-center justify-between gap-4 rounded-card border px-5 py-4 max-sm:flex-col max-sm:items-stretch', t.alertBg, t.alertBorder)}
      role="status"
    >
      <div className={cx('flex min-w-0 items-start gap-3', t.fg)}>
        {Icon && <Icon size={20} className="mt-0.5 shrink-0" aria-hidden="true" />}
        <div>
          {(badge || meta) && (
            <div className="mb-1 flex flex-wrap items-center gap-2 text-xs">
              {badge && <StatusBadge tone={nama}>{badge}</StatusBadge>}
              {meta && <span>{meta}</span>}
            </div>
          )}
          {title && <p className="text-sm font-medium text-navy">{title}</p>}
          {description && <p className="mt-0.5 text-xs text-muted">{description}</p>}
        </div>
      </div>
      {action}
    </section>
  );
}

/* ---------- Statistik ---------- */
export function StatCard({ label, value, sub, icon: Icon, tone: nama = 'blue', badge, accent = false, emphasize = false }) {
  const t = tone(nama);
  return (
    <article className="relative flex flex-col gap-1 overflow-hidden rounded-card border border-line bg-white p-5 shadow-card" data-testid="stat-card">
      {accent && <span className={cx('absolute inset-y-0 right-0 w-1', t.solid)} aria-hidden="true" />}
      <div className="mb-2 flex items-center justify-between">
        {Icon ? (
          <span className={cx('inline-flex size-11 items-center justify-center rounded-xl', t.soft, t.fg)}>
            <Icon size={22} aria-hidden="true" />
          </span>
        ) : <span />}
        {badge && <StatusBadge tone={nama}>{badge}</StatusBadge>}
      </div>
      <p className="text-xs font-medium tracking-wide text-muted">{label}</p>
      <p className={cx('text-[28px] leading-tight font-bold wrap-anywhere', emphasize ? t.fg : 'text-navy')}>{value}</p>
      {sub && <p className="text-[12.5px] text-muted">{sub}</p>}
    </article>
  );
}

export function StatGrid({ items }) {
  return (
    <div className="grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-5">
      {items.map((it) => <StatCard key={it.label} {...it} />)}
    </div>
  );
}

/* ---------- Panel ---------- */
export function Panel({ title, subtitle, action, flush = false, children }) {
  return (
    <section className={cx("min-w-0 rounded-card border border-line bg-white shadow-card", flush && "overflow-hidden")}>
      {(title || action) && (
        <header className="flex flex-wrap items-start justify-between gap-3 px-6 pt-5 max-sm:px-4 max-sm:pt-4">
          <div>
            {title && <h3 className="text-base font-bold text-navy">{title}</h3>}
            {subtitle && <p className="mt-0.5 text-[12.5px] text-muted">{subtitle}</p>}
          </div>
          {action}
        </header>
      )}
      <div className={cx(flush ? 'pt-3' : 'px-6 pt-4 pb-6 max-sm:px-4 max-sm:pt-3 max-sm:pb-4')}>{children}</div>
    </section>
  );
}

export function PanelLink({ to, children }) {
  return <Link to={to} className="text-[13px] font-semibold text-royal hover:underline">{children}</Link>;
}

/* ---------- Orang / avatar ---------- */
export function Avatar({ name, tone: nama = 'blue' }) {
  return (
    <span
      className={cx('inline-flex size-9 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white', tone(nama).solid)}
      aria-hidden="true"
    >
      {getInitials(name)}
    </span>
  );
}

export function PersonCell({ name, meta, tone: nama }) {
  return (
    <div className="flex min-w-0 items-center gap-3">
      <Avatar name={name} tone={nama} />
      <div>
        <p className="font-semibold text-navy">{name}</p>
        {meta && <p className="text-xs text-muted">{meta}</p>}
      </div>
    </div>
  );
}

/* ---------- Pencarian ---------- */
export function SearchInput({ value, onChange, placeholder = 'Cari…', label = 'Cari' }) {
  return (
    <label className="flex max-w-105 min-w-60 flex-1 basis-60 items-center gap-2 rounded-md border border-line bg-white px-3 focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-sky">
      <Search size={16} className="shrink-0 text-muted" aria-hidden="true" />
      <input
        type="search"
        value={value}
        placeholder={placeholder}
        aria-label={label}
        onChange={(e) => onChange(e.target.value)}
        className="min-w-0 flex-1 bg-transparent py-2.5 text-[13px] outline-0"
      />
    </label>
  );
}

/* ---------- Daftar ---------- */
/** items: [{ id, tone, title, meta }] — `title` boleh berisi node (mis. <strong>). */
export function ActivityList({ items, empty = 'Belum ada aktivitas.' }) {
  if (!items.length) return <EmptyState>{empty}</EmptyState>;
  return (
    <ul className="flex flex-col">
      {items.map((it) => (
        <li key={it.id} className="flex items-start gap-3 border-b border-surface py-3 last:border-0">
          <span className={cx('mt-1.5 size-2.5 shrink-0 rounded-full', tone(it.tone ?? 'blue').solid)} aria-hidden="true" />
          <div>
            <p className="text-sm text-navy">{it.title}</p>
            {it.meta && <p className="mt-0.5 text-xs wrap-anywhere text-muted">{it.meta}</p>}
          </div>
        </li>
      ))}
    </ul>
  );
}

/** items: [{ label, value, tone }] */
export function MetricList({ items }) {
  return (
    <div className="flex flex-col gap-2.5">
      {items.map((it) => {
        const t = tone(it.tone ?? 'gray');
        return (
          <div key={it.label} className="flex items-center justify-between gap-3 text-[13.5px] text-ink">
            <span>{it.label}</span>
            <span className={cx('min-w-9 rounded-md px-2.5 py-0.5 text-center font-semibold', t.fg, t.soft)}>{it.value}</span>
          </div>
        );
      })}
    </div>
  );
}

export function ProgressRow({ label, tag, tone: nama = 'blue', value, max, caption }) {
  const persen = max > 0 ? Math.min(100, Math.round((value / max) * 100)) : 0;
  return (
    <div className="mt-4">
      <div className="flex justify-between gap-2 text-[13px] font-semibold text-navy">
        <span>{label}</span>
        {tag && <StatusBadge tone={nama}>{tag}</StatusBadge>}
      </div>
      <div
        className="my-2 mb-1 h-2 overflow-hidden rounded-full bg-surface"
        role="progressbar" aria-valuenow={persen} aria-valuemin={0} aria-valuemax={100} aria-label={label}
      >
        <div className={cx('h-full rounded-full', tone(nama).solid)} style={{ width: `${persen}%` }} />
      </div>
      <div className="flex justify-between text-xs text-muted">
        <span>{caption ?? `${value} / ${max}`}</span>
        <span>{persen}%</span>
      </div>
    </div>
  );
}
