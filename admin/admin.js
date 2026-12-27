// Interaksi ringan Admin Panel: menu mobile, notice, metabox, dan tab Pengaturan
(function () {
  var toggle = document.querySelector('[data-nav-toggle]');
  var sidebar = document.getElementById('admin-sidebar');
  var content = document.querySelector('.wp-content');
  var userMenu = document.querySelector('.wp-user-menu');

  // Sidebar di layar kecil: laci yang dibuka dari admin bar
  function setNav(open) {
    document.body.classList.toggle('is-nav-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    content.inert = open;
    if (open) sidebar.querySelector('.is-active > a').focus();
  }
  function isNavOpen() {
    return document.body.classList.contains('is-nav-open');
  }
  toggle.addEventListener('click', function () { setNav(!isNavOpen()); });
  document.querySelector('[data-nav-close]').addEventListener('click', function () { setNav(false); });
  sidebar.addEventListener('click', function (e) {
    if (isNavOpen() && e.target.closest('a')) setNav(false);
  });
  window.matchMedia('(min-width: 783px)').addEventListener('change', function () { setNav(false); });

  document.addEventListener('click', function (e) {
    if (userMenu.open && !userMenu.contains(e.target)) userMenu.open = false;
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    if (isNavOpen()) {
      setNav(false);
      toggle.focus();
    } else if (userMenu.open) {
      userMenu.open = false;
      userMenu.querySelector('summary').focus();
    }
  });

  document.querySelectorAll('.wp-notice.is-dismissible').forEach(function (notice) {
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'wp-notice-dismiss';
    button.setAttribute('aria-label', 'Tutup pemberitahuan');
    button.textContent = '×';
    button.addEventListener('click', function () { notice.remove(); });
    notice.appendChild(button);
  });

  function setCollapsed(card, collapsed) {
    card.classList.toggle('is-collapsed', collapsed);
    card.querySelector('.wp-card-toggle').setAttribute('aria-expanded', collapsed ? 'false' : 'true');
  }
  document.querySelectorAll('.wp-card.is-collapsible').forEach(function (card) {
    var header = card.querySelector('.wp-card-header');
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'wp-card-toggle';
    button.setAttribute('aria-expanded', 'true');
    button.setAttribute('aria-label', 'Buka/tutup kotak ' + header.querySelector('h2').textContent.trim());
    button.addEventListener('click', function () { setCollapsed(card, !card.classList.contains('is-collapsed')); });
    header.appendChild(button);
  });

  // Tab Pengaturan mengikuti #anchor di alamat, jadi #scripts tetap terbuka setelah disimpan atau di-refresh
  var panels = document.querySelectorAll('.nav-tab-panel');
  function showTab(id) {
    panels.forEach(function (panel) { panel.hidden = panel.id !== id; });
    document.querySelectorAll('.nav-tab').forEach(function (tab) {
      var active = tab.hash === '#' + id;
      tab.classList.toggle('nav-tab-active', active);
      if (active) tab.setAttribute('aria-current', 'true');
      else tab.removeAttribute('aria-current');
    });
  }
  function showTabFromHash() {
    var target = document.getElementById(location.hash.slice(1));
    showTab(target && target.classList.contains('nav-tab-panel') ? target.id : panels[0].id);
  }
  if (panels.length) {
    showTabFromHash();
    window.addEventListener('hashchange', showTabFromHash);

    // Kirim hanya kolom yang diubah, supaya tab Pengaturan yang lama tidak menimpa perubahan dari tab lain (misalnya kode GTM)
    panels[0].closest('form').addEventListener('submit', function () {
      var unchanged = [].filter.call(this.querySelectorAll('.wp-input, .wp-textarea'), function (el) { return el.value === el.defaultValue; });
      unchanged.forEach(function (el) { el.disabled = true; });
      setTimeout(function () { unchanged.forEach(function (el) { el.disabled = false; }); });
    });
  }

  // Tombol yang ditekan dua kali tidak mengirim form dua kali. defaultPrevented: dibatalkan di dialog "Hapus?" atau diurus editor artikel
  document.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    var form = e.target;
    if (form.dataset.sending) return e.preventDefault();
    form.dataset.sending = '1';
    setTimeout(function () { delete form.dataset.sending; }, 10000);
  });

  // Isian yang salah harus terlihat: buka tab atau kotak yang sedang menyembunyikannya
  document.addEventListener('invalid', function (e) {
    var panel = e.target.closest('.nav-tab-panel');
    var card = e.target.closest('.wp-card.is-collapsed');
    if (panel && panel.hidden) {
      showTab(panel.id);
      history.replaceState(null, '', '#' + panel.id); // agar tab sebelumnya bisa diklik lagi
    }
    if (card) setCollapsed(card, false);
  }, true);

  // Peringatkan sebelum form dikirim, supaya isian lain tidak hilang karena file terlalu besar
  document.querySelectorAll('input[type="file"]').forEach(function (input) {
    input.addEventListener('change', function () {
      var tooBig = input.files.length > 0 && input.files[0].size > Number(document.body.dataset.maxUploadBytes);
      input.setCustomValidity(tooBig ? 'Ukuran file terlalu besar. Maksimal ' + document.body.dataset.maxUploadLabel + '.' : '');
      input.reportValidity();
    });
  });
})();
