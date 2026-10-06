import { Outlet, NavLink, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { Bell, Settings, LogOut } from 'lucide-react';
import './MainLayout.css';

export default function MainLayout({ navItems }) {
  const { user, logout } = useAuth();
  const navigate = useNavigate();

  const handleLogout = () => {
    logout();
    navigate('/login');
  };

  const initials = user?.name
    ? user.name.split(' ').slice(0, 2).map(n => n[0]).join('').toUpperCase()
    : '?';

  return (
    <div className="layout-container">
      {/* Sidebar */}
      <aside className="sidebar">
        <div className="sidebar-brand">
          <img src="/logo-bnn.png" alt="Logo SI-SDM" className="sidebar-logo"
            onError={(e) => { e.target.style.display = 'none'; e.target.nextSibling.style.display = 'flex'; }}
          />
          <div className="sidebar-logo-fallback">BNN</div>
          <div className="brand-info">
            <span className="brand-title">SI-SDM</span>
            <span className="brand-sub">BNNP Kalsel</span>
          </div>
        </div>

        <nav className="sidebar-nav">
          {navItems.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              className={({ isActive }) => `nav-item${isActive ? ' active' : ''}`}
              end={item.end}
            >
              <item.icon size={20} />
              <span>{item.label}</span>
              {item.badge && <span className="nav-badge">{item.badge}</span>}
            </NavLink>
          ))}
        </nav>

        <div className="sidebar-footer">
          <button onClick={handleLogout} className="logout-btn">
            <LogOut size={18} />
            <span>Keluar</span>
          </button>
        </div>
      </aside>

      {/* Main Content */}
      <div className="main-wrapper">
        <header className="topbar">
          <div className="topbar-role">{user?.role === 'admin' ? 'Admin Kepegawaian' : user?.role === 'verifikator' ? 'Verifikator' : 'Pegawai'}</div>
          <div className="topbar-right">
            <button className="icon-btn" title="Notifikasi"><Bell size={20} /></button>
            <button className="icon-btn" title="Pengaturan"><Settings size={20} /></button>
            <div className="user-profile">
              <div className="avatar-circle">{initials}</div>
              <div className="user-info">
                <span className="user-name">{user?.name || 'Pengguna'}</span>
                <span className="user-nip">{user?.nip || ''} • {user?.unit || ''}</span>
              </div>
            </div>
          </div>
        </header>

        <main className="content-area">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
