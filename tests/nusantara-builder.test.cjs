const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

test('regional generator preserves content, supports history and queues structural saves', () => {
  const source = fs.readFileSync('public/assets/js/app.js', 'utf8');
  const handler = source.slice(source.indexOf('    const regionalPanel ='), source.indexOf('    const moveSelectedBy ='));
  const listeners = {};
  const theme = {id: 'region', province: 'Aceh', traditions: 'Aceh', style: {accentColor: '#986f2e', decorations: [{animation: 'sway'}]}, cover: {frame: {color: '#986f2e'}, opening: {preset: 'opening-01'}}};
  const fields = {
    '[data-nusantara-themes]': {textContent: JSON.stringify([theme])},
    '[data-nusantara-province]': {value: 'region', addEventListener() {}},
    '[data-nusantara-color]': {value: '#986f2e'},
    '[data-nusantara-tradition]': {value: 'Adat keluarga'},
    '[data-nusantara-traditions]': {}, '[data-nusantara-motion]': {value: 'none'},
    '[data-nusantara-status]': {},
  };
  for (const name of ['apply', 'generate']) fields['[data-nusantara-' + name + ']'] = {addEventListener(type, callback) {listeners[name] = callback;}};
  const panel = {querySelector: key => fields[key], querySelectorAll: key => key === '[data-nusantara-layer]' ? [] : [{value: 'rsvp'}]};
  let history = 0;
  const saves = [];
  const context = {
    root: {querySelector: () => panel},
    state: {basic: {title: 'My invitation'}, blocks: [
      {uid: 'a', type: 'cover', content: {title: 'Nama pasangan'}, style: {}},
      {uid: 'b', type: 'rsvp', content: {title: 'Konfirmasi'}, style: {}},
      {uid: 'c', type: 'gallery', content: {}, style: {}},
    ]},
    deepClone: value => JSON.parse(JSON.stringify(value)), pushHistory: () => history++,
    definitionFor: () => ({content: {title: 'Penutup'}, style: {}}), newUid: () => 'new-id',
    setSelectionKind() {}, renderAll() {}, markDirty: structural => saves.push(structural),
  };
  vm.runInNewContext(handler, context);
  listeners.apply();
  assert.equal(context.state.blocks.length, 3);
  assert.equal(context.state.blocks[0].content.title, 'Nama pasangan');
  assert.equal(context.state.blocks[0].content.subtitle, 'Adat keluarga');
  assert.equal(context.state.blocks[0].style.cinematicMotion, 'none');
  assert.equal(context.state.blocks[0].style.opening.preset, 'none');
  listeners.generate();
  assert.equal(context.state.blocks.map(block => block.type).join(','), 'cover,rsvp,footer');
  assert.equal(context.state.blocks[1].uid, 'b');
  assert.equal(context.state.basic.title, 'My invitation');
  assert.equal(history, 2);
  assert.deepEqual(saves, [false, true]);
});
