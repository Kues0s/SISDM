import { CheckCircle, Clock, AlertCircle, FileText, Eye, Upload, RotateCcw } from 'lucide-react';
import './DashboardPegawai.css';

const statusConfig = {
  valid: { color: 'valid', label: 'Valid' },
  perlu_perbaikan: { color: 'danger', label: 'Perlu Perbaikan' },
  menunggu: { color: 'waiting', label: 'Menunggu' },
};

const berkasList = [
  {
    id: 1,
    nama: 'Surat Keputusan (SK) Pangkat Terakhir',
    format: 'Format PDF',
    ukuran: '2.1 MB',
    tanggal: '10 Agu 2026',
    status: 'valid',
    catatan: null,
  },
  {
    id: 2,
    nama: 'Surat Keputusan (SK) KGB Terakhir',
    format: 'Format PDF',
    ukuran: '1.8 MB',
    tanggal: '10 Agu 2026',
    status: 'valid',
    catatan: null,
  },
  {
    id: 3,
    nama: 'Penilaian Kinerja / SKP 2 Tahun Terakhir',
    format: 'Format PDF',
    ukuran: '—',
    tanggal: '—',
    status: 'perlu_perbaikan',
    catatan: 'Catatan Verifikator Kepegawaian: Mohon upload ulang berkas Penilaian Kinerja (SKP) dengan tanda tangan basah atasan langsung',
    labelDitolak: true,
  },
  {
    id: 4,
    nama: 'Surat Pernyataan Melaksanakan Tugas (SPMT)',
    format: 'Format PDF',
    ukuran: '1.2 MB',
    tanggal: '10 Agu 2026',
    status: 'valid',
    catatan: null,
  },
];

export default function DashboardPegawai() {
  return (
    <div className="dashboard-pegawai">
      {/* Welcome Banner */}
      <div className="welcome-banner">
        <div className="welcome-text">
          <h1>Selamat Datang, Muhammad Tarmizi!</h1>
          <p>Sistem Informasi Kepegawaian &amp; Kenaikan Gaji Berkala BNNP Kalsel</p>
        </div>
        <div className="welcome-icon">
          <FileText size={64} color="rgba(255,255,255,0.3)" />
        </div>
      </div>

      {/* Notifikasi KGB */}
      <div className="notif-card notif-warning">
        <div className="notif-left">
          <AlertCircle size={20} />
          <div>
            <div className="notif-title">
              <span className="badge-notif">Periode Notifikasi KGB (H-3 Bulan)</span>
              <span className="notif-tmt">TMT: 12 Oktober 2026</span>
            </div>
            <p className="notif-desc">
              Pemberitahuan: Anda memasuki periode H-3 bulan jatuh tempo KGB. Persiapkan dan ajukan berkas persyaratan sekarang.
            </p>
            <p className="notif-sub">Sistem mendeteksi masa kerja telah memenuhi syarat 2 tahun berkala sejak TMT KGB terakhir.</p>
          </div>
        </div>
        <button className="btn-ajukan">▶ Ajukan KGB Sekarang</button>
      </div>

      {/* Stats Row */}
      <div className="stats-row">
        <div className="stat-card">
          <div className="stat-top">
            <span className="stat-badge badge-blue">PNS Aktif</span>
          </div>
          <p className="stat-label">Status Kepegawaian</p>
          <h2 className="stat-value">Aktif</h2>
          <p className="stat-sub">Gol. II/b • Penata Muda Tk.I</p>
        </div>

        <div className="stat-card">
          <div className="stat-top">
            <span className="stat-badge badge-green">SYS-01 Otomatis</span>
          </div>
          <p className="stat-label">Jadwal Tempo KGB Berikutnya</p>
          <h2 className="stat-value value-navy">12 Dec 2026</h2>
          <p className="stat-sub">Tersisa 45 hari kerja</p>
        </div>

        <div className="stat-card stat-danger">
          <div className="stat-top">
            <span className="stat-badge badge-red">PEG-10</span>
          </div>
          <p className="stat-label">Status Pengajuan Terakhir</p>
          <h2 className="stat-value value-danger">Perlu Perbaikan</h2>
          <p className="stat-sub" style={{ color: 'var(--bnn-red)' }}>1 berkas ditolak verifikator</p>
        </div>
      </div>

      {/* Berkas & Panduan */}
      <div className="content-grid">
        {/* Daftar Berkas */}
        <div className="berkas-card">
          <div className="berkas-header">
            <div>
              <h3>Daftar Berkas &amp; Status Verifikasi Pengajuan KGB</h3>
              <p className="berkas-sub">Periode KGB: Desember 2026 • No. Tiket: #KGB-2026-0082</p>
            </div>
            <button className="btn-perbarui">↻ Perbarui Status</button>
          </div>

          <div className="berkas-list">
            {berkasList.map((berkas) => (
              <div key={berkas.id} className={`berkas-item ${berkas.status === 'perlu_perbaikan' ? 'berkas-item--danger' : ''}`}>
                {berkas.catatan && (
                  <div className="berkas-catatan">
                    <AlertCircle size={14} />
                    <span>{berkas.catatan}</span>
                    <button className="btn-upload-ulang">
                      <Upload size={13} /> Unggah Ulang Berkas
                    </button>
                  </div>
                )}
                <div className="berkas-row">
                  <div className="berkas-info">
                    <FileText size={18} color={berkas.status === 'perlu_perbaikan' ? '#ef4444' : '#3b82f6'} />
                    <div>
                      <p className="berkas-nama">
                        {berkas.nama}
                        {berkas.labelDitolak && <span className="tag-ditolak">Ditolak</span>}
                      </p>
                      {berkas.tanggal !== '—' && (
                        <p className="berkas-detail">{berkas.format} • Diunggah {berkas.tanggal} ({berkas.ukuran})</p>
                      )}
                    </div>
                  </div>
                  <div className="berkas-actions">
                    {berkas.status === 'valid' && (
                      <>
                        <span className="tag-valid">✔ Valid</span>
                        <button className="btn-icon-action"><Eye size={15} /></button>
                      </>
                    )}
                    {berkas.status === 'perlu_perbaikan' && (
                      <>
                        <span className="tag-perbaikan">⚠ Perlu Perbaikan</span>
                        <button className="btn-ganti"><RotateCcw size={13} /> Ganti</button>
                      </>
                    )}
                  </div>
                </div>
              </div>
            ))}
          </div>
        </div>

        {/* Panduan */}
        <div className="panduan-card">
          <h3>Panduan &amp; Persyaratan KGB</h3>
          <p className="panduan-sub">Alur pengajuan KGB diverifikasi langsung oleh Verifikator Kepegawaian Subbagian Renmin BNNP Kalsel tanpa approval berjenjang</p>

          <div className="dokumen-wajib">
            <p className="dw-title"><strong>Dokumen Wajib:</strong></p>
            <ul>
              <li>✓ FC SK Pangkat Terakhir</li>
              <li>✓ FC SK KGB Terakhir</li>
              <li>✓ Penilaian Prestasi Kerja (SKP min. Baik)</li>
              <li>✓ SPMT yang Masih Berlaku</li>
            </ul>
          </div>

          <div className="kalender-kgb">
            <div className="kal-header">
              <span>Oktober 2024</span>
              <span className="badge-bulan-kgb">Bulan KGB</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
