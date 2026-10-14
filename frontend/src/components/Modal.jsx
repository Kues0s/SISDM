import { useEffect, useRef } from 'react';
import { X } from 'lucide-react';

/**
 * Dialog modal memakai elemen <dialog> bawaan (fokus terkurung, Esc menutup).
 * Isi hanya dirender saat `open`, sehingga state form di dalamnya selalu segar.
 */
export default function Modal({ open, title, description, onClose, children }) {
  const ref = useRef(null);

  useEffect(() => {
    const d = ref.current;
    if (!d) return;
    if (open && !d.open) d.showModal();
    if (!open && d.open) d.close();
  }, [open]);

  return (
    <dialog
      ref={ref}
      onClose={onClose}
      onClick={(e) => { if (e.target === ref.current) onClose(); }}
      aria-labelledby="modal-judul"
      className="m-auto w-[calc(100%-2rem)] max-w-lg rounded-card border border-line bg-white p-0 shadow-xl backdrop:bg-navy/45"
    >
      {open && (
        <div className="flex max-h-[90vh] flex-col">
          <header className="flex items-start justify-between gap-3 border-b border-line px-6 py-4">
            <div>
              <h2 id="modal-judul" className="text-base font-bold text-navy">{title}</h2>
              {description && <p className="mt-0.5 text-xs text-muted">{description}</p>}
            </div>
            <button
              type="button" onClick={onClose} aria-label="Tutup"
              className="rounded-md p-1 text-muted hover:bg-surface hover:text-navy focus-visible:outline-2 focus-visible:outline-sky"
            >
              <X size={18} aria-hidden="true" />
            </button>
          </header>
          <div className="overflow-y-auto px-6 py-5">{children}</div>
        </div>
      )}
    </dialog>
  );
}
