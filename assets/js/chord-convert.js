// Converts "chords on the line above the words" into inline ChordPro: [C]Uç uç.
(function (root) {
  const CHORD = /^[A-H](#|b)?(maj|min|m|dim|aug|sus|add)?\d*((sus|add)\d+)?(\/[A-H](#|b)?)?$/;

  function chordsIn(line) {
    const found = [];
    const words = /\S+/g;
    let match;
    while ((match = words.exec(line)) !== null) {
      if (!CHORD.test(match[0])) return null;
      found.push({ at: match.index, name: match[0] });
    }
    return found.length ? found : null;
  }

  function merge(chords, lyric) {
    let out = lyric.padEnd(chords[chords.length - 1].at, ' ');
    // Right to left, so earlier positions stay valid.
    for (let i = chords.length - 1; i >= 0; i--) {
      let at = chords[i].at;
      while (at < out.length && out[at] === ' ' && out.slice(at).trim() !== '') at++;
      out = out.slice(0, at) + '[' + chords[i].name + ']' + out.slice(at);
    }
    return out.replace(/ {2,}/g, ' ').trim();
  }

  function convert(text) {
    const lines = String(text).replace(/\t/g, '    ').split(/\r\n|\r|\n/);
    const out = [];
    for (let i = 0; i < lines.length; i++) {
      const chords = chordsIn(lines[i]);
      if (!chords) {
        out.push(lines[i].trimEnd());
        continue;
      }
      const next = lines[i + 1];
      if (next !== undefined && next.trim() !== '' && !chordsIn(next) && next.indexOf('[') === -1) {
        out.push(merge(chords, next.trimEnd()));
        i++;
      } else {
        out.push(chords.map((c) => '[' + c.name + ']').join(' '));
      }
    }
    return out.join('\n');
  }

  root.tmConvertChords = convert;
  if (typeof module !== 'undefined') module.exports = convert;
})(typeof window !== 'undefined' ? window : globalThis);
