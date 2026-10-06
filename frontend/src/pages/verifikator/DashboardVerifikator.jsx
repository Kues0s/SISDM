import { ClipboardList, CheckCircle, XCircle, AlertTriangle, ExternalLink } from 'lucide-react';
import './DashboardVerifikator.css';

const aktivitas = [
  { nama: 'KGB Rahmat Hidayat', status: 'disetujui', keterangan: 'MS', waktu: '10 menit lalu', tiket: '#KGB-2026-0079' },
  { nama: 'UKP Nurul Qomariyah', status: 'dikembalikan', keterangan: 'SKP belum TTD', waktu: '26 menit lalu', tiket: '#MDP-2026-0314' },
  { nama: 'KGB Sri Wahyuni', status: 'masuk', keterangan: 'antrean baru', waktu: '42 menit lalu', tiket: '#KGB-2026-6880' },
];

const deadlines = [
  { label: 'KGB — TMT 1 Nov 2026', sisa: 'Sisa 3 Hari', sisaDays: 3, progress: 88, terverif: 22, total: 25 },
  { label: 'KGB — TMT 1 Des 2026', sisa: 'Sisa 18 Hari', sisaDays: 18, progress: 45, terverif: 18, total: 40 },
  { label: 'UKP — Periode Apr 2027', sisa: 'Sisa 52 Hari', sisaDays: 52, progress: 25, terverif: 4, total: 16 },
];

export default function DashboardVerifikator() {
  return (
    <div className="dashboard-verifikator">
      <div className="verif-page-header">
        <h1>Dashboard Verifikator</h1>
        <p>Monitoring status pengajuan dan validasi berkas ASN</p>
      </div>

      {/* Stats */}
      <div className="verif-stats-row">
        <div className="verif-stat-card">
          <div className="verif-stat-icon"><ClipboardList size={26} /></div>
          <div>
            <p className="verif-stat-label">ANTREAN BARU</p>
            <h2 className="verif-stat-value">24</h2>
          </div>
          <span className="verif-badge badge-blue">Butuh Verifikasi</span>
        </div>
        <div className="verif-stat-card">
          <div className="verif-stat-icon orange"><AlertTriangle size={26} /></div>
          <div>
            <p className="verif-stat-label">PERLU PERBAIKAN</p>
            <h2 className="verif-stat-value">8</h2>
          </div>
          <span className="verif-badge badge-orange">Dikembalikan</span>
        </div>
        <div className="verif-stat-card">
          <div className="verif-stat-icon green"><CheckCircle size={26} /></div>
          <div>
            <p className="verif-stat-label">DISETUJUI (MS)</p>
            <h2 className="verif-stat-value">48</h2>
          </div>
          <span className="verif-badge badge-green">Memenuhi Syarat</span>
        </div>
        <div className="verif-stat-card">
          <div className="verif-stat-icon red"><XCircle size={26} /></div>
          <div>
            <p className="verif-stat-label">DITOLAK (TMS)</p>
            <h2 className="verif-stat-value">3</h2>
          </div>
          <span className="verif-badge badge-red">Tidak Memenuhi</span>
        </div>
      </div>

      {/* Content Grid */}
      <div className="verif-content-grid">
        <div className="verif-left-col">
          {/* Ringkasan Pengajuan Aktif */}
          <div className="verif-card">
            <h3>Ringkasan Pengajuan Aktif</h3>
            <p className="verif-card-sub">Dilakukan per jenis pengajuan yang masuk ke sistem</p>
            <div className="ringkasan-grid">
              <div className="ringkasan-item">
                <div className="ringkasan-header">
                  <div className="ri-icon blue"><ClipboardList size={18} /></div>
                  <div>
                    <p className="ri-title">Kenaikan Gaji Berkala (KGB)</p>
                    <p className="ri-sub">Berkas berkala berjenjang</p>
                  </div>
                </div>
                <div className="ri-stats">
                  <div className="ri-stat-row"><span>Antrean baru</span><span className="ri-num">18</span></div>
                  <div className="ri-stat-row"><span>Perlu perbaikan</span><span className="ri-num orange">6</span></div>
                  <div className="ri-stat-row"><span>Disetujui bulan ini</span><span className="ri-num green">42</span></div>
                </div>
              </div>
              <div className="ringkasan-item">
                <div className="ringkasan-header">
                  <div className="ri-icon navy"><CheckCircle size={18} /></div>
                  <div>
                    <p className="ri-title">Kenaikan Pangkat (UKP)</p>
                    <p className="ri-sub">Luar berkala dengan penilaian ASN</p>
                  </div>
                </div>
                <div className="ri-stats">
                  <div className="ri-stat-row"><span>Antrean baru</span><span className="ri-num">6</span></div>
                  <div className="ri-stat-row"><span>Perlu perbaikan</span><span className="ri-num orange">2</span></div>
                  <div className="ri-stat-row"><span>Disetujui bulan ini</span><span className="ri-num green">6</span></div>
                </div>
              </div>
            </div>
          </div>

          {/* Aktivitas */}
          <div className="verif-card">
            <div className="verif-card-header">
              <h3>Aktivitas Verifikasi Terbaru</h3>
              <a href="#" className="lihat-semua">Lihat Semua Log →</a>
            </div>
            <p className="verif-card-sub">Catatan riwayat verifikasi dari tiap usulan pegawai</p>
            <div className="aktivitas-list">
              {aktivitas.map((a, i) => (
                <div key={i} className="aktivitas-item">
                  <div className={`akt-dot ${a.status === 'disetujui' ? 'dot-green' : a.status === 'dikembalikan' ? 'dot-orange' : 'dot-blue'}`} />
                  <div>
                    <p className="akt-text">
                      <strong>{a.nama}</strong>{' '}
                      <span className={`akt-status ${a.status === 'disetujui' ? 'text-green' : a.status === 'dikembalikan' ? 'text-orange' : 'text-blue'}`}>
                        {a.status}
                      </span>
                      {a.status !== 'masuk' && ` — ${a.keterangan}`}
                    </p>
                    <p className="akt-sub">{a.waktu} • {a.tiket}</p>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>

        {/* Monitoring Deadline */}
        <div className="verif-card verif-deadline-card">
          <h3>Monitoring Deadline</h3>
          <p className="verif-card-sub">Target penyelesaian SK &amp; Surat Berkas</p>
          <div className="deadline-list">
            {deadlines.map((d, i) => (
              <div key={i} className="deadline-item">
                <div className="deadline-header">
                  <span className="deadline-label">{d.label}</span>
                  <span className={`deadline-sisa ${d.sisaDays <= 7 ? 'sisa-red' : d.sisaDays <= 20 ? 'sisa-blue' : 'sisa-gray'}`}>{d.sisa}</span>
                </div>
                <div className="progress-bar-bg">
                  <div
                    className={`progress-bar-fill ${d.sisaDays <= 7 ? 'fill-red' : 'fill-blue'}`}
                    style={{ width: `${d.progress}%` }}
                  />
                </div>
                <div className="deadline-count">
                  <span>{d.terverif}/{d.total} berkas</span>
                  <span className="deadline-pct">{d.progress}%</span>
                </div>
              </div>
            ))}
          </div>
          <button className="btn-jadwal">
            <ExternalLink size={14} /> Buka Jadwal Sidang Tim Penilai
          </button>
        </div>
      </div>
    </div>
  );
}
