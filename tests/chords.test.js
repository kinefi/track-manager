// Chords-above-words to ChordPro. Usage: node tests/chords.test.js
const assert = require('assert');
const convert = require('../assets/js/chord-convert.js');

assert.strictEqual(convert('C\nUç uç uçurtma'), '[C]Uç uç uçurtma');
assert.strictEqual(convert('G             Am\nUçur beni uçurtma'), '[G]Uçur beni uçur[Am]tma');
assert.strictEqual(convert('Am  F\nGel bakalım'), '[Am]Gel [F]bakalım');
assert.strictEqual(convert('C    G7   D/F#\n\nson'), '[C] [G7] [D/F#]\n\nson');
assert.strictEqual(convert('C         G\nUç'), '[C]Uç [G]'); // Chord after the last word.
assert.strictEqual(convert('[C]Uç uç\n\nUç'), '[C]Uç uç\n\nUç'); // Already converted.
assert.strictEqual(convert('Bir Cuma\nDaha'), 'Bir Cuma\nDaha'); // Words are not chords.
console.log('  ok  chord converter');
