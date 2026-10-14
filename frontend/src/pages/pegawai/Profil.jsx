import { useState } from 'react';
import { AlertCircle, CheckCircle2, KeyRound } from 'lucide-react';
import api, { API, getErrorMessage } from '../../lib/api';
import { useAuth } from '../../context/AuthContext';
import useApiData from '../../hooks/useApiData';
import { formatTanggal } from '../../lib/format';
import { PageHeader, Panel, Button, AlertBanner, PersonCell, PageLoading, PageError } from '../../components/dashboard';

const input = 'rounded-md border border-line bg-white px-3 py-2.5 text-[13px] text-ink focus-visible:outline-2 focus-visible:outline-sky';
const MIN_SANDI = 8;

function Baris({ label, children }) {
  return (
    <div className="flex items-start justify-between gap-4 border-b border-surface py-3 text-sm last:border-0">
      <dt className="text-muted">{label}</dt>
      <dd className="text-right font-medium wrap-anywhere text-navy">{children || '—'}</dd>
    </div>
  );
}

function FormSandi() {
  const [f, setF] = useState({ current_password: '', password: '', password_confirmation: '' });
  const [sibuk, setSibuk] = useState(false);
  const [galat, setGalat] = useState('');
  const [sukses, setSukses] = useState('');
  const set = (k) => (e) => setF((s) => ({ ...s, [k]: e.target.value }));

  const pendek = f.password !== '' && f.password.length < MIN_SANDI;
  const beda = f.password_confirmation !== '' && f.password !== f.password_confirmation;
  const lengkap = f.current_password && f.password && f.password_confirmation;

  const simpan = async (e) => {
    e.preventDefault();
    setSibuk(true);
    setGalat('');
    setSukses('');
    try {
      await api.patch(`${API}/me/password`, f);
      setF({ current_password: '', password: '', password_confirmation: '' });
      setSukses('Kata sandi berhasil diperbarui.');
    } catch (err) {
      setGalat(getErrorMessage(err, 'Kata sandi gagal diperbarui.'));
    } finally {
      setSibuk(false);
    }
  };

  return (
    <form onSubmit={simpan} className="flex flex-col gap-4" noValidate>
      {galat && <AlertBanner tone="red" icon={AlertCircle} badge="Gagal" title={galat} />}
      {sukses && <AlertBanner tone="green" icon={CheckCircle2} title={sukses} />}
      <label className="flex flex-col gap-1 text-xs font-medium text-muted">
        Kata sandi saat ini
        <input type="password" autoComplete="current-password" value={f.current_password} onChange={set('current_password')} className={input} />
      </label>
      <label className="flex flex-col gap-1 text-xs font-medium text-muted">
        Kata sandi baru
        <input type="password" autoComplete="new-password" value={f.password} onChange={set('password')} className={input} aria-invalid={pendek} />
        {pendek && <span className="text-bad" role="alert">Minimal {MIN_SANDI} karakter.</span>}
      </label>
      <label className="flex flex-col gap-1 text-xs font-medium text-muted">
        Ulangi kata sandi baru
        <input type="password" autoComplete="new-password" value={f.password_confirmation} onChange={set('password_confirmation')} className={input} aria-invalid={beda} />
        {beda && <span className="text-bad" role="alert">Konfirmasi tidak cocok.</span>}
      </label>
      <div>
        <Button type="submit" icon={KeyRound} disabled={sibuk || !lengkap || pendek || beda}>{sibuk ? 'Menyimpan…' : 'Ubah Kata Sandi'}</Button>
      </div>
    </form>
  );
}

export default function Profil() {
  const { user } = useAuth();
  const profil = useApiData(`${API}/me/pegawai`);
  const p = profil.data?.data;
  const pangkat = p?.pangkat_golongan;

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title="Data & Profil Saya" subtitle="Data kepegawaian dan keamanan akun" />
      {profil.loading && <PageLoading />}
      {profil.error && <PageError message={profil.error} onRetry={profil.reload} />}

      {p && (
        <div className="grid grid-cols-[minmax(0,3fr)_minmax(280px,2fr)] items-start gap-6 max-[1100px]:grid-cols-1">
          <div className="flex min-w-0 flex-col gap-6">
            <Panel title="Identitas Pegawai">
              <PersonCell name={p.nama_pegawai} meta={`NIP ${p.nip}`} />
              <dl className="mt-4">
                <Baris label="Tempat, tanggal lahir">{[p.tempat_lahir, formatTanggal(p.tgl_lahir)].filter((x) => x && x !== '—').join(', ')}</Baris>
                <Baris label="Jenis kelamin">{p.jenis_kelamin === 'laki-laki' ? 'Laki-laki' : p.jenis_kelamin === 'perempuan' ? 'Perempuan' : null}</Baris>
                <Baris label="No. HP">{p.nomer_hp}</Baris>
              </dl>
            </Panel>

            <Panel title="Kepegawaian" subtitle="Data ini dikelola Admin Kepegawaian. Hubungi Admin bila ada yang keliru.">
              <dl>
                <Baris label="Unit kerja">{p.unit_kerja?.nama_unit}</Baris>
                <Baris label="Jabatan">{p.jabatan?.nama_jabatan}</Baris>
                <Baris label="Pangkat / Golongan">{pangkat && `${pangkat.nama_pangkat} (${pangkat.golongan_ruang})`}</Baris>
                <Baris label="TMT KGB terakhir">{p.tmt_kgb_terakhir ? formatTanggal(p.tmt_kgb_terakhir) : null}</Baris>
              </dl>
            </Panel>
          </div>

          <div className="flex min-w-0 flex-col gap-6">
            <Panel title="Akun">
              <dl>
                <Baris label="Nama pengguna">{user?.username}</Baris>
                <Baris label="Email">{user?.email}</Baris>
              </dl>
            </Panel>
            <Panel title="Ubah Kata Sandi" subtitle={`Minimal ${MIN_SANDI} karakter.`}>
              <FormSandi />
            </Panel>
          </div>
        </div>
      )}
    </div>
  );
}
