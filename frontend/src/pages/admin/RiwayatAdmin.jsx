import { useState } from 'react';
import { Pencil, Plus } from 'lucide-react';
import api, { API } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { useDebounced } from '../../hooks/usePagedList';
import { formatTanggal } from '../../lib/format';
import { buatPayload, opsi } from '../../lib/forms';
import { PageHeader, Panel, Button, DataTable, SearchInput, AlertBanner, EmptyState } from '../../components/dashboard';
import FormModal from '../../components/FormModal';

/** Konfigurasi dua jenis riwayat: sama bentuknya, beda tabel & kolom. */
function useJenis(jabatans, pangkats) {
  return {
    jabatan: {
      judul: 'Riwayat Jabatan', sub: 'jabatan', daftar: 'riwayat-jabatan', ubah: 'riwayat-jabatan', kunci: 'id_riwayat_jabatan',
      angka: ['id_jabatan'],
      fields: [
        { name: 'id_jabatan', label: 'Jabatan', type: 'select', required: true, options: opsi(jabatans, 'id_jabatan', 'nama_jabatan') },
        { name: 'tmt_jabatan', label: 'TMT jabatan', type: 'date', required: true },
        { name: 'nomer_sk', label: 'Nomor SK', required: true, maxLength: 100 },
        { name: 'tanggal_sk', label: 'Tanggal SK', type: 'date', required: true },
      ],
      kolom: [
        { key: 'tmt', header: 'TMT', render: (r) => formatTanggal(r.tmt_jabatan) },
        { key: 'jab', header: 'Jabatan', render: (r) => r.jabatan?.nama_jabatan ?? '—' },
        { key: 'sk', header: 'No. SK', render: (r) => r.nomer_sk },
        { key: 'tsk', header: 'Tgl SK', render: (r) => formatTanggal(r.tanggal_sk) },
      ],
    },
    pangkat: {
      judul: 'Riwayat Pangkat', sub: 'pangkat', daftar: 'riwayat-pangkat', ubah: 'riwayat-pangkat', kunci: 'id_riwayat_pangkat',
      angka: ['id_pangkat'],
      fields: [
        { name: 'id_pangkat', label: 'Pangkat / golongan', type: 'select', required: true, options: opsi(pangkats, 'id_pangkat', (p) => `${p.nama_pangkat} (${p.golongan_ruang})`) },
        { name: 'tmt_pangkat', label: 'TMT pangkat', type: 'date', required: true },
        { name: 'nomer_sk', label: 'Nomor SK', required: true, maxLength: 100 },
        { name: 'tanggal_sk', label: 'Tanggal SK', type: 'date', required: true },
      ],
      kolom: [
        { key: 'tmt', header: 'TMT', render: (r) => formatTanggal(r.tmt_pangkat) },
        { key: 'pang', header: 'Pangkat / Gol.', render: (r) => (r.pangkat_golongan ? `${r.pangkat_golongan.nama_pangkat} (${r.pangkat_golongan.golongan_ruang})` : '—') },
        { key: 'sk', header: 'No. SK', render: (r) => r.nomer_sk },
        { key: 'tsk', header: 'Tgl SK', render: (r) => formatTanggal(r.tanggal_sk) },
      ],
    },
  };
}

function PanelRiwayat({ cfg, idPegawai }) {
  const data = useApiData(`${API}/pegawai/${idPegawai}/${cfg.daftar}`);
  const [form, setForm] = useState(null);
  const [info, setInfo] = useState('');

  const simpan = async (values) => {
    const body = buatPayload(values, { angka: cfg.angka });
    if (form.mode === 'ubah') await api.patch(`${API}/${cfg.ubah}/${form.data[cfg.kunci]}`, body);
    else await api.post(`${API}/pegawai/${idPegawai}/${cfg.daftar}`, body);
    setInfo(form.mode === 'ubah' ? 'Perubahan tersimpan.' : 'Riwayat berhasil ditambahkan.');
    data.reload();
  };

  const columns = [
    ...cfg.kolom,
    { key: 'aksi', header: '', align: 'right', render: (r) => <Button variant="ghost" icon={Pencil} onClick={() => { setInfo(''); setForm({ mode: 'ubah', data: r }); }}>Ubah</Button> },
  ];

  return (
    <Panel title={cfg.judul} action={<Button icon={Plus} onClick={() => { setInfo(''); setForm({ mode: 'baru' }); }}>Tambah</Button>} flush>
      {info && <div className="px-6 pb-3 max-sm:px-4"><AlertBanner tone="green" title={info} /></div>}
      <DataTable
        columns={columns} rows={data.data?.data ?? []} rowKey={cfg.kunci}
        loading={data.loading} error={data.error} onRetry={data.reload}
        empty={`Belum ada ${cfg.judul.toLowerCase()}.`} caption={cfg.judul}
      />
      <FormModal
        open={Boolean(form)} onClose={() => setForm(null)}
        title={`${form?.mode === 'ubah' ? 'Ubah' : 'Tambah'} ${cfg.judul.toLowerCase()}`}
        fields={cfg.fields} initial={form?.data} onSubmit={simpan}
      />
    </Panel>
  );
}

export default function RiwayatAdmin() {
  const [cari, setCari] = useState('');
  const kata = useDebounced(cari.trim());
  const hasil = useApiData(kata ? `${API}/pegawai` : null, { search: kata, per_page: 8 });
  const jabatans = useApiData(`${API}/jabatan`).data?.data;
  const pangkats = useApiData(`${API}/pangkat-golongan`).data?.data;
  const [pegawai, setPegawai] = useState(null);
  const jenis = useJenis(jabatans, pangkats);
  const kandidat = hasil.data?.data ?? [];

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Riwayat Kepegawaian" subtitle="Riwayat jabatan dan pangkat per pegawai" />

      <Panel title="Pilih Pegawai" subtitle="Cari berdasarkan nama atau NIP.">
        <SearchInput value={cari} onChange={setCari} placeholder="Cari nama / NIP…" label="Cari pegawai" />
        {kata && hasil.loading && <p className="mt-3 text-xs text-muted">Mencari…</p>}
        {kata && hasil.error && <p className="mt-3 text-xs text-bad">{hasil.error}</p>}
        {kata && !hasil.loading && !hasil.error && kandidat.length === 0 && <p className="mt-3 text-xs text-muted">Pegawai tidak ditemukan.</p>}
        {kandidat.length > 0 && (
          <ul className="mt-3 flex flex-col divide-y divide-surface rounded-md border border-line">
            {kandidat.map((p) => (
              <li key={p.id_pegawai}>
                <button
                  type="button" onClick={() => { setPegawai(p); setCari(''); }}
                  className="flex w-full items-center justify-between gap-3 px-3 py-2.5 text-left text-sm hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-sky"
                >
                  <span className="font-semibold text-navy">{p.nama_pegawai}</span>
                  <span className="text-xs text-muted tabular-nums">{p.nip}</span>
                </button>
              </li>
            ))}
          </ul>
        )}
      </Panel>

      {!pegawai ? (
        <div className="rounded-card border border-dashed border-line bg-white"><EmptyState>Pilih pegawai untuk melihat dan mengelola riwayatnya.</EmptyState></div>
      ) : (
        <>
          <p className="text-sm text-ink">Menampilkan riwayat <strong className="text-navy">{pegawai.nama_pegawai}</strong> <span className="text-muted">({pegawai.nip})</span></p>
          <PanelRiwayat key={`j-${pegawai.id_pegawai}`} cfg={jenis.jabatan} idPegawai={pegawai.id_pegawai} />
          <PanelRiwayat key={`p-${pegawai.id_pegawai}`} cfg={jenis.pangkat} idPegawai={pegawai.id_pegawai} />
        </>
      )}
    </div>
  );
}
