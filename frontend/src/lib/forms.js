/** Galat validasi Laravel (422) -> { nama_field: 'pesan pertama' }. */
export function getFieldErrors(error) {
  const errors = error?.response?.data?.errors;
  if (!errors || typeof errors !== 'object') return {};
  return Object.fromEntries(Object.entries(errors).map(([k, v]) => [k, Array.isArray(v) ? v[0] : String(v)]));
}

/**
 * Nilai form (semua string) -> badan permintaan.
 * Kolom kosong menjadi null; `angka` diubah ke Number; `boolean` dibiarkan apa adanya.
 */
export function buatPayload(values, { angka = [], hapus = [] } = {}) {
  const hasil = {};
  for (const [k, v] of Object.entries(values)) {
    if (hapus.includes(k)) continue;
    if (typeof v === 'boolean') hasil[k] = v;
    else if (v === '' || v == null) hasil[k] = null;
    else hasil[k] = angka.includes(k) ? Number(v) : typeof v === 'string' ? v.trim() : v;
  }
  return hasil;
}

/** Baris data -> opsi <select>. `label` boleh nama field atau fungsi. */
export function opsi(rows, nilai, label) {
  return (rows ?? []).map((r) => ({ value: String(r[nilai]), label: typeof label === 'function' ? label(r) : r[label] }));
}
