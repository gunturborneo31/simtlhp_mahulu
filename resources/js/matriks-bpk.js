// Matriks Pemantauan Tindak Lanjut pada form Tambah & Edit LHP BPK RI, berbentuk tabel seperti file Excel
// (Lampiran 1): satu <tbody> per temuan, satu baris per rekomendasi, sel temuan digabung ke bawah.
// Menangani tambah/hapus baris, pilihan LHP, isi dari file Excel, baris Jumlah, dan pengiriman JSON.

const STATUS = ['sesuai', 'belum_sesuai', 'belum_ditindaklanjuti', 'tddas'];
const LABEL_STATUS = { sesuai: 'Sesuai', belum_sesuai: 'Belum Sesuai', belum_ditindaklanjuti: 'Belum Ditindaklanjuti', tddas: 'Tidak Dapat Ditindaklanjuti' };

// Form Edit: baris yang sudah tersimpan akan dihapus permanen (beserta berkasnya) saat Simpan.
const KONFIRMASI_HAPUS = 'Data ini sudah tersimpan dan akan dihapus permanen beserta berkasnya saat Simpan. Lanjutkan?';

// Rupiah sampai sen: 148705200.96 → "148.705.200,96", 1500000 → "1.500.000,00".
const formatAngka = (angka) => Number(angka || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

// "1.500.000,50" atau "1500000.50" → 1500000.5
const bacaSatuAngka = (teks) => {
    const bersih = String(teks ?? '').trim();
    if (/^-?\d{1,3}(\.\d{3})+(,\d+)?$|^-?\d+,\d+$/.test(bersih)) {
        return parseFloat(bersih.replace(/\./g, '').replace(',', '.')) || 0;
    }
    return parseFloat(bersih) || 0;
};

// Seperti rumus Excel: "1.000.000+500.000-250.000" → 1250000. Angka tunggal dibaca seperti biasa.
const bacaAngka = (teks) => {
    const suku = String(teks ?? '').replace(/\s+/g, '').match(/[+-]?[^+-]+/g) ?? [];
    const total = suku.reduce((jumlah, bagian) => (bagian.startsWith('-')
        ? jumlah - bacaSatuAngka(bagian.slice(1))
        : jumlah + bacaSatuAngka(bagian.replace(/^\+/, ''))), 0);
    return Math.round(total * 100) / 100;
};

// Isian nilai yang masih berupa penjumlahan (mengandung + atau - di tengah).
const adaRumus = (teks) => /\d\s*[+-]\s*[\d.,]/.test(String(teks ?? ''));

// Saat kursor keluar dari isian nilai: "1.000+500" diganti hasilnya "1.500" (rumus disimpan
// di data-rumus agar tampil lagi saat isian diklik, seperti Excel), lalu kolom 12 & Jumlah dihitung ulang.
// Pratinjau "= total" di bawah isian selama rumus sedang diketik.
function pratinjauRumus(input) {
    let pratinjau = input.nextElementSibling?.matches('[data-pratinjau-rumus]') ? input.nextElementSibling : null;
    if (!adaRumus(input.value)) {
        pratinjau?.remove();
        return;
    }
    if (!pratinjau) {
        pratinjau = Object.assign(document.createElement('div'), {
            className: 'border-t border-dashed border-sky-200 bg-sky-50 px-1.5 py-0.5 text-right text-[11px] font-semibold text-sky-700',
            title: 'Tekan Enter atau klik di luar kolom untuk memakai total ini',
        });
        pratinjau.dataset.pratinjauRumus = '';
        input.after(pratinjau);
    }
    pratinjau.textContent = `= ${formatAngka(bacaAngka(input.value))}`;
}

// Isian nilai tanpa rumus dirapikan ke format rupiah sampai sen (mis. "148705200.96" → "148.705.200,96").
function rapikanRupiah(input) {
    if (String(input.value ?? '').trim() === '' || adaRumus(input.value)) {
        return false;
    }
    const rapi = formatAngka(bacaAngka(input.value));
    if (rapi === input.value) {
        return false;
    }
    input.value = rapi;
    return true;
}

function hitungRumus(input) {
    if (!adaRumus(input.value)) {
        pratinjauRumus(input);
        if (rapikanRupiah(input)) {
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }
        return;
    }
    input.dataset.rumus = input.value.replace(/\s+/g, '');
    input.value = formatAngka(bacaAngka(input.value));
    input.dataset.hasilRumus = input.value;
    pratinjauRumus(input);
    input.dispatchEvent(new Event('input', { bubbles: true }));
}

function pilihanLhp() {
    return [...document.querySelectorAll('[name^="lhp["][name$="[nomor_lhp]"]')].map((input, urutan) => ({
        kunci: input.name.match(/^lhp\[([^\]]+)\]/)[1],
        label: input.value.trim() || `LHP baris ${urutan + 1}`,
    }));
}

function segarkanPilihanLhp(matriks) {
    const daftar = pilihanLhp();
    matriks.querySelectorAll('select[data-pilih-lhp]').forEach((select) => {
        const terpilih = select.value || select.dataset.terpilih;
        select.innerHTML = '';
        daftar.forEach(({ kunci, label }) => select.add(new Option(label, kunci)));
        select.value = daftar.some(({ kunci }) => kunci === terpilih) ? terpilih : (daftar[0]?.kunci ?? '');
        // Dengan satu LHP pilihan tidak perlu ditampilkan, cukup terisi otomatis.
        select.closest('[data-pilih-lhp-wadah]')?.classList.toggle('hidden', daftar.length < 2);
    });

    const judul = document.querySelector('[name^="lhp["][name$="[judul_laporan]"]')?.value.trim();
    matriks.querySelector('[data-matriks-judul]').textContent = judul ?? '';
}

function rapikan(matriks) {
    const blokTemuan = matriks.querySelectorAll('[data-matriks-temuan]');
    matriks.querySelector('[data-matriks-kosong]').classList.toggle('hidden', blokTemuan.length > 0);
    blokTemuan.forEach((blok, urutan) => {
        blok.querySelector('[data-matriks-nomor]').textContent = String(urutan + 1);
        const jumlahBaris = blok.querySelectorAll('[data-matriks-rekomendasi]').length;
        blok.querySelectorAll('[data-sel-temuan]').forEach((sel) => {
            sel.rowSpan = jumlahBaris;
        });
    });
    hitungJumlah(matriks);
}

// Peringatan (tidak menghalangi Simpan) bila Jml/Nilai per status tidak cocok dengan rekomendasinya.
// Aturannya sama dengan LhpBpkRiTemuanRekomendasi::peringatanPemantauan().
function periksaBaris(baris) {
    const kotak = baris.querySelector('[data-matriks-peringatan]');
    if (!kotak) {
        return;
    }
    const sen = (kunci) => Math.round(bacaAngka(baris.querySelector(`[data-matriks-nilai="${kunci}"]`)?.value) * 100);
    const jml = (kunci) => parseInt(baris.querySelector(`[data-matriks-jml="${kunci}"]`)?.value, 10) || 0;
    const totalJml = STATUS.reduce((total, status) => total + jml(status), 0);
    const totalNilai = STATUS.reduce((total, status) => total + sen(status), 0);
    const jumlahRekomendasi = jml('rekomendasi') || 1;
    const pesan = [];

    if (totalJml > 0 && totalJml !== jumlahRekomendasi) {
        pesan.push(`Total Jml per status (${totalJml}) tidak sama dengan Jml Rekomendasi (${jumlahRekomendasi}).`);
    }
    if (totalNilai > 0) {
        if (totalNilai !== sen('rekomendasi')) {
            pesan.push(`Total Nilai per status (${formatAngka(totalNilai / 100)}) tidak sama dengan Nilai Rekomendasi (${formatAngka(sen('rekomendasi') / 100)}).`);
        }
        STATUS.filter((status) => jml(status) > 0 && sen(status) === 0).forEach((status) => {
            pesan.push(`Jml "${LABEL_STATUS[status]}" terisi, tetapi nilainya 0 dan nilai rekomendasi ada di status lain.`);
        });
    }

    kotak.textContent = pesan.map((teks) => `⚠ ${teks}`).join('\n');
    kotak.classList.toggle('hidden', pesan.length === 0);
}

function hitungJumlah(matriks) {
    matriks.querySelectorAll('[data-matriks-rekomendasi]').forEach(periksaBaris);

    const jumlah = { temuan: 0, rekomendasi: 0, paket: 0, paket_sesuai: 0, paket_setor: 0, penyetoran: 0, temuan_jml: 0, rekomendasi_jml: 0 };
    STATUS.forEach((status) => {
        jumlah[status] = 0;
        jumlah[`${status}_jml`] = 0;
    });

    matriks.querySelectorAll('[data-matriks-nilai]').forEach((input) => {
        jumlah[input.dataset.matriksNilai] += bacaAngka(input.value);
    });
    matriks.querySelectorAll('[data-matriks-jml]').forEach((input) => {
        jumlah[`${input.dataset.matriksJml}_jml`] += parseInt(input.value, 10) || 0;
    });

    matriks.querySelectorAll('[data-jumlah]').forEach((sel) => {
        const kunci = sel.dataset.jumlah;
        sel.textContent = kunci.endsWith('_jml') ? String(jumlah[kunci]) : formatAngka(jumlah[kunci]);
    });
}

function tambahTemuan(matriks) {
    const kaki = matriks.querySelector('[data-matriks-jumlah]');
    const t = parseInt(kaki.dataset.nextT, 10) || 0;
    kaki.dataset.nextT = String(t + 1);
    const html = matriks.querySelector('template[data-matriks-template-temuan]').innerHTML.replaceAll('__T__', String(t));
    kaki.insertAdjacentHTML('beforebegin', html);
    return kaki.previousElementSibling;
}

function tambahRekomendasi(matriks, blok) {
    const r = parseInt(blok.dataset.nextR, 10) || 0;
    blok.dataset.nextR = String(r + 1);
    const html = matriks.querySelector('template[data-matriks-template-rekomendasi]').innerHTML
        .replaceAll('__T__', blok.dataset.t)
        .replaceAll('__R__', String(r));
    blok.lastElementChild.insertAdjacentHTML('afterend', html);
    return blok.lastElementChild;
}

function tambahPaket(matriks, daftar) {
    const p = parseInt(daftar.dataset.nextP, 10) || 0;
    daftar.dataset.nextP = String(p + 1);
    const html = matriks.querySelector('template[data-matriks-template-paket]').innerHTML
        .replaceAll('__NAMA__', daftar.dataset.nama)
        .replaceAll('__BERKAS__', daftar.dataset.berkas)
        .replaceAll('__P__', String(p));
    const tombol = daftar.querySelector('[data-matriks-tambah-paket]');
    tombol.insertAdjacentHTML('beforebegin', html);
    return tombol.previousElementSibling;
}

// Setoran berikutnya (cicilan) pada satu paket. Setoran pertama yang nilainya kosong berarti sama dengan Sesuai:
// nilainya ditulis dulu supaya tidak hilang dari total begitu ada cicilan kedua.
function tambahSetoran(matriks, daftar) {
    const setoranPertama = daftar.querySelectorAll('[data-matriks-nilai="paket_setor"]');
    const sesuai = daftar.closest('[data-matriks-paket]').querySelector('[data-matriks-nilai="paket_sesuai"]');
    if (setoranPertama.length === 1 && bacaAngka(setoranPertama[0].value) === 0 && bacaAngka(sesuai.value) > 0) {
        setoranPertama[0].value = formatAngka(bacaAngka(sesuai.value));
    }

    const s = parseInt(daftar.dataset.nextS, 10) || 0;
    daftar.dataset.nextS = String(s + 1);
    const html = matriks.querySelector('template[data-matriks-template-setoran]').innerHTML
        .replaceAll('__NAMA__', daftar.dataset.nama)
        .replaceAll('__BERKAS__', daftar.dataset.berkas)
        .replaceAll('__S__', String(s));
    const tombol = daftar.querySelector('[data-matriks-tambah-setoran]');
    tombol.insertAdjacentHTML('beforebegin', html);
    return tombol.previousElementSibling;
}

// Isian rekomendasi yang dihitung dari paket: dikunci selama ada rinciannya. Isian manual sebelumnya disimpan dan
// dikembalikan bila rincian paketnya dikosongkan lagi.
function isiDariPaket(input, hasil) {
    if (!input) {
        return;
    }
    if (hasil !== '' && !input.readOnly) {
        input.dataset.manual = input.value;
    }
    const nilai = hasil !== '' ? hasil : (input.readOnly ? input.dataset.manual ?? '' : input.value);
    input.readOnly = hasil !== '';
    input.title = input.readOnly ? 'Dihitung otomatis dari rincian paket' : '';
    if (input.value !== nilai) {
        delete input.dataset.rumus;
        input.value = nilai;
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }
}

// Nilai Rekomendasi (kolom 7), Nilai Sesuai (kolom 10), dan penyetoran (kolom 18) = jumlah rincian paket.
// Yang belum dirinci diisi manual. Aturannya sama dengan LhpBpkRiTemuanRekomendasi::turunanPaket().
// `memuat`: saat halaman dibuka, isian yang sudah dihitung dari paket bukan isian manual.
function hitungNilaiPaket(baris, memuat = false) {
    if (!baris) {
        return;
    }
    const jumlah = { paket: 0, sesuai: 0, setor: 0 };
    const daftarPaket = [...baris.querySelectorAll('[data-matriks-paket]')];
    daftarPaket.forEach((paket) => {
        const ambil = (kunci) => [...paket.querySelectorAll(`[data-matriks-nilai="${kunci}"]`)]
            .reduce((total, input) => total + bacaAngka(input.value), 0);
        const nilai = ambil('paket');
        const sesuai = ambil('paket_sesuai');
        const setor = ambil('paket_setor') || sesuai;
        jumlah.paket += nilai;
        jumlah.sesuai += sesuai;
        jumlah.setor += setor;
        paket.querySelector('[data-matriks-setor-paket]').textContent = setor > 0 ? formatAngka(setor) : '-';
        paket.querySelector('[data-matriks-sisa-paket]').textContent = nilai > 0 || setor > 0 ? formatAngka(Math.round((nilai - setor) * 100) / 100) : '-';
    });

    const teks = (nilai) => (nilai > 0 ? formatAngka(nilai) : '');
    const sasaran = [
        ['[nilai_rekomendasi]', teks(jumlah.paket)],
        ['[nilai_sesuai]', teks(jumlah.sesuai)],
        ['[nilai_penyetoran]', teks(jumlah.setor)],
    ];
    sasaran.forEach(([akhiran, hasil]) => {
        const input = baris.querySelector(`[name$="${akhiran}"]`);
        if (memuat && input && hasil !== '' && input.value === hasil) {
            input.dataset.manual = formatAngka(0);
            input.readOnly = true;
        }
        isiDariPaket(input, hasil);
    });

    // Setoran lama yang tercatat di rekomendasi perlu dirinci ke paketnya.
    const penyetoran = baris.querySelector('[name$="[nilai_penyetoran]"]');
    const manual = (input) => bacaAngka(input.readOnly ? input.dataset.manual : input.value);
    const setoranManual = manual(penyetoran) || manual(baris.querySelector('[name$="[nilai_sesuai]"]'));
    const info = baris.querySelector('[data-matriks-info-paket]');
    const selisih = Math.round((setoranManual - jumlah.setor) * 100) / 100;
    info.classList.toggle('hidden', !(daftarPaket.length > 1 && setoranManual > 0 && selisih > 0));
    info.textContent = `⚠ Rekomendasi ini sudah mencatat setoran Rp ${formatAngka(setoranManual)}. Isi Sesuai/Setor pada paket yang menyetor; belum dirinci: Rp ${formatAngka(selisih)}.`;
}

// Sebelum paket kedua ditambahkan: Nilai Rekomendasi yang sudah diisi manual dipakai sebagai nilai paket pertama,
// supaya tidak hilang saat kolom 7 mulai dihitung dari jumlah paket.
function pindahkanNilaiKePaketPertama(baris) {
    const daftarNilai = [...baris.querySelectorAll('[data-matriks-nilai="paket"]')];
    const total = bacaAngka(baris.querySelector('[name$="[nilai_rekomendasi]"]')?.value);
    if (daftarNilai.length === 1 && bacaAngka(daftarNilai[0].value) === 0 && total > 0
        && baris.querySelector('[name$="[nama_paket]"]').value.trim() !== '') {
        daftarNilai[0].value = formatAngka(total);
    }
}

function isi(elemen, akhiranNama, nilai) {
    const input = elemen.querySelector(`[name$="${akhiranNama}"]`);
    if (input) {
        input.value = nilai ?? '';
    }
}

function isiRekomendasi(baris, rekomendasi) {
    isi(baris, '[uraian_rekomendasi]', rekomendasi.uraian_rekomendasi);
    isi(baris, '[nilai_rekomendasi]', formatAngka(rekomendasi.nilai_rekomendasi));
    isi(baris, '[riwayat_tl][0][uraian]', rekomendasi.tindak_lanjut);
    // File Excel tidak memuat tanggal tindak lanjut: dikosongkan, bukan diisi tanggal hari ini.
    isi(baris, '[riwayat_tl][0][tanggal]', '');
    isi(baris, '[kesimpulan]', rekomendasi.kesimpulan);
    isi(baris, '[nilai_penyetoran]', formatAngka(rekomendasi.nilai_penyetoran));
    isi(baris, '[jumlah_rekomendasi]', rekomendasi.jumlah_rekomendasi ?? 1);
    STATUS.forEach((status) => {
        isi(baris, `[nilai_${status}]`, formatAngka(rekomendasi[`nilai_${status}`]));
        isi(baris, `[jml_${status}]`, rekomendasi[`jml_${status}`] ?? 0);
    });
}

function terapkanHasilImpor(matriks, hasil) {
    matriks.querySelectorAll('[data-matriks-temuan]').forEach((blok) => blok.remove());

    const judulLaporan = document.querySelector('[name^="lhp["][name$="[judul_laporan]"]');
    if (judulLaporan && !judulLaporan.value.trim() && hasil.judul_laporan) {
        judulLaporan.value = hasil.judul_laporan.slice(0, 255);
    }

    hasil.temuan.forEach((temuan) => {
        const blok = tambahTemuan(matriks);
        isi(blok, '[judul_temuan]', temuan.judul_temuan);
        isi(blok, '[jumlah_temuan]', temuan.jumlah_temuan ?? 1);
        isi(blok, '[nilai_temuan]', formatAngka(temuan.nilai_temuan));

        temuan.rekomendasi.forEach((rekomendasi, urutan) => {
            const baris = urutan === 0 ? blok.querySelector('[data-matriks-rekomendasi]') : tambahRekomendasi(matriks, blok);
            isiRekomendasi(baris, rekomendasi);
        });
    });

    matriks.querySelectorAll('[data-matriks-nilai]').forEach(rapikanRupiah);
    segarkanPilihanLhp(matriks);
    rapikan(matriks);
}

async function imporFile(matriks) {
    const file = matriks.querySelector('[data-matriks-file]').files[0];
    const pesan = matriks.querySelector('[data-matriks-pesan]');
    const tombol = matriks.querySelector('[data-matriks-impor]');
    const tampilkan = (teks, gagal = false) => {
        pesan.textContent = teks;
        pesan.className = `text-xs font-semibold ${gagal ? 'text-red-600' : 'text-green-700'}`;
    };

    if (!file) {
        tampilkan('Pilih file Excel terlebih dahulu.', true);
        return;
    }
    const adaTersimpan = matriks.querySelector('[data-matriks-temuan] [data-matriks-tersimpan], [data-matriks-temuan] [name$="][id]"]');
    if (matriks.querySelector('[data-matriks-temuan]')
        && !window.confirm(adaTersimpan
            ? 'Semua temuan yang sudah tersimpan akan diganti dengan isi file. Saat Simpan, rekomendasi lama beserta berkas, paket pekerjaan, OPD, rencana aksi, dan keterangannya terhapus permanen. Lanjutkan?'
            : 'Temuan yang sudah ada di tabel akan diganti dengan isi file. Lanjutkan?')) {
        return;
    }

    const data = new FormData();
    data.append('file_matriks', file);
    tombol.disabled = true;
    tampilkan('Membaca file...');

    try {
        const respons = await fetch(matriks.dataset.imporUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: data,
        });
        const hasil = await respons.json();
        if (!respons.ok) {
            tampilkan(hasil.errors?.file_matriks?.[0] ?? hasil.message ?? 'File tidak dapat dibaca.', true);
            return;
        }

        terapkanHasilImpor(matriks, hasil);
        const jumlahRekomendasi = hasil.temuan.reduce((jumlah, temuan) => jumlah + temuan.rekomendasi.length, 0);
        tampilkan(`${hasil.temuan.length} temuan dan ${jumlahRekomendasi} rekomendasi terbaca. Periksa isian, lalu klik Simpan.`);
    } catch {
        tampilkan('File tidak dapat dibaca. Coba lagi.', true);
    } finally {
        tombol.disabled = false;
    }
}

// Ubah isian "temuan[..][..]" menjadi satu field JSON agar tidak terpotong max_input_vars.
function kemasMatriks(form) {
    // Sudah dikemas (dikirim ulang tanpa memuat halaman): isiannya nonaktif, mengemas lagi menghasilkan matriks
    // kosong yang oleh server berarti semua temuan dihapus.
    if (form.dataset.matriksDikemas) {
        return;
    }
    form.dataset.matriksDikemas = '1';

    // Baris bukti yang kosong tidak dikirim agar tidak menghabiskan batas max_input_vars PHP.
    form.querySelectorAll('[name^="berkas_paket["]').forEach((input) => {
        input.disabled = input.value === '';
    });

    // Rumus yang belum dihitung (mis. langsung tekan Enter) dihitung dulu sebelum dikirim.
    form.querySelectorAll('[data-matriks-nilai]').forEach(hitungRumus);

    const temuan = {};
    form.querySelectorAll('[name^="temuan["]:not(:disabled)').forEach((input) => {
        const jalur = input.name.slice('temuan'.length).match(/\[([^\]]*)\]/g).map((bagian) => bagian.slice(1, -1));
        let simpul = temuan;
        jalur.slice(0, -1).forEach((kunci) => {
            simpul[kunci] ??= {};
            simpul = simpul[kunci];
        });
        simpul[jalur.at(-1)] = input.value;
    });

    form.querySelectorAll('[name^="temuan["]').forEach((input) => {
        input.disabled = true;
    });

    let hidden = form.querySelector('input[name="matriks"]');
    if (!hidden) {
        hidden = Object.assign(document.createElement('input'), { type: 'hidden', name: 'matriks' });
        form.append(hidden);
    }
    hidden.value = JSON.stringify(temuan);
}

// Kolom 12 (Nilai Belum Sesuai) = kolom 7 (Nilai Rekomendasi) − kolom 10 (Nilai Sesuai), seperti rumus pada
// file Excel acuan. Dihitung setelah kolom Sesuai (9/10) diisi; kolom 12 tetap bisa diubah manual sesudahnya.
function hitungBelumSesuai(baris) {
    const ambil = (akhiran) => baris.querySelector(`[name$="${akhiran}"]`);
    const sesuai = ambil('[nilai_sesuai]');
    const belumSesuai = ambil('[nilai_belum_sesuai]');
    if (!sesuai || !belumSesuai) {
        return;
    }
    const nilaiSesuai = bacaAngka(sesuai.value);
    if (nilaiSesuai <= 0 && bacaAngka(ambil('[jml_sesuai]')?.value) <= 0) {
        return;
    }
    const sisa = Math.round((bacaAngka(ambil('[nilai_rekomendasi]')?.value) - nilaiSesuai) * 100) / 100;
    belumSesuai.value = formatAngka(Math.max(0, sisa));
}

export function pasangMatriksBpk() {
    const form = document.querySelector('[data-matriks-form]');
    const matriks = form?.querySelector('[data-matriks]');
    if (!form || !matriks) {
        return;
    }

    matriks.querySelectorAll('[data-matriks-nilai]').forEach(rapikanRupiah);
    matriks.querySelectorAll('[data-matriks-rekomendasi]').forEach((baris) => hitungNilaiPaket(baris, true));
    segarkanPilihanLhp(matriks);
    rapikan(matriks);

    form.addEventListener('input', (event) => {
        if (event.target.matches('[name^="lhp["]')) {
            segarkanPilihanLhp(matriks);
        }
        if (event.target.matches('[name$="[nilai_rekomendasi]"], [name$="[nilai_sesuai]"], [name$="[jml_sesuai]"]')) {
            hitungBelumSesuai(event.target.closest('[data-matriks-rekomendasi]'));
        }
        if (event.target.matches('[data-matriks-nilai]')) {
            pratinjauRumus(event.target);
        }
        if (event.target.matches('[data-matriks-paket] [data-matriks-nilai]')) {
            hitungNilaiPaket(event.target.closest('[data-matriks-rekomendasi]'));
        }
        if (event.target.matches('[data-matriks-nilai], [data-matriks-jml]')) {
            hitungJumlah(matriks);
        }
    });
    // Enter pada isian nilai: hitung rumusnya (kolom 12 & Jumlah ikut), jangan kirim form.
    form.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('[data-matriks-nilai]')) {
            event.preventDefault();
            hitungRumus(event.target);
        }
    });
    form.addEventListener('focusout', (event) => {
        if (event.target.matches('[data-matriks-nilai]')) {
            hitungRumus(event.target);
        }
    });
    // Diklik lagi: tampilkan rumusnya (bila hasilnya belum diubah) agar bisa ditambah "+..." lagi.
    form.addEventListener('focusin', (event) => {
        const input = event.target;
        if (input.matches('[data-matriks-nilai]') && input.dataset.rumus && input.value === input.dataset.hasilRumus) {
            input.value = input.dataset.rumus;
            pratinjauRumus(input);
        }
    });
    form.addEventListener('click', (event) => {
        const tombol = event.target.closest('button');
        if (!tombol) {
            return;
        }
        const blok = tombol.closest('[data-matriks-temuan]');

        if (tombol.matches('[data-matriks-impor]')) {
            imporFile(matriks);
        } else if (tombol.matches('[data-matriks-tambah-temuan]')) {
            const baru = tambahTemuan(matriks);
            segarkanPilihanLhp(matriks);
            rapikan(matriks);
            baru.querySelector('textarea')?.focus();
        } else if (tombol.matches('[data-matriks-tambah-rekomendasi]')) {
            tambahRekomendasi(matriks, blok).querySelector('textarea')?.focus();
            rapikan(matriks);
        } else if (tombol.matches('[data-matriks-tambah-paket]')) {
            const baris = tombol.closest('[data-matriks-rekomendasi]');
            pindahkanNilaiKePaketPertama(baris);
            tambahPaket(matriks, tombol.closest('[data-matriks-daftar-paket]')).querySelector('textarea').focus();
            hitungNilaiPaket(baris);
            rapikan(matriks);
        } else if (tombol.matches('[data-matriks-tambah-setoran]')) {
            tambahSetoran(matriks, tombol.closest('[data-matriks-daftar-setoran]')).querySelector('input').focus();
            hitungNilaiPaket(tombol.closest('[data-matriks-rekomendasi]'));
            hitungJumlah(matriks);
        } else if (tombol.matches('[data-matriks-hapus-setoran]')) {
            const baris = tombol.closest('[data-matriks-rekomendasi]');
            const setoran = tombol.closest('[data-matriks-setoran]');
            // Baris terakhir cukup dikosongkan supaya setoran tetap bisa diisi.
            if (tombol.closest('[data-matriks-daftar-setoran]').querySelectorAll('[data-matriks-setoran]').length > 1) {
                setoran.remove();
            } else {
                setoran.querySelectorAll('input').forEach((input) => {
                    input.value = '';
                    delete input.dataset.rumus;
                });
            }
            hitungNilaiPaket(baris);
            hitungJumlah(matriks);
        } else if (tombol.matches('[data-matriks-hapus-paket]')) {
            const baris = tombol.closest('[data-matriks-rekomendasi]');
            tombol.closest('[data-matriks-paket]').remove();
            hitungNilaiPaket(baris);
            rapikan(matriks);
        } else if (tombol.matches('[data-matriks-hapus-rekomendasi]')) {
            const baris = tombol.closest('[data-matriks-rekomendasi]');
            if (baris.querySelector('[data-matriks-tersimpan]') && !window.confirm(KONFIRMASI_HAPUS)) {
                return;
            }
            baris.remove();
            rapikan(matriks);
        } else if (tombol.matches('[data-matriks-hapus-temuan]')) {
            if (blok.querySelector('[data-matriks-tersimpan], [name$="][id]"]') && !window.confirm(KONFIRMASI_HAPUS)) {
                return;
            }
            blok.remove();
            rapikan(matriks);
        } else if (tombol.matches('[data-repeater-add], [data-repeater-remove]')) {
            // Baris LHP ditambah/dihapus oleh app.js; perbarui pilihan LHP setelahnya.
            setTimeout(() => segarkanPilihanLhp(matriks));
        }
    });
    form.addEventListener('submit', () => kemasMatriks(form));
    // Kembali ke halaman lewat tombol Back browser: aktifkan lagi isian yang dikemas.
    window.addEventListener('pageshow', () => {
        delete form.dataset.matriksDikemas;
        form.querySelectorAll('[name^="temuan["], [name^="berkas_paket["]').forEach((input) => {
            input.disabled = false;
        });
    });
}
