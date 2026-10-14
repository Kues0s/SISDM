import { useState } from 'react';
import { useParams } from 'react-router-dom';
import { AlertCircle, ArrowLeft, Check, CheckCircle2, Eye, FileText, Play, Send, X } from 'lucide-react';
import api, { API, getErrorMessage } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { formatTanggal, formatWaktu, LABEL_STATUS_PENGAJUAN } from '../../lib/format';
import { LABEL_KEPUTUSAN, STATUS_TONE, formatRupiah } from '../../lib/pengajuan';
import {
  PageHeader, Panel, Button, StatusBadge, AlertBanner, ActivityList, EmptyState, PageLoading, PageError, PersonCell, buttonClass, cx,
} from '../../components/dashboard';

const PILIHAN_KEPUTUSAN = [
  { value: 'disetujui', label: 'Memenuhi Syarat (Setuju)', tag: 'SETUJU', tone: 'green', perluCatatan: false },
  { value: 'perlu_perbaikan', label: 'Perlu Perbaikan', tag: 'REVISI', tone: 'orange', perluCatatan: true },
  { value: 'ditolak', label: 'Tidak Memenuhi Syarat (Tolak)', tag: 'TOLAK', tone: 'red', perluCatatan: true },
];

function tampilanBerkas(berkas) {
  if (!berkas) return { tone: 'gray', label: 'Belum Diunggah' };
  if (berkas.status_verifikasi === 'valid') return { tone: 'green', label: 'Valid' };
  if (berkas.status_verifikasi === 'revisi') return { tone: 'orange', label: 'Perlu Revisi' };
  return { tone: 'blue', label: 'Menunggu Verifikasi' };
}

/** Satu berkas: pratinjau + tombol Valid / Revisi (revisi wajib bercatatan). */
function BarisBerkas({ item, bisaNilai, sibuk, onNilai }) {
  const berkas = item.berkas_terkini;
  const t = tampilanBerkas(berkas);
  const [revisi, setRevisi] = useState(false);
  const [catatan, setCatatan] = useState('');

  const kirimRevisi = async () => {
    const ok = await onNilai(berkas, 'revisi', catatan.trim());
    if (ok) { setRevisi(false); setCatatan(''); }
  };

  return (
    <li className="flex flex-col gap-2 border-b border-surface py-4 last:border-0">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex min-w-0 gap-3">
          <FileText size={20} className="mt-0.5 shrink-0 text-royal" aria-hidden="true" />
          <div>
            <p className="text-sm text-navy">
              <strong className="font-semibold">{item.nama_persyaratan}</strong>
              {item.wajib ? <span className="ml-1 text-xs font-semibold text-bad">*Wajib</span> : <span className="ml-1 text-xs text-muted">(opsional)</span>}
            </p>
            {berkas
              ? <p className="mt-0.5 text-xs text-muted">Versi {berkas.nomer_versi} • Diunggah {formatWaktu(berkas.diunggah_pada)}</p>
              : <p className="mt-0.5 text-xs text-muted">Pegawai belum mengunggah berkas ini.</p>}
            {berkas?.catatan && <p className="mt-0.5 text-xs text-muted">Catatan: {berkas.catatan}</p>}
          </div>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <StatusBadge tone={t.tone}>{t.label}</StatusBadge>
          {berkas && (
            <a
              className={buttonClass('ghost')} href={`${API}/berkas/${berkas.id_detail_berkas}/download`}
              target="_blank" rel="noreferrer" aria-label={`Lihat berkas ${item.nama_persyaratan}`}
            >
              <Eye size={15} aria-hidden="true" /> Lihat
            </a>
          )}
          {berkas && bisaNilai && (
            <>
              <Button variant="ghost" icon={Check} disabled={sibuk} onClick={() => onNilai(berkas, 'valid', null)}>Valid</Button>
              <Button variant="ghost" icon={X} disabled={sibuk} onClick={() => setRevisi((v) => !v)} aria-expanded={revisi}>Revisi</Button>
            </>
          )}
        </div>
      </div>
      {revisi && (
        <div className="flex flex-wrap items-end gap-2 pl-8">
          <label className="flex min-w-60 flex-1 flex-col gap-1 text-xs font-medium text-muted">
            Alasan revisi (wajib)
            <input
              value={catatan} onChange={(e) => setCatatan(e.target.value)} maxLength={255}
              className="rounded-md border border-line bg-white px-3 py-2 text-[13px] text-ink focus-visible:outline-2 focus-visible:outline-sky"
            />
          </label>
          <Button variant="danger" disabled={!catatan.trim() || sibuk} onClick={kirimRevisi}>Tandai Revisi</Button>
        </div>
      )}
    </li>
  );
}

export default function DetailVerifikasi() {
  const { id } = useParams();
  const detail = useApiData(`${API}/pengajuan/${id}`);
  const timeline = useApiData(`${API}/pengajuan/${id}/timeline`);
  const [galat, setGalat] = useState('');
  const [info, setInfo] = useState('');
  const [sibuk, setSibuk] = useState(false);
  const [keputusan, setKeputusan] = useState('');
  const [catatan, setCatatan] = useState('');

  const p = detail.data?.data;
  const aksi = p?.allowed_actions ?? [];
  const bisaMulai = aksi.includes('mulai_verifikasi');
  const bisaNilai = aksi.includes('verifikasi_berkas');
  const bisaPutus = aksi.includes('buat_keputusan');
  const items = [...(p?.persyaratan_pengajuan ?? [])].sort((a, b) => a.urutan - b.urutan);

  // Syarat persetujuan mengikuti aturan backend, ditampilkan agar verifikator tahu apa yang kurang.
  const wajibBelumValid = items.filter((i) => i.wajib && i.berkas_terkini?.status_verifikasi !== 'valid');
  const belumDiperiksa = items.filter((i) => i.berkas_terkini?.status_verifikasi === 'menunggu_verifikasi');
  const gajiKosong = !(p?.detail_kgb?.gaji_pokok_lama > 0);
  const siapSetuju = wajibBelumValid.length === 0 && belumDiperiksa.length === 0 && !gajiKosong;
  const pilihan = PILIHAN_KEPUTUSAN.find((o) => o.value === keputusan);
  const catatanKurang = Boolean(pilihan?.perluCatatan) && !catatan.trim();
  const tidakBisaSimpan = !pilihan || catatanKurang || (keputusan === 'disetujui' && !siapSetuju) || sibuk;

  const segarkan = (pesan) => {
    setInfo(pesan);
    detail.reload();
    timeline.reload();
  };

  const jalankan = async (fn, gagal) => {
    setSibuk(true);
    setGalat('');
    setInfo('');
    try {
      await fn();
      return true;
    } catch (err) {
      setGalat(getErrorMessage(err, gagal));
      return false;
    } finally {
      setSibuk(false);
    }
  };

  const mulai = async () => {
    if (await jalankan(() => api.post(`${API}/verifikasi/pengajuan/${id}/mulai`), 'Verifikasi gagal dimulai.')) {
      segarkan('Verifikasi dimulai. Silakan periksa setiap berkas.');
    }
  };

  const nilaiBerkas = async (berkas, status, catatanBerkas) => {
    const ok = await jalankan(
      () => api.patch(`${API}/verifikasi/berkas/${berkas.id_detail_berkas}`, { status_verifikasi: status, catatan: catatanBerkas }),
      'Penilaian berkas gagal disimpan.',
    );
    if (ok) segarkan(status === 'valid' ? 'Berkas ditandai valid.' : 'Berkas ditandai perlu revisi.');
    return ok;
  };

  const simpanKeputusan = async () => {
    const final = keputusan !== 'perlu_perbaikan';
    if (final && !window.confirm(`Keputusan "${pilihan.label}" bersifat final dan tidak dapat diubah. Lanjutkan?`)) return;
    const ok = await jalankan(
      () => api.post(`${API}/verifikasi/pengajuan/${id}/keputusan`, { keputusan, catatan: catatan.trim() || null }),
      'Keputusan gagal disimpan.',
    );
    if (ok) {
      setKeputusan('');
      setCatatan('');
      segarkan('Keputusan verifikasi berhasil disimpan.');
    }
  };

  const riwayat = (timeline.data?.data ?? []).map((e, i) => ({
    id: i,
    tone: e.tipe === 'approval_log' ? (e.keputusan === 'disetujui' ? 'green' : e.keputusan === 'ditolak' ? 'red' : 'orange') : 'blue',
    title: e.tipe === 'approval_log' ? (LABEL_KEPUTUSAN[e.keputusan] ?? e.keputusan) : e.aktivitas,
    meta: [formatWaktu(e.waktu), e.catatan].filter(Boolean).join(' • '),
  }));

  return (
    <div className="flex min-w-0 flex-col gap-6">
      <PageHeader title={p ? `Verifikasi Pengajuan #${p.id_pengajuan}` : 'Verifikasi Pengajuan'} subtitle="Periksa berkas dan tentukan keputusan" />
      <div><Button variant="ghost" to="/verifikator/antrean" icon={ArrowLeft}>Kembali ke antrean</Button></div>

      {detail.loading && <PageLoading />}
      {detail.error && <PageError message={detail.error} onRetry={detail.reload} />}

      {p && (
        <>
          {galat && <AlertBanner tone="red" icon={AlertCircle} badge="Gagal" title={galat} />}
          {info && <AlertBanner tone="green" icon={CheckCircle2} title={info} />}

          <div className="grid grid-cols-[minmax(0,2fr)_minmax(280px,1fr)] items-start gap-6 max-[1100px]:grid-cols-1">
            <div className="flex min-w-0 flex-col gap-6">
              <Panel
                title="Detail Pengajuan"
                subtitle={`Periode ${p.periode_pengajuan?.nama_periode ?? '—'} • Diajukan ${formatTanggal(p.tanggal_pengajuan)}`}
                action={<StatusBadge tone={STATUS_TONE[p.status_pengajuan] ?? 'gray'} dot>{LABEL_STATUS_PENGAJUAN[p.status_pengajuan] ?? p.status_pengajuan}</StatusBadge>}
              >
                <PersonCell
                  name={p.pegawai?.nama_pegawai ?? `Pegawai #${p.id_pegawai}`}
                  meta={[p.pegawai?.nip && `NIP ${p.pegawai.nip}`, p.pegawai?.jabatan?.nama_jabatan, p.pegawai?.unit_kerja?.nama_unit].filter(Boolean).join(' • ')}
                />
                <dl className="mt-5 grid grid-cols-[repeat(auto-fit,minmax(170px,1fr))] gap-4 text-sm">
                  {[
                    ['Pangkat / Gol.', p.pegawai?.pangkat_golongan && `${p.pegawai.pangkat_golongan.nama_pangkat} (${p.pegawai.pangkat_golongan.golongan_ruang})`],
                    ['TMT KGB terakhir', formatTanggal(p.detail_kgb?.tmt_kgb_terakhir)],
                    ['Target TMT diajukan', formatTanggal(p.detail_kgb?.tmt_kgb_diajukan)],
                    ['Gaji pokok lama', formatRupiah(p.detail_kgb?.gaji_pokok_lama)],
                  ].map(([k, v]) => (
                    <div key={k}>
                      <dt className="text-xs text-muted">{k}</dt>
                      <dd className="mt-0.5 font-semibold text-navy">{v || '—'}</dd>
                    </div>
                  ))}
                </dl>
              </Panel>

              <Panel title="Daftar Berkas Pengajuan" subtitle={bisaNilai ? 'Periksa keabsahan setiap berkas, lalu tandai Valid atau Revisi.' : undefined}>
                {items.length === 0 ? <EmptyState>Belum ada persyaratan pada pengajuan ini.</EmptyState> : (
                  <ul className="flex flex-col">
                    {items.map((it) => (
                      <BarisBerkas key={it.id_item} item={it} bisaNilai={bisaNilai} sibuk={sibuk} onNilai={nilaiBerkas} />
                    ))}
                  </ul>
                )}
              </Panel>

              <Panel title="Riwayat Proses">
                {timeline.loading && <PageLoading />}
                {timeline.error && <PageError message={timeline.error} onRetry={timeline.reload} />}
                {!timeline.loading && !timeline.error && <ActivityList items={riwayat} empty="Belum ada riwayat proses." />}
              </Panel>
            </div>

            <div className="flex min-w-0 flex-col gap-6">
              {bisaMulai && (
                <Panel title="Mulai Verifikasi" subtitle="Pengajuan ini belum diperiksa. Mulai untuk membuka penilaian berkas.">
                  <Button icon={Play} onClick={mulai} disabled={sibuk}>{sibuk ? 'Memproses…' : 'Mulai Verifikasi'}</Button>
                </Panel>
              )}

              {bisaPutus && (
                <Panel title="Keputusan Verifikasi">
                  <fieldset className="flex flex-col gap-2">
                    <legend className="sr-only">Pilih keputusan</legend>
                    {PILIHAN_KEPUTUSAN.map((o) => (
                      <label
                        key={o.value}
                        className={cx(
                          'flex cursor-pointer items-center justify-between gap-3 rounded-lg border px-3.5 py-3 text-sm text-navy',
                          keputusan === o.value ? 'border-royal bg-royal-soft/50' : 'border-line',
                        )}
                      >
                        <span className="flex items-center gap-2.5">
                          <input type="radio" name="keputusan" value={o.value} checked={keputusan === o.value} onChange={() => setKeputusan(o.value)} className="accent-royal" />
                          {o.label}
                        </span>
                        <StatusBadge tone={o.tone}>{o.tag}</StatusBadge>
                      </label>
                    ))}
                  </fieldset>

                  <label className="mt-4 flex flex-col gap-1 text-xs font-medium text-muted">
                    Catatan verifikator{pilihan?.perluCatatan ? ' (wajib)' : ''}
                    <textarea
                      rows={3} maxLength={255} value={catatan} onChange={(e) => setCatatan(e.target.value)}
                      placeholder="Catatan untuk pegawai…"
                      className="rounded-md border border-line bg-white px-3 py-2.5 text-[13px] text-ink focus-visible:outline-2 focus-visible:outline-sky"
                    />
                  </label>

                  {keputusan === 'disetujui' && !siapSetuju && (
                    <ul className="mt-3 list-disc pl-5 text-xs text-bad">
                      {wajibBelumValid.length > 0 && <li>Berkas wajib belum valid: {wajibBelumValid.map((i) => i.nama_persyaratan).join(', ')}.</li>}
                      {belumDiperiksa.length > 0 && <li>Masih ada berkas yang belum diperiksa.</li>}
                      {gajiKosong && <li>Gaji pokok lama belum diisi pegawai.</li>}
                    </ul>
                  )}

                  <Button className="mt-4 w-full" icon={Send} disabled={tidakBisaSimpan} onClick={simpanKeputusan}>
                    {sibuk ? 'Menyimpan…' : 'Simpan Keputusan'}
                  </Button>
                </Panel>
              )}

              {!bisaMulai && !bisaPutus && (
                <Panel title="Hasil">
                  <p className="text-sm text-ink">
                    Status: <strong>{LABEL_STATUS_PENGAJUAN[p.status_pengajuan] ?? p.status_pengajuan}</strong>.
                    {p.catatan_verifikator && <> Catatan: {p.catatan_verifikator}</>}
                  </p>
                </Panel>
              )}
            </div>
          </div>
        </>
      )}
    </div>
  );
}
