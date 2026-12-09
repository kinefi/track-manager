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

  // Lyrics & Chords Tabs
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

  // Copy Lyrics
  document.querySelectorAll('.tm-copy-lyrics').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const section = btn.closest('section');
      const activePane = section.querySelector('.sb-chord-pane.active') || section.querySelector('[data-pane-name="lyrics"]');
      if (!activePane) return;

      const orig = btn.textContent;
      copyText(activePane.innerText.trim(), function () {
        btn.textContent = cfg.copiedText || 'Kopyalandı!';
        setTimeout(() => { btn.textContent = orig; }, 1800);
      });
    });
  });

  // Multi-tab Video Switcher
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

  // Accordions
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

  // Share Bar
  document.querySelectorAll('.sb-share-icon-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const bar = btn.closest('.sb-top-share-bar');
      const toast = bar ? bar.querySelector('.sb-share-toast') : null;
      const title = bar ? bar.getAttribute('data-share-title') || document.title : document.title;
      const platform = btn.getAttribute('data-platform');
      const url = encodeURIComponent(window.location.href);
      const text = encodeURIComponent(title);

      if (platform === 'whatsapp') {
        window.open('https://api.whatsapp.com/send?text=' + text + '%20' + url, '_blank', 'noopener,noreferrer');
      } else if (platform === 'facebook') {
        window.open('https://www.facebook.com/sharer/sharer.php?u=' + url, '_blank', 'noopener,noreferrer');
      } else if (platform === 'instagram') {
        copyText(window.location.href, function () {
          if (toast) {
            toast.textContent = cfg.igCopied || 'Bağlantı kopyalandı!';
            setTimeout(() => { toast.textContent = ''; }, 3000);
          }
        });
      }
    });
  });

  // Direct Material Share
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

  // Feedback Form
  document.querySelectorAll('.tm-feedback-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      const statusEl = form.querySelector('.sb-form-status');
      const submitBtn = form.querySelector('button[type="submit"]');
      const data = new FormData(form);
      data.append('action', 'tm_submit_feedback');
      data.append('nonce', cfg.nonce || '');
      data.append('post_id', form.getAttribute('data-post-id') || '0');

      if (submitBtn) submitBtn.disabled = true;

      fetch(cfg.ajaxUrl || '/wp-admin/admin-ajax.php', {
        method: 'POST',
        body: data
      })
        .then((res) => res.json())
        .then((res) => {
          if (statusEl) {
            statusEl.style.color = res.success ? 'var(--sb-green)' : 'var(--sb-accent)';
            statusEl.textContent = (res.data && res.data.message) ? res.data.message : (cfg.feedbackSaved || 'Teşekkürler!');
          }
          if (res.success) form.reset();
        })
        .catch(() => {
          if (statusEl) {
            statusEl.style.color = 'var(--sb-accent)';
            statusEl.textContent = cfg.feedbackError || 'Hata oluştu.';
          }
        })
        .finally(() => {
          if (submitBtn) submitBtn.disabled = false;
        });
    });
  });
});
