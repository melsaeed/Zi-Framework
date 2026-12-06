import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const listeners = {};
const input = { files: ['example.txt'], addEventListener: (name, fn) => listeners[name] = fn };
const button = {};
const progress = { removeAttribute(key) { delete this[key]; } };
const output = {};
const form = {
    action: '/admin/media',
    addEventListener: (name, fn) => listeners[name] = fn,
    requestSubmit: () => listeners.submit({ preventDefault() {} }),
    querySelector: key => ({ 'input[type=file]': input, button, progress, output })[key],
};
let request, destination;
class Request {
    constructor() { this.upload = {}; request = this; }
    open(method, path) { assert.equal(method, 'POST'); assert.equal(path, form.action); }
    setRequestHeader(name, value) { assert.equal(name, 'Accept'); assert.equal(value, 'application/json'); }
    send(data) { assert.equal(data.form, form); }
}
runInNewContext(readFileSync(new URL('../public/assets/media.js', import.meta.url), 'utf8'), {
    document: { querySelectorAll: () => [form] },
    window: { location: { assign: path => destination = path } },
    XMLHttpRequest: Request, FormData: class { constructor(form) { this.form = form; } },
});
listeners.change();
assert.equal(input.disabled, true);
request.upload.onprogress({ lengthComputable: true, loaded: 1, total: 4 });
assert.equal(progress.value, 25);
request.status = 422;
request.responseText = 'Unsupported file type.';
request.onload();
request.onloadend();
assert.equal(output.textContent, request.responseText);
assert.equal(button.disabled, false);
form.requestSubmit();
request.onerror();
request.onloadend();
assert.match(output.textContent, /Connection lost/);
form.requestSubmit();
request.status = 201;
request.onload();
assert.equal(destination, '/admin/media');
console.log('PASS automatic upload, progress, rejection, retry, connection error and success navigation');
