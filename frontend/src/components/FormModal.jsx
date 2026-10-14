import { useState } from 'react';
import { getErrorMessage } from '../lib/api';
import { getFieldErrors } from '../lib/forms';
import Modal from './Modal';
import { Button } from './dashboard';

const kelasInput =
  'w-full rounded-md border border-line bg-white px-3 py-2.5 text-[13px] text-ink focus-visible:outline-2 focus-visible:outline-sky disabled:bg-surface aria-invalid:border-bad';

function Kolom({ f, nilai, galat, onChange, disabled }) {
  const id = `f-${f.name}`;
  const umum = {
    id, name: f.name, disabled: disabled || f.disabled, required: f.required,
    'aria-invalid': Boolean(galat), 'aria-describedby': galat ? `${id}-err` : undefined,
  };

  let kontrol;
  if (f.type === 'select') {
    kontrol = (
      <select {...umum} value={nilai} onChange={(e) => onChange(e.target.value)} className={kelasInput}>
        <option value="">{f.placeholder ?? 'Pilih…'}</option>
        {(f.options ?? []).map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
      </select>
    );
  } else if (f.type === 'textarea') {
    kontrol = <textarea {...umum} rows={3} maxLength={f.maxLength} value={nilai} onChange={(e) => onChange(e.target.value)} className={kelasInput} />;
  } else if (f.type === 'checkbox') {
    return (
      <div>
        <label className="flex items-center gap-2.5 text-[13px] text-ink">
          <input {...umum} type="checkbox" checked={Boolean(nilai)} onChange={(e) => onChange(e.target.checked)} className="size-4 accent-royal" />
          {f.label}
        </label>
        {galat && <p id={`${id}-err`} className="mt-1 text-xs text-bad" role="alert">{galat}</p>}
      </div>
    );
  } else {
    kontrol = (
      <input
        {...umum} type={f.type ?? 'text'} value={nilai} onChange={(e) => onChange(e.target.value)}
        maxLength={f.maxLength} min={f.min} inputMode={f.inputMode} placeholder={f.placeholder}
        autoComplete={f.autoComplete ?? 'off'} className={kelasInput}
      />
    );
  }

  return (
    <div className="flex flex-col gap-1">
      <label htmlFor={id} className="text-xs font-medium text-muted">
        {f.label}{f.required && <span className="text-bad"> *</span>}
      </label>
      {kontrol}
      {f.help && !galat && <p className="text-[11.5px] text-muted">{f.help}</p>}
      {galat && <p id={`${id}-err`} className="text-xs text-bad" role="alert">{galat}</p>}
    </div>
  );
}

function Isi({ fields, initial, submitLabel, onClose, onSubmit }) {
  const [nilai, setNilai] = useState(() => Object.fromEntries(
    fields.map((f) => [f.name, initial?.[f.name] ?? (f.type === 'checkbox' ? false : '')]),
  ));
  const [galat, setGalat] = useState('');
  const [galatField, setGalatField] = useState({});
  const [sibuk, setSibuk] = useState(false);

  const kirim = async (e) => {
    e.preventDefault();
    setSibuk(true);
    setGalat('');
    setGalatField({});
    try {
      await onSubmit(nilai);
      onClose();
    } catch (err) {
      const perField = getFieldErrors(err);
      setGalatField(perField);
      setGalat(Object.keys(perField).length ? 'Periksa isian yang bertanda merah.' : getErrorMessage(err, 'Data gagal disimpan.'));
      setSibuk(false);
    }
  };

  return (
    <form onSubmit={kirim} className="flex flex-col gap-4">
      {galat && <p className="rounded-md bg-bad-soft px-3 py-2 text-xs text-bad" role="alert">{galat}</p>}
      {fields.map((f) => (
        <Kolom
          key={f.name} f={f} nilai={nilai[f.name]} galat={galatField[f.name]} disabled={sibuk}
          onChange={(v) => setNilai((s) => ({ ...s, [f.name]: v }))}
        />
      ))}
      <div className="mt-1 flex justify-end gap-2">
        <Button variant="ghost" onClick={onClose} disabled={sibuk}>Batal</Button>
        <Button type="submit" disabled={sibuk}>{sibuk ? 'Menyimpan…' : submitLabel}</Button>
      </div>
    </form>
  );
}

/**
 * Modal form generik.
 * fields : [{ name, label, type?: text|number|date|email|password|select|textarea|checkbox,
 *             required?, options?: [{value,label}], maxLength?, min?, help?, placeholder?, disabled? }]
 * initial: nilai awal per `name` (mode ubah); onSubmit(values) dipanggil saat kirim —
 *          lempar galat axios agar pesan server tampil; sukses menutup modal.
 */
export default function FormModal({ open, title, description, fields, initial, submitLabel = 'Simpan', onClose, onSubmit }) {
  return (
    <Modal open={open} title={title} description={description} onClose={onClose}>
      <Isi fields={fields} initial={initial} submitLabel={submitLabel} onClose={onClose} onSubmit={onSubmit} />
    </Modal>
  );
}
