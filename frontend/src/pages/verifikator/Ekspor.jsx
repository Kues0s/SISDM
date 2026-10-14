import { useState } from 'react';
import { AlertCircle, Download } from 'lucide-react';
import api, { API, getErrorMessage } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { formatTanggal } from '../../lib/format';
import { formatRupiah } from '../../lib/pengajuan';
import { PageHeader, Panel, Button, DataTable, AlertBanner, StatCard } from '../../components/dashboard';

const PRATINJAU = 5;
const input = 'rounded-md border border-line bg-white px-3 py-2.5 text-[13px] text-ink focus-visible:outline-2 focus-visible:outline-sky';

function Field({ label, children }) {
  return <label className="flex min-w-40 flex-1 flex-col gap-1 text-xs font-medium text-muted">{label}{children}</label>;
}

/** Respons galat berbentuk Blob (karena responseType blob) -> pesan teks. */
async function pesanGalatBlob(err) {
  const data = err.response?.data;
  if (data instanceof Blob) {
    try {
      const json = JSON.parse(await data.text());
      return getErrorMessage({ response: { status: err.response.status, data: json } }, 'Ekspor gagal.');
    } catch {
      return 'Ekspor gagal.';
    }
  }
  return getErrorMessage(err, 'Ekspor gagal.');
}

export default function Ekspor() {
  const [f, setF] = useState({ id_periode: '', id_unit: '', tgl_mulai: '', tgl_selesai: '', tmt_diajukan: '' });
  const [mengunduh, setMengunduh] = useState(false);
  const [galat, setGalat] = useState('');

  const params = Object.fromEntries(Object.entries(f).filter(([, v]) => v));
  const set = (k) => (e) => setF((s) => ({ ...s, [k]: e.target.value }));
  const tanggalTerbalik = f.tgl_mulai && f.tgl_selesai && f.tgl_mulai > f.tgl_selesai;

  const periode = useApiData(`${API}/periode-pengajuan`);
  const unit = useApiData(`${API}/unit-kerja`);
  const pratinjau = useApiData(tanggalTerbalik ? null : `${API}/laporan/kgb-disetujui`, params);
  const rows = pratinjau.data?.data ?? [];
  const total = pratinjau.data?.total ?? 0;

  const unduh = async () => {
    setMengunduh(true);
    setGalat('');
    try {
      const res = await api.get(`${API}/laporan/kgb-disetujui/export`, { params, responseType: 'blob' });
      const nama = /filename="?([^";]+)"?/.exec(res.headers['content-disposition'] || '')?.[1] || 'KGB_Disetujui.xlsx';
      const url = URL.createObjectURL(res.data);
      const a = document.createElement('a');
      a.href = url;
      a.download = nama;
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
    } catch (err) {
      setGalat(await pesanGalatBlob(err));
    } finally {
      setMengunduh(false);
    }
  };

  const columns = [
    { key: 'nama', header: 'Nama Pegawai', render: (r) => r.nama_pegawai },
    { key: 'nip', header: 'NIP', className: 'tabular-nums' },
    { key: 'gol', header: 'Golongan', render: (r) => r.pangkat_golongan || '—' },
    { key: 'tmt', header: 'TMT Diajukan', render: (r) => formatTanggal(r.tmt_kgb_diajukan) },
    { key: 'gaji', header: 'Gaji Pokok Lama', align: 'right', render: (r) => formatRupiah(r.gaji_pokok_lama) },
  ];

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Ekspor Laporan" subtitle="Daftar KGB yang disetujui verifikator (Excel)" />
      {galat && <AlertBanner tone="red" icon={AlertCircle} badge="Gagal" title={galat} />}

      <div className="grid grid-cols-[minmax(280px,1fr)_minmax(0,2fr)] items-start gap-6 max-[1100px]:grid-cols-1">
        <Panel title="Konfigurasi Ekspor" subtitle="Kosongkan filter untuk mengekspor semua data.">
          <div className="flex flex-col gap-4">
            <Field label="Periode">
              <select value={f.id_periode} onChange={set('id_periode')} className={input}>
                <option value="">Semua periode</option>
                {(periode.data?.data ?? []).map((p) => <option key={p.id_periode} value={p.id_periode}>{p.nama_periode} ({p.tahun})</option>)}
              </select>
            </Field>
            <Field label="Unit kerja">
              <select value={f.id_unit} onChange={set('id_unit')} className={input}>
                <option value="">Semua unit</option>
                {(unit.data?.data ?? []).map((u) => <option key={u.id_unit} value={u.id_unit}>{u.nama_unit}</option>)}
              </select>
            </Field>
            <div className="flex flex-wrap gap-3">
              <Field label="Diajukan dari"><input type="date" value={f.tgl_mulai} onChange={set('tgl_mulai')} className={input} /></Field>
              <Field label="Diajukan sampai"><input type="date" value={f.tgl_selesai} onChange={set('tgl_selesai')} className={input} /></Field>
            </div>
            {tanggalTerbalik && <p className="text-xs text-bad" role="alert">Tanggal awal tidak boleh melewati tanggal akhir.</p>}
            <Field label="TMT diajukan (tepat)"><input type="date" value={f.tmt_diajukan} onChange={set('tmt_diajukan')} className={input} /></Field>
            <Button icon={Download} onClick={unduh} disabled={mengunduh || tanggalTerbalik || total === 0}>
              {mengunduh ? 'Menyiapkan…' : 'Unduh Excel (.xlsx)'}
            </Button>
            {!pratinjau.loading && total === 0 && !tanggalTerbalik && <p className="text-xs text-muted">Tidak ada data untuk filter ini.</p>}
          </div>
        </Panel>

        <div className="flex min-w-0 flex-col gap-6">
          <StatCard label="Total data yang akan diekspor" value={pratinjau.loading ? '…' : total} tone="green" sub="Pengajuan berstatus disetujui verifikator" />
          <Panel title="Pratinjau Data" subtitle={`Menampilkan ${Math.min(PRATINJAU, rows.length)} dari ${total} data.`} flush>
            <DataTable
              columns={columns} rows={rows.slice(0, PRATINJAU)} rowKey="id_pengajuan"
              loading={pratinjau.loading} error={pratinjau.error} onRetry={pratinjau.reload}
              empty="Tidak ada data." caption="Pratinjau ekspor"
            />
          </Panel>
        </div>
      </div>
    </div>
  );
}
