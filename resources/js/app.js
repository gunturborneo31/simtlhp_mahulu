// Interaksi UI global: dropdown navbar, toggle password, tutup flash message.

import { pasangPilihanCari } from './pilihan-cari';
import { pasangTabelData } from './tabel-data';
import { pasangMatriksBpk } from './matriks-bpk';
import { pasangPenomoran } from './penomoran';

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
            const kartuRekomendasi = rows.lastElementChild?.closest('[data-rekomendasi-kartu]');
            if (kartuRekomendasi) {
                perbaruiLabelJenisRekomendasi(kartuRekomendasi);
            }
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
    document.querySelectorAll('[data-blok-temuan]').forEach((blok) => {
        blok.querySelectorAll('[data-rekomendasi-kartu] [data-nomor-rekomendasi]').forEach((nomor, urutan) => {
            nomor.textContent = String(urutan + 1);
        });
    });
    document.querySelectorAll('[data-setoran]').forEach((daftar) => {
        daftar.querySelectorAll(':scope > [data-repeater-rows] > [data-setoran-row]').forEach((baris, urutan) => {
            baris.querySelector('[data-setoran-nomor]').textContent = String(urutan + 1);
        });
    });
    hitungRekapKategori();
}

function perbaruiLabelJenisRekomendasi(kartu) {
    const administrasi = kartu.querySelector('[data-jenis-rekomendasi]')?.value === 'administrasi';
    const jenis = administrasi ? 'Administrasi' : 'Uang';

    kartu.querySelectorAll('[data-pj-label]').forEach((label) => {
        label.textContent = label.dataset[`pjLabel${jenis}`];
    });
    kartu.querySelectorAll('[data-pj-total-satuan]').forEach((satuan) => {
        satuan.textContent = satuan.dataset[`pjTotalSatuan${jenis}`];
    });
    kartu.querySelectorAll('[data-pj-nilai], [data-pj-input-label-uang]').forEach((input) => {
        input.setAttribute('aria-label', input.dataset[`pjInputLabel${jenis}`]);
    });

    const keterangan = kartu.querySelector('[data-pj-keterangan]');
    if (keterangan) {
        keterangan.textContent = keterangan.dataset[`pjKeterangan${jenis}`];
    }
}

/**
 * Jumlah rekomendasi per status dari Kategori tiap rekomendasi: Selesai (S), Dalam Proses (DP),
 * Belum (B), Tidak Dapat Ditindaklanjuti (TDDAS); Sisa = Dalam Proses + Belum.
 */
function jumlahPerKategori(wadah) {
    const pilihanKategori = wadah.querySelectorAll('[data-kategori]');
    const jumlah = {};
    pilihanKategori.forEach((select) => {
        const kode = select.selectedOptions[0]?.dataset.kode;
        if (kode) {
            jumlah[kode] = (jumlah[kode] ?? 0) + 1;
        }
    });

    return {
        jumlah_rekomendasi: pilihanKategori.length,
        jumlah_selesai: jumlah.S ?? 0,
        jumlah_dalam_proses: jumlah.DP ?? 0,
        jumlah_belum_ditindaklanjuti: jumlah.B ?? 0,
        jumlah_tidak_dapat_ditindaklanjuti: jumlah.TDDAS ?? 0,
        jumlah_sisa: (jumlah.DP ?? 0) + (jumlah.B ?? 0),
    };
}

/**
 * Rekap per temuan (form temuan baru di halaman Kelola): jumlah rekomendasi per status
 * dari Kategori baris rekomendasi di dalam [data-rekap-scope] yang sama.
 */
function hitungRekapKategori() {
    document.querySelectorAll('[data-rekap-temuan]').forEach((rekap) => {
        const scope = rekap.closest('[data-rekap-scope]');
        if (!scope) {
            return;
        }

        const nilai = jumlahPerKategori(scope);
        rekap.querySelectorAll('[data-rekap-jumlah]').forEach((input) => {
            input.value = nilai[input.dataset.rekapJumlah] ?? 0;
        });
    });
    hitungAkumulasiTemuan();
}

/**
 * Akumulasi seluruh temuan di form Tambah/Edit LHP: jumlah temuan, total nilai temuan,
 * jumlah rekomendasi per status, dan nominal tindak lanjut. Nominal temuan yang memiliki penanggung jawab
 * = total kolom penanggung jawab rekomendasi Uang, Administrasi tidak dihitung (Selesai = Nilai Temuan, Dalam Proses = Nilai Selesai/Setoran, Belum = Nilai Belum);
 * temuan tanpa penanggung jawab memakai nominal tersimpannya.
 */
const KOLOM_NOMINAL_DARI_PJ = {
    nilai_selesai: 'nilai_temuan',
    nilai_dalam_proses: 'nilai_selesai',
    nilai_belum_ditindaklanjuti: 'nilai_belum',
};

function hitungAkumulasiTemuan() {
    const totalPerTemuan = hitungPenanggungJawab();

    document.querySelectorAll('[data-akumulasi-temuan]').forEach((panel) => {
        const blokTemuan = [...(panel.closest('form') ?? document).querySelectorAll('[data-blok-temuan]')].filter((blok) => !blok.closest('template'));
        const total = { jumlah_temuan: blokTemuan.length };
        const tambah = (kunci, angka) => {
            total[kunci] = (total[kunci] ?? 0) + angka;
        };

        blokTemuan.forEach((blok) => {
            Object.entries(jumlahPerKategori(blok)).forEach(([kunci, angka]) => tambah(kunci, angka));
            tambah('nilai_temuan', parseRupiah(blok.querySelector('input[name$="[nilai_temuan]"]:not([data-pj-nilai])')?.value ?? '0'));

            const pj = totalPerTemuan.get(blok);
            const tersimpan = JSON.parse(blok.dataset.nominalTersimpan || '{}');
            Object.entries(KOLOM_NOMINAL_DARI_PJ).forEach(([kolomTemuan, kolomPj]) => {
                tambah(kolomTemuan, pj && pj.jumlahBaris > 0 ? pj[`${kolomPj}_uang`] ?? 0 : Number(tersimpan[kolomTemuan]) || 0);
            });
        });

        panel.querySelectorAll('[data-akumulasi]').forEach((keluaran) => {
            const angka = total[keluaran.dataset.akumulasi] ?? 0;
            keluaran.textContent = keluaran.hasAttribute('data-akumulasi-rupiah') ? formatRupiah(angka) : String(angka);
        });
    });
}

/**
 * Daftar Penanggung Jawab per rekomendasi: nomor urut, Nilai Belum otomatis per baris, dan total Nilai Temuan /
 * Selesai-Setoran / Belum. Lalu per temuan: total penanggung jawab rekomendasi Uang dicocokkan dengan Nilai Temuan
 * temuan ([data-pj-status]); bila tidak cocok, input Nilai Temuan penanggung jawab Uang pertama diberi pesan validasi
 * agar form tidak terkirim. Penanggung jawab rekomendasi Administrasi tidak ikut pemeriksaan ini.
 *
 * @returns {Map<Element, Object>} total kolom penanggung jawab (dan jumlahBaris) per blok temuan
 */
function hitungPenanggungJawab() {
    const totalPerTemuan = new Map();

    document.querySelectorAll('[data-penanggung-jawab]').forEach((daftar) => {
        if (daftar.closest('template')) {
            return;
        }

        const baris = [...daftar.querySelectorAll('[data-pj-baris]')];
        const total = {};
        baris.forEach((tr, urutan) => {
            tr.querySelector('[data-pj-nomor]').textContent = String(urutan + 1);

            const nilaiTemuanBaris = parseRupiah(tr.querySelector('[data-pj-nilai="nilai_temuan"]').value);
            const inputSetoran = [...tr.querySelectorAll('[data-setoran-nilai]')];
            const nilaiSelesai = inputSetoran.reduce((jumlah, input) => jumlah + parseRupiah(input.value), 0);
            const nilaiBelum = bulatkanSen(nilaiTemuanBaris - nilaiSelesai);
            tr.querySelector('[data-pj-nilai="nilai_selesai"]').value = formatRupiah(nilaiSelesai);
            tr.querySelector('[data-pj-nilai="nilai_belum"]').value = formatRupiah(nilaiBelum);
            inputSetoran.forEach((input, index) => {
                input.setCustomValidity(index === 0 && nilaiBelum < 0
                    ? 'Total Nilai Selesai/Setoran tidak boleh melebihi Nilai Temuan penanggung jawab ini.'
                    : '');
            });

            total.nilai_temuan = (total.nilai_temuan ?? 0) + nilaiTemuanBaris;
            total.nilai_selesai = (total.nilai_selesai ?? 0) + nilaiSelesai;
            total.nilai_belum = (total.nilai_belum ?? 0) + nilaiBelum;
        });
        daftar.querySelectorAll('[data-pj-total]').forEach((keluaran) => {
            keluaran.textContent = formatRupiah(total[keluaran.dataset.pjTotal] ?? 0);
        });

        const blok = daftar.closest('[data-blok-temuan]');
        if (blok) {
            const totalTemuan = totalPerTemuan.get(blok) ?? { jumlahBaris: 0, inputPertama: null };
            Object.entries(total).forEach(([kolom, angka]) => {
                totalTemuan[kolom] = (totalTemuan[kolom] ?? 0) + angka;
            });
            totalTemuan.jumlahBaris += baris.length;
            const jenisRekomendasi = daftar.closest('[data-rekomendasi-kartu]')?.querySelector('[data-jenis-rekomendasi]')?.value;
            if (jenisRekomendasi !== 'administrasi') {
                totalTemuan.nilai_temuan_uang = (totalTemuan.nilai_temuan_uang ?? 0) + (total.nilai_temuan ?? 0);
                totalTemuan.nilai_selesai_uang = (totalTemuan.nilai_selesai_uang ?? 0) + (total.nilai_selesai ?? 0);
                totalTemuan.nilai_belum_uang = (totalTemuan.nilai_belum_uang ?? 0) + (total.nilai_belum ?? 0);
                totalTemuan.jumlahBarisUang = (totalTemuan.jumlahBarisUang ?? 0) + baris.length;
                totalTemuan.inputPertamaUang ??= baris[0]?.querySelector('[data-pj-nilai="nilai_temuan"]') ?? null;
            }
            totalPerTemuan.set(blok, totalTemuan);
        }
    });

    document.querySelectorAll('[data-blok-temuan]').forEach((blok) => {
        const status = blok.querySelector('[data-pj-status]');
        if (!status || blok.closest('template')) {
            return;
        }

        const totalTemuan = totalPerTemuan.get(blok) ?? { jumlahBaris: 0, jumlahBarisUang: 0, inputPertamaUang: null };
        const totalNilai = totalTemuan.nilai_temuan_uang ?? 0;
        const nilaiTemuan = parseRupiah(blok.querySelector('input[name$="[nilai_temuan]"]:not([data-pj-nilai])')?.value ?? '0');
        const selisih = bulatkanSen(nilaiTemuan - totalNilai);
        const adaBarisUang = totalTemuan.jumlahBarisUang > 0;
        const adaBaris = totalTemuan.jumlahBaris > 0;

        let pesan = 'Belum ada penanggung jawab.';
        let cocok = true;
        if (adaBarisUang) {
            cocok = selisih === 0;
            pesan = cocok
                ? `Sesuai: total Nilai Temuan penanggung jawab rekomendasi Uang Rp ${formatRupiah(totalNilai)} sama dengan Nilai Temuan temuan.`
                : `Belum sesuai: total Nilai Temuan penanggung jawab rekomendasi Uang Rp ${formatRupiah(totalNilai)}, Nilai Temuan temuan Rp ${formatRupiah(nilaiTemuan)} (${selisih > 0 ? 'kurang' : 'lebih'} Rp ${formatRupiah(Math.abs(selisih))}).`;
        } else if (adaBaris) {
            pesan = 'Pemeriksaan kesesuaian Nilai Temuan hanya berlaku untuk rekomendasi Uang.';
        }

        status.textContent = pesan;
        status.classList.toggle('text-green-700', adaBarisUang && cocok);
        status.classList.toggle('text-red-600', adaBarisUang && !cocok);
        status.classList.toggle('font-semibold', adaBarisUang);
        status.classList.toggle('text-slate-500', !adaBarisUang);

        blok.querySelectorAll('[data-pj-nilai="nilai_temuan"]').forEach((input) => {
            input.setCustomValidity(!cocok && input === totalTemuan.inputPertamaUang ? pesan : '');
        });
    });

    return totalPerTemuan;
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
    if (event.target.matches('[data-jenis-rekomendasi]')) {
        perbaruiLabelJenisRekomendasi(event.target.closest('[data-rekomendasi-kartu]'));
        hitungAkumulasiTemuan();
    }
    if (event.target.matches('[data-kategori]')) {
        hitungRekapKategori();
    }
    if (event.target.matches('input[type=file][data-maks-kb]')) {
        periksaDokumen(event.target);
    }
});

const bulatkanSen = (angka) => Math.round(angka * 100) / 100;

// Sen ditulis hanya bila ada: 1500000 → "1.500.000", 1500000.5 → "1.500.000,50".
const formatRupiah = (angka) => {
    const nilai = bulatkanSen(angka);
    return (nilai < 0 ? '-' : '') + Math.abs(nilai).toLocaleString('id-ID', { minimumFractionDigits: Number.isInteger(nilai) ? 0 : 2, maximumFractionDigits: 2 });
};

// Titik = pemisah ribuan, koma = sen: "1.500.000,50" → 1500000.5.
const parseRupiah = (teks) => {
    const [bulat, sen = ''] = String(teks).replace(/[^\d,]/g, '').split(',');
    return Number(`${bulat || 0}.${sen.slice(0, 2) || 0}`);
};

// Nilai mentah dari server atau hasil tempel memakai titik desimal: "1500000.50" → "1500000,50".
const titikDesimalKeKoma = (teks) => teks.trim().replace(/^(-?\d+)\.(\d{1,2})$/, '$1,$2');

/**
 * Format ulang input rupiah menjadi "1.500.000" (atau "1.500.000,50") sambil menjaga posisi kursor
 * (dihitung dari jumlah digit/koma di kiri kursor).
 */
function formatInputRupiah(input) {
    const sebelumKursor = input.value.slice(0, input.selectionStart ?? input.value.length).replace(/[^\d,]/g, '').length;
    const [bulat, ...sen] = input.value.replace(/[^\d,]/g, '').split(',');
    const teksSen = sen.length > 0 ? `,${sen.join('').slice(0, 2)}` : '';

    input.value = bulat === '' && teksSen === '' ? '' : formatRupiah(Number(bulat || 0)) + teksSen;

    let posisi = 0;
    for (let dilewati = 0; posisi < input.value.length && dilewati < sebelumKursor; posisi++) {
        if (/[\d,]/.test(input.value[posisi])) {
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
    document.querySelectorAll('[data-rupiah]').forEach((input) => {
        input.value = titikDesimalKeKoma(input.value);
        formatInputRupiah(input);
    });
    document.querySelectorAll('[data-tpgr-row]').forEach(hitungSisaTpgr);
    document.querySelectorAll('[data-rekomendasi-kartu]').forEach(perbaruiLabelJenisRekomendasi);
    updateRepeaterCount();
    document.querySelectorAll('table[data-datatable]').forEach(pasangTabelData);
    pasangMatriksBpk();
    document.querySelectorAll('select[data-searchable]').forEach(pasangPilihanCari);
    pasangPenomoran();
});

document.addEventListener('input', (event) => {
    if (event.target.matches('[data-rupiah]')) {
        if (event.inputType === 'insertFromPaste') {
            event.target.value = titikDesimalKeKoma(event.target.value);
        }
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

// Klik ganda pada Simpan mengirim form dua kali (data ganda, atau kiriman kedua menimpa yang pertama).
// Dipasang di fase capture agar kiriman kedua berhenti sebelum listener form lain berjalan.
const JEDA_KIRIM_ULANG = 30000;

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.method !== 'post') {
        return;
    }
    if (Date.now() - Number(form.dataset.dikirimPada || 0) < JEDA_KIRIM_ULANG) {
        event.preventDefault();
        event.stopImmediatePropagation();
        return;
    }
    form.dataset.dikirimPada = String(Date.now());
}, true);

window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-dikirim-pada]').forEach((form) => delete form.dataset.dikirimPada);
});
