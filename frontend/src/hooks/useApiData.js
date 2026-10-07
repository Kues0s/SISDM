import { useCallback, useEffect, useState } from 'react';
import api, { getErrorMessage } from '../lib/api';

/**
 * GET data dari API dengan state loading / error / reload.
 * `url` bernilai null/undefined -> permintaan ditunda.
 * `loading` diturunkan dari kunci permintaan, bukan di-set di dalam effect.
 */
export default function useApiData(url, params) {
  const [hasil, setHasil] = useState({ key: null, data: null, error: '' });
  const [tick, setTick] = useState(0);
  const paramsKey = JSON.stringify(params ?? null);
  const key = url ? `${url}|${paramsKey}|${tick}` : null;

  useEffect(() => {
    if (!key) return undefined;
    let batal = false;
    api
      .get(url, { params: JSON.parse(paramsKey) ?? undefined })
      .then((res) => {
        if (!batal) setHasil({ key, data: res.data, error: '' });
      })
      .catch((err) => {
        if (!batal) setHasil({ key, data: null, error: getErrorMessage(err, 'Gagal memuat data.') });
      });
    return () => {
      batal = true;
    };
  }, [key, url, paramsKey]);

  const reload = useCallback(() => setTick((t) => t + 1), []);
  const selesai = hasil.key === key;

  return {
    data: selesai ? hasil.data : null,
    error: selesai ? hasil.error : '',
    loading: Boolean(key) && !selesai,
    reload,
  };
}
