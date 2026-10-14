import { useAuth } from '../../context/AuthContext';
import { API } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { formatTanggal } from '../../lib/format';
import { PageHeader, Panel, DataTable, AlertBanner } from '../../components/dashboard';

/**
 * Riwayat jabatan & pangkat milik sendiri. Endpoint-nya saat ini khusus Admin (403 untuk Pegawai);
 * lihat patch backend agar pemilik data boleh membaca. Halaman menampilkan pesan jelas selama itu belum aktif.
 */
export default function RiwayatKepegawaian() {
  const { user } = useAuth();
  const id = user?.idPegawai;
  const jabatan = useApiData(id ? `${API}/pegawai/${id}/riwayat-jabatan` : null);
  const pangkat = useApiData(id ? `${API}/pegawai/${id}/riwayat-pangkat` : null);

  const ditolak = [jabatan, pangkat].some((r) => r.error && /akses|403|izin/i.test(r.error));

  const kolomJabatan = [
    { key: 'tmt', header: 'TMT', render: (r) => formatTanggal(r.tmt_jabatan) },
    { key: 'jabatan', header: 'Jabatan', render: (r) => r.jabatan?.nama_jabatan ?? '—' },
    { key: 'sk', header: 'No. SK', render: (r) => r.nomer_sk || '—' },
    { key: 'tglsk', header: 'Tgl SK', render: (r) => formatTanggal(r.tanggal_sk) },
  ];
  const kolomPangkat = [
    { key: 'tmt', header: 'TMT', render: (r) => formatTanggal(r.tmt_pangkat) },
    { key: 'pangkat', header: 'Pangkat / Golongan', render: (r) => (r.pangkat_golongan ? `${r.pangkat_golongan.nama_pangkat} (${r.pangkat_golongan.golongan_ruang})` : '—') },
    { key: 'sk', header: 'No. SK', render: (r) => r.nomer_sk || '—' },
    { key: 'tglsk', header: 'Tgl SK', render: (r) => formatTanggal(r.tanggal_sk) },
  ];

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Riwayat Jabatan & Pangkat" subtitle="Riwayat kepegawaian Anda" />
      {ditolak && (
        <AlertBanner
          tone="orange" badge="Belum Tersedia"
          title="Riwayat kepegawaian belum dapat ditampilkan untuk akun Pegawai."
          description="Hubungi Admin Kepegawaian atau pengelola sistem."
        />
      )}
      <Panel title="Riwayat Jabatan" flush>
        <DataTable
          columns={kolomJabatan} rows={jabatan.data?.data ?? []} rowKey="id_riwayat_jabatan"
          loading={jabatan.loading} error={ditolak ? '' : jabatan.error} onRetry={jabatan.reload}
          empty={ditolak ? '—' : 'Belum ada riwayat jabatan.'} caption="Riwayat jabatan"
        />
      </Panel>
      <Panel title="Riwayat Pangkat" flush>
        <DataTable
          columns={kolomPangkat} rows={pangkat.data?.data ?? []} rowKey="id_riwayat_pangkat"
          loading={pangkat.loading} error={ditolak ? '' : pangkat.error} onRetry={pangkat.reload}
          empty={ditolak ? '—' : 'Belum ada riwayat pangkat.'} caption="Riwayat pangkat"
        />
      </Panel>
    </div>
  );
}
