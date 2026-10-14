import { useEffect, useState } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { Bell } from 'lucide-react';
import api, { API } from '../lib/api';

/** Dikirim halaman Notifikasi setelah ada yang ditandai dibaca, agar angka di lonceng ikut berubah. */
export const EVENT_NOTIF_BERUBAH = 'notifikasi:berubah';

const kelasTombol =
  'relative flex size-9.5 items-center justify-center rounded-lg border border-line bg-transparent text-muted transition-colors hover:border-royal hover:bg-surface hover:text-royal';

/**
 * Lonceng topbar. Bila `to` diisi menjadi tautan ke halaman notifikasi dengan jumlah belum dibaca
 * (dihitung dari halaman pertama notifikasi, maksimal 15). Tanpa `to`, hanya ikon.
 */
export default function NotifBell({ to }) {
  const { pathname } = useLocation();
  const [jumlah, setJumlah] = useState(0);
  const [tick, setTick] = useState(0);

  useEffect(() => {
    if (!to) return undefined;
    const segarkan = () => setTick((t) => t + 1);
    window.addEventListener(EVENT_NOTIF_BERUBAH, segarkan);
    return () => window.removeEventListener(EVENT_NOTIF_BERUBAH, segarkan);
  }, [to]);

  useEffect(() => {
    if (!to) return undefined;
    let batal = false;
    api
      .get(`${API}/notifikasi`)
      .then((res) => {
        if (!batal) setJumlah((res.data?.data ?? []).filter((n) => !n.is_read).length);
      })
      .catch(() => {
        if (!batal) setJumlah(0);
      });
    return () => {
      batal = true;
    };
  }, [to, pathname, tick]);

  const ikon = <Bell size={20} aria-hidden="true" />;
  if (!to) return <button type="button" className={kelasTombol} title="Notifikasi" aria-label="Notifikasi">{ikon}</button>;

  return (
    <Link to={to} className={kelasTombol} title="Notifikasi" aria-label={jumlah ? `Notifikasi, ${jumlah} belum dibaca` : 'Notifikasi'}>
      {ikon}
      {jumlah > 0 && (
        <span className="absolute -top-1 -right-1 min-w-4.5 rounded-full bg-danger px-1 text-center text-[10px] leading-4.5 font-bold text-white">
          {jumlah > 9 ? '9+' : jumlah}
        </span>
      )}
    </Link>
  );
}
