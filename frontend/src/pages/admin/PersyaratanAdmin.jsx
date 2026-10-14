import { useState } from 'react';
import { Pencil, Plus } from 'lucide-react';
import api, { API, getErrorMessage } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { buatPayload, opsi } from '../../lib/forms';
import { formatWaktu } from '../../lib/format';
import { PageHeader, Panel, Button, StatusBadge, DataTable, AlertBanner, cx } from '../../components/dashboard';
import FormModal from '../../components/FormModal';

const TAB = [
  { key: 'persyaratan', label: 'Persyaratan' },
  { key: 'periode', label: 'Periode Pengajuan' },
  { key: 'layanan', label: 'Jenis Layanan' },
];
const gaya = 'rounded-md border border-line bg-white px-3 py-2.5 text-[13px] text-ink focus-visible:outline-2 focus-visible:outline-sky';

/** Tabel + modal tambah/ubah yang dipakai bersama oleh ketiga tab. */
function useKelola({ simpanFn, reload }) {
  const [form, setForm] = useState(null);
  const [info, setInfo] = useState('');
  const simpan = async (values) => {
    await simpanFn(form, values);
    setInfo(form.mode === 'ubah' ? 'Perubahan tersimpan.' : 'Data berhasil ditambahkan.');
    reload();
  };
  return { form, setForm, info, setInfo, simpan };
}

function TabPersyaratan({ layanans }) {
  const [idLayanan, setIdLayanan] = useState('');
  const terpilih = idLayanan || (layanans.length === 1 ? String(layanans[0].id_layanan) : '');
  const data = useApiData(terpilih ? `${API}/persyaratan-master` : null, { id_layanan: terpilih });
  const k = useKelola({
    reload: () => data.reload(),
    simpanFn: async (form, values) => {
      const body = buatPayload(values, { angka: ['urutan'] });
      if (form.mode === 'ubah') await api.patch(`${API}/persyaratan-master/${form.data.id_persyaratan}`, body);
      else await api.post(`${API}/persyaratan-master`, { ...body, id_layanan: Number(terpilih) });
    },
  });
  const rows = [...(data.data?.data ?? [])].sort((a, b) => a.urutan - b.urutan);

  const fields = [
    { name: 'nama_persyaratan', label: 'Nama dokumen persyaratan', required: true, maxLength: 128 },
    { name: 'urutan', label: 'Urutan tampil', type: 'number', required: true, min: 1 },
    { name: 'wajib', label: 'Dokumen wajib', type: 'checkbox' },
  ];
  const columns = [
    { key: 'urutan', header: 'No.' },
    { key: 'nama_persyaratan', header: 'Nama Dokumen' },
    { key: 'wajib', header: 'Sifat', render: (r) => <StatusBadge tone={r.wajib ? 'red' : 'blue'}>{r.wajib ? 'Wajib' : 'Opsional'}</StatusBadge> },
    { key: 'aksi', header: '', align: 'right', render: (r) => <Button variant="ghost" icon={Pencil} onClick={() => { k.setInfo(''); k.setForm({ mode: 'ubah', data: r }); }}>Ubah</Button> },
  ];

  return (
    <Panel
      title="Persyaratan Dokumen"
      subtitle="Pengajuan yang sudah dikirim memakai salinan syarat yang dibekukan, jadi perubahan di sini tidak memengaruhinya."
      action={<Button icon={Plus} disabled={!terpilih} onClick={() => { k.setInfo(''); k.setForm({ mode: 'baru', data: { wajib: true, urutan: rows.length + 1 } }); }}>Tambah Persyaratan</Button>}
      flush
    >
      <div className="flex flex-wrap items-center gap-3 px-6 pb-3 max-sm:px-4">
        <select value={terpilih} onChange={(e) => setIdLayanan(e.target.value)} className={gaya} aria-label="Pilih jenis layanan">
          <option value="">Pilih jenis layanan…</option>
          {layanans.map((l) => <option key={l.id_layanan} value={l.id_layanan}>{l.nama_layanan} ({l.kode_layanan})</option>)}
        </select>
      </div>
      {k.info && <div className="px-6 pb-3 max-sm:px-4"><AlertBanner tone="green" title={k.info} /></div>}
      {terpilih ? (
        <DataTable
          columns={columns} rows={rows} rowKey="id_persyaratan"
          loading={data.loading} error={data.error} onRetry={data.reload}
          empty="Belum ada persyaratan untuk layanan ini." caption="Persyaratan dokumen"
        />
      ) : <p className="px-6 pb-5 text-sm text-muted max-sm:px-4">Pilih jenis layanan untuk melihat persyaratannya.</p>}
      <FormModal
        open={Boolean(k.form)} onClose={() => k.setForm(null)}
        title={`${k.form?.mode === 'ubah' ? 'Ubah' : 'Tambah'} persyaratan`}
        fields={fields} initial={k.form?.data} onSubmit={k.simpan}
      />
    </Panel>
  );
}

function TabPeriode({ layanans }) {
  const data = useApiData(`${API}/periode-pengajuan`);
  const [galat, setGalat] = useState('');
  const [sibuk, setSibuk] = useState(false);
  const k = useKelola({
    reload: () => data.reload(),
    simpanFn: async (form, values) => {
      await api.post(`${API}/periode-pengajuan`, buatPayload(values, { angka: ['id_layanan', 'tahun'] }));
    },
  });

  const ubahStatus = async (p, aksi) => {
    if (aksi === 'tutup' && !window.confirm(`Tutup periode "${p.nama_periode}"? Pegawai tidak dapat lagi mengirim atau memperbaiki pengajuan pada periode ini.`)) return;
    setSibuk(true);
    setGalat('');
    k.setInfo('');
    try {
      await api.post(`${API}/periode-pengajuan/${p.id_periode}/${aksi}`);
      k.setInfo(aksi === 'buka' ? 'Periode dibuka.' : 'Periode ditutup.');
      data.reload();
    } catch (err) {
      setGalat(getErrorMessage(err, 'Status periode gagal diubah.'));
    } finally {
      setSibuk(false);
    }
  };

  const fields = [
    { name: 'id_layanan', label: 'Jenis layanan', type: 'select', required: true, options: opsi(layanans, 'id_layanan', (l) => `${l.nama_layanan} (${l.kode_layanan})`) },
    { name: 'nama_periode', label: 'Nama periode', required: true, maxLength: 100, placeholder: 'mis. Triwulan IV 2026' },
    { name: 'tahun', label: 'Tahun', type: 'number', required: true, min: 2000 },
    { name: 'status_periode', label: 'Status awal', type: 'select', options: [{ value: 'DITUTUP', label: 'Ditutup' }, { value: 'DIBUKA', label: 'Dibuka' }], help: 'Hanya satu periode yang boleh dibuka per layanan.' },
  ];
  const columns = [
    { key: 'nama_periode', header: 'Periode' },
    { key: 'tahun', header: 'Tahun' },
    { key: 'layanan', header: 'Layanan', render: (r) => r.jenis_layanan?.nama_layanan ?? '—' },
    { key: 'status', header: 'Status', render: (r) => <StatusBadge tone={r.status_periode === 'DIBUKA' ? 'green' : 'gray'} dot>{r.status_periode === 'DIBUKA' ? 'Dibuka' : 'Ditutup'}</StatusBadge> },
    { key: 'tutup', header: 'Ditutup pada', render: (r) => formatWaktu(r.ditutup_pada) },
    {
      key: 'aksi', header: '', align: 'right',
      render: (r) => (r.status_periode === 'DIBUKA'
        ? <Button variant="danger" disabled={sibuk} onClick={() => ubahStatus(r, 'tutup')}>Tutup</Button>
        : <Button variant="ghost" disabled={sibuk} onClick={() => ubahStatus(r, 'buka')}>Buka</Button>),
    },
  ];

  return (
    <Panel title="Periode Pengajuan" action={<Button icon={Plus} onClick={() => { k.setInfo(''); setGalat(''); k.setForm({ mode: 'baru', data: { status_periode: 'DITUTUP', tahun: new Date().getFullYear() } }); }}>Tambah Periode</Button>} flush>
      {galat && <div className="px-6 pb-3 max-sm:px-4"><AlertBanner tone="red" badge="Gagal" title={galat} /></div>}
      {k.info && <div className="px-6 pb-3 max-sm:px-4"><AlertBanner tone="green" title={k.info} /></div>}
      <DataTable
        columns={columns} rows={data.data?.data ?? []} rowKey="id_periode"
        loading={data.loading} error={data.error} onRetry={data.reload}
        empty="Belum ada periode." caption="Periode pengajuan"
      />
      <FormModal open={Boolean(k.form)} onClose={() => k.setForm(null)} title="Tambah periode" fields={fields} initial={k.form?.data} onSubmit={k.simpan} />
    </Panel>
  );
}

function TabLayanan({ layanans, reload, loading, error }) {
  const k = useKelola({
    reload,
    simpanFn: async (form, values) => {
      const body = buatPayload(values);
      if (form.mode === 'ubah') await api.patch(`${API}/jenis-layanan/${form.data.id_layanan}`, body);
      else await api.post(`${API}/jenis-layanan`, body);
    },
  });
  const fields = [
    { name: 'kode_layanan', label: 'Kode layanan', required: true, maxLength: 8, help: 'Unik, maksimal 8 karakter.' },
    { name: 'nama_layanan', label: 'Nama layanan', required: true, maxLength: 64 },
    { name: 'kategori', label: 'Kategori', maxLength: 128 },
    { name: 'status_layanan', label: 'Status', type: 'select', required: true, options: [{ value: 'aktif', label: 'Aktif' }, { value: 'nonaktif', label: 'Nonaktif' }], help: 'Pegawai hanya dapat mengajukan pada layanan yang aktif.' },
  ];
  const columns = [
    { key: 'kode_layanan', header: 'Kode' },
    { key: 'nama_layanan', header: 'Nama Layanan' },
    { key: 'kategori', header: 'Kategori', render: (r) => r.kategori || '—' },
    { key: 'status', header: 'Status', render: (r) => <StatusBadge tone={r.status_layanan === 'aktif' ? 'green' : 'gray'} dot>{r.status_layanan === 'aktif' ? 'Aktif' : 'Nonaktif'}</StatusBadge> },
    { key: 'aksi', header: '', align: 'right', render: (r) => <Button variant="ghost" icon={Pencil} onClick={() => { k.setInfo(''); k.setForm({ mode: 'ubah', data: r }); }}>Ubah</Button> },
  ];
  return (
    <Panel title="Jenis Layanan" action={<Button icon={Plus} onClick={() => { k.setInfo(''); k.setForm({ mode: 'baru', data: { status_layanan: 'nonaktif' } }); }}>Tambah Layanan</Button>} flush>
      {k.info && <div className="px-6 pb-3 max-sm:px-4"><AlertBanner tone="green" title={k.info} /></div>}
      <DataTable columns={columns} rows={layanans} rowKey="id_layanan" loading={loading} error={error} onRetry={reload} empty="Belum ada jenis layanan." caption="Jenis layanan" />
      <FormModal
        open={Boolean(k.form)} onClose={() => k.setForm(null)}
        title={`${k.form?.mode === 'ubah' ? 'Ubah' : 'Tambah'} jenis layanan`}
        fields={fields} initial={k.form?.data} onSubmit={k.simpan}
      />
    </Panel>
  );
}

export default function PersyaratanAdmin() {
  const [tab, setTab] = useState('persyaratan');
  const layanan = useApiData(`${API}/jenis-layanan`);
  const layanans = layanan.data?.data ?? [];
  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Persyaratan KGB" subtitle="Persyaratan dokumen, periode pengajuan, dan jenis layanan" />
      <div className="flex gap-1 border-b border-line" role="tablist" aria-label="Pengaturan KGB">
        {TAB.map((t) => (
          <button
            key={t.key} type="button" role="tab" aria-selected={tab === t.key} onClick={() => setTab(t.key)}
            className={cx(
              'border-b-2 px-3 py-2.5 text-[13px] font-semibold focus-visible:outline-2 focus-visible:outline-sky',
              tab === t.key ? 'border-royal text-royal' : 'border-transparent text-muted hover:text-navy',
            )}
          >
            {t.label}
          </button>
        ))}
      </div>
      <div role="tabpanel">
        {tab === 'persyaratan' && <TabPersyaratan layanans={layanans} />}
        {tab === 'periode' && <TabPeriode layanans={layanans} />}
        {tab === 'layanan' && <TabLayanan layanans={layanans} reload={layanan.reload} loading={layanan.loading} error={layanan.error} />}
      </div>
    </div>
  );
}
