import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import api, { API, ensureCsrfCookie } from '../lib/api';
import { ROLE_MAP } from '../lib/roles';

const AuthContext = createContext(null);

/** Bentuk respons UserResource -> objek yang dipakai UI. */
function normalizeUser(data) {
  const pegawai = data.pegawai || null;
  const pangkat = pegawai?.pangkat_golongan;
  return {
    userId: data.user_id,
    idPegawai: data.id_pegawai,
    username: data.username,
    email: data.email,
    kodeRole: data.role?.kode_role,
    role: ROLE_MAP[data.role?.kode_role] ?? null,
    name: pegawai?.nama_pegawai || data.username,
    nip: pegawai?.nip || data.username,
    unit: pegawai?.unit_kerja?.nama_unit || '',
    jabatan: pegawai?.jabatan?.nama_jabatan || '',
    pangkat: pangkat ? `${pangkat.nama_pangkat} (${pangkat.golongan_ruang})` : '',
    pegawai,
  };
}

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true); // memulihkan sesi saat halaman dimuat

  // Pulihkan sesi dari cookie yang masih berlaku.
  useEffect(() => {
    let batal = false;
    api
      .get(`${API}/me`)
      .then((res) => {
        if (!batal) setUser(normalizeUser(res.data.data));
      })
      .catch(() => {
        if (!batal) setUser(null);
      })
      .finally(() => {
        if (!batal) setLoading(false);
      });
    return () => {
      batal = true;
    };
  }, []);

  // Sesi berakhir di tengah pemakaian -> kembali ke login.
  useEffect(() => {
    const id = api.interceptors.response.use(
      (res) => res,
      (error) => {
        const url = error.config?.url || '';
        const abaikan = url.endsWith('/auth/login') || url.endsWith('/me');
        if (error.response?.status === 401 && !abaikan) setUser(null);
        return Promise.reject(error);
      },
    );
    return () => api.interceptors.response.eject(id);
  }, []);

  const login = useCallback(async (username, password) => {
    await ensureCsrfCookie();
    const res = await api.post(`${API}/auth/login`, { username, password });
    const u = normalizeUser(res.data.data);
    setUser(u);
    return u;
  }, []);

  const logout = useCallback(async () => {
    try {
      await api.post(`${API}/auth/logout`);
    } catch {
      // Sesi sudah tidak sah di server; tetap bersihkan state lokal.
    }
    setUser(null);
  }, []);

  const value = useMemo(() => ({ user, loading, login, logout }), [user, loading, login, logout]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  return useContext(AuthContext);
}
