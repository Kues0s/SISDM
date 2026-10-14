import { useState } from 'react';
import { Plus, Pencil } from 'lucide-react';
import api, { API } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import usePagedList, { useDebounced } from '../../hooks/usePagedList';
import { formatTanggal } from '../../lib/format';
import { buatPayload, opsi } from '../../lib/forms';
import { PageHeader, Panel, Button, DataTable, SearchInput, PersonCell } from '../../components/dashboard';
import Pagination from '../../components/Pagination';
import FormModal from '../../components/FormModal';

const gaya = 'rounded-md border border-line bg-white px-3 py-2.5 text-[13px] text-ink focus-visible:outline-2 focus-visible:outline-sky';

export default function PegawaiAdmin() {
  const [cari, setCari] = useState('');
  const [unit, setUnit] = useState('');
  const kata = useDebounced(cari.trim());
  const daftar = usePagedList(`${API}/pegawai`, { search: kata, id_unit: unit });
  const units = useApiData(`${API}/unit-kerja`).data?.data;
  const jabatans = useApiData(`${API}/jabatan`).data?.data;
  const pangkats = useApiData(`${API}/pangkat-golongan`).data?.data;
  const [form, setForm] = useState(null); // null | { mode: 'baru' } | { mode: 'ubah', data }

  const fields = [
    { name: 'nip', label: 'NIP', required: true, maxLength: 18, inputMode: 'numeric', help: '18 digit angka. Dipakai sebagai username akun.' },
    { name: 'nama_pegawai', label: 'Nama lengkap', required: true, maxLength: 100 },
    { name: 'tempat_lahir', label: 'Tempat lahir', maxLength: 50 },
    { name: 'tgl_lahir', label: 'Tanggal lahir', type: 'date' },
    { name: 'jenis_kelamin', label: 'Jenis kelamin', type: 'select', options: [{ value: 'laki-laki', label: 'Laki-laki' }, { value: 'perempuan', label: 'Perempuan' }] },
    { name: 'nomer_hp', label: 'No. HP', maxLength: 13, inputMode: 'tel' },
    { name: 'id_unit', label: 'Unit kerja', type: 'select', options: opsi(units, 'id_unit', 'nama_unit') },
    { name: 'id_jabatan', label: 'Jabatan', type: 'select', options: opsi(jabatans, 'id_jabatan', 'nama_jabatan') },
    { name: 'id_pangkat', label: 'Pangkat / golongan', type: 'select', options: opsi(pangkats, 'id_pangkat', (p) => `${p.nama_pangkat} (${p.golongan_ruang})`) },
    { name: 'tmt_kgb_terakhir', label: 'TMT KGB terakhir', type: 'date', help: 'Dasar penghitungan target KGB berikutnya (+2 tahun).' },
  ];

  const simpan = async (values) => {
    const body = buatPayload(values, { angka: ['id_unit', 'id_jabatan', 'id_pangkat'] });
    if (form.mode === 'ubah') await api.patch(`${API}/pegawai/${form.data.id_pegawai}`, body);
    else await api.post(`${API}/pegawai`, body);
    daftar.reload();
  };

  const columns = [
    { key: 'p', header: 'Pegawai & NIP', render: (r) => <PersonCell name={r.nama_pegawai} meta={`NIP ${r.nip}`} /> },
    { key: 'unit', header: 'Unit / Jabatan', render: (r) => (<div><p>{r.unit_kerja?.nama_unit ?? '—'}</p><p className="text-xs text-muted">{r.jabatan?.nama_jabatan ?? ''}</p></div>) },
    { key: 'gol', header: 'Pangkat', render: (r) => (r.pangkat_golongan ? `${r.pangkat_golongan.nama_pangkat} (${r.pangkat_golongan.golongan_ruang})` : '—') },
    { key: 'tmt', header: 'TMT KGB Terakhir', render: (r) => formatTanggal(r.tmt_kgb_terakhir) },
    { key: 'aksi', header: '', align: 'right', render: (r) => <Button variant="ghost" icon={Pencil} onClick={() => setForm({ mode: 'ubah', data: r })}>Ubah</Button> },
  ];

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Data Pegawai" subtitle="Kelola data kepegawaian" />
      <Panel
        title="Daftar Pegawai"
        action={<Button icon={Plus} onClick={() => setForm({ mode: 'baru' })}>Tambah Pegawai</Button>}
        flush
      >
        <div className="flex flex-wrap items-center gap-3 px-6 pb-3 max-sm:px-4">
          <SearchInput value={cari} onChange={setCari} placeholder="Cari nama / NIP…" label="Cari pegawai" />
          <select value={unit} onChange={(e) => setUnit(e.target.value)} className={gaya} aria-label="Filter unit kerja">
            <option value="">Semua unit kerja</option>
            {(units ?? []).map((u) => <option key={u.id_unit} value={u.id_unit}>{u.nama_unit}</option>)}
          </select>
        </div>
        <DataTable
          columns={columns} rows={daftar.rows} rowKey="id_pegawai"
          loading={daftar.loading} error={daftar.error} onRetry={daftar.reload}
          empty="Tidak ada pegawai." caption="Daftar pegawai"
        />
        <Pagination meta={daftar.meta} onChange={daftar.setPage} />
      </Panel>

      <FormModal
        open={Boolean(form)} onClose={() => setForm(null)}
        title={form?.mode === 'ubah' ? 'Ubah Data Pegawai' : 'Tambah Pegawai'}
        fields={fields} initial={form?.data} onSubmit={simpan}
      />
    </div>
  );
}
