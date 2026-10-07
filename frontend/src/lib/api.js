import axios from 'axios';

const baseURL = import.meta.env.VITE_API_BASE_URL || '';

// Mode SPA Sanctum: autentikasi lewat cookie sesi + header X-XSRF-TOKEN.
const api = axios.create({
  baseURL,
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
});

export const API = '/api/v1';

/** Ambil cookie CSRF. Wajib dipanggil sebelum login. */
export function ensureCsrfCookie() {
  return api.get('/sanctum/csrf-cookie');
}

/** Pesan error yang aman ditampilkan ke pengguna. */
export function getErrorMessage(error, fallback = 'Terjadi kesalahan. Coba lagi.') {
  if (!error.response) return 'Tidak dapat terhubung ke server. Periksa koneksi atau pastikan backend berjalan.';
  const { status, data } = error.response;
  if (status === 419) return 'Sesi keamanan kedaluwarsa. Muat ulang halaman lalu coba lagi.';
  if (status === 429) return data?.message || 'Terlalu banyak percobaan. Coba lagi beberapa saat lagi.';
  if (status >= 500) return 'Server sedang bermasalah. Coba lagi nanti.';
  if (data?.errors) {
    const first = Object.values(data.errors).flat()[0];
    if (first) return first;
  }
  return data?.message || fallback;
}

export default api;
