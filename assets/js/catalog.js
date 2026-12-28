// Song catalogue: instant search, topic filter, card/list view and sorting.
(function () {
  'use strict';

  // "Uçurtma", "UÇURTMA" and "ucurtma" are the same word for searching.
  function fold(text) {
    return String(text)
      .replace(/İ/g, 'i')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[̀-ͯ]/g, '')
      .replace(/ı/g, 'i')
      .replace(/['’‘`]/g, '')
      .replace(/[^\p{L}\p{N}]+/gu, ' ')
      .trim();
  }

  function matches(haystack, query) {
    return fold(query).split(' ').every((word) => haystack.includes(word));
  }

  function compare(a, b, sort) {
    if (sort === 'oldest') {
      const diff = (Number(a.year) || Infinity) - (Number(b.year) || Infinity);
      if (diff) {
        return diff;
      }
    }
    return a.title.localeCompare(b.title, 'tr');
  }

  if (typeof module !== 'undefined') {
    module.exports = { fold, matches, compare };
    return;
  }

  // Shared with the playlist block.
  window.tmSearch = { fold, matches };

  const VIEW_KEY = 'tmCatalogView';

  function init(root) {
    const list = root.querySelector('.tm-cat-songs');
    if (!list) {
      return;
    }
    const songs = Array.from(list.children).map((node) => ({
      node,
      title: node.dataset.title,
      year: node.dataset.year,
      tags: node.dataset.tags.split(' '),
      text: fold(node.dataset.search),
    }));
    const search = root.querySelector('.tm-cat-search');
    const empty = root.querySelector('.tm-cat-empty');
    const sort = root.querySelector('.tm-cat-sort');
    const tagButtons = Array.from(root.querySelectorAll('.tm-cat-filter button'));
    let tag = new URLSearchParams(window.location.search).get('tm_etiket') || '';
    if (!tagButtons.some((button) => button.dataset.tag === tag)) {
      tag = '';
    }

    function filter() {
      let found = 0;
      songs.forEach((song) => {
        const show = (!tag || song.tags.includes(tag)) && matches(song.text, search.value);
        song.node.hidden = !show;
        found += show ? 1 : 0;
      });
      empty.hidden = found > 0;
      tagButtons.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.tag === tag)));
    }

    function setView(view) {
      root.dataset.view = view;
      root.querySelectorAll('.tm-cat-views button').forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.view === view));
      });
    }

    search.addEventListener('input', filter);
    sort.addEventListener('change', () => {
      songs.sort((a, b) => compare(a, b, sort.value)).forEach((song) => list.appendChild(song.node));
    });
    tagButtons.forEach((button) => button.addEventListener('click', () => {
      // A second click on the active topic shows everything again.
      tag = button.dataset.tag === tag ? '' : button.dataset.tag;
      const url = new URL(window.location.href);
      if (tag) {
        url.searchParams.set('tm_etiket', tag);
      } else {
        url.searchParams.delete('tm_etiket');
      }
      window.history.replaceState(null, '', url);
      filter();
    }));
    root.querySelectorAll('.tm-cat-views button').forEach((button) => button.addEventListener('click', () => {
      setView(button.dataset.view);
      try {
        window.localStorage.setItem(VIEW_KEY, button.dataset.view);
      } catch (e) { /* Private mode: the choice is simply not remembered. */ }
    }));

    try {
      const saved = window.localStorage.getItem(VIEW_KEY);
      if (saved === 'cards' || saved === 'list') {
        setView(saved);
      }
    } catch (e) { /* Keep the default view. */ }
    filter();
  }

  document.querySelectorAll('.tm-catalog').forEach(init);
})();
