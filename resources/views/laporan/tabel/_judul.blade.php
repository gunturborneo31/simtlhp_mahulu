{{-- Baris judul & ringkasan filter di atas tabel, hanya untuk file Excel (di web tampil sebagai heading). --}}
@if ($untukExcel)
    @foreach ($judul as $baris)
        <tr><th colspan="{{ $kolom }}" style="font-weight:bold;text-align:center">{{ $baris }}</th></tr>
    @endforeach
    @foreach ($ringkasan as $baris)
        <tr><th colspan="{{ $kolom }}" style="font-weight:bold;text-align:left">{{ $baris }}</th></tr>
    @endforeach
    <tr><th colspan="{{ $kolom }}"></th></tr>
@endif
