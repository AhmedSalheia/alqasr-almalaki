import './bootstrap';
import { toBlob, toJpeg } from 'html-to-image';

/* ------------------------------------------------------- Card rendering helpers
 * html-to-image normally embeds EVERY web font of the page (dozens of files) into one
 * huge SVG, which Android's WebView can fail to decode ("[object Event]"). Fetching the
 * built font files from JS was not reliable on phones either, so the server hands us one
 * small stylesheet with only the card's fonts already embedded (/card/fonts.css), and the
 * card's logo is already a data: URL. Nothing is fetched while drawing.
 */
let cardFontCss = null;

function blobToDataUrl(blob) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = () => reject(new Error('could not read file'));
        reader.readAsDataURL(blob);
    });
}

async function urlToDataUrl(url) {
    const res = await fetch(url, { cache: 'force-cache' });
    if (!res.ok) throw new Error('could not load ' + url.split('/').pop() + ' (' + res.status + ')');
    return blobToDataUrl(await res.blob());
}

async function loadCardFontCss(url) {
    if (cardFontCss) return cardFontCss;
    const res = await fetch(url, { headers: { Accept: 'text/css' } });
    if (!res.ok) throw new Error('could not load card fonts (' + res.status + ')');
    const css = await res.text();
    if (!css.includes('@font-face')) throw new Error('card fonts are empty');
    // Make sure the same faces are usable by the page too, so measurements match the drawing.
    if (!document.getElementById('card-font-css')) {
        const style = document.createElement('style');
        style.id = 'card-font-css';
        style.textContent = css;
        document.head.appendChild(style);
    }
    return (cardFontCss = css);
}

async function inlineImages(node) {
    for (const img of node.querySelectorAll('img')) {
        if (img.src.startsWith('data:')) continue;
        img.src = await urlToDataUrl(img.src);
        await img.decode().catch(() => {});
    }
}

function describeError(e) {
    if (e instanceof Event) {
        return 'the card image could not be drawn (' + e.type + ')';
    }
    return (e && e.message) || String(e);
}

/* ------------------------------------------------------------------ Theme */
const media = window.matchMedia('(prefers-color-scheme: dark)');
function applyTheme() {
    const pref = document.documentElement.dataset.theme || 'system';
    const dark = pref === 'dark' || (pref === 'system' && media.matches);
    document.documentElement.classList.toggle('dark', dark);
}
media.addEventListener?.('change', applyTheme);
document.addEventListener('livewire:navigated', applyTheme);

/* ------------------------------------------------------------------ Toasts */
window.toast = (message, type = 'success') => {
    window.dispatchEvent(new CustomEvent('toast', { detail: { message, type } }));
};

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    /*
     * Calls a Livewire method every `seconds`, passing navigator.onLine, so the server can
     * skip network work while the phone is offline (no frozen screens waiting on timeouts).
     */
    Alpine.data('netPoll', (method, seconds, { immediate = true, onlyOnline = false } = {}) => ({
        timer: null,
        init() {
            const call = () => {
                if (onlyOnline && !navigator.onLine) return;
                this.$wire.call(method, navigator.onLine);
            };
            if (immediate) call();
            if (seconds > 0) this.timer = setInterval(() => { if (!document.hidden) call(); }, seconds * 1000);
            this.onOnline = () => call();
            window.addEventListener('online', this.onOnline);
        },
        destroy() {
            clearInterval(this.timer);
            window.removeEventListener('online', this.onOnline);
        },
    }));

    Alpine.data('toaster', () => ({
        items: [],
        push(detail) {
            const id = Date.now() + Math.random();
            this.items.push({ id, ...detail });
            setTimeout(() => this.items = this.items.filter(i => i.id !== id), 3800);
        },
    }));

    /* Horizontal swipe -> previous / next (direction aware for RTL) */
    Alpine.data('swipe', (onPrev, onNext) => ({
        x: 0, y: 0,
        start(e) { this.x = e.touches[0].clientX; this.y = e.touches[0].clientY; },
        end(e) {
            const dx = e.changedTouches[0].clientX - this.x;
            const dy = e.changedTouches[0].clientY - this.y;
            if (Math.abs(dx) < 60 || Math.abs(dx) < Math.abs(dy) * 1.5) return;
            const rtl = document.documentElement.dir === 'rtl';
            // Swiping toward the reading direction's start goes forward in time.
            const forward = rtl ? dx > 0 : dx < 0;
            forward ? onNext() : onPrev();
        },
    }));

    /* Fit a fixed-size element (the event card) into its container */
    Alpine.data('fitScale', (baseWidth) => ({
        scale: 1,
        init() {
            const fit = () => { this.scale = Math.min(1, this.$el.clientWidth / baseWidth); };
            fit();
            new ResizeObserver(fit).observe(this.$el);
        },
    }));

    /* Render the event card to PNG and save / share it */
    Alpine.data('cardExporter', (opts) => ({
        busy: false,
        withTimeout(promise, ms, label) {
            return Promise.race([
                promise,
                new Promise((_, reject) => setTimeout(() => reject(new Error(label + ' timed out')), ms)),
            ]);
        },
        async render() {
            const node = document.getElementById('event-card');
            if (!node) throw new Error('card element not found');
            await this.withTimeout(inlineImages(node), 20000, 'loading images');
            const base = { pixelRatio: 2, cacheBust: false, backgroundColor: null, skipAutoScale: true };
            // Two renders: the first warms the image/font cache inside html-to-image (WebView quirk).
            const draw = async (options) => {
                await this.withTimeout(toBlob(node, options), 30000, 'render');
                return await this.withTimeout(toBlob(node, options), 30000, 'render');
            };

            try {
                const fontEmbedCSS = await this.withTimeout(loadCardFontCss(opts.fontsUrl), 20000, 'loading fonts');
                await document.fonts.ready;
                return await draw({ ...base, fontEmbedCSS });
            } catch (e) {
                // Last resort: draw without embedded fonts (system fonts) rather than fail.
                console.warn('[card] render with fonts failed, retrying without', e);
                this.report('render-fonts', describeError(e));
                return await draw({ ...base, skipFonts: true });
            }
        },
        csrf() {
            return document.querySelector('meta[name="csrf-token"]').content;
        },
        report(stage, error) {
            // Send the failure to laravel.log so it shows up in `php artisan native:tail`.
            try {
                fetch(opts.logUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                    body: JSON.stringify({ _token: this.csrf(), stage, message: describeError(error), ua: navigator.userAgent }),
                });
            } catch (e) { /* ignore */ }
        },
        async post(action, blob, asBase64) {
            let body, headers = { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' };
            if (asBase64) {
                const dataUrl = await new Promise((resolve, reject) => {
                    const r = new FileReader();
                    r.onload = () => resolve(r.result);
                    r.onerror = () => reject(new Error('could not read image'));
                    r.readAsDataURL(blob);
                });
                headers['Content-Type'] = 'application/json';
                body = JSON.stringify({ _token: this.csrf(), action, card_base64: dataUrl });
            } else {
                body = new FormData();
                // The token also goes in the body: the native web view does not always pass custom headers to PHP.
                body.append('_token', this.csrf());
                body.append('card', new File([blob], opts.fileName, { type: 'image/png' }));
                body.append('action', action);
            }
            const res = await this.withTimeout(fetch(opts.url, { method: 'POST', body, headers }), 60000, 'upload');
            const json = await res.json().catch(() => ({}));
            return { res, json };
        },
        download(blob) {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = opts.fileName;
            document.body.appendChild(a);
            a.click();
            setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 1500);
            window.toast(opts.messages.downloaded);
        },
        async run(action) {
            if (this.busy) return;
            this.busy = true;

            // Inside the NativePHP web view window.Native is injected (Android adds it after page load).
            const isNative = opts.native || typeof window.Native !== 'undefined';
            let stage = 'render';

            try {
                const blob = await this.render();
                if (!blob) throw new Error('empty image');

                if (!isNative) {
                    this.download(blob);
                    return;
                }

                stage = 'upload';
                let { res, json } = await this.post(action, blob, false);
                if (!res.ok && json.retry_base64) {
                    // The multipart upload did not reach PHP: send the same PNG as base64 text instead.
                    ({ res, json } = await this.post(action, blob, true));
                }
                if (!res.ok || !json.ok) {
                    stage = json.stage || 'server';
                    throw new Error(json.message || ('HTTP ' + res.status));
                }
                if (json.mode === 'browser') {
                    this.download(blob);
                    return;
                }
                window.toast(json.mode === 'gallery' ? opts.messages.saved : opts.messages.shared);
            } catch (e) {
                console.error('[card]', stage, e);
                this.report(stage, e);
                window.toast(opts.messages.failed + ' (' + stage + ': ' + describeError(e) + ')', 'error');
            } finally {
                this.busy = false;
            }
        },
    }));

    /*
     * PDF / Excel exports. Each document page (.qdoc) is drawn by the web view as a JPEG with the
     * card's embedded fonts, then the server stitches the pages into a PDF (pure PHP) and saves it
     * to Downloads or opens the share sheet. Excel files are built on the server.
     */
    Alpine.data('docExporter', (opts) => ({
        busy: false,
        log: [],
        note(line) { this.log.unshift(line); this.log = this.log.slice(0, 12); },
        csrf() { return document.querySelector('meta[name="csrf-token"]').content; },
        withTimeout(promise, ms, label) {
            return Promise.race([promise, new Promise((_, reject) => setTimeout(() => reject(new Error(label + ' timed out')), ms))]);
        },
        report(stage, error) {
            try {
                fetch(opts.logUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                    body: JSON.stringify({ _token: this.csrf(), stage: 'export-' + stage, message: describeError(error), ua: navigator.userAgent }) });
            } catch (e) { /* ignore */ }
        },
        async drawPage(node) {
            await this.withTimeout(inlineImages(node), 20000, 'loading images');
            const base = { pixelRatio: 2, quality: 0.92, backgroundColor: '#ffffff', cacheBust: false, skipAutoScale: true };
            let options;
            try {
                options = { ...base, fontEmbedCSS: await this.withTimeout(loadCardFontCss(opts.fontsUrl), 20000, 'loading fonts') };
                await document.fonts.ready;
            } catch (e) {
                this.report('fonts', e);
                options = { ...base, skipFonts: true };
            }
            // Two renders: the first warms html-to-image's caches (WebView quirk).
            await this.withTimeout(toJpeg(node, options), 30000, 'render');
            return await this.withTimeout(toJpeg(node, options), 30000, 'render');
        },
        // Multipart, exactly like the event card upload (the transport proven on the phone).
        // Values may be strings or [Blob, fileName].
        async send(url, fields) {
            const body = new FormData();
            body.append('_token', this.csrf());
            for (const [key, value] of Object.entries(fields)) {
                for (const v of (Array.isArray(value) && !(value[0] instanceof Blob) ? value : [value])) {
                    if (Array.isArray(v)) body.append(key, v[0], v[1]); else body.append(key, v);
                }
            }
            let res;
            try {
                res = await this.withTimeout(fetch(url, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' } }), 90000, 'upload');
            } catch (e) {
                throw Object.assign(new Error(describeError(e)), { stage: 'upload' });
            }
            const json = await res.json().catch(() => ({}));
            if (!res.ok || !json.ok) throw Object.assign(new Error(json.message || ('HTTP ' + res.status)), { stage: json.stage || 'server' });
            return json;
        },
        dataUrlToBlob(dataUrl) {
            const [head, b64] = dataUrl.split(',');
            const bin = atob(b64);
            const bytes = new Uint8Array(bin.length);
            for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
            return new Blob([bytes], { type: (head.match(/data:([^;]+)/) || [])[1] || 'image/jpeg' });
        },
        /* Connection check: which way of sending reaches PHP on this phone? */
        async ping() {
            if (this.busy) return;
            this.busy = true;
            const tryOne = async (label, init) => {
                const t0 = performance.now();
                try {
                    const res = await this.withTimeout(fetch(opts.pingUrl, init), 20000, label);
                    const json = await res.json().catch(() => ({}));
                    this.note((res.ok && json.ok ? '✓ ' : '✗ ') + label + ': HTTP ' + res.status + ' via ' + (json.via || '?') + ' fields ' + (json.fields ?? '?') + ' file ' + (json.file_bytes ?? 0) + 'B (' + Math.round(performance.now() - t0) + 'ms)');
                } catch (e) {
                    this.note('✗ ' + label + ': ' + describeError(e));
                }
            };
            const headers = { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' };
            const form = new FormData(); form.append('_token', this.csrf()); form.append('echo', 'form');
            await tryOne('multipart', { method: 'POST', headers, body: form });
            const withFile = new FormData(); withFile.append('_token', this.csrf()); withFile.append('pages[]', new Blob([new Uint8Array(300000)], { type: 'image/jpeg' }), 'p.jpg');
            await tryOne('multipart+300KB', { method: 'POST', headers, body: withFile });
            await tryOne('json', { method: 'POST', headers: { ...headers, 'Content-Type': 'application/json' }, body: JSON.stringify({ _token: this.csrf(), echo: 'json' }) });
            await tryOne('urlencoded', { method: 'POST', headers, body: new URLSearchParams({ _token: this.csrf(), echo: 'url' }) });
            this.busy = false;
        },
        finish(json, t0) {
            const secs = ((performance.now() - t0) / 1000).toFixed(1);
            if (json.mode === 'browser' && json.url) {
                const a = document.createElement('a');
                a.href = json.url; a.download = json.file; document.body.appendChild(a); a.click(); a.remove();
            }
            const what = { saved: 'saved to Downloads', share: 'share sheet opened', browser: 'downloaded' }[json.mode] || json.mode;
            this.note('✓ ' + json.file + ' — ' + what + ' (' + secs + 's)');
            const m = opts.messages || {};
            window.toast(json.mode === 'saved' ? (m.saved || 'تم الحفظ في التنزيلات') : (json.mode === 'share' ? (m.share || 'تم فتح المشاركة') : (m.browser || 'تم التنزيل')));
        },
        async exportPdf(which, action) {
            if (this.busy) return;
            this.busy = true;
            const t0 = performance.now();
            let stage = 'render';
            try {
                const docs = opts.docs || { voucher: [['doc-voucher', 'A5-landscape']], invoice: [['doc-invoice', 'A4']] };
                if (!opts.docs) docs.both = [...docs.voucher, ...docs.invoice];
                const pages = [], sizes = [];
                for (const [id, size] of docs[which]) {
                    const node = document.getElementById(id);
                    if (!node) throw new Error(id + ' not found');
                    const blob = this.dataUrlToBlob(await this.drawPage(node));
                    pages.push([blob, id + '.jpg']);
                    sizes.push(size);
                    this.note('… ' + id + ' drawn ' + Math.round(blob.size / 1024) + ' KB (' + ((performance.now() - t0) / 1000).toFixed(1) + 's)');
                }
                stage = 'upload';
                const names = opts.names || { voucher: 'receipt-voucher', invoice: 'invoice', both: 'voucher-and-invoice' };
                this.finish(await this.send(opts.pdfUrl, { action, name: names[which], title: names[which], 'sizes[]': sizes, 'pages[]': pages }), t0);
            } catch (e) {
                stage = e.stage || stage;
                console.error('[export]', stage, e);
                this.report(stage, e);
                this.note('✗ ' + stage + ': ' + describeError(e));
                window.toast(((opts.messages || {}).failed || 'تعذر التصدير') + ' (' + stage + ': ' + describeError(e) + ')', 'error');
            } finally {
                this.busy = false;
            }
        },
        async exportXlsx(action) {
            if (this.busy) return;
            this.busy = true;
            const t0 = performance.now();
            try {
                this.finish(await this.send(opts.xlsxUrl, { action, name: opts.xlsxName || 'financial-report' }), t0);
            } catch (e) {
                this.report('xlsx', e);
                this.note('✗ xlsx: ' + describeError(e));
                window.toast('تعذر التصدير (' + describeError(e) + ')', 'error');
            } finally {
                this.busy = false;
            }
        },
    }));
});
