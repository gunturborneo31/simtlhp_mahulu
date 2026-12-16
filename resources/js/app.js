// Interaksi UI global: dropdown navbar, toggle password, tutup flash message.

import { pasangPilihanCari } from './pilihan-cari';
import { pasangTabelData } from './tabel-data';
import { pasangMatriksBpk } from './matriks-bpk';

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
            updateRepeaterCount();
        }
    }

    const removeButton = event.target.closest('[data-repeater-remove]');
    // Baris/blok yang sudah tersimpan (form Edit LHP) akan dihapus permanen saat Simpan, jadi minta konfirmasi.
    if (removeButton && (!removeButton.dataset.konfirmasiHapus || window.confirm(removeButton.dataset.konfirmasiHapus))) {
        const rows = removeButton.closest('[data-repeater-rows]');
        removeButton.closest('[data-repeater-row]')?.remove();
        updateRepeaterCount();
    }
});

function updateRepeaterCount() {
    document.querySelectorAll('[data-blok-temuan] [data-nomor-temuan]').forEach((nomor, urutan) => {
        nomor.textContent = String(urutan + 1);
    });
    hitungRekapKategori();
}

/**
 * Rekap per temuan: Jumlah Rekomendasi/Selesai/Dalam Proses/Belum/TDDAS dihitung dari
 * Kategori tiap baris rekomendasi di dalam [data-rekap-scope] yang sama; Sisa = Dalam Proses + Belum.
 */
function hitungRekapKategori() {
    document.querySelectorAll('[data-rekap-temuan]').forEach((rekap) => {
        const scope = rekap.closest('[data-rekap-scope]');
        if (!scope) {
            return;
        }

        const pilihanKategori = scope.querySelectorAll('[data-kategori]');
        const jumlah = {};
        pilihanKategori.forEach((select) => {
            const kode = select.selectedOptions[0]?.dataset.kode;
            if (kode) {
                jumlah[kode] = (jumlah[kode] ?? 0) + 1;
            }
        });

        const nilai = {
            jumlah_rekomendasi: pilihanKategori.length,
            jumlah_selesai: jumlah.S ?? 0,
            jumlah_dalam_proses: jumlah.DP ?? 0,
            jumlah_belum_ditindaklanjuti: jumlah.B ?? 0,
            jumlah_tidak_dapat_ditindaklanjuti: jumlah.TDDAS ?? 0,
            jumlah_sisa: (jumlah.DP ?? 0) + (jumlah.B ?? 0),
        };
        rekap.querySelectorAll('[data-rekap-jumlah]').forEach((input) => {
            input.value = nilai[input.dataset.rekapJumlah] ?? 0;
        });
    });
    hitungAkumulasiTemuan();
}

/**
 * Akumulasi seluruh temuan di form Tambah LHP: jumlah temuan, total nilai temuan,
 * jumlah rekomendasi per status, dan nominal tindak lanjut.
 */
function hitungAkumulasiTemuan() {
    // Lebih dulu: nominal tindak lanjut temuan bisa berubah dari total penanggung jawab.
    hitungPenanggungJawab();

    document.querySelectorAll('[data-akumulasi-temuan]').forEach((panel) => {
        const blokTemuan = [...(panel.closest('form') ?? document).querySelectorAll('[data-blok-temuan]')].filter((blok) => !blok.closest('template'));
        const total = { jumlah_temuan: blokTemuan.length };
        const tambah = (kunci, angka) => {
            total[kunci] = (total[kunci] ?? 0) + angka;
        };

        blokTemuan.forEach((blok) => {
            blok.querySelectorAll('[data-rekap-jumlah]').forEach((input) => tambah(input.dataset.rekapJumlah, Number(input.value) || 0));
            // Nilai per penanggung jawab tidak ikut dijumlah: totalnya sudah sama dengan Nilai Temuan temuan.
            blok.querySelectorAll('input[data-rupiah][name]:not([data-pj-nilai])').forEach((input) => {
                const kolom = input.name.match(/\[(nilai_[a-z_]+)\]$/)?.[1];
                if (kolom) {
                    tambah(kolom, parseRupiah(input.value));
                }
            });
        });

        panel.querySelectorAll('[data-akumulasi]').forEach((keluaran) => {
            const angka = total[keluaran.dataset.akumulasi] ?? 0;
            keluaran.textContent = keluaran.hasAttribute('data-akumulasi-rupiah') ? formatRupiah(angka) : String(angka);
        });
    });
}

/**
 * Daftar Penanggung Jawab per temuan: nomor urut, Nilai Belum otomatis per baris, total Nilai Temuan / Selesai-Setoran / Belum,
 * dan kecocokan total Nilai Temuan dengan Nilai Temuan temuan.
 * Bila tidak cocok, input Nilai Temuan pertama diberi pesan validasi agar form tidak terkirim.
 */
function hitungPenanggungJawab() {
    document.querySelectorAll('[data-penanggung-jawab]').forEach((daftar) => {
        if (daftar.closest('template')) {
            return;
        }

        const baris = [...daftar.querySelectorAll('[data-pj-baris]')].filter((tr) => !tr.closest('template'));
        const total = {};
        baris.forEach((tr, urutan) => {
            tr.querySelector('[data-pj-nomor]').textContent = String(urutan + 1);

            // Nilai Belum otomatis = Nilai Temuan - Nilai Selesai/Setoran; setoran tidak boleh melebihi nilai temuan.
            const nilaiTemuanBaris = parseRupiah(tr.querySelector('[data-pj-nilai="nilai_temuan"]').value);
            const selesai = tr.querySelector('[data-pj-nilai="nilai_selesai"]');
            const belum = nilaiTemuanBaris - parseRupiah(selesai.value);
            tr.querySelector('[data-pj-nilai="nilai_belum"]').value = formatRupiah(belum);
            selesai.setCustomValidity(belum < 0 ? 'Nilai Selesai/Setoran tidak boleh melebihi Nilai Temuan penanggung jawab ini.' : '');

            tr.querySelectorAll('[data-pj-nilai]').forEach((input) => {
                const angka = input.dataset.pjNilai === 'nilai_belum' ? belum : parseRupiah(input.value);
                total[input.dataset.pjNilai] = (total[input.dataset.pjNilai] ?? 0) + angka;
            });
        });
        daftar.querySelectorAll('[data-pj-total]').forEach((keluaran) => {
            keluaran.textContent = formatRupiah(total[keluaran.dataset.pjTotal] ?? 0);
        });

        // Nominal tindak lanjut temuan = total kolom penanggung jawab bila ada penanggung jawab (hanya-baca):
        // Selesai = total Nilai Temuan, Dalam Proses = total Nilai Selesai/Setoran, Belum = total Nilai Belum.
        daftar.closest('[data-blok-temuan]')?.querySelectorAll('[data-rekap-dari-pj]').forEach((input) => {
            input.readOnly = baris.length > 0;
            input.tabIndex = baris.length > 0 ? -1 : 0;
            input.classList.toggle('bg-slate-50', baris.length > 0);
            if (baris.length > 0) {
                input.value = formatRupiah(total[input.dataset.rekapDariPj] ?? 0);
            }
        });

        const totalTemuan = total.nilai_temuan ?? 0;
        const nilaiTemuan = parseRupiah(daftar.closest('[data-blok-temuan]')?.querySelector('input[name$="[nilai_temuan]"]:not([data-pj-nilai])')?.value ?? '0');
        const selisih = nilaiTemuan - totalTemuan;

        let pesan = 'Belum ada penanggung jawab.';
        let cocok = true;
        if (baris.length > 0) {
            cocok = selisih === 0;
            pesan = cocok
                ? `Sesuai: total Nilai Temuan Rp ${formatRupiah(totalTemuan)} sama dengan Nilai Temuan temuan.`
                : `Belum sesuai: total Nilai Temuan Rp ${formatRupiah(totalTemuan)}, Nilai Temuan temuan Rp ${formatRupiah(nilaiTemuan)} (${selisih > 0 ? 'kurang' : 'lebih'} Rp ${formatRupiah(Math.abs(selisih))}).`;
        }

        const status = daftar.querySelector('[data-pj-status]');
        status.textContent = pesan;
        status.classList.toggle('text-green-700', baris.length > 0 && cocok);
        status.classList.toggle('text-red-600', !cocok);
        status.classList.toggle('font-semibold', baris.length > 0);
        status.classList.toggle('text-slate-500', baris.length === 0);

        baris.map((tr) => tr.querySelector('[data-pj-nilai="nilai_temuan"]'))
            .forEach((input, urutan) => input.setCustomValidity(!cocok && urutan === 0 ? pesan : ''));
    });
}

// Dokumen ditolak langsung saat dipilih (tipe / ukuran), supaya isian form tidak hilang karena ditolak server.
function periksaDokumen(input) {
    const info = input.nextElementSibling?.matches('[data-dokumen-info]') ? input.nextElementSibling : null;
    const diizinkan = input.accept.split(',').map((e) => e.trim().replace('.', '').toLowerCase());
    const maksKb = Number(input.dataset.maksKb);
    let pesan = '';

    // Input "multiple" (Upload LHP) diperiksa per file; satu file salah membatalkan pilihan.
    for (const berkas of input.files ?? []) {
        const ekstensi = berkas.name.split('.').pop().toLowerCase();
        if (!diizinkan.includes(ekstensi)) {
            pesan = `Tipe berkas .${ekstensi} (${berkas.name}) tidak diizinkan.`;
        } else if (maksKb && berkas.size > maksKb * 1024) {
            pesan = `Berkas ${berkas.name} ${(berkas.size / 1024 / 1024).toLocaleString('id-ID', { maximumFractionDigits: 1 })} MB melebihi batas ${info?.dataset.batas ?? ''}.`;
        }
        if (pesan) {
            break;
        }
    }

    if (pesan) {
        input.value = '';
    }
    if (info) {
        const jumlah = input.multiple && input.files?.length > 1 ? `${input.files.length} file dipilih · ` : '';
        info.textContent = pesan || jumlah + info.dataset.teksAwal;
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
    pasangMatriksBpk();
    document.querySelectorAll('select[data-searchable]').forEach(pasangPilihanCari);
});

document.addEventListener('input', (event) => {
    if (event.target.matches('[data-rupiah]')) {
        formatInputRupiah(event.target);
        if (event.target.closest('[data-blok-temuan]')) {
            hitungAkumulasiTemuan();
        }
    }

    const tpgrRow = event.target.closest('[data-tpgr-row]');
    if (tpgrRow && event.target.matches('[data-tpgr-nilai], [data-tpgr-ditarik]')) {
        hitungSisaTpgr(tpgrRow);
    }
});
