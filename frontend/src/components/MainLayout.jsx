import { useEffect, useState } from 'react';
import { Outlet, NavLink, useNavigate } from 'react-router-dom';
import { Bell, Settings, LogOut, Menu } from 'lucide-react';
import { useAuth } from '../context/AuthContext';
import { TopbarSlotContext } from './dashboard/topbarContext';
import { cx, getInitials } from './dashboard/utils';

const ROLE_LABEL = { admin: 'Admin Kepegawaian', verifikator: 'Verifikator Kepegawaian', pegawai: 'Pegawai' };

// Di bawah 900px sidebar menjadi drawer.
const iconBtn =
  'flex size-9.5 items-center justify-center rounded-lg border border-line bg-transparent text-muted transition-colors hover:border-royal hover:bg-surface hover:text-royal';

export default function MainLayout({ navItems }) {
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const [titleSlot, setTitleSlot] = useState(null);
  const [menuOpen, setMenuOpen] = useState(false);

  useEffect(() => {
    if (!menuOpen) return undefined;
    const tutup = (e) => { if (e.key === 'Escape') setMenuOpen(false); };
    document.addEventListener('keydown', tutup);
    return () => document.removeEventListener('keydown', tutup);
  }, [menuOpen]);

  const handleLogout = async () => {
    await logout();
    navigate('/login', { replace: true });
  };

  return (
    <div className="flex h-screen overflow-hidden bg-canvas">
      {/* Sidebar */}
      <aside
        id="sidebar-nav"
        className={cx(
          'flex w-50 shrink-0 flex-col bg-navy text-white',
          'max-[899px]:fixed max-[899px]:inset-y-0 max-[899px]:left-0 max-[899px]:z-50 max-[899px]:transition-transform motion-reduce:transition-none',
          menuOpen ? 'max-[899px]:translate-x-0 max-[899px]:shadow-[4px_0_24px_rgba(8,26,71,0.35)]' : 'max-[899px]:-translate-x-full',
        )}
      >
        <div className="flex h-16 items-center gap-2.5 border-b border-white/7 px-4">
          <img
            src="/logo.png" alt="Logo SI-SDM" className="size-9.5 shrink-0 rounded-full object-contain"
            onError={(e) => { e.target.style.display = 'none'; e.target.nextSibling.style.display = 'flex'; }}
          />
          <div className="hidden size-9.5 shrink-0 items-center justify-center rounded-full bg-royal text-xs font-extrabold">BNN</div>
          <div className="flex flex-col leading-tight">
            <span className="text-base font-bold text-white">SI-SDM</span>
            <span className="text-[11px] text-white/55">BNNP Kalsel</span>
          </div>
        </div>

        <nav className="flex flex-1 flex-col gap-1 overflow-y-auto px-2.5 py-3">
          {navItems.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.end}
              onClick={() => setMenuOpen(false)}
              className={({ isActive }) => cx(
                'relative flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-[13.5px] font-medium transition-colors',
                isActive ? 'bg-royal font-semibold text-white' : 'text-white/65 hover:bg-white/7 hover:text-white/95',
              )}
            >
              <item.icon size={20} aria-hidden="true" />
              <span>{item.label}</span>
              {item.badge && <span className="ml-auto rounded-full bg-danger px-1.5 text-[11px] leading-relaxed font-bold text-white">{item.badge}</span>}
            </NavLink>
          ))}
        </nav>

        <div className="border-t border-white/7 px-2.5 py-3">
          <button
            type="button"
            onClick={handleLogout}
            data-testid="logout"
            className="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-[13.5px] font-medium text-red-300 transition-colors hover:bg-red-500/12 hover:text-red-400"
          >
            <LogOut size={18} aria-hidden="true" />
            <span>Keluar</span>
          </button>
        </div>
      </aside>

      {menuOpen && (
        <div className="fixed inset-0 z-40 bg-navy/45 min-[900px]:hidden" onClick={() => setMenuOpen(false)} aria-hidden="true" />
      )}

      {/* Konten */}
      <div className="flex min-w-0 flex-1 flex-col overflow-hidden">
        <header className="flex h-16 shrink-0 items-center justify-between border-b border-[#e8edf2] bg-white px-7 max-[899px]:px-3.5">
          <button
            type="button"
            className={cx(iconBtn, 'mr-3 shrink-0 min-[900px]:hidden')}
            aria-label="Buka menu navigasi"
            aria-expanded={menuOpen}
            aria-controls="sidebar-nav"
            data-testid="menu-toggle"
            onClick={() => setMenuOpen((v) => !v)}
          >
            <Menu size={20} />
          </button>
          <div className="min-w-0 flex-1" ref={setTitleSlot} />
          <div className="flex items-center gap-2">
            <button type="button" className={iconBtn} title="Notifikasi" aria-label="Notifikasi"><Bell size={20} /></button>
            <button type="button" className={iconBtn} title="Pengaturan" aria-label="Pengaturan"><Settings size={20} /></button>
            <div className="ml-1 flex items-center gap-2.5 rounded-xl px-2.5 py-1.5">
              <div className="flex size-9 shrink-0 items-center justify-center rounded-full bg-sky text-[13px] font-bold text-white">
                {getInitials(user?.name)}
              </div>
              <div className="flex flex-col leading-snug max-[899px]:hidden">
                <span className="text-[13.5px] font-semibold text-navy">{user?.name || 'Pengguna'}</span>
                <span className="text-[11px] text-slate-400">{ROLE_LABEL[user?.role] ?? ''}</span>
              </div>
            </div>
          </div>
        </header>

        <main className="flex-1 overflow-y-auto px-8 py-7 max-[899px]:px-3.5 max-[899px]:py-4">
          <TopbarSlotContext.Provider value={titleSlot}>
            <Outlet />
          </TopbarSlotContext.Provider>
        </main>
      </div>
    </div>
  );
}
