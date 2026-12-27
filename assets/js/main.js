// Script interaksi ringan frontend (aman diubah saat vibe coding)
document.addEventListener('DOMContentLoaded', function () {
  var toggle = document.querySelector('[data-nav-toggle]');
  var menu = document.querySelector('[data-nav-menu]');
  if (toggle && menu) {
    var setMenu = function (open) {
      menu.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    toggle.addEventListener('click', function () { setMenu(!menu.classList.contains('is-open')); });
    // Tutup menu setelah link dipilih, termasuk link ke bagian di halaman yang sama (#tentang, #layanan)
    menu.addEventListener('click', function (e) {
      if (e.target.closest('a')) setMenu(false);
    });
  }

  // Hasil kirim form harus langsung terlihat, karena di HP letaknya di bawah layar.
  // Tunggu "load", sebab sebelum itu browser masih melompat ke #kontak
  var notice = document.querySelector('.alert');
  if (notice) window.addEventListener('load', function () { notice.scrollIntoView({ block: 'center' }); });

  // Tombol yang ditekan dua kali tidak mengirim pesan dua kali
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.dataset.sending) return e.preventDefault();
    form.dataset.sending = '1';
    setTimeout(function () { delete form.dataset.sending; }, 10000);
  });
});
