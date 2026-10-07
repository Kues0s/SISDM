// Kode role di database -> kunci role yang dipakai routing frontend.
export const ROLE_MAP = { ADMN: 'admin', PGWI: 'pegawai', VRFK: 'verifikator' };

export const HOME_BY_ROLE = {
  admin: '/admin/dashboard',
  pegawai: '/pegawai/dashboard',
  verifikator: '/verifikator/dashboard',
};
