# Dashboard Kit SI-SDM

Kumpulan komponen untuk halaman dashboard semua role (pegawai, verifikator, admin).
Semua halaman memakai kerangka yang sama, hanya isi slot-nya yang berbeda.

```jsx
import {
  DashboardTemplate, Panel, DataTable, StatusBadge, Button, /* ... */
} from '../../components/dashboard';
```

## Kerangka: `<DashboardTemplate />`

Urutan tampilan tetap: `actions → banner → alerts → stats → main | aside → children`.
Slot yang tidak diisi tidak ditampilkan.

| Prop | Isi |
|---|---|
| `title`, `subtitle` | Judul di topbar |
| `loading`, `error`, `onRetry` | Status pengambilan data (menggantikan seluruh isi halaman) |
| `actions` | Tombol di kanan atas konten |
| `banner` | mis. `<WelcomeBanner />` |
| `alerts` | satu atau beberapa `<AlertBanner />` |
| `stats` | array props `StatCard` |
| `main`, `aside` | dua kolom (menumpuk di layar < 1100px) |

## Komponen

| Komponen | Kegunaan |
|---|---|
| `StatCard` / `StatGrid` | Angka ringkasan. `tone`, `badge`, `icon`, `accent` (garis tepi), `emphasize` (nilai berwarna) |
| `Panel` | Kartu dengan judul, subjudul, dan `action`. `flush` untuk isi tanpa padding samping |
| `DataTable` | Tabel generik: `columns=[{key, header, render?, align?}]`, `rows`, `rowKey`, `empty`, `footer` |
| `PersonCell`, `Avatar` | Sel nama + inisial |
| `StatusBadge` | Label status berwarna. `tone`: `blue green orange red navy gray` |
| `AlertBanner`, `WelcomeBanner` | Pengingat dan sambutan |
| `ActivityList`, `MetricList`, `ProgressRow` | Daftar aktivitas, baris angka, progres |
| `SearchInput`, `Button`, `PanelLink` | Kontrol. `Button` menjadi tautan bila `to` diisi |
| `PageLoading`, `PageError`, `EmptyState` | Status kosong / muat / gagal |

Warna ditentukan oleh `tone`, bukan kelas warna per halaman. Jangan menaruh warna status
langsung di halaman; pakai `tone` agar konsisten di semua role.

## Membuat dashboard baru

```jsx
export default function DashboardBaru() {
  const { data, loading, error, reload } = useApiData(`${API}/dashboard`);
  const d = data?.data;
  return (
    <DashboardTemplate
      title="Judul" subtitle="Keterangan singkat"
      loading={loading} error={error} onRetry={reload}
      stats={d && [{ label: 'Total', value: d.total, icon: Users, tone: 'blue' }]}
      main={d && <Panel title="Daftar">…</Panel>}
      aside={d && <Panel title="Ringkasan">…</Panel>}
    />
  );
}
```

Tulis `stats`, `main`, `aside` dengan `d && …` agar tidak dievaluasi sebelum data ada.
Halaman yang sama dapat dipakai untuk halaman daftar (antrean, data pegawai): cukup
isi `main` dengan `<Panel flush><DataTable … /></Panel>`.

## Catatan

- Judul halaman dikirim ke topbar lewat portal; `MainLayout` menyediakan slotnya.
- Di layar < 900px sidebar menjadi drawer (tombol menu di topbar, tutup dengan Esc atau klik latar).
- Styling memakai Tailwind CSS v4; token warna & radius ada di `@theme` pada `src/index.css` (mis. `bg-royal`, `text-navy`). Kelas tone ditulis lengkap di `utils.js` agar terdeteksi saat build.
