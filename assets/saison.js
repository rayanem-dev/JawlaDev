/* Thème saisonnier de la vitrine (discret : lumières, neige légère, croissant, vœux).
   - Dates grégoriennes fixes ; fêtes islamiques calculées avec le calendrier de l'Hégire du navigateur (Umm al-Qura),
     avec un décalage réglable (observation de la lune) et des fenêtres modifiables dans le panneau (api/saison.php).
   - Tout est dessiné en CSS : aucune image, aucune ressource externe. Aucun innerHTML.
   - Respecte « réduire les animations » : lumières fixes, pas de neige. */
(function () {
  "use strict";
  var H = document.documentElement, TZ = "Africa/Algiers";

  /* theme = jeu de couleurs / décor (voir saison.css) ; voeux = texte discret sous l'en-tête */
  var FETES = [
    { id: "hegire", theme: "vert", type: "h", m: 1, d1: 1, d2: 2, ico: "☾",
      v: { fr: "Bonne année de l'Hégire {h}", en: "Happy Islamic New Year {h}", ar: "رأس السنة الهجرية {h} مباركة" } },
    { id: "achoura", theme: "vert", type: "h", m: 1, d1: 9, d2: 10, ico: "☾",
      v: { fr: "Achoura : que cette journée soit bénie", en: "Ashura: may this day be blessed", ar: "عاشوراء مباركة" } },
    { id: "mawlid", theme: "vert", type: "h", m: 3, d1: 11, d2: 12, ico: "☾",
      v: { fr: "Mawlid Ennabaoui : que cette journée soit bénie", en: "Mawlid an-Nabawi: may this day be blessed", ar: "مولد نبوي مبارك" } },
    { id: "ramadan", theme: "or", type: "h", m: 9, d1: 1, d2: 30, ico: "☾", etoiles: true,
      v: { fr: "Ramadan Karim", en: "Ramadan Kareem", ar: "رمضان كريم" } },
    { id: "fitr", theme: "or", type: "h", m: 10, d1: 1, d2: 3, ico: "✦", etoiles: true,
      v: { fr: "Aïd Moubarak : Aïd el-Fitr", en: "Eid Mubarak: Eid al-Fitr", ar: "عيد فطر مبارك سعيد" } },
    { id: "adha", theme: "or", type: "h", m: 12, d1: 9, d2: 13, ico: "✦", etoiles: true,
      v: { fr: "Aïd Moubarak : Aïd el-Adha", en: "Eid Mubarak: Eid al-Adha", ar: "عيد أضحى مبارك سعيد" } },
    { id: "nov1", theme: "dz", type: "g", a: [10, 31], b: [11, 1], ico: "✦",
      v: { fr: "1er Novembre 1954 : gloire à nos martyrs", en: "1 November 1954: glory to our martyrs", ar: "أول نوفمبر 1954 : المجد والخلود لشهدائنا الأبرار" } },
    { id: "juil5", theme: "dz", type: "g", a: [7, 4], b: [7, 5], ico: "✦",
      v: { fr: "5 Juillet : fête de l'Indépendance", en: "5 July: Independence Day", ar: "5 جويلية : عيد الاستقلال" } },
    { id: "nouvelan", theme: "hiver", type: "g", a: [12, 31], b: [1, 2], ico: "❄", etincelles: true, neige: true,
      v: { fr: "Bonne année {y}", en: "Happy New Year {y}", ar: "سنة {y} سعيدة" } },
    { id: "yennayer", theme: "amazigh", type: "g", a: [1, 11], b: [1, 13], ico: "✦",
      v: { fr: "Assegas ameggaz ! Bonne année amazighe {z}", en: "Assegas ameggaz! Happy Amazigh New Year {z}", ar: "أسغاس أمقاز ! سنة أمازيغية سعيدة {z}" } },
    { id: "hiver", theme: "hiver", type: "g", a: [12, 15], b: [12, 30], ico: "❄", neige: true,
      v: { fr: "Joyeuses fêtes de fin d'année", en: "Happy holidays", ar: "نتمنى لكم نهاية سنة سعيدة" } }
  ];
  var PAR_ID = {}; FETES.forEach(function (f) { PAR_ID[f.id] = f; });

  var conf = { actif: true, force: "", decalage: 0, neige: true, guirlande: true, fetes: {} };
  var cur = null, neigeEl = null, etoilesEl = null, voeuxEl = null, mo = null;

  function p2(n) { return (n < 10 ? "0" : "") + n; }
  function algerParts(date) {
    try {
      var o = {}; new Intl.DateTimeFormat("en-CA", { timeZone: TZ, year: "numeric", month: "2-digit", day: "2-digit" }).formatToParts(date).forEach(function (x) { o[x.type] = x.value; });
      return { y: +o.year, m: +o.month, d: +o.day };
    } catch (e) { return { y: date.getFullYear(), m: date.getMonth() + 1, d: date.getDate() }; }
  }
  function hijri(date) {
    try {
      var o = {}; new Intl.DateTimeFormat("en-u-ca-islamic-umalqura", { timeZone: TZ, year: "numeric", month: "numeric", day: "numeric" }).formatToParts(date).forEach(function (x) { o[x.type] = x.value; });
      var r = { y: parseInt(o.year, 10), m: parseInt(o.month, 10), d: parseInt(o.day, 10) };
      return r.m >= 1 && r.m <= 12 && r.d >= 1 ? r : null;
    } catch (e) { return null; }
  }
  function enGreg(g, a, b) {   // date g dans [a, b] (mois, jour), la fenêtre peut chevaucher le 1er janvier
    var v = g.m * 100 + g.d, x = a[0] * 100 + a[1], y = b[0] * 100 + b[1];
    return x <= y ? v >= x && v <= y : v >= x || v <= y;
  }
  /* Fête à afficher pour une date donnée (testable : choisir(new Date(...))). */
  function choisir(now, c) {
    c = c || conf;
    try { var q = new URLSearchParams(location.search).get("decor"); if (q && PAR_ID[q]) return PAR_ID[q]; } catch (e) {}   // aperçu : ?decor=ramadan
    if (!c.actif || c.force === "off") return null;
    if (c.force && PAR_ID[c.force]) return PAR_ID[c.force];
    var g = algerParts(now), iso = g.y + "-" + p2(g.m) + "-" + p2(g.d);
    var h = hijri(new Date(now.getTime() - (c.decalage || 0) * 86400000));
    for (var i = 0; i < FETES.length; i++) {
      var f = FETES[i], r = (c.fetes || {})[f.id] || {};
      if (r.actif === false) continue;
      if (r.du && r.au && iso <= r.au) { if (iso >= r.du) return f; continue; }   // fenêtre réglée : remplace le calcul tant qu'elle n'est pas passée
      if (f.type === "g" ? enGreg(g, f.a, f.b) : (h && h.m === f.m && h.d >= f.d1 && h.d <= f.d2)) return f;
    }
    return null;
  }

  function langue() { var l = H.lang; return l === "ar" || l === "en" ? l : "fr"; }
  function texte(f, now) {
    var g = algerParts(now), h = hijri(new Date(now.getTime() - (conf.decalage || 0) * 86400000));
    var y = g.m === 12 ? g.y + 1 : g.y;   // « Bonne année » : l'année qui commence
    return (f.v[langue()] || f.v.fr).replace("{y}", String(y)).replace("{z}", String(g.y + 950)).replace("{h}", h ? String(h.y) : "");
  }

  function reduit() { try { return window.matchMedia("(prefers-reduced-motion: reduce)").matches; } catch (e) { return false; } }
  function creer(tag, cls) { var e = document.createElement(tag); if (cls) e.className = cls; return e; }

  function nettoyer() {
    H.removeAttribute("data-saison"); H.removeAttribute("data-saison-fete");
    ["sa-glow", "sa-etincelles"].forEach(function (c) { H.classList.remove(c); });
    [neigeEl, etoilesEl, voeuxEl].forEach(function (e) { if (e && e.parentNode) e.parentNode.removeChild(e); });
    neigeEl = etoilesEl = voeuxEl = null;
    document.querySelectorAll(".sa-ico").forEach(function (e) { e.parentNode && e.parentNode.removeChild(e); });
  }

  function neige(n) {
    var c = creer("div", "sa-neige"); c.setAttribute("aria-hidden", "true");
    for (var i = 0; i < n; i++) {
      var s = creer("i"), t = 5 + Math.random() * 7;
      s.style.left = (Math.random() * 100).toFixed(1) + "%";
      s.style.setProperty("--t", (9 + Math.random() * 9).toFixed(1) + "s");
      s.style.setProperty("--d", (-Math.random() * 18).toFixed(1) + "s");
      s.style.setProperty("--w", (Math.random() * 60 - 30).toFixed(0) + "px");
      s.style.setProperty("--s", t.toFixed(1) + "px");
      s.style.setProperty("--o", (0.35 + Math.random() * 0.45).toFixed(2));
      c.appendChild(s);
    }
    document.body.appendChild(c); return c;
  }
  function etoiles(n) {
    var c = creer("div", "sa-etoiles"); c.setAttribute("aria-hidden", "true");
    for (var i = 0; i < n; i++) {
      var s = creer("i"); s.textContent = "✦";
      s.style.left = (Math.random() * 100).toFixed(1) + "%"; s.style.top = (Math.random() * 70).toFixed(1) + "%";
      s.style.setProperty("--t", (3 + Math.random() * 4).toFixed(1) + "s");
      s.style.setProperty("--d", (-Math.random() * 6).toFixed(1) + "s");
      s.style.setProperty("--s", (8 + Math.random() * 9).toFixed(0) + "px");
      c.appendChild(s);
    }
    document.body.appendChild(c); return c;
  }
  function voeux(f, now) {
    var bar = document.querySelector("header.bar");
    var p = creer("p", "sa-voeux"); p.id = "sa-voeux";
    var s = creer("span"); s.textContent = f.ico; s.setAttribute("aria-hidden", "true");
    var t = creer("b"); t.textContent = texte(f, now);
    var s2 = creer("span"); s2.textContent = f.ico; s2.setAttribute("aria-hidden", "true");
    p.appendChild(s); p.appendChild(t); p.appendChild(s2);
    if (bar && bar.parentNode) bar.parentNode.insertBefore(p, bar.nextSibling); else document.body.insertBefore(p, document.body.firstChild);
    return p;
  }

  function appliquer() {
    var now = new Date(), f = choisir(now);
    cur = f; nettoyer();
    if (!f) return;
    H.setAttribute("data-saison", f.theme); H.setAttribute("data-saison-fete", f.id);
    if (conf.guirlande !== false) H.classList.add("sa-glow");
    if (f.etincelles) H.classList.add("sa-etincelles");
    voeuxEl = voeux(f, now);
    var rm = reduit(), petit = window.innerWidth < 700;
    if (!rm && f.neige && conf.neige !== false) neigeEl = neige(petit ? 14 : 28);
    if (!rm && (f.etoiles || f.etincelles) && conf.guirlande !== false) etoilesEl = etoiles(petit ? 5 : 9);
  }

  function surLangue() { if (cur && voeuxEl) { var b = voeuxEl.querySelector("b"); if (b) b.textContent = texte(cur, new Date()); } }

  function demarrer() {
    appliquer();
    try { mo = new MutationObserver(surLangue); mo.observe(H, { attributes: true, attributeFilter: ["lang"] }); } catch (e) {}
    try {
      fetch("api/saison.php", { cache: "no-store" }).then(function (r) { return r.ok ? r.json() : null; }).then(function (j) {
        if (!j || !j.ok || !j.conf) return;
        var c = j.conf;
        conf = { actif: c.actif !== false, force: typeof c.force === "string" ? c.force : "", decalage: Math.max(-3, Math.min(3, parseInt(c.decalage, 10) || 0)), neige: c.neige !== false, guirlande: c.guirlande !== false, fetes: c.fetes && typeof c.fetes === "object" ? c.fetes : {} };
        appliquer();
      }).catch(function () {});
    } catch (e) {}
    // minuit passé pendant que la page reste ouverte
    setInterval(function () { var f = choisir(new Date()); if ((f && f.id) !== (cur && cur.id)) appliquer(); }, 600000);
  }
  window.SAISON = { choisir: choisir, FETES: FETES, config: function () { return conf; }, appliquer: appliquer };   // essais et panneau
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", demarrer); else demarrer();
})();
