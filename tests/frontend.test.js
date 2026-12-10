// Runs assets/js/frontend.js against a tiny fake DOM. Usage: node tests/frontend.test.js
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const code = fs.readFileSync(path.join(__dirname, '..', 'assets', 'js', 'frontend.js'), 'utf8');

function element(extra) {
  const listeners = {};
  return Object.assign({
    style: {}, textContent: '', listeners,
    classList: { add() {}, remove() {}, toggle() {} },
    addEventListener: (type, fn) => { listeners[type] = fn; },
  }, extra);
}

async function submit(responses) {
  const status = element();
  const button = element();
  let resets = 0;
  const form = element({
    querySelector: (s) => (s === '.sb-form-status' ? status : button),
    getAttribute: () => '5',
    reset: () => { resets++; },
  });
  const sent = [];
  let ready;
  const context = {
    window: { tmConfig: { feedbackSaved: 'SAVED', feedbackError: 'ERROR' } },
    navigator: {},
    setTimeout,
    FormData: class { constructor() { this.fields = {}; } append(k, v) { this.fields[k] = v; } },
    fetch: async (url, options) => {
      sent.push(options.body.fields);
      const body = responses.shift();
      return { json: async () => body };
    },
    document: {
      addEventListener: (type, fn) => { ready = fn; },
      querySelectorAll: (s) => (s === '.tm-feedback-form' ? [form] : []),
    },
  };
  vm.runInNewContext(code, context);
  ready();
  form.listeners.submit({ preventDefault() {} });
  await new Promise((resolve) => setTimeout(resolve, 20));
  return { status: status.textContent, resets, sent, disabled: button.disabled };
}

(async () => {
  const nonce = { success: true, data: { nonce: 'n1' } };

  const ok = await submit([nonce, { success: true, data: { message: 'OK' } }]);
  assert.strictEqual(ok.status, 'OK');
  assert.strictEqual(ok.resets, 1);
  assert.strictEqual(ok.sent[1].nonce, 'n1');

  for (const bad of [-1, 0, null]) {
    const failed = await submit([nonce, bad]);
    assert.strictEqual(failed.status, 'ERROR');
    assert.strictEqual(failed.resets, 0);
    assert.strictEqual(failed.disabled, false);
  }
  assert.strictEqual((await submit([-1])).status, 'ERROR');

  console.log('  ok  feedback form reports success only on success');
})().catch((error) => { console.error(error); process.exit(1); });
