const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

/** 'YYYY-MM-DD' (atau ISO) -> '12 Okt 2026'. Tanggal kalender diurai manual agar tidak bergeser zona waktu. */
export function formatTanggal(value) {
  if (!value) return '—';
  const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(value);
  if (!m) return '—';
  return `${Number(m[3])} ${BULAN[Number(m[2]) - 1]} ${m[1]}`;
}

/** Selisih hari kalender dari hari ini ke tanggal 'YYYY-MM-DD' (negatif bila sudah lewat). */
export function selisihHari(value) {
  if (!value) return null;
  const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(value);
  if (!m) return null;
  const target = Date.UTC(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
  const now = new Date();
  const hariIni = Date.UTC(now.getFullYear(), now.getMonth(), now.getDate());
  return Math.round((target - hariIni) / 86400000);
}

/** TMT KGB diajukan = TMT terakhir + 2 tahun kalender (aturan PRD bagian 7). */
export function targetTmt(tmtTerakhir) {
  const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(tmtTerakhir || '');
  if (!m) return null;
  return `${Number(m[1]) + 2}-${m[2]}-${m[3]}`;
}

export function formatWaktu(value) {
  if (!value) return '—';
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return '—';
  return d.toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
}

export const LABEL_STATUS_PENGAJUAN = {
  draft: 'Draf',
  diajukan: 'Diajukan',
  sedang_diverifikasi: 'Sedang Diverifikasi',
  perlu_perbaikan: 'Perlu Perbaikan',
  disetujui_verifikator: 'Disetujui Verifikator',
  ditolak: 'Ditolak',
};

export const LABEL_STATUS_BERKAS = {
  menunggu_verifikasi: 'Menunggu Verifikasi',
  valid: 'Valid',
  revisi: 'Perlu Revisi',
};
