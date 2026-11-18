/*
 * Dashboard Perawatan: grup menu buka-tutup, "Cari menu", "Cari di halaman ini",
 * dan editor "Terakhir diedit" di bawah sidebar.
 * Pencarian hanya menandai tampilan; tidak mengubah nilai formulir dan tidak menyimpan apa pun.
 */
(function () {
    'use strict';

    function normal(teks) {
        return teks.toLocaleLowerCase('id').replace(/\s+/g, ' ').trim();
    }

    // ---------- Grup menu ----------
    // Cukup ubah aria-expanded; CSS (.submenu-bungkus) menganimasikan dan menyembunyikan submenu,
    // sehingga atribut dan tampilan tidak pernah berbeda walau tombol diklik cepat berulang.
    var tombolGrup = Array.prototype.slice.call(document.querySelectorAll('.menu-grup-tombol'));
    var navMenu = document.querySelector('.sidebar-menu');

    function aturGrup(tombol, buka) {
        tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
    }

    // Keadaan grup dibawa ke halaman berikutnya (cookie sesi, dibaca server) agar sidebar tidak
    // melompat saat berpindah halaman. Perubahan oleh "Cari menu" tidak disimpan.
    function simpanGrup() {
        var terbuka = tombolGrup.filter(function (tombol) {
            return tombol.getAttribute('aria-expanded') === 'true';
        }).map(function (tombol) {
            return tombol.getAttribute('aria-controls').replace('submenu-', '');
        });
        document.cookie = 'sd_grup=' + terbuka.join('.') + '; path=' + navMenu.getAttribute('data-jalur-grup') + '; SameSite=Lax';
    }

    tombolGrup.forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            aturGrup(tombol, tombol.getAttribute('aria-expanded') !== 'true');
            if (!navMenu.classList.contains('menu-dicari')) {
                simpanGrup();
            }
        });
    });
    simpanGrup();

    // Posisi gulir sidebar desktop dibawa ke halaman berikutnya (dipulihkan skrip setelah </aside>).
    navMenu.addEventListener('click', function (e) {
        if (e.target.closest('a')) {
            try {
                sessionStorage.setItem('sd_gulir_sidebar', String(document.getElementById('sidebar').scrollTop));
            } catch (galat) {}
        }
    });

    // ---------- Cari menu ----------
    var cariMenu = document.getElementById('cari-menu');
    var menuKosong = document.getElementById('menu-kosong');
    var itemMenu = Array.prototype.slice.call(document.querySelectorAll('.menu > li'));
    var grupSebelumCari = null; // keadaan buka-tutup grup sebelum pencarian dimulai

    function labelCocok(el, q) {
        return normal(el.querySelector('.menu-label').textContent).indexOf(q) !== -1;
    }

    function saringMenu() {
        var q = normal(cariMenu.value);

        if (q === '') {
            itemMenu.forEach(function (li) {
                li.hidden = false;
                li.querySelectorAll('.submenu li').forEach(function (anak) { anak.hidden = false; });
            });
            if (grupSebelumCari !== null) {
                tombolGrup.forEach(function (tombol, i) { aturGrup(tombol, grupSebelumCari[i]); });
                grupSebelumCari = null;
            }
            menuKosong.hidden = true;
            if (navMenu.classList.contains('menu-dicari')) {
                // Terapkan keadaan yang dipulihkan tanpa gerakan, baru aktifkan lagi animasi grup.
                void navMenu.offsetHeight;
                navMenu.classList.remove('menu-dicari');
            }
            return;
        }

        navMenu.classList.add('menu-dicari');

        if (grupSebelumCari === null) {
            grupSebelumCari = tombolGrup.map(function (tombol) {
                return tombol.getAttribute('aria-expanded') === 'true';
            });
        }

        var adaHasil = false;
        itemMenu.forEach(function (li) {
            var tombol = li.querySelector('.menu-grup-tombol');

            if (!tombol) {
                li.hidden = !labelCocok(li, q);
                adaHasil = adaHasil || !li.hidden;
                return;
            }

            // Grup: nama grup cocok -> tampilkan semua anak; jika tidak, hanya anak yang cocok.
            var grupCocok = labelCocok(tombol, q);
            var anakCocok = false;
            li.querySelectorAll('.submenu li').forEach(function (anak) {
                anak.hidden = !grupCocok && !labelCocok(anak, q);
                anakCocok = anakCocok || !anak.hidden;
            });
            li.hidden = !grupCocok && !anakCocok;
            aturGrup(tombol, !li.hidden);
            adaHasil = adaHasil || !li.hidden;
        });
        menuKosong.hidden = adaHasil;
    }

    cariMenu.addEventListener('input', saringMenu);

    // ---------- Cari di halaman ini ----------
    var cariHalaman = document.getElementById('cari-halaman');
    var status = document.getElementById('cari-halaman-status');
    var formulir = document.getElementById('formulir');
    var unit = Array.prototype.slice.call(document.querySelectorAll('.konten [data-cari]'));
    var hasil = [];
    var posisi = -1;

    // Teks label/judul ditambah nilai input saat ini (textContent saja tidak memuat nilai input).
    function teksUnit(el) {
        var kontrol = el.querySelector('input, textarea');
        if (!kontrol) {
            return el.textContent;
        }
        var label = el.querySelector('label');
        return (label ? label.textContent : '') + ' ' + kontrol.value;
    }

    function bersihkanTanda() {
        unit.forEach(function (el) { el.classList.remove('cocok', 'cocok-aktif'); });
        hasil = [];
        posisi = -1;
    }

    function cariDiHalaman() {
        var q = normal(cariHalaman.value);
        bersihkanTanda();

        if (q === '') {
            status.textContent = '';
            return;
        }

        hasil = unit.filter(function (el) { return normal(teksUnit(el)).indexOf(q) !== -1; });
        hasil.forEach(function (el) { el.classList.add('cocok'); });
        status.textContent = hasil.length === 0
            ? 'Tidak ditemukan.'
            : hasil.length + ' hasil. Tekan Enter untuk menuju hasil.';
    }

    function keHasilBerikutnya() {
        if (hasil.length === 0) {
            return;
        }
        if (posisi >= 0) {
            hasil[posisi].classList.remove('cocok-aktif');
        }
        posisi = (posisi + 1) % hasil.length;
        hasil[posisi].classList.add('cocok-aktif');
        hasil[posisi].scrollIntoView({ block: 'center' });
        status.textContent = 'Hasil ' + (posisi + 1) + ' dari ' + hasil.length + '. Enter untuk hasil berikutnya.';
    }

    cariHalaman.addEventListener('input', cariDiHalaman);
    cariHalaman.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            keHasilBerikutnya();
        }
    });

    // Nilai field berubah saat pencarian aktif: perbarui penanda.
    if (formulir) {
        formulir.addEventListener('input', function () {
            if (cariHalaman.value !== '') {
                cariDiHalaman();
            }
        });
    }

    // ---------- Editor "Terakhir diedit" ----------
    // Form sendiri, terpisah dari formulir utama. Dikirim lewat fetch agar isian formulir utama
    // yang belum disimpan tidak hilang. Editor baru ditutup setelah server mengonfirmasi simpan.
    var diedit = document.querySelector('.diedit');

    if (diedit) {
        var dieditBaca = document.getElementById('diedit-baca');
        var dieditNilai = document.getElementById('diedit-nilai');
        var pensil = document.getElementById('diedit-pensil');
        var dieditForm = document.getElementById('diedit-form');
        var dieditInput = document.getElementById('diedit-input');
        var dieditSimpan = document.getElementById('diedit-simpan');
        var dieditBatal = document.getElementById('diedit-batal');
        var dieditPesan = document.getElementById('diedit-pesan');
        var labelSimpan = dieditSimpan.textContent;
        var mengirim = false;

        var bukaEditor = function (buka) {
            diedit.classList.add('diedit-berganti');
            dieditBaca.hidden = buka;
            dieditForm.hidden = !buka;

            if (buka) {
                dieditInput.focus();
                dieditInput.setSelectionRange(dieditInput.value.length, dieditInput.value.length);
            } else {
                pensil.focus();
            }
        };

        // defaultValue selalu nilai terakhir yang dikonfirmasi server.
        var batal = function () {
            if (mengirim) {
                return;
            }
            dieditInput.value = dieditInput.defaultValue;
            dieditPesan.textContent = '';
            bukaEditor(false);
        };

        var aturMengirim = function (aktif) {
            mengirim = aktif;
            dieditInput.readOnly = aktif;
            dieditSimpan.disabled = aktif;
            dieditBatal.disabled = aktif;
            dieditSimpan.textContent = aktif ? 'Menyimpan...' : labelSimpan;
            dieditForm.setAttribute('aria-busy', aktif ? 'true' : 'false');
        };

        // Tulisan di input tetap ada agar bisa dicoba lagi.
        var gagal = function (pesan) {
            aturMengirim(false);
            dieditPesan.textContent = pesan;
            dieditInput.focus();
        };

        // Server mengganti token CSRF setiap POST: perbarui token formulir utama dan editor,
        // agar Simpan formulir utama sesudahnya tidak ditolak.
        var perbaruiToken = function (csrf) {
            document.querySelectorAll('input[type="hidden"]').forEach(function (el) {
                if (el.name === csrf.nama) {
                    el.value = csrf.hash;
                }
            });
        };

        pensil.hidden = false;
        pensil.addEventListener('click', function () { bukaEditor(true); });
        dieditBatal.addEventListener('click', batal);
        dieditForm.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                batal();
            }
        });

        dieditForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (mengirim) {
                return;
            }

            var data = new URLSearchParams(new FormData(dieditForm));
            aturMengirim(true);
            dieditPesan.textContent = '';

            fetch(dieditForm.action, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (res) {
                return res.json().catch(function () { return null; }).then(function (json) {
                    return { status: res.status, json: json };
                });
            }).then(function (r) {
                var j = r.json;

                if (j && j.csrf && typeof j.csrf.nama === 'string' && typeof j.csrf.hash === 'string') {
                    perbaruiToken(j.csrf);
                }

                if (r.status === 200 && j && j.ok === true && typeof j.nilai === 'string') {
                    aturMengirim(false);
                    dieditNilai.textContent = j.nilai;
                    dieditInput.value = j.nilai;
                    dieditInput.defaultValue = j.nilai;
                    bukaEditor(false);
                } else if (r.status === 403) {
                    gagal('Belum tersimpan: token keamanan halaman ini sudah tidak berlaku (misalnya halaman lain baru disimpan atau halaman terlalu lama dibuka). Salin tulisan bila perlu, muat ulang halaman, lalu coba lagi.');
                } else if (j && j.ok === false && typeof j.pesan === 'string') {
                    gagal(j.pesan);
                } else {
                    gagal('Belum tersimpan: jawaban server tidak dikenali (status ' + r.status + '). Coba lagi.');
                }
            }).catch(function () {
                gagal('Belum tersimpan: tidak dapat terhubung ke server. Pastikan server berjalan lalu coba lagi.');
            });
        });
    }

    // Browser bisa mengisi ulang kotak pencarian saat kembali ke halaman; mulai bersih.
    window.addEventListener('pageshow', function () {
        cariMenu.value = '';
        saringMenu();
        cariHalaman.value = '';
        cariDiHalaman();
    });
}());
