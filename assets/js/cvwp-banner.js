((w, d) => {
 'use strict';
 const K = 'cvwp_consent', rc = w.cvwpConfig || {}, rs = rc.strings || {}, rcat = rc.categories || {};
 const v = rc.version > 0 ? +rc.version : 1, gcm = rc.gcmEnabled !== false;
 const logUrl = rc.consentLogUrl || '', logNonce = rc.consentLogNonce || '';
 const s = (k, f) => rs[k] || f, on = (n, e, f) => n.addEventListener(e, f);
 const ga = (n, k) => n.getAttribute(k), sa = (n, k, x) => n.setAttribute(k, x);
 const el = (t, a, x, c) => {
  const n = d.createElement(t);
  if (a) for (const k in a) if (a[k] != null) sa(n, k, a[k]);
  if (x != null) n.textContent = x;
  if (c) n.append(...c);
  return n;
 };
 const btn = (id, act, x, ex) => el('button', { type: 'button', id, class: 'cvwp-btn', 'data-cvwp-action': act, ...ex }, x);
 const ui = {};
 let st = null;
 const parse = (raw) => {
  try {
   const o = raw && JSON.parse(raw);
   if (o && o.v === v && typeof o.analytics === 'boolean' && typeof o.marketing === 'boolean')
    return { v, necessary: true, analytics: o.analytics, marketing: o.marketing, ts: typeof o.ts === 'number' ? o.ts : Date.now() };
  } catch (_) {}
  return null;
 };
 const read = () => {
  const m = (d.cookie || '').match(/(?:^|;\s*)cvwp_consent=([^;]+)/);
  if (m) { try { const c = parse(decodeURIComponent(m[1])); if (c) return c; } catch (_) {} }
  try { return parse(w.localStorage.getItem(K)); } catch (_) { return null; }
 };
 const save = (c) => {
  const j = JSON.stringify(c);
  d.cookie = `${K}=${encodeURIComponent(j)}; SameSite=Lax; path=/; max-age=15552000${w.location?.protocol === 'https:' ? '; Secure' : ''}`;
  try { w.localStorage.setItem(K, j); } catch (_) {}
 };
 const gcmUp = (c) => {
  if (!gcm) return;
  w.dataLayer = w.dataLayer || [];
  if (typeof w.gtag !== 'function') w.gtag = function () { w.dataLayer.push(arguments); };
  const m = c.marketing ? 'granted' : 'denied';
  w.gtag('consent', 'update', { analytics_storage: c.analytics ? 'granted' : 'denied', ad_storage: m, ad_user_data: m, ad_personalization: m });
 };
 const unblock = (c) => {
  d.querySelectorAll('script[type="text/plain"][data-cvwp-category]').forEach((o) => {
   const cat = ga(o, 'data-cvwp-category');
   if (ga(o, 'data-cvwp-executed') === '1' || (cat !== 'necessary' && !c[cat])) return;
   sa(o, 'data-cvwp-executed', '1');
   const n = el('script', { 'data-cvwp-category': cat, 'data-cvwp-executed': '1', id: o.id || null, nonce: ga(o, 'nonce'), crossorigin: ga(o, 'crossorigin') });
   const src = ga(o, 'data-cvwp-src');
   if (src) { n.async = o.hasAttribute('async'); n.defer = o.hasAttribute('defer'); n.src = src; }
   else n.textContent = o.textContent || '';
   o.parentNode?.replaceChild(n, o);
  });
 };
 const log = (c, act) => {
  if (!logUrl || typeof w.fetch !== 'function') return;
  try {
   const body = new URLSearchParams({ action: 'cvwp_pro_record_consent', nonce: logNonce, version: v, necessary: 1, analytics: +c.analytics, marketing: +c.marketing, banner_action: act || 'update' });
   w.fetch(logUrl, { method: 'POST', credentials: 'same-origin', keepalive: true, body }).catch(() => {});
  } catch (_) {}
 };
 const emit = (c) => { try { w.dispatchEvent(new CustomEvent('cvwp:consent', { detail: c })); } catch (_) {} };
 const focs = () => [...ui.b.querySelectorAll('button,input,a[href],[tabindex]:not([tabindex="-1"])')].filter((n) => !n.disabled && !n.hidden && !n.closest('[hidden]'));
 const setP = (x) => { ui.p.hidden = !x; sa(ui.c, 'aria-expanded', String(x)); };
 const sync = () => { if (ui.a) ui.a.checked = !!(st && st.analytics); if (ui.m) ui.m.checked = !!(st && st.marketing); };
 const close = (fr) => { setP(false); ui.b.hidden = true; ui.r.hidden = false; if (fr) ui.r.focus(); };
 const open = () => { sync(); setP(false); ui.r.hidden = true; ui.b.hidden = false; (focs()[0] || ui.b).focus(); };
 const apply = (ch, act) => {
  st = { v, necessary: true, analytics: !!(ch && ch.analytics), marketing: !!(ch && ch.marketing), ts: Date.now() };
  save(st); gcmUp(st); unblock(st); emit(st); log(st, act); close(true);
  return st;
 };
 const row = (id, lbl, desc, chk, dis, badge) => {
  const inp = el('input', { type: 'checkbox', id });
  inp.checked = chk; inp.disabled = dis;
  const lk = [el('span', null, lbl)];
  if (badge) lk.push(el('span', { class: 'cvwp-category-badge' }, badge));
  return {
   inp,
   el: el('div', { class: 'cvwp-category' }, null, [
    inp,
    el('div', { class: 'cvwp-category-body' }, null, [el('label', { class: 'cvwp-category-label', for: id }, null, lk), el('p', { class: 'cvwp-category-desc' }, desc)])
   ])
  };
 };
 const onKey = (e) => {
  if (!ui.b || ui.b.hidden) return;
  if (e.key === 'Escape') {
   e.preventDefault();
   if (!ui.p.hidden) { setP(false); ui.c.focus(); } else close(true);
  } else if (e.key === 'Tab') {
   const f = focs(), a = d.activeElement;
   if (!f.length) { e.preventDefault(); ui.b.focus(); return; }
   if (e.shiftKey && (a === f[0] || a === ui.b || !ui.b.contains(a))) { e.preventDefault(); f[f.length - 1].focus(); }
   else if (!e.shiftKey && (a === f[f.length - 1] || !ui.b.contains(a))) { e.preventDefault(); f[0].focus(); }
  }
 };
 const build = () => {
  const bR = btn('cvwp-btn-reject', 'reject', s('reject', 'Reject All'));
  const bC = btn('cvwp-btn-customize', 'customize', s('customize', 'Customize'), { 'aria-expanded': 'false', 'aria-controls': 'cvwp-preferences' });
  const bA = btn('cvwp-btn-accept', 'accept', s('accept', 'Accept All'));
  const bS = btn('cvwp-btn-save', 'save', s('save', 'Save Preferences'));
  const pk = [row('cvwp-cat-necessary', s('necessaryLabel', 'Necessary'), s('necessaryDesc', 'Essential site cookies.'), true, true, s('alwaysActive', 'Always Active')).el];
  let a = null, m = null;
  if (rcat.analytics !== false) { const r = row('cvwp-cat-analytics', s('analyticsLabel', 'Analytics'), s('analyticsDesc', 'Helps understand traffic.'), false, false); pk.push(r.el); a = r.inp; }
  if (rcat.marketing !== false) { const r = row('cvwp-cat-marketing', s('marketingLabel', 'Marketing'), s('marketingDesc', 'Measures ad performance.'), false, false); pk.push(r.el); m = r.inp; }
  pk.push(el('div', { class: 'cvwp-pref-footer' }, null, [bS]));
  const p = el('div', { id: 'cvwp-preferences' }, null, pk);
  p.hidden = true;
  const b = el('div', { id: 'cvwp-banner', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'cvwp-dialog-title', tabindex: '-1' }, null, [
   el('h2', { id: 'cvwp-dialog-title' }, s('title', 'We value your privacy')),
   el('p', { class: 'cvwp-desc' }, s('description', 'We use cookies for essential features, analytics, and marketing.')),
   el('div', { class: 'cvwp-actions' }, null, [bR, bC, bA]),
   p
  ]);
  b.hidden = true;
  const r = el('button', { type: 'button', id: 'cvwp-revisit-btn', 'data-cvwp-action': 'reopen' }, s('revisit', 'Cookie Settings'));
  r.hidden = true;
  d.body.append(b, r);
  Object.assign(ui, { b, p, c: bC, a, m, r });
  on(bR, 'click', () => apply({ analytics: false, marketing: false }, 'reject'));
  on(bA, 'click', () => apply({ analytics: true, marketing: true }, 'accept'));
  on(bC, 'click', () => { const show = p.hidden; if (show) sync(); setP(show); if (show) (a || m || bS).focus(); });
  on(bS, 'click', () => apply({ analytics: !!(a && a.checked), marketing: !!(m && m.checked) }, 'save'));
  on(r, 'click', open);
  on(d, 'keydown', onKey);
 };
 const init = () => {
  build();
  const c = read();
  if (c) { st = c; close(false); gcmUp(c); unblock(c); emit(c); } else open();
 };
 w.cvwpConsent = { get: () => (st ? { ...st } : null), open, update: (c) => apply(c, 'api') };
 if (d.readyState === 'loading') on(d, 'DOMContentLoaded', init); else init();
})(window, document);
