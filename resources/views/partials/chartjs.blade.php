{{--
    Muat Chart.js sekali saja per halaman, walaupun dipakai beberapa diagram.
    Pakai @prepend supaya library selalu berada PALING AWAL di stack 'scripts',
    sebelum kode diagram mana pun (urutan include tidak berpengaruh).
--}}
@once
@prepend('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
@endprepend
@endonce
