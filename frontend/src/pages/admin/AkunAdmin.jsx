import { useState } from 'react';
import { KeyRound, Pencil, Plus } from 'lucide-react';
import api, { API } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import usePagedList, { useDebounced } from '../../hooks/usePagedList';
import { LABEL_ROLE, petaRole } from '../../lib/roles';
import { buatPayload, opsi } from '../../lib/forms';
import { PageHeader, Panel, Button, StatusBadge, DataTable, SearchInput, PersonCell, AlertBanner } from '../../components/dashboard';
import Pagination from '../../components/Pagination';
import FormModal from '../../components/FormModal';

const gaya = 'rounded-md border border-line bg-white px-3 py-2.5 text-[13px] text-ink focus-visible:outline-2 focus-visible:outline-sky';
const TONE_ROLE = { ADMN: 'navy', VRFK: 'orange', PGWI: 'blue' };

export default function AkunAdmin() {
  const [cari, setCari] = useState('');
  const [kode, setKode] = useState('');
  const kata = useDebounced(cari.trim());
  const daftar = usePagedList(`${API}/users`, { search: kata, kode_role: kode });
  const semua = useApiData(`${API}/users`, { per_page: 100 }); // sumber id role + pegawai yang sudah punya akun
  const pegawai = useApiData(`${API}/pegawai`, { per_page: 100 });
  const [modal, setModal] = useState(null); // { jenis: 'baru' | 'ubah' | 'sandi', data? }
  const [info, setInfo] = useState('');

  const peta = petaRole(semua.data?.data);
  const opsiRole = Object.keys(LABEL_ROLE).map((k) => ({ value: String(peta[k]), label: LABEL_ROLE[k] }));
  const sudahPunyaAkun = new Set((semua.data?.data ?? []).map((u) => u.id_pegawai));
  const opsiPegawai = opsi(
    (pegawai.data?.data ?? []).filter((p) => !sudahPunyaAkun.has(p.id_pegawai)),
    'id_pegawai', (p) => `${p.nama_pegawai} (${p.nip})`,
  );

  const fieldBaru = [
    { name: 'id_pegawai', label: 'Pegawai', type: 'select', required: true, options: opsiPegawai, help: 'Hanya pegawai yang belum memiliki akun.' },
    { name: 'id_role', label: 'Peran', type: 'select', required: true, options: opsiRole },
    { name: 'username', label: 'Nama pengguna', maxLength: 50, help: 'Kosongkan untuk memakai NIP.' },
    { name: 'email', label: 'Email', type: 'email', maxLength: 100 },
    { name: 'password', label: 'Kata sandi awal', type: 'password', required: true, autoComplete: 'new-password', help: 'Minimal 8 karakter. Sampaikan ke pegawai secara aman.' },
  ];
  const fieldUbah = [
    { name: 'username', label: 'Nama pengguna', required: true, maxLength: 50 },
    { name: 'email', label: 'Email', type: 'email', maxLength: 100 },
    { name: 'id_role', label: 'Peran', type: 'select', required: true, options: opsiRole },
  ];
  const fieldSandi = [
    { name: 'password', label: 'Kata sandi baru', type: 'password', required: true, autoComplete: 'new-password', help: 'Minimal 8 karakter.' },
    { name: 'password_confirmation', label: 'Ulangi kata sandi baru', type: 'password', required: true, autoComplete: 'new-password' },
  ];

  const simpan = async (values) => {
    const u = modal.data;
    if (modal.jenis === 'baru') {
      await api.post(`${API}/users`, buatPayload(values, { angka: ['id_pegawai', 'id_role'] }));
      setInfo('Akun berhasil dibuat.');
    } else if (modal.jenis === 'ubah') {
      await api.patch(`${API}/users/${u.user_id}`, buatPayload(values, { angka: ['id_role'] }));
      setInfo('Akun berhasil diperbarui.');
    } else {
      await api.post(`${API}/users/${u.user_id}/reset-password`, values);
      setInfo(`Kata sandi ${u.username} berhasil direset.`);
    }
    daftar.reload();
    semua.reload();
  };

  const judul = { baru: 'Tambah Akun', ubah: 'Ubah Akun', sandi: `Reset Kata Sandi — ${modal?.data?.username ?? ''}` };
  const fields = { baru: fieldBaru, ubah: fieldUbah, sandi: fieldSandi };
  const initial = modal?.jenis === 'ubah'
    ? { username: modal.data.username, email: modal.data.email, id_role: modal.data.id_role }
    : undefined;

  const columns = [
    { key: 'p', header: 'Pegawai', render: (r) => <PersonCell name={r.pegawai?.nama_pegawai ?? r.username} meta={r.pegawai?.unit_kerja?.nama_unit} /> },
    { key: 'u', header: 'Nama Pengguna', className: 'tabular-nums', render: (r) => r.username },
    { key: 'e', header: 'Email', render: (r) => r.email || '—' },
    { key: 'r', header: 'Peran', render: (r) => <StatusBadge tone={TONE_ROLE[r.role?.kode_role] ?? 'gray'}>{LABEL_ROLE[r.role?.kode_role] ?? '—'}</StatusBadge> },
    {
      key: 'aksi', header: '', align: 'right',
      render: (r) => (
        <div className="flex justify-end gap-2">
          <Button variant="ghost" icon={Pencil} onClick={() => setModal({ jenis: 'ubah', data: r })}>Ubah</Button>
          <Button variant="ghost" icon={KeyRound} onClick={() => setModal({ jenis: 'sandi', data: r })}>Reset</Button>
        </div>
      ),
    },
  ];

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Akun Pengguna" subtitle="Kelola akun dan peran pengguna" />
      {info && <AlertBanner tone="green" title={info} />}
      <Panel title="Daftar Akun" action={<Button icon={Plus} onClick={() => { setInfo(''); setModal({ jenis: 'baru' }); }}>Tambah Akun</Button>} flush>
        <div className="flex flex-wrap items-center gap-3 px-6 pb-3 max-sm:px-4">
          <SearchInput value={cari} onChange={setCari} placeholder="Cari nama / NIP / email…" label="Cari akun" />
          <select value={kode} onChange={(e) => setKode(e.target.value)} className={gaya} aria-label="Filter peran">
            <option value="">Semua peran</option>
            {Object.entries(LABEL_ROLE).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
          </select>
        </div>
        <DataTable
          columns={columns} rows={daftar.rows} rowKey="user_id"
          loading={daftar.loading} error={daftar.error} onRetry={daftar.reload}
          empty="Tidak ada akun." caption="Daftar akun pengguna"
        />
        <Pagination meta={daftar.meta} onChange={daftar.setPage} />
      </Panel>

      <FormModal
        open={Boolean(modal)} onClose={() => setModal(null)}
        title={judul[modal?.jenis] ?? ''} fields={fields[modal?.jenis] ?? []} initial={initial} onSubmit={simpan}
        submitLabel={modal?.jenis === 'sandi' ? 'Reset Kata Sandi' : 'Simpan'}
      />
    </div>
  );
}
