#!/bin/bash
# Pengganti Terminal untuk hosting tanpa akses shell (dipasang di cPanel > Cron Jobs, setiap menit):
#   /bin/bash /home/sidadumy/sidadu_privat/tugas-cron.sh >/dev/null 2>&1
#
# Hanya menjalankan tugas dari daftar tetap di bawah, dan hanya bila file pemicunya ada
# (/home/sidadumy/sidadu_privat/jalankan-<tugas>, ditaruh lewat SFTP). Pemicu dihapus sebelum
# tugas berjalan, jadi setiap pemicu dijalankan sekali. Hasil ditulis ke hasil-<tugas>.txt.
# Hapus cron ini setelah deploy dan impor selesai.

PRIVAT=/home/sidadumy/sidadu_privat
APP=/home/sidadumy/sidadu_app
DB=sidadumy_sidadu
IMPOR="$PRIVAT/impor-supra-gtr-2019.json"

cd "$APP" || exit 1
umask 077

# `php` di cron bisa berupa php-cgi; spark butuh PHP CLI 8.2+.
PHPCLI=""
for b in /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /opt/alt/php82/usr/bin/php \
         /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php \
         /usr/local/bin/php /usr/bin/php; do
    if [ -x "$b" ] && [ "$("$b" -r 'echo PHP_SAPI, version_compare(PHP_VERSION, "8.2", ">=") && extension_loaded("intl") && extension_loaded("mbstring") && extension_loaded("mysqli") ? "-ok" : "-kurang";' 2>/dev/null)" = "cli-ok" ]; then
        PHPCLI="$b"
        break
    fi
done

for tugas in cek migrate pratinjau tulis; do
    [ -f "$PRIVAT/jalankan-$tugas" ] || continue
    rm -f "$PRIVAT/jalankan-$tugas"
    {
        date
        echo "PHP CLI: ${PHPCLI:-TIDAK DITEMUKAN}"
        if [ "$tugas" = cek ] || [ -z "$PHPCLI" ]; then
            echo "Kandidat (SAPI versi intl mbstring mysqli):"
            for b in /opt/alt/php8*/usr/bin/php /opt/cpanel/ea-php8*/root/usr/bin/php /usr/local/bin/php /usr/bin/php; do
                [ -x "$b" ] && echo "  $b: $("$b" -r 'echo PHP_SAPI, " ", PHP_VERSION, " ", (int) extension_loaded("intl"), (int) extension_loaded("mbstring"), (int) extension_loaded("mysqli");' 2>&1 | head -1)"
            done
        fi
        if [ -z "$PHPCLI" ]; then
            echo "SELESAI kode=1"
            continue
        fi
        case "$tugas" in
            cek)       "$PHPCLI" -v; "$PHPCLI" -m; "$PHPCLI" -r 'echo "sapi=", PHP_SAPI, " memory_limit=", ini_get("memory_limit"), PHP_EOL;' ;;
            migrate)   "$PHPCLI" spark migrate ;;
            pratinjau) "$PHPCLI" spark sidadu:impor "$IMPOR" ;;
            tulis)     "$PHPCLI" spark sidadu:impor "$IMPOR" --tulis --db="$DB" ;;
        esac
        echo "SELESAI kode=$?"
    } > "$PRIVAT/hasil-$tugas.txt" 2>&1
done
