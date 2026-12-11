// Catalogue search and sorting. Usage: node tests/catalog.test.js
const assert = require('assert');
const { fold, matches, compare } = require('../assets/js/catalog.js');

const song = fold("Uçurtma doğa İp ve ÇITA, Ankara'da");
['ucurtma', 'UÇURTMA', 'doga', 'ip cita', 'ankarada', ''].forEach((q) => assert.ok(matches(song, q), q));
assert.ok(!matches(song, 'uçurtma balık'));

const songs = [{ title: 'Zil', year: '2015' }, { title: 'Çay', year: '0' }, { title: 'Dere', year: '2020' }, { title: 'Cam', year: '2020' }];
const order = (sort) => songs.slice().sort((a, b) => compare(a, b, sort)).map((s) => s.title).join();
assert.strictEqual(order('alpha'), 'Cam,Çay,Dere,Zil');
assert.strictEqual(order('oldest'), 'Zil,Cam,Dere,Çay');
console.log('  ok  catalogue search and sorting');
