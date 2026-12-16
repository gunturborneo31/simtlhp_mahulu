// Dropdown yang bisa dicari (PRD: "dropdown searchable untuk master berjumlah banyak").
// Dipasang pada <select data-searchable>: kotak pencarian di atasnya menyaring opsi.
// Opsi disusun ulang (bukan sekadar disembunyikan) agar berfungsi juga di Safari.

export function pasangPilihanCari(select) {
    if (select.dataset.searchableReady || select.disabled) {
        return;
    }
    select.dataset.searchableReady = '1';

    const semuaOpsi = [...select.options].map((opsi) => ({ value: opsi.value, text: opsi.text }));

    const kotakCari = document.createElement('input');
    kotakCari.type = 'search';
    kotakCari.placeholder = 'Ketik untuk mencari...';
    kotakCari.setAttribute('aria-label', 'Cari pilihan');
    kotakCari.className = 'mb-1 w-full rounded-lg border border-dashed border-slate-300 px-3 py-1.5 text-xs focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200';

    kotakCari.addEventListener('input', () => {
        const kataKunci = kotakCari.value.trim().toLowerCase();
        const nilaiTerpilih = select.value;
        const cocok = semuaOpsi.filter((opsi) => opsi.value === ''
            || opsi.value === nilaiTerpilih
            || opsi.text.toLowerCase().includes(kataKunci));

        select.replaceChildren(...cocok.map((opsi) => new Option(opsi.text, opsi.value, false, opsi.value === nilaiTerpilih)));

        // Satu-satunya hasil langsung dipilih agar cukup mengetik lalu lanjut.
        const hasil = cocok.filter((opsi) => opsi.value !== '');
        if (kataKunci && hasil.length === 1) {
            select.value = hasil[0].value;
        }
    });

    select.before(kotakCari);
}
