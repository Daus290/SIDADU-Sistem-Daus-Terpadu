/*
 * Dashboard Catatan: "Cari menu", "Cari di halaman ini", Edit Sidebar (ganti nama, hapus dengan
 * konfirmasi, urutkan dengan seret atau panah atas/bawah, tambah menu), dan peringatan bila
 * perubahan belum disimpan. Pencarian tidak mengubah isi dan tidak menyimpan apa pun.
 * Tanpa JavaScript: baca, Edit Konten, dan ganti nama di Edit Sidebar tetap bisa dipakai.
 */
(function () {
    'use strict';

    function normal(teks) {
        return teks.toLocaleLowerCase('id').replace(/\s+/g, ' ').trim();
    }

    // ---------- Cari menu ----------
    var cariMenu = document.getElementById('cari-menu');
    var menuKosong = document.getElementById('menu-kosong');
    var itemMenu = Array.prototype.slice.call(document.querySelectorAll('#menu-catatan > li'));

    function saringMenu() {
        var q = normal(cariMenu.value);
        var ada = false;
        itemMenu.forEach(function (li) {
            li.hidden = q !== '' && normal(li.textContent).indexOf(q) === -1;
            ada = ada || !li.hidden;
        });
        if (itemMenu.length > 0) {
            menuKosong.hidden = ada;
        }
    }

    if (cariMenu) {
        cariMenu.addEventListener('input', saringMenu);
    }

    // ---------- Cari di halaman ini ----------
    var cariHalaman = document.getElementById('cari-halaman');
    var status = document.getElementById('cari-halaman-status');
    var unit = Array.prototype.slice.call(document.querySelectorAll('.konten [data-cari]'));
    var hasil = [];
    var posisi = -1;

    function teksUnit(el) {
        var kontrol = el.querySelector('textarea, input');
        return kontrol ? (el.querySelector('label') || {}).textContent + ' ' + kontrol.value : el.textContent;
    }

    function cariDiHalaman() {
        var q = normal(cariHalaman.value);
        unit.forEach(function (el) { el.classList.remove('cocok', 'cocok-aktif'); });
        hasil = [];
        posisi = -1;

        if (q === '') {
            status.textContent = '';
            return;
        }

        hasil = unit.filter(function (el) { return normal(teksUnit(el)).indexOf(q) !== -1; });
        hasil.forEach(function (el) { el.classList.add('cocok'); });
        status.textContent = hasil.length === 0 ? 'Tidak ditemukan.' : hasil.length + ' hasil. Tekan Enter untuk menuju hasil.';
    }

    if (cariHalaman) {
        cariHalaman.addEventListener('input', cariDiHalaman);
        cariHalaman.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' || hasil.length === 0) {
                return;
            }
            e.preventDefault();
            if (posisi >= 0) {
                hasil[posisi].classList.remove('cocok-aktif');
            }
            posisi = (posisi + 1) % hasil.length;
            hasil[posisi].classList.add('cocok-aktif');
            hasil[posisi].scrollIntoView({ block: 'center' });
            status.textContent = 'Hasil ' + (posisi + 1) + ' dari ' + hasil.length + '. Enter untuk hasil berikutnya.';
        });
    }

    // ---------- Peringatan perubahan belum disimpan ----------
    var adaPerubahan = false;
    var mengirim = false;

    window.addEventListener('beforeunload', function (e) {
        if (adaPerubahan && !mengirim) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    var formulir = document.getElementById('formulir');
    if (formulir) {
        formulir.addEventListener('input', function () {
            adaPerubahan = true;
            if (cariHalaman && cariHalaman.value !== '') {
                cariDiHalaman();
            }
        });
        formulir.addEventListener('submit', function () { mengirim = true; });
    }

    // ---------- Edit Sidebar ----------
    var atur = document.getElementById('menu-atur');
    if (!atur) {
        window.addEventListener('pageshow', function () {
            if (cariMenu) { cariMenu.value = ''; saringMenu(); }
            if (cariHalaman) { cariHalaman.value = ''; cariDiHalaman(); }
        });
        return;
    }

    var daftar = document.getElementById('atur-daftar');
    var templat = document.getElementById('atur-templat');
    var wadahHapus = document.getElementById('atur-hapus-daftar');
    var aturStatus = document.getElementById('atur-status');

    function namaBaris(baris) {
        var v = baris.querySelector('.atur-nama').value.trim();
        return v === '' ? 'menu baru' : v;
    }

    // Nama terkunci sampai pensil ditekan (desain), kecuali menu baru atau nama yang kosong.
    function kunciNama(baris) {
        var input = baris.querySelector('.atur-nama');
        if (input.value.trim() !== '' && baris.dataset.kunci !== '') {
            input.readOnly = true;
        }
    }
    Array.prototype.forEach.call(daftar.children, kunciNama);

    atur.addEventListener('input', function () { adaPerubahan = true; });

    atur.addEventListener('click', function (e) {
        var tombol = e.target.closest('button');
        if (!tombol || !atur.contains(tombol)) {
            return;
        }
        var baris = tombol.closest('.atur-baris');

        if (tombol.classList.contains('atur-ganti')) {
            var input = baris.querySelector('.atur-nama');
            input.readOnly = false;
            input.focus();
            input.select();
        } else if (tombol.classList.contains('atur-hapus')) {
            var nama = namaBaris(baris);
            if (!window.confirm('Hapus menu "' + nama + '" beserta isinya?\nPenghapusan baru berlaku setelah Simpan; Batal membatalkannya.')) {
                return;
            }
            if (baris.dataset.kunci !== '') {
                var h = document.createElement('input');
                h.type = 'hidden';
                h.name = 'hapus[]';
                h.value = baris.dataset.kunci;
                wadahHapus.appendChild(h);
            }
            var sesudah = baris.nextElementSibling || baris.previousElementSibling;
            baris.remove();
            adaPerubahan = true;
            aturStatus.textContent = 'Menu "' + nama + '" akan dihapus setelah Simpan.';
            (sesudah ? sesudah.querySelector('.atur-pegangan') : document.getElementById('atur-tambah')).focus();
        } else if (tombol.id === 'atur-tambah') {
            var baru = templat.content.firstElementChild.cloneNode(true);
            daftar.appendChild(baru);
            adaPerubahan = true;
            baru.querySelector('.atur-nama').focus();
        }
    });

    // Urutkan dengan keyboard: panah atas/bawah pada pegangan.
    atur.addEventListener('keydown', function (e) {
        var pegangan = e.target.closest('.atur-pegangan');
        if (!pegangan || (e.key !== 'ArrowUp' && e.key !== 'ArrowDown')) {
            return;
        }
        e.preventDefault();
        var baris = pegangan.closest('.atur-baris');
        if (e.key === 'ArrowUp' && baris.previousElementSibling) {
            daftar.insertBefore(baris, baris.previousElementSibling);
        } else if (e.key === 'ArrowDown' && baris.nextElementSibling) {
            daftar.insertBefore(baris.nextElementSibling, baris);
        } else {
            return;
        }
        adaPerubahan = true;
        pegangan.focus();
        aturStatus.textContent = '"' + namaBaris(baris) + '" di posisi ' + (Array.prototype.indexOf.call(daftar.children, baris) + 1) + ' dari ' + daftar.children.length + '.';
    });

    // Urutkan dengan seret (mouse dan sentuh) pada pegangan tiga garis.
    var diseret = null;

    daftar.addEventListener('pointerdown', function (e) {
        var pegangan = e.target.closest('.atur-pegangan');
        if (!pegangan || e.button !== 0) {
            return;
        }
        diseret = pegangan.closest('.atur-baris');
        diseret.classList.add('digeser');
        pegangan.setPointerCapture(e.pointerId);
        e.preventDefault();
    });

    daftar.addEventListener('pointermove', function (e) {
        if (!diseret) {
            return;
        }
        var lain = Array.prototype.find.call(daftar.children, function (b) {
            if (b === diseret) {
                return false;
            }
            var r = b.getBoundingClientRect();
            return e.clientY >= r.top && e.clientY <= r.bottom;
        });
        if (!lain) {
            return;
        }
        var r = lain.getBoundingClientRect();
        daftar.insertBefore(diseret, e.clientY < r.top + r.height / 2 ? lain : lain.nextElementSibling);
        adaPerubahan = true;
    });

    function selesaiSeret() {
        if (diseret) {
            diseret.classList.remove('digeser');
            diseret = null;
        }
    }
    daftar.addEventListener('pointerup', selesaiSeret);
    daftar.addEventListener('pointercancel', selesaiSeret);

    atur.addEventListener('submit', function (e) {
        var kosong = Array.prototype.find.call(daftar.querySelectorAll('.atur-nama'), function (i) { return i.value.trim() === ''; });
        if (kosong) {
            e.preventDefault();
            kosong.readOnly = false;
            kosong.focus();
            aturStatus.textContent = 'Nama menu tidak boleh kosong.';
            return;
        }
        mengirim = true;
    });

    // Batal: kembali ke mode baca tanpa menyimpan (peringatan bawaan browser bila ada perubahan).
}());
