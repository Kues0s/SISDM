import React from 'react';

export default function Dashboard() {
  return (
    <div>
      <h1 style={{fontSize: '24px', marginBottom: '24px'}}>Ringkasan Pengajuan</h1>
      
      <div style={{display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', gap: '24px'}}>
        <div className="card">
          <h3 style={{color: 'var(--text-muted)', fontSize: '14px', marginBottom: '8px'}}>Status Pengajuan Anda</h3>
          <div style={{fontSize: '28px', fontWeight: '700', color: 'var(--primary-600)'}}>Belum Ada</div>
          <p style={{fontSize: '13px', color: 'var(--text-muted)', marginTop: '8px'}}>Silakan buat draf baru untuk periode tahun ini.</p>
        </div>
        
        <div className="card">
          <h3 style={{color: 'var(--text-muted)', fontSize: '14px', marginBottom: '8px'}}>Estimasi TMT KGB Berikutnya</h3>
          <div style={{fontSize: '28px', fontWeight: '700', color: 'var(--text-heading)'}}>-</div>
          <p style={{fontSize: '13px', color: 'var(--text-muted)', marginTop: '8px'}}>TMT KGB terakhir belum diatur di sistem.</p>
        </div>
      </div>
    </div>
  );
}
