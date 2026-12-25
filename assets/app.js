(function () {
const ORDRE = ["siraj", "sijil", "mahd", "nadi", "boutika", "pompa", "horeca", "jana", "darsy", "insaat"];
function rang(a) { if (a.vedette) return 999; const i = ORDRE.indexOf(a.id); return i < 0 ? 500 : i; }
  const P = window.PORTAL;
  if (!P) {
    const v = document.getElementById("view");
    if (v) v.innerHTML = '<p style="padding:24px;text-align:center;line-height:1.7">Le contenu n\'a pas pu être chargé. Actualisez la page (Ctrl + F5).<br>Content could not be loaded. Please refresh the page (Ctrl + F5).<br>تعذّر تحميل المحتوى. أعد تحميل الصفحة (Ctrl + F5).</p>';
    return;
  }
  const $ = (s) => document.querySelector(s);
  const T = (o, l) => (o && typeof o === "object" ? o[l] || o.fr : o);
  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
  let lang;
  try { lang = localStorage.getItem("lang"); } catch (e) {}
  lang = lang || (navigator.language || "fr").slice(0, 2);
  if (!P.i18n[lang]) lang = "fr";
  const statsApp = {};   // chiffres publics d'une appli (Insaat : récitants, sourates), lus automatiquement
  const statsPill = (a, t) => (statsApp[a.id] ? `<span class="st ver">${esc(t.sp_surahs.replace("{n}", Number(statsApp[a.id].tracks).toLocaleString(lang === "ar" ? "ar" : lang)))} · ${esc(t.sp_reciters.replace("{n}", Number(statsApp[a.id].artists).toLocaleString(lang === "ar" ? "ar" : lang)))}</span>` : "");
  const recit = {};  // dernières récitations ajoutées (Insaat), lues automatiquement
  const nl = {};     // versions lues automatiquement sur le site de l'appli (prioritaires sur celles écrites dans data.js)
  const cl = {};     // historique lu dans le CHANGELOG.md de l'appli (## version — AAAA-MM-JJ — titre)
  const live = {};   // versions publiées lues dans le version.json de chaque appli
  let drawer = null; // id de l'appli dont l'historique est ouvert
  const NEW_DAYS = 30;
  const vkey = (v) => String(v).replace(/^v/i, "").split(/[.\-]/).map((x) => parseInt(x, 10) || 0);
  const vcmp = (x, y) => { const p = vkey(y.version), q = vkey(x.version); for (let k = 0; k < Math.max(p.length, q.length); k++) { const d = (p[k] || 0) - (q[k] || 0); if (d) return d; } return 0; };
  const same = (x, y) => x === y || x.indexOf(y) === 0 || y.indexOf(x) === 0;
  const items = (a) => { // versions : textes simples écrits dans data.js d'abord, puis historique et version en ligne de l'appli
    const L = live[a.id], list = (nl[a.id] || []).slice();
    (a.releases || []).forEach((r) => { if (!list.some((x) => same(x.version, r.version))) list.push(r); });
    (cl[a.id] || []).forEach((c) => { if (!list.some((r) => same(r.version, c.version))) list.push(c); });
    list.sort(vcmp);
    if (L && L.version) {
      const k = list.findIndex((r) => same(r.version, L.version));
      if (k >= 0) list[k] = Object.assign({}, list[k], { version: L.version }); // la version en ligne fait foi
      else list.unshift({ version: L.version, date: L.date || "", notes: L.notes || null });
    }
    return list;
  };
  const isNew = (a) => { const r = items(a)[0]; if (!r) return false; const ds = r.date || (a.releases[0] || {}).date || ""; if (!/^\d{4}-\d{2}-\d{2}/.test(ds)) return false; const d = (Date.now() - Date.parse(ds.slice(0, 10))) / 864e5; return d >= -2 && d <= NEW_DAYS; };
  const note = (r) => (r.notes ? esc(T(r.notes, lang)) : "");
  const vline = (r) => `<li><span class="vtag">${esc(r.version)}</span>${r.notes ? " " + note(r) : ""}</li>`;
  let shot = {};   // capture affichée par appli
  let hbSel = -1;
  let srvSel = -1;  // capacité « Serveurs » sélectionnée
  let svc = -1;    // service sélectionné

  const route = () => decodeURIComponent(location.hash.slice(1)).replace(/^tamwin(?=\/|$)/, "horeca");   // alias : Horeca devient Tamwin (identifiant interne inchangé)
  const tipAttr = (tip) => (tip ? ` data-tip="${esc(JSON.stringify(tip))}"` : "");
  const i18nTip = (key) => ({ fr: P.i18n.fr[key], en: P.i18n.en[key], ar: P.i18n.ar[key] });
  const upIcon = (u) => {
    if (!u.logo) return u.progress == null ? u.icon : `<span class="ring" style="--p:${u.progress}"><b>${u.progress}%</b></span>`;
    return `<img class="lg" src="${esc(u.liveLogo || u.logo)}" data-fb="${esc(u.logo)}" alt="${esc(T(u.name, lang))}">`
      + (u.progress != null ? `<i class="pbar"><b style="width:${u.progress}%"></b></i>` : "")
      + (u.corner ? `<em class="corner">${esc(u.corner)}</em>` : "");
  };
  const upBg = (u) => (u.logo ? (u.logoFill ? "transparent" : "#FFFFFF") : "#59606F");
  const upTip = (u) => {
    const base = { fr: "Projet en cours de développement", en: "Project in development", ar: "مشروع قيد التطوير" };
    const pct = { fr: (n) => ` : ${n} % réalisé`, en: (n) => `: ${n}% complete`, ar: (n) => `: أُنجز ${n}%` };
    const out = {};
    ["fr", "en", "ar"].forEach((l) => {
      const d = u.desc && u.desc[l] ? u.desc[l] + " " : "";
      out[l] = d + "(" + base[l] + (u.progress == null ? "" : pct[l](u.progress)) + ")";
    });
    return out;
  };
  const off = (a) => a.enLigne === false; // appli pas encore déposée sur l'hébergeur : tuile grisée, bouton inactif (retirer enLigne:false dans data.js pour l'activer)
  const tile = (href, color, inner, name, badge, tip, cls) =>
    `<a class="tile${cls || ""}" href="#${href}"${tipAttr(tip)}><span class="ic${color === "#FFFFFF" ? " logo" : color === "transparent" ? " fill" : ""}" style="--c:${color}">${inner}</span><span class="tn">${esc(name)}</span>${badge ? `<span class="sts">${badge}</span>` : ""}</a>`;
  const icon = (a) => (a.logo ? `<img class="lg" src="${esc(a.liveLogo || a.logo)}" data-fb="${esc(a.logo)}" alt="${esc(a.name)}">` : a.icon);
  const bg = (a) => (a.logo ? (a.logoFill ? "transparent" : "#FFFFFF") : a.color);
  const pill = (cls, text) => `<span class="st ${cls}">${cls === "done" ? "✓ " : ""}${esc(text)}</span>`;

  const DEVSVG = `<svg class="devsvg" viewBox="0 0 64 64" aria-hidden="true"><g fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M22 20 10 32l12 12" stroke="#fff" stroke-width="4"/><path d="M42 20l12 12-12 12" stroke="#FF7E2C" stroke-width="4"/><path d="M36 17 28 47" stroke="#7CC4F2" stroke-width="3.5"/></g><g class="dn"><circle cx="9" cy="12" r="3.2" fill="#FF7E2C"/><circle cx="55" cy="10" r="3.2" fill="#7CC4F2"/><circle cx="52" cy="54" r="3.2" fill="#FF7E2C"/><circle cx="12" cy="54" r="3.2" fill="#7CC4F2"/></g><g stroke="#ffffff55" stroke-width="1.4" fill="none"><path d="M9 12l9 4M55 10l-9 6M52 54l-8-6M12 54l8-6"/></g></svg>`;
  function devView(t) {
    const pts = [["💡", t.dv1t, t.dv1], ["🧩", t.dv2t, t.dv2], ["🚀", t.dv3t, t.dv3]];
    return `<div class="page-h"><span class="ic devic" style="--c:linear-gradient(150deg,#0B2545 0%,#0D5E8C 60%,#FF7E2C 140%)">${DEVSVG}</span><div><h1>${t.dev}</h1><p>${esc(t.devSub)}</p></div></div>
      <p class="lead devlead">${esc(t.devText)}</p>
      <div class="pg-grid devgrid">${pts.map((x) => `<section class="pgc"><h3>${x[0]} ${esc(x[1])}</h3><p>${esc(x[2])}</p></section>`).join("")}</div>
      <div class="formwrap solo">${formHtml(t, { fixed: true, app: "sur-mesure", title: t.dev_form, motif: "projet", besoin: true })}</div>`;
  }
  const SRVSVG = `<svg class="devsvg srvsvg" viewBox="0 0 64 64" aria-hidden="true"><g fill="none" stroke-linecap="round" stroke-linejoin="round"><rect x="10" y="9" width="44" height="14" rx="3" stroke="#fff" stroke-width="3"/><rect x="10" y="26" width="44" height="14" rx="3" stroke="#7CC4F2" stroke-width="3"/><rect x="10" y="43" width="44" height="12" rx="3" stroke="#FF7E2C" stroke-width="3"/></g><g class="dn"><circle cx="18" cy="16" r="2.6" fill="#4ADE80"/><circle cx="18" cy="33" r="2.6" fill="#4ADE80"/><circle cx="18" cy="49" r="2.6" fill="#4ADE80"/></g><g stroke="#ffffffaa" stroke-width="2.4" stroke-linecap="round"><path d="M32 16h14M32 33h14M32 49h14"/></g></svg>`;
  const HBSVG = `<svg class="devsvg hbsvg" viewBox="0 0 64 64" aria-hidden="true"><g fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M18 44a11 11 0 0 1-1-21.9A14 14 0 0 1 44 20a12 12 0 0 1 2 24z" stroke="#fff" stroke-width="3"/><circle cx="32" cy="38" r="9" stroke="#7CC4F2" stroke-width="2.6"/><path d="M23 38h18M32 29c-4 5-4 13 0 18M32 29c4 5 4 13 0 18" stroke="#FF7E2C" stroke-width="2.2"/></g><g class="dn"><circle cx="50" cy="12" r="2.6" fill="#4ADE80"/><circle cx="14" cy="14" r="2.6" fill="#4ADE80"/><circle cx="54" cy="46" r="2.6" fill="#4ADE80"/></g></svg>`;
  const HBBG = "linear-gradient(150deg,#0B1F4A 0%,#3B5BDB 60%,#7CC4F2 140%)";
  function hbView(t) {
    const pts = ["1", "2", "3", "4", "5", "6"].map((n) => [t["hb" + n + "i"], t["hb" + n + "t"], t["hb" + n]]);
    return `<div class="page-h"><span class="ic devic" style="--c:${HBBG}">${HBSVG}</span><div><h1>${t.hb}</h1><p>${esc(t.hbSub)}</p></div></div>
      <p class="lead devlead">${esc(t.hbText)}</p>
      <div class="tiles">${pts.map((x, i) => `
        <button class="tile" data-hb="${i}"><span class="ic" style="--c:${i === hbSel ? "#1F2230" : "#3B5BDB"}">${x[0]}</span><span class="tn">${esc(x[1])}</span></button>`).join("")}</div>
      ${pts[hbSel] ? `<div class="panel"><h2>${esc(pts[hbSel][1])}</h2><p>${esc(pts[hbSel][2])}</p></div>` : ""}
      <p class="lead devlead">${esc(t.hbQuote)}</p>
      <div class="formwrap solo">${formHtml(t, { fixed: true, app: "hebergement", title: t.hb_form, motif: "hebergement", besoin: ["hb_t1", "hb_t2", "hb_t3", "hb_t4", "hb_t5", "hb_t6", "hb_t7"] })}</div>
      <p class="lead devlead"><a href="#serveurs">${esc(t.hbLink)}</a></p>`;
  }
  function srvView(t) {
    const pts = ["1", "2", "3", "4", "5", "6", "7", "8"].map((n) => [t["sv" + n + "i"], t["sv" + n + "t"], t["sv" + n]]);
    return `<div class="page-h"><span class="ic devic" style="--c:linear-gradient(150deg,#06222E 0%,#0F766E 60%,#4ADE80 140%)">${SRVSVG}</span><div><h1>${t.srv}</h1><p>${esc(t.srvSub)}</p></div></div>
      <p class="lead devlead">${esc(t.srvText)}</p>
      <div class="tiles">${pts.map((x, i) => `
        <button class="tile" data-srv="${i}"><span class="ic" style="--c:${i === srvSel ? "#1F2230" : "#0F766E"}">${x[0]}</span><span class="tn">${esc(x[1])}</span></button>`).join("")}</div>
      ${pts[srvSel] ? `<div class="panel"><h2>${esc(pts[srvSel][1])}</h2><p>${esc(pts[srvSel][2])}</p></div>` : ""}
      <p class="lead devlead">${esc(t.srvQuote)}</p>
      <div class="formwrap solo">${formHtml(t, { fixed: true, app: "serveurs", title: t.srv_form, motif: "serveur", besoin: ["sv_t1", "sv_t2", "sv_t3", "sv_t4", "sv_t5", "sv_t6", "sv_t7"] })}</div>
      <p class="lead devlead"><a href="#hebergement">${esc(t.srvLink)}</a></p>`;
  }
  function home(t) {
    return `<div class="lockup"><img src="assets/img/jawladev-logo.png" alt="${esc(P.brand)} — Development Solutions"></div>
      <p class="tag">${esc(t.homeTag)}</p>
      <div class="chips"><span class="chip">${t.w1}</span><span class="chip">${t.w2}</span><span class="chip">${t.w3}</span></div>
      <div class="tiles">
        ${P.apps.slice().sort((x, y) => rang(x) - rang(y)).map((a) => tile(a.id, bg(a), icon(a), a.name, (a.vedette ? pill("game", t.game) : "") + (off(a) ? pill("soon", t.soon) : pill("done", t.done) + (a.stage ? pill(a.stage, t[a.stage]) : "") + (a.gratuit ? pill("free", t.free) : "") + statsPill(a, t) + (items(a)[0] ? `<span class="st ${isNew(a) ? "new" : "ver"}">${isNew(a) ? esc(t.newTag) + " · " : ""}v${esc(items(a)[0].version.replace(/^v/i, ""))}</span>` : "")), a.tagline, (off(a) ? " off" : "") + (a.vedette ? " star" : ""))).join("")}
        ${P.upcoming.map((u) => tile(u.id, upBg(u), upIcon(u), T(u.name, lang), pill("dev", t.inprog + (u.progress == null ? "" : " · " + u.progress + "%")) + (live[u.id] && live[u.id].version ? `<span class="st ver">v${esc(live[u.id].version.replace(/^v/i, ""))}</span>` : ""), upTip(u))).join("")}
        ${(P.teasers || []).map((x) => `<div class="tile tease" role="img" aria-label="${esc(t.inprog)} : ${esc(T(x.t, lang))}"><span class="ic" style="--c:linear-gradient(150deg,#2B3140 0%,#4B5568 100%)"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h10M4 17h6"/><circle cx="18" cy="16" r="3"/></svg></span><span class="tn">${esc(T(x.t, lang))}</span><span class="badges">${pill("dev", t.inprogGen)}</span></div>`).join("")}
        ${P.works.map((w) => tile(w.id, w.color, w.icon, T(w.short, lang), pill("done", t.done), w.summary)).join("")}
        ${tile("developpement", "linear-gradient(150deg,#0B2545 0%,#0D5E8C 60%,#FF7E2C 140%)", DEVSVG, t.dev, "", i18nTip("tipDev"), " dev")}
        ${tile("serveurs", "linear-gradient(150deg,#06222E 0%,#0F766E 60%,#4ADE80 140%)", SRVSVG, t.srv, "", i18nTip("tipSrv"), " dev srv")}
        ${tile("hebergement", HBBG, HBSVG, t.hb, "", i18nTip("tipHb"), " dev hb")}
        ${tile("services", "#F59E0B", "💼", t.services, "", i18nTip("tipServices"))}
        ${tile("contact", "#E5584F", "✉️", t.contact, "", i18nTip("tipContact"))}
      </div>`;
  }

  const sh = (s) => (lang === "ar" && s.srcAr) || s.src;
  function shotsView(a, t) {
    if (!a.shots.length) return "";
    if (a.kind === "phone")
      return `<div class="phones">${a.shots.map((s) => `
        <button class="ph" data-zoom="${esc(sh(s))}" aria-label="${esc(T(s.alt, lang))}"><img src="${esc(sh(s))}" alt="${esc(T(s.alt, lang))}"></button>`).join("")}</div>
        <p class="note">${t.shotsNote}</p>`;
    const i = shot[a.id] || 0, s = a.shots[i];
    return `<button class="viewer" data-zoom="${esc(sh(s))}"><img src="${esc(sh(s))}" alt="${esc(T(s.alt, lang))}"></button>
      <div class="thumbs">${a.shots.map((x, k) => `
        <button class="thumb" data-app="${a.id}" data-i="${k}" aria-current="${k === i}" aria-label="${esc(T(x.alt, lang))}"><img src="${esc(sh(x))}" alt=""></button>`).join("")}</div>
      <p class="cap">${esc(T(s.alt, lang))}</p><p class="note">${t.shotsNote}</p>`;
  }

  const pitchView = (x) => !x.pitch ? "" : `<div class="pitch"><h2 class="mh">${P.i18n[lang].mailTitle}</h2>
    <p class="lead">${esc(T(x.pitch.intro, lang))}</p>
    <div class="pg-grid">${x.pitch.groups.map((g) => `<section class="pgc"><h3>${esc(T(g.t, lang))}</h3><ul>${g.items.map((it) => `<li>${esc(T(it, lang))}</li>`).join("")}</ul></section>`).join("")}</div>
    ${x.pitch.outro ? `<p class="note">${esc(T(x.pitch.outro, lang))}</p>` : ""}</div>`;

  const versBlock = (a, t) => items(a).length ? `<div class="vers"><h2>${t.news}</h2><ul>${items(a).slice(0, 3).map(vline).join("")}</ul>
    ${items(a).length > 3 ? `<button class="btn ghost more" data-news="${a.id}">${t.allNews}</button>` : ""}</div>` : "";

  // ----- page produit : bandeau d'accueil, diaporama animé dans un appareil, fonctions par thème, appel à l'action -----
  let ftab = {};          // thème de fonctions affiché par appli
  let slideTimer = null;  // défilement automatique des captures
  const nm = (a) => String(T(a.name, lang)).split(" / ")[0];
  const soutien = (a, t) => (a.soutien ? `<a class="cta ghost" href="${esc(a.soutien)}">${t.support}</a>` : "");
  const isEssai = (a) => !a.nodemo && !a.gratuit && !off(a);   // parcours unique : « Essayer gratuitement » = inscription, puis la démo ; évaluation et licence se font en coulisse
  const evalOk = (a) => !a.nodemo && !a.gratuit;   // démo = voir les fonctions ; évaluation = compte gratuit limité dans le temps (applications payantes)
  const ctas = (a, t, cls) => {
    const open = off(a) ? `<span class="cta off" aria-disabled="true">${t.soon}</span>` : a.url ? `<a class="cta main" href="${esc(a.url)}">${t.open} <i aria-hidden="true">↗</i></a>` : "";
    const essai = isEssai(a), open2 = essai ? open.replace("cta main", "cta alt") : open;
    const demoBtn = a.nodemo ? "" : essai ? `<a class="cta main" href="#contact/${esc(a.id)}/demo" data-goform="demo">${t.tryFree}</a>` : `<a class="cta alt" href="#contact/${esc(a.id)}/demo" data-goform="demo">${t.demo}</a>`;
    return `<div class="ctas ${cls || ""}">${demoBtn}${open2}<a class="cta ghost" href="#contact/${esc(a.id)}" data-goform="">${t.contact}</a>${soutien(a, t)}</div>`;
  };
  const faqBlock = (a, t) => (a.faq && a.faq.length ? `<section class="faq rv"><h2>${esc(t.faqT)}</h2>${a.faq.map((f) => `<details><summary>${esc(T(f.q, lang))}</summary><p>${esc(T(f.a, lang))}</p></details>`).join("")}<p class="faqmore"><button type="button" class="cta ghost" data-naimopen>💬 ${esc(t.faqMore)}</button></p></section>` : "");
  const PLAT = { pc: ["🖥️", "platPc"], android: ["📱", "platAndroid"], ios: ["📱", "platIos"], windows: ["🪟", "platWin"] };
  const platRow = (a, t) => { if (off(a)) return ""; const l = a.platforms || ["pc", "android", "ios"]; return `<ul class="plats" aria-label="${esc(t.platT)}">${l.map((k) => PLAT[k] ? `<li><span aria-hidden="true">${PLAT[k][0]}</span>${esc(t[PLAT[k][1]])}</li>` : "").join("")}${a.platforms || a.apk ? "" : `<li class="soonp"><span aria-hidden="true">🤖</span>${esc(t.platApk)}</li>`}</ul>`; };
  const howBlock = (t) => `<ol class="how">${[1, 2, 3].map((n) => `<li><b>${n}</b><span><strong>${esc(t["how" + n])}</strong> ${esc(t["how" + n + "d"])}</span></li>`).join("")}</ol>`;
  function stageView(a, t) {
    const sl = a.shots || [];
    if (!sl.length) return "";
    if (a.video) {   // vidéo de présentation dans la langue choisie (le diaporama sert de repli si elle ne se charge pas)
      const src = a.video[lang] || a.video.fr, host0 = a.url ? a.url.replace(/^https?:\/\//, "").replace(/\/$/, "") : "";
      return `<div class="stage isweb isvideo" id="stage" data-n="1" data-i="0"><div class="dev"><div class="screen">
        <div class="tb"><i></i><i></i><i></i><span dir="ltr">${esc(host0)}</span></div>
        <video class="vid" src="${esc(src)}" poster="${esc(sh(sl[0]))}" autoplay muted loop playsinline controls preload="metadata" aria-label="${esc(nm(a))}"></video></div></div></div>`;
    }
    const phone = a.kind === "phone";
    const host = a.url ? a.url.replace(/^https?:\/\//, "").replace(/\/$/, "") : mailOf(a).split("@")[1];
    return `<div class="stage ${phone ? "isphone" : "isweb"}" id="stage" data-n="${sl.length}" data-i="0">
      <div class="dev"><div class="screen" data-zoomcur title="${esc(t.zoom)}">
        ${phone ? "" : `<div class="tb"><i></i><i></i><i></i><span dir="ltr">${esc(host)}</span></div>`}
        <div class="slides">${sl.map((s, k) => `<img class="sl${k ? "" : " on"}" src="${esc(sh(s))}" alt="${esc(T(s.alt, lang))}"${k ? ' loading="lazy"' : ""}>`).join("")}</div></div></div>
      <p class="scap" id="scap" aria-live="polite">${esc(T(sl[0].alt, lang))}</p>
      <div class="dots">${sl.map((s, k) => `<button class="dot" data-slide="${k}" aria-label="${esc(T(s.alt, lang))}" aria-current="${k === 0}"></button>`).join("")}</div></div>`;
  }
  function goSlide(i) {
    const st = $("#stage"); if (!st) return;
    st.dataset.i = i;
    st.querySelectorAll(".sl").forEach((im, k) => im.classList.toggle("on", k === i));
    st.querySelectorAll(".dot").forEach((d, k) => d.setAttribute("aria-current", k === i));
    const cur = st.querySelectorAll(".sl")[i]; if (cur) $("#scap").textContent = cur.alt;
  }
  function startSlides() {
    clearInterval(slideTimer);
    const st = $("#stage"); if (!st) return;
    const f = st.querySelector(".sl"); if (!f) return;
    const fit = () => { if (f.naturalWidth) st.querySelector(".slides").style.aspectRatio = Math.max(0.45, Math.min(1.8, f.naturalWidth / f.naturalHeight)) + ""; };
    if (f.complete) fit(); else f.addEventListener("load", fit);
    const n = +st.dataset.n;
    if (n < 2 || (window.matchMedia && matchMedia("(prefers-reduced-motion: reduce)").matches)) return;
    slideTimer = setInterval(() => { if (!st.isConnected) return clearInterval(slideTimer); if (st.matches(":hover") || document.hidden) return; goSlide((+st.dataset.i + 1) % n); }, 4500);
  }
  const featPanel = (a) => {
    const g = a.pitch.groups[ftab[a.id] || 0];
    return `<ul class="fl">${g.items.map((it) => `<li>${esc(T(it, lang))}</li>`).join("")}</ul>`;
  };
  const apkBlock = (a, t) => { if (off(a) || !a.apk) return ""; const k = a.apk, m = t.apkMeta.replace("{mo}", k.mo).replace("{v}", k.v); return `<div class="apk"><a class="cta apkdl" href="${esc(k.href)}" download>🤖 ${esc(t.apkDl)}</a><p class="apkn">${esc(t.apkNote)}</p><p class="apkm">${esc(m)} <code dir="ltr">${esc(k.sha)}</code></p></div>`; };
  function appView(a, t) {
    const pg = a.pitch;
    const tabs = pg ? pg.groups.map((g, k) => `<button class="ft" role="tab" data-ft="${esc(a.id)}:${k}" aria-selected="${k === (ftab[a.id] || 0)}"><b>${String(k + 1).padStart(2, "0")}</b>${esc(T(g.t, lang))}</button>`).join("") : "";
    return `<article class="ap" style="--c:${a.color}">
      <header class="hero">
        <div class="ht">
          <span class="hlogo">${a.logo ? icon(a) : `<span class="hemo">${a.icon}</span>`}</span>
          <h1>${esc(a.name)}</h1>
          <p class="htag">${esc(T(a.tagline, lang))}</p>
          <div class="strow">${off(a) ? pill("soon", t.soon) : pill("done", t.done) + (a.stage ? pill(a.stage, t[a.stage]) : "") + (a.gratuit ? pill("free", t.free) : "") + statsPill(a, t)}</div>
          ${platRow(a, t)}
          ${apkBlock(a, t)}
          ${ctas(a, t)}
        </div>
        ${stageView(a, t)}
      </header>
      ${pg ? `<section class="why rv"><p class="lead">${esc(T(pg.intro, lang))}</p></section>
      <section class="feat rv"><h2>${t.features}</h2><div class="fts" role="tablist">${tabs}</div><div class="fp" id="fp">${featPanel(a)}</div>
        ${pg.outro ? `<p class="outro">${esc(T(pg.outro, lang))}</p>` : ""}</section>` : `<ul class="pts">${(a.points || []).map((p) => `<li>${esc(T(p, lang))}</li>`).join("")}</ul>`}
      ${recit[a.id] ? `<section class="vers rv"><h2>${t.newRecit}</h2><ul>${recit[a.id].slice(0, 8).map((r) => { const frais = r.date && (Date.now() - Date.parse(r.date)) / 864e5 <= 7, txt = esc(r.nom); return `<li dir="auto">${r.id && a.url ? `<a href="${esc(a.url.replace(/\/$/, ""))}/album/${+r.id}/a/a" target="_blank" rel="noopener">${txt}</a>` : txt}${frais ? ` <span class="st new">${esc(t.newTag)}</span>` : ""}${r.date ? ` <span class="muted">· ${esc(r.date)}</span>` : ""}</li>`; }).join("")}</ul></section>` : ""}
      ${faqBlock(a, t)}
      <div class="rv">${versBlock(a, t)}</div>
      <section class="endcta rv"><h2>${a.gratuit ? t.ctaFree : t.ctaTitle}</h2>${!off(a) && a.url && !isEssai(a) ? `<div class="ctas center"><a class="cta main" href="${esc(a.url)}">${t.open} <i aria-hidden="true">↗</i></a>${soutien(a, t)}</div>` : ""}
        ${isEssai(a) ? howBlock(t) : ""}
        <div class="formwrap">${isEssai(a) ? formHtml(t, { fixed: true, app: a.id, name: nm(a), essai: true }) : formHtml(t, { fixed: true, app: a.id, name: nm(a), title: a.nodemo ? t.f_title : t.f_title2, motif: a.nodemo ? "info" : "demo", motifs: a.nodemo ? ["info"] : ["demo", "info"] })}</div>
        <p class="mailln"><a href="mailto:${esc(mailOf(a))}" dir="ltr">✉ ${esc(mailOf(a))}</a></p></section>
    </article>`;
  }


  // ----- page « Soutenir le projet » d'Insaat, dans le thème de la vitrine -----
  let spStats = null;
  const fmt = (n) => Number(n).toLocaleString(lang === "ar" ? "ar" : lang);
  function soutenirView(t) {
    const S = P.soutien, a = P.apps.find((x) => x.id === "insaat") || {}, v = S.verset;
    const go = (b) => { const g = b / 1073741824; return g >= 10 ? Math.round(g) : Math.round(g * 10) / 10; };
    const cap = S.capaciteGo, used = spStats ? go(spStats.bytes) : 0, pct = cap ? Math.max(0, Math.min(100, Math.round((used / cap) * 100))) : 0;
    const fill = (k, o) => t[k].replace(/\{(\w+)\}/g, (m, x) => o[x]);
    const stats = spStats ? `<p class="spn">${esc(fill("sp_reciters", { n: fmt(spStats.artists) }))} · ${esc(fill("sp_surahs", { n: fmt(spStats.tracks) }))}${spStats.bytes ? " · " + esc(fill("sp_size", { s: fmt(used) + " " + t.sp_unit })) : ""}</p>` : "";
    const gauge = spStats && spStats.bytes ? `<div class="spg"><div class="spgh"><span>${t.sp_storage}</span><b dir="ltr">${esc(fill("sp_of", { u: fmt(used) + " " + t.sp_unit, t: fmt(cap) + " " + t.sp_unit }))}</b></div><div class="spbar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${pct}"><i style="width:${pct}%"></i></div></div>` : "";
    return `<article class="ap sp" style="--c:${a.color || "#1C767A"}">
      <a class="spback" href="#insaat">${lang === "ar" ? "→" : "←"} ${t.sp_back}</a>
      <header class="hero spheroes"><div class="ht" style="grid-column:1/-1;text-align:center">
        <p class="verse" dir="rtl" lang="ar">﴿ ${esc(v.avant)}<b>${esc(v.mot)}</b>${esc(v.apres)} ﴾</p>
        <p class="htag" style="margin:6px auto 0;max-width:60ch">${esc(t.sp_verse)}</p></div></header>
      <section class="card spdouaa rv" dir="rtl" lang="ar">${S.douaa.map((x) => `<p>${esc(x)}</p>`).join("")}</section>
      <h1 class="sph1 rv">${t.sp_title}</h1>
      <section class="card spcard rv"><p class="muted">${t.sp_today}</p>${stats}<p class="spf">${t.sp_free}</p><p class="muted">${t.sp_host}</p>${gauge}
        <a class="btn" href="#" data-spform>${t.sp_help}</a></section>
      <section class="endcta rv" id="spform"><h2>${t.sp_how}</h2><p style="max-width:60ch;margin:6px auto 0;opacity:.92">${t.sp_howtxt}</p>
        <div class="formwrap">${formHtml(t, { fixed: true, app: "insaat", name: "Insaat", title: t.sp_title, motif: "soutien" })}</div>
        <p class="mailln">${t.sp_direct} <a href="mailto:insaat@jawladev.com" dir="ltr">insaat@jawladev.com</a></p></section>
      <p class="spnote rv"><b>${t.sp_don}</b><br><span class="muted">${t.sp_pub}</span></p>
    </article>`;
  }
  function loadSoutien() {
    if (spStats) return;
    fetch(P.soutien.stats, { cache: "no-store" }).then((r) => (r.ok ? r.json() : null)).then((j) => {
      if (!j || !j.stats) return; spStats = j.stats;
      if (route() === "insaat/soutenir") render();
    }).catch(() => {});
  }

  function servicesView(t) {
    const s = P.services[svc];
    return `<div class="page-h"><span class="ic" style="--c:#F59E0B">💼</span><div><h1>${t.services}</h1></div></div>
      <div class="tiles">${P.services.map((x, i) => `
        <button class="tile" data-svc="${i}" data-tip="${esc(JSON.stringify(x.desc))}"><span class="ic" style="--c:${i === svc ? "#1F2230" : "#F59E0B"}">${x.icon}</span><span class="tn">${esc(T(x.name, lang))}</span></button>`).join("")}</div>
      ${s ? `<div class="panel"><h2>${esc(T(s.name, lang))}</h2><p>${esc(T(s.desc, lang))}</p></div>` : ""}
      <ol class="steps">${P.process.map((x) => `<li><b>${esc(T(x.name, lang))}</b><span>${esc(T(x.desc, lang))}</span></li>`).join("")}</ol>`;
  }

  function worksView(t) {
    return `<div class="page-h"><span class="ic" style="--c:#2F7D5B">🗂️</span><div><h1>${t.works}</h1></div></div>
      <div class="tiles">${P.works.map((w) => tile(w.id, w.color, w.icon, T(w.title, lang))).join("")}</div>`;
  }

  function workView(w, t) {
    const sec = (h, body) => `<div class="panel"><h2>${h}</h2>${body}</div>`;
    const ul = (items) => `<ul class="bul">${items.map((i) => `<li>${esc(T(i, lang))}</li>`).join("")}</ul>`;
    return `<div style="--c:${w.color}">
      <div class="page-h"><span class="ic" style="--c:${w.color}">${w.icon}</span>
        <div><h1>${esc(T(w.title, lang))}</h1><p>${esc(T(w.sector, lang))}</p></div></div>
      <ul class="pts">${w.status === "done" ? `<li>✓ ${esc(t.done)}</li>` : ""}<li>${esc(T(w.badge, lang))}</li></ul>
      <p class="lead">${esc(T(w.summary, lang))}</p>
      ${w.images.length ? `<div class="pages">${w.images.map((im) => `
        <button class="pg" data-zoom="${esc(im.src)}"><img src="${esc(im.src)}" alt="${esc(T(im.alt, lang))}"></button>`).join("")}</div>` : ""}
      ${sec(t.w_ctx, `<p>${esc(T(w.context, lang))}</p>`)}
      ${sec(t.w_liv, ul(w.deliverables))}
      ${sec(t.w_content, `<p>${esc(T(w.content, lang))}</p>`)}
      ${sec(t.w_design, ul(w.design))}
    </div>`;
  }

  function upView(u, t) {
    const hasP = u.progress != null;
    const cls = u.logo ? (u.logoFill ? " fill" : " logo") : " soon";
    const inner = u.logo ? upIcon(u) : (hasP ? `<span class="ring" style="--p:${u.progress}"><b>${u.progress}%</b></span>` : u.icon);
    return `<div class="page-h"><span class="ic${cls}" style="--c:${u.logo ? upBg(u) : "#59606F"}">${inner}</span>
      <div><h1>${esc(T(u.name, lang))}</h1>${u.desc ? `<p>${esc(T(u.desc, lang))}</p>` : ""}${pill("dev", t.upcoming)}${hasP ? ` <span class="pct-txt">${u.progress}%</span>` : ""}</div></div>
      ${hasP ? `<div class="gauge"><i style="width:${u.progress}%"></i></div>` : ""}
      ${pitchView(u)}
      ${(u.shots || []).length ? shotsView(u, t) : ""}
      ${versBlock(u, t)}
      <div class="formwrap solo">${formHtml(t, { fixed: true, app: u.id })}</div>`;
  }

  const mailOf = (a) => a.mail || a.id + "@jawladev.com";
  // Formulaire de contact : sur la page Contact (avec sélecteur d'application) et au bas de chaque fiche (application fixée)
  // Type de demande : information / démonstration / évaluation (choisi par le visiteur ; « soutien » reste fixe)
  function motifField(t, o) {
    const L = { info: t.m_info, demo: t.m_demo, evaluation: t.m_eval }, ms = o.motifs || (["soutien", "projet", "serveur", "hebergement"].includes(o.motif) ? [] : ["info", "demo", "evaluation"]);
    if (ms.length < 2) return o.motif ? `<input type="hidden" name="motif" value="${esc(o.motif)}">` : "";
    const cur = ms.includes(o.motif) ? o.motif : o.fixed ? ms[0] : "info";
    return `<label>${t.f_motif}<select name="motif">${ms.map((m) => `<option value="${m}"${m === cur ? " selected" : ""}>${esc(L[m])}</option>`).join("")}</select></label>`;
  }
  function formHtml(t, o) {
    o = o || {};
    const apps = P.apps.concat(P.upcoming.filter((u) => u.id !== "siraj-pro"));
    const pick = o.fixed
      ? `<input type="hidden" name="app" value="${esc(o.app)}">`
      : `<label>${t.f_app}<select name="app"><option value="">—</option>${apps.map((a) => `<option value="${esc(a.id)}"${o.app === a.id ? " selected" : ""}>${esc(String(T(a.name, lang)).split(" / ")[0])}</option>`).join("")}</select></label>`;
    if (o.essai) return `<form class="cform" id="cform" data-essai="${esc(o.name)}"${naimQ ? ` data-q="${esc(naimQ)}"` : ""} novalidate><h2>${esc(t.f_title_essai.replace("{app}", o.name))}</h2><p class="note">${esc(t.f_essai_sub)}</p>
      <div class="two"><label>${t.f_name}<input name="nom" maxlength="80" autocomplete="name" required></label>
      <label>${t.f_mail}<input name="email" type="email" maxlength="120" autocomplete="email" required dir="ltr"></label></div>
      <div class="two"><label>${t.f_tel}<input name="tel" maxlength="30" autocomplete="tel" dir="ltr"></label>
      <label>${t.f_commerce}<input name="commerce" maxlength="100" autocomplete="organization"></label></div>
      <input type="hidden" name="app" value="${esc(o.app)}"><input type="hidden" name="motif" value="demo">
      <input name="site" tabindex="-1" autocomplete="off" aria-hidden="true" class="hp">
      <div class="acts"><button class="btn" style="--c:#E5584F" type="submit">${t.f_essai_send}</button><span id="fmsg" role="status"></span></div></form>`;
    return `<form class="cform" id="cform" novalidate><h2>${o.title || t.f_title}</h2>
      <div class="two"><label>${t.f_name}<input name="nom" maxlength="80" autocomplete="name" required></label>
      <label>${t.f_mail}<input name="email" type="email" maxlength="120" autocomplete="email" required dir="ltr"></label></div>
      <div class="two"><label>${t.f_tel}<input name="tel" maxlength="30" autocomplete="tel" dir="ltr"></label>${pick}</div>
      ${o.besoin ? `<label>${t.dv_type}<select name="besoin">${(Array.isArray(o.besoin) ? o.besoin : ["dv_t1", "dv_t2", "dv_t3", "dv_t4", "dv_t5"]).map((k) => `<option value="${esc(t[k])}">${esc(t[k])}</option>`).join("")}</select></label>` : ""}
      <label>${t.f_msg}<textarea name="message" rows="5" maxlength="3000" required>${o.demo ? esc(t.demoMsg.replace("{app}", o.name)) : o.evalu ? esc(t.evalMsg.replace("{app}", o.name)) : naimQ ? esc(naimQ) : ""}</textarea></label>
      <input name="site" tabindex="-1" autocomplete="off" aria-hidden="true" class="hp">
      ${motifField(t, o)}
      <div class="acts"><button class="btn" style="--c:#E5584F" type="submit">${t.f_send}</button><span id="fmsg" role="status"></span></div></form>`;
  }
  // ----- WhatsApp : bouton réglé dans le panneau (Réglages → WhatsApp) ; absent tant qu'il est désactivé -----
  let WA = null;
  const WASVG = '<svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>';
  function waInfo() { const r = route(), a = P.apps.find((x) => x.id === r.split("/")[0] && r.split("/")[0] !== "contact") || P.apps.find((x) => x.id === r.split("/")[1]); return { id: a ? a.id : "accueil", nom: a ? String(T(a.name, lang)).split(" / ")[0] : P.brand }; }
  function waHref() { const i = waInfo(); return "https://wa.me/" + WA.numero + "?text=" + encodeURIComponent((WA.msg[lang] || WA.msg.fr).replace("{app}", i.nom)); }
  function waDraw() {
    const old = document.getElementById("wa"); if (old) old.remove();
    if (!WA || !WA.flottant) return;
    const a = document.createElement("a"); a.id = "wa"; a.className = "wa"; a.dataset.wa = "1"; a.href = waHref(); a.target = "_blank"; a.rel = "noopener noreferrer";
    a.setAttribute("aria-label", P.i18n[lang].waLabel); a.title = P.i18n[lang].waLabel; a.innerHTML = WASVG; document.body.appendChild(a);
  }
  fetch("api/wa.php", { cache: "no-store" }).then((r) => (r.ok ? r.json() : null)).then((j) => { if (j && j.ok && j.actif && /^\d{8,15}$/.test(j.numero)) { WA = j; waDraw(); if (route().split("/")[0] === "contact") render(); } }).catch(() => {});
  document.addEventListener("click", (e) => { const a = e.target.closest && e.target.closest("a[data-wa]"); if (!a) return; if (a.id === "wa" || a.dataset.wa === "1") a.href = waHref(); try { fetch("api/wa.php", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ app: waInfo().id, l: lang }), keepalive: true }); } catch (x) {} });
  function contactView(t, pre) {
    const waBtn = WA ? `<p><a class="btn" data-wa="1" href="${esc(waHref())}" target="_blank" rel="noopener noreferrer" style="display:inline-flex;gap:8px;align-items:center"><span style="color:#25D366;display:inline-flex">${WASVG}</span>${esc(t.waLabel)}</a></p>` : "";
    return `<div class="page-h"><span class="ic" style="--c:#E5584F">✉️</span><div><h1>${t.contact}</h1><p>${esc(t.contactText)}</p>${waBtn}</div></div>${pre && pre.demo && isEssai(P.apps.find((x) => x.id === pre.app)) ? formHtml(t, { fixed: true, app: pre.app, name: pre.name, essai: true }) : formHtml(t, Object.assign({}, pre, { motif: pre && pre.demo ? "demo" : pre && pre.evalu ? "evaluation" : "" }))}`;
  }
  // Question posée à l'assistant Naïm : https://jawladev.com/?naim=<question>#contact/<appli> préremplit le message (300 caractères, texte brut, modifiable ; jamais interprété comme HTML)
  let naimQ = "";
  try { naimQ = (new URLSearchParams(location.search).get("naim") || "").replace(/[\u0000-\u001f\u007f<>]/g, " ").replace(/\s+/g, " ").trim().slice(0, 300); } catch (e) {}
  let origine = "", lastVisite = "";
  try { const q = new URLSearchParams(location.search).get("s"); if (q) sessionStorage.setItem("jd-origine", q.slice(0, 30)); origine = sessionStorage.getItem("jd-origine") || ""; } catch (e) {}
  let formT = Date.now();
  document.addEventListener("change", (e) => {   // changer le type de demande remplace le message modèle (jamais un texte saisi)
    const sel = e.target.closest && e.target.closest("#cform select[name=motif]"); if (!sel) return;
    const f = sel.form, t = P.i18n[lang], a = P.apps.find((x) => x.id === (f.elements.app && f.elements.app.value)), ta = f.elements.message, nme = a ? nm(a) : "";
    const modeles = [t.demoMsg, t.evalMsg].map((m) => m.replace("{app}", nme));
    if (a && (!ta.value.trim() || modeles.includes(ta.value.trim()))) ta.value = sel.value === "demo" ? modeles[0] : sel.value === "evaluation" ? modeles[1] : "";
  });
  document.addEventListener("submit", (e) => {
    const f = e.target.closest("#cform"); if (!f) return;
    e.preventDefault();
    const t = P.i18n[lang], msg = $("#fmsg"), v = (n) => (f.elements[n] ? f.elements[n].value.trim() : ""), essai = f.dataset.essai;
    const texte = essai ? t.demoMsg.replace("{app}", essai) + (v("commerce") ? "\n" + t.f_commerce + " : " + v("commerce") : "") + (f.dataset.q ? "\n" + t.naimQ + " : " + f.dataset.q : "") : v("message");
    if (!v("nom") || !/^\S+@\S+\.\S+$/.test(v("email")) || texte.length < 5) { msg.textContent = t.f_err; msg.className = "bad"; return; }
    const b = f.querySelector("button"); b.disabled = true; msg.textContent = "…"; msg.className = "";
    fetch("api/contact.php", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ nom: v("nom"), email: v("email"), tel: v("tel"), app: v("app"), lang, origine, motif: (f.elements.motif && f.elements.motif.value) || (v("app") ? "info" : ""), message: (f.elements.besoin ? "[" + f.elements.besoin.value + "]\n" : "") + texte, site: f.elements.site.value, t: formT }) })
      .then((r) => r.json().then((j) => ({ r, j }))).then(({ r, j }) => {
        if (j.ok && essai) { merci(f, t, j, v("nom")); return; }
        if (j.ok) { f.reset(); msg.textContent = t.f_ok; msg.className = "good"; }
        else { msg.textContent = r.status === 429 ? t.f_many : t.f_fail; msg.className = "bad"; }
        b.disabled = false;
      }).catch(() => { msg.textContent = t.f_fail; msg.className = "bad"; b.disabled = false; });
  });
  // Après l'inscription : la démo s'ouvre tout de suite (lien suivi, signé par le serveur), sinon un message d'attente
  function merci(f, t, j, nom) {
    const d = j.demo && /^https:\/\/jawladev\.com\/api\/t\.php\?/.test(j.demo.url) ? j.demo : null;
    const box = document.createElement("div"); box.className = "cform merci"; box.setAttribute("role", "status");
    box.innerHTML = `<h2>${esc(t.m_thanks.replace("{nom}", nom))}</h2>` + (d
      ? `<p>${esc(t.m_ready)}</p><p><a class="cta main" href="${esc(d.url)}" target="_blank" rel="noopener">${esc(t.openDemo)} <i aria-hidden="true">↗</i></a></p>${d.cred ? `<p class="note">${esc(d.cred === "club" ? t.m_credclub : t.m_cred)}</p>` : ""}<p class="note">${esc(t.m_mail)}</p>`
      : `<p>${esc(t.m_wait)}</p>`);
    f.replaceWith(box);
  }

  function goReveal() {
    const els = document.querySelectorAll(".rv");
    if (!("IntersectionObserver" in window)) { els.forEach((e) => e.classList.add("in")); return; }
    const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add("in"); io.unobserve(e.target); } }), { threshold: 0.08 });
    els.forEach((e) => io.observe(e));
  }
  function render() {
    const t = P.i18n[lang];
    let r = route(), versForm = false;
    if (/^[a-z0-9-]+\/essai$/.test(r) && P.apps.some((x) => x.id === r.split("/")[0])) { r = r.split("/")[0]; versForm = true; }   // #<appli>/essai : fiche ouverte au formulaire d'essai
    document.documentElement.lang = lang;
    document.documentElement.dir = lang === "ar" ? "rtl" : "ltr";
    $("#brandName").innerHTML = esc(P.brand).replace(/(Dev|Tech)$/, '<span class="b2">$1</span>');
    const app = P.apps.find((a) => a.id === r), up = P.upcoming.find((u) => u.id === r), wk = P.works.find((w) => w.id === r);
    let html, name = "";
    if (app) { html = appView(app, t); name = app.name; }
    else if (up) { html = upView(up, t); name = T(up.name, lang); }
    else if (wk) { html = workView(wk, t); name = T(wk.title, lang); }
    else if (r === "insaat/soutenir") { html = soutenirView(t); name = t.sp_title; loadSoutien(); }
    else if (r === "works") { html = worksView(t); name = t.works; }
    else if (r === "developpement") { html = devView(t); name = t.dev; }
    else if (r === "serveurs") { html = srvView(t); name = t.srv; }
    else if (r === "hebergement") { html = hbView(t); name = t.hb; }
    else if (r === "services") { html = servicesView(t); name = t.services; }
    else if (r.split("/")[0] === "contact") {
      const seg = r.split("/"), ca = P.apps.find((x) => x.id === seg[1]);
      html = contactView(t, ca ? { app: ca.id, name: nm(ca), demo: seg[2] === "demo", evalu: seg[2] === "evaluation" } : null); name = t.contact;
    }
    else html = home(t);
    $("#crumb").textContent = name ? "›  " + name : "";
    document.title = name ? name + " · " + P.brand : P.brand;
    hideTip();
    $("#view").innerHTML = html;
    drawRender();
    waDraw();
    goReveal(); startSlides();
    if (versForm) [350, 1200].forEach((ms) => setTimeout(() => { const f = $("#cform"); if (!f) return; const q = f.getBoundingClientRect(); if (ms > 400 && q.top >= 0 && q.bottom <= innerHeight) return; f.scrollIntoView({ block: "center" }); if (f.elements.nom) f.elements.nom.focus({ preventScroll: true }); }, ms));
    try { // compteur de visites sans cookie ni adresse IP : page, origine (?s=) et langue ; respecte « ne pas me suivre »
      const pg = r === "" ? "accueil" : r.split("/")[0], cle = pg + "|" + lang;
      if (navigator.doNotTrack !== "1" && pg !== lastVisite && /^[a-z0-9\-]{1,30}$/.test(pg)) { lastVisite = pg; fetch("api/v.php", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ p: pg, s: origine, l: lang }), keepalive: true }).catch(() => {}); }
    } catch (e) {}
    if (window.BoutonInstaller) BoutonInstaller.maj({ langue: lang });
  }

  // Panneau latéral « Nouveautés » : tout l'historique d'une appli
  const dr = document.createElement("aside");
  dr.className = "drawer"; dr.setAttribute("aria-label", "News"); dr.hidden = true;
  document.body.appendChild(dr);
  function drawRender() {
    const a = P.apps.concat(P.upcoming).find((x) => x.id === drawer);
    if (!a) { dr.hidden = true; dr.innerHTML = ""; return; }
    const t = P.i18n[lang];
    dr.innerHTML = `<div class="dh"><b>${esc(a.name)} — ${t.news}</b><button class="dx" data-closenews aria-label="${esc(t.close)}">✕</button></div>
      <ul class="dl">${items(a).map(vline).join("")}</ul>`;
    dr.hidden = false;
  }
  const closeNews = () => { drawer = null; drawRender(); };

  // Versions publiées : lecture du version.json de chaque appli (page publique, sans base de données)
  function loadFeeds() {
    [].concat(P.apps, P.upcoming).forEach((x) => {
      if (x.stats) fetch(x.stats, { cache: "no-store" }).then((r) => (r.ok ? r.json() : null)).then((j) => { if (j && j.ok && j.stats) { statsApp[x.id] = j.stats; render(); } }).catch(() => {});
      if (x.recitations) fetch(x.recitations, { cache: "no-store" }).then((r) => (r.ok ? r.json() : null)).then((j) => { if (j && j.ok && Array.isArray(j.liste) && j.liste.length) { recit[x.id] = j.liste; render(); } }).catch(() => {});
      if (x.nouveautes) fetch(x.nouveautes, { cache: "no-store" }).then((r) => (r.ok ? r.json() : null)).then((j) => { if (j && j.ok && Array.isArray(j.versions) && j.versions.length) { nl[x.id] = j.versions.map((v) => ({ version: String(v.version).slice(0, 40), date: v.date || "", notes: v.notes })); render(); } }).catch(() => {});
      if (x.changelog) fetch(x.changelog, { cache: "no-store" }).then((r) => (r.ok ? r.text() : "")).then((txt) => {
        const out = [], re = /^## (\S+) — (\d{4}-\d{2}-\d{2}) — (.+)$/gm; let m;
        while ((m = re.exec(txt)) && out.length < 40) { const n = m[3].trim().slice(0, 160); out.push({ version: m[1].slice(0, 40), date: m[2], notes: { fr: n, en: n, ar: n } }); }
        if (out.length) { cl[x.id] = out; render(); }
      }).catch(() => {});
      if (!x.feed) return;
      fetch(x.feed + "?t=" + Date.now(), { cache: "no-store" }).then((r) => (r.ok ? r.json() : null)).then((j) => {
        if (!j || typeof j.version !== "string") return;
        live[x.id] = { version: j.version.slice(0, 40), date: typeof j.date === "string" ? j.date.slice(0, 10) : "",
          notes: j.notes && typeof j.notes === "object" ? { fr: String(j.notes.fr || "").slice(0, 200), en: String(j.notes.en || "").slice(0, 200), ar: String(j.notes.ar || "").slice(0, 200) } : null };
        render();
      }).catch(() => {});
    });
  }


  // Bulle d'explication au survol (ou au focus clavier) : français + arabe, et anglais en plus si le site est en anglais
  const tipBox = document.createElement("div");
  tipBox.className = "tipbox"; tipBox.id = "tipbox"; tipBox.setAttribute("role", "tooltip"); tipBox.hidden = true;
  document.body.appendChild(tipBox);
  let tipOwner = null;
  const hideTip = () => { tipBox.hidden = true; if (tipOwner) tipOwner.removeAttribute("aria-describedby"); tipOwner = null; };
  const showTip = (el) => {
    let d; try { d = JSON.parse(el.dataset.tip); } catch (x) { return; }
    const rows = [];
    if (lang === "en" && d.en) rows.push(`<p lang="en">${esc(d.en)}</p>`);
    if (d.fr) rows.push(`<p lang="fr">${esc(d.fr)}</p>`);
    if (d.ar) rows.push(`<p lang="ar" dir="rtl">${esc(d.ar)}</p>`);
    tipBox.innerHTML = rows.join("");
    tipBox.hidden = false; tipOwner = el; el.setAttribute("aria-describedby", "tipbox");
    const r = el.getBoundingClientRect(), w = tipBox.offsetWidth, h = tipBox.offsetHeight;
    const left = Math.max(8, Math.min(r.left + r.width / 2 - w / 2, innerWidth - w - 8));
    const top = r.top - h - 10 >= 8 ? r.top - h - 10 : Math.min(r.bottom + 10, innerHeight - h - 8);
    tipBox.style.left = left + "px"; tipBox.style.top = top + "px";
  };
  document.addEventListener("mouseover", (e) => { const el = e.target.closest("[data-tip]"); if (el && el !== tipOwner) showTip(el); else if (!el) hideTip(); });
  document.addEventListener("focusin", (e) => { const el = e.target.closest("[data-tip]"); if (el) showTip(el); });
  document.addEventListener("focusout", hideTip);
  window.addEventListener("scroll", hideTip, { passive: true });
  window.addEventListener("hashchange", hideTip);

  // Le logo d'une appli suit son site (liveLogo) ; si l'adresse ne répond pas, on garde la copie locale
  document.addEventListener("error", (e) => { const i = e.target; if (i && i.tagName === "IMG" && i.dataset.fb && i.getAttribute("src") !== i.dataset.fb) i.src = i.dataset.fb; }, true);
  const lb = $("#lb"), lbc = $("#lbc");
  const closeLb = () => { lb.hidden = true; lbc.innerHTML = ""; };
  document.addEventListener("click", (e) => {
    if (e.target.closest("[data-naimopen]")) { if (window.Naim && Naim.ouvrir) Naim.ouvrir(); return; }
    const nw = e.target.closest("[data-news]");
    if (nw) { drawer = nw.dataset.news; drawRender(); return; }
    if (e.target.closest("[data-closenews]")) { closeNews(); return; }
    if (e.target.closest("[data-spform]")) { e.preventDefault(); const f = $("#cform"); if (f) { f.scrollIntoView({ behavior: "smooth", block: "center" }); setTimeout(() => f.elements.nom.focus({ preventScroll: true }), 450); } return; }
    const gf = e.target.closest("[data-goform]");
    if (gf) {   // « Demander une démo » / « Contact » : on descend au formulaire de la page
      const f = $("#cform"); if (!f) return;
      e.preventDefault();
      const ta = f.elements.message, t = P.i18n[lang], a = P.apps.find((x) => x.id === (f.elements.app && f.elements.app.value));
      const gm = gf.dataset.goform, sm = f.elements.motif;
      if ((gm === "demo" || gm === "evaluation") && sm && sm.tagName === "SELECT" && [...sm.options].some((o) => o.value === gm)) sm.value = gm;
      if (gm === "demo" && a && ta && !ta.value.trim()) ta.value = t.demoMsg.replace("{app}", nm(a));
      if (gm === "evaluation" && a && ta && !ta.value.trim()) ta.value = t.evalMsg.replace("{app}", nm(a));
      f.scrollIntoView({ behavior: "smooth", block: "center" }); setTimeout(() => f.elements.nom.focus({ preventScroll: true }), 450);
      return;
    }
    const dt = e.target.closest("[data-slide]");
    if (dt) { goSlide(+dt.dataset.slide); startSlides(); return; }
    const ft = e.target.closest("[data-ft]");
    if (ft) {
      const [id, k] = ft.dataset.ft.split(":"), a = P.apps.find((x) => x.id === id);
      ftab[id] = +k; document.querySelectorAll(".ft").forEach((b) => b.setAttribute("aria-selected", b === ft));
      const fp = $("#fp"); fp.innerHTML = featPanel(a); fp.classList.remove("swap"); void fp.offsetWidth; fp.classList.add("swap"); return;
    }
    if (e.target.closest("[data-zoomcur]")) { const cur = document.querySelector("#stage .sl.on"); if (cur) { lbc.innerHTML = `<img src="${esc(cur.getAttribute("src"))}" alt="">`; lb.hidden = false; } return; }
    const th = e.target.closest(".thumb");
    if (th) { shot[th.dataset.app] = +th.dataset.i; render(); return; }
    const sr = e.target.closest("[data-srv]");
    if (sr) { srvSel = +sr.dataset.srv; render(); return; }
    const hbb = e.target.closest("[data-hb]");
    if (hbb) { hbSel = +hbb.dataset.hb; render(); return; }
    const sv = e.target.closest("[data-svc]");
    if (sv) { svc = +sv.dataset.svc; render(); return; }
    const z = e.target.closest("[data-zoom]");
    if (z) { lbc.innerHTML = `<img src="${esc(z.dataset.zoom)}" alt="">`; lb.hidden = false; return; }
    const cp = e.target.closest("[data-copy]");
    if (cp) {
      const t = P.i18n[lang];
      try { navigator.clipboard.writeText(cp.dataset.copy).then(() => { cp.textContent = t.copied; }, () => {}); } catch (x) {}
      return;
    }
    if (e.target === lb || e.target.id === "lbx") closeLb();
  });
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") { closeLb(); closeNews(); } });
  window.addEventListener("hashchange", () => { svc = -1; srvSel = -1; hbSel = -1; drawer = null; render(); window.scrollTo(0, 0); });

  // ----- bas de page (brique « basdepage » du dépôt lib, copiée telle quelle dans assets/) -----
  const BDP_TITRES = {
    fr: { aJour: "✓ Tout est à jour", retardServeur: "⚠ Le serveur est en retard : à déployer", retardSite: "⚠ Le site est en retard : à publier (patienter 1 à 2 minutes)", inconnu: "? Version du site illisible (fichier version.json absent ou hors ligne)", actualiser: "Relire les données depuis le serveur", langue: "Langue", theme: "Mode clair / sombre", sombre: "Mode sombre" },
    en: { aJour: "✓ Everything is up to date", retardServeur: "⚠ The server is behind: to deploy", retardSite: "⚠ The site is behind: to publish (wait 1 to 2 minutes)", inconnu: "? Site version unreadable (version.json missing or offline)", actualiser: "Reload the page", langue: "Language", theme: "Light / dark mode", sombre: "Dark mode" },
    ar: { aJour: "✓ كل شيء محدّث", retardServeur: "⚠ الخادم متأخر: يجب نشر التحديث", retardSite: "⚠ الموقع متأخر: قيد النشر (انتظر دقيقة إلى دقيقتين)", inconnu: "? تعذّرت قراءة إصدار الموقع (الملف غير موجود أو لا يوجد اتصال)", actualiser: "إعادة تحميل الصفحة", langue: "اللغة", theme: "الوضع الفاتح / الداكن", sombre: "الوضع الداكن" }
  };
  const BDP_TXT = {
    en: { version: "version", Actualiser: "Refresh", Contact: "Contact" },
    ar: { version: "الإصدار", Actualiser: "تحديث", Contact: "اتصل بنا" }
  };
  const BDP_DROITS = { fr: "Tous droits réservés", en: "All rights reserved", ar: "جميع الحقوق محفوظة" };
  const bdpOpts = (l) => ({ titres: BDP_TITRES[l] || BDP_TITRES.fr, copyright: "© 2026 " + P.brand + " — " + (BDP_DROITS[l] || BDP_DROITS.fr), copyrightLien: { texte: P.brand, href: "https://jawladev.com/" } });
  try {
    BasDePage.monter(Object.assign({
      nom: P.brand,
      version: P.version,
      comparer: { urlSite: "version.json" },
      liens: [{ label: "Contact", href: "#contact" }, { label: "·", href: "admin/", titre: "·" }],
      actualiser: () => location.reload(),
      langue: lang,
      theme: "light",   // clair par défaut ; la bascule du bas de page mémorise le choix
      cle: "jd",
      t: (s) => (BDP_TXT[lang] && BDP_TXT[lang][s]) || s,
      surLangue: (code) => { lang = code; BasDePage.maj(bdpOpts(code)); render(); }
    }, bdpOpts(lang)));
    lang = BasDePage.langue();
    BasDePage.maj(bdpOpts(lang));   // le pied de page prend la langue choisie, pas celle du navigateur
  } catch (e) { console.error("Bas de page indisponible :", e); }
  // ----- installation sur l'écran d'accueil : brique « boutoninstaller » du dépôt lib, copiée telle quelle -----
  // assistant Naïm (brique « naim » de lib, copiée telle quelle) : conseiller de la vitrine ; démo et évaluation passent toutes par le parcours unique « Essayer gratuitement »
  try {
    Naim.monter({ app: "vitrine", surAction: (type, url) => {
      const m = /#(?:contact\/)?([a-z0-9-]+)(?:\/(?:demo|evaluation))?$/.exec(String(url || ""));
      if ((type === "demo" || type === "evaluation") && m && P.apps.some((x) => x.id === m[1])) { location.hash = "#" + m[1] + "/essai"; return false; }
    } });
  } catch (e) { console.error("Assistant Naïm indisponible :", e); }
  try { BoutonInstaller.monter({ langue: lang, serviceWorker: "sw.js", evite: [".bdp-prefs"] }); } catch (e) { console.error("Bouton Installer indisponible :", e); }

  render();
  loadFeeds();

})();
