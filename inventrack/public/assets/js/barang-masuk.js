// Isian tanggal kedaluwarsa hanya aktif untuk barang yang memiliki masa kedaluwarsa.
(() => {
    'use strict';

    const barang = document.getElementById('kode_barang');
    const wadah = document.getElementById('isian-kedaluwarsa');
    const isian = document.getElementById('tanggal_kedaluwarsa');
    const info = document.getElementById('info-kedaluwarsa');

    if (!barang || !wadah || !isian || !info) {
        return;
    }

    const sesuaikan = () => {
        const pilihan = barang.selectedOptions[0];
        const terpilih = barang.value !== '';
        const perluDiisi = pilihan?.dataset.kedaluwarsa === '1';

        isian.disabled = !perluDiisi;
        isian.required = perluDiisi;

        if (!perluDiisi) {
            isian.value = '';
            isian.classList.remove('is-invalid');
        }

        info.textContent = perluDiisi
            ? 'Wajib diisi. Lihat tanggal kedaluwarsa pada kemasan.'
            : terpilih
                ? 'Barang ini tidak memiliki masa kedaluwarsa.'
                : 'Pilih barang lebih dulu.';
    };

    barang.addEventListener('change', sesuaikan);
    sesuaikan();
})();
