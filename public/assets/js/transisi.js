/*
 * Klik selama perpindahan halaman.
 * Selama View Transition lintas dokumen berjalan, Chrome mengarahkan semua klik ke elemen <html>,
 * sehingga klik pada tautan atau tombol halaman baru hilang. Klik biasa seperti itu diteruskan ke
 * elemen di bawah kursor setelah transisi dilewati. Klik dengan Ctrl/Cmd/Shift/Alt hanya melewati
 * transisi dan tidak diteruskan. Browser tanpa document.activeViewTransition tidak terpengaruh.
 */
(function () {
    'use strict';

    document.addEventListener('click', function (e) {
        var vt = document.activeViewTransition;

        if (!vt || e.target !== document.documentElement) {
            return;
        }

        vt.skipTransition();

        if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) {
            return;
        }

        var x = e.clientX;
        var y = e.clientY;

        vt.finished.finally(function () {
            var el = document.elementFromPoint(x, y);
            var sasaran = el && el.closest('a[href], button, summary, label, input, textarea, select');

            if (!sasaran) {
                return;
            }
            if (sasaran.matches('input, textarea, select')) {
                sasaran.focus();
            } else {
                sasaran.click();
            }
        });
    }, true);
}());
