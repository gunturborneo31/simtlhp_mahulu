// Penomoran LHP & NHP: konfirmasi penetapan nomor, dan pilihan nomor dari register pada form LHP Inspektorat.

const ISIAN_REGISTER = ['judul_laporan', 'nomor_st', 'tanggal_st', 'opd_id'];

// Nomor & Tanggal LHP selalu mengikuti register dan terkunci. Isian lain hanya diisi bila kosong
// atau masih berasal dari pilihan register sebelumnya, supaya ketikan pengguna tidak tertimpa.
function terapkanRegister(pilihan, memuat = false) {
    const form = pilihan.form;
    const opsi = pilihan.selectedOptions[0];
    const data = opsi?.dataset.register ? JSON.parse(opsi.dataset.register) : null;

    ['nomor_lhp', 'tanggal_lhp'].forEach((nama) => {
        const input = form.elements[nama];
        if (data) {
            input.value = data[nama];
        } else if (input.readOnly && !memuat) {
            input.value = '';
        }
        input.readOnly = Boolean(data);
        input.classList.toggle('bg-slate-100', Boolean(data));
    });

    if (!data || memuat) {
        return;
    }
    ISIAN_REGISTER.forEach((nama) => {
        const input = form.elements[nama];
        const nilai = String(data[nama] ?? '');
        if (nilai && (input.value === '' || input.value === input.dataset.dariRegister)) {
            input.value = nilai;
            input.dataset.dariRegister = nilai;
        }
    });
}

export function pasangPenomoran() {
    // Dicegah saat klik (sebelum form dikirim) agar tombol tetap bisa dipakai lagi setelah Batal.
    document.querySelectorAll('button[data-konfirmasi]').forEach((tombol) => {
        tombol.addEventListener('click', (event) => {
            if (!window.confirm(tombol.dataset.konfirmasi)) {
                event.preventDefault();
            }
        });
    });

    const pilihan = document.querySelector('select[data-register-nomor]');
    if (pilihan) {
        terapkanRegister(pilihan, true);
        pilihan.addEventListener('change', () => terapkanRegister(pilihan));
    }
}
