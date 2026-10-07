/**
 * Kelas Tailwind per tone. Ditulis lengkap (bukan disusun dari string) agar
 * terdeteksi Tailwind saat build.
 *   fg     warna teks/ikon      soft   latar lembut     solid  latar pekat
 *   edge   warna tepi pekat     dot    penanda titik    alertBg  latar banner
 */
export const TONE = {
  blue:   { fg: 'text-royal',   soft: 'bg-royal-soft', solid: 'bg-royal',        dot: 'before:bg-royal',        alertBg: 'bg-royal-soft/50', alertBorder: 'border-royal-soft' },
  green:  { fg: 'text-ok',      soft: 'bg-ok-soft',    solid: 'bg-ok-solid',     dot: 'before:bg-ok-solid',     alertBg: 'bg-ok-soft/50',    alertBorder: 'border-ok-soft' },
  orange: { fg: 'text-warn',    soft: 'bg-warn-soft',  solid: 'bg-warn-solid',   dot: 'before:bg-warn-solid',   alertBg: 'bg-warn-soft/50',  alertBorder: 'border-warn-soft' },
  red:    { fg: 'text-bad',     soft: 'bg-bad-soft',   solid: 'bg-danger',       dot: 'before:bg-danger',       alertBg: 'bg-bad-soft/50',   alertBorder: 'border-bad-soft' },
  navy:   { fg: 'text-navy',    soft: 'bg-navy-soft',  solid: 'bg-navy',         dot: 'before:bg-navy',         alertBg: 'bg-navy-soft/50',  alertBorder: 'border-navy-soft' },
  gray:   { fg: 'text-muted',   soft: 'bg-surface',    solid: 'bg-slate-400',    dot: 'before:bg-slate-400',    alertBg: 'bg-surface/60',    alertBorder: 'border-line' },
};

export const TONES = Object.keys(TONE);

/** Ambil kelas tone; nilai tak dikenal jatuh ke abu-abu. */
export function tone(name) {
  return TONE[name] ?? TONE.gray;
}

export function getInitials(nama = '') {
  return nama.split(' ').filter(Boolean).slice(0, 2).map((n) => n[0]).join('').toUpperCase() || '?';
}

/** Gabungkan nama kelas, abaikan nilai kosong. */
export function cx(...parts) {
  return parts.filter(Boolean).join(' ');
}

const BTN_BASE =
  'inline-flex items-center justify-center gap-1.5 rounded-md border border-transparent px-4 py-2 text-[13px] font-semibold no-underline transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky disabled:cursor-not-allowed disabled:opacity-50';
const BTN_VARIANT = {
  primary: 'bg-royal text-white hover:bg-royal-dark',
  ghost: 'border-line bg-white text-royal hover:bg-slate-50',
  danger: 'bg-danger text-white hover:bg-bad',
};

/** Kelas tombol, untuk elemen yang tidak memakai <Button /> (mis. <a> unduhan). */
export function buttonClass(variant = 'primary') {
  return cx(BTN_BASE, BTN_VARIANT[variant] ?? BTN_VARIANT.primary);
}
