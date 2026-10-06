import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { User, Lock, LogIn } from 'lucide-react';
import { useAuth } from '../context/AuthContext';
import './Login.css';

export default function Login() {
  const [nip, setNip] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const navigate = useNavigate();
  const { login } = useAuth();

  // Demo credentials — nantinya diganti dengan panggilan API Laravel Sanctum
  const DEMO_USERS = {
    'pegawai': { id: 1, name: 'Muhammad Tarmizi', nip: '198806142020141002', role: 'pegawai', unit: 'Bagian Umum - Subag Kepegawaian' },
    'admin':   { id: 2, name: 'Mibombo', nip: '197001012000031001', role: 'admin', unit: 'Admin Kepegawaian' },
    'verifikator': { id: 3, name: 'Sri Aminah, S.H.', nip: '198205152009122001', role: 'verifikator', unit: 'Verifikator Kepegawaian' },
  };

  const handleLogin = (e) => {
    e.preventDefault();
    setError('');

    const userData = DEMO_USERS[nip.toLowerCase()];
    if (userData && password === 'password') {
      login(userData);
      if (userData.role === 'admin') navigate('/admin/dashboard');
      else if (userData.role === 'verifikator') navigate('/verifikator/dashboard');
      else navigate('/pegawai/dashboard');
    } else {
      setError('NIP/NRP atau Password salah. Coba: pegawai / admin / verifikator + "password"');
    }
  };

  return (
    <div className="login-container">
      <div className="login-overlay" />
      <div className="login-card">
        <div className="login-logo">
          <img src="/logo-bnn.png" alt="Logo BNN" className="login-logo-img" onError={(e) => { e.target.style.display = 'none'; }} />
        </div>
        <div className="login-header">
          <h1>Masuk</h1>
          <p>Sistem Informasi SDM BNNP Kalimantan Selatan</p>
        </div>

        <form onSubmit={handleLogin} className="login-form">
          {error && <div className="login-error">{error}</div>}

          <div className="form-group">
            <label htmlFor="nip">NIP/NRP</label>
            <div className="input-with-icon">
              <User className="icon" size={18} />
              <input
                id="nip"
                type="text"
                placeholder="Masukkan NIP/NRP"
                value={nip}
                onChange={(e) => setNip(e.target.value)}
                required
              />
            </div>
          </div>

          <div className="form-group">
            <div className="label-row">
              <label htmlFor="password">Password</label>
              <a href="#" className="forgot-password">Lupa password?</a>
            </div>
            <div className="input-with-icon">
              <Lock className="icon" size={18} />
              <input
                id="password"
                type="password"
                placeholder="Masukkan Password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                required
              />
            </div>
          </div>

          <button type="submit" className="btn-login">
            Masuk <LogIn size={18} />
          </button>
        </form>

        <p className="login-hint">Demo: ketik <code>pegawai</code>, <code>admin</code>, atau <code>verifikator</code> + password: <code>password</code></p>
      </div>
    </div>
  );
}
