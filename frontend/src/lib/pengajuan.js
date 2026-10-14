export const STATUS_TONE = {
  draft: 'gray',
  diajukan: 'blue',
  sedang_diverifikasi: 'blue',
  perlu_perbaikan: 'orange',
  disetujui_verifikator: 'green',
  ditolak: 'red',
};

export const BATAS_UNGGAH_MB = 10;
export const FORMAT_UNGGAH = ['application/pdf', 'image/jpeg', 'image/png'];
export const EKSTENSI_UNGGAH = '.pdf,.jpg,.jpeg,.png';

/** Validasi awal di browser; server tetap menjadi penentu akhir. Mengembalikan pesan galat atau ''. */
export function periksaBerkas(file) {
  if (!file) return 'Pilih berkas terlebih dahulu.';
  if (!FORMAT_UNGGAH.includes(file.type)) return 'Format berkas harus PDF, JPG, atau PNG.';
  if (file.size > BATAS_UNGGAH_MB * 1024 * 1024) return `Ukuran berkas maksimal ${BATAS_UNGGAH_MB} MB.`;
  return '';
}

export const LABEL_KEPUTUSAN = {
  disetujui: 'Disetujui Verifikator',
  ditolak: 'Ditolak',
  perlu_perbaikan: 'Diminta perbaikan',
};

export const formatRupiah = (n) => (n == null ? '—' : `Rp ${Number(n).toLocaleString('id-ID')}`);
