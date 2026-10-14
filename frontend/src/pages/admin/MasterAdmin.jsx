import { useState } from 'react';
import { Pencil, Plus } from 'lucide-react';
import api, { API } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { buatPayload } from '../../lib/forms';
import { PageHeader, Panel, Button, DataTable, AlertBanner, cx } from '../../components/dashboard';
import FormModal from '../../components/FormModal';

const JENIS_JABATAN = ['struktural', 'fungsional', 'pelaksana'].map((v) => ({ value: v, label: v[0].toUpperCase() + v.slice(1) }));

/** Satu entri per tabel master. Backend tidak menyediakan hapus, sehingga hanya tambah & ubah. */
const MASTER = [
  {
    key: 'unit', label: 'Unit Kerja', url: `${API}/unit-kerja`, kunci: 'id_unit', judul: 'unit kerja',
    fields: [
      { name: 'nama_unit', label: 'Nama unit', required: true, maxLength: 100 },
      { name: 'tipe_unit', label: 'Tipe unit', type: 'select', required: true, options: [{ value: 'BNNP', label: 'BNNP' }, { value: 'BNNK', label: 'BNNK' }] },
    ],
    kolom: [{ key: 'nama_unit', header: 'Nama Unit' }, { key: 'tipe_unit', header: 'Tipe' }],
  },
  {
    key: 'jabatan', label: 'Jabatan', url: `${API}/jabatan`, kunci: 'id_jabatan', judul: 'jabatan',
    fields: [
      { name: 'nama_jabatan', label: 'Nama jabatan', required: true, maxLength: 100 },
      { name: 'jenis_jabatan', label: 'Jenis jabatan', type: 'select', required: true, options: JENIS_JABATAN },
    ],
    kolom: [{ key: 'nama_jabatan', header: 'Nama Jabatan' }, { key: 'jenis_jabatan', header: 'Jenis', className: 'capitalize' }],
  },
  {
    key: 'pangkat', label: 'Pangkat / Golongan', url: `${API}/pangkat-golongan`, kunci: 'id_pangkat', judul: 'pangkat/golongan', angka: ['urutan_tingkat'],
    fields: [
      { name: 'nama_pangkat', label: 'Nama pangkat', required: true, maxLength: 50 },
      { name: 'golongan_ruang', label: 'Golongan / ruang', required: true, maxLength: 10, placeholder: 'mis. III/c' },
      { name: 'urutan_tingkat', label: 'Urutan tingkat', type: 'number', required: true, min: 1, help: 'Angka urut dari pangkat terendah (1) ke tertinggi.' },
    ],
    kolom: [{ key: 'nama_pangkat', header: 'Pangkat' }, { key: 'golongan_ruang', header: 'Golongan' }, { key: 'urutan_tingkat', header: 'Urutan' }],
  },
];

function TabelMaster({ cfg }) {
  const data = useApiData(cfg.url);
  const [form, setForm] = useState(null);
  const [info, setInfo] = useState('');

  const simpan = async (values) => {
    const body = buatPayload(values, { angka: cfg.angka });
    if (form.mode === 'ubah') await api.patch(`${cfg.url}/${form.data[cfg.kunci]}`, body);
    else await api.post(cfg.url, body);
    setInfo(form.mode === 'ubah' ? 'Perubahan tersimpan.' : 'Data berhasil ditambahkan.');
    data.reload();
  };

  const columns = [
    ...cfg.kolom,
    { key: 'aksi', header: '', align: 'right', render: (r) => <Button variant="ghost" icon={Pencil} onClick={() => { setInfo(''); setForm({ mode: 'ubah', data: r }); }}>Ubah</Button> },
  ];

  return (
    <Panel
      title={cfg.label}
      action={<Button icon={Plus} onClick={() => { setInfo(''); setForm({ mode: 'baru' }); }}>Tambah</Button>}
      flush
    >
      {info && <div className="px-6 pb-3 max-sm:px-4"><AlertBanner tone="green" title={info} /></div>}
      <DataTable
        columns={columns} rows={data.data?.data ?? []} rowKey={cfg.kunci}
        loading={data.loading} error={data.error} onRetry={data.reload}
        empty={`Belum ada data ${cfg.judul}.`} caption={cfg.label}
      />
      <FormModal
        open={Boolean(form)} onClose={() => setForm(null)}
        title={`${form?.mode === 'ubah' ? 'Ubah' : 'Tambah'} ${cfg.judul}`}
        fields={cfg.fields} initial={form?.data} onSubmit={simpan}
      />
    </Panel>
  );
}

export default function MasterAdmin() {
  const [tab, setTab] = useState(MASTER[0].key);
  const cfg = MASTER.find((m) => m.key === tab);
  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Data Master" subtitle="Unit kerja, jabatan, dan pangkat/golongan" />
      <div className="flex gap-1 border-b border-line" role="tablist" aria-label="Data master">
        {MASTER.map((m) => (
          <button
            key={m.key} type="button" role="tab" aria-selected={tab === m.key} onClick={() => setTab(m.key)}
            className={cx(
              'border-b-2 px-3 py-2.5 text-[13px] font-semibold focus-visible:outline-2 focus-visible:outline-sky',
              tab === m.key ? 'border-royal text-royal' : 'border-transparent text-muted hover:text-navy',
            )}
          >
            {m.label}
          </button>
        ))}
      </div>
      <div role="tabpanel"><TabelMaster key={cfg.key} cfg={cfg} /></div>
    </div>
  );
}
