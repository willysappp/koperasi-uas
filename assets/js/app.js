/**
 * Skrip antarmuka kecil untuk Koperasi Sejahtera Mandiri.
 * - Pratinjau tagihan pada form pinjaman ([data-pratinjau-pinjaman]).
 * - Isi otomatis jumlah angsuran pada form bayar ([data-pilih-pinjaman]).
 */
(function () {
  'use strict';

  /** Format angka ke rupiah (tanpa desimal). */
  function rupiah(n) {
    return 'Rp ' + Math.round(n).toLocaleString('id-ID');
  }

  /** Hitung total tagihan: nominal + nominal x bunga% x tenor/12. */
  function totalTagihan(nominal, bunga, tenor) {
    return nominal + nominal * bunga / 100 * tenor / 12;
  }

  var formPinjaman = document.querySelector('[data-pratinjau-pinjaman]');
  if (formPinjaman) {
    var hasil = document.getElementById('pratinjau');
    var hitung = function () {
      var opt = formPinjaman.id_produk.options[formPinjaman.id_produk.selectedIndex];
      var bunga = parseFloat(opt.dataset.bunga) || 0;
      var tenorMaks = parseInt(opt.dataset.tenor, 10) || 0;
      var plafon = parseFloat(opt.dataset.plafon) || 0;
      var nominal = parseFloat(formPinjaman.nominal_pinjaman.value) || 0;
      var tenor = parseInt(formPinjaman.tenor_bulan.value, 10) || 0;
      formPinjaman.tenor_bulan.max = tenorMaks;
      var pesan = '';
      if (nominal > plafon) { pesan = ' <span class="text-danger">Melebihi plafon ' + rupiah(plafon) + '.</span>'; }
      if (tenor > tenorMaks) { pesan += ' <span class="text-danger">Tenor maksimal ' + tenorMaks + ' bulan.</span>'; }
      if (nominal > 0 && tenor > 0) {
        var total = totalTagihan(nominal, bunga, tenor);
        hasil.innerHTML = 'Bunga ' + bunga + '% per tahun. Total tagihan <strong>' + rupiah(total) +
          '</strong>, angsuran sekitar <strong>' + rupiah(total / tenor) + '</strong> per bulan.' + pesan;
      } else {
        hasil.innerHTML = 'Isi nominal dan tenor untuk melihat total tagihan. Batas produk: plafon ' + rupiah(plafon) +
          ', tenor maks ' + tenorMaks + ' bulan.';
      }
    };
    formPinjaman.addEventListener('input', hitung);
    formPinjaman.addEventListener('change', hitung);
    hitung();
  }

  var pilih = document.querySelector('[data-pilih-pinjaman]');
  if (pilih) {
    var info = document.getElementById('info-pinjaman');
    var jumlah = document.getElementById('jumlah_bayar');
    var tampil = function () {
      var opt = pilih.options[pilih.selectedIndex];
      if (!opt || !opt.value) { info.textContent = ''; return; }
      var sisa = parseFloat(opt.dataset.sisa);
      var per = parseFloat(opt.dataset.angsuran);
      info.innerHTML = 'Sisa tagihan <strong>' + rupiah(sisa) + '</strong>, angsuran ke-<strong>' +
        opt.dataset.ke + '</strong>.';
      if (!jumlah.value) { jumlah.value = Math.min(sisa, per).toFixed(2); }
      jumlah.max = sisa;
    };
    pilih.addEventListener('change', function () { jumlah.value = ''; tampil(); });
    tampil();
  }
})();
