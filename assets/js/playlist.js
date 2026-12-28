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

  if (typeof module !== 'undefined') {
    module.exports = { compare };
    return;
  }

  function init(root) {
    const list = root.querySelector('.tm-pl-list');
    if (!list) {
      return;
    }
    const audio = root.querySelector('audio');
    const cover = root.querySelector('.tm-pl-cover img');
    const year = root.querySelector('.tm-pl-year');
    const title = root.querySelector('.tm-pl-title');
    const page = root.querySelector('.tm-pl-page');
    const status = root.querySelector('.tm-pl-status');
    const search = root.querySelector('.tm-pl-search');
    const sort = root.querySelector('.tm-pl-sort');
    const count = root.querySelector('.tm-pl-count');
    const empty = root.querySelector('.tm-pl-empty');
    const songs = Array.from(list.querySelectorAll('.tm-pl-item')).map((button) => ({
      button,
      ...button.dataset,
      text: window.tmSearch.fold(button.dataset.search),
    }));
    let order = list.dataset.sort;
    let current = songs[0];
    let counted = false;

    // Numbers follow the visible rows; the playing song shows a triangle.
    function number() {
      let n = 0;
      songs.forEach((song) => {
        const shown = !song.button.parentNode.hidden;
        n += shown ? 1 : 0;
        song.button.querySelector('.tm-pl-num').textContent = song === current && !audio.paused ? '▶' : n;
      });
      return n;
    }

    function filter() {
      const query = search ? search.value.trim() : '';
      songs.forEach((song) => {
        song.button.parentNode.hidden = !window.tmSearch.matches(song.text, query);
      });
      const found = number();
      empty.hidden = found > 0;
      count.textContent = query
        ? `${count.dataset.found} (${found}/${songs.length})`
        : `${count.dataset.all} (${songs.length})`;
    }

    function arrange() {
      songs.sort((a, b) => compare(a, b, order)).forEach((song) => {
        list.appendChild(song.button.parentNode);
        song.button.querySelector('.tm-pl-plays').hidden = order !== 'popular';
      });
      number();
    }

    function play(song) {
      current = song;
      counted = false;
      songs.forEach((s) => s.button.classList.toggle('is-active', s === song));
      cover.hidden = !song.cover;
      cover.src = song.cover;
      year.hidden = !Number(song.year);
      year.textContent = song.year;
      title.textContent = song.title;
      page.href = song.url;
      audio.src = song.audio;
      audio.play().catch(() => number());
      number();
    }

    function addPlay(song) {
      fetch(root.dataset.endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: Number(song.id) }),
        keepalive: true,
      }).then((response) => (response.ok ? response.json() : null)).then((data) => {
        if (data) {
          song.plays = data.plays;
          song.button.querySelector('.tm-pl-plays span').textContent = data.plays;
        }
      }).catch(() => { /* Counting is optional; playing goes on. */ });
    }

    songs.forEach((song) => song.button.addEventListener('click', () => {
      if (search && search.value) {
        search.value = '';
        filter();
      }
      play(song);
    }));
    if (search) {
      search.addEventListener('input', filter);
    }
    if (sort) {
      sort.addEventListener('change', () => {
        order = sort.value;
        arrange();
      });
    }
    audio.addEventListener('play', () => {
      // Only one playlist or song player sounds at a time.
      document.querySelectorAll('audio').forEach((other) => other !== audio && other.pause());
      status.textContent = root.dataset.playing;
      number();
      if (!counted) {
        counted = true;
        addPlay(current);
      }
    });
    audio.addEventListener('pause', () => {
      status.textContent = root.dataset.paused;
      number();
    });
    audio.addEventListener('ended', () => {
      counted = false;
      if (root.dataset.autoplay === '1' && songs.length > 1) {
        play(songs[(songs.indexOf(current) + 1) % songs.length]);
      }
    });
    // A browser may restore the previous selection when going back.
    if (sort && sort.value !== order) {
      order = sort.value;
      arrange();
    }
    filter();
  }

  document.querySelectorAll('.tm-playlist').forEach(init);
})();
