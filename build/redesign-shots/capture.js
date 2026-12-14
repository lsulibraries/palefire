// Captures the before and after screenshots for "A New Look for LSU
// Libraries" (scripts/palefire_exhibit_redesign.php) from the live site, in
// headless Edge over CDP. How to use it, and what each shot is for:
// docs/redesign-screenshots.md.
//
//   node build/redesign-shots/capture.js <absolute outdir> [name,name...]
//
// The shot list is shots.json beside this file. Each shot:
//   file    PNG name written to outdir. Leave it out to only run the steps.
//   url     The page.
//   vp      "d" (1440 x 900) or "p" (375 x 812 at 2x, as a touch phone).
//   wait    Milliseconds to let the page settle (default 6000).
//   old     true on an Origami page: hides its cookie notice and the chat
//           prompt, which would otherwise cover a third of the first screen.
//   store   Saved Settings (localStorage "pf-a11y"), e.g. {"theme": "cream"}.
//   steps   In order: {click: sel}, {hover: sel}, {js: code}, {log: code},
//           {key: {key, code, vk, mod}}, {sleep: ms}. A selector is CSS, or
//           "text=..." for a visible button or link with exactly that text
//           or aria-label.
//   park    false leaves the pointer where the last step put it (a menu
//           that closes when the pointer leaves); default parks it in the
//           bottom left corner.
// With names after outdir, only those shots run (file names without .png).
//
// Edge is started through build/preview/edge.js, which closes it however
// this script ends. Headless Edge draws no frames unless something asks, so
// frames() takes throwaway screenshots to let reveals and fades run.
const fs = require('fs');
const path = require('path');
const { launch } = require('../preview/edge');

const out = process.argv[2];
if (!out) {
  console.error('Usage: node build/redesign-shots/capture.js <absolute outdir> [name,name...]');
  process.exit(1);
}
const only = (process.argv[3] || '').split(',').filter(Boolean);
const all = JSON.parse(fs.readFileSync(path.join(__dirname, 'shots.json'), 'utf8')).shots;
const list = only.length ? all.filter((s) => only.includes((s.file || '').replace(/\.png$/, ''))) : all;
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
fs.mkdirSync(out, { recursive: true });

// Returns the center of the first visible match, scrolled into view.
const FIND = `(q) => {
  const seen = (e) => { const r = e.getBoundingClientRect(); return r.width > 0 && r.height > 0 && getComputedStyle(e).visibility !== 'hidden'; };
  let el = null;
  if (q.startsWith('text=')) {
    const want = q.slice(5).toLowerCase();
    el = [...document.querySelectorAll('button, a, summary, [role=button], [role=tab], label')].find((e) => seen(e) && ((e.textContent || '').trim().toLowerCase() === want || (e.getAttribute('aria-label') || '').toLowerCase() === want));
  } else {
    el = [...document.querySelectorAll(q)].find(seen);
  }
  if (!el) return null;
  el.scrollIntoView({ block: 'nearest', behavior: 'instant' });
  const r = el.getBoundingClientRect();
  return [r.left + r.width / 2, r.top + r.height / 2];
}`;

// Origami's cookie notice and the chat prompt ("Need any help").
const OLD_FIX = `(() => {
  const s = document.createElement('style');
  s.textContent = '#block-origami-cookiebanner{display:none!important}';
  document.head.append(s);
  const said = [...document.querySelectorAll('h1,h2,h3,h4,div,span,p')].find((e) => e.children.length === 0 && /^Need any help/i.test(e.textContent.trim()));
  for (let e = said; e && e !== document.body; e = e.parentElement) {
    const p = getComputedStyle(e).position;
    if (p === 'fixed' || p === 'absolute') { e.style.display = 'none'; return 'chat prompt hidden'; }
  }
  return 'no chat prompt';
})()`;

let edge;
(async () => {
  // Nine shots a browser: edge.js stops a browser after its time limit.
  for (let from = 0; from < list.length; from += 9) {
    edge = await launch({ port: 9341, maxMs: 8 * 60 * 1000, args: ['--disable-renderer-backgrounding', '--disable-background-timer-throttling', '--disable-backgrounding-occluded-windows', '--hide-scrollbars', '--autoplay-policy=no-user-gesture-required'] });
    const { ws, send } = await edge.page();
    const ev = async (expr) => {
      const r = await send('Runtime.evaluate', { expression: expr, awaitPromise: true, returnByValue: true });
      if (r.result && r.result.exceptionDetails) {
        return 'ERR ' + ((r.result.exceptionDetails.exception || {}).description || r.result.exceptionDetails.text);
      }
      return r.result && r.result.result ? r.result.result.value : undefined;
    };
    const frames = async (n) => {
      for (let i = 0; i < n; i++) {
        await send('Page.captureScreenshot', { format: 'jpeg', quality: 10 });
        await sleep(250);
      }
    };
    await send('Page.enable');
    await send('Page.bringToFront');
    let stored = null;
    for (const s of list.slice(from, from + 9)) {
      const name = s.file || s.url;
      const phone = s.vp === 'p';
      await send('Emulation.setDeviceMetricsOverride', phone ? { width: 375, height: 812, deviceScaleFactor: 2, mobile: true } : { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
      await send('Emulation.setTouchEmulationEnabled', { enabled: phone });
      if (stored) {
        await send('Page.removeScriptToEvaluateOnNewDocument', { identifier: stored });
        stored = null;
      }
      const settings = JSON.stringify(JSON.stringify(s.store || null));
      stored = (await send('Page.addScriptToEvaluateOnNewDocument', { source: `try { const v = ${settings}; v === 'null' ? localStorage.removeItem('pf-a11y') : localStorage.setItem('pf-a11y', v); } catch (e) {}` })).result.identifier;
      await send('Page.navigate', { url: 'about:blank' });
      await sleep(300);
      await send('Page.navigate', { url: s.url });
      await sleep(s.wait || 6000);
      await frames(6);
      if (s.old) {
        console.log('  ' + name + ': ' + await ev(OLD_FIX));
        await frames(2);
      }
      for (const st of s.steps || []) {
        if (st.sleep) {
          await sleep(st.sleep);
          await frames(3);
        }
        else if (st.js) {
          const v = await ev(st.js);
          if (v !== undefined) {
            console.log('  ' + name + ': ' + String(v).slice(0, 600));
          }
          await frames(2);
        }
        else if (st.log) {
          console.log('  ' + name + ': ' + String(await ev(st.log)).slice(0, 1500));
        }
        else if (st.key) {
          const k = { key: st.key.key, code: st.key.code, windowsVirtualKeyCode: st.key.vk, modifiers: st.key.mod || 0 };
          await send('Input.dispatchKeyEvent', Object.assign({ type: 'keyDown' }, k));
          await send('Input.dispatchKeyEvent', Object.assign({ type: 'keyUp' }, k));
          await sleep(900);
          await frames(4);
        }
        else if (st.click || st.hover) {
          const q = st.click || st.hover;
          const pt = await ev(`(${FIND})(${JSON.stringify(q)})`);
          if (!Array.isArray(pt)) {
            console.log('  MISSING ' + name + ': ' + q + ' ' + (pt || ''));
            continue;
          }
          const [x, y] = pt;
          await send('Input.dispatchMouseEvent', { type: 'mouseMoved', x, y });
          if (st.click && phone) {
            await send('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [{ x, y }] });
            await send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
          }
          else if (st.click) {
            await send('Input.dispatchMouseEvent', { type: 'mousePressed', x, y, button: 'left', clickCount: 1 });
            await send('Input.dispatchMouseEvent', { type: 'mouseReleased', x, y, button: 'left', clickCount: 1 });
          }
          await sleep(st.after || 1200);
          await frames(5);
        }
      }
      if (s.file) {
        if (s.park !== false) {
          await send('Input.dispatchMouseEvent', { type: 'mouseMoved', x: 2, y: phone ? 810 : 898 });
          await frames(2);
        }
        const shot = await send('Page.captureScreenshot', { format: 'png' });
        fs.writeFileSync(path.join(out, s.file), Buffer.from(shot.result.data, 'base64'));
        console.log('wrote ' + s.file);
      }
    }
    ws.close();
    edge.close();
    await sleep(1500);
  }
})().catch((e) => {
  console.error(e);
  try {
    edge && edge.close();
  }
  catch (x) {}
  process.exit(1);
});
