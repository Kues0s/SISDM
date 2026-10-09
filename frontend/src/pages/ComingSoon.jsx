import { useLocation } from 'react-router-dom';
import { EmptyState } from '../components/dashboard';

export default function ComingSoon() {
  const { pathname } = useLocation();
  return (
    <div className="rounded-card border border-dashed border-line bg-white">
      <EmptyState>
        <strong className="block text-navy">Halaman belum tersedia</strong>
        Fitur untuk <code className="rounded bg-surface px-1.5 py-0.5 text-xs">{pathname}</code> sedang dalam pengerjaan.
      </EmptyState>
    </div>
  );
}
