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

// Editor artikel: tab Visual (langsung terformat) dan tab HTML (textarea). Yang dikirim ke server selalu isi textarea
(function () {
  var visual = document.getElementById('art_visual');
  if (!visual) return;
  var box = visual.parentNode;
  var source = document.getElementById('art_content');
  var tabs = document.querySelectorAll('[data-editor-tab]');
  var buttons = document.querySelectorAll('[data-format]');
  var shown; // isi textarea yang sedang tampil di Visual

  // Mengikuti daftar di sanitize_children() (core/helpers.php): yang akan dibuang server tidak ditampilkan di Visual
  var BLOCKS = { P: 'p', H1: 'h2', H2: 'h2', H3: 'h3', H4: 'h4', H5: 'h4', H6: 'h4' };
  var MARKS = { B: 'strong', STRONG: 'strong', I: 'em', EM: 'em', U: 'u', A: 'a' };
  var ATTRS = {
    a: ['href', 'title', 'target', 'rel', 'class', 'data-cta', 'data-cta-label', 'data-cta-location'],
    img: ['src', 'alt', 'title', 'width', 'height', 'class']
  };
  var OTHER_BLOCK = /^(DIV|SECTION|ARTICLE|HEADER|FOOTER|MAIN|ASIDE|NAV|FIGURE|FIGCAPTION|TABLE|CAPTION|TR|TH|TD|PRE|ADDRESS|DL|DT|DD|FORM|FIELDSET|DETAILS|SUMMARY|LI|BLOCKQUOTE)$/;
  var DROPPED = /^(SCRIPT|STYLE|IFRAME|OBJECT|EMBED|SVG|MATH|TEMPLATE|NOSCRIPT|TEXTAREA|SELECT|TITLE)$/i;

  function isSafeUrl(url) {
    var clean = url.replace(/[\x00-\x20\x7f]+/g, '');
    var scheme = /^([a-z][a-z0-9+.\-]*):/i.exec(clean);
    return clean !== '' && (!scheme || /^(https?|mailto|tel)$/i.test(scheme[1]));
  }

  // Susun ulang HTML dari nol: hanya tag di atas yang ikut, sedangkan <div> dan teks lepas menjadi <p>.
  // pasted = hasil paste dari luar: gaya tebal/miring dibaca dari style, atribut dan gambar dari situs lain tidak dibawa
  function tidy(html, pasted) {
    var doc = new DOMParser().parseFromString(html, 'text/html'); // dokumen mati: script dan onerror tidak pernah jalan
    var out = doc.createElement('div');
    var line = null;       // blok yang sedang diisi teks
    var gap = true;        // spasi berikutnya tidak perlu (awal baris atau sesudah spasi)
    var newLine = false;   // di dalam <li>, blok berikutnya cukup pindah baris

    function trimEnd(el) {
      var last = el.lastChild;
      if (!last || /^(IMG|UL|OL)$/.test(last.nodeName)) return;
      if (last.nodeType === 3) last.data = last.data.trimEnd();
      else trimEnd(last);
      if (last.nodeType === 3 ? last.data : last.firstChild) return;
      last.remove();
      trimEnd(el);
    }
    function endLine() {
      if (line) trimEnd(line);
      if (line && !line.firstChild) line.remove();
      line = null;
      gap = true;
    }
    function copy(node, tag) {
      var el = doc.createElement(tag);
      (ATTRS[tag] || []).forEach(function (name) {
        var value = node.getAttribute(name);
        if (value === null || (pasted && !/^(href|src|alt|data-cta.*)$/.test(name))) return;
        if (pasted) value = value.replace(location.origin + '/', '/'); // browser mengubah link sendiri menjadi alamat lengkap saat disalin
        if (/^(href|src)$/.test(name) && !isSafeUrl(value)) return;
        if (pasted && name === 'src' && !/^\/(?!\/)/.test(value)) return;
        el.setAttribute(name, value.trim());
      });
      return el;
    }
    function put(leaf, ctx) {
      if (ctx.li) line = ctx.li;
      else if (!line) line = ctx.box.appendChild(doc.createElement(ctx.tag || 'p'));
      if (newLine && line.lastChild && !/^(BR|UL|OL)$/.test(line.lastChild.nodeName)) line.appendChild(doc.createElement('br'));
      newLine = false;
      var parent = line;
      ctx.marks.forEach(function (mark) {
        var last = parent.lastChild;
        parent = last && last.cloneNode(false).isEqualNode(mark) ? last : parent.appendChild(mark.cloneNode(false));
      });
      parent.appendChild(leaf);
      gap = leaf.nodeName === 'BR' || / $/.test(leaf.data || '');
    }
    function text(data, ctx) {
      // Teks di luar blok: baris kosong = paragraf baru, Enter sekali = pindah baris. Sama dengan render_article_content()
      (pasted || ctx.block ? [data] : data.split(/(\n\s*\n|\n)/)).forEach(function (part, i) {
        if (i % 2 && part.length > 1) return endLine();
        if (i % 2) return line && put(doc.createElement('br'), ctx);
        part = part.replace(/\s+/g, ' ');
        if (gap) part = part.trimStart();
        if (part) put(doc.createTextNode(part), ctx);
      });
    }
    function addItem(list, node, ctx) {
      var li = list.appendChild(doc.createElement('li'));
      gap = true;
      newLine = false;
      walk(node, Object.assign({}, ctx, { li: li, block: true }));
      trimEnd(li);
      if (!li.firstChild) li.remove();
      line = null;
      gap = true;
      newLine = false;
    }
    function addList(parent, node, ctx) {
      var list = parent.appendChild(doc.createElement(node.nodeName));
      node.childNodes.forEach(function (child) {
        if (child.nodeName === 'LI') addItem(list, child, ctx);
        else if (/^[UO]L$/.test(child.nodeName)) addList(list.lastChild || list.appendChild(doc.createElement('li')), child, ctx); // daftar bertingkat dari Google Docs
        else addItem(list, { childNodes: [child] }, ctx);
      });
      if (!list.firstChild) list.remove();
    }
    // shortcut: daftar bertingkat dari Word menjadi satu tingkat, baca "levelN" di mso-list bila tingkatnya dibutuhkan
    function addWordItem(node, marker, ctx) {
      var type = /[0-9a-z][.)]/i.test(marker.textContent) ? 'OL' : 'UL';
      marker.remove();
      endLine();
      var list = ctx.box.lastChild;
      addItem(list && list.nodeName === type ? list : ctx.box.appendChild(doc.createElement(type)), node, ctx);
    }
    function styled(marks, tag, value, active) {
      if (!value) return marks;
      marks = marks.filter(function (mark) { return mark.nodeName !== tag.toUpperCase(); });
      return active.test(value) ? marks.concat(doc.createElement(tag)) : marks;
    }
    function walk(parent, outer) {
      [].slice.call(parent.childNodes).forEach(function (node) {
        var tag = node.nodeName;
        if (node.nodeType === 3) return text(node.data, outer);
        if (node.nodeType !== 1 || DROPPED.test(tag)) return;
        if (tag === 'BR') return put(doc.createElement('br'), outer);
        if (tag === 'IMG') {
          var img = copy(node, 'img');
          return img.hasAttribute('src') && put(img, outer);
        }

        var marks = outer.marks;
        var mark = MARKS[tag] && copy(node, MARKS[tag]);
        if (mark && (tag !== 'A' || mark.hasAttribute('href')) && !marks.some(function (m) { return m.nodeName === mark.nodeName; })) marks = marks.concat(mark);
        if (pasted && !/^H\d$/.test(tag)) {
          marks = styled(marks, 'strong', node.style.fontWeight, /bold|[6-9]00/);
          marks = styled(marks, 'em', node.style.fontStyle, /italic|oblique/);
        }
        var ctx = Object.assign({}, outer, { marks: marks });

        if (/^[UO]L$/.test(tag)) {
          if (ctx.li) trimEnd(ctx.li);
          else endLine();
          addList(ctx.li || ctx.box, node, ctx);
          gap = true;
        } else if (ctx.li && (BLOCKS[tag] || OTHER_BLOCK.test(tag))) {
          newLine = true;
          walk(node, ctx);
          newLine = true;
        } else if (tag === 'HR') {
          endLine();
          ctx.box.appendChild(doc.createElement('hr'));
        } else if (tag === 'BLOCKQUOTE') {
          endLine();
          var quote = ctx.box.appendChild(doc.createElement('blockquote'));
          walk(node, Object.assign({}, ctx, { box: quote, block: true }));
          endLine();
          if (!quote.firstChild) quote.remove();
        } else if (BLOCKS[tag] || OTHER_BLOCK.test(tag)) {
          var marker = pasted && /mso-list:\s*l\d/i.test(node.getAttribute('style')) && node.querySelector('[style*="mso-list:Ignore" i]');
          if (marker) return addWordItem(node, marker, ctx);
          endLine();
          if (!pasted && /^(P|DIV)$/.test(tag) && !node.textContent.trim() && !node.querySelector('img, hr') && /<br|&nbsp;/.test(node.innerHTML)) {
            ctx.box.appendChild(doc.createElement('p')).appendChild(doc.createElement('br')); // baris kosong yang sengaja dibuat
            return;
          }
          walk(node, Object.assign({}, ctx, { tag: BLOCKS[tag] || ctx.tag, block: ctx.block || !!BLOCKS[tag] }));
          endLine();
        } else {
          walk(node, ctx);
        }
      });
    }

    walk(doc.body, { box: out, marks: [] });
    endLine();
    while (out.firstChild && out.firstChild.innerHTML === '<br>') out.firstChild.remove();
    while (out.lastChild && out.lastChild.innerHTML === '<br>') out.lastChild.remove();
    return out.innerHTML;
  }

  // Tanpa tag HTML berarti teks biasa, dan "<" yang bukan awal tag juga teks. Sama dengan render_article_content()
  function toHtml(content) {
    var hasTags = /<(p|h2|h3|h4|ul|ol|li|blockquote|div|strong|b|em|i|u|a|img|br|hr)[\s\/>]/i.test(content);
    return hasTags ? content.replace(/<(?![a-z\/!])/gi, '&lt;') : plainToHtml(content);
  }
  function plainToHtml(content) {
    return content.replace(/&/g, '&amp;').replace(/</g, '&lt;');
  }

  function synced() {
    shown = source.value;
    visual.classList.toggle('is-empty', visual.innerHTML === '<p><br></p>');
  }
  function showVisual() {
    var fresh = visual.cloneNode(false); // elemen baru, agar Ctrl+Z tidak menyisipkan lagi teks dari sebelum pindah tab
    fresh.innerHTML = tidy(toHtml(source.value)) || '<p><br></p>';
    visual.replaceWith(fresh);
    visual = fresh;
    synced();
  }
  function save() {
    source.value = tidy(visual.innerHTML).replace(/(<(?:ul|ol|blockquote)>|<\/(?:p|h[234]|ul|ol|li|blockquote)>|<hr>)/g, '$1\n').trim();
    synced();
  }
  function setTab(name) {
    tabs.forEach(function (tab) { tab.setAttribute('aria-pressed', tab.dataset.editorTab === name ? 'true' : 'false'); });
    visual.hidden = name !== 'visual';
    source.hidden = !visual.hidden;
    if (visual.hidden) return refreshButtons();
    showVisual();
    if (source.value !== source.defaultValue) save(); // yang disimpan sama dengan yang terlihat
  }

  function exec(command, value) {
    document.execCommand(command, false, value);
  }
  function closest(selector) {
    var node = getSelection().anchorNode;
    if (!node || !visual.contains(node)) return null;
    return (node.nodeType === 1 ? node : node.parentNode).closest(selector);
  }
  function isActive(format) {
    if (visual.hidden) return false;
    if (format === 'bold' || format === 'italic') return document.queryCommandState(format);
    return !!closest(format === 'link' ? 'a' : format);
  }
  function refreshButtons() {
    buttons.forEach(function (button) { button.setAttribute('aria-pressed', isActive(button.dataset.format) ? 'true' : 'false'); });
  }

  function selectedBlocks() {
    var range = getSelection().getRangeAt(0);
    var blocks = [].filter.call(visual.querySelectorAll('p, h2, h3, h4, li'), function (el) {
      return range.intersectsNode(el) && !el.querySelector('p, h2, h3, h4, li');
    });
    if (blocks.length > 1) {
      // Klik 3x di sebuah paragraf ikut menyentuh awal paragraf berikutnya
      var tail = document.createRange();
      tail.selectNodeContents(blocks[blocks.length - 1]);
      tail.setEnd(range.endContainer, range.endOffset);
      if (!tail.toString()) blocks.pop();
    }
    return blocks.length ? blocks : [closest('p, h2, h3, h4, li') || visual];
  }
  // Satu per satu, karena browser menggabungkan beberapa paragraf menjadi satu blok bila diubah sekaligus
  function formatBlocks(format) {
    var blocks = selectedBlocks();
    var active = isActive(format);
    var start, end;
    blocks.forEach(function (block) {
      var li = block.closest('li');
      var list = li && li.parentNode.nodeName;
      if (blocks.length > 1) getSelection().selectAllChildren(block);
      if (format === 'ul' && !active) {
        if (!li) exec('formatBlock', 'div'); // dari <p>, Chrome menaruh <ul> di dalam <p>
        if (list !== 'UL') exec('insertUnorderedList');
      } else {
        if (li) exec(list === 'OL' ? 'insertOrderedList' : 'insertUnorderedList');
        exec('formatBlock', active ? 'p' : format);
      }
      var range = getSelection().getRangeAt(0);
      start = start || range;
      end = range;
    });
    if (blocks.length > 1) getSelection().setBaseAndExtent(start.startContainer, start.startOffset, end.endContainer, end.endOffset);
  }
  function editLink() {
    var link = closest('a');
    var url = prompt('Alamat link, misalnya https://contoh.com. Kosongkan untuk menghapus link.', link ? link.getAttribute('href') : 'https://');
    if (url === null) return;
    // "www.contoh.com" tanpa https:// akan dianggap halaman di website sendiri
    url = url.trim().replace(/^(?=[^\s:\/?#@]+@)/, 'mailto:').replace(/^(?=[^\s:\/?#@]+\.[a-z]{2,})/i, 'https://');
    if (url === '' || url === 'https://') {
      if (link) getSelection().selectAllChildren(link);
      exec('unlink');
    } else if (!isSafeUrl(url)) {
      alert('Alamat link tidak valid. Awali dengan https://');
    } else if (link) {
      link.setAttribute('href', url); // atribut data-cta di link lama tetap ada
      save();
    } else if (getSelection().isCollapsed) {
      link = document.createElement('a');
      link.href = url;
      link.textContent = url;
      exec('insertHTML', link.outerHTML);
    } else {
      exec('createLink', url);
    }
  }

  var HTML_TAGS = {
    bold: ['<strong>', '</strong>'],
    italic: ['<em>', '</em>'],
    h2: ['<h2>', '</h2>'],
    h3: ['<h3>', '</h3>'],
    ul: ['<ul>\n  <li>', '</li>\n</ul>', '</li>\n  <li>'],
    link: ['<a href="https://">', '</a>']
  };
  function wrapSource(tags) {
    var start = source.selectionStart, end = source.selectionEnd;
    var selected = source.value.substring(start, end) || 'Teks di sini';
    if (tags[2]) selected = selected.trim().split(/\s*\n\s*/).join(tags[2]);
    source.setRangeText(tags[0] + selected + tags[1], start, end, 'end');
    source.focus();
  }

  buttons.forEach(function (button) {
    var format = button.dataset.format;
    button.addEventListener('mousedown', function (e) { e.preventDefault(); }); // teks yang dipilih tetap terpilih
    button.addEventListener('click', function () {
      if (visual.hidden) return wrapSource(HTML_TAGS[format]);
      visual.focus();
      if (format === 'bold' || format === 'italic') exec(format);
      else if (format === 'link') editLink();
      else formatBlocks(format);
      refreshButtons();
    });
  });
  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () { setTab(tab.dataset.editorTab); });
  });
  document.addEventListener('selectionchange', function () {
    if (closest('.wp-visual')) refreshButtons();
  });

  // Dipasang di pembungkusnya, karena showVisual() mengganti elemen Visual
  box.addEventListener('input', function (e) {
    if (e.target !== visual) return;
    if (/^(<br>)?$/.test(visual.innerHTML)) exec('formatBlock', 'p'); // semua isi dihapus: siapkan paragraf baru
    // Saat dua blok digabung, browser menyisipkan style agar huruf lama tetap besar
    visual.querySelectorAll('[style]').forEach(function (el) { el.removeAttribute('style'); });
    save();
    if (e.inputType === 'insertFromDrop') showVisual(); // teks yang diseret dari luar ikut dirapikan
  });
  box.addEventListener('beforeinput', function (e) {
    var line = e.inputType === 'insertParagraph' && closest('blockquote > *');
    if (!line || line.textContent.trim() || line.querySelector('img')) return;
    e.preventDefault(); // Enter di baris kosong: keluar dari kutipan
    exec('outdent');
    exec('formatBlock', 'p');
  });
  box.addEventListener('paste', function (e) {
    if (visual.hidden) return;
    var html = e.clipboardData.getData('text/html');
    e.preventDefault();
    html = html ? tidy(html, true) : tidy(plainToHtml(e.clipboardData.getData('text/plain')));
    if (/^<p>/.test(html) && html.indexOf('</p>') === html.length - 4) html = html.slice(3, -4); // satu paragraf: sambung di posisi kursor
    if (html) exec('insertHTML', html);
  });
  // Tombol Back mengembalikan isi textarea, tetapi tidak isi tab Visual
  window.addEventListener('pageshow', function () {
    if (!visual.hidden && source.value !== shown) showVisual();
  });

  exec('defaultParagraphSeparator', 'p'); // Enter = <p> baru, Shift+Enter = <br>
  exec('styleWithCSS', false);
  setTab('visual');
})();
