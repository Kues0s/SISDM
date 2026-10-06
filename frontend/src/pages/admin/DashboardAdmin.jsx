import { Users, Bell, CheckCircle, Activity, Filter, Download, ChevronRight } from 'lucide-react';
import './DashboardAdmin.css';

const pegawaiData = [
  { initials: 'AR', nama: 'Ahmad Rifai, S.Sos', nip: 'NIP: 198652220201004 • II/c', unit: 'Bagian Umum - Subag Kepegawaian', kgbTerakhir: '01 Nov 2022', kgbBerikutnya: '01 Nov 2028', status: 'jatuh-tempo', statusLabel: 'Jatuh Tempo (+1 Bln)' },
  { initials: 'BW', nama: 'Budi Wibowo, S.H.', nip: 'NIP: 198503820150313002 • III/c', unit: 'Bidang Pemberantasan', kgbTerakhir: '01 Des 2022', kgbBerikutnya: '01 Des 2026', status: 'jatuh-tempo', statusLabel: 'Jatuh Tempo (+2 Bln)' },
  { initials: 'CW', nama: 'Citra Wahyuni, S.Psi', nip: 'NIP: 198802620142014001 • III/a', unit: 'Bidang Rehabilitasi', kgbTerakhir: '01 Jan 2023', kgbBerikutnya: '01 Jan 2027', status: 'peringatan', statusLabel: 'Peringatan (3 Bln)' },
  { initials: 'DS', nama: 'Dedi Saputra, M.Si', nip: 'NIP: 197501220200031000 • IV/a', unit: 'Bidang Pencegahan & Dayamas', kgbTerakhir: '01 Okt 2024', kgbBerikutnya: '01 Okt 2028', status: 'selesai', statusLabel: 'Baru Selesai (SK Terbit)' },
];

const unitData = [
  { nama: 'Bagian Umum', jumlah: 42, color: '#1D5CB0' },
  { nama: 'Bidang Pemberantasan', jumlah: 38, color: '#4E9BEB' },
  { nama: 'Bidang Pencegahan & Dayamas', jumlah: 35, color: '#F0BC43' },
  { nama: 'Bidang Rehabilitasi', jumlah: 39, color: '#10b981' },
];

const logAktivitas = [
  { icon: '📄', text: 'Update SK KGB Terakhir Pegawai', sub: 'Ahmad Rifai • Oleh Siti Aminah (09:45 W.T.A)' },
  { icon: '🔔', text: 'Pengingat Otomatis KGB SYS-02 Terkirim', sub: '14 Pegawai • Sistem Terjadwal (08:00 W.T.A)' },
  { icon: '👤', text: 'Penambahan Data Pegawai Baru', sub: 'NIP: 130105 • Oleh Siti Aminah (kemarin)' },
];

export default function DashboardAdmin() {
  return (
    <div className="dashboard-admin">
      <h1 className="page-title">Dashboard Admin Kepegawaian</h1>

      {/* Stats */}
      <div className="admin-stats-row">
        <div className="admin-stat-card">
          <div className="asc-left">
            <p className="asc-label">TOTAL PEGAWAI AKTIF</p>
            <h2 className="asc-value">154</h2>
            <p className="asc-sub"><span className="asc-sub-badge">128 PNS</span> + <span className="asc-sub-badge">26 PPPK</span></p>
          </div>
          <div className="asc-icon blue"><Users size={28} /></div>
        </div>
        <div className="admin-stat-card">
          <div className="asc-left">
            <p className="asc-label">JATUH TEMPO KGB (3 Bl. %)</p>
            <h2 className="asc-value value-red">14</h2>
            <p className="asc-sub" style={{color:'#dc2626'}}>SYS-02 Pengingat Otomatis</p>
          </div>
          <div className="asc-icon red"><Bell size={28} /></div>
        </div>
        <div className="admin-stat-card">
          <div className="asc-left">
            <p className="asc-label">KGB SELESAI DIPROSES</p>
            <h2 className="asc-value value-green">38</h2>
            <p className="asc-sub">Tahun Anggaran 2026</p>
          </div>
          <div className="asc-icon green"><CheckCircle size={28} /></div>
        </div>
        <div className="admin-stat-card">
          <div className="asc-left">
            <p className="asc-label">LOG AKTIVITAS HARI INI</p>
            <h2 className="asc-value">128</h2>
            <p className="asc-sub">ADM-II Audit Trail Terverifikasi</p>
          </div>
          <div className="asc-icon navy"><Activity size={28} /></div>
        </div>
      </div>

      {/* Main Grid */}
      <div className="admin-main-grid">
        {/* Tabel Monitoring */}
        <div className="admin-table-card">
          <div className="table-card-header">
            <div>
              <h3>Monitoring Jatuh Tempo KGB &amp; Rekapitulasi Pegawai</h3>
              <p className="table-card-sub">Perhitungan otomatis "TMT" KGB 2 tahun berkala (SYS-01 &amp; SYS-02)</p>
            </div>
            <div className="table-actions">
              <button className="btn-filter"><Filter size={14} /> Filter</button>
              <button className="btn-ekspor"><Download size={14} /> Ekspor Rekap</button>
            </div>
          </div>

          <table className="admin-table">
            <thead>
              <tr>
                <th>PEGAWAI &amp; NIP</th>
                <th>UNIT KERJA</th>
                <th>KGB TERAKHIR / TMT BERIKUTNYA</th>
                <th>STATUS REMINDER</th>
                <th>AKSI</th>
              </tr>
            </thead>
            <tbody>
              {pegawaiData.map((p) => (
                <tr key={p.nip}>
                  <td>
                    <div className="pegawai-cell">
                      <div className="pegawai-avatar">{p.initials}</div>
                      <div>
                        <p className="pegawai-nama">{p.nama}</p>
                        <p className="pegawai-nip">{p.nip}</p>
                      </div>
                    </div>
                  </td>
                  <td><span className="unit-text">{p.unit}</span></td>
                  <td>
                    <p className="tmt-lama">{p.kgbTerakhir}</p>
                    <p className={`tmt-baru ${p.status === 'jatuh-tempo' ? 'tmt-red' : p.status === 'peringatan' ? 'tmt-blue' : 'tmt-gray'}`}>
                      📅 {p.kgbBerikutnya}
                    </p>
                  </td>
                  <td>
                    <span className={`status-badge status-${p.status}`}>{p.statusLabel}</span>
                  </td>
                  <td>
                    <button className="btn-chevron"><ChevronRight size={16} /></button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        {/* Right Side */}
        <div className="admin-right-col">
          {/* Distribusi Unit */}
          <div className="right-card">
            <div className="right-card-header">
              <h3>Distribusi Unit Kerja</h3>
              <span className="badge-adm">ADM-03</span>
            </div>
            <div className="unit-list">
              {unitData.map((u) => (
                <div key={u.nama} className="unit-item">
                  <div className="unit-dot" style={{ background: u.color }} />
                  <span className="unit-nama">{u.nama}</span>
                  <span className="unit-jumlah">{u.jumlah} Pegawai</span>
                </div>
              ))}
            </div>
          </div>

          {/* Log Aktivitas */}
          <div className="right-card">
            <h3>Log Aktivitas Terbaru</h3>
            <div className="log-list">
              {logAktivitas.map((log, i) => (
                <div key={i} className="log-item">
                  <span className="log-icon">{log.icon}</span>
                  <div>
                    <p className="log-text">{log.text}</p>
                    <p className="log-sub">{log.sub}</p>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
