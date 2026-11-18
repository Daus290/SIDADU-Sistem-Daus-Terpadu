#!/usr/bin/env bash
# Pemeriksaan luar SIDadu di hosting (hanya permintaan baca, tanpa kode akses).
#
#   bash deploy/cek-produksi.sh                 tanpa Directory Privacy
#   bash deploy/cek-produksi.sh --privasi       dengan Directory Privacy: username dan password lapisan
#                                               cPanel diminta secara tersembunyi (tidak masuk riwayat shell)
#
# Lulus bila: HTTPS valid, HTTP dialihkan ke HTTPS, file privat tidak dapat diunduh,
# dan tanpa kode semua halaman/endpoint terkunci.
B="https://sidadu.my.id"
ok=0; gagal=0
cek() { if [[ " $2 " == *" $3 "* ]]; then echo "  OK    $1 ($3)"; ok=$((ok+1)); else echo "  GAGAL $1: harap $2, dapat $3"; gagal=$((gagal+1)); fi; }

AUTH=()
if [ "$1" = "--privasi" ]; then
  read -r -p "Username Directory Privacy: " U
  read -r -s -p "Password Directory Privacy: " P; echo
  CF="$(mktemp)"; chmod 600 "$CF"; printf 'user = "%s:%s"\n' "$U" "$P" > "$CF"; unset P
  AUTH=(--config "$CF")
  trap 'rm -f "$CF"' EXIT
fi
kode() { curl -s -o /dev/null -w '%{http_code}' --max-time 20 "$@"; }

echo "== Sertifikat dan HTTPS"
cek "HTTPS valid (curl memverifikasi sertifikat)" "200 401" "$(kode "${AUTH[@]}" "$B/")"
cek "HTTP dialihkan ke HTTPS" "301 302 307 308" "$(kode "http://sidadu.my.id/")"
cek "Lokasi pengalihan HTTPS" "https" "$(curl -s -o /dev/null -w '%{redirect_url}' --max-time 20 http://sidadu.my.id/ | cut -c1-5)"

if [ ${#AUTH[@]} -gt 0 ]; then
  echo "== Directory Privacy"
  cek "tanpa kredensial lapisan: ditolak" "401" "$(kode "$B/")"
  cek "endpoint POST tanpa kredensial lapisan: ditolak" "401" "$(kode -d 'kode=x' "$B/masuk")"
  cek "halaman dalam tanpa kredensial lapisan: ditolak" "401" "$(kode "$B/kendaraan/perawatan/supra-gtr-2019")"
fi

echo "== File privat tidak dapat diunduh (harus 401/403/404)"
for p in /.env /.htaccess /.git/config /sidadu_app/.env /app/Config/App.php /vendor/autoload.php /writable/ /writable/logs/ \
         /composer.json /composer.lock /spark /database/skema-sidadu.sql /skema-sidadu.sql /impor-supra-gtr-2019.json \
         /sidadu-rilis.zip /backup.sql /index.php.bak; do
  cek "$p" "401 403 404" "$(kode -L "${AUTH[@]}" "$B$p")"
done

echo "== Aplikasi tanpa kode akses"
H="$(curl -s "${AUTH[@]}" --max-time 20 "$B/")"
cek "beranda menampilkan layar 'Masukkan kode'" "1" "$(echo "$H" | grep -c 'placeholder="Masukkan kode"')"
cek "beranda tanpa kartu Kendaraan" "0" "$(echo "$H" | grep -c 'kartu-penuh-merah')"
for u in /kendaraan /kendaraan/perawatan /kendaraan/perawatan/supra-gtr-2019 /kendaraan/perawatan/supra-gtr-2019/oli-mesin /kendaraan/catatan; do
  cek "GET $u dialihkan ke beranda" "302 303" "$(kode "${AUTH[@]}" "$B$u")"
done
cek "POST simpan tanpa sesi/CSRF tidak diproses" "303 401 403" "$(kode "${AUTH[@]}" -d 'produk=x' "$B/kendaraan/perawatan/supra-gtr-2019/busi")"
cek "POST catatan tanpa sesi/CSRF tidak diproses" "303 401 403" "$(kode "${AUTH[@]}" -d 'asal=x' "$B/kendaraan/catatan")"

echo "== Header"
HD="$(curl -s -o /dev/null -D - "${AUTH[@]}" --max-time 20 "$B/")"
cek "HSTS" "1" "$(echo "$HD" | grep -ci '^strict-transport-security')"
cek "Cache-Control no-store" "1" "$(echo "$HD" | grep -ci '^cache-control:.*no-store')"
cek "tanpa directory listing" "0" "$(curl -s "${AUTH[@]}" --max-time 20 "$B/assets/" | grep -c 'Index of')"

echo
echo "Lulus: $ok, gagal: $gagal"
[ "$gagal" -eq 0 ]
