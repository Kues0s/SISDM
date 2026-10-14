import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Plus } from 'lucide-react';
import api, { API, getErrorMessage } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { formatTanggal, LABEL_STATUS_PENGAJUAN } from '../../lib/format';
import { STATUS_TONE } from '../../lib/pengajuan';
import {
  PageHeader, Panel, Button, StatusBadge, DataTable, AlertBanner,
} from '../../components/dashboard';

export default function PengajuanList() {
  const navigate = useNavigate();
  const daftar = useApiData(`${API}/pengajuan`, { per_page: 50 });
  const periode = useApiData(`${API}/periode-pengajuan`, { status_periode: 'DIBUKA' });
  const [idPeriode, setIdPeriode] = useState('');
  const [membuat, setMembuat] = useState(false);
  const [galat, setGalat] = useState('');

  const rows = daftar.data?.data ?? [];
  const periodeDibuka = periode.data?.data ?? [];
  // Periode yang sudah punya pengajuan tidak ditawarkan lagi.
  const periodeTerpakai = new Set(rows.map((r) => r.id_periode));
  const pilihan = periodeDibuka.filter((p) => !periodeTerpakai.has(p.id_periode));
  const terpilih = idPeriode || (pilihan.length === 1 ? String(pilihan[0].id_periode) : '');

  const buatDraf = async () => {
    setMembuat(true);
    setGalat('');
    try {
      const res = await api.post(`${API}/pengajuan`, { id_periode: Number(terpilih) });
      navigate(`/pegawai/pengajuan/${res.data.data.id_pengajuan}`);
    } catch (err) {
      setGalat(getErrorMessage(err, 'Draf pengajuan gagal dibuat.'));
      setMembuat(false);
    }
  };

  const columns = [
    { key: 'id', header: 'No. Pengajuan', render: (r) => <strong className="font-semibold text-navy">#{r.id_pengajuan}</strong> },
    { key: 'periode', header: 'Periode', render: (r) => r.periode_pengajuan?.nama_periode ?? '—' },
    { key: 'tmt', header: 'Target TMT', render: (r) => formatTanggal(r.detail_kgb?.tmt_kgb_diajukan) },
    { key: 'tgl', header: 'Tgl Diajukan', render: (r) => formatTanggal(r.tanggal_pengajuan) },
    {
      key: 'berkas', header: 'Berkas', render: (r) => {
        const wajib = (r.persyaratan_pengajuan ?? []).filter((i) => i.wajib);
        const ada = wajib.filter((i) => i.berkas_terkini).length;
        return `${ada}/${wajib.length} wajib`;
      },
    },
    {
      key: 'status', header: 'Status',
      render: (r) => (
        <StatusBadge tone={STATUS_TONE[r.status_pengajuan] ?? 'gray'} dot>
          {LABEL_STATUS_PENGAJUAN[r.status_pengajuan] ?? r.status_pengajuan}
        </StatusBadge>
      ),
    },
    { key: 'aksi', header: '', align: 'right', render: (r) => <Button variant="ghost" to={`/pegawai/pengajuan/${r.id_pengajuan}`}>Buka</Button> },
  ];

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Pengajuan KGB" subtitle="Kenaikan Gaji Berkala — daftar pengajuan Anda" />

      {galat && <AlertBanner tone="red" badge="Gagal" title={galat} />}

      <Panel
        title="Buat Pengajuan Baru"
        subtitle={pilihan.length ? 'Pilih periode yang sedang dibuka.' : 'Tidak ada periode terbuka yang belum Anda ajukan.'}
      >
        {periode.error && <p className="text-sm text-bad">{periode.error}</p>}
        <div className="flex flex-wrap items-end gap-3">
          <label className="flex min-w-60 flex-1 flex-col gap-1 text-xs font-medium text-muted">
            Periode pengajuan
            <select
              value={terpilih}
              onChange={(e) => setIdPeriode(e.target.value)}
              disabled={!pilihan.length || membuat}
              className="rounded-md border border-line bg-white px-3 py-2.5 text-[13px] text-ink focus-visible:outline-2 focus-visible:outline-sky disabled:opacity-50"
            >
              <option value="">{pilihan.length ? 'Pilih periode…' : 'Tidak tersedia'}</option>
              {pilihan.map((p) => (
                <option key={p.id_periode} value={p.id_periode}>{p.nama_periode} ({p.tahun})</option>
              ))}
            </select>
          </label>
          <Button icon={Plus} onClick={buatDraf} disabled={!terpilih || membuat}>
            {membuat ? 'Membuat…' : 'Buat Draf'}
          </Button>
        </div>
      </Panel>

      <Panel title="Pengajuan Saya" flush>
        <DataTable
          columns={columns}
          rows={rows}
          rowKey="id_pengajuan"
          loading={daftar.loading}
          error={daftar.error}
          onRetry={daftar.reload}
          empty="Anda belum memiliki pengajuan KGB."
          caption="Daftar pengajuan KGB"
        />
      </Panel>
    </div>
  );
}
