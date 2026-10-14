// Kode role di database -> kunci role yang dipakai routing frontend.
export const ROLE_MAP = { ADMN: 'admin', PGWI: 'pegawai', VRFK: 'verifikator' };

export const HOME_BY_ROLE = {
  admin: '/admin/dashboard',
  pegawai: '/pegawai/dashboard',
  verifikator: '/verifikator/dashboard',
};

export const LABEL_ROLE = { ADMN: 'Admin Kepegawaian', PGWI: 'Pegawai', VRFK: 'Verifikator' };

// Backend belum punya endpoint daftar role. ID cadangan mengikuti urutan RoleSeeder;
// ID yang terlihat pada data akun selalu didahulukan (lihat petaRole).
const ID_ROLE_CADANGAN = { ADMN: 1, PGWI: 2, VRFK: 3 };

/** Peta kode_role -> id_role dari daftar akun yang sudah dimuat, dilengkapi nilai cadangan. */
export function petaRole(users = []) {
  const peta = { ...ID_ROLE_CADANGAN };
  for (const u of users) if (u.role?.kode_role && u.role?.id_role) peta[u.role.kode_role] = u.role.id_role;
  return peta;
}
