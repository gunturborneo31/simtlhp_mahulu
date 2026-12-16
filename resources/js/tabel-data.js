// Tabel daftar ala DataTables (PRD §7): "Tampilkan N data", pencarian, dan paginasi.
// Dipasang pada <table data-datatable>; hanya baris langsung di <tbody> pertama yang
// diolah, sehingga tabel bersarang di dalam sel tidak ikut terpotong.

const PILIHAN_JUMLAH = [10, 25, 50, 100];
const KELAS_TOMBOL = 'min-w-8 rounded border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40';
const KELAS_TOMBOL_AKTIF = 'min-w-8 rounded border border-sky-600 bg-sky-600 px-2 py-1 text-xs font-semibold text-white';

function buatElemen(tag, kelas, isi = '') {
    const elemen = document.createElement(tag);
    elemen.className = kelas;
    elemen.innerHTML = isi;
    return elemen;
}

/**
 * Nomor halaman yang ditampilkan: pertama, terakhir, dan sekitar halaman aktif.
 * Celah diisi null (ditampilkan sebagai "…").
 */
function daftarHalaman(aktif, total) {
    const halaman = [];
    for (let nomor = 1; nomor <= total; nomor++) {
        if (nomor === 1 || nomor === total || Math.abs(nomor - aktif) <= 1) {
            halaman.push(nomor);
        } else if (halaman[halaman.length - 1] !== null) {
            halaman.push(null);
        }
    }
    return halaman;
}

export function pasangTabelData(tabel) {
    const tbody = tabel.tBodies[0];
    if (!tbody || tabel.dataset.datatableReady) {
        return;
    }
    tabel.dataset.datatableReady = '1';

    const semuaBaris = [...tbody.rows];
    const barisKosong = semuaBaris.length === 1 && semuaBaris[0].cells.length === 1 && semuaBaris[0].cells[0].colSpan > 1;
    if (barisKosong) {
        return;
    }

    const kolom = tabel.tHead?.rows[0]?.cells.length ?? 1;
    const barisTidakDitemukan = buatElemen('tr', 'hidden', `<td colspan="${kolom}" class="px-3 py-6 text-center font-semibold text-slate-500">--- Data tidak ditemukan ----</td>`);
    tbody.append(barisTidakDitemukan);

    const status = { perHalaman: PILIHAN_JUMLAH[0], halaman: 1, kataKunci: '' };
    const wadahTabel = tabel.closest('.overflow-x-auto') ?? tabel;

    const atas = buatElemen('div', 'mb-3 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600');
    const pilihJumlah = buatElemen('select', 'rounded-lg border border-slate-300 bg-white px-2 py-1 text-sm',
        PILIHAN_JUMLAH.map((jumlah) => `<option value="${jumlah}">${jumlah}</option>`).join(''));
    const labelJumlah = buatElemen('label', 'flex items-center gap-2', 'Tampilkan ');
    labelJumlah.append(pilihJumlah, ' data');
    const kotakCari = buatElemen('input', 'w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-200 sm:w-64');
    kotakCari.type = 'search';
    kotakCari.placeholder = 'Cari...';
    kotakCari.setAttribute('aria-label', 'Cari data');
    atas.append(labelJumlah, kotakCari);

    const bawah = buatElemen('div', 'mt-3 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600');
    const info = buatElemen('p', '');
    const navigasi = buatElemen('div', 'flex flex-wrap items-center gap-1');
    bawah.append(info, navigasi);

    wadahTabel.before(atas);
    wadahTabel.after(bawah);

    function tombol(label, halaman, { aktif = false, nonaktif = false } = {}) {
        const elemen = buatElemen('button', aktif ? KELAS_TOMBOL_AKTIF : KELAS_TOMBOL, label);
        elemen.type = 'button';
        elemen.disabled = nonaktif;
        elemen.addEventListener('click', () => {
            status.halaman = halaman;
            tampilkan();
        });
        return elemen;
    }

    function tampilkan() {
        const kataKunci = status.kataKunci.toLowerCase();
        const cocok = semuaBaris.filter((baris) => baris.textContent.toLowerCase().includes(kataKunci));
        const totalHalaman = Math.max(1, Math.ceil(cocok.length / status.perHalaman));
        status.halaman = Math.min(status.halaman, totalHalaman);

        const awal = (status.halaman - 1) * status.perHalaman;
        const tampil = new Set(cocok.slice(awal, awal + status.perHalaman));
        semuaBaris.forEach((baris) => baris.classList.toggle('hidden', !tampil.has(baris)));
        barisTidakDitemukan.classList.toggle('hidden', cocok.length > 0);

        info.textContent = cocok.length === 0
            ? 'Menampilkan 0 data'
            : `Menampilkan ${awal + 1}–${awal + tampil.size} dari ${cocok.length} data`
                + (cocok.length < semuaBaris.length ? ` (disaring dari ${semuaBaris.length} data)` : '');

        navigasi.replaceChildren(
            tombol('Prev', status.halaman - 1, { nonaktif: status.halaman === 1 }),
            ...daftarHalaman(status.halaman, totalHalaman).map((nomor) => (nomor === null
                ? buatElemen('span', 'px-1 text-slate-400', '…')
                : tombol(String(nomor), nomor, { aktif: nomor === status.halaman }))),
            tombol('Next', status.halaman + 1, { nonaktif: status.halaman === totalHalaman }),
        );
    }

    pilihJumlah.addEventListener('change', () => {
        status.perHalaman = parseInt(pilihJumlah.value, 10);
        status.halaman = 1;
        tampilkan();
    });
    kotakCari.addEventListener('input', () => {
        status.kataKunci = kotakCari.value.trim();
        status.halaman = 1;
        tampilkan();
    });

    tampilkan();
}
