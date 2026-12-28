const assert = require('node:assert');
const { compare, parseIds, move, shareLinks } = require('../assets/js/playlist.js');

const songs = [
  { title: 'Zil', year: '2015', plays: '1', position: '0' },
  { title: 'Çay', year: '0', plays: '5', position: '1' },
  { title: 'Cam', year: '2018', plays: '1', position: '2' },
];
const by = (sort) => [...songs].sort((a, b) => compare(a, b, sort)).map((s) => s.title).join(' ');
assert.strictEqual(by('default'), 'Zil Çay Cam');
assert.strictEqual(by('alpha'), 'Cam Çay Zil');
assert.strictEqual(by('oldest'), 'Zil Cam Çay');
assert.strictEqual(by('newest'), 'Cam Zil Çay');
assert.strictEqual(by('popular'), 'Çay Zil Cam');
console.log('  ok  playlist sorting');

assert.deepStrictEqual(parseIds('3-1-3-99-<b>', ['1', '2', '3']), ['3', '1']);
assert.deepStrictEqual(move(['1', '2', '3'], '3', -1), ['1', '3', '2']);
assert.deepStrictEqual(move(['1', '2'], '1', -1), ['1', '2']);
const links = shareLinks('https://example.org/?tm_liste=1-2&a=b', 'Şarkı listem');
assert.ok(links.whatsapp.includes('%26a%3Db') && links.telegram.includes('url=https%3A') && links.email.startsWith('mailto:?subject='));
console.log('  ok  visitor lists and share links');
