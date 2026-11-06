import { useState } from 'react';
import { Navigate, useNavigate } from 'react-router-dom';
import { Eye, EyeOff } from 'lucide-react';
import { useAuth } from '../context/AuthContext';
import { HOME_BY_ROLE } from '../lib/roles';
import { getErrorMessage } from '../lib/api';

export default function Login() {
  const [nip, setNip] = useState('');
  const [password, setPassword] = useState('');
  const [tampilPassword, setTampilPassword] = useState(false);
  const [error, setError] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const navigate = useNavigate();
  const { user, login } = useAuth();

  // Sudah punya sesi aktif -> langsung ke beranda sesuai role.
  if (user?.role) return <Navigate to={HOME_BY_ROLE[user.role]} replace />;

  const handleLogin = async (e) => {
    e.preventDefault();
    if (submitting) return;
    setError('');
    setSubmitting(true);
    try {
      const u = await login(nip.trim(), password);
      navigate(HOME_BY_ROLE[u.role] ?? '/', { replace: true });
    } catch (err) {
      setError(getErrorMessage(err, 'Login gagal. Periksa NIP/NRP dan kata sandi.'));
    } finally {
      setSubmitting(false);
    }
  };

  const field =
    'w-full rounded-md border border-line bg-white px-3 py-2.5 text-[13px] text-ink transition placeholder:text-muted hover:border-line focus:border-royal focus:ring-3 focus:ring-royal-100 focus:outline-none';

  return (
    <div className="relative flex min-h-screen flex-col items-center justify-center gap-5 bg-[#1a3a52] bg-[url('/bg-bnn.png')] bg-cover bg-fixed bg-center px-5 py-10 max-sm:gap-4 max-sm:py-8">
      <div className="absolute inset-0 z-1 bg-linear-to-br from-navy/85 via-navy/70 to-navy/50" />

      <div className="relative z-2 flex animate-slide-down items-center justify-center">
        <img src="/logo.png" alt="Logo BNNP" className="size-32.5 drop-shadow-[0_4px_8px_rgba(0,0,0,0.3)] max-sm:size-25" />
      </div>

      <div className="relative z-2 w-full max-w-105 animate-slide-up rounded-card bg-white px-9 py-8 shadow-[0_20px_60px_rgba(0,0,0,0.35),0_8px_16px_rgba(0,0,0,0.15)] max-sm:max-w-full max-sm:px-6 max-sm:py-7">
        <div className="mb-5 text-center">
          <h1 className="mb-1.5 text-[28px] font-bold tracking-tight text-navy max-sm:text-2xl">Masuk</h1>
          <p className="text-xs leading-snug text-muted">Silakan masukkan kredensial BNNP Kalimantan Selatan</p>
        </div>

        <form onSubmit={handleLogin} className="flex flex-col gap-4">
          {error && (
            <div className="rounded-md border border-red-200 bg-red-50 px-3 py-2.5 text-xs leading-normal text-danger" role="alert">{error}</div>
          )}

          <div className="flex flex-col gap-1.5">
            <label htmlFor="nip" className="text-xs font-semibold text-navy">NIP/NRP</label>
            <input
              id="nip" type="text" placeholder="Masukkan NIP/NRP" autoComplete="username"
              value={nip} onChange={(e) => setNip(e.target.value)} required className={field}
            />
          </div>

          <div className="flex flex-col gap-1.5">
            <div className="flex items-center justify-between gap-2">
              <label htmlFor="password" className="text-xs font-semibold text-navy">Password</label>
              <span className="text-[11px] font-medium text-royal" title="Hubungi Admin Kepegawaian untuk reset kata sandi">
                Lupa password? Hubungi Admin
              </span>
            </div>
            <div className="relative">
              <input
                id="password" type={tampilPassword ? 'text' : 'password'} placeholder="Masukkan Password" autoComplete="current-password"
                value={password} onChange={(e) => setPassword(e.target.value)} required className={`${field} pr-10`}
              />
              <button
                type="button"
                onClick={() => setTampilPassword((v) => !v)}
                aria-label={tampilPassword ? 'Sembunyikan password' : 'Tampilkan password'}
                aria-pressed={tampilPassword}
                title={tampilPassword ? 'Sembunyikan password' : 'Tampilkan password'}
                className="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-muted transition hover:text-navy focus-visible:outline-2 focus-visible:outline-royal"
              >
                {tampilPassword ? <EyeOff size={18} aria-hidden="true" /> : <Eye size={18} aria-hidden="true" />}
              </button>
            </div>
          </div>

          <button
            type="submit"
            disabled={submitting}
            className="mt-2 w-full rounded-md bg-royal px-4 py-2.75 text-sm font-semibold tracking-wide text-white shadow-[0_4px_12px_rgba(29,92,176,0.3)] transition hover:-translate-y-0.5 hover:bg-royal-dark hover:shadow-[0_6px_16px_rgba(29,92,176,0.4)] active:translate-y-0 disabled:translate-y-0 disabled:cursor-not-allowed disabled:bg-line disabled:shadow-none"
          >
            {submitting ? 'Memproses…' : 'Masuk'}
          </button>
        </form>
      </div>
    </div>
  );
}
