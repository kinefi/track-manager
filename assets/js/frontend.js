document.addEventListener('DOMContentLoaded', function () {
  const cfg = window.tmConfig || {};

  function copyText(text, callback) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(callback).catch(() => fallbackCopy(text, callback));
    } else {
      fallbackCopy(text, callback);
    }
  }

  function fallbackCopy(text, callback) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try {
      document.execCommand('copy');
      if (callback) callback();
    } catch (e) {}
    document.body.removeChild(ta);
  }

  document.querySelectorAll('.sb-lyrics-tabs .sb-tab-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const section = btn.closest('section');
      const target = btn.getAttribute('data-pane');
      section.querySelectorAll('.sb-lyrics-tabs .sb-tab-btn').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');

      section.querySelectorAll('.sb-chord-pane').forEach((pane) => {
        pane.classList.toggle('active', pane.getAttribute('data-pane-name') === target);
      });
    });
  });

  const openTab = (url) => window.open(url, '_blank', 'noopener,noreferrer');

  function flash(el, text) {
    if (!el) return;
    const orig = el.textContent;
    el.textContent = text;
    setTimeout(() => { el.textContent = orig; }, 1800);
  }

  // Prints only the lyrics; "Save as PDF" in the print dialog gives the file.
  function printLyrics(title, pane) {
    const sheet = document.createElement('div');
    sheet.id = 'tm-print';
    sheet.className = 'sb-song-page';
    const heading = document.createElement('h2');
    heading.textContent = title;
    sheet.appendChild(heading);
    sheet.appendChild(pane.cloneNode(true));
    document.body.appendChild(sheet);
    document.body.classList.add('tm-printing');
    const done = () => {
      document.body.classList.remove('tm-printing');
      sheet.remove();
      window.removeEventListener('afterprint', done);
    };
    window.addEventListener('afterprint', done);
    window.print();
  }

  document.querySelectorAll('.tm-menu').forEach(function (menu) {
    const toggle = menu.querySelector('.tm-menu-toggle');
    const list = menu.querySelector('.tm-menu-list');
    const setOpen = (open) => {
      list.hidden = !open;
      toggle.setAttribute('aria-expanded', String(open));
    };
    toggle.addEventListener('click', () => setOpen(list.hidden));
    document.addEventListener('click', (e) => { if (!menu.contains(e.target)) setOpen(false); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });

    menu.querySelectorAll('[data-lyrics-action]').forEach(function (item) {
      item.addEventListener('click', function () {
        const section = menu.closest('section');
        const plain = section.querySelector('[data-pane-name="lyrics"]');
        const title = menu.getAttribute('data-share-title') || document.title;
        const action = item.getAttribute('data-lyrics-action');
        if (!plain) return;
        setOpen(false);

        if (action === 'copy') {
          // Always the plain lyrics: chords would paste glued to the words.
          copyText(plain.textContent.trim(), () => flash(toggle, cfg.copiedText || 'Kopyalandı!'));
        } else if (action === 'pdf') {
          // The visible view, so teachers can print the chords.
          printLyrics(title, section.querySelector('.sb-chord-pane.active') || plain);
        } else {
          openTab('https://api.whatsapp.com/send?text=' + encodeURIComponent(title + '\n\n' + plain.textContent.trim() + '\n\n' + window.location.href));
        }
      });
    });
  });

  document.querySelectorAll('.tm-narration-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const box = btn.closest('section').querySelector('.tm-narration');
      const open = box.hidden;
      box.hidden = !open;
      btn.setAttribute('aria-expanded', String(open));
      const frame = box.querySelector('iframe');
      if (open) {
        frame.src = 'https://www.youtube.com/embed/' + encodeURIComponent(btn.getAttribute('data-video-id')) + '?autoplay=1';
      } else {
        frame.removeAttribute('src'); // Stops playback.
      }
    });
  });

  document.querySelectorAll('.sb-game-wrap').forEach(function (wrap) {
    const stage = wrap.querySelector('.sb-game-stage');
    const exit = wrap.querySelector('.tm-game-exit');
    const button = wrap.closest('section').querySelector('.tm-game-full');
    const gw = parseInt(wrap.getAttribute('data-w'), 10) || 1280;
    const gh = parseInt(wrap.getAttribute('data-h'), 10) || 720;

    // Show the whole game: scale its design-size box to the wrapper (page width, or the screen in full screen).
    const layout = function () {
      const w = wrap.clientWidth;
      const h = wrap.clientHeight;
      if (!w || !h) return;
      const scale = Math.min(w / gw, h / gh);
      const x = (w - gw * scale) / 2;
      const y = (h - gh * scale) / 2;
      stage.style.transform = 'translate(' + x + 'px,' + y + 'px) scale(' + scale + ')';
    };
    layout();
    if (window.ResizeObserver) {
      new ResizeObserver(layout).observe(wrap);
    } else {
      window.addEventListener('resize', layout);
    }

    // iPhones cannot make an element full screen, so cover the window instead.
    const cover = (on) => {
      wrap.classList.toggle('tm-full', on);
      exit.hidden = !on;
    };
    exit.addEventListener('click', () => cover(false));
    button.addEventListener('click', function () {
      if (wrap.requestFullscreen) {
        wrap.requestFullscreen().catch(() => cover(true));
      } else {
        cover(true);
      }
    });
  });

  document.querySelectorAll('.sb-video-tabs .sb-tab-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const section = btn.closest('section');
      const frame = section.querySelector('.sb-yt-frame');
      const vidId = btn.getAttribute('data-video-id');
      if (frame && vidId) {
        frame.src = 'https://www.youtube.com/embed/' + encodeURIComponent(vidId);
      }
      section.querySelectorAll('.sb-video-tabs .sb-tab-btn').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
    });
  });

  document.querySelectorAll('.sb-accordion-header').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const isOpen = btn.getAttribute('aria-expanded') === 'true';
      const section = btn.closest('.sb-materials-section') || document;

      section.querySelectorAll('.sb-accordion-header').forEach(function (h) {
        h.setAttribute('aria-expanded', 'false');
        if (h.nextElementSibling) h.nextElementSibling.classList.remove('open');
      });

      if (!isOpen) {
        btn.setAttribute('aria-expanded', 'true');
        if (btn.nextElementSibling) btn.nextElementSibling.classList.add('open');
      }
    });
  });

  document.querySelectorAll('.sb-share-icon-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const bar = btn.closest('.sb-top-share-bar');
      const toast = bar.querySelector('.sb-share-toast');
      const title = bar.getAttribute('data-share-title') || document.title;
      const platform = btn.getAttribute('data-platform');
      const link = window.location.href;
      const copyLink = (message) => copyText(link, () => {
        toast.textContent = message;
        setTimeout(() => { toast.textContent = ''; }, 4000);
      });

      if (platform === 'whatsapp') {
        openTab('https://api.whatsapp.com/send?text=' + encodeURIComponent(title + ' ' + link));
      } else if (platform === 'telegram') {
        openTab('https://t.me/share/url?url=' + encodeURIComponent(link) + '&text=' + encodeURIComponent(title));
      } else if (platform === 'signal') {
        // Signal has no web share link: use the system share sheet, else copy.
        if (navigator.share) {
          navigator.share({ title: title, url: link }).catch(() => {});
        } else {
          copyLink(cfg.signalCopied || 'Bağlantı kopyalandı!');
        }
      } else {
        copyLink(cfg.linkCopied || 'Bağlantı kopyalandı!');
      }
    });
  });

  document.querySelectorAll('[data-share-direct-url]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const title = btn.getAttribute('data-share-direct-title') || '';
      const link = btn.getAttribute('data-share-direct-url') || window.location.href;
      if (navigator.share) {
        navigator.share({ title: title, url: link }).catch(() => {});
      } else {
        copyText(link, function () {
          const orig = btn.textContent;
          btn.textContent = cfg.copiedText || 'Kopyalandı!';
          setTimeout(() => { btn.textContent = orig; }, 1800);
        });
      }
    });
  });

  document.querySelectorAll('.tm-feedback-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      const statusEl = form.querySelector('.sb-form-status');
      const submitBtn = form.querySelector('button[type="submit"]');
      const ajaxUrl = cfg.ajaxUrl || '/wp-admin/admin-ajax.php';
      const errorText = cfg.feedbackError || 'Hata oluştu.';

      const show = function (ok, message) {
        if (!statusEl) return;
        statusEl.style.color = ok ? 'var(--sb-green)' : 'var(--sb-accent)';
        statusEl.textContent = message;
      };
      const send = function (body) {
        return fetch(ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' }).then((res) => res.json());
      };

      const data = new FormData(form);
      data.append('action', 'tm_submit_feedback');
      data.append('post_id', form.getAttribute('data-post-id') || '0');
      const nonceRequest = new FormData();
      nonceRequest.append('action', 'tm_feedback_nonce');

      if (submitBtn) submitBtn.disabled = true;
      show(true, '');

      // The nonce is fetched now, because a cached page would carry an expired one.
      send(nonceRequest)
        .then((res) => {
          if (!res || res.success !== true) throw new Error('nonce');
          data.append('nonce', res.data.nonce);
          return send(data);
        })
        .then((res) => {
          const ok = !!res && res.success === true;
          const fallback = ok ? cfg.feedbackSaved || 'Teşekkürler!' : errorText;
          show(ok, (res && res.data && res.data.message) || fallback);
          if (ok) form.reset();
        })
        .catch(() => show(false, errorText))
        .finally(() => {
          if (submitBtn) submitBtn.disabled = false;
        });
    });
  });
});
