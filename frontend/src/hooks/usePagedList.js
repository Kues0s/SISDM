import { useEffect, useState } from 'react';
import useApiData from './useApiData';

/** Nilai yang baru berubah setelah `ms` tanpa perubahan lagi (untuk kolom pencarian). */
export function useDebounced(value, ms = 350) {
  const [nilai, setNilai] = useState(value);
  useEffect(() => {
    const t = setTimeout(() => setNilai(value), ms);
    return () => clearTimeout(t);
  }, [value, ms]);
  return nilai;
}

/**
 * Daftar berpaginasi dari API Laravel. Halaman kembali ke 1 otomatis saat `params` berubah.
 * Param bernilai kosong ('' / null / undefined) tidak dikirim.
 */
export default function usePagedList(url, params = {}, perPage = 15) {
  const bersih = Object.fromEntries(Object.entries(params).filter(([, v]) => v !== '' && v != null));
  const kunci = JSON.stringify(bersih);
  const [state, setState] = useState({ kunci, page: 1 });
  const page = state.kunci === kunci ? state.page : 1;
  const setPage = (p) => setState({ kunci, page: p });

  const res = useApiData(url, { ...bersih, page, per_page: perPage });
  return {
    rows: res.data?.data ?? [],
    meta: res.data?.meta,
    loading: res.loading,
    error: res.error,
    reload: res.reload,
    page,
    setPage,
  };
}
