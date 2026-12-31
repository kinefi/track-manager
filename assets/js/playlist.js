// Playlist block: player, search, sorting, autoplay and play counts.
(function () {
  'use strict';

  // Same rules as Playlist::songs() in PHP.
  function compare(a, b, sort) {
    let diff = 0;
    if (sort === 'alpha') {
      diff = a.title.localeCompare(b.title, 'tr');
    } else if (sort === 'oldest') {
      diff = (Number(a.year) || 1e9) - (Number(b.year) || 1e9);
    } else if (sort === 'newest') {
      diff = Number(b.year) - Number(a.year);
    } else if (sort === 'popular') {
      diff = Number(b.plays) - Number(a.plays);
    }
    return diff || Number(a.position) - Number(b.position);
  }

  const PARAM = 'tm_liste';
  const STORE = 'tmPlaylist';

  // "12-5-9" to IDs: unknown songs and repeats are dropped.
  function parseIds(text, known) {
    return [...new Set(String(text || '').split('-'))].filter((id) => known.includes(id));
  }

  function move(ids, id, step) {
    const next = ids.slice();
    const from = next.indexOf(id);
    const to = from + step;
    if (from < 0 || to < 0 || to >= next.length) {
      return next;
    }
    next.splice(to, 0, next.splice(from, 1)[0]);
    return next;
  }

  function shareLinks(url, text) {
    const u = encodeURIComponent(url);
    const t = encodeURIComponent(text);
    const both = encodeURIComponent(`${text} ${url}`);
    return {
      whatsapp: `https://wa.me/?text=${both}`,
      telegram: `https://t.me/share/url?url=${u}&text=${t}`,
      x: `https://twitter.com/intent/tweet?url=${u}&text=${t}`,
      facebook: `https://www.facebook.com/sharer/sharer.php?u=${u}`,
      bluesky: `https://bsky.app/intent/compose?text=${both}`,
      email: `mailto:?subject=${t}&body=${u}`,
    };
  }

  if (typeof module !== 'undefined') {
    module.exports = { compare, parseIds, move, shareLinks };
    return;
  }

  function init(root) {
    const list = root.querySelector('.tm-pl-list');
    if (!list) {
      return;
    }
    const find = (selector) => root.querySelector(selector);
    const audio = find('audio');
    const cover = find('.tm-pl-cover img');
    const year = find('.tm-pl-year');
    const title = find('.tm-pl-title');
    const page = find('.tm-pl-page');
    const extras = find('.tm-pl-extras');
    const status = find('.tm-pl-status');
    const search = find('.tm-pl-search');
    const sort = find('.tm-pl-sort');
    const count = find('.tm-pl-count');
    const empty = find('.tm-pl-empty');
    const lists = root.dataset.lists === '1';
    const songs = Array.from(list.querySelectorAll('.tm-pl-item')).map((button) => ({
      button,
      row: button.parentNode,
      ...button.dataset,
      text: window.tmSearch.fold(button.dataset.search),
    }));
    const byId = new Map(songs.map((song) => [song.id, song]));
    const known = songs.map((song) => song.id);
    let order = list.dataset.sort;
    let current = songs[0];
    let counted = false;
    let view = 'all'; // "all", "mine" (kept in this browser) or "link" (from the address).
    let mine = [];
    let linked = [];

    // The songs of the open view, in playing order.
    function queue() {
      if (view === 'all') {
        return songs.slice().sort((a, b) => compare(a, b, order));
      }
      return (view === 'mine' ? mine : linked).map((id) => byId.get(id));
    }

    // Numbers follow the visible rows; the playing song shows a triangle.
    function number(rows) {
      let n = 0;
      rows.forEach((song) => {
        n += song.row.hidden ? 0 : 1;
        const label = song.button.querySelector('.tm-pl-num');
        if (label) {
          label.textContent = song === current && !audio.paused ? '▶' : n;
        }
      });
      return n;
    }

    function render() {
      const rows = queue();
      const query = search ? search.value.trim() : '';
      const scrolled = list.scrollTop;
      songs.forEach((song) => {
        song.row.hidden = true;
        const plays = song.button.querySelector('.tm-pl-plays');
        if (plays) {
          plays.hidden = view !== 'all' || order !== 'popular';
        }
      });
      rows.forEach((song, index) => {
        list.appendChild(song.row);
        song.row.hidden = !window.tmSearch.matches(song.text, query);
        if (lists) {
          const added = mine.includes(song.id);
          const toggle = song.row.querySelector('[data-tool="toggle"]');
          toggle.textContent = added ? '✓' : '+';
          toggle.setAttribute('aria-pressed', String(added));
          const up = song.row.querySelector('[data-tool="up"]');
          const down = song.row.querySelector('[data-tool="down"]');
          up.hidden = down.hidden = view !== 'mine' || query !== '';
          up.disabled = index === 0;
          down.disabled = index === rows.length - 1;
        }
      });
      list.scrollTop = scrolled;
      const found = number(rows);
      empty.hidden = found > 0;
      if (view === 'mine' && !mine.length) {
        empty.textContent = root.dataset.mineEmpty;
      } else if (view === 'link' && !linked.length) {
        empty.textContent = root.dataset.gone;
      } else {
        empty.textContent = root.dataset.noMatch;
      }
      count.textContent = query
        ? `${count.dataset.found} (${found}/${rows.length})`
        : `${count.dataset.all} (${rows.length})`;
      if (lists) {
        renderLists(rows);
      }
    }

    function listUrl() {
      const url = new URL(window.location.href);
      const ids = view === 'mine' ? mine : linked;
      if (view !== 'all' && ids.length) {
        url.searchParams.set(PARAM, ids.join('-'));
      } else {
        url.searchParams.delete(PARAM);
      }
      url.hash = '';
      return url.toString();
    }

    function renderLists(rows) {
      find('.tm-pl-mine').textContent = mine.length;
      root.querySelectorAll('.tm-pl-tabs button').forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.view === view));
      });
      if (sort) {
        sort.hidden = view !== 'all';
      }
      find('.tm-pl-actions').hidden = view === 'all';
      find('.tm-pl-save').hidden = view !== 'link' || !rows.length;
      find('.tm-pl-clear').hidden = view !== 'mine' || !rows.length;
      find('.tm-pl-share').hidden = !rows.length;
      if (!rows.length) {
        closeShare();
      }
      const links = shareLinks(listUrl(), root.dataset.shareText);
      root.querySelectorAll('.tm-pl-share-menu a').forEach((link) => {
        link.href = links[link.dataset.network];
      });
    }

    // The address follows the open list, so that a bookmark keeps it.
    function syncAddress() {
      window.history.replaceState(window.history.state, '', listUrl());
    }

    function closeShare() {
      find('.tm-pl-share-menu').hidden = true;
      find('.tm-pl-share').setAttribute('aria-expanded', 'false');
    }

    function note(text) {
      find('.tm-pl-note').textContent = text;
    }

    // Saved IDs of songs that are not in this block are kept for other playlist pages.
    let elsewhere = [];
    function load() {
      let saved = [];
      try {
        saved = JSON.parse(window.localStorage.getItem(STORE) || '[]');
      } catch (e) { /* Start empty. */ }
      saved = Array.isArray(saved) ? saved.map(String) : [];
      mine = saved.filter((id) => known.includes(id));
      elsewhere = saved.filter((id) => !known.includes(id));
    }

    function save(ids) {
      mine = ids;
      try {
        window.localStorage.setItem(STORE, JSON.stringify([...mine, ...elsewhere]));
      } catch (e) { /* Private mode: the list lasts as long as the page. */ }
    }

    function showExtras(song) {
      if (!extras) {
        return;
      }
      extras.textContent = '';
      JSON.parse(song.extras).forEach((extra) => {
        const link = document.createElement('a');
        link.href = `${song.url}#${extra.anchor}`;
        link.target = '_blank';
        link.rel = 'noopener';
        link.title = extra.label;
        link.setAttribute('aria-label', extra.label);
        link.textContent = extra.icon;
        extras.appendChild(link);
      });
    }

    function show(song) {
      current = song;
      counted = false;
      songs.forEach((s) => s.button.classList.toggle('is-active', s === song));
      cover.hidden = !song.cover;
      cover.src = song.cover;
      if (year) {
        year.hidden = !Number(song.year);
        year.textContent = Number(song.year) ? song.year : '';
      }
      title.textContent = song.title;
      if (page) {
        page.href = song.url;
      }
      showExtras(song);
      audio.src = song.audio;
    }

    // Scrolls inside the list only; the page stays where it is.
    function reveal(song) {
      const box = list.getBoundingClientRect();
      const row = song.row.getBoundingClientRect();
      if (row.top < box.top) {
        list.scrollTop -= box.top - row.top;
      } else if (row.bottom > box.bottom) {
        list.scrollTop += row.bottom - box.bottom;
      }
    }

    function start() {
      audio.play().catch(() => number(queue()));
    }

    function play(song) {
      show(song);
      start();
      number(queue());
      reveal(song);
    }

    function setUpControls() {
      const box = find('.tm-pl-controls');
      const toggle = find('.tm-pl-play');
      const seek = find('.tm-pl-seek');
      const time = find('.tm-pl-time');
      const mute = find('.tm-pl-mute');
      const clock = (seconds) => `${Math.floor(seconds / 60)}:${String(Math.floor(seconds % 60)).padStart(2, '0')}`;
      const update = () => {
        const length = Number.isFinite(audio.duration) ? audio.duration : 0;
        seek.value = length ? Math.round((audio.currentTime / length) * 1000) : 0;
        time.textContent = length ? `${clock(audio.currentTime)} / ${clock(length)}` : clock(audio.currentTime);
        toggle.classList.toggle('is-playing', !audio.paused);
        toggle.setAttribute('aria-label', audio.paused ? toggle.dataset.play : toggle.dataset.pause);
      };
      // Without JavaScript the browser's own player stays.
      audio.controls = false;
      audio.hidden = true;
      box.hidden = false;
      toggle.addEventListener('click', () => (audio.paused ? start() : audio.pause()));
      find('.tm-pl-stop').addEventListener('click', () => {
        audio.pause();
        audio.currentTime = 0;
        status.textContent = root.dataset.selected;
        update();
      });
      seek.addEventListener('input', () => {
        if (Number.isFinite(audio.duration)) {
          audio.currentTime = (seek.value / 1000) * audio.duration;
        }
      });
      mute.addEventListener('click', () => {
        audio.muted = !audio.muted;
        mute.textContent = audio.muted ? '🔇' : '🔊';
        mute.setAttribute('aria-pressed', String(audio.muted));
      });
      ['play', 'pause', 'timeupdate', 'loadedmetadata', 'emptied'].forEach((name) => audio.addEventListener(name, update));
      update();
    }

    function open(next) {
      view = next;
      if (search) {
        search.value = '';
      }
      note('');
      closeShare();
      const rows = queue();
      // Do not interrupt a playing song.
      if (audio.paused && rows.length && !rows.includes(current)) {
        show(rows[0]);
      }
      render();
      syncAddress();
    }

    function addPlay(song) {
      fetch(root.dataset.endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: Number(song.id) }),
        keepalive: true,
      }).then((response) => (response.ok ? response.json() : null)).then((data) => {
        // The count is only on the page for administrators.
        const shown = song.button.querySelector('.tm-pl-plays span');
        if (data && data.counted && shown) {
          song.plays = Number(song.plays) + 1;
          shown.textContent = song.plays;
        }
      }).catch(() => { /* Counting is optional; playing goes on. */ });
    }

    function copy(url, message) {
      // Without HTTPS there is no clipboard access: show the link to copy by hand.
      const byHand = () => window.prompt(root.dataset.copy, url);
      if (!navigator.clipboard) {
        byHand();
        return;
      }
      navigator.clipboard.writeText(url).then(() => note(message), byHand);
    }

    function setUpLists() {
      load();
      root.querySelectorAll('.tm-pl-tabs button').forEach((button) => {
        button.addEventListener('click', () => open(button.dataset.view));
      });
      list.addEventListener('click', (event) => {
        const tool = event.target.closest('[data-tool]');
        if (!tool) {
          return;
        }
        const id = tool.closest('li').querySelector('.tm-pl-item').dataset.id;
        if (tool.dataset.tool === 'toggle') {
          save(mine.includes(id) ? mine.filter((other) => other !== id) : [...mine, id]);
        } else {
          save(move(mine, id, tool.dataset.tool === 'up' ? -1 : 1));
        }
        note('');
        render();
        syncAddress();
      });
      find('.tm-pl-clear').addEventListener('click', () => {
        if (window.confirm(root.dataset.clear)) {
          save([]);
          render();
          syncAddress();
        }
      });
      find('.tm-pl-save').addEventListener('click', () => {
        if (mine.length && mine.join('-') !== linked.join('-') && !window.confirm(root.dataset.replace)) {
          return;
        }
        save(linked.slice());
        open('mine');
        note(root.dataset.saved);
      });
      const menu = find('.tm-pl-share-menu');
      const share = find('.tm-pl-share');
      share.addEventListener('click', () => {
        menu.hidden = !menu.hidden;
        share.setAttribute('aria-expanded', String(!menu.hidden));
      });
      find('[data-network="copy"]').addEventListener('click', () => copy(listUrl(), root.dataset.copied));
      find('[data-network="signal"]').addEventListener('click', () => copy(listUrl(), root.dataset.signal));
      const other = find('[data-network="other"]');
      other.hidden = !navigator.share;
      other.addEventListener('click', () => {
        navigator.share({ title: root.dataset.shareText, url: listUrl() }).catch(() => { /* Closed by the visitor. */ });
      });

      const param = new URLSearchParams(window.location.search).get(PARAM);
      if (param !== null) {
        linked = parseIds(param, known);
        if (linked.length && linked.join('-') === mine.join('-')) {
          view = 'mine';
        } else {
          view = 'link';
          find('.tm-pl-tabs [data-view="link"]').hidden = false;
        }
        const rows = queue();
        if (rows.length) {
          show(rows[0]);
        }
      }
    }

    songs.forEach((song) => song.button.addEventListener('click', () => {
      if (search && search.value) {
        search.value = '';
        render();
      }
      // A second click on the playing song pauses it; the next one goes on.
      if (song !== current) {
        play(song);
      } else if (audio.paused) {
        start();
      } else {
        audio.pause();
      }
    }));
    if (search) {
      search.addEventListener('input', render);
    }
    if (sort) {
      sort.addEventListener('change', () => {
        order = sort.value;
        render();
      });
      // A browser may restore the previous selection when going back.
      order = sort.value;
    }
    audio.addEventListener('play', () => {
      // Only one playlist or song player sounds at a time.
      document.querySelectorAll('audio').forEach((other) => other !== audio && other.pause());
      status.textContent = root.dataset.playing;
      number(queue());
      if (!counted) {
        counted = true;
        addPlay(current);
      }
    });
    audio.addEventListener('pause', () => {
      // "Stop" rewinds before this event arrives.
      status.textContent = audio.currentTime ? root.dataset.paused : root.dataset.selected;
      number(queue());
    });
    audio.addEventListener('ended', () => {
      counted = false;
      const rows = queue();
      // A song outside the open list is followed by the first one of the list.
      const next = rows[(rows.indexOf(current) + 1) % rows.length];
      if (root.dataset.autoplay === '1' && next && next !== current) {
        play(next);
      }
    });
    setUpControls();
    if (lists) {
      setUpLists();
    }
    render();
  }

  document.querySelectorAll('.tm-playlist').forEach(init);
})();
