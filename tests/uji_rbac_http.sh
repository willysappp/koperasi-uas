#!/bin/bash
# Uji RBAC dan alur bisnis lewat HTTP.
#   APP=http://localhost/koperasi_uas bash tests/uji_rbac_http.sh
# Perlu klien `mysql` (untuk mengambil id hak akses dan memeriksa data). Skrip ini MENGUBAH data demo,
# jadi jalankan pada database uji lalu impor ulang database/koperasi_uas.sql sesudahnya.
B=${APP:-http://127.0.0.1:8080/koperasi_uas}
DB=${DB:-koperasi_uas}
SQL="mysql $DB -N -B -e"
LULUS=0; GAGAL=0
tok(){ grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
cek(){ # nama harapan hasil
  if [ "$2" == "$3" ]; then LULUS=$((LULUS+1)); printf "[LULUS] %s\n" "$1"; else GAGAL=$((GAGAL+1)); printf "[GAGAL] %s (harapan: %s, hasil: %s)\n" "$1" "$2" "$3"; fi; }
login(){ # role user pass
  local J=/tmp/cj_$1; rm -f $J
  local T=$(curl -s -c $J -b $J $B/auth/login.php | tok)
  curl -s -c $J -b $J -o /dev/null -d "csrf=$T&username=$2&password=$3" $B/auth/proses_login.php; }
code(){ curl -s -c /tmp/cj_$1 -b /tmp/cj_$1 -o /dev/null -w "%{http_code}" "$B/$2"; }
post(){ # role path form-url-encoded-data  -> redirect url / kode
  local T=$(curl -s -c /tmp/cj_$1 -b /tmp/cj_$1 $B/profil/password.php | tok)
  curl -s -c /tmp/cj_$1 -b /tmp/cj_$1 -o /dev/null -w "%{http_code} %{redirect_url}" -d "csrf=$T&$3" "$B/$2"; }

mysql -e "source $(dirname "$0")/../database/koperasi_uas.sql" || { echo "Gagal impor SQL"; exit 1; }
login admin admin admin123; login manajer manajer manajer123; login kasir kasir kasir123; login anggota budi anggota123

echo "== 1. Matriks akses halaman (admin manajer kasir anggota)"
matriks(){ # path a m k g
  for r in "admin $2" "manajer $3" "kasir $4" "anggota $5"; do set -- $1 $r; done; }
uji(){ local path=$1; shift; local i=0; for r in admin manajer kasir anggota; do exp=${!#}; local e=$(echo "$@" | cut -d' ' -f$((i+1))); cek "$r GET $path" "$e" "$(code $r $path)"; i=$((i+1)); done; }
uji dashboard/index.php            200 200 200 403
uji master/anggota/index.php       200 200 200 403
uji master/anggota/form.php        200 403 200 403
uji master/user/index.php          200 403 403 403
uji master/user/form.php           200 403 403 403
uji master/role/index.php          200 403 403 403
"uji" "master/role/akses.php?id=2" 200 403 403 403
uji master/produk/index.php        200 200 200 403
uji master/produk/form.php         200 403 403 403
uji transaksi/simpanan/index.php   200 200 200 403
uji transaksi/simpanan/tambah.php  403 403 200 403
uji transaksi/pinjaman/index.php   200 200 200 403
uji transaksi/pinjaman/tambah.php  403 403 200 403
uji transaksi/angsuran/index.php   200 200 200 403
uji transaksi/angsuran/bayar.php   403 403 200 403
uji laporan/anggota.php            200 200 200 403
uji laporan/pinjaman.php           200 200 200 403
uji log/index.php                  200 200 403 403
uji portal/index.php               403 403 403 200
uji portal/ajukan.php              403 403 403 200
uji profil/password.php            200 200 200 200
rm -f /tmp/cj_anon; cek "tanpa login diarahkan ke login" 302 "$(curl -s -o /dev/null -w '%{http_code}' $B/dashboard/index.php)"
cek "POST tanpa token CSRF ditolak" 400 "$(curl -s -c /tmp/cj_admin -b /tmp/cj_admin -o /dev/null -w '%{http_code}' -d 'aksi=hapus&id=3' $B/master/anggota/proses.php)"

echo "== 2. Alur pinjaman lintas role"
r=$(post anggota portal/proses.php "id_produk=3&nominal_pinjaman=5000000&tenor_bulan=3"); cek "anggota: ajukan melebihi plafon ditolak" "portal/ajukan.php" "$(echo $r | sed 's#.*/koperasi_uas/##')"
r=$(post anggota portal/proses.php "id_produk=3&nominal_pinjaman=500000&tenor_bulan=3"); NEW=$(echo $r | grep -o 'id=[0-9]*' | cut -d= -f2)
cek "anggota: ajukan pinjaman valid berhasil (id baru $NEW)" "3" "$NEW"
cek "status awal Diajukan" "Diajukan" "$($SQL "SELECT status FROM pinjaman WHERE id_pinjaman=$NEW")"
cek "total tagihan 500.000 x 15% x 3/12 = 518.750" "518750.00" "$($SQL "SELECT total_tagihan FROM pinjaman WHERE id_pinjaman=$NEW")"
r=$(post kasir transaksi/angsuran/proses.php "id_pinjaman=$NEW&jumlah_bayar=1000&tanggal_bayar=2026-12-01"); cek "kasir: bayar pinjaman belum disetujui ditolak" "0" "$($SQL "SELECT COUNT(*) FROM angsuran WHERE id_pinjaman=$NEW")"
cek "kasir: tidak boleh memutuskan pinjaman (403)" "403" "$(post kasir transaksi/pinjaman/keputusan.php "id=$NEW&keputusan=setuju" | cut -d' ' -f1)"
cek "admin: tidak boleh memutuskan pinjaman (403)" "403" "$(post admin transaksi/pinjaman/keputusan.php "id=$NEW&keputusan=setuju" | cut -d' ' -f1)"
post manajer transaksi/pinjaman/keputusan.php "id=$NEW&keputusan=tolak&catatan=" >/dev/null; cek "manajer: menolak tanpa alasan gagal" "Diajukan" "$($SQL "SELECT status FROM pinjaman WHERE id_pinjaman=$NEW")"
post manajer transaksi/pinjaman/keputusan.php "id=$NEW&keputusan=setuju&catatan=OK" >/dev/null; cek "manajer: setujui -> Berjalan" "Berjalan" "$($SQL "SELECT status FROM pinjaman WHERE id_pinjaman=$NEW")"
post kasir transaksi/angsuran/proses.php "id_pinjaman=$NEW&jumlah_bayar=99999999&tanggal_bayar=2026-12-01" >/dev/null; cek "kasir: bayar melebihi sisa ditolak" "0" "$($SQL "SELECT COUNT(*) FROM angsuran WHERE id_pinjaman=$NEW")"
post kasir transaksi/angsuran/proses.php "id_pinjaman=$NEW&jumlah_bayar=200000&tanggal_bayar=2026-12-01" >/dev/null; cek "kasir: bayar 200.000, sisa 318.750" "318750.00" "$($SQL "SELECT sisa_tagihan FROM pinjaman WHERE id_pinjaman=$NEW")"
post kasir transaksi/angsuran/proses.php "id_pinjaman=$NEW&jumlah_bayar=318750&tanggal_bayar=2026-12-02" >/dev/null; cek "pelunasan -> Lunas" "Lunas" "$($SQL "SELECT status FROM pinjaman WHERE id_pinjaman=$NEW")"
cek "angsuran_ke berurutan (2 baris)" "2" "$($SQL "SELECT MAX(angsuran_ke) FROM angsuran WHERE id_pinjaman=$NEW")"
post kasir transaksi/angsuran/proses.php "id_pinjaman=$NEW&jumlah_bayar=1000&tanggal_bayar=2026-12-03" >/dev/null; cek "bayar pinjaman Lunas ditolak" "2" "$($SQL "SELECT COUNT(*) FROM angsuran WHERE id_pinjaman=$NEW")"

echo "== 3. Simpanan menambah saldo"
S0=$($SQL "SELECT total_saldo FROM anggota WHERE id_anggota=3")
post kasir transaksi/simpanan/proses.php "id_anggota=3&jenis_simpanan=Wajib&tgl_simpanan=2026-12-01&nominal_simpanan=150000&keterangan=uji" >/dev/null
cek "saldo bertambah 150.000" "$(echo "$S0 + 150000" | bc)" "$($SQL "SELECT total_saldo FROM anggota WHERE id_anggota=3")"
post kasir transaksi/simpanan/proses.php "id_anggota=3&jenis_simpanan=Wajib&tgl_simpanan=2026-12-01&nominal_simpanan=-5" >/dev/null
cek "nominal negatif ditolak (saldo tetap)" "$(echo "$S0 + 150000" | bc)" "$($SQL "SELECT total_saldo FROM anggota WHERE id_anggota=3")"

echo "== 4. Data anggota hanya milik sendiri"
cek "budi tidak bisa membuka pinjaman milik siti (id=2) -> kembali ke daftar" "302" "$(code anggota 'portal/pinjaman.php?id=2')"
cek "anggota tidak bisa hapus anggota (403)" "403" "$(post anggota master/anggota/proses.php 'aksi=hapus&id=3' | cut -d' ' -f1)"
cek "anggota tidak bisa menyetujui pinjaman (403)" "403" "$(post anggota transaksi/pinjaman/keputusan.php 'id=2&keputusan=setuju' | cut -d' ' -f1)"

echo "== 5. Pengelolaan RBAC dinamis"
KASIR=$($SQL "SELECT id_role FROM role WHERE kode='kasir'"); LAP=$($SQL "SELECT id_permission FROM permission WHERE kode='laporan.lihat'")
SEMUA=$($SQL "SELECT GROUP_CONCAT(id_permission) FROM role_permission WHERE id_role=$KASIR")
TANPA=$(echo "$SEMUA" | tr ',' '\n' | grep -vx "$LAP" | sed 's/^/izin%5B%5D=/' | paste -sd'&')
post admin master/role/proses_akses.php "id=$KASIR&$TANPA" >/dev/null
cek "setelah izin laporan dicabut, kasir ditolak (403)" "403" "$(code kasir laporan/anggota.php)"
DENGAN=$(echo "$SEMUA" | tr ',' '\n' | sed 's/^/izin%5B%5D=/' | paste -sd'&')
post admin master/role/proses_akses.php "id=$KASIR&$DENGAN" >/dev/null
cek "setelah izin dikembalikan, kasir bisa lagi (200)" "200" "$(code kasir laporan/anggota.php)"
post admin master/role/proses.php "aksi=simpan&id=0&kode=auditor&nama_role=Auditor&deskripsi=Hanya%20lihat" >/dev/null
cek "role baru 'auditor' dibuat" "1" "$($SQL "SELECT COUNT(*) FROM role WHERE kode='auditor'")"
AUD=$($SQL "SELECT id_role FROM role WHERE kode='auditor'")
post admin master/role/proses.php "aksi=hapus&id=$AUD" >/dev/null; cek "role kosong bisa dihapus" "0" "$($SQL "SELECT COUNT(*) FROM role WHERE kode='auditor'")"
post admin master/role/proses.php "aksi=hapus&id=$KASIR" >/dev/null; cek "role bawaan tidak bisa dihapus" "1" "$($SQL "SELECT COUNT(*) FROM role WHERE kode='kasir'")"

echo "== 6. Pengaman akun"
ADM=$($SQL "SELECT id_user FROM \`user\` WHERE username='admin'")
post admin master/user/proses.php "aksi=hapus&id=$ADM" >/dev/null; cek "admin tidak bisa menghapus dirinya" "1" "$($SQL "SELECT COUNT(*) FROM \`user\` WHERE username='admin'")"
post admin master/user/proses.php "aksi=simpan&id=0&nama_lengkap=Uji&username=ujibaru&password=rahasia1&id_role=$KASIR" >/dev/null
cek "admin menambah pengguna kasir" "1" "$($SQL "SELECT COUNT(*) FROM \`user\` WHERE username='ujibaru'")"
cek "password tersimpan sebagai hash bcrypt" "1" "$($SQL "SELECT COUNT(*) FROM \`user\` WHERE username='ujibaru' AND password LIKE '\$2y\$%'")"
post admin master/user/proses.php "aksi=simpan&id=0&nama_lengkap=X&username=anggotax&password=rahasia1&id_role=$($SQL "SELECT id_role FROM role WHERE kode='anggota'")" >/dev/null
cek "role Anggota tanpa data anggota ditolak" "0" "$($SQL "SELECT COUNT(*) FROM \`user\` WHERE username='anggotax'")"

echo "== 7. Kunci akun setelah 5 kali gagal"
for i in 1 2 3 4 5; do rm -f /tmp/cj_x; T=$(curl -s -c /tmp/cj_x -b /tmp/cj_x $B/auth/login.php | tok); curl -s -c /tmp/cj_x -b /tmp/cj_x -o /dev/null -d "csrf=$T&username=siti&password=salah" $B/auth/proses_login.php; done
rm -f /tmp/cj_x; T=$(curl -s -c /tmp/cj_x -b /tmp/cj_x $B/auth/login.php | tok)
curl -s -c /tmp/cj_x -b /tmp/cj_x -o /dev/null -d "csrf=$T&username=siti&password=anggota123" $B/auth/proses_login.php
cek "akun terkunci walau password benar (tidak berhasil login, 302 ke login)" "302" "$(curl -s -c /tmp/cj_x -b /tmp/cj_x -o /dev/null -w '%{http_code}' $B/portal/index.php)"
cek "terkunci_sampai terisi" "1" "$($SQL "SELECT COUNT(*) FROM \`user\` WHERE username='siti' AND terkunci_sampai IS NOT NULL")"

echo; echo "Hasil: $LULUS lulus, $GAGAL gagal"; [ $GAGAL -eq 0 ]
