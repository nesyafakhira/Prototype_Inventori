(() => {
    'use strict';

    const form = document.getElementById('form-cari-stok');
    const input = document.getElementById('cari');
    const status = document.getElementById('status');
    const hasil = document.getElementById('hasil-stok');

    if (!form || !input || !status || !hasil) {
        return;
    }

    const jedaDebounce = 300;
    let timer = null;
    let pengendali = null;
    let urutan = 0;

    const bangunUrl = (sertakanPartial) => {
        const url = new URL(form.action, window.location.origin);
        const cari = input.value.trim();
        const statusVal = status.value;

        if (cari !== '') {
            url.searchParams.set('cari', cari);
        }

        if (statusVal !== '') {
            url.searchParams.set('status', statusVal);
        }

        if (sertakanPartial) {
            url.searchParams.set('partial', '1');
        }

        return url;
    };

    const perbaruiAlamat = () => {
        const url = bangunUrl(false);
        window.history.replaceState(null, '', url.pathname + url.search);
    };

    const muatHasil = async () => {
        const urutanSaatIni = ++urutan;

        if (pengendali !== null) {
            pengendali.abort();
        }

        pengendali = new AbortController();
        hasil.classList.add('is-loading');
        hasil.setAttribute('aria-busy', 'true');

        try {
            const url = bangunUrl(true);
            const respons = await fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html',
                },
                signal: pengendali.signal,
                credentials: 'same-origin',
            });

            if (!respons.ok) {
                throw new Error('Gagal memuat hasil pencarian.');
            }

            const html = await respons.text();

            if (urutanSaatIni !== urutan) {
                return;
            }

            hasil.innerHTML = html;
            perbaruiAlamat();
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            // Hasil sebelumnya dibiarkan tetap tampil; submit form tetap berfungsi tanpa JS.
        } finally {
            if (urutanSaatIni === urutan) {
                hasil.classList.remove('is-loading');
                hasil.removeAttribute('aria-busy');
                pengendali = null;
            }
        }
    };

    const jadwalkanPencarian = () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => {
            timer = null;
            void muatHasil();
        }, jedaDebounce);
    };

    const cariSekarang = () => {
        window.clearTimeout(timer);
        timer = null;
        void muatHasil();
    };

    input.addEventListener('input', jadwalkanPencarian);
    status.addEventListener('change', cariSekarang);
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        cariSekarang();
    });
})();
