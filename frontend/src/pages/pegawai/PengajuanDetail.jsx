import { useRef, useState } from 'react';
import { useParams } from 'react-router-dom';
import { AlertCircle, ArrowLeft, CheckCircle2, Eye, FileText, RotateCcw, Send, Upload } from 'lucide-react';
import api, { API, getErrorMessage } from '../../lib/api';
import useApiData from '../../hooks/useApiData';
import { formatTanggal, formatWaktu, LABEL_STATUS_PENGAJUAN } from '../../lib/format';
import {
  EKSTENSI_UNGGAH, LABEL_KEPUTUSAN, STATUS_TONE, BATAS_UNGGAH_MB, formatRupiah, periksaBerkas,
} from '../../lib/pengajuan';
import {
  PageHeader, Panel, Button, StatusBadge, AlertBanner, ActivityList, EmptyState, PageLoading, PageError, buttonClass,
} from '../../components/dashboard';

function tampilanBerkas(berkas) {
  if (!berkas) return { tone: 'gray', label: 'Belum Diunggah' };
  if (berkas.status_verifikasi === 'valid') return { tone: 'green', label: 'Valid' };
  if (berkas.status_verifikasi === 'revisi') return { tone: 'orange', label: 'Perlu Revisi' };
  return { tone: 'blue', label: 'Menunggu Verifikasi' };
}

function Info({ label, children }) {
  return (
    <div>
      <p className="text-xs text-muted">{label}</p>
      <p className="mt-0.5 text-sm font-semibold text-navy">{children || '—'}</p>
    </div>
  );
}

/** Satu baris persyaratan + tombol unggah / ganti. */
function ItemBerkas({ item, bisaUnggah, sedangUnggah, onUnggah }) {
  const input = useRef(null);
  const [galat, setGalat] = useState('');
  const berkas = item.berkas_terkini;
  const t = tampilanBerkas(berkas);
  const revisi = t.tone === 'orange';

  const pilih = (e) => {
    const file = e.target.files?.[0];
    e.target.value = ''; // izinkan memilih berkas yang sama lagi
    if (!file) return;
    const pesan = periksaBerkas(file);
    setGalat(pesan);
    if (!pesan) onUnggah(item, file);
  };

  return (
    <li className="flex flex-col gap-2 border-b border-surface py-4 last:border-0">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex min-w-0 gap-3">
          <FileText size={20} className={`mt-0.5 shrink-0 ${revisi ? 'text-bad' : 'text-royal'}`} aria-hidden="true" />
          <div>
            <p className="text-sm text-navy">
              <strong className="font-semibold">{item.nama_persyaratan}</strong>
              {item.wajib ? <span className="ml-1 text-xs font-semibold text-bad">*Wajib</span> : <span className="ml-1 text-xs text-muted">(opsional)</span>}
            </p>
            {berkas && <p className="mt-0.5 text-xs text-muted">Versi {berkas.nomer_versi} • Diunggah {formatWaktu(berkas.diunggah_pada)}</p>}
            {revisi && (
              <p className="mt-0.5 flex items-center gap-1 text-xs text-bad">
                <AlertCircle size={12} aria-hidden="true" /> Catatan verifikator: {berkas.catatan || 'Mohon unggah ulang berkas ini.'}
              </p>
            )}
          </div>
        </div>
        <div className="flex items-center gap-2">
          <StatusBadge tone={t.tone}>{t.label}</StatusBadge>
          {berkas && (
            <a
              className={buttonClass('ghost')}
              href={`${API}/berkas/${berkas.id_detail_berkas}/download`}
              target="_blank" rel="noreferrer"
              aria-label={`Lihat berkas ${item.nama_persyaratan}`}
            >
              <Eye size={15} aria-hidden="true" />
            </a>
          )}
          {bisaUnggah && (
            <>
              <input ref={input} type="file" accept={EKSTENSI_UNGGAH} className="sr-only" tabIndex={-1} onChange={pilih} aria-label={`Pilih berkas ${item.nama_persyaratan}`} />
              <Button
                variant={revisi || !berkas ? 'primary' : 'ghost'}
                icon={berkas ? RotateCcw : Upload}
                disabled={sedangUnggah}
                onClick={() => input.current?.click()}
              >
                {sedangUnggah ? 'Mengunggah…' : berkas ? 'Ganti' : 'Unggah'}
              </Button>
            </>
          )}
        </div>
      </div>
      {galat && <p className="pl-8 text-xs text-bad" role="alert">{galat}</p>}
    </li>
  );
}

function FormGaji({ pengajuan, bisaUbah, onTersimpan, onGalat }) {
  const awal = pengajuan.detail_kgb?.gaji_pokok_lama;
  const [nilai, setNilai] = useState(awal == null ? '' : String(awal));
  const [menyimpan, setMenyimpan] = useState(false);
  const berubah = nilai !== (awal == null ? '' : String(awal));

  const simpan = async (e) => {
    e.preventDefault();
    setMenyimpan(true);
    onGalat('');
    try {
      await api.patch(`${API}/pengajuan/${pengajuan.id_pengajuan}/detail-kgb`, { gaji_pokok_lama: Number(nilai) });
      onTersimpan('Gaji pokok lama tersimpan.');
    } catch (err) {
      onGalat(getErrorMessage(err, 'Gaji pokok lama gagal disimpan.'));
    } finally {
      setMenyimpan(false);
    }
  };

  return (
    <form onSubmit={simpan} className="flex flex-wrap items-end gap-3">
      <label className="flex min-w-56 flex-1 flex-col gap-1 text-xs font-medium text-muted">
        Gaji pokok lama (Rp)
        <input
          type="number" inputMode="numeric" min="1" step="1" required
          value={nilai} onChange={(e) => setNilai(e.target.value)} disabled={!bisaUbah || menyimpan}
          placeholder="mis. 4500000"
          className="rounded-md border border-line bg-white px-3 py-2.5 text-[13px] text-ink focus-visible:outline-2 focus-visible:outline-sky disabled:bg-surface"
        />
      </label>
      {bisaUbah && <Button type="submit" disabled={!berubah || !nilai || menyimpan}>{menyimpan ? 'Menyimpan…' : 'Simpan'}</Button>}
    </form>
  );
}

export default function PengajuanDetail() {
  const { id } = useParams();
  const detail = useApiData(`${API}/pengajuan/${id}`);
  const timeline = useApiData(`${API}/pengajuan/${id}/timeline`);
  const [galat, setGalat] = useState('');
  const [info, setInfo] = useState('');
  const [unggahItem, setUnggahItem] = useState(null);
  const [setuju, setSetuju] = useState(false);
  const [mengirim, setMengirim] = useState(false);

  const p = detail.data?.data;
  const aksi = p?.allowed_actions ?? [];
  const bisaUnggah = aksi.includes('upload') || aksi.includes('upload_revision');
  const bisaKirim = aksi.includes('submit') || aksi.includes('resubmit');
  const ulang = aksi.includes('resubmit');
  const items = [...(p?.persyaratan_pengajuan ?? [])].sort((a, b) => a.urutan - b.urutan);
  const wajibKurang = items.filter((i) => i.wajib && !i.berkas_terkini);
  const adaRevisi = items.some((i) => i.berkas_terkini?.status_verifikasi === 'revisi');
  const gajiKosong = p?.detail_kgb?.gaji_pokok_lama == null;
  const periodeDitutup = p && !bisaUnggah && ['draft', 'perlu_perbaikan'].includes(p.status_pengajuan);

  const segarkan = (pesan) => {
    setInfo(pesan || '');
    detail.reload();
    timeline.reload();
  };

  const unggah = async (item, file) => {
    setGalat('');
    setInfo('');
    setUnggahItem(item.id_item);
    const form = new FormData();
    form.append('file', file);
    try {
      await api.post(`${API}/pengajuan/${id}/items/${item.id_item}/berkas`, form);
      segarkan(`Berkas "${item.nama_persyaratan}" berhasil diunggah.`);
    } catch (err) {
      setGalat(getErrorMessage(err, 'Berkas gagal diunggah.'));
    } finally {
      setUnggahItem(null);
    }
  };

  const kirim = async () => {
    setMengirim(true);
    setGalat('');
    setInfo('');
    try {
      await api.post(`${API}/pengajuan/${id}/${ulang ? 'resubmit' : 'submit'}`);
      setSetuju(false);
      segarkan(ulang ? 'Pengajuan berhasil diajukan ulang.' : 'Pengajuan berhasil diajukan.');
    } catch (err) {
      setGalat(getErrorMessage(err, 'Pengajuan gagal dikirim.'));
    } finally {
      setMengirim(false);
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
      <PageHeader title={p ? `Pengajuan KGB #${p.id_pengajuan}` : 'Pengajuan KGB'} subtitle="Kenaikan Gaji Berkala" />

      <div>
        <Button variant="ghost" to="/pegawai/pengajuan" icon={ArrowLeft}>Kembali ke daftar</Button>
      </div>

      {detail.loading && <PageLoading />}
      {detail.error && <PageError message={detail.error} onRetry={detail.reload} />}

      {p && (
        <>
          {galat && <AlertBanner tone="red" icon={AlertCircle} badge="Gagal" title={galat} />}
          {info && <AlertBanner tone="green" icon={CheckCircle2} title={info} />}
          {p.status_pengajuan === 'perlu_perbaikan' && (
            <AlertBanner
              tone="orange" icon={AlertCircle} badge="Perlu Perbaikan"
              title={p.catatan_verifikator || 'Verifikator meminta perbaikan berkas.'}
              description="Unggah ulang berkas yang bermasalah, lalu ajukan kembali."
            />
          )}
          {p.status_pengajuan === 'ditolak' && (
            <AlertBanner tone="red" icon={AlertCircle} badge="Ditolak" title={p.catatan_verifikator || 'Pengajuan ditolak oleh verifikator.'} />
          )}
          {periodeDitutup && (
            <AlertBanner
              tone="orange" icon={AlertCircle} badge="Periode Ditutup"
              title="Periode pengajuan ini sudah ditutup, sehingga unggah dan pengajuan tidak dapat dilakukan."
            />
          )}

          <Panel
            title="Data Pegawai & Periode"
            action={
              <StatusBadge tone={STATUS_TONE[p.status_pengajuan] ?? 'gray'} dot>
                {LABEL_STATUS_PENGAJUAN[p.status_pengajuan] ?? p.status_pengajuan}
              </StatusBadge>
            }
          >
            <div className="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-5">
              <Info label="Pegawai">{p.pegawai?.nama_pegawai}</Info>
              <Info label="NIP">{p.pegawai?.nip}</Info>
              <Info label="Unit kerja">{p.pegawai?.unit_kerja?.nama_unit}</Info>
              <Info label="Jabatan">{p.pegawai?.jabatan?.nama_jabatan}</Info>
              <Info label="Pangkat / Gol.">
                {p.pegawai?.pangkat_golongan && `${p.pegawai.pangkat_golongan.nama_pangkat} (${p.pegawai.pangkat_golongan.golongan_ruang})`}
              </Info>
              <Info label="Periode">{p.periode_pengajuan?.nama_periode}</Info>
              <Info label="TMT KGB terakhir">{formatTanggal(p.detail_kgb?.tmt_kgb_terakhir)}</Info>
              <Info label="Target TMT diajukan">{formatTanggal(p.detail_kgb?.tmt_kgb_diajukan)}</Info>
              <Info label="Gaji pokok lama">{formatRupiah(p.detail_kgb?.gaji_pokok_lama)}</Info>
            </div>
          </Panel>

          {aksi.includes('update_kgb') && (
            <Panel title="Gaji Pokok Lama" subtitle="Boleh dikosongkan pada draf, tetapi wajib terisi sebelum pengajuan disetujui.">
              <FormGaji key={p.detail_kgb?.gaji_pokok_lama ?? 'kosong'} pengajuan={p} bisaUbah onTersimpan={segarkan} onGalat={setGalat} />
            </Panel>
          )}

          <Panel
            title="Kelengkapan Dokumen Persyaratan"
            subtitle={`Format PDF, JPG, atau PNG • maksimal ${BATAS_UNGGAH_MB} MB per berkas`}
            action={
              wajibKurang.length === 0 && items.length > 0
                ? <StatusBadge tone="green">Semua berkas wajib lengkap</StatusBadge>
                : <StatusBadge tone="orange">{wajibKurang.length} berkas wajib belum diunggah</StatusBadge>
            }
          >
            {items.length === 0 ? (
              <EmptyState>Belum ada persyaratan pada pengajuan ini.</EmptyState>
            ) : (
              <ul className="flex flex-col">
                {items.map((item) => (
                  <ItemBerkas
                    key={item.id_item} item={item} bisaUnggah={bisaUnggah}
                    sedangUnggah={unggahItem === item.id_item} onUnggah={unggah}
                  />
                ))}
              </ul>
            )}
          </Panel>

          {bisaKirim && (
            <Panel title={ulang ? 'Ajukan Ulang' : 'Ajukan KGB'}>
              <label className="flex items-start gap-2.5 text-[13px] text-ink">
                <input type="checkbox" checked={setuju} onChange={(e) => setSetuju(e.target.checked)} className="mt-0.5 size-4 accent-royal" />
                Saya menyatakan bahwa seluruh berkas yang dilampirkan benar dan sah sesuai aslinya untuk kelengkapan usulan Kenaikan Gaji Berkala.
              </label>
              {wajibKurang.length > 0 && (
                <p className="mt-3 text-xs text-bad">Lengkapi berkas wajib: {wajibKurang.map((i) => i.nama_persyaratan).join(', ')}.</p>
              )}
              {ulang && adaRevisi && (
                <p className="mt-3 text-xs text-warn">Masih ada berkas berstatus revisi. Pastikan sudah diganti sebelum diajukan ulang.</p>
              )}
              <div className="mt-4 flex justify-end">
                <Button icon={Send} disabled={!setuju || wajibKurang.length > 0 || mengirim} onClick={kirim}>
                  {mengirim ? 'Mengirim…' : ulang ? 'Ajukan Ulang' : 'Ajukan Sekarang'}
                </Button>
              </div>
              {!ulang && gajiKosong && <p className="mt-2 text-right text-xs text-muted">Gaji pokok lama belum diisi; Anda tetap dapat mengajukan, tetapi wajib dilengkapi sebelum disetujui.</p>}
            </Panel>
          )}

          <Panel title="Riwayat Proses">
            {timeline.loading && <PageLoading />}
            {timeline.error && <PageError message={timeline.error} onRetry={timeline.reload} />}
            {!timeline.loading && !timeline.error && <ActivityList items={riwayat} empty="Belum ada riwayat proses." />}
          </Panel>
        </>
      )}
    </div>
  );
}
