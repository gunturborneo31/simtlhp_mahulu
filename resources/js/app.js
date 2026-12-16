// Interaksi UI global: dropdown navbar, toggle password, tutup flash message.

import { pasangPilihanCari } from './pilihan-cari';
import { pasangTabelData } from './tabel-data';

document.addEventListener('click', (event) => {
    const navToggle = event.target.closest('[data-nav-toggle]');
    if (navToggle) {
        const nav = document.querySelector('[data-nav]');
        nav?.classList.toggle('hidden');
        nav?.classList.toggle('flex');
        navToggle.setAttribute('aria-expanded', nav?.classList.contains('flex') ? 'true' : 'false');
    }

    const toggle = event.target.closest('[data-dropdown-toggle]');

    document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
        if (!toggle || menu !== toggle.parentElement.querySelector('[data-dropdown-menu]')) {
            menu.classList.add('hidden');
        }
    });

    if (toggle) {
        toggle.parentElement.querySelector('[data-dropdown-menu]')?.classList.toggle('hidden');
    }

    const passwordToggle = event.target.closest('[data-toggle-password]');
    if (passwordToggle) {
        const input = document.getElementById(passwordToggle.dataset.togglePassword);
        if (input) {
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    }

    const flashClose = event.target.closest('[data-flash-close]');
    if (flashClose) {
        flashClose.closest('[data-flash]')?.remove();
    }

    const deleteButton = event.target.closest('[data-delete]');
    if (deleteButton) {
        const modal = document.querySelector('[data-delete-modal]');
        if (modal) {
            modal.querySelector('[data-delete-form]').action = deleteButton.dataset.deleteAction;
            modal.querySelector('[data-delete-modal-name]').textContent = deleteButton.dataset.deleteName;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    const modalClose = event.target.closest('[data-modal-close]');
    const modalSelector = '[data-delete-modal], [data-ajukan-modal], [data-validasi-modal]';
    const overlay = event.target.matches(modalSelector) ? event.target : null;
    if (modalClose || overlay) {
        const modal = modalClose?.closest(modalSelector) ?? overlay;
        modal?.classList.add('hidden');
        modal?.classList.remove('flex');
    }

    const ajukanButton = event.target.closest('[data-ajukan]');
    if (ajukanButton) {
        const modal = document.querySelector('[data-ajukan-modal]');
        if (modal) {
            modal.querySelector('[data-ajukan-form]').action = ajukanButton.dataset.ajukanAction;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    const showButton = event.target.closest('[data-show-target]');
    if (showButton) {
        const target = document.querySelector(showButton.dataset.showTarget);
        target?.classList.remove('hidden');
        target?.querySelector('input, textarea, select')?.focus();
    }

    const validasiButton = event.target.closest('[data-validasi]');
    if (validasiButton) {
        const modal = document.querySelector('[data-validasi-modal]');
        if (modal) {
            const form = modal.querySelector('[data-validasi-form]');
            form.reset();
            form.action = validasiButton.dataset.validasiAction;
            modal.querySelector('[data-validasi-modal-judul]').textContent = validasiButton.dataset.validasiJudul;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    const addButton = event.target.closest('[data-repeater-add]');
    if (addButton) {
        // Repeater boleh lebih dari satu per halaman dan bersarang: setiap tombol
        // memakai template & baris milik [data-repeater] terdekatnya.
        const scope = addButton.closest('[data-repeater]') ?? document;
        const milikScope = (selector) => [...scope.querySelectorAll(selector)]
            .find((element) => (element.closest('[data-repeater]') ?? document) === scope);
        const template = milikScope('template[data-repeater-template]');
        const rows = milikScope('[data-repeater-rows]');
        if (template && rows) {
            // Index selalu naik (tidak memakai jumlah baris) agar baris yang dihapus
            // di tengah tidak membuat nama input baru bertabrakan dengan baris lain.
            const index = Number.isNaN(parseInt(rows.dataset.nextIndex, 10))
                ? rows.querySelectorAll(':scope > [data-repeater-row]').length
                : parseInt(rows.dataset.nextIndex, 10);
            const placeholder = scope.dataset?.repeaterPlaceholder ?? '__INDEX__';
            rows.dataset.nextIndex = String(index + 1);
            rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll(placeholder, String(index)));
            rows.lastElementChild?.querySelectorAll('select[data-searchable]').forEach(pasangPilihanCari);
            rows.lastElementChild?.querySelector('input:not([type=hidden]), textarea, select')?.focus();
            updateRepeaterCount(rows);
        }
    }

    const removeButton = event.target.closest('[data-repeater-remove]');
    if (removeButton) {
        const rows = removeButton.closest('[data-repeater-rows]');
        removeButton.closest('[data-repeater-row]')?.remove();
        updateRepeaterCount(rows);
    }
});

function updateRepeaterCount(rows) {
    const counter = document.querySelector('[data-repeater-count]');
    if (counter && rows) {
        counter.value = rows.querySelectorAll('[data-repeater-row]').length;
    }
    hitungRekapKategori();
}

/**
 * Hitung Jumlah Selesai/Dalam Proses/Belum/TDDAS dari Kategori tiap baris
 * rekomendasi; Sisa = Dalam Proses + Belum. Hanya aktif di form Tambah LHP.
 */
function hitungRekapKategori() {
    const pilihanKategori = document.querySelectorAll('[data-repeater-rows] [data-kategori]');
    if (pilihanKategori.length === 0) {
        return;
    }

    const jumlah = {};
    pilihanKategori.forEach((select) => {
        const kode = select.selectedOptions[0]?.dataset.kode;
        if (kode) {
            jumlah[kode] = (jumlah[kode] ?? 0) + 1;
        }
    });

    document.querySelectorAll('[data-rekap-kategori]').forEach((input) => {
        input.value = jumlah[input.dataset.rekapKategori] ?? 0;
    });

    const sisa = document.querySelector('[data-rekap-sisa]');
    if (sisa) {
        sisa.value = (jumlah.DP ?? 0) + (jumlah.B ?? 0);
    }
}

// Dokumen ditolak langsung saat dipilih (tipe / ukuran), supaya isian form tidak hilang karena ditolak server.
function periksaDokumen(input) {
    const info = input.nextElementSibling?.matches('[data-dokumen-info]') ? input.nextElementSibling : null;
    const berkas = input.files?.[0];
    let pesan = '';

    if (berkas) {
        const ekstensi = berkas.name.split('.').pop().toLowerCase();
        const diizinkan = input.accept.split(',').map((e) => e.trim().replace('.', '').toLowerCase());
        const maksKb = Number(input.dataset.maksKb);

        if (!diizinkan.includes(ekstensi)) {
            pesan = `Tipe berkas .${ekstensi} tidak diizinkan.`;
        } else if (maksKb && berkas.size > maksKb * 1024) {
            pesan = `Berkas ${(berkas.size / 1024 / 1024).toLocaleString('id-ID', { maximumFractionDigits: 1 })} MB melebihi batas ${info?.dataset.batas ?? ''}.`;
        }
    }

    if (pesan) {
        input.value = '';
    }
    if (info) {
        info.textContent = pesan || info.dataset.teksAwal;
        info.classList.toggle('text-red-600', pesan !== '');
        info.classList.toggle('font-semibold', pesan !== '');
        info.classList.toggle('text-slate-500', pesan === '');
    }
}

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-kategori]')) {
        hitungRekapKategori();
    }
    if (event.target.matches('input[type=file][data-maks-kb]')) {
        periksaDokumen(event.target);
    }
});

const formatRupiah = (angka) => (angka < 0 ? '-' : '') + Math.abs(angka).toLocaleString('id-ID', { maximumFractionDigits: 0 });

const parseRupiah = (teks) => parseInt(String(teks).replace(/\D/g, ''), 10) || 0;

/**
 * Format ulang input rupiah menjadi "1.500.000" sambil menjaga posisi kursor
 * (dihitung dari jumlah digit di kiri kursor).
 */
function formatInputRupiah(input) {
    const digitSebelumKursor = input.value.slice(0, input.selectionStart ?? input.value.length).replace(/\D/g, '').length;
    const digit = input.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');

    input.value = digit === '' ? '' : formatRupiah(parseInt(digit, 10));

    let posisi = 0;
    for (let dilewati = 0; posisi < input.value.length && dilewati < digitSebelumKursor; posisi++) {
        if (/\d/.test(input.value[posisi])) {
            dilewati++;
        }
    }
    if (document.activeElement === input) {
        input.setSelectionRange(posisi, posisi);
    }
}

function hitungSisaTpgr(row) {
    const nilai = parseRupiah(row.querySelector('[data-tpgr-nilai]').value);
    const ditarik = parseRupiah(row.querySelector('[data-tpgr-ditarik]').value);
    row.querySelector('[data-tpgr-sisa]').value = formatRupiah(nilai - ditarik);
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-rupiah]').forEach(formatInputRupiah);
    document.querySelectorAll('[data-tpgr-row]').forEach(hitungSisaTpgr);
    hitungRekapKategori();
    document.querySelectorAll('table[data-datatable]').forEach(pasangTabelData);
    document.querySelectorAll('select[data-searchable]').forEach(pasangPilihanCari);
});

document.addEventListener('input', (event) => {
    if (event.target.matches('[data-rupiah]')) {
        formatInputRupiah(event.target);
    }

    const tpgrRow = event.target.closest('[data-tpgr-row]');
    if (tpgrRow && event.target.matches('[data-tpgr-nilai], [data-tpgr-ditarik]')) {
        hitungSisaTpgr(tpgrRow);
    }
});
