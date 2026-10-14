import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from './dashboard';

/** Navigasi halaman untuk respons paginasi Laravel (`meta`). Tidak tampil bila hanya satu halaman. */
export default function Pagination({ meta, onChange }) {
  if (!meta || meta.last_page <= 1) return null;
  return (
    <nav className="flex items-center justify-between gap-3 border-t border-surface px-6 py-3 max-sm:px-4" aria-label="Halaman">
      <p className="text-xs text-muted">
        Halaman {meta.current_page} dari {meta.last_page} • {meta.total} data
      </p>
      <div className="flex gap-2">
        <Button variant="ghost" icon={ChevronLeft} disabled={meta.current_page <= 1} onClick={() => onChange(meta.current_page - 1)}>Sebelumnya</Button>
        <Button variant="ghost" disabled={meta.current_page >= meta.last_page} onClick={() => onChange(meta.current_page + 1)}>
          Berikutnya <ChevronRight size={15} aria-hidden="true" />
        </Button>
      </div>
    </nav>
  );
}
