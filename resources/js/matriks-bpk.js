// Matriks Pemantauan Tindak Lanjut pada form tambah LHP BPK RI:
// pilihan LHP per temuan, isi otomatis dari file Excel, jumlah, dan pengiriman sebagai JSON.

const STATUS = ['sesuai', 'belum_sesuai', 'belum_ditindaklanjuti', 'tddas'];

const formatAngka = (angka) => Number(angka || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });

// "1.500.000,50" atau "1500000.50" → 1500000.5
const bacaAngka = (teks) => {
    const bersih = String(teks ?? '').trim();
    if (/^-?\d{1,3}(\.\d{3})+(,\d+)?$|^-?\d+,\d+$/.test(bersih)) {
        return parseFloat(bersih.replace(/\./g, '').replace(',', '.')) || 0;
    }
    return parseFloat(bersih) || 0;
};

function pilihanLhp() {
    return [...document.querySelectorAll('[name^="lhp["][name$="[nomor_lhp]"]')].map((input, urutan) => ({
        kunci: input.name.match(/^lhp\[([^\]]+)\]/)[1],
        label: input.value.trim() || `LHP baris ${urutan + 1}`,
    }));
}

function segarkanPilihanLhp() {
    const daftar = pilihanLhp();
    document.querySelectorAll('[data-matriks] select[data-pilih-lhp]').forEach((select) => {
        const terpilih = select.value || select.dataset.terpilih;
        select.innerHTML = '';
        daftar.forEach(({ kunci, label }) => select.add(new Option(label, kunci)));
        select.value = daftar.some(({ kunci }) => kunci === terpilih) ? terpilih : (daftar[0]?.kunci ?? '');
    });
}

function hitungJumlah(matriks) {
    const blokTemuan = matriks.querySelectorAll('[data-matriks-temuan]');
    blokTemuan.forEach((blok, urutan) => {
        blok.querySelector('[data-matriks-nomor]').textContent = String(urutan + 1);
    });

    const total = { temuan: 0, rekomendasi: 0, penyetoran: 0 };
    const jumlahStatus = Object.fromEntries(STATUS.map((status) => [status, 0]));
    const nilaiStatus = Object.fromEntries(STATUS.map((status) => [status, 0]));
    let jumlahRekomendasi = 0;

    matriks.querySelectorAll('[data-matriks-nilai]').forEach((input) => {
        const jenis = input.dataset.matriksNilai;
        const nilai = bacaAngka(input.value);
        if (jenis in nilaiStatus) {
            nilaiStatus[jenis] += nilai;
        } else {
            total[jenis] += nilai;
        }
    });
    matriks.querySelectorAll('[data-matriks-rekomendasi]').forEach((baris) => {
        jumlahRekomendasi += 1;
        const status = baris.querySelector('[data-matriks-status]:checked')?.value;
        if (status) {
            jumlahStatus[status] += 1;
        }
    });

    const label = { sesuai: 'Sesuai', belum_sesuai: 'Belum Sesuai', belum_ditindaklanjuti: 'Belum TL', tddas: 'TDTL' };
    matriks.querySelector('[data-matriks-jumlah]').innerHTML = [
        `<b>Jumlah:</b> ${blokTemuan.length} temuan (Rp ${formatAngka(total.temuan)})`,
        `${jumlahRekomendasi} rekomendasi (Rp ${formatAngka(total.rekomendasi)})`,
        ...STATUS.map((status) => `${label[status]} ${jumlahStatus[status]} (Rp ${formatAngka(nilaiStatus[status])})`),
        `Setor Rp ${formatAngka(total.penyetoran)}`,
    ].join(' &middot; ');
}

// Sisipkan satu baris dari <template> repeater milik scope dan kembalikan elemennya.
function tambahDariTemplate(scope, placeholder) {
    const milikScope = (selector) => [...scope.querySelectorAll(selector)]
        .find((element) => element.closest('[data-repeater]') === scope);
    const template = milikScope('template[data-repeater-template]');
    const rows = milikScope('[data-repeater-rows]');
    const index = parseInt(rows.dataset.nextIndex, 10) || 0;
    rows.dataset.nextIndex = String(index + 1);
    rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll(placeholder, String(index)));
    return rows.lastElementChild;
}

function isi(elemen, akhiranNama, nilai) {
    const input = elemen.querySelector(`[name$="${akhiranNama}"]`);
    if (input) {
        input.value = nilai ?? '';
    }
}

function terapkanHasilImpor(matriks, hasil) {
    matriks.querySelectorAll('[data-matriks-temuan]').forEach((blok) => blok.remove());

    const judulLaporan = document.querySelector('[name^="lhp["][name$="[judul_laporan]"]');
    if (judulLaporan && !judulLaporan.value.trim() && hasil.judul_laporan) {
        judulLaporan.value = hasil.judul_laporan.slice(0, 255);
    }

    hasil.temuan.forEach((temuan) => {
        const blok = tambahDariTemplate(matriks, '__T__');
        isi(blok, '[judul_temuan]', temuan.judul_temuan);
        isi(blok, '[nilai_temuan]', formatAngka(temuan.nilai_temuan));

        temuan.rekomendasi.forEach((rekomendasi) => {
            const baris = tambahDariTemplate(blok, '__R__');
            isi(baris, '[uraian_rekomendasi]', rekomendasi.uraian_rekomendasi);
            isi(baris, '[nilai_rekomendasi]', formatAngka(rekomendasi.nilai_rekomendasi));
            isi(baris, '[tindak_lanjut]', rekomendasi.tindak_lanjut);
            isi(baris, '[kesimpulan]', rekomendasi.kesimpulan);
            isi(baris, '[nilai_penyetoran]', formatAngka(rekomendasi.nilai_penyetoran));
            STATUS.forEach((status) => isi(baris, `[nilai_${status}]`, formatAngka(rekomendasi[`nilai_${status}`])));
            baris.querySelectorAll('[data-matriks-status]').forEach((radio) => {
                radio.checked = radio.value === rekomendasi.status;
            });
        });
    });

    segarkanPilihanLhp();
    hitungJumlah(matriks);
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
    if (matriks.querySelector('[data-matriks-temuan]')
        && !window.confirm('Temuan yang sudah ada di tabel akan diganti dengan isi file. Lanjutkan?')) {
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
    const temuan = {};
    form.querySelectorAll('[name^="temuan["]:not(:disabled)').forEach((input) => {
        if (input.type === 'radio' && !input.checked) {
            return;
        }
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

export function pasangMatriksBpk() {
    const form = document.querySelector('[data-matriks-form]');
    const matriks = form?.querySelector('[data-matriks]');
    if (!form || !matriks) {
        return;
    }

    segarkanPilihanLhp();
    hitungJumlah(matriks);

    form.addEventListener('input', (event) => {
        if (event.target.matches('[name$="[nomor_lhp]"]')) {
            segarkanPilihanLhp();
        }
        if (event.target.matches('[data-matriks-nilai]')) {
            hitungJumlah(matriks);
        }
    });
    form.addEventListener('change', (event) => {
        if (event.target.matches('[data-matriks-status]')) {
            hitungJumlah(matriks);
        }
    });
    // Tombol tambah/hapus repeater ditangani app.js; segarkan setelahnya.
    form.addEventListener('click', (event) => {
        if (event.target.closest('[data-repeater-add], [data-repeater-remove]')) {
            setTimeout(() => {
                segarkanPilihanLhp();
                hitungJumlah(matriks);
            });
        }
        if (event.target.closest('[data-matriks-impor]')) {
            imporFile(matriks);
        }
    });
    form.addEventListener('submit', () => kemasMatriks(form));
    // Kembali ke halaman lewat tombol Back browser: aktifkan lagi isian yang dikemas.
    window.addEventListener('pageshow', () => {
        form.querySelectorAll('[name^="temuan["]').forEach((input) => {
            input.disabled = false;
        });
    });
}
