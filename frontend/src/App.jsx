import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { AuthProvider, useAuth } from './context/AuthContext';
import MainLayout from './components/MainLayout';
import Login from './pages/Login';
import DashboardPegawai from './pages/pegawai/DashboardPegawai';
import DashboardAdmin from './pages/admin/DashboardAdmin';
import DashboardVerifikator from './pages/verifikator/DashboardVerifikator';

import {
  LayoutDashboard, User, Briefcase, FileText, ClipboardList, CheckSquare,
  FileBarChart, Users, BookOpen, Database, History, ClipboardCheck, BarChart2,
  ListChecks, Activity, Clock
} from 'lucide-react';

const NAV_PEGAWAI = [
  { to: '/pegawai/dashboard', label: 'Dashboard', icon: LayoutDashboard, end: true },
  { to: '/pegawai/profil', label: 'Data & Profil Saya', icon: User },
  { to: '/pegawai/riwayat-jabatan', label: 'Riwayat Jabatan & Pangkat', icon: Briefcase },
  { to: '/pegawai/pengajuan', label: 'Pengajuan KGB', icon: FileText },
  { to: '/pegawai/status-riwayat', label: 'Status & Riwayat KGB', icon: ClipboardList },
  { to: '/pegawai/notifikasi', label: 'Notifikasi', icon: Activity },
];

const NAV_ADMIN = [
  { to: '/admin/dashboard', label: 'Dashboard', icon: LayoutDashboard, end: true },
  { to: '/admin/pegawai', label: 'Data Pegawai', icon: Users },
  { to: '/admin/akun', label: 'Akun Pengguna', icon: User },
  { to: '/admin/master', label: 'Data Master', icon: Database },
  { to: '/admin/riwayat', label: 'Riwayat Kepegawaian', icon: History },
  { to: '/admin/kgb', label: 'Data KGB', icon: FileText },
  { to: '/admin/persyaratan', label: 'Persyaratan KGB', icon: BookOpen },
  { to: '/admin/laporan', label: 'Laporan', icon: BarChart2 },
  { to: '/admin/log', label: 'Log Aktivitas', icon: Activity },
];

const NAV_VERIFIKATOR = [
  { to: '/verifikator/dashboard', label: 'Dashboard', icon: LayoutDashboard, end: true },
  { to: '/verifikator/antrean', label: 'Antrean Verifikasi', icon: Clock, badge: '24' },
  { to: '/verifikator/hasil', label: 'Hasil Verifikasi', icon: CheckSquare },
  { to: '/verifikator/ekspor', label: 'Ekspor Laporan', icon: FileBarChart },
];

function PrivateRoute({ allowedRole, navItems }) {
  const { user } = useAuth();
  if (!user) return <Navigate to="/login" replace />;
  if (user.role !== allowedRole) {
    if (user.role === 'pegawai') return <Navigate to="/pegawai/dashboard" replace />;
    if (user.role === 'admin') return <Navigate to="/admin/dashboard" replace />;
    return <Navigate to="/verifikator/dashboard" replace />;
  }
  return <MainLayout navItems={navItems} />;
}

function RoleRedirect() {
  const { user } = useAuth();
  if (!user) return <Navigate to="/login" replace />;
  if (user.role === 'admin') return <Navigate to="/admin/dashboard" replace />;
  if (user.role === 'verifikator') return <Navigate to="/verifikator/dashboard" replace />;
  return <Navigate to="/pegawai/dashboard" replace />;
}

export default function App() {
  return (
    <BrowserRouter>
      <AuthProvider>
        <Routes>
          <Route path="/login" element={<Login />} />
          <Route path="/" element={<RoleRedirect />} />

          {/* Pegawai */}
          <Route element={<PrivateRoute allowedRole="pegawai" navItems={NAV_PEGAWAI} />}>
            <Route path="/pegawai/dashboard" element={<DashboardPegawai />} />
            {/* halaman lain pegawai ditambah di sini */}
          </Route>

          {/* Admin */}
          <Route element={<PrivateRoute allowedRole="admin" navItems={NAV_ADMIN} />}>
            <Route path="/admin/dashboard" element={<DashboardAdmin />} />
            {/* halaman lain admin ditambah di sini */}
          </Route>

          {/* Verifikator */}
          <Route element={<PrivateRoute allowedRole="verifikator" navItems={NAV_VERIFIKATOR} />}>
            <Route path="/verifikator/dashboard" element={<DashboardVerifikator />} />
            {/* halaman lain verifikator ditambah di sini */}
          </Route>

          {/* Fallback */}
          <Route path="*" element={<Navigate to="/" replace />} />
        </Routes>
      </AuthProvider>
    </BrowserRouter>
  );
}
