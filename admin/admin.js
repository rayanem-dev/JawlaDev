(function () {
  "use strict";
  const P = window.PORTAL || { apps: [], upcoming: [] };
  const $ = (s, r) => (r || document).querySelector(s);
  const esc = (s) => String(s == null ? "" : s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const T = (o) => (o && typeof o === "object" ? o.fr : o);
  const root = $("#app");
  let svAlertes = [], sva = null, svBusy = "", svApp = "", svMsg = "", kc = null, kcApp = "siraj", kcVue = null, kcBusy = {}, pay = null, payEd = null, payF = { mois: "", app: "" }, wa = null, sai = null, kit = null, kitApp = "siraj", kitDest = { a: "", prenom: "", commerce: "", id: "" }, kitJoint = [], secu = null, secuSetup = null, secuCodes = null, apps = null, appsCle = "", appsF = { app: "", etat: "" }, com = null, dvEd = null, lcEd = null, serOuvert = {}, ser = null, soc = null, lib = { prod: "siraj", lang: "fr" }, cmp = { id: "", texte: "", prod: "", media: "", cibles: ["telegram"], quand: "", lang: "fr" }, seqconf = null, seqcron = "", seqcat = {}, apercu = null, lienSel = { prod: "siraj", canal: "flyer" }, bk = null, bkcand = {}, bkbusy = {}, fconf = { general: {}, apps: {} }, csrf = null, tab = "commercial", suivi = { apps: {}, posts: [] }, prospects = [], checks = {}, sel = null, selP = new Set(), filt = { statut: "", app: "", archive: false, q: "" };

  // Applications suivies (la vitrine elle-même comprise)
  const SITES = [{ id: "vitrine", nom: "Vitrine JawlaDev", boite: "contact" }].concat(
    P.apps.concat(P.upcoming.filter((u) => u.id === "siraj")).map((a) => ({ id: a.id, nom: String(T(a.name)).split(" / ")[0], boite: a.mail ? String(a.mail).split("@")[0] : a.id, fiche: a }))
  );
  const NORMES = [["https", "HTTPS"], ["pied", "Pied de page (langue + thème)"], ["lien", "Signature JawlaDev → jawladev.com"], ["github", "Aucune adresse GitHub"], ["version", "version.json lisible"], ["cors", "CORS vers jawladev.com"], ["icone", "icon-512.png"], ["manifest", "Installable (manifest)"]];
  const TACHES_INIT = {
    vitrine: ["Retirer pages.yml (GitHub Pages) quand confirmé", "Relecture de l'arabe par un locuteur", "Passer le dépôt en privé"],
    darsy: ["Relecture de l'arabe du manuel et de la présentation par un locuteur", "Planifier cron.php (rappels e-mail) sur l'hébergement", "Régénérer les visuels réseaux (f5/f6 mentionnent encore Google Agenda / Sheets)"],
    horeca: ["Créer le sous-domaine + workflow FTPS", "Démo avec société fictive", "Retirer les noms de clients du kit", "Parcours de test de tous les rôles"],
    sijil: ["Passer sur sijil.jawladev.com (redirection de /sijil/)", "Remplacer les anciennes adresses GitHub (mails, kit)", "Renommer le bouton « Essayer la démo »"],
    boutika: ["Remplacer site.yml (Pages) par FTPS", "Choisir Apps Script ou PHP/MySQL", "Créer la démo demo/demo", "Parcours de test complet"],
    insaat: ["Publier version.json + icon-512.png avec CORS", "Remplacer la capture avec portraits (droit à l'image)", "Vérifier le formulaire Soutenir → insaat@jawladev.com"],
    pompa: ["Supprimer site.yml (Pages)", "Créer la démo (remplace WhatsApp)", "Resynchroniser basdepage depuis lib"],
    siraj: ["Republier version.json (affichait 2026.10.08.1)", "Supprimer da3m-site / publier-site.ps1", "Démo demo/demo", "Annoncer « prête pour la vitrine »"]
  };
  const STATUTS = [["nouveau", "Nouveau"], ["contacte", "Contacté"], ["demo", "Démo"], ["devis", "Devis"], ["client", "Client"], ["perdu", "Perdu"]];
  const SL = Object.fromEntries(STATUTS);
  const ETAT = [["non", "Pas créé"], ["cree", "Créé"], ["jour", "À jour"], ["perime", "À refaire"]];

  async function api(a, body) {
    const o = { method: body ? "POST" : "GET", credentials: "same-origin", headers: {} };
    if (body) { o.headers["Content-Type"] = "application/json"; o.headers["X-CSRF"] = csrf || ""; o.body = JSON.stringify(body); }
    try { const r = await fetch("../api/admin.php?a=" + a, o); const j = await r.json().catch(() => ({ ok: false, err: "réponse" })); j.http = r.status; return j; }
    catch (e) { return { ok: false, err: "réseau" }; }
  }
  const toast = (m) => { const t = document.createElement("div"); t.className = "toast"; t.textContent = m; document.body.appendChild(t); setTimeout(() => t.remove(), 2600); };
  const A = (id) => { suivi.apps = suivi.apps || {}; if (!suivi.apps[id]) suivi.apps[id] = {}; const x = suivi.apps[id]; if (!x.taches) x.taches = (TACHES_INIT[id] || []).map((t) => ({ t, fait: false })); if (!x.kitcom) x.kitcom = { etat: "non", date: "" }; if (!x.kitres) x.kitres = { etat: "non", date: "" }; return x; };
  let tSave; const save = () => { clearTimeout(tSave); tSave = setTimeout(() => api("suivi_save", { suivi }).then((r) => { if (!r.ok) toast("Enregistrement impossible"); }), 500); };
  const today = () => new Date().toISOString().slice(0, 10);

  // thème saisonnier (brique themedynamique de lib, copiée telle quelle) : complet sur l'écran de connexion, intermédiaire une fois connecté
  function decor(mode) {
    const T = window.ThemeDynamique; if (!T) return;
    if (document.querySelector("[data-td-voeux]") && document.documentElement.getAttribute("data-td-mode") === mode) return;   // déjà en place : pas de redémarrage de la neige
    try { T.monter(mode === "travail" ? { mode, langue: "fr", entete: "header", fichier: false } : { mode, langue: "fr", fichier: false }); } catch (e) {}
  }
  // ---------- connexion ----------
  async function start() {
    const s = await api("session");
    if (s.connecte) { csrf = s.csrf; return charger(); }
    decor("accueil");
    root.innerHTML = `<form class="login card" id="lg"><h1>🔒 JawlaDev</h1>
      ${s.configure === false || s.err === "réseau" ? `<p class="muted">Panneau non configuré : ajoutez le secret GitHub <b>ADMIN_PASSWORD</b> puis republiez.</p>` : `<input type="password" id="pw" placeholder="Mot de passe" autocomplete="current-password" autofocus><p id="er" class="muted"></p><button class="p" style="width:100%">Entrer</button>`}</form>`;
    const f = $("#lg"); if (!$("#pw")) return;
    f.onsubmit = async (e) => { e.preventDefault(); const r = await api("login", { pw: $("#pw").value });
      if (r.ok && r.etape2) return etape2();
      if (r.ok) { csrf = r.csrf; charger(); } else $("#er").textContent = r.err === "limite" ? "Trop d'essais : patientez 15 minutes." : "Mot de passe incorrect."; };
  }
  function etape2() {   // double authentification : code de l'application ou code de secours
    decor("accueil");
    root.innerHTML = `<form class="login card" id="lg2"><h1>🔒 JawlaDev</h1><p class="muted">Entrez le code à 6 chiffres de votre application d'authentification (ou un code de secours).</p>
      <input id="tcode" inputmode="numeric" autocomplete="one-time-code" dir="ltr" placeholder="123456" maxlength="9" autofocus><button class="p" type="submit">Valider</button><p id="er" class="bad"></p><p><a href="#" id="retour">← Recommencer</a></p></form>`;
    $("#retour").onclick = (e) => { e.preventDefault(); start(); };
    $("#lg2").onsubmit = async (e) => { e.preventDefault(); const r = await api("login2", { code: $("#tcode").value });
      if (r.ok) { csrf = r.csrf; charger(); } else if (r.err === "expire") start(); else $("#er").textContent = r.err === "limite" ? "Trop d'essais : patientez 15 minutes." : "Code incorrect."; };
  }
  async function charger() {
    const r = await api("etat");
    if (!r.ok) return start();
    svAlertes = r.sauv || []; suivi = (r.suivi && !Array.isArray(r.suivi)) ? r.suivi : {}; suivi.apps = suivi.apps || {}; suivi.posts = suivi.posts || [];
    prospects = r.prospects || [];
    comCharger(); socCharger(); appsCharger(); payCharger();
    const sq = await api("seq_get"); if (sq.ok) { seqconf = sq.conf; seqcron = sq.cron; seqcat = sq.catalogue; }
    const fc = await api("form_get"); if (fc.ok && fc.conf && !Array.isArray(fc.conf)) { fconf = fc.conf; fconf.general = fconf.general || {}; fconf.apps = fconf.apps || {}; }
    draw(); verifierTout();
  }

  // ---------- contrôles en ligne ----------
  const redessinSiUtile = () => { if (tab === "tableau" || tab === "commercial") draw(); };   // un contrôle de site qui se termine ne doit pas effacer ce que vous saisissez ailleurs
  async function verifier(id) { checks[id] = { ...(checks[id] || {}), enCours: true }; redessinSiUtile(); const r = await api("verifier", { id }); checks[id] = r.ok ? r.r : { en_ligne: false, erreur: true }; redessinSiUtile(); }
  const verifierTout = async () => {   // 2 contrôles à la fois : sur un hébergement modeste, on ne bloque pas les autres requêtes du panneau
    const file = SITES.map((s) => s.id.toString());
    await Promise.all([0, 1].map(async () => { while (file.length) await verifier(file.shift()); }));
  };
  function tachesAuto(s) {
    const c = checks[s.id]; if (!c || c.enCours) return [];
    if (!c.en_ligne) return ["Mettre en ligne : " + (c.base || "le sous-domaine") + " ne répond pas"];
    const out = []; const k = c.controles || {};
    NORMES.forEach(([n, l]) => { if (k[n] === false || (n === "version" && !k.version)) out.push("Norme manquante : " + l); });
    return out;
  }

  // ---------- rendu ----------
  function draw() {
    const GR = [["commercial", "Commercial", [["commercial", "Tableau de bord"]]], ["outils", "Boîte à outils", [["outils", "Boîte à outils"]]], ["catalogue", "Kit commercial", [["catalogue", "Kit commercial"]]], ["ventes", "Prospects & devis", [["ventes", "Prospects"], ["devis", "Devis"]]],
      ["licences", "Clients & licences", [["licences", "Clients & licences"], ["paiements", "Paiements"]]], ["reseaux", "Réseaux", [["reseaux", "Réseaux"]]], ["tableau", "Applications", [["tableau", "État des applications"]]],
      ["reglages", "Réglages", [["forms", "Formulaires"], ["wa", "WhatsApp"], ["saison", "Saisons"], ["sauv", "Sauvegardes du site"], ["sauvapps", "Sauvegardes des applications"], ["secu", "Sécurité et journal"]]]];
    const gr = GR.find((g) => g[2].some((v) => v[0] === tab)) || GR[0];
    root.innerHTML = `<header><b>🔒 JawlaDev</b><nav>${GR.map(([k, l, v]) => `<button data-tab="${v[0][0]}" class="${gr[0] === k ? "on" : ""}">${l}</button>`).join("")}</nav><span class="sp"></span><a href="../">← Vitrine</a><button id="out">Quitter</button></header><main><div id="sub"></div><div id="m"></div></main>`;
    $("#sub").innerHTML = gr[2].length > 1 ? `<div class="row" style="margin-bottom:12px">${gr[2].map(([k, l]) => `<button data-tab="${k}" class="${tab === k ? "p" : ""}">${l}</button>`).join("")}</div>` : "";
    $("#m").innerHTML = modalApercu() + { commercial: vCommercial, devis: vDevis, licences: vLicences, paiements: vPay, secu: vSecu, outils: vKit, catalogue: vCat, wa: vWa, saison: vSaison, tableau: vTableau, ventes: vVentes, forms: vForms, sauv: vSauv, sauvapps: vSauvApps, reseaux: vReseaux }[tab]();
    if (tab === "ventes") liaisonsVentes();
    if (tab === "sauv" && !bk) bkCharger();
    if (tab === "sauvapps" && !sva) svCharger();
    if (tab === "secu" && !secu) secuCharger();
    if (tab === "paiements" && !pay) payCharger();
    if (tab === "outils" && !kit) kitCharger();
    if (tab === "catalogue" && !kc) catCharger();
    if (tab === "wa" && !wa) waCharger();
    if (tab === "saison" && !sai) saisonCharger();
    if (tab === "reseaux" && !soc) socCharger();
    decor("travail");
  }
  const pill = (c, t) => `<span class="pill ${c}">${esc(t)}</span>`;

  // ---------- salle de contrôle commerciale ----------
  const PRODS = ["siraj", "sijil", "darsy", "mahd", "nadi", "boutika", "pompa", "horeca", "jana"], PRODS_RES = ["siraj", "sijil", "darsy"];   // produits avec pack et relances / avec textes réseaux
  const NOMP = { siraj: "Siraj", sijil: "Sijil", darsy: "Darsy+", jana: "Jana", horeca: "Tamwin", boutika: "Boutika", pompa: "Pompa", insaat: "Insaat", mahd: "Mahd", nadi: "Nadi", domino: "Domino" };
  const LANGS = { fr: "Français", en: "English", ar: "العربية" };
  const jours = (iso) => (iso ? (Date.now() - Date.parse(iso)) / 864e5 : 9999);
  const evts = (p, type) => (p.historique || []).filter((h) => h.type === type);
  const lastEv = (p, types) => { const l = (p.historique || []).filter((h) => types.includes(h.type)); return l.length ? l[l.length - 1] : null; };
  function vCommercial() {
    const act = prospects.filter((p) => !p.archive), all = prospects;
    const n7 = all.filter((p) => jours(p.cree) <= 7).length, n30 = all.filter((p) => jours(p.cree) <= 30).length;
    const cnt = (st) => act.filter((p) => p.statut === st).length, clients = cnt("client");
    const packs30 = all.reduce((a, p) => a + (p.packs || []).filter((k) => jours(k.date) <= 30).length, 0);
    const ouv = all.reduce((a, p) => a + evts(p, "ouvert").filter((h) => jours(h.d) <= 30).length, 0), clic = all.reduce((a, p) => a + evts(p, "clic").filter((h) => jours(h.d) <= 30).length, 0);
    const conv = all.length ? Math.round((clients / all.length) * 100) : 0;
    const kpi = (v, l) => `<div class="kpi" style="cursor:default"><b>${v}</b>${l}</div>`;
    const etapes = [["nouveau", "Nouveau"], ["contacte", "Contacté"], ["demo", "A essayé / démo"], ["devis", "Devis"], ["client", "Client"]];
    const max = Math.max(1, ...etapes.map(([k]) => cnt(k)));
    const funnel = etapes.map(([k, l]) => `<div class="row" style="flex-wrap:nowrap;margin:4px 0"><span style="width:130px">${l}</span><div style="flex:1;background:var(--bg);border-radius:99px;height:18px;overflow:hidden"><div style="width:${Math.round((cnt(k) / max) * 100)}%;height:100%;background:var(--accent)"></div></div><b style="width:34px;text-align:end">${cnt(k)}</b></div>`).join("");
    const parProd = ["siraj", "sijil", "darsy", "horeca", "boutika", "insaat", "pompa", "mahd", "nadi", "jana", "domino"].map((id) => { const l = all.filter((p) => p.app === id); return { id, nom: NOMP[id] || (SITES.find((s) => s.id === id) || {}).nom || id, tot: l.length, n30: l.filter((p) => jours(p.cree) <= 30).length, demo: l.filter((p) => p.statut === "demo").length, cl: l.filter((p) => p.statut === "client").length, pk: l.reduce((a, p) => a + (p.packs || []).length, 0), ou: l.reduce((a, p) => a + evts(p, "ouvert").length, 0), dl: l.reduce((a, p) => a + evts(p, "telecharge").length, 0) }; });
    const orig = {}; all.forEach((p) => { const o = p.origine || (p.source === "formulaire" ? "site (direct)" : "saisie manuelle"); orig[o] = (orig[o] || 0) + 1; });
    // alertes
    const al = [];
    act.filter((p) => p.statut === "nouveau" && jours(p.cree) > 2).forEach((p) => al.push([p, "Nouveau depuis " + Math.floor(jours(p.cree)) + " j, sans réponse"]));
    act.filter((p) => p.statut === "contacte" && (p.packs || []).length && jours(p.packs[p.packs.length - 1].date) > 5 && !evts(p, "clic").length && !evts(p, "telecharge").length).forEach((p) => al.push([p, "Pack envoyé il y a " + Math.floor(jours(p.packs[p.packs.length - 1].date)) + " j, aucune réaction"]));
    act.filter((p) => p.motif === "evaluation" && p.statut === "nouveau" && !(com && com.licences.some((x) => x.email && x.email.toLowerCase() === String(p.email).toLowerCase()))).forEach((p) => al.push([p, "Demande d'évaluation à traiter (compte d'essai à accorder)"]));
    act.filter((p) => p.statut === "demo" && jours((lastEv(p, ["clic", "telecharge"]) || {}).d) > 3 && jours((lastEv(p, ["envoye"]) || {}).d) > 3).forEach((p) => al.push([p, "A essayé : à relancer"]));
    if (soc) soc.posts.filter((q) => q.statut !== "brouillon" && q.quand && q.quand * 1000 <= Date.now()).forEach((q) => { const reste = q.cibles.filter((n) => !["publie", "fait"].includes(((q.etats || {})[n] || {}).statut)); const m = reste.filter((n) => n !== "telegram"), a2 = reste.includes("telegram");
      if (m.length) al.push([null, `<a href="#" data-tabgo="reseaux">Publication à faire à la main sur ${m.map((n) => RN[n]).join(", ")}</a> : ${esc(String(q.texte).slice(0, 50))}…`, true]); if (a2 && q.statut === "programme") al.push([null, `<a href="#" data-tabgo="reseaux">Publication Telegram en retard</a> (tâche cron active ?) : ${esc(String(q.texte).slice(0, 50))}…`, true]); });
    if (soc) ["facebook", "instagram", "linkedin"].forEach((n) => { const a = soc[n]; if (a && a.expire && (Date.parse(a.expire) - Date.now()) / 864e5 < 10) al.push([null, `<a href="#" data-tabgo="reseaux">Jeton ${RN[n]} à renouveler</a> avant le ${esc(a.expire)}`, true]); });
    if (com) { com.licences.filter((x) => x.statut === "actif" && x.fin).forEach((x) => { const r = jRest(x.fin); if (r !== null && r <= 14) al.push([null, `<a href="#" data-tabgo="licences">${esc(x.client)}</a> : ${esc(NOMP[x.prod] || x.prod)} ${r < 0 ? "expiré depuis " + -r + " j" : "se termine dans " + r + " j"}`, true]); });
      com.devis.filter((x) => x.statut === "envoye" && jours(x.envoye) > 7).forEach((x) => al.push([null, `<a href="#" data-tabgo="devis">Devis ${esc(x.num)}</a> envoyé il y a ${Math.floor(jours(x.envoye))} j, sans réponse (${esc(x.client)})`, true])); }
    svAlertes.forEach(([id, t]) => al.push([null, `<a href="#" data-tabgo="sauvapps">${esc(t)}</a>`, true]));
    SITES.forEach((s) => { const c = checks[s.id]; if (c && !c.enCours && !c.en_ligne) al.push([null, s.nom + " ne répond pas (" + (c.base || "") + ")"]); });
    const activite = [].concat(...all.map((p) => (p.historique || []).map((h) => ({ d: h.d, nom: p.nom || p.email, t: h.txt, type: h.type, id: p.id })))).sort((a, b) => String(b.d).localeCompare(String(a.d))).slice(0, 14);
    const ico = { recu: "📥", envoye: "📤", ouvert: "👁", clic: "🖱", telecharge: "⬇", note: "📝" };
    return `<h1>Salle de contrôle commerciale</h1>
      <div class="kpis">${kpi(act.length, "Prospects actifs")}${kpi(n7, "Nouveaux (7 j)")}${kpi(n30, "Nouveaux (30 j)")}${kpi(cnt("demo"), "Ont essayé")}${kpi(clients, "Clients")}${kpi(conv + " %", "Conversion")}${kpi(packs30, "Packs envoyés (30 j)")}${kpi(ouv, "Ouvertures (30 j)")}${kpi(clic, "Clics (30 j)")}${pay ? kpi(fmtDA(payMois()), "Encaissé ce mois") : ""}</div>
      <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr))">
        <section class="card"><b>Entonnoir</b><div style="margin-top:8px">${funnel}</div><p class="muted" style="margin:8px 0 0">Origine : ${Object.entries(orig).map(([k, v]) => esc(k) + " " + v).join(" · ") || "—"}</p></section>
        <section class="card"><b>À faire maintenant ${al.length ? pill("warn", al.length) : pill("ok", "rien")}</b><ul class="tk" style="margin-top:8px">${al.slice(0, 12).map(([p, t, html]) => `<li><span>${p ? `<a href="#" data-opp="${esc(p.id)}"><b>${esc(p.nom || p.email)}</b></a> (${esc(p.app || "—")}) · ` : ""}${html ? t : esc(t)}</span></li>`).join("") || "<li class='muted'>Aucune alerte : tout est à jour.</li>"}</ul></section>
      </div>
      <h2>Par produit</h2><table><tr><th>Produit</th><th>Prospects</th><th>30 j</th><th>Ont essayé</th><th>Clients</th><th>Packs envoyés</th><th>Ouverts</th><th>Téléchargés</th></tr>${parProd.map((x) => `<tr><td><b>${esc(x.nom)}</b></td><td>${x.tot}</td><td>${x.n30}</td><td>${x.demo}</td><td>${x.cl}</td><td>${x.pk}</td><td>${x.ou}</td><td>${x.dl}</td></tr>`).join("")}</table>
      ${vVisites()}
      <h2>Packs commerciaux</h2><div class="grid">${PRODS.map(vPack).join("")}</div>
      <h2>Relances automatiques</h2>${vSeq()}
      <h2>Liens traçables (origine des prospects)</h2>${vLiens()}
      <h2>Activité récente</h2><table>${activite.map((a) => `<tr class="clk" data-opp="${esc(a.id)}"><td style="white-space:nowrap">${esc(String(a.d).slice(0, 16).replace("T", " "))}</td><td>${ico[a.type] || "•"} <b>${esc(a.nom)}</b></td><td>${esc(a.t)}</td></tr>`).join("") || "<tr><td class='muted'>Aucune activité pour l'instant.</td></tr>"}</table>`;
  }
  // ---------- devis, licences et visites ----------
  // ---------- boîte à outils : e-mails prêts, documents, par application ----------
  const KT = { premier: "Premier contact", direction: "Version direction", relance: "Relance", court: "Message court (WhatsApp / SMS)", presentation: "Présentation" };
  const KD = { presentation: "Présentation", manuel: "Manuel", flyer: "Flyer", depliant: "Dépliant", affiche: "Affiche A3", autre: "Autre" };
  async function kitCharger() { const r = await api("kit_get"); if (r.ok) { kit = r; if (tab === "outils" && !saisie()) draw(); } }
  function kitLire() { if (!$("#kdto")) return; kitDest.a = $("#kdto").value.trim(); kitDest.prenom = $("#kdpre").value.trim(); kitDest.commerce = $("#kdcom").value.trim(); }
  function vKit() {
    if (!kit) return `<h1>Boîte à outils</h1><p class="muted">Chargement…</p>`;
    const A_ = kitApp, mails = kit.emails.filter((e) => e.app === A_), docs = kit.docs.filter((d) => d.app === A_);
    const chips = Object.entries(kit.apps).map(([id, nom]) => { const n = kit.emails.filter((e) => e.app === id).length + kit.docs.filter((d) => d.app === id).length; return `<button data-act="kapp" data-id="${id}" class="${id === A_ ? "on p" : ""}">${esc(nom)} <span class="muted">${n}</span></button>`; }).join(" ");
    const pro = prospects.filter((x) => !x.archive && x.email).slice(0, 300);
    const dest = `<div class="card"><b>Destinataire</b> <span class="muted">(choisissez un prospect ou saisissez une adresse ; [Prénom] et [Nom du commerce] se remplissent tout seuls)</span>
      <div class="two"><div><label>Prospect de la liste</label><select id="kdpro"><option value="">—</option>${pro.map((x) => `<option value="${esc(x.id)}" ${kitDest.id === x.id ? "selected" : ""}>${esc(x.nom || x.email)}${x.societe ? " — " + esc(x.societe) : ""}</option>`).join("")}</select></div>
      <div><label>Adresse e-mail</label><input id="kdto" type="email" dir="ltr" value="${esc(kitDest.a)}" placeholder="client@exemple.com"></div>
      <div><label>Prénom</label><input id="kdpre" value="${esc(kitDest.prenom)}"></div><div><label>Nom du commerce / de la société</label><input id="kdcom" value="${esc(kitDest.commerce)}"></div></div></div>`;
    const lg = (l) => ({ fr: "FR", en: "EN", ar: "عر" })[l];
    const ty = Object.keys(KT).filter((t) => mails.some((e) => e.type === t));
    const ml = ty.length ? `<table><tr><th>E-mail</th>${["fr", "en", "ar"].map((l) => `<th>${lg(l)}</th>`).join("")}</tr>${ty.map((t) => `<tr><td><b>${KT[t]}</b></td>${["fr", "en", "ar"].map((l) => { const e = mails.find((x) => x.type === t && x.lang === l); if (!e) return `<td class="muted">—</td>`; return `<td style="white-space:nowrap"><button data-act="kprev" data-f="${esc(e.f)}" title="Aperçu">👁</button> ${e.format === "html" && t !== "court" ? `<button class="p" data-act="ksend" data-f="${esc(e.f)}" title="Envoyer à ce destinataire">✉ Envoyer</button> ` : ""}<button data-act="kcopy" data-f="${esc(e.f)}" title="Copier le message">📋</button></td>`; }).join("")}</tr>`).join("")}</table>
      <p class="muted">👁 aperçu · ✉ envoi direct depuis la boîte ${esc(A_)}@jawladev.com (la fiche du prospect est mise à jour) · 📋 copie le message tel quel pour le coller dans Gmail, WhatsApp ou un SMS. Les documents « joints » ci-dessous sont ajoutés à l'e-mail sous forme de liens sécurisés (30 jours).</p>`
      : `<p class="muted">Aucun e-mail livré pour cette application : demandez à sa session de faire son kit commercial (e-mails), puis relancez l'import (<code>python3 outils/kit-import.py</code>).</p>`;
    const dd = docs.length ? `<table><tr><th>Document</th><th>Langues</th></tr>${["presentation", "manuel", "flyer", "depliant", "affiche", "autre"].filter((t) => docs.some((d) => d.type === t)).map((t) => `<tr><td><b>${KD[t]}</b></td><td>${["fr", "en", "ar"].map((l) => docs.filter((d) => d.type === t && d.lang === l).map((d) => `<span style="white-space:nowrap">${lg(l)} <button data-act="doclink" data-f="${esc(d.f)}" title="Copier un lien sécurisé (30 jours)">🔗</button> <button data-act="kjoin" data-f="${esc(d.f)}" class="${kitJoint.includes(d.f) ? "p" : ""}">${kitJoint.includes(d.f) ? "✓ Joint" : "＋ Joindre"}</button></span>`).join(" ")).filter(Boolean).join(" &nbsp; ")}</td></tr>`).join("")}</table>` : `<p class="muted">Aucun document livré pour cette application.</p>`;
    const ap = P.apps.find((x) => x.id === A_) || {};
    const liens = [["Fiche sur la vitrine", "https://jawladev.com/#" + A_], ap.url ? ["Application", ap.url] : null, ["Formulaire d'évaluation", "https://jawladev.com/#contact/" + A_ + "/evaluation"]].filter(Boolean);
    return `<h1>Boîte à outils</h1><p class="muted">Tout ce qui sert à prospecter ou à accompagner un achat, prêt à l'emploi : choisissez l'application, le destinataire, puis un clic. Les contenus viennent des kits de chaque application.</p>
      <div class="row" style="flex-wrap:wrap;margin-bottom:10px">${chips}</div>${dest}
      <h2>E-mails prêts — ${esc(kit.apps[A_])}</h2>${ml}
      <h2>Documents</h2>${dd}${kitJoint.length ? `<p class="muted">${kitJoint.length} document(s) seront joints à l'envoi. <button data-act="kjoinclr">Tout retirer</button></p>` : ""}
      <h2>Liens et réseaux</h2><div class="row" style="flex-wrap:wrap">${liens.map(([l, u]) => `<button data-act="kurl" data-u="${esc(u)}">🔗 ${esc(l)}</button>`).join("")}<button data-act="kreseaux">📣 Publications réseaux de ${esc(kit.apps[A_])}</button></div>`;
  }
  // ---------- kit commercial : catalogue de tout ce que les applications ont livré, actualisation depuis GitHub, aperçu et impression ----------
  async function catCharger() { const r = await api("kit_etat"); if (r.ok) { kc = r; if (tab === "catalogue" && !saisie()) draw(); } }
  const KCT = { presentation: "Présentation", manuel: "Manuel", flyer: "Flyer", depliant: "Dépliant", autre: "Autre", premier: "E-mail : premier contact", direction: "E-mail : version direction", relance: "E-mail : relance", court: "Message court" };
  const KCO = ["presentation", "manuel", "flyer", "depliant", "affiche", "autre", "premier", "direction", "relance", "court"];
  const kcLg = { fr: "FR", en: "EN", ar: "عر" };
  function kcItems(app) {
    const it = [];
    kc.docs.filter((d) => d.app === app).forEach((d) => it.push({ k: "doc", app, type: d.type, lang: d.lang, f: d.f, t: d.t, ko: d.k }));
    kc.emails.filter((e) => e.app === app).forEach((e) => it.push({ k: "mail", app, type: e.type, lang: e.lang, f: e.f, sujet: e.sujet, format: e.format }));
    return it.sort((a, b) => KCO.indexOf(a.type) - KCO.indexOf(b.type) || ["fr", "en", "ar"].indexOf(a.lang) - ["fr", "en", "ar"].indexOf(b.lang) || a.f.localeCompare(b.f));
  }
  function vCat() {
    if (!kc) return `<h1>Kit commercial</h1><p class="muted">Chargement…</p>`;
    const chips = Object.entries(kc.apps).map(([id, nom]) => `<button data-act="kcapp" data-id="${id}" class="${id === kcApp ? "on p" : ""}">${esc(nom)} <span class="muted">${kcItems(id).length}</span></button>`).join(" ");
    const it = kcItems(kcApp), m = kc.maj[kcApp], peut = kc.sync.includes(kcApp);
    const quand = m ? new Date(m.d).toLocaleString("fr-FR") : "jamais";
    const lignes = KCO.filter((t) => it.some((x) => x.type === t)).map((t) => `<tr><td><b>${KCT[t]}</b></td><td>${["fr", "en", "ar"].map((l) => it.filter((x) => x.type === t && x.lang === l).map((x) => `<button data-act="kcvoir" data-f="${esc(x.f)}" title="${esc(x.k === "doc" ? x.f + " · " + x.ko + " Ko · " + new Date(x.t * 1000).toLocaleDateString("fr-FR") : x.sujet || x.f)}">${kcLg[l]} 👁</button>`).join(" ") || `<span class="muted">${kcLg[l]} —</span>`).join(" &nbsp; ")}</td></tr>`).join("");
    return `<h1>Kit commercial</h1><p class="muted">Tout ce que chaque application a livré (présentations, manuels, flyers, dépliants, e-mails) au même endroit. « Actualiser » télécharge la dernière version depuis GitHub. Cliquez 👁 pour voir, vérifier et imprimer.</p>
      <div class="row" style="flex-wrap:wrap;margin-bottom:10px">${chips}</div>
      <div class="row" style="margin-bottom:8px"><button class="p" data-act="kcsync" data-id="${kcApp}" ${peut && !kcBusy[kcApp] ? "" : "disabled"}>${kcBusy[kcApp] ? "Actualisation…" : "↻ Actualiser " + esc(kc.apps[kcApp])}</button><button data-act="kcsyncall" ${Object.keys(kcBusy).length ? "disabled" : ""}>↻ Tout actualiser</button><span class="muted">Dernière actualisation : ${esc(quand)}${m ? ` · ${m.n} nouveau(x), ${m.m} mis à jour${m.e ? `, <span style="color:var(--bad,#c0392b)">${m.e} erreur(s)</span>` : ""}` : ""}</span></div>
      ${peut ? "" : `<p class="muted">Pas d'actualisation automatique pour cette application (son kit n'est pas encore dans son dépôt).</p>`}
      ${kcMsg ? `<div class="card" style="white-space:pre-wrap">${esc(kcMsg)}</div>` : m && m.x && m.x.length ? `<div class="card" style="white-space:pre-wrap"><b>Dernières erreurs</b>\n${esc(m.x.join("\n"))}</div>` : ""}
      ${it.length ? `<table><tr><th>Élément</th><th>FR · EN · عر</th></tr>${lignes}</table>` : `<p class="muted">Rien dans le kit de ${esc(kc.apps[kcApp])} pour l'instant.</p>`}
      <details style="margin-top:14px"><summary><b>Jeton GitHub</b> ${kc.jeton ? pill("ok", "enregistré") : pill("warn", "non enregistré")}</summary>
        <p class="muted">Les dépôts passeront en privé : l'actualisation a alors besoin d'un jeton <b>en lecture seule</b>. Sur GitHub : Settings → Developer settings → Fine-grained tokens → accès aux seuls dépôts des applications, permission « Contents : Read-only ». Collez-le ici : il est chiffré sur le serveur et jamais réaffiché. Tant que les dépôts sont publics, il n'est pas nécessaire.</p>
        <div class="row"><input id="kctok" type="password" dir="ltr" autocomplete="off" placeholder="github_pat_…" style="max-width:420px"><button data-act="kctoksave">Enregistrer</button>${kc.jeton ? `<button data-act="kctokdel">Retirer</button>` : ""}</div></details>
      ${kcVue ? kcModal() : ""}`;
  }
  let kcMsg = "";
  function kcModal() {
    const v = kcVue, x = v.items[v.i], tit = `${esc(kc.apps[x.app])} — ${esc(KCT[x.type] || x.type)} (${kcLg[x.lang]})`;
    const corps = x.k === "mail" ? (v.html != null ? `<iframe sandbox="" srcdoc="${esc(v.html)}" style="width:100%;height:68vh;border:1px solid var(--line,#ccc);background:#fff;border-radius:8px"></iframe>` : `<p class="muted">Chargement…</p>`)
      : `<div class="card" style="text-align:center;padding:36px 12px"><div style="font-size:3rem">${/\.pptx$/.test(x.f) ? "📊" : "📄"}</div><p><b>${esc(x.f)}</b></p><p class="muted">${x.ko} Ko · ${esc(new Date(x.t * 1000).toLocaleDateString("fr-FR"))}</p><p class="muted">${/\.pptx$/.test(x.f) ? "Une présentation PowerPoint s'ouvre dans PowerPoint (téléchargement)." : "Le PDF s'ouvre dans un nouvel onglet : le visualiseur du navigateur permet de le lire et de l'imprimer."}</p></div>`;
    return `<div class="modal" data-act="kcclose"><div class="mbox" style="max-width:920px"><div class="row"><button data-act="kcnav" data-d="-1" ${v.i ? "" : "disabled"}>◀</button><b>${tit}</b> <span class="muted">${v.i + 1} / ${v.items.length}</span><button data-act="kcnav" data-d="1" ${v.i < v.items.length - 1 ? "" : "disabled"}>▶</button><span class="sp"></span><button class="p" data-act="kcprint">🖨 Imprimer</button><button data-act="kcdl">⬇ ${x.k === "doc" ? "Télécharger" : "Copier le texte"}</button><button data-act="kcclose">✕</button></div>${x.k === "mail" && v.sujet ? `<p class="muted" style="margin:6px 0">Objet : ${esc(v.sujet)}</p>` : ""}${corps}</div></div>`;
  }
  async function kcCharge() {
    const v = kcVue, x = v.items[v.i]; v.html = null; v.sujet = ""; draw();
    if (x.k !== "mail") return;
    const r = await api("kit_mail", { f: x.f, prenom: "[Prénom]", commerce: "[Nom du commerce]", docs: [] });
    if (kcVue === v && v.items[v.i] === x) { if (r.ok) { v.sujet = r.sujet; v.html = r.format === "html" ? r.html : "<pre style=\"white-space:pre-wrap;font:15px/1.5 sans-serif;padding:16px\">" + esc(r.texte) + "</pre>"; v.texte = r.texte; } else v.html = "<p>Aperçu impossible</p>"; draw(); }
  }
  async function kcSync(id) {
    kcBusy[id] = 1; draw();
    const r = await api("kit_sync", { app: id }); delete kcBusy[id];
    kcMsg = r.ok ? `${kc.apps[id]} : ${r.nouveaux} nouveau(x), ${r.maj} mis à jour, ${r.inchanges} inchangé(s)` + (r.erreurs.length ? "\nErreurs : " + r.erreurs.join(" ; ") : "") + (r.ignores.length ? "\nIgnorés : " + r.ignores.join(" ; ") : "") : `${kc.apps[id]} : impossible (${r.err || "erreur"}). Si le dépôt est privé, enregistrez un jeton GitHub ci-dessous.`;
    await catCharger(); return r;
  }
  // ---------- WhatsApp de la vitrine : activer / désactiver ----------
  async function waCharger() { const r = await api("wa_get"); if (r.ok) { wa = r; if (tab === "wa" && !saisie()) draw(); } }
  function vWa() {
    if (!wa) return `<h1>WhatsApp</h1><p class="muted">Chargement…</p>`;
    const c = wa.conf, ph = wa.defauts, k = wa.clics;
    return `<h1>WhatsApp de la vitrine</h1><p class="muted">Un bouton vert apparaît sur jawladev.com (en bas à gauche) et un lien sur la page Contact. Il ouvre WhatsApp avec un message déjà écrit qui mentionne l'application consultée. Désactivé : il disparaît aussitôt. Rien n'est ajouté dans les applications.</p>
      <div class="card"><div class="row"><label style="margin:0;display:flex;gap:8px;align-items:center;font-size:1.05rem"><input type="checkbox" id="waact" ${c.actif ? "checked" : ""} style="width:auto"> <b>Bouton WhatsApp actif sur la vitrine</b></label></div>
        <div class="two"><div><label>Numéro (format international, sans + ni espaces)</label><input id="wanum" dir="ltr" inputmode="numeric" value="${esc(c.numero)}" placeholder="213796087902"></div>
          <div><label style="margin-top:28px;display:flex;gap:6px;align-items:center"><input type="checkbox" id="wafl" ${c.flottant ? "checked" : ""} style="width:auto"> Bouton rond flottant (sinon : lien de la page Contact seulement)</label></div></div>
        <label>Message prérempli en français (vide = texte standard ; <code>{app}</code> = nom de l'application)</label><input id="wafr" value="${esc(c.msg.fr)}" placeholder="${esc(ph.fr)}">
        <label>Message en anglais</label><input id="waen" dir="ltr" value="${esc(c.msg.en)}" placeholder="${esc(ph.en)}">
        <label>Message en arabe</label><input id="waar" dir="rtl" value="${esc(c.msg.ar)}" placeholder="${esc(ph.ar)}">
        <div class="row" style="margin-top:10px"><button class="p" data-act="wasave">Enregistrer</button><span class="muted" id="wast"></span>${c.numero ? `<a href="https://wa.me/${esc(c.numero)}" target="_blank" rel="noopener">Tester le lien</a>` : ""}</div></div>
      <h2>Clics des 30 derniers jours : ${k.total}</h2>${Object.keys(k.apps).length ? `<table><tr><th>Page / application</th><th>Clics</th></tr>${Object.entries(k.apps).map(([a, n]) => `<tr><td>${esc(a)}</td><td>${n}</td></tr>`).join("")}</table>` : `<p class="muted">Aucun clic pour l'instant.</p>`}`;
  }
  // ---------- thème saisonnier de la vitrine ----------
  const SAISONS = [["hiver", "Fin d'année : neige, guirlande", "15 → 30 déc."], ["nouvelan", "Nouvel an : neige, guirlande, étincelles", "31 déc. → 2 janv."], ["yennayer", "Yennayer : nouvel an amazigh", "11 → 13 janv."], ["ramadan", "Ramadan : croissant, lumières dorées", "tout le mois de Ramadan"], ["fitr", "Aïd el-Fitr", "1er → 3 Chawwal"], ["adha", "Aïd el-Adha", "9 → 13 Dhou al-Hijja"], ["hegire", "Nouvel an de l'Hégire", "1er → 2 Mouharram"], ["achoura", "Achoura", "9 → 10 Mouharram"], ["mawlid", "Mawlid Ennabaoui", "11 → 12 Rabi' al-awwal"], ["nov1", "1er Novembre", "31 oct. → 1er nov."], ["juil5", "5 Juillet (Indépendance)", "4 → 5 juil."]];
  async function saisonCharger() { const r = await api("saison_get"); if (r.ok) { sai = r.conf; if (tab === "saison" && !saisie()) draw(); } }
  function vSaison() {
    if (!sai) return `<h1>Saisons</h1><p class="muted">Chargement…</p>`;
    const c = sai, F = c.fetes || {};
    return `<h1>Thème saisonnier de la vitrine</h1><p class="muted">Un décor très discret suit la saison : guirlande de petites lumières sous l'en-tête et autour des captures, neige légère en fin d'année, croissant et étoiles pendant Ramadan et les Aïd, vœux sous l'en-tête en français, anglais et arabe. Les dates grégoriennes sont fixes ; les fêtes islamiques sont calculées automatiquement (calendrier Umm al-Qura), avec un décalage réglable car l'observation de la lune peut différer d'un jour. Les visiteurs qui ont demandé « moins d'animations » ne voient ni neige ni mouvement. Rien n'est ajouté dans les applications.</p>
      <div class="card"><div class="row"><label style="margin:0;display:flex;gap:8px;align-items:center;font-size:1.05rem"><input type="checkbox" id="saact" ${c.actif ? "checked" : ""} style="width:auto"> <b>Thème saisonnier actif</b></label></div>
        <div class="two"><div><label style="display:flex;gap:6px;align-items:center"><input type="checkbox" id="sagl" ${c.guirlande ? "checked" : ""} style="width:auto"> Guirlande et lumières</label></div><div><label style="display:flex;gap:6px;align-items:center"><input type="checkbox" id="sane" ${c.neige ? "checked" : ""} style="width:auto"> Neige (fin d'année)</label></div></div>
        <div class="two"><div><label>Décalage de l'Hégire (jours)</label><select id="sadec">${[-2, -1, 0, 1, 2].map((n) => `<option value="${n}" ${n === c.decalage ? "selected" : ""}>${n === 0 ? "0 (calcul normal)" : n > 0 ? "+" + n + " jour" + (n > 1 ? "s" : "") + " : fêtes plus tard" : n + " jour" + (n < -1 ? "s" : "") + " : fêtes plus tôt"}</option>`).join("")}</select></div>
          <div><label>Forcer un décor (essai)</label><select id="saforce"><option value="">Automatique (selon la date)</option><option value="off" ${c.force === "off" ? "selected" : ""}>Aucun décor</option>${SAISONS.map(([k, l]) => `<option value="${k}" ${c.force === k ? "selected" : ""}>${esc(l)}</option>`).join("")}</select></div></div>
        <h2 style="margin-top:14px">Fêtes</h2><div style="overflow-x:auto"><table><tr><th>Actif</th><th>Fête</th><th>Règle automatique</th><th>Fenêtre réglée (facultatif)</th></tr>
        ${SAISONS.map(([k, l, r]) => { const o = F[k] || {}; return `<tr><td><input type="checkbox" data-saf="${k}" ${o.actif === false ? "" : "checked"} style="width:auto"></td><td>${esc(l)} <a href="../?decor=${k}" target="_blank" rel="noopener" class="muted" title="Voir l'aperçu sur la vitrine">aperçu</a></td><td class="muted">${esc(r)}</td><td><span dir="ltr"><input type="date" data-sadu="${k}" value="${esc(o.du || "")}" style="max-width:150px"> → <input type="date" data-saau="${k}" value="${esc(o.au || "")}" style="max-width:150px"></span></td></tr>`; }).join("")}</table></div>
        <p class="muted">« Fenêtre réglée » : pour corriger une année précise (par exemple le premier jour d'un Aïd selon l'annonce officielle). Elle remplace le calcul tant que sa date de fin n'est pas passée ; ensuite le calcul automatique reprend, sans rien à refaire.</p>
        <div class="row" style="margin-top:10px"><button class="p" data-act="sasave">Enregistrer</button><a href="../" target="_blank" rel="noopener">Ouvrir la vitrine</a><span class="muted" id="sast"></span></div></div>`;
  }
  // ---------- sécurité : double authentification et journal ----------
  async function secuCharger() { const r = await api("secu_get"); if (r.ok) { secu = r; if (tab === "secu" && !saisie()) draw(); } }
  const JR = { connexion: "Connexion", mot_de_passe_ok: "Mot de passe validé", echec_mot_de_passe: "Échec du mot de passe", echec_code_2fa: "Échec du code 2FA", logout: "Déconnexion", totp_init: "2FA : préparation", totp_active: "2FA activée", totp_active_echec: "2FA : activation échouée", totp_off: "2FA désactivée", totp_off_echec: "2FA : désactivation refusée", totp_recup: "Nouveaux codes de secours", totp_recup_echec: "Codes de secours refusés", cle_enregistree: "Clé d'application enregistrée", cle_retiree: "Clé d'application retirée", actualiser: "Lecture des clients", lic_save: "Licence enregistrée", lic_delete: "Licence supprimée", doc_link: "Lien de document créé", bk_run: "Sauvegarde lancée", bk_restore: "Restauration", bk_delete: "Sauvegarde supprimée", bk_download: "Sauvegarde téléchargée", bk_save: "Réglages de sauvegarde", soc_compte: "Compte Telegram", soc_reseau: "Compte réseau social", post_publish: "Publication", pack_envoyer: "Pack envoyé", envoyer: "E-mail envoyé", devis_envoyer: "Devis envoyé", devis_delete: "Devis supprimé", form_save: "Réglages des formulaires", prospect_delete: "Prospect supprimé", prospect_bulk: "Nettoyage des prospects", prospect_delete_groupe: "Prospects supprimés (groupe)", prospect_archive: "Prospects archivés (groupe)", sv_conf: "Programmateur des sauvegardes", sv_run: "Sauvegarde manuelle (application)", sv_lien: "Téléchargement de sauvegarde", sv_restore: "Restauration demandée", sv_restore_ok: "Restauration réussie", sv_restore_echec: "Restauration refusée", sauvegarde_auto: "Sauvegarde automatique", sauvegarde_auto_echec: "Sauvegarde automatique en échec" };
  function vSecu() {
    if (!secu) return `<h1>Sécurité</h1><p class="muted">Chargement…</p>`;
    const t = secu.totp, s = secuSetup, c = secuCodes;
    const bloc = c ? `<div class="card" style="border-color:var(--warn)"><b>Codes de secours : notez-les maintenant</b><p class="muted">Chacun sert une seule fois si vous perdez votre téléphone. Ils ne seront plus jamais affichés.</p><div class="row" style="flex-wrap:wrap;font-family:monospace;font-size:1.05rem;gap:6px 18px" dir="ltr">${c.map((x) => `<span>${esc(x)}</span>`).join("")}</div><div class="row" style="margin-top:8px"><button class="p" data-act="secdone">J'ai noté ces codes</button></div></div>`
      : s ? `<div class="card"><b>Activer la double authentification</b><ol><li>Installez une application d'authentification (Google Authenticator, Microsoft Authenticator, Aegis, 2FAS…).</li><li>Scannez ce code, ou saisissez la clé à la main.</li><li>Entrez le code à 6 chiffres affiché pour confirmer.</li></ol>
        <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center"><div style="width:180px;background:#fff;padding:8px;border-radius:8px">${qrSvg(s.uri)}</div><div><div class="muted">Clé (saisie manuelle)</div><div dir="ltr" style="font-family:monospace;word-break:break-all">${esc(s.secret)}</div></div></div>
        <label style="margin-top:10px">Code à 6 chiffres</label><input id="sccode" inputmode="numeric" dir="ltr" maxlength="6" style="max-width:160px"><div class="row" style="margin-top:8px"><button class="p" data-act="secactive">Vérifier et activer</button><button data-act="seccancel">Annuler</button></div></div>`
      : t.actif ? `<div class="card"><b>Double authentification</b> <span class="pill ok">Activée</span><p class="muted">Codes de secours restants : ${t.recup}. Si vous perdez le téléphone ET les codes : supprimez le fichier <span dir="ltr">_data/totp.json</span> de l'hébergement (gestionnaire de fichiers) pour revenir au mot de passe seul.</p>
        <label>Code actuel (pour modifier)</label><input id="sccode" inputmode="numeric" dir="ltr" maxlength="9" style="max-width:160px"><div class="row" style="margin-top:8px"><button data-act="secnew">Nouveaux codes de secours</button><button data-act="secoff">Désactiver</button></div></div>`
      : `<div class="card"><b>Double authentification</b> <span class="pill warn">Désactivée</span><p class="muted">Le mot de passe seul protège toutes vos applications. Activez un second facteur avant d'ajouter d'autres actions à la console.</p><div class="row"><button class="p" data-act="secinit">Activer</button></div></div>`;
    const L = secu.journal;
    return `<h1>Sécurité</h1>${bloc}<h2 style="margin-top:20px">Journal des actions <span class="muted" style="font-weight:400">(300 dernières ; l'adresse IP reste dans le dossier privé de l'hébergement)</span></h2>
      ${L.length ? `<div style="overflow-x:auto"><table><tr><th>Date</th><th>Action</th><th>Détail</th><th>Adresse</th></tr>${L.map((x) => `<tr><td>${esc(new Date(x.d).toLocaleString("fr-FR"))}</td><td>${esc(JR[x.act] || (/^app_/.test(x.act) ? "Action application : " + x.act.slice(4).replace("_echec", " (échec)") : x.act))}</td><td>${esc(x.det || x.app || "")}</td><td dir="ltr">${esc(x.ip || "")}</td></tr>`).join("")}</table></div>` : `<p class="muted">Aucune action enregistrée pour l'instant.</p>`}`;
  }
  // ---------- console centrale : clients et licences lus dans chaque application (lecture seule) ----------
  const saisie = () => /^(INPUT|TEXTAREA|SELECT)$/.test((document.activeElement || {}).tagName || "") || !!appsCle;   // jamais de redessin pendant une saisie
  async function appsCharger(refresh) { const r = await api("apps_get", { refresh: refresh || "" }); if (r.ok) { apps = r; if (tab === "licences" && !saisie()) draw(); } return r; }
  const APS_ERR = { non_configure: "Non connectée", refuse: "Clé refusée", injoignable: "Injoignable", absent: "API absente", format: "Réponse invalide", curl: "Serveur sans cURL" };
  const APS_ST = { actif: ["Actif", "ok"], essai: ["Évaluation", "warn"], grace: ["Grâce", "warn"], lecture_seule: ["Lecture seule", "warn"], suspendu: ["Suspendu", "ko"], expire: ["Expiré", "ko"], archive: ["Archivé", ""], inconnu: ["?", ""] };
  const idem = () => [...crypto.getRandomValues(new Uint8Array(12))].map((x) => x.toString(16).padStart(2, "0")).join("");
  function actionsClient(c) {
    const b = (a, t) => `<button data-act="apact" data-t="${a}" data-app="${esc(c.app)}" data-id="${esc(c.id)}" style="padding:2px 8px">${t}</button> `;
    if (["archive"].includes(c.statut)) return "";
    return b("prolonger", "Prolonger") + (c.statut === "suspendu" ? b("reactiver", "Réactiver") : b("suspendre", "Suspendre")) + (c.type === "essai" ? b("convertir", "Convertir") : "");
  }
  async function appsAgir(app, d, resume) {
    if (!secu) await secuCharger();
    if (!secu || !secu.totp.actif) return toast("Activez d'abord la double authentification (onglet Sécurité)");
    if (!confirm(resume + "\n\nL'action sera inscrite au journal. Continuer ?")) return;
    const r = await api("apps_action", Object.assign({ app, idem: idem() }, d));
    if (r.ok) { if (r.etat) apps.etat = Object.assign(apps.etat, r.etat); if (r.prospects) prospects = r.prospects; toast("Fait : " + resume); draw(); secuCharger(); }
    else toast(({ valeurs: "Valeurs refusées", "2fa": "Double authentification requise", client: "Client inconnu", deja_payant: "Déjà une licence payante", refuse: "Clé refusée par l'application", absent: "L'application n'a pas encore cette action", injoignable: "Application injoignable" })[r.err] || "Refusé : " + (r.err || "?"));
  }
  function vApps() {
    if (!apps) return `<div class="card"><b>Applications connectées</b><p class="muted">Chargement…</p></div>`;
    const ids = Object.keys(apps.apps), tous = [];
    ids.forEach((id) => { const e = apps.etat[id]; if (e && e.ok) e.clients.forEach((c) => tous.push(Object.assign({ app: id }, c))); });
    const L = tous.filter((c) => (!appsF.app || c.app === appsF.app) && (!appsF.etat || c.statut === appsF.etat)).sort((a, b) => (a.fin || "9999").localeCompare(b.fin || "9999"));
    const soloTot = ids.reduce((t, id) => { const e = apps.etat[id]; return e && e.ok && e.solo ? (t || 0) + e.solo.comptes : t; }, null);
    const n = (f) => tous.filter(f).length, k = (v, l) => `<div class="kpi" style="cursor:default"><b>${v}</b>${l}</div>`;
    const cartes = `<table style="width:100%"><tr><th>Application</th><th>État</th><th>Version</th><th>Clients</th><th>Lu à</th><th></th></tr>${ids.map((id) => { const e = apps.etat[id] || {}, ok = e.ok,
      p = ok ? `<span class="pill ok">Connectée</span>` : `<span class="pill ${e.conf ? "ko" : ""}">${esc(APS_ERR[e.err] || e.err || "?")}</span>`;
      const ligne = `<tr><td><b>${esc(apps.apps[id])}</b></td><td>${p}</td><td>${ok ? esc(e.version || "?") : "—"}</td><td>${ok ? e.clients.length : "—"}${ok && e.solo ? `<div class="muted" title="Comptes personnels, hors clients">Solo : ${e.solo.comptes} compte(s)${e.solo.actifs_30_jours !== null ? " · " + e.solo.actifs_30_jours + " actif(s) en 30 j" : ""}${e.solo.plafond ? " · plafond " + e.solo.plafond : ""}</div>` : ""}</td><td>${ok ? esc(new Date(e.maj * 1000).toLocaleTimeString("fr-FR", { hour: "2-digit", minute: "2-digit" })) : "—"}</td>
        <td style="white-space:nowrap">${ok ? `<button data-act="apeval" data-id="${id}" style="padding:2px 8px">+ Évaluation</button> ` : ""}${e.conf ? `<button data-act="apref" data-id="${id}" style="padding:2px 8px" title="Actualiser">↻</button> ` : ""}<button data-act="apcle" data-id="${id}" style="padding:2px 8px">${e.conf ? "Clé" : "Connecter"}</button></td></tr>`;
      const cle = appsCle === id ? `<tr><td colspan="6"><label>Clé secrète de l'API d'administration de ${esc(apps.apps[id])}</label><input id="apkey" type="password" autocomplete="off" dir="ltr" placeholder="${e.conf ? "Une clé est enregistrée : saisir pour la remplacer" : "Coller la clé (32 caractères ou plus)"}">
          <div class="muted" style="margin:4px 0">Adresse lue : <span dir="ltr">https://${esc(id)}.jawladev.com/jawla-admin/v1/clients</span>. La clé est chiffrée ; elle n'est jamais réaffichée.</div>
          <div class="row"><button class="p" data-act="apcleok" data-id="${id}">Enregistrer</button>${e.conf ? `<button data-act="apclerm" data-id="${id}">Retirer la clé</button>` : ""}<button data-act="apcle" data-id="">Fermer</button></div></td></tr>` : "";
      return ligne + cle; }).join("")}</table>`;
    return `<h1>Clients & licences</h1><h2>Applications connectées <span class="muted" style="font-weight:400">(lecture seule : l'application reste la source de vérité)</span></h2>
      <div class="kpis">${k(n((c) => c.statut === "actif"), "Actifs")}${k(n((c) => c.statut === "essai"), "En évaluation")}${k(n((c) => { const r = jRest(c.fin); return ["actif", "essai"].includes(c.statut) && r !== null && r >= 0 && r <= 30; }), "Se terminent (30 j)")}${k(n((c) => ["expire", "suspendu", "lecture_seule", "grace"].includes(c.statut)), "Expirés / suspendus")}${soloTot !== null ? k(soloTot, "Comptes Solo") : ""}</div>
      <div style="overflow-x:auto;margin-bottom:12px">${cartes}</div>
      <div class="row" style="margin-bottom:8px"><select id="apfa" style="width:auto"><option value="">Toutes les applications</option>${ids.filter((i) => apps.etat[i] && apps.etat[i].ok).map((i) => `<option value="${i}" ${appsF.app === i ? "selected" : ""}>${esc(apps.apps[i])}</option>`).join("")}</select>
        <select id="apfe" style="width:auto"><option value="">Tous les états</option>${Object.entries(APS_ST).filter(([x]) => x !== "inconnu").map(([x, v]) => `<option value="${x}" ${appsF.etat === x ? "selected" : ""}>${v[0]}</option>`).join("")}</select><button data-act="apref" data-id="all">Tout actualiser</button></div>
      ${L.length ? `<div style="overflow-x:auto"><table><tr><th>Application</th><th>Client</th><th>Type</th><th>Statut</th><th>Fin</th><th>Utilisateurs</th><th>Actions</th></tr>${L.map((c) => { const r = jRest(c.fin), st = APS_ST[c.statut] || APS_ST.inconnu; return `<tr><td>${esc(apps.apps[c.app])}</td><td><b>${esc(c.nom)}</b>${c.email ? `<div class="muted">${esc(c.email)}</div>` : ""}</td><td>${esc(c.type)}</td><td><span class="pill ${st[1]}">${st[0]}</span></td><td>${c.fin ? esc(c.fin) + (r === null ? "" : `<div class="muted">${r < 0 ? "il y a " + -r + " j" : "dans " + r + " j"}</div>`) : "—"}</td><td>${c.utilisateurs === null ? "—" : c.utilisateurs + (c.limite ? " / " + c.limite : "")}</td><td style="white-space:nowrap">${actionsClient(c)}<button data-act="paycl" data-app="${esc(c.app)}" data-id="${esc(c.id)}" style="padding:2px 8px">💳</button>${(() => { const pr = prospects.find((x) => x.email && c.email && x.email.toLowerCase() === c.email.toLowerCase()); return pr ? ` <a href="#" data-opp="${esc(pr.id)}" title="Voir la fiche prospect">fiche</a>` : ""; })()}</td></tr>`; }).join("")}</table></div>`
        : `<p class="muted">${tous.length ? "Aucun client pour ce filtre." : "Aucune application connectée pour l'instant : cliquez sur « Connecter » sur une carte, une fois l'API d'administration publiée par l'application."}</p>`}
      <h2 style="margin-top:22px">Cahier commercial <span class="muted" style="font-weight:400">(notes tenues à la main : évaluations accordées, montants, renouvellements)</span></h2>`;
  }
  async function comCharger() { const r = await api("com_get"); if (r.ok) { com = r; if (["commercial", "devis", "licences"].includes(tab) && !saisie()) draw(); } }
  const DA = (n) => Number(n || 0).toLocaleString("fr-FR", { maximumFractionDigits: 2 }) + " DA";
  const SDV = { brouillon: ["", "Brouillon"], envoye: ["warn", "Envoyé"], accepte: ["ok", "Accepté"], refuse: ["ko", "Refusé"] };
  const nouveauDevis = (pro) => ({ id: "", pid: pro ? pro.id : "", client: pro ? pro.nom || "" : "", societe: pro ? pro.societe || "" : "", email: pro ? pro.email || "" : "", prod: pro ? pro.app || "" : "", langue: pro && pro.lang ? pro.lang : "fr", validite: 30, remise: 0, tva: 0, notes: "", lignes: [{ d: "", q: 1, pu: 0 }] });
  function dvTotal(x) { const ht = x.lignes.reduce((a, l) => a + (+l.q || 0) * (+l.pu || 0), 0), net = ht * (1 - Math.min(100, Math.max(0, +x.remise || 0)) / 100); return { ht, net, ttc: net * (1 + Math.min(100, Math.max(0, +x.tva || 0)) / 100) }; }
  function dvLire() {
    if (!dvEd || !$("#dvclient")) return;
    Object.assign(dvEd, { client: $("#dvclient").value, societe: $("#dvsoc").value, email: $("#dvmail").value, prod: $("#dvprod").value, langue: $("#dvlang").value, validite: +$("#dvval").value || 30, remise: +$("#dvrem").value || 0, tva: +$("#dvtva").value || 0, notes: $("#dvnotes").value });
    dvEd.lignes = [...document.querySelectorAll("[data-dvl]")].map((e) => e.dataset.dvl).filter((v, i, a) => a.indexOf(v) === i).map((i) => ({ d: $('[data-dvd="' + i + '"]').value, q: +$('[data-dvq="' + i + '"]').value || 0, pu: +$('[data-dvp="' + i + '"]').value || 0 }));
  }
  function vDevis() {
    if (!com) return `<h1>Devis</h1><p class="muted">Chargement…</p>`;
    const S = com.societe;
    const soc = `<details class="card"><summary style="cursor:pointer"><b>Mon entreprise et mes offres</b> <span class="muted">(en-tête des devis)</span></summary><div class="two">${[["nom", "Nom"], ["adresse", "Adresse"], ["ville", "Ville"], ["nif", "NIF"], ["rc", "RC / NIS"], ["email", "E-mail"], ["tel", "Téléphone (facultatif)"]].map(([k, l]) => `<div><label>${l}</label><input data-soc="${k}" value="${esc(S[k] || "")}"></div>`).join("")}</div>
      <label>Offres (prix à renseigner par vos soins : aucune valeur n'est inventée)</label><div id="offres">${com.offres.concat([{ nom: "", prod: "", prix: 0 }]).map((o, i) => `<div class="row" style="flex-wrap:nowrap;margin-bottom:4px"><input data-of="${i}:nom" value="${esc(o.nom)}" placeholder="Nom de l'offre (ex. Siraj — abonnement annuel)"><select data-of="${i}:prod" style="width:130px"><option value=""></option>${Object.keys(NOMP).map((k) => `<option value="${k}" ${o.prod === k ? "selected" : ""}>${NOMP[k]}</option>`).join("")}</select><input type="number" min="0" data-of="${i}:prix" value="${o.prix || ""}" placeholder="Prix DA" style="width:130px"></div>`).join("")}</div>
      <button class="p" data-act="socsave" style="margin-top:6px">Enregistrer</button></details>`;
    if (dvEd) { const t = dvTotal(dvEd); return `<h1>${dvEd.id ? "Modifier le devis" : "Nouveau devis"}</h1>${soc}<div class="card"><div class="two"><div><label>Client</label><input id="dvclient" value="${esc(dvEd.client)}"></div><div><label>Société du client</label><input id="dvsoc" value="${esc(dvEd.societe)}"></div><div><label>E-mail du client</label><input id="dvmail" type="email" value="${esc(dvEd.email)}" dir="ltr"></div>
      <div><label>Produit</label><select id="dvprod"><option value=""></option>${Object.keys(NOMP).map((k) => `<option value="${k}" ${dvEd.prod === k ? "selected" : ""}>${NOMP[k]}</option>`).join("")}</select></div><div><label>Langue du devis</label><select id="dvlang">${Object.entries(LANGS).map(([k, v]) => `<option value="${k}" ${dvEd.langue === k ? "selected" : ""}>${v}</option>`).join("")}</select></div><div><label>Validité (jours)</label><input id="dvval" type="number" min="1" value="${dvEd.validite}"></div></div>
      <label>Lignes</label>${dvEd.lignes.map((l, i) => `<div class="row" style="flex-wrap:nowrap;margin-bottom:4px"><input data-dvl="${i}" data-dvd="${i}" value="${esc(l.d)}" placeholder="Désignation"><input data-dvq="${i}" type="number" step="any" value="${l.q}" style="width:80px" title="Quantité"><input data-dvp="${i}" type="number" step="any" value="${l.pu}" style="width:130px" title="Prix unitaire DA"><button class="d" data-act="dvrm" data-i="${i}">✕</button></div>`).join("")}
      <div class="row"><button data-act="dvadd">+ Ligne</button>${com.offres.length ? `<select id="dvoffre" style="width:240px"><option value="">+ Ajouter une offre…</option>${com.offres.map((o, i) => `<option value="${i}">${esc(o.nom)} (${DA(o.prix)})</option>`).join("")}</select>` : ""}</div>
      <div class="two" style="margin-top:8px"><div><label>Remise %</label><input id="dvrem" type="number" min="0" max="100" value="${dvEd.remise}"></div><div><label>TVA % (0 = sans TVA)</label><input id="dvtva" type="number" min="0" max="100" value="${dvEd.tva}"></div></div>
      <p style="margin:10px 0"><b>Total : ${DA(t.ttc)}</b> <span class="muted">(HT ${DA(t.ht)}${dvEd.remise ? ", après remise " + DA(t.net) : ""})</span></p><label>Conditions / notes</label><textarea id="dvnotes">${esc(dvEd.notes)}</textarea>
      <div class="row" style="margin-top:8px"><button class="p" data-act="dvsave">Enregistrer</button><button data-act="dvsend">Enregistrer et envoyer au client</button><button data-act="dvcancel">Fermer</button></div></div>`; }
    const L = com.devis;
    return `<h1>Devis</h1>${soc}<div class="row" style="margin:10px 0"><button class="p" data-act="dvnew">+ Nouveau devis</button><span class="muted">${L.filter((x) => x.statut === "accepte").length} accepté(s) · ${L.filter((x) => x.statut === "envoye").length} en attente</span></div>
      <table><tr><th>N°</th><th>Client</th><th>Produit</th><th>Total</th><th>Statut</th><th></th></tr>${L.map((x) => `<tr><td><b>${esc(x.num)}</b><div class="muted">${esc(String(x.cree).slice(0, 10))}</div></td><td>${esc(x.client)}<div class="muted">${esc(x.email)}</div></td><td>${esc(NOMP[x.prod] || x.prod)}</td><td>${DA(x.total.ttc)}</td><td>${pill(...(SDV[x.statut] || ["", x.statut]))}${x.vu ? '<div class="muted">consulté</div>' : ""}</td>
        <td><button data-act="dvedit" data-id="${x.id}">Modifier</button> ${x.statut !== "brouillon" ? `<a class="btn" href="${esc(x.lien)}" target="_blank" rel="noopener">Voir</a> ` : ""}${x.email ? `<button data-act="dvsend2" data-id="${x.id}">${x.statut === "brouillon" ? "Envoyer" : "Renvoyer"}</button> ` : ""}<select data-dvs="${x.id}" style="width:105px">${Object.entries(SDV).map(([k, v]) => `<option value="${k}" ${x.statut === k ? "selected" : ""}>${v[1]}</option>`).join("")}</select> <button class="d" data-act="dvdel" data-id="${x.id}">✕</button></td></tr>`).join("") || `<tr><td colspan="6" class="muted">Aucun devis.</td></tr>`}</table>`;
  }
  const jRest = (iso) => (iso ? Math.round((Date.parse(iso) - Date.parse(new Date().toISOString().slice(0, 10))) / 864e5) : null);
  function vLicences() {
    if (!com) return `<h1>Clients & licences</h1><p class="muted">Chargement…</p>`;
    const L = com.licences.slice().sort((a, b) => (a.fin || "9999").localeCompare(b.fin || "9999")), act = L.filter((x) => x.statut === "actif");
    const exp30 = act.filter((x) => { const r = jRest(x.fin); return r !== null && r >= 0 && r <= 30; }).length, expires = act.filter((x) => { const r = jRest(x.fin); return r !== null && r < 0; }).length;
    const mens = act.reduce((a, x) => a + (x.type === "mensuel" ? x.montant : x.type === "annuel" ? x.montant / 12 : 0), 0);
    const kpi = (v, l) => `<div class="kpi" style="cursor:default"><b>${v}</b>${l}</div>`;
    const ed = lcEd ? `<div class="card"><b>${lcEd.id ? "Modifier" : "Nouveau client / licence"}</b><div class="two"><div><label>Client</label><input id="lcclient" value="${esc(lcEd.client)}"></div><div><label>E-mail</label><input id="lcmail" type="email" dir="ltr" value="${esc(lcEd.email)}"></div>
      <div><label>Produit</label><select id="lcprod">${Object.keys(NOMP).map((k) => `<option value="${k}" ${lcEd.prod === k ? "selected" : ""}>${NOMP[k]}</option>`).join("")}</select></div><div><label>Type</label><select id="lctype">${["essai", "mensuel", "annuel", "gratuit", "autre"].map((k) => `<option value="${k}" ${lcEd.type === k ? "selected" : ""}>${k === "essai" ? "essai (évaluation)" : k}</option>`).join("")}</select></div>
      <div><label>Début</label><input id="lcdebut" type="date" value="${esc(lcEd.debut)}"></div><div><label>Fin</label><input id="lcfin" type="date" value="${esc(lcEd.fin)}"></div><div><label>Montant (DA)</label><input id="lcmont" type="number" min="0" value="${lcEd.montant || ""}"></div>
      <div><label>Langue du rappel</label><select id="lclang">${Object.entries(LANGS).map(([k, v]) => `<option value="${k}" ${lcEd.langue === k ? "selected" : ""}>${v}</option>`).join("")}</select></div></div>
      <label style="display:flex;gap:6px;align-items:center"><input id="lcrap" type="checkbox" ${lcEd.rappel ? "checked" : ""} style="width:auto"> Prévenir le client par e-mail 7 jours avant la fin</label><label>Notes</label><textarea id="lcnotes" style="min-height:60px">${esc(lcEd.notes)}</textarea>
      <div class="row" style="margin-top:8px"><button class="p" data-act="lcsave">Enregistrer</button><button data-act="lccancel">Fermer</button></div></div>` : "";
    return `${vApps()}<div class="kpis">${kpi(act.length, "Actifs")}${kpi(exp30, "Se terminent (30 j)")}${kpi(expires, "Expirés")}${kpi(DA(Math.round(mens)), "Revenu mensuel estimé")}</div><div class="row" style="margin-bottom:10px"><button class="p" data-act="lcnew">+ Client / licence</button></div>${ed}
      <table><tr><th>Client</th><th>Produit</th><th>Type</th><th>Fin</th><th>Montant</th><th>Statut</th><th></th></tr>${L.map((x) => { const r = jRest(x.fin), c = x.statut !== "actif" ? "" : r === null ? "" : r < 0 ? "ko" : r <= 14 ? "warn" : "ok"; return `<tr><td><b>${esc(x.client)}</b><div class="muted">${esc(x.email)}</div></td><td>${esc(NOMP[x.prod] || x.prod)}</td><td>${esc(x.type)}</td><td>${esc(x.fin || "—")} ${r !== null && x.statut === "actif" ? pill(c, r < 0 ? "expiré" : r + " j") : ""}</td><td>${x.montant ? DA(x.montant) : "—"}</td><td>${esc(x.statut)}${x.rappel_envoye ? '<div class="muted">rappel envoyé</div>' : ""}</td><td><button data-act="lcedit" data-id="${x.id}">Modifier</button> <button class="d" data-act="lcdel" data-id="${x.id}">✕</button></td></tr>`; }).join("") || `<tr><td colspan="7" class="muted">Aucun client enregistré.</td></tr>`}</table>`;
  }
  function vVisites() {
    if (!com) return "";
    const v = com.visites, pages = Object.entries(v.pages).sort((a, b) => (b[1].n30 || 0) - (a[1].n30 || 0)), tot7 = pages.reduce((a, [, x]) => a + (x.n7 || 0), 0), tot30 = pages.reduce((a, [, x]) => a + (x.n30 || 0), 0);
    const jours = []; for (let i = 13; i >= 0; i--) { const d = new Date(Date.now() - i * 864e5).toISOString().slice(0, 10); jours.push([d, v.jours[d] || 0]); }
    const mx = Math.max(1, ...jours.map((j) => j[1]));
    return `<h2>Visites de la vitrine</h2><div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,380px),1fr))"><section class="card"><b>${tot7}</b> visites sur 7 jours · <b>${tot30}</b> sur 30 jours<div style="display:flex;gap:3px;align-items:flex-end;height:60px;margin-top:10px">${jours.map(([d, n]) => `<i title="${d} : ${n}" style="flex:1;background:var(--accent);height:${Math.max(3, Math.round((n / mx) * 60))}px;border-radius:3px 3px 0 0;opacity:${n ? 1 : .25}"></i>`).join("")}</div><p class="muted" style="margin:6px 0 0">Compteur sans cookie ni adresse IP, qui respecte « ne pas me suivre ».</p></section>
      <section class="card"><table style="border:0"><tr><th>Page</th><th>7 j</th><th>30 j</th></tr>${pages.slice(0, 10).map(([k, x]) => `<tr><td>${esc(NOMP[k] || k)}</td><td>${x.n7 || 0}</td><td>${x.n30 || 0}</td></tr>`).join("") || "<tr><td colspan='3' class='muted'>Pas encore de visite.</td></tr>"}</table><p class="muted" style="margin:6px 0 0">Origines : ${Object.entries(v.sources).map(([k, n]) => esc(k) + " " + n).join(" · ") || "—"}</p></section></div>`;
  }
  function vPack(id) {
    const c = seqcat[id] || { docs: {} }, nom = NOMP[id];
    const docs = LANGS ? Object.keys(LANGS).map((l) => `${l.toUpperCase()} : ${(c.docs[l] || []).length ? c.docs[l].map((f) => esc(f)).join(", ") : "—"}`).join("<br>") : "";
    const cibles = prospects.filter((p) => !p.archive && p.email);
    return `<section class="card"><div class="row"><b style="font-size:1.05rem">Pack ${nom}</b>${c.gratuit ? pill("ok", "Gratuit") : ""}</div>
      <p class="muted" style="margin:6px 0">Contenu : présentation, vidéo (FR / EN / AR), lien d'essai${id === "sijil" ? " (demo / demo)" : id === "darsy" ? " (compte gratuit)" : " (accès sur demande)"}.</p>
      <p class="muted" style="margin:0 0 8px;font-size:.82rem">Documents :<br>${docs}</p>
      <div class="row"><span class="muted">Aperçu :</span>${["fr", "en", "ar"].map((l) => `<button data-act="apercu" data-prod="${id}" data-lang="${l}" data-type="pack">${l.toUpperCase()}</button>`).join("")}<span class="muted">Relances :</span>${["r1", "r2", "r3"].map((t) => `<button data-act="apercu" data-prod="${id}" data-lang="fr" data-type="${t}">${t.slice(1)}</button>`).join("")}</div>
      <div class="row" style="margin-top:8px;flex-wrap:nowrap"><select data-pkp="${id}"><option value="">Envoyer à un prospect…</option>${cibles.map((p) => `<option value="${esc(p.id)}">${esc(p.nom || p.email)}${p.app ? " · " + esc(p.app) : ""}</option>`).join("")}</select><select data-pkl="${id}" style="width:110px">${Object.entries(LANGS).map(([k, v]) => `<option value="${k}">${v}</option>`).join("")}</select><button class="p" data-act="packsend" data-prod="${id}">Envoyer</button></div></section>`;
  }
  function vSeq() {
    if (!seqconf) return `<p class="muted">Chargement…</p>`;
    const rows = PRODS.map((id) => { const c = seqconf[id]; return `<tr><td><b>${NOMP[id]}</b></td><td><input type="checkbox" data-sq="${id}:actif" ${c.actif ? "checked" : ""} style="width:auto"></td><td><input type="checkbox" data-sq="${id}:pack_auto" ${c.pack_auto ? "checked" : ""} style="width:auto"></td>${[0, 1, 2].map((i) => `<td><input type="number" min="1" max="60" data-sq="${id}:d${i}" value="${c.delais[i]}" style="width:70px"></td>`).join("")}</tr>`; }).join("");
    return `<div class="card"><p style="margin:0 0 8px">Quand quelqu'un demande une démo ou des informations sur une application (Siraj, Sijil, Mahd, Boutika, Pompa, Horeca, Jana, Darsy+) : le <b>pack</b> part tout de suite (si activé), puis trois <b>relances</b> aux jours choisis ; la première (3 jours par défaut) propose l'<b>évaluation gratuite</b> des applications payantes. Elles s'arrêtent seules si le prospect devient client, devis ou perdu, est archivé, a répondu à un e-mail envoyé depuis le panneau, ou a demandé « STOP ».</p>
      <table><tr><th>Produit</th><th>Relances</th><th>Pack immédiat</th><th>1ʳᵉ (jour)</th><th>2ᵉ (jour)</th><th>3ᵉ (jour)</th></tr>${rows}</table>
      <div class="row" style="margin-top:8px"><button class="p" data-act="sqsave">Enregistrer</button></div>
      <p class="muted" style="margin:10px 0 4px">Pour que les relances partent, ajoutez dans cPanel → Tâches cron une tâche <b>quotidienne</b> (ex. 9 h) avec :</p>
      <div class="row" style="flex-wrap:nowrap"><input readonly value="curl -s &quot;${esc(seqcron)}&quot; > /dev/null" dir="ltr"><button data-copy="curl -s &quot;${esc(seqcron)}&quot; > /dev/null">Copier</button></div></div>`;
  }
  function qrSvg(texte) { try { const q = qrcode(0, "M"); q.addData(texte); q.make(); return q.createSvgTag({ cellSize: 4, margin: 0, scalable: true }); } catch (e) { return ""; } }
  function qrTelecharge(url, fmt) {
    const q = qrcode(0, "H"); q.addData(url); q.make(); const n = q.getModuleCount(), cell = 20, marge = 4 * cell, px = n * cell + 2 * marge;
    if (fmt === "svg") { let d = ""; for (let r = 0; r < n; r++) for (let c = 0; c < n; c++) if (q.isDark(r, c)) d += "M" + (marge + c * cell) + "," + (marge + r * cell) + "h" + cell + "v" + cell + "h-" + cell + "z"; const svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + px + " " + px + '" width="' + px + '" height="' + px + '"><rect width="100%" height="100%" fill="#fff"/><path d="' + d + '" fill="#000"/></svg>'; const a = document.createElement("a"); a.href = URL.createObjectURL(new Blob([svg], { type: "image/svg+xml" })); a.download = "qr-jawladev.svg"; a.click(); return; }
    const cv = document.createElement("canvas"); cv.width = cv.height = px; const g = cv.getContext("2d"); g.fillStyle = "#fff"; g.fillRect(0, 0, px, px); g.fillStyle = "#000";
    for (let r = 0; r < n; r++) for (let c = 0; c < n; c++) if (q.isDark(r, c)) g.fillRect(marge + c * cell, marge + r * cell, cell, cell);
    cv.toBlob((b) => { const a = document.createElement("a"); a.href = URL.createObjectURL(b); a.download = "qr-jawladev.png"; a.click(); });
  }
  function vLiens() {
    const url = "https://jawladev.com/?s=" + encodeURIComponent(lienSel.canal.toLowerCase().replace(/[^a-z0-9_-]/g, "")) + "#" + lienSel.prod;
    const canaux = ["flyer", "facebook", "instagram", "linkedin", "tiktok", "youtube", "email", "whatsapp", "salon", "carte"];
    return `<div class="card"><p class="muted" style="margin:0 0 8px">Un lien différent par canal : chaque prospect qui arrive par ce lien est étiqueté avec son origine dans sa fiche et dans l'entonnoir.</p>
      <div class="row" style="flex-wrap:nowrap"><select data-lien="prod" style="width:150px">${["siraj", "sijil", "darsy", "horeca", "boutika", "insaat", "pompa", "mahd", "nadi", "jana", "domino"].map((x) => `<option value="${x}" ${lienSel.prod === x ? "selected" : ""}>${NOMP[x] || x}</option>`).join("")}</select>
      <input data-lien="canal" list="canaux" value="${esc(lienSel.canal)}" placeholder="canal" style="width:170px"><datalist id="canaux">${canaux.map((c) => `<option value="${c}">`).join("")}</datalist>
      <input readonly value="${esc(url)}" dir="ltr" id="lienurl"><button data-copy="${esc(url)}">Copier</button></div>
      <div class="row" style="margin-top:10px;align-items:center"><span id="qrbox" style="display:inline-block;width:132px;height:132px;background:#fff;padding:6px;border-radius:8px;border:1px solid var(--line)">${qrSvg(url)}</span>
        <button data-act="qrpng" data-url="${esc(url)}">Télécharger le QR (PNG)</button><button data-act="qrsvg" data-url="${esc(url)}">QR (SVG)</button><span class="muted">À mettre sur le flyer, la carte de visite, les affiches.</span></div></div>`;
  }
  function modalApercu() {
    if (!apercu) return "";
    return `<div class="modal" data-act="apclose"><div class="mbox"><div class="row"><b>${esc(apercu.sujet)}</b><span class="sp"></span><button data-act="apclose">✕</button></div><iframe sandbox="" srcdoc="${esc(apercu.html)}" style="width:100%;height:70vh;border:1px solid var(--line);border-radius:10px;background:#fff;margin-top:8px"></iframe></div></div>`;
  }

  function vTableau() {
    const ok = SITES.filter((s) => (checks[s.id] || {}).en_ligne).length;
    return `<h1>État des applications</h1><div class="row" style="margin-bottom:12px"><span class="muted">${ok} / ${SITES.length} en ligne</span><button class="p" data-act="all">↻ Tout vérifier</button></div>
      <div class="grid">${SITES.map(carte).join("")}</div>`;
  }
  function carte(s) {
    const c = checks[s.id] || {}, k = c.controles || {}, x = A(s.id), f = s.fiche;
    const etat = c.enCours ? pill("", "Vérification…") : !c.en_ligne ? pill("ko", "Hors ligne / pas déployé") : pill("ok", "En ligne");
    const fiche = !f ? "" : P.upcoming.some((u) => u.id === s.id) ? pill("warn", "Fiche : en développement") : f.enLigne === false ? pill("warn", "Fiche : grisée") : pill("ok", "Fiche : active");
    const auto = tachesAuto(s);
    return `<section class="card"><div class="row"><b style="font-size:1.05rem">${esc(s.nom)}</b>${etat}${fiche}<span class="sp"></span><button data-act="chk" data-id="${s.id}">↻</button></div>
      <div class="muted">${c.en_ligne ? `<a href="${esc(c.base)}" target="_blank" rel="noopener">${esc(c.base)}</a> · version <b>${esc(k.version || "?")}</b>` : esc(c.base || "")}</div>
      <div class="norms">${NORMES.map(([n, l]) => `<span class="${!c.en_ligne ? "na" : k[n] === false || (n === "version" && !k.version) ? "no" : ""}">${esc(l)}</span>`).join("")}
        <span class="${x.demo ? "" : "no"}"><label style="display:inline;margin:0"><input type="checkbox" data-demo="${s.id}" ${x.demo ? "checked" : ""} style="width:auto"> Démo installée</label></span>
        <span>✉ Boîte e-mail : <a href="mailto:${s.boite}@jawladev.com">${s.boite}@jawladev.com</a> <span class="muted">(à créer chez l'hébergeur si absente)</span></span></div>
      <b class="muted">Tâches</b><ul class="tk">${auto.map((t) => `<li class="auto"><span>⚠ ${esc(t)}</span></li>`).join("")}
        ${x.taches.map((t, i) => `<li class="${t.fait ? "fait" : ""}"><input type="checkbox" data-tk="${s.id}:${i}" ${t.fait ? "checked" : ""} style="width:auto"><span>${esc(t.t)}</span><button data-act="tkdel" data-id="${s.id}:${i}" style="margin-inline-start:auto;padding:0 6px">✕</button></li>`).join("")}</ul>
      <div class="row"><input data-newtk="${s.id}" placeholder="Nouvelle tâche…" style="flex:1"><button data-act="tkadd" data-id="${s.id}">+</button></div></section>`;
  }

  // Documents commerciaux (présentations, manuels) : plus visibles sur les pages publiques, envoyés aux prospects d'ici
  const DOCS = [].concat(...P.apps.map((a) => (a.links || []).map((l) => ({ app: String(T(a.name)).split(" / ")[0], id: a.id, label: l.label ? T(l.label) : (l.type === "deck" ? "Présentation" : "Manuel"), f: String(l.href).split("/").pop() }))));
  // ---------- réglages des formulaires de contact ----------
  function fRow(key, nom, c, isGen) {
    const k = esc(key);
    return `<section class="card"><div class="row"><b>${esc(nom)}</b><span class="sp"></span><label style="margin:0;display:flex;gap:6px;align-items:center"><input type="checkbox" data-fc="${k}:actif" ${c.actif === false ? "" : "checked"} style="width:auto"> Formulaire actif</label></div>
      <div class="two"><div><label>Destinataire${isGen ? "" : " (vide = général)"}</label><input type="email" list="boites" data-fc="${k}:to" value="${esc(c.to || "")}" placeholder="contact@jawladev.com"></div>
      <div><label>Copie à (facultatif)</label><input type="email" data-fc="${k}:cc" value="${esc(c.cc || "")}" placeholder="vous@exemple.com"></div></div>
      <div class="two"><div><label>Début de l'objet</label><input data-fc="${k}:prefix" value="${esc(c.prefix || "")}" placeholder="Contact vitrine"></div>
      <div><label style="margin-top:28px;display:flex;gap:6px;align-items:center"><input type="checkbox" data-fc="${k}:auto" ${c.auto ? "checked" : ""} style="width:auto"> Réponse automatique au visiteur</label></div></div>
      <label>Texte de la réponse automatique (vide = texte standard dans la langue du visiteur ; <code>{nom}</code> = son prénom/nom)</label><textarea data-fc="${k}:auto_txt" style="min-height:70px">${esc(c.auto_txt || "")}</textarea></section>`;
  }
  function vForms() {
    return `<h1>Formulaires de contact</h1><p class="muted">Chaque formulaire de la vitrine (page Contact et bas de chaque fiche) envoie un e-mail au destinataire choisi et crée une fiche dans « Ventes & prospects ». Une application sans réglage utilise le réglage général.</p>
      <datalist id="boites">${["contact"].concat(SITES.filter((s) => s.id !== "vitrine").map((s) => s.id)).map((b) => `<option value="${b}@jawladev.com">`).join("")}</datalist>
      ${fRow("general", "Réglage général", fconf.general || {}, true)}
      ${SITES.filter((s) => s.id !== "vitrine").map((s) => fRow(s.id, s.nom, (fconf.apps || {})[s.id] || {}, false)).join("")}
      <div class="row"><button class="p" data-act="fsave">Enregistrer les formulaires</button><span class="muted" id="fst"></span></div>`;
  }
  function fLire() {
    const out = { general: {}, apps: {} };
    document.querySelectorAll("[data-fc]").forEach((e) => {
      const [k, f] = e.dataset.fc.split(":"), tgt = k === "general" ? out.general : (out.apps[k] = out.apps[k] || {});
      tgt[f] = e.type === "checkbox" ? e.checked : e.value.trim();
    });
    return out;
  }
  // ---------- sauvegardes : code (zip) + base MySQL de chaque site ----------
  async function bkCharger() { const r = await api("bk_get"); if (r.ok) { bk = r; if (tab === "sauv") draw(); } else toast("Sauvegardes indisponibles"); }
  const oct = (n) => (n > 1048576 ? (n / 1048576).toFixed(1) + " Mo" : Math.max(1, Math.round(n / 1024)) + " Ko");
  const dt = (iso) => (iso ? iso.slice(0, 10) + " " + iso.slice(11, 16) : "—");
  const agej = (iso) => (iso ? Math.floor((Date.now() - Date.parse(iso)) / 864e5) : null);
  function bkCarte(id) {
    const x = bk.sites[id], l = bk.liste.filter((b) => b.site === id), occ = bkbusy[id];
    const dern = (t) => l.find((b) => b.type === t), dc = dern("code"), dd = dern("db");
    const etat = (b, nom) => { const a = b ? agej(b.date) : null; return `<span class="pill ${b ? (a > 2 ? "warn" : "ok") : "ko"}">${nom} : ${b ? (a === 0 ? "aujourd'hui" : "il y a " + a + " j") : "jamais"}</span>`; };
    const cand = (bkcand[id] || {}).candidats || [], compte = (bkcand[id] || {}).compte || [];
    return `<section class="card"><div class="row"><b style="font-size:1.05rem">${esc(x.nom)}</b>${etat(dc, "Code")}${x.db.name ? etat(dd, "Base") : ""}</div>
      <label>Dossier du site sur l'hébergement</label>
      <div class="row" style="flex-wrap:nowrap"><input data-bk="${id}:dossier" value="${esc(x.dossier)}" placeholder="/home/…/${id}.jawladev.com" dir="ltr"><button data-act="bkdetect" data-id="${id}">Détecter</button></div>
      ${cand.length ? `<div class="muted">Trouvé : ${cand.map((c) => `<a href="#" data-bkpick="${id}:${esc(c)}" dir="ltr">${esc(c)}</a>`).join(" · ")}</div>` : (bkcand[id] ? `<div class="muted">Aucun dossier évident. Dossiers du compte : ${compte.map((c) => esc(c)).join(", ") || "—"}</div>` : "")}
      <div class="two"><div><label>Base MySQL : serveur</label><input data-bk="${id}:host" value="${esc(x.db.host)}" placeholder="localhost" dir="ltr"></div><div><label>Nom de la base</label><input data-bk="${id}:name" value="${esc(x.db.name)}" dir="ltr"></div>
      <div><label>Utilisateur</label><input data-bk="${id}:user" value="${esc(x.db.user)}" dir="ltr" autocomplete="off"></div><div><label>Mot de passe</label><input type="password" data-bk="${id}:pass" placeholder="${x.db.has_pass ? "•••••• enregistré (chiffré)" : ""}" autocomplete="new-password"></div></div>
      <div class="row" style="margin:6px 0"><button data-act="bkdetectdb" data-id="${id}">Détecter la base du site</button><label style="margin:0;display:flex;gap:6px;align-items:center"><input type="checkbox" data-bk="${id}:fichiers" ${x.fichiers ? "checked" : ""} style="width:auto"> Inclure les fichiers envoyés (audio, images…)</label></div>
      <div class="row"><button class="p" data-act="bkrun" data-id="${id}" data-what="both" ${occ ? "disabled" : ""}>${occ ? "Sauvegarde en cours…" : "Sauvegarder maintenant"}</button><button data-act="bkrun" data-id="${id}" data-what="code" ${occ ? "disabled" : ""}>Code seul</button><button data-act="bkrun" data-id="${id}" data-what="db" ${occ || !x.db.name ? "disabled" : ""}>Base seule</button></div>
      ${l.length ? `<table style="margin-top:8px"><tr><th>Date</th><th>Contenu</th><th>Taille</th><th></th></tr>${l.map((b) => `<tr><td>${dt(b.date)}</td><td>${b.type === "db" ? "Base MySQL" : b.type === "avant" ? "Code (avant restauration)" : "Code"}</td><td>${oct(b.taille)}</td><td><a class="btn" href="../api/admin.php?a=bk_download&nom=${encodeURIComponent(b.nom)}">Télécharger</a> ${b.type !== "db" ? `<button data-act="bkrestore" data-nom="${esc(b.nom)}">Restaurer</button>` : ""} <button class="d" data-act="bkdel" data-nom="${esc(b.nom)}">✕</button></td></tr>`).join("")}</table>` : `<p class="muted">Aucune sauvegarde pour ce site.</p>`}</section>`;
  }
  function vSauv() {
    if (!bk) return `<h1>Sauvegardes</h1><p class="muted">Chargement…</p>`;
    const sv = bk.serveur, ids = Object.keys(bk.sites);
    return `<h1>Sauvegardes</h1>
      <div class="card"><p style="margin:0 0 8px">Chaque sauvegarde contient le <b>code du site (zip)</b> et la <b>base MySQL (fichier .sql.gz)</b>. Avant toute restauration du code, une sauvegarde de sécurité est faite automatiquement.</p>
        <div class="row"><button class="p" data-act="bkall">Tout sauvegarder maintenant</button><button data-act="bksave">Enregistrer les réglages</button><label style="margin:0;display:flex;gap:6px;align-items:center">Garder les <input type="number" min="1" max="60" id="bkkeep" value="${bk.keep}" style="width:70px"> dernières par site</label></div>
        <p class="muted" style="margin:8px 0 0">Stockage : <code dir="ltr">${esc(sv.dossier)}</code> · ${sv.dehors ? "hors du dossier web ✓" : "⚠ dans le dossier web (protégé) : préférez un dossier hors de public_html"} · espace libre ${oct(sv.libre)}${sv.zip && sv.openssl && sv.mysql ? "" : " · ⚠ extension manquante (zip / openssl / pdo_mysql)"}</p></div>
      <div class="card"><b>Sauvegarde automatique</b><p class="muted" style="margin:4px 0 8px">Dans cPanel → Tâches cron, ajoutez une tâche quotidienne (par exemple à 03:00) avec cette commande. Elle sauvegarde tous les sites configurés. La vitrine est aussi sauvegardée automatiquement avant chaque publication.</p>
        <div class="row" style="flex-wrap:nowrap"><input readonly value="curl -s &quot;${esc(bk.cron.url)}&quot; > /dev/null" dir="ltr" id="bkcron"><button data-copy="curl -s &quot;${esc(bk.cron.url)}&quot; > /dev/null">Copier</button></div>
        <p class="muted" style="margin:6px 0 0">Ce lien contient un jeton secret : ne le partagez pas. Pour une copie hors hébergement, téléchargez régulièrement les sauvegardes importantes.</p></div>
      <div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(min(100%,440px),1fr))">${ids.map(bkCarte).join("")}</div>`;
  }
  function bkSync() {   // garde en mémoire ce qui est saisi (sans le mot de passe) avant un nouveau dessin
    if (!bk) return; const o = bkLire();
    Object.keys(o.sites).forEach((id) => { const t = o.sites[id], x = bk.sites[id]; if (!x) return; x.dossier = t.dossier || ""; x.fichiers = !!t.fichiers; ["host", "name", "user"].forEach((k) => { x.db[k] = t.db[k] || ""; }); });
  }
  function bkLire() {
    const o = { keep: +($("#bkkeep") || { value: 7 }).value || 7, sites: {} };
    document.querySelectorAll("[data-bk]").forEach((e) => {
      const [id, f] = e.dataset.bk.split(":"), t = (o.sites[id] = o.sites[id] || { db: {} });
      if (f === "dossier") t.dossier = e.value.trim(); else if (f === "fichiers") t.fichiers = e.checked; else t.db[f] = e.value.trim();
    });
    return o;
  }
  async function bkRun(id, what) {
    bkbusy[id] = true; draw();
    const r = await api("bk_run", { id, what });
    bkbusy[id] = false; if (r.liste) bk.liste = r.liste;
    draw(); toast(r.ok ? "Sauvegarde terminée" : "Problème : " + ((r.r && r.r.erreurs.join(" ")) || r.err || "erreur"));
    return r.ok;
  }


  // ---------- sauvegardes des applications multisites ----------
  async function svCharger(refresh) { const r = await api("sv_get", { refresh: !!refresh }); if (r.ok) { sva = r; if (!svApp) svApp = Object.keys(r.apps).find((k) => r.etat[k] && r.etat[k].conf) || Object.keys(r.apps)[0]; if (tab === "sauvapps" && !saisie()) draw(); } }
  const svTaille = (n) => (n == null ? "" : n > 1048576 ? (n / 1048576).toFixed(1) + " Mo" : Math.max(1, Math.round(n / 1024)) + " Ko");
  const svDate = (d) => { const t = Date.parse(d); return t ? new Date(t).toLocaleString("fr-FR", { day: "2-digit", month: "short", hour: "2-digit", minute: "2-digit" }) : ""; };
  const SVT = { auto: "Automatique", manuelle: "Manuelle", avant_restauration: "Avant restauration" };
  function vSauvApps() {
    if (!sva) return `<h1>Sauvegardes des applications</h1><p class="muted">Chargement…</p>`;
    const E = sva.etat, ids = Object.keys(sva.apps), a = E[svApp] || {}, lu = a.lu || {}, L = lu.ok ? lu.liste : [];
    const ko = (id) => { const x = E[id]; if (!x || !x.conf) return ["", "non connectée"]; if (!x.lu || !x.lu.ok) return ["ko", "illisible"]; const d = x.derniere; if (d && !d.ok) return ["ko", "échec"]; const der = x.lu.derniere_ok ? Date.parse(x.lu.derniere_ok) : 0; if (!der) return ["warn", "aucune"]; return Date.now() - der > 26 * 3600e3 ? ["warn", "en retard"] : ["ok", "à jour"]; };
    const espaces = [...new Set(L.map((x) => x.espace))];
    return `<h1>Sauvegardes des applications</h1>
      <p class="muted">Règle : la console programme ; chaque application garde 7 sauvegardes quotidiennes + la dernière de chaque mois (12 mois). Le client ne peut que voir, sauvegarder à la main, télécharger et restaurer son propre espace.</p>
      <section class="card"><div class="row"><b>Programmateur</b><label style="display:flex;gap:6px;align-items:center;margin:0"><input type="checkbox" id="svact" ${sva.conf.actif ? "checked" : ""} style="width:auto"> actif</label><span class="muted">chaque jour à</span><input id="svh" type="time" value="${esc(sva.conf.heure)}" style="width:auto"><span class="muted">(heure d'Alger)</span><button class="p" data-act="svconf">Enregistrer</button></div>
        <p class="muted" style="margin:8px 0 0">Tâche cron de l'hébergeur (toutes les 15 minutes) : <code dir="ltr" style="word-break:break-all">curl -s "${esc(sva.cron)}"</code> <button data-copy="curl -s &quot;${esc(sva.cron)}&quot;">Copier</button></p>
        ${svAlertes.length ? `<p style="margin:8px 0 0">${svAlertes.map(([i, t]) => pill("ko", esc(t))).join(" ")}</p>` : ""}</section>
      <div class="kpis">${ids.map((id) => { const [c, t] = ko(id); const x = E[id]; return `<div class="kpi ${svApp === id ? "on" : ""}" data-svapp="${id}"><b style="font-size:1rem">${esc(sva.apps[id])}</b>${x && x.conf ? pill(c, t) : `<span class="muted">${t}</span>`}</div>`; }).join("")}</div>
      ${!a.conf ? `<p class="muted">Application non connectée : collez sa clé dans « Clients & licences » (bouton Connecter).</p>` : !lu.ok ? `<p class="muted">Impossible de lire les sauvegardes de ${esc(sva.apps[svApp])} (${esc(lu.err || "erreur")}). ${lu.err === "absent" ? "L'application n'a pas encore publié les routes de sauvegarde." : ""}</p>` : `
      <div class="row" style="margin:10px 0"><b>${esc(sva.apps[svApp])}</b><span class="muted">${L.length} sauvegarde(s)${lu.derniere_ok ? " · dernière automatique : " + esc(svDate(lu.derniere_ok)) : ""}</span><span class="sp"></span>
        <select id="svesp" style="width:auto"><option value="tous">Tous les espaces</option>${espaces.map((e) => `<option>${esc(e)}</option>`).join("")}</select>
        <button class="p" data-act="svrun" ${svBusy ? "disabled" : ""}>${svBusy === "run" ? "Sauvegarde en cours…" : "Sauvegarder maintenant"}</button><button data-act="svref">Actualiser</button></div>
      ${svMsg ? `<p class="muted">${esc(svMsg)}</p>` : ""}
      <table><tr><th>Date</th><th>Espace</th><th>Type</th><th class="hm">Portée</th><th class="hm">Taille</th><th class="hm">Version</th><th>Garde</th><th></th></tr>
      ${L.map((x) => `<tr><td>${esc(svDate(x.date))}</td><td><b>${esc(x.espace)}</b></td><td>${esc(SVT[x.type] || x.type)}</td><td class="hm">${x.portee === "editeur" ? pill("warn", "éditeur") : x.portee === "solo" ? pill("ok", "solo") : "entreprise"}</td><td class="hm">${esc(svTaille(x.taille))}</td><td class="hm">${esc(x.version_app)}</td><td>${x.garde === "mensuelle" ? pill("ok", "mensuelle") : "quotidienne"}</td>
        <td style="white-space:nowrap"><button data-act="svdl" data-id="${esc(x.id)}" ${svBusy ? "disabled" : ""}>⬇</button> <button class="d" data-act="svrest" data-id="${esc(x.id)}" ${svBusy ? "disabled" : ""}>Restaurer…</button></td></tr>`).join("") || `<tr><td colspan="8" class="muted">Aucune sauvegarde.</td></tr>`}</table>
      <p class="muted">Restaurer ne touche qu'<b>un seul espace</b> : le fichier doit venir du même espace (jamais entreprise ↔ éditeur), le nom de l'espace est à retaper, l'application sauvegarde l'espace cible juste avant. Exige la double authentification ; tout est inscrit au journal.</p>`}`;
  }
  // ---------- ventes ----------
  const MOTIFS = { evaluation: "Période d'évaluation", demo: "Démonstration", info: "Information", soutien: "Soutien", projet: "Développement sur mesure", serveur: "Serveurs et infrastructure", hebergement: "Hébergement et domaines" };
  // Infobulle : ce que le prospect a demandé (application, type de demande, message), au survol ou au toucher
  const infoBulle = (p) => { const m = String(p.notes || "").trim(); if (!m && !p.motif) return ""; const t = (p.motif ? MOTIFS[p.motif] || p.motif : "Message") + (p.app ? " · " + (NOMP[p.app] || p.app) : "") + (m ? "\n\n" + m.slice(0, 600) : ""); return ` <span class="tipb" tabindex="0" data-t="${esc(t)}">💬</span>`; };
  const filtrer = () => prospects.filter((p) => !!p.archive === filt.archive && (!filt.statut || p.statut === filt.statut) && (!filt.app || p.app === filt.app)
    && (!filt.q || [p.nom, p.societe, p.email, p.tel, p.notes].join(" ").toLowerCase().includes(filt.q.toLowerCase())));
  // Nettoyage : sélection multiple, sélections rapides, archivage et suppression groupés
  const ANC = 90 * 86400000;
  const QSEL = { visibles: ["Tous ceux affichés", (p, L) => L.some((x) => x.id === p.id)], archives: ["Archivés", (p) => !!p.archive], perdus: ["Perdus", (p) => p.statut === "perdu"], sansmail: ["Sans e-mail", (p) => !String(p.email || "").trim()], anciens: ["Sans nouvelle depuis 90 jours (non clients)", (p) => p.statut !== "client" && Date.now() - Date.parse(p.maj || p.cree || 0) > ANC], vides: ["Fiches vides (« Nouveau prospect »)", (p) => /^(nouveau prospect|)$/i.test(String(p.nom || "").trim()) && !String(p.email || "").trim()] };
  function barreSel(L) {
    const n = selP.size;
    return `<div class="card selbar" id="selbar"><div class="row"><b>Nettoyage</b><span class="muted">Cochez des fiches, ou sélectionnez d'un clic :</span></div>
      <div class="row" style="margin:6px 0">${Object.entries(QSEL).map(([k, v]) => `<button data-act="selq" data-q="${k}">${v[0]}</button>`).join("")}</div>
      <div class="row"><b id="selcount">${n} sélectionnée${n > 1 ? "s" : ""}</b><span class="sp"></span><button data-act="selclear" ${n ? "" : "disabled"}>Désélectionner</button><button data-act="selarch" ${n ? "" : "disabled"}>Archiver</button><button class="d" data-act="seldel" ${n ? "" : "disabled"}>Supprimer…</button></div></div>`;
  }
  function majSel() {
    const n = selP.size, c = document.getElementById("selcount"); if (c) c.textContent = n + " sélectionnée" + (n > 1 ? "s" : "");
    document.querySelectorAll("#selbar [data-act=selclear],#selbar [data-act=selarch],#selbar [data-act=seldel]").forEach((b) => (b.disabled = !n));
  }
  function vVentes() {
    const act = prospects.filter((p) => !p.archive);
    const L = filtrer();
    return `<h1>Ventes & prospects</h1>
      <div class="kpis"><div class="kpi ${!filt.statut && !filt.archive ? "on" : ""}" data-fs=""><b>${act.length}</b>Actifs</div>${STATUTS.map(([k, l]) => `<div class="kpi ${filt.statut === k ? "on" : ""}" data-fs="${k}"><b>${act.filter((p) => p.statut === k).length}</b>${l}</div>`).join("")}
        <div class="kpi ${filt.archive ? "on" : ""}" data-fa="1"><b>${prospects.filter((p) => p.archive).length}</b>Archivés</div></div>
      <div class="row" style="margin-bottom:10px"><input id="q" placeholder="Rechercher…" value="${esc(filt.q)}" style="max-width:260px"><select id="fapp" style="max-width:180px"><option value="">Toutes les applis</option>${SITES.filter((s) => s.id !== "vitrine").map((s) => `<option value="${s.id}" ${filt.app === s.id ? "selected" : ""}>${esc(s.nom)}</option>`).join("")}</select>
        <button class="p" data-act="newp">+ Prospect</button><button data-act="csv">Exporter CSV</button></div>
      ${barreSel(L)}
      <div class="two pv ${sel ? "sel" : ""}" style="grid-template-columns:${sel ? "1.1fr 1fr" : "1fr"}"><div class="pl"><table class="ptab"><tr><th data-sp style="width:34px"><input type="checkbox" data-spall title="Tout cocher (liste affichée)" ${L.length && L.every((p) => selP.has(p.id)) ? "checked" : ""}></th><th>Nom</th><th class="hm">Appli</th><th>Statut</th><th class="hm">Dernier échange</th></tr>
      ${L.map((p) => `<tr class="clk" data-p="${esc(p.id)}"><td data-sp><input type="checkbox" data-spk="${esc(p.id)}" ${selP.has(p.id) ? "checked" : ""}></td><td><b>${esc(p.nom || "(sans nom)")}</b>${infoBulle(p)}<div class="muted">${esc(p.societe)} ${esc(p.email)}</div></td><td class="hm">${esc(p.app)}</td><td>${pill(p.statut === "client" ? "ok" : p.statut === "perdu" ? "ko" : p.statut === "nouveau" ? "warn" : "", SL[p.statut] || p.statut)}</td><td class="muted hm">${esc((p.maj || "").slice(0, 10))}${p.source === "formulaire" ? " · formulaire" : ""}</td></tr>`).join("") || `<tr><td colspan="5" class="muted">Aucun prospect pour ce filtre.</td></tr>`}</table></div>${sel ? fiche(prospects.find((p) => p.id === sel) || {}) : ""}</div>`;
  }
  const modele = (p) => {
    const s = SITES.find((x) => x.id === p.app); const nom = s ? s.nom : "nos applications"; const url = s && s.id !== "vitrine" ? (s.fiche && s.fiche.url) || "https://" + s.id + ".jawladev.com/" : "https://jawladev.com/";
    return { sujet: "Votre démonstration " + nom, texte: `Bonjour ${p.nom || ""},\n\nMerci de votre intérêt pour ${nom}. Vous pouvez l'essayer gratuitement ici : ${url}\n(identifiant demo / mot de passe demo)\n\nJe reste disponible pour une présentation de quelques minutes.\n\nRayane Redha Madani — 0670779792\nJawlaDev · https://jawladev.com/` };
  };
  function fiche(p) {
    if (!p.id) return "";
    const m = modele(p);
    return `<div class="card" id="fp"><div class="row"><b>${esc(p.nom)}</b><span class="sp"></span><button data-act="close">← Liste</button></div>
      <div class="two"><div><label>Nom</label><input data-f="nom" value="${esc(p.nom)}"></div><div><label>Société</label><input data-f="societe" value="${esc(p.societe)}"></div>
      <div><label>E-mail</label><input data-f="email" value="${esc(p.email)}"></div><div><label>Téléphone</label><input data-f="tel" value="${esc(p.tel)}"></div>
      <div><label>Application</label><select data-f="app"><option value=""></option>${SITES.filter((s) => s.id !== "vitrine").map((s) => `<option value="${s.id}" ${p.app === s.id ? "selected" : ""}>${esc(s.nom)}</option>`).join("")}</select></div>
      <div><label>Statut</label><select data-f="statut">${STATUTS.map(([k, l]) => `<option value="${k}" ${p.statut === k ? "selected" : ""}>${l}</option>`).join("")}</select></div></div>
      <label>Notes</label><textarea data-f="notes">${esc(p.notes)}</textarea>
      <div class="row" style="margin-top:8px"><button class="p" data-act="savep">Enregistrer</button>${p.tel ? `<a class="btn" target="_blank" rel="noopener" href="https://wa.me/${esc(p.tel.replace(/[^0-9]/g, ""))}">WhatsApp</a><a class="btn" href="tel:${esc(p.tel.replace(/[^0-9+]/g, ""))}">Appeler</a>` : ""}
        <button data-act="arch">${p.archive ? "Désarchiver" : "Archiver"}</button><button class="d" data-act="delp">Supprimer</button></div>
      <h2>Pack et relances</h2>
      ${p.motif ? `<p class="muted" style="margin:0 0 6px">Demande : <b>${esc(MOTIFS[p.motif] || p.motif)}</b></p>` : ""}
      <p class="muted" style="margin:0 0 6px">Langue : <b>${esc((p.lang || "—").toUpperCase())}</b> · Origine : <b>${esc(p.origine || (p.source === "formulaire" ? "site (direct)" : "saisie manuelle"))}</b> · Packs envoyés : ${(p.packs || []).map((k) => esc(NOMP[k.pack] || k.pack) + " (" + esc(k.lang.toUpperCase()) + ", " + esc(k.date.slice(0, 10)) + ")").join(", ") || "aucun"}</p>
      <p class="muted" style="margin:0 0 6px">Relances automatiques : <b>${p.optout ? "désinscrit (STOP)" : !p.seq ? "aucune" : p.seq.stop ? "arrêtées" : p.seq.fin ? "terminées" : "en cours : " + p.seq.step + "/3 (" + esc(NOMP[p.seq.prod] || p.seq.prod) + ")"}</b></p>
      <div class="row" style="flex-wrap:nowrap"><select id="fpk"><option value="">Pack…</option>${PRODS.map((x) => `<option value="${x}" ${p.app === x ? "selected" : ""}>${NOMP[x]}</option>`).join("")}</select><select id="fpl" style="width:110px">${Object.entries(LANGS).map(([k, v]) => `<option value="${k}" ${(p.lang || "fr") === k ? "selected" : ""}>${v}</option>`).join("")}</select><button class="p" data-act="packsend2">Envoyer le pack</button></div>
      <div class="row" style="margin-top:6px"><button data-act="seqstart">Lancer les relances</button><button data-act="seqstop">Arrêter les relances</button><button data-act="evalfiche">Accorder une évaluation</button><button data-act="devisfiche">Créer un devis</button><button data-act="optout">${p.optout ? "Annuler « STOP »" : "A demandé « STOP »"}</button></div>
      <h2>Écrire au prospect</h2><div class="two"><div><label>Depuis la boîte</label><select id="de">${["contact"].concat(SITES.filter((s) => s.id !== "vitrine").map((s) => s.id)).map((b) => `<option value="${b}" ${b === (p.app || "contact") ? "selected" : ""}>${b}@jawladev.com</option>`).join("")}</select></div><div><label>Sujet</label><input id="sj" value="${esc(m.sujet)}"></div></div>
      <label>Insérer un document</label><select id="dk"><option value="">—</option>${DOCS.map((d, i) => `<option value="${i}">${esc(d.app)} — ${esc(d.label)}</option>`).join("")}</select>
      <label>Message</label><textarea id="tx" style="min-height:150px">${esc(m.texte)}</textarea><button class="p" data-act="send" style="margin-top:6px">Envoyer l'e-mail</button>
      ${blocApp(p)}
      <h2>Historique</h2><ul class="hist">${(p.historique || []).slice().reverse().map((h) => `<li>${esc((h.d || "").slice(0, 16).replace("T", " "))} — ${esc(h.txt)}</li>`).join("") || "<li>—</li>"}</ul>
      <div class="row"><input id="nh" placeholder="Ajouter une note à l'historique (appel, rendez-vous…)"><button data-act="addh">+</button></div></div>`;
  }

  // ---------- paiements et reçus ----------
  const fmtDA = (v) => new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 2 }).format(v || 0) + " DA";
  const payMois = (m) => ((pay && pay.paiements) || []).filter((x) => x.statut === "recu" && x.date.startsWith(m || today().slice(0, 7))).reduce((a, x) => a + x.montant, 0);
  async function payCharger() { const r = await api("pay_get"); if (r.ok) { pay = r; if (tab === "paiements" && !saisie()) draw(); else if (tab === "commercial" && !saisie()) draw(); } }
  const PAY_FMT = (k) => (pay && pay.modes && pay.modes[k]) || k;
  function payNouveau(o) { return Object.assign({ client: "", email: "", prod: "", montant: "", tva: 0, mode: "especes", ref: "", date: today(), du: today(), au: "", libelle: "", notes: "", langue: "fr", pid: "", lid: "", appId: "", appAct: "" }, o || {}); }
  function payLire() { if (!payEd) return; document.querySelectorAll('#payf [data-pf]').forEach((e) => { payEd[e.dataset.pf] = e.value; }); }
  function vPay() {
    if (!pay) return `<h1>Paiements</h1><p class="muted">Chargement…</p>`;
    const L = pay.paiements.filter((x) => (!payF.mois || x.date.startsWith(payF.mois)) && (!payF.app || x.prod === payF.app));
    const tot = L.filter((x) => x.statut === "recu").reduce((a, x) => a + x.montant, 0), an = pay.paiements.filter((x) => x.statut === "recu" && x.date.startsWith(today().slice(0, 4))).reduce((a, x) => a + x.montant, 0);
    const k = (v, l) => `<div class="kpi" style="cursor:default"><b>${v}</b>${l}</div>`, S = pay.societe || {};
    const idOk = S.nif || S.rc;
    const prods = Object.keys(NOMP);
    let form = "";
    if (payEd) {
      const e = payEd, lics = ((com && com.licences) || []).filter((x) => x.email && e.email && x.email.toLowerCase() === e.email.toLowerCase()), cl = [];
      if (apps) Object.keys(apps.apps).forEach((id) => { const a = apps.etat[id]; if (a && a.ok) a.clients.forEach((c) => { if (e.email && c.email && c.email.toLowerCase() === e.email.toLowerCase()) cl.push(Object.assign({ app: id }, c)); }); });
      form = `<div class="card" id="payf"><b>Enregistrer un paiement</b><p class="muted" style="margin:4px 0 8px">Un reçu numéroté est créé ; vous pourrez l'envoyer au client par e-mail (lien imprimable en PDF).</p>
        <div class="two"><div><label>Client *</label><input data-pf="client" value="${esc(e.client)}"></div><div><label>E-mail (pour envoyer le reçu)</label><input data-pf="email" value="${esc(e.email)}" dir="ltr"></div>
        <div><label>Application</label><select data-pf="prod"><option value="">—</option>${prods.map((x) => `<option value="${x}" ${e.prod === x ? "selected" : ""}>${esc(NOMP[x])}</option>`).join("")}</select></div>
        <div><label>Désignation (facultatif)</label><input data-pf="libelle" value="${esc(e.libelle)}" placeholder="Licence annuelle Mahd"></div>
        <div><label>Montant reçu (DA, TTC) *</label><input data-pf="montant" type="number" min="0" step="0.01" value="${esc(e.montant)}" dir="ltr"></div><div><label>TVA incluse (%)</label><input data-pf="tva" type="number" min="0" max="100" step="0.01" value="${esc(e.tva)}" dir="ltr"></div>
        <div><label>Mode</label><select data-pf="mode">${Object.entries(pay.modes).map(([x, l]) => `<option value="${x}" ${e.mode === x ? "selected" : ""}>${esc(l)}</option>`).join("")}</select></div><div><label>Référence (n° de virement, de chèque…)</label><input data-pf="ref" value="${esc(e.ref)}"></div>
        <div><label>Date du paiement</label><input data-pf="date" type="date" value="${esc(e.date)}"></div><div><label>Langue du reçu</label><select data-pf="langue">${Object.entries(LANGS).map(([x, l]) => `<option value="${x}" ${e.langue === x ? "selected" : ""}>${l}</option>`).join("")}</select></div>
        <div><label>Période couverte : du</label><input data-pf="du" type="date" value="${esc(e.du)}"></div><div><label>au (nouvelle fin de licence)</label><input data-pf="au" type="date" value="${esc(e.au)}"></div></div>
        ${lics.length ? `<label>Mettre à jour la licence du cahier (fin et montant)</label><select data-pf="lid"><option value="">Non</option>${lics.map((x) => `<option value="${x.id}" ${e.lid === x.id ? "selected" : ""}>${esc(NOMP[x.prod] || x.prod)} · ${esc(x.type)} · fin ${esc(x.fin || "—")}</option>`).join("")}</select>` : ""}
        ${cl.length ? `<label>Activer aussi dans l'application (double authentification requise)</label><div class="row"><select data-pf="appId"><option value="">Non</option>${cl.map((c) => `<option value="${esc(c.app + "|" + c.id)}" ${e.appId === c.app + "|" + c.id ? "selected" : ""}>${esc(apps.apps[c.app])} · ${esc(c.nom)} (${esc((APS_ST[c.statut] || ["?"])[0])})</option>`).join("")}</select>
          <select data-pf="appAct"><option value="">Aucune action</option><option value="auto" ${e.appAct === "auto" ? "selected" : ""}>Convertir en licence payante si évaluation, sinon prolonger jusqu'à la date « au »</option></select></div>` : ""}
        <label>Notes (internes)</label><textarea data-pf="notes">${esc(e.notes)}</textarea>
        <div class="row" style="margin-top:8px"><button class="p" data-act="paysave">Enregistrer le paiement et créer le reçu</button><button data-act="paycancel">Annuler</button></div></div>`;
    }
    return `<h1>Paiements</h1>
      ${idOk ? "" : `<p class="muted">⚠ Les reçus portent l'identité de votre société : complétez le NIF, le RC et l'adresse dans l'onglet Prospects &amp; devis → Devis (« Ma société »). Rien n'est inventé.</p>`}
      <div class="kpis">${k(fmtDA(payMois()), "Encaissé ce mois")}${k(fmtDA(an), "Encaissé cette année")}${k(pay.paiements.filter((x) => x.statut === "recu").length, "Reçus émis")}${k(pay.paiements.filter((x) => x.statut === "annule").length, "Annulés")}</div>
      ${form}
      <div class="row" style="margin:10px 0"><button class="p" data-act="paynew">+ Enregistrer un paiement</button><input id="pfm" type="month" value="${esc(payF.mois)}" style="width:auto"><select id="pfa" style="width:auto"><option value="">Toutes les applications</option>${prods.map((x) => `<option value="${x}" ${payF.app === x ? "selected" : ""}>${esc(NOMP[x])}</option>`).join("")}</select><button data-act="paycsv">Exporter en CSV</button><span class="muted">${L.filter((x) => x.statut === "recu").length} reçu(s) · ${fmtDA(tot)}</span></div>
      <div style="overflow-x:auto"><table><tr><th>N°</th><th>Date</th><th>Client</th><th>Application</th><th>Montant</th><th>Mode</th><th>Période</th><th>État</th><th></th></tr>${L.map((x) => `<tr><td><b>${esc(x.num)}</b></td><td>${esc(x.date)}</td><td>${esc(x.client)}${x.email ? `<div class="muted">${esc(x.email)}</div>` : ""}</td><td>${esc(NOMP[x.prod] || x.prod || "—")}</td><td style="text-align:end;white-space:nowrap"><b>${fmtDA(x.montant)}</b></td><td>${esc(PAY_FMT(x.mode))}${x.ref ? `<div class="muted">${esc(x.ref)}</div>` : ""}</td><td class="muted">${x.au ? esc((x.du || "") + " → " + x.au) : "—"}</td>
        <td>${x.statut === "annule" ? `<span class="pill ko" title="${esc(x.motif)}">Annulé</span>` : `<span class="pill ok">Reçu</span>${x.envoye ? ` <span class="pill">Envoyé${x.vu ? " · vu" : ""}</span>` : ""}`}</td>
        <td style="white-space:nowrap"><a class="btn" target="_blank" rel="noopener" href="${esc(x.lien)}" style="padding:2px 8px">Voir</a> ${x.statut === "recu" ? `<button data-act="paysend" data-id="${x.id}" style="padding:2px 8px">✉ Envoyer</button> <button data-act="payvoid" data-id="${x.id}" style="padding:2px 8px">Annuler</button>` : ""}</td></tr>`).join("") || `<tr><td colspan="9" class="muted">Aucun paiement.</td></tr>`}</table></div>
      <p class="muted">Les paiements sont saisis à la main (espèces, virement, CCP, chèque) : aucun encaissement en ligne. Un reçu annulé n'est jamais supprimé : la numérotation reste continue.</p>`;
  }
  // Fiche du prospect : état du client dans l'application (même e-mail) et accès direct aux actions
  function clientsDe(email) { const o = []; if (!apps || !email) return o; Object.keys(apps.apps).forEach((id) => { const a = apps.etat[id]; if (a && a.ok) a.clients.forEach((c) => { if (c.email && c.email.toLowerCase() === email.toLowerCase()) o.push(Object.assign({ app: id }, c)); }); }); return o; }
  function blocApp(p) {
    const L = clientsDe(p.email), peut = apps && p.app && apps.apps[p.app] && apps.etat[p.app] && apps.etat[p.app].ok;
    return `<h2>Dans l'application</h2>${L.length ? `<table><tr><th>Application</th><th>Client</th><th>Statut</th><th>Fin</th><th>Utilisateurs</th><th></th></tr>${L.map((c) => { const st = APS_ST[c.statut] || APS_ST.inconnu, r = jRest(c.fin); return `<tr><td>${esc(apps.apps[c.app])}</td><td>${esc(c.nom)}</td><td><span class="pill ${st[1]}">${st[0]}</span></td><td>${c.fin ? esc(c.fin) + (r === null ? "" : ` <span class="muted">(${r < 0 ? "il y a " + -r + " j" : "dans " + r + " j"})</span>`) : "—"}</td><td>${c.utilisateurs === null ? "—" : c.utilisateurs}</td><td style="white-space:nowrap">${actionsClient(c)}<button data-act="paycl" data-app="${esc(c.app)}" data-id="${esc(c.id)}" style="padding:2px 8px">💳 Paiement</button></td></tr>`; }).join("")}</table>`
      : `<p class="muted" style="margin:0 0 6px">${apps ? "Aucun compte trouvé avec cet e-mail dans les applications connectées." : "État des applications en cours de lecture…"}</p>`}
      <div class="row" style="margin-top:6px">${peut && !L.length ? `<button data-act="evalapp">+ Créer l'évaluation dans ${esc(apps.apps[p.app])}</button>` : ""}<button data-act="paynewp">💳 Enregistrer un paiement</button></div>`;
  }
  function liaisonsVentes() { const q = $("#q"); if (q) q.oninput = () => { filt.q = q.value; const pos = q.selectionStart; draw(); const n = $("#q"); n.focus(); n.setSelectionRange(pos, pos); }; const a = $("#fapp"); if (a) a.onchange = () => { filt.app = a.value; draw(); }; }
  const lire = () => { const o = { id: sel }; document.querySelectorAll("#fp [data-f]").forEach((e) => { o[e.dataset.f] = e.value; }); return o; };
  async function majP(p, ok) { const r = await api("prospect_save", { prospect: p }); if (r.ok && r.prospect) { const i = prospects.findIndex((x) => x.id === r.prospect.id); if (i >= 0) prospects[i] = r.prospect; else prospects.unshift(r.prospect); sel = r.prospect.id; draw(); toast(ok || "Enregistré"); } else toast("Échec de l'enregistrement"); }
  function csv() {
    const rows = [["Nom", "Société", "E-mail", "Téléphone", "Appli", "Statut", "Source", "Créé", "Notes"]].concat(prospects.map((p) => [p.nom, p.societe, p.email, p.tel, p.app, p.statut, p.source, (p.cree || "").slice(0, 10), p.notes]));
    const t = rows.map((r) => r.map((v) => '"' + String(v == null ? "" : v).replace(/"/g, '""').replace(/^([=+\-@])/, "'$1") + '"').join(",")).join("\n");
    const a = document.createElement("a"); a.href = URL.createObjectURL(new Blob(["﻿" + t], { type: "text/csv" })); a.download = "prospects-" + today() + ".csv"; a.click();
  }

  // ---------- réseaux ----------
  // ---------- réseaux sociaux : comptes, bibliothèque de packs, composition, calendrier ----------
  function cmpLire() {
    const t = $("#ctx"); if (!t) return;
    cmp.texte = t.value; cmp.prod = $("#cprod").value; cmp.media = $("#cmedia").value; cmp.quand = $("#cquand").value;
    cmp.cibles = [...document.querySelectorAll("[data-cnet]")].filter((e) => e.checked).map((e) => e.dataset.cnet);
  }
  async function postSave(statut, silencieux) {
    cmpLire();
    if (!cmp.texte.trim()) { toast("Écrivez le texte de la publication"); return null; }
    if (!cmp.cibles.length) { toast("Choisissez au moins un réseau"); return null; }
    const [mt, ...mk] = cmp.media ? cmp.media.split(":") : [""], quand = cmp.quand ? Math.floor(new Date(cmp.quand).getTime() / 1000) : 0;
    const r = await api("post_save", { post: { id: cmp.id, texte: cmp.texte, prod: cmp.prod, media: cmp.media ? { type: mt, key: mk.join(":") } : null, cibles: cmp.cibles, quand, statut } });
    if (!r.ok) { toast("Enregistrement impossible"); return null; }
    soc.posts = r.posts; cmp.id = r.post.id; if (!silencieux) draw(); return r.post;
  }

  const RESEAUX = [["telegram", "Telegram", true], ["facebook", "Facebook", true], ["instagram", "Instagram", true], ["linkedin", "LinkedIn", true], ["tiktok", "TikTok", false], ["youtube", "YouTube", false]];
  const RN = Object.fromEntries(RESEAUX.map(([k, n]) => [k, n]));
  const dtLocal = (ts) => { if (!ts) return ""; const d = new Date(ts * 1000), z = (n) => String(n).padStart(2, "0"); return d.getFullYear() + "-" + z(d.getMonth() + 1) + "-" + z(d.getDate()) + "T" + z(d.getHours()) + ":" + z(d.getMinutes()); };
  const fdate = (ts) => (ts ? new Date(ts * 1000).toLocaleString("fr-FR", { weekday: "short", day: "2-digit", month: "short", hour: "2-digit", minute: "2-digit" }) : "sans date");
  const lienPost = (p, net) => "https://jawladev.com/" + (net ? "?s=" + net : "") + (p.prod ? "#" + p.prod : "");
  const texteFinal = (p, net) => String(p.texte || "").split("{lien}").join(lienPost(p, net));
  const ST = { brouillon: ["", "Brouillon"], programme: ["warn", "Programmé"], publie: ["ok", "Publié"], partiel: ["warn", "À finir à la main"], echec: ["ko", "Échec"] };
  async function socCharger() { const [r, sr] = await Promise.all([api("soc_get"), api("serie_get")]); if (sr.ok) ser = sr.series; if (r.ok) { soc = r; if (tab === "reseaux") draw(); } else toast("Réseaux indisponibles"); }
  function vReseaux() {
    if (!soc) return `<h1>Réseaux</h1><p class="muted">Chargement…</p>`;
    const L = lib, textes = (window.TEXTES_RESEAUX[L.prod] || {})[L.lang] || [];
    const imgs = soc.images.filter((k) => k.startsWith(L.prod + "/") && k.endsWith("-" + L.lang + ".jpg") && !/\/f\d+-/.test(k)), vid = L.prod + "-" + L.lang + ".mp4";
    const tg = soc.telegram, c = cmp;
    const mediaOpts = soc.images.filter((k) => !c.prod || k.startsWith(c.prod + "/")).map((k) => `<option value="image:${esc(k)}" ${c.media === "image:" + k ? "selected" : ""}>Visuel · ${esc(k.replace(".jpg", ""))}</option>`).concat(soc.videos.filter((k) => !c.prod || k.startsWith(c.prod + "-")).map((k) => `<option value="video:${esc(k)}" ${c.media === "video:" + k ? "selected" : ""}>Vidéo · ${esc(k.replace(".mp4", ""))}</option>`)).join("");
    return `<h1>Réseaux sociaux</h1>
      <h2 style="margin-top:0">Comptes liés</h2>
      <div class="card"><div class="row"><b>Telegram</b>${tg.token && tg.chat ? pill("ok", "Configuré : " + tg.chat) : pill("warn", "Non configuré")}<span class="muted">publication automatique (texte, visuel, vidéo)</span></div>
        <div class="two"><div><label>Jeton du bot ${tg.token ? "(enregistré, laissez vide pour le garder)" : ""}</label><input type="password" id="tgtok" autocomplete="new-password" placeholder="123456789:AA…" dir="ltr"></div><div><label>Canal ou groupe</label><input id="tgchat" value="${esc(tg.chat || "")}" placeholder="@mon_canal" dir="ltr"></div></div>
        <div class="row" style="margin-top:8px"><button class="p" data-act="tgsave">Enregistrer</button><button data-act="tgtest">Tester la connexion</button><button data-act="tgtest" data-msg="1">Envoyer un message test</button></div>
        <p class="muted" style="margin:8px 0 0">Comment faire : dans Telegram, parlez à <b>@BotFather</b> → <code>/newbot</code> → copiez le jeton ; créez un canal, ajoutez le bot comme <b>administrateur</b> (droit de publier), puis saisissez le nom du canal (@…).</p></div>
      ${[["facebook", "Facebook", "Identifiant de la page", "Jeton d'accès de la page"], ["instagram", "Instagram", "Identifiant du compte professionnel (IG)", "Jeton (vide = celui de Facebook)"], ["linkedin", "LinkedIn", "Identifiant de la page (numéro)", "Jeton d'accès"]].map(([n, nom, lid, ltok]) => { const a = soc[n] || {}, bientot = a.expire && (Date.parse(a.expire) - Date.now()) / 864e5 < 10;
        return `<div class="card"><div class="row"><b>${nom}</b>${a.token && a.id ? pill(bientot ? "warn" : "ok", bientot ? "Jeton à renouveler avant le " + esc(a.expire) : "Configuré : " + esc(a.id)) : pill("warn", "Non configuré")}<span class="muted">publication automatique</span></div>
        <div class="two"><div><label>${lid}</label><input data-rs="${n}:id" value="${esc(a.id || "")}" dir="ltr" placeholder="123456789012345"></div><div><label>${ltok} ${a.token ? "(enregistré)" : ""}</label><input type="password" data-rs="${n}:token" autocomplete="new-password" dir="ltr"></div>
        <div><label>Jeton valable jusqu'au (facultatif, pour être prévenu)</label><input type="date" data-rs="${n}:expire" value="${esc(a.expire || "")}"></div><div></div></div>
        <div class="row" style="margin-top:8px"><button class="p" data-act="rssave" data-net="${n}">Enregistrer</button><button data-act="rstest" data-net="${n}">Tester la connexion</button></div></div>`; }).join("")}
      <details class="card"><summary style="cursor:pointer"><b>Comment obtenir les jetons (Facebook, Instagram, LinkedIn)</b></summary>
        <p><b>Facebook + Instagram (Meta)</b> : 1) <code>developers.facebook.com</code> → Mes apps → Créer une app (type « Entreprise »). 2) Ajoutez les produits « Facebook Login » et « Instagram ». 3) Outil <b>Graph API Explorer</b> : choisissez votre app, demandez les autorisations <code>pages_show_list</code>, <code>pages_manage_posts</code>, <code>pages_read_engagement</code>, <code>instagram_basic</code>, <code>instagram_content_publish</code>, générez le jeton, puis transformez-le en jeton longue durée (outil « Access Token Debugger » → Étendre). 4) Appelez <code>/me/accounts</code> : vous obtenez l'<b>identifiant</b> et le <b>jeton de la page</b> (celui-ci n'expire pas). 5) Pour Instagram : le compte doit être <b>professionnel</b> et lié à la page ; appelez <code>/{identifiant-page}?fields=instagram_business_account</code> pour l'identifiant IG.</p>
        <p><b>LinkedIn</b> : <code>linkedin.com/developers</code> → Créer une app liée à votre page → produit « Community Management API » (validation par LinkedIn, peut prendre des jours) → générez un jeton OAuth avec <code>w_organization_social</code> (valable 60 jours : notez la date ci-dessus pour être prévenu) ; l'identifiant est le numéro de l'URL de votre page.</p>
        <p class="muted">Tant que ces comptes ne sont pas liés, ces réseaux restent en <b>publication assistée</b> (texte et visuel prêts, bouton « fait »). TikTok et YouTube : publication assistée uniquement.</p></details>
      <h2>Bibliothèque de packs</h2>
      <div class="card"><div class="row"><select data-lib="prod" style="width:150px">${["siraj", "sijil", "darsy"].map((x) => `<option value="${x}" ${L.prod === x ? "selected" : ""}>${NOMP[x]}</option>`).join("")}</select><select data-lib="lang" style="width:130px">${Object.entries(LANGS).map(([k, v]) => `<option value="${k}" ${L.lang === k ? "selected" : ""}>${v}</option>`).join("")}</select><a class="btn p" href="../api/admin.php?a=soc_zip&prod=${L.prod}&lang=${L.lang}">Télécharger le pack (zip)</a></div>
        <div class="row" style="margin:10px 0;align-items:flex-start">${imgs.map((k) => `<figure style="margin:0;text-align:center"><img src="../api/admin.php?a=soc_img&k=${encodeURIComponent(k)}" alt="" style="height:130px;border-radius:8px;border:1px solid var(--line)"><figcaption class="muted" style="font-size:.78rem">${esc(k.split("/")[1].replace(".jpg", ""))}<br><button data-act="usemedia" data-m="image:${esc(k)}">Utiliser</button></figcaption></figure>`).join("")}
          <figure style="margin:0;text-align:center"><video src="../assets/video/${vid}" style="height:130px;border-radius:8px;background:#111" muted controls preload="none"></video><figcaption class="muted" style="font-size:.78rem">vidéo 30 s<br><button data-act="usemedia" data-m="video:${vid}">Utiliser</button></figcaption></figure></div>
        <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr))">${textes.map((t, i) => `<div class="card" style="margin:0"><b>${esc(t[0])}</b><pre style="white-space:pre-wrap;font:inherit;font-size:.86rem;margin:6px 0;max-height:190px;overflow:auto" ${L.lang === "ar" ? 'dir="rtl"' : ""}>${esc(t[1])}</pre><div class="row"><button class="p" data-act="usetext" data-i="${i}">Utiliser</button><button data-act="copytext" data-i="${i}">Copier (avec lien)</button></div></div>`).join("")}</div></div>
      <h2>Séries : une fonctionnalité à la fois</h2>
      <p class="muted" style="margin-top:0">Chaque produit a une série de publications : une fonctionnalité phare par publication (texte et visuel prêts, modifiables), envoyée à intervalle régulier. En mode <b>automatique</b>, le panneau garde 3 publications d'avance dans le calendrier (la tâche cron ci-dessous est nécessaire) ; en mode <b>manuel</b>, vous planifiez vous-même avec le bouton « Planifier ».</p>
      <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr))">${ser ? Object.keys(ser).map(vSerie).join("") : ""}</div>
      <h2>${c.id ? "Modifier la publication" : "Nouvelle publication"}</h2>
      <div class="card"><label>Texte (<code>{lien}</code> = lien suivi du réseau)</label><textarea id="ctx" style="min-height:140px" ${c.lang === "ar" ? 'dir="rtl"' : ""}>${esc(c.texte)}</textarea>
        <div class="two"><div><label>Produit (pour le lien)</label><select id="cprod"><option value="">— général —</option>${["siraj", "sijil", "darsy", "horeca", "boutika", "pompa", "insaat", "mahd", "jana", "domino"].map((x) => `<option value="${x}" ${c.prod === x ? "selected" : ""}>${NOMP[x]}</option>`).join("")}</select></div>
          <div><label>Visuel ou vidéo</label><select id="cmedia"><option value="">— aucun —</option>${mediaOpts}</select></div></div>
        <label>Réseaux</label><div class="row">${RESEAUX.map(([k, n, auto]) => `<label style="margin:0;display:flex;gap:5px;align-items:center"><input type="checkbox" data-cnet="${k}" ${c.cibles.includes(k) ? "checked" : ""} style="width:auto"> ${n}${auto ? " ⚡" : ""}</label>`).join("")}</div><p class="muted" style="margin:2px 0 8px;font-size:.8rem">⚡ = publication automatique (compte lié ci-dessus) ; si le compte n'est pas lié, l'échec est signalé et vous pouvez publier à la main. TikTok et YouTube : à la main.</p>
        <div class="two"><div><label>Date et heure (vide = brouillon / maintenant)</label><input type="datetime-local" id="cquand" value="${esc(c.quand)}"></div><div></div></div>
        <div class="row" style="margin-top:8px"><button class="p" data-act="postnow">Publier maintenant</button><button data-act="postplan">Programmer</button><button data-act="postdraft">Enregistrer le brouillon</button><button data-act="postnew">Nouveau</button></div></div>
      <h2>Calendrier</h2>${vCalendrier()}
      <div class="card"><b>Planifier 4 semaines automatiquement</b><p class="muted" style="margin:4px 0 8px">Crée 3 publications par semaine (mardi, jeudi, samedi à 10 h), un produit par semaine à tour de rôle (Siraj, Sijil, Darsy+), avec le visuel carré. Vous pouvez ensuite modifier ou supprimer chaque publication.</p>
        <div class="row"><select id="plang" style="width:130px">${Object.entries(LANGS).map(([k, v]) => `<option value="${k}">${v}</option>`).join("")}</select>${RESEAUX.map(([k, n]) => `<label style="margin:0;display:flex;gap:5px;align-items:center"><input type="checkbox" data-pnet="${k}" ${["telegram", "facebook", "instagram", "linkedin"].includes(k) ? "checked" : ""} style="width:auto"> ${n}</label>`).join("")}<button class="p" data-act="plan4">Planifier</button></div></div>
      <div class="card"><b>Publication automatique (tâche cron)</b><p class="muted" style="margin:4px 0 8px">Pour que les publications programmées sur Telegram partent à l'heure, ajoutez dans cPanel → Tâches cron une tâche toutes les <b>15 minutes</b> :</p>
        <div class="row" style="flex-wrap:nowrap"><input readonly value="curl -s &quot;${esc(soc.cron)}&quot; > /dev/null" dir="ltr"><button data-copy="curl -s &quot;${esc(soc.cron)}&quot; > /dev/null">Copier</button></div></div>`;
  }
  const SJ = ["Siraj", "Sijil", "Darsy+"];
  function vSerie(pr) {
    const x = ser[pr], c = x.conf, lg = c.langue, items = x.items, actifs = items.filter((f) => f.actif), prochain = actifs.length ? actifs[c.pos % actifs.length] : null;
    return `<section class="card" data-serie="${pr}"><div class="row"><b style="font-size:1.05rem">Série ${esc(NOMP[pr])}</b>${c.actif ? pill("ok", c.mode === "auto" ? "Active · automatique" : "Active · manuelle") : pill("", "En pause")}<span class="sp"></span><label style="margin:0;display:flex;gap:5px;align-items:center"><input type="checkbox" data-sr="${pr}:actif" ${c.actif ? "checked" : ""} style="width:auto"> Active</label></div>
      <div class="two"><div><label>Mode</label><select data-sr="${pr}:mode"><option value="auto" ${c.mode === "auto" ? "selected" : ""}>Automatique (3 d'avance)</option><option value="manuel" ${c.mode === "manuel" ? "selected" : ""}>Manuel (je planifie)</option></select></div>
        <div><label>Langue</label><select data-sr="${pr}:langue">${Object.entries(LANGS).map(([k, v]) => `<option value="${k}" ${lg === k ? "selected" : ""}>${v}</option>`).join("")}</select></div>
        <div><label>Rythme : tous les … jours</label><input type="number" min="1" max="60" data-sr="${pr}:every" value="${c.every}"></div><div><label>À l'heure (Alger)</label><input type="time" data-sr="${pr}:heure" value="${esc(c.heure)}"></div></div>
      <label>Réseaux</label><div class="row">${RESEAUX.map(([k, n]) => `<label style="margin:0;display:flex;gap:4px;align-items:center"><input type="checkbox" data-sr="${pr}:net:${k}" ${c.cibles.includes(k) ? "checked" : ""} style="width:auto"> ${n}</label>`).join("")}</div>
      <p class="muted" style="margin:8px 0 6px">Prochaine fonctionnalité : <b>${prochain ? esc(prochain.titre[lg]) : "—"}</b> · ${actifs.length} sur ${items.length} activées</p>
      <div class="row"><button class="p" data-act="srsave" data-pr="${pr}">Enregistrer</button><input type="number" min="1" max="30" value="4" data-srn="${pr}" style="width:70px"><button data-act="srplan" data-pr="${pr}">Planifier les prochaines</button></div>
      <details ${serOuvert[pr] ? "open" : ""} style="margin-top:10px"><summary style="cursor:pointer"><b>Fonctionnalités et textes (${items.length})</b></summary>${items.map((f, i) => `<div style="border-top:1px solid var(--line);padding:8px 0"><div class="row" style="flex-wrap:nowrap"><input type="checkbox" data-srf="${pr}:${f.id}:actif" ${f.actif ? "checked" : ""} style="width:auto"><b style="flex:1">${i + 1}. ${esc(f.titre[lg])}</b><button data-act="srmove" data-pr="${pr}" data-i="${i}" data-d="-1" ${i === 0 ? "disabled" : ""}>↑</button><button data-act="srmove" data-pr="${pr}" data-i="${i}" data-d="1" ${i === items.length - 1 ? "disabled" : ""}>↓</button></div>
        <div class="row" style="flex-wrap:nowrap;align-items:flex-start;margin-top:6px"><img src="../api/admin.php?a=soc_img&k=${encodeURIComponent(pr + "/" + f.id + "-carre-" + lg + ".jpg")}" alt="" style="height:90px;border-radius:6px"><textarea data-srt="${pr}:${f.id}" style="min-height:96px;font-size:.84rem" ${lg === "ar" ? 'dir="rtl"' : ""}>${esc(f.texte[lg])}</textarea></div>
        ${f.texte[lg] !== f.defaut[lg] ? `<button data-act="srreset" data-pr="${pr}" data-id="${f.id}" style="margin-top:4px">Rétablir le texte d'origine</button>` : ""}</div>`).join("")}</details></section>`;
  }
  function serSync() {   // reprend dans la mémoire ce qui est saisi, avant un nouveau dessin
    if (!ser) return;
    document.querySelectorAll("[data-serie]").forEach((sec) => {
      const pr = sec.dataset.serie, x = ser[pr], c = x.conf, lgAvant = c.langue; const dt2 = sec.querySelector("details"); if (dt2) serOuvert[pr] = dt2.open;
      sec.querySelectorAll("[data-sr]").forEach((e) => { const [, f, net] = e.dataset.sr.split(":"); if (f === "actif") c.actif = e.checked; else if (f === "mode") c.mode = e.value; else if (f === "langue") c.langue = e.value; else if (f === "every") c.every = Math.max(1, +e.value || 1); else if (f === "heure") c.heure = e.value || "10:00"; });
      c.cibles = [...sec.querySelectorAll("[data-sr]")].filter((e) => e.dataset.sr.split(":")[1] === "net" && e.checked).map((e) => e.dataset.sr.split(":")[2]);
      sec.querySelectorAll("[data-srf]").forEach((e) => { const [, id] = e.dataset.srf.split(":"), f = x.items.find((i) => i.id === id); if (f) f.actif = e.checked; });
      sec.querySelectorAll("[data-srt]").forEach((e) => { const [, id] = e.dataset.srt.split(":"), f = x.items.find((i) => i.id === id); if (f) f.texte[lgAvant] = e.value; });
    });
  }
  async function serSave(pr) {
    const x = ser[pr], c = x.conf, textes = Object.assign({}, c.textes || {});
    x.items.forEach((f) => ["fr", "en", "ar"].forEach((l) => { if (f.texte[l] !== f.defaut[l]) (textes[f.id] = textes[f.id] || {})[l] = f.texte[l]; else if (textes[f.id]) delete textes[f.id][l]; }));
    const conf = { actif: c.actif, mode: c.mode, every: c.every, heure: c.heure, langue: c.langue, cibles: c.cibles.length ? c.cibles : ["telegram"], pos: c.pos, off: x.items.filter((f) => !f.actif).map((f) => f.id), ordre: x.items.map((f) => f.id), textes };
    const r = await api("serie_save", { prod: pr, conf }); if (r.ok) { Object.assign(ser, r.series); return true; } toast("Enregistrement impossible"); return false;
  }
  function vCalendrier() {
    const L = soc.posts.slice().sort((a, b) => (a.quand || 9e12) - (b.quand || 9e12));
    if (!L.length) return `<p class="muted">Aucune publication pour l'instant.</p>`;
    const carte = (p) => { const [cl, nom] = ST[p.statut] || ["", p.statut], t = p.media ? (p.media.type === "image" ? `<img src="../api/admin.php?a=soc_img&k=${encodeURIComponent(p.media.key)}" alt="" style="height:54px;border-radius:6px;float:inline-start;margin-inline-end:10px">` : "🎬 ") : "";
      const et = p.cibles.map((n) => { const e = (p.etats || {})[n] || {}, s = e.statut; return `<span class="pill ${s === "publie" || s === "fait" ? "ok" : s === "echec" ? "ko" : s === "a_faire" ? "warn" : ""}" title="${esc(e.erreur || "")}">${esc(RN[n])}${s === "echec" ? " ✗" : s === "publie" || s === "fait" ? " ✓" : ""}</span>${s === "a_faire" ? `<button data-act="postfait" data-id="${p.id}" data-net="${n}" style="padding:1px 8px">fait</button>` : ""}`; }).join(" ");
      return `<div class="card" style="margin:0 0 8px"><div class="row"><b>${esc(fdate(p.quand))}</b>${pill(cl, nom)}${p.prod ? `<span class="muted">${esc(NOMP[p.prod] || p.prod)}</span>` : ""}<span class="sp"></span><button data-act="postedit" data-id="${p.id}">Modifier</button>${p.statut !== "publie" ? `<button data-act="postpub" data-id="${p.id}">Publier maintenant</button>` : ""}<button class="d" data-act="postdel" data-id="${p.id}">✕</button></div>
        <div style="margin-top:6px">${t}<span style="font-size:.9rem">${esc(String(p.texte).replace(/\s+/g, " ").slice(0, 160))}</span></div><div class="row" style="margin-top:6px">${et}</div></div>`; };
    return L.map(carte).join("");
  }

  // ---------- événements ----------
  document.addEventListener("click", async (e) => {
    const pk = e.target.closest("[data-bkpick]");
    if (pk) { e.preventDefault(); const [id, ...r] = pk.dataset.bkpick.split(":"); const i = document.querySelector('[data-bk="' + id + ':dossier"]'); if (i) i.value = r.join(":"); return; }
    const sp = e.target.closest("[data-sp]");
    if (sp) {   // cases à cocher des prospects : ne pas ouvrir la fiche
      const c = e.target.closest("input[data-spk]"), all = e.target.closest("input[data-spall]");
      if (c) { c.checked ? selP.add(c.dataset.spk) : selP.delete(c.dataset.spk); majSel(); }
      else if (all) { filtrer().forEach((x) => (all.checked ? selP.add(x.id) : selP.delete(x.id))); return draw(); }
      else if (e.target === sp) { const i = sp.querySelector("input[data-spk]"); if (i) { i.checked = !i.checked; i.checked ? selP.add(i.dataset.spk) : selP.delete(i.dataset.spk); majSel(); } }
      return;
    }
    const t = e.target.closest("button,.kpi,tr.clk,a[data-opp],a[data-tabgo],.modal"); if (!t) return;
    if (tab === "reseaux" && soc) { cmpLire(); serSync(); }
    if (tab === "outils") kitLire();
    if (t.classList.contains("modal") && e.target !== t) return;
    if (t.tagName === "A") e.preventDefault();
    if (tab === "sauv" && bk) bkSync();
    const d = t.dataset;
    if (t.id === "out") { await api("logout", {}); csrf = null; return start(); }
    if (d.tab) { tab = d.tab; sel = null; if (tab === "secu") secu = null; return draw(); }
    if (d.svapp) { svApp = d.svapp; svMsg = ""; return draw(); }
    if (d.fs !== undefined) { filt.statut = d.fs; filt.archive = false; return draw(); }
    if (d.fa) { filt.archive = !filt.archive; filt.statut = ""; return draw(); }
    if (d.p) { sel = d.p; return draw(); }
    if (d.tabgo) { tab = d.tabgo; return draw(); }
    if (d.opp) { tab = "ventes"; sel = d.opp; return draw(); }
    if (d.copy) { try { await navigator.clipboard.writeText(d.copy); toast("Copié"); } catch (x) {} return; }
    const p = sel ? prospects.find((x) => x.id === sel) : null;
    switch (d.act) {
      case "doclink": { const r = await api("doc_link", { f: d.f, jours: 30 }); if (r.ok) { try { await navigator.clipboard.writeText(r.url); toast("Lien copié (valable " + r.jours + " jours)"); } catch (x) { prompt("Copiez ce lien :", r.url); } } else toast("Lien impossible"); return; }
      case "fsave": { const c = fLire(); const r = await api("form_save", { conf: c }); if (r.ok) { fconf = c; toast("Formulaires enregistrés"); } else toast(r.err && r.err.startsWith("email") ? "Adresse e-mail invalide" : "Enregistrement impossible"); return; }
      case "bksave": { const r = await api("bk_save", bkLire()); if (r.ok) { toast("Réglages enregistrés"); await bkCharger(); } else toast(r.err || "Enregistrement impossible"); return; }
      case "bkdetect": { const dos = (document.querySelector('[data-bk="' + d.id + ':dossier"]') || {}).value || ""; const r = await api("bk_detect", { id: d.id, dossier: dos }); bkcand[d.id] = r; draw(); if (r.erreur) toast(r.erreur); return; }
      case "bkdetectdb": { const dos = (document.querySelector('[data-bk="' + d.id + ':dossier"]') || {}).value || ""; if (!dos) { toast("Renseignez d'abord le dossier du site"); return; } const r = await api("bk_detect", { id: d.id, dossier: dos, appliquer: true }); if (r.db) { toast("Base détectée : " + r.db.name); await bkCharger(); } else toast(r.erreur || "Accès à la base non trouvés : saisissez-les à la main"); return; }
      case "bkrun": { const cur = bkLire(); await api("bk_save", cur); return bkRun(d.id, d.what); }
      case "bkall": { await api("bk_save", bkLire()); await bkCharger(); for (const id of Object.keys(bk.sites)) { if (bk.sites[id].dossier) await bkRun(id, "both"); } return; }
      case "bkdel": if (confirm("Supprimer cette sauvegarde ?")) { const r = await api("bk_delete", { nom: d.nom }); if (r.ok) { bk.liste = r.liste; draw(); } } return;
      case "bkrestore": if (confirm("Restaurer ce code ?\n\nLes fichiers du site seront remplacés par ceux de la sauvegarde (une sauvegarde de sécurité de l'état actuel est faite avant).")) { const r = await api("bk_restore", { nom: d.nom, confirme: true }); if (r.ok) { bk.liste = r.liste; draw(); toast(r.r.restaures + " fichiers restaurés"); } else toast(r.err || "Restauration impossible"); } return;
      case "apercu": { const r = await api("pack_apercu", { prod: d.prod, lang: d.lang, type: d.type }); if (r.ok) { apercu = r; draw(); } else toast("Aperçu impossible"); return; }
      case "apclose": apercu = null; return draw();
      case "packsend": { const pid = (document.querySelector('[data-pkp="' + d.prod + '"]') || {}).value, lg = (document.querySelector('[data-pkl="' + d.prod + '"]') || {}).value || "fr"; if (!pid) { toast("Choisissez un prospect"); return; }
        const pr = prospects.find((x) => x.id === pid); if (!confirm("Envoyer le pack " + NOMP[d.prod] + " (" + lg.toUpperCase() + ") à " + (pr ? pr.nom || pr.email : "ce prospect") + " ?")) return;
        const r = await api("pack_envoyer", { id: pid, prod: d.prod, lang: lg }); if (r.prospects) prospects = r.prospects; draw(); toast(r.ok ? "Pack envoyé" : "Envoi impossible (" + (r.err || "erreur") + ")"); return; }
      case "packsend2": { if (!p) return; const prod = $("#fpk").value, lg = $("#fpl").value; if (!prod) { toast("Choisissez un pack"); return; } if (!p.email) { toast("Ce prospect n'a pas d'adresse e-mail"); return; }
        const r = await api("pack_envoyer", { id: p.id, prod, lang: lg }); if (r.prospects) prospects = r.prospects; draw(); toast(r.ok ? "Pack envoyé" : "Envoi impossible (" + (r.err || "erreur") + ")"); return; }
      case "sqsave": { const c = {}; document.querySelectorAll("[data-sq]").forEach((e) => { const [id, f] = e.dataset.sq.split(":"), t2 = (c[id] = c[id] || { delais: [2, 7, 14] }); if (f === "actif" || f === "pack_auto") t2[f] = e.checked; else t2.delais[+f.slice(1)] = +e.value || 1; });
        const r = await api("seq_save", { conf: c }); if (r.ok) { seqconf = r.conf; toast("Relances enregistrées"); } else toast("Enregistrement impossible"); return; }
      case "seqstop": { if (!p) return; const r = await api("seq_etat", { id: p.id, act: "stop" }); if (r.prospects) { prospects = r.prospects; draw(); toast("Relances arrêtées"); } return; }
      case "paynew": payEd = payNouveau(); return draw();
      case "paycancel": payEd = null; return draw();
      case "paynewp": { if (!p) return; payEd = payNouveau({ client: p.societe || p.nom || p.email, email: p.email || "", prod: NOMP[p.app] ? p.app : "", langue: p.lang || "fr", pid: p.id }); tab = "paiements"; return draw(); }
      case "paycl": { const c = ((apps.etat[d.app] || {}).clients || []).find((x) => x.id === d.id); if (!c) return; const pr = prospects.find((x) => x.email && c.email && x.email.toLowerCase() === c.email.toLowerCase());
        payEd = payNouveau({ client: c.nom, email: c.email || "", prod: d.app, langue: (pr && pr.lang) || "fr", pid: pr ? pr.id : "", libelle: "Licence " + (NOMP[d.app] || d.app), du: today(), appId: d.app + "|" + c.id, appAct: "auto" }); tab = "paiements"; return draw(); }
      case "paysave": { payLire(); const e = payEd; if (!e.client.trim() || !(+e.montant > 0)) { toast("Indiquez le client et le montant"); return; }
        const r = await api("pay_save", { pay: e }); if (!r.ok) { toast("Enregistrement impossible : " + (r.err === "valeurs" ? "valeurs refusées" : r.err || "?")); return; }
        pay.paiements = r.paiements; prospects = r.prospects || prospects; if (com) com.licences = r.licences; payEd = null; draw(); toast("Paiement enregistré : " + r.recu.num);
        if (r.recu.email && confirm("Envoyer le reçu " + r.recu.num + " à " + r.recu.email + " ?")) { const q = await api("pay_send", { id: r.recu.id }); if (q.paiements) { pay.paiements = q.paiements; prospects = q.prospects || prospects; draw(); } toast(q.ok ? "Reçu envoyé" : "Envoi impossible"); }
        if (e.appId && e.appAct === "auto") { const [ap, cid] = e.appId.split("|"), c = ((apps.etat[ap] || {}).clients || []).find((x) => x.id === cid); if (c && e.au) {
          const jr = Math.max(1, Math.round((Date.parse(e.au) - Date.parse(today())) / 864e5));
          if (c.type === "essai") await appsAgir(ap, { type: "convertir", id: c.id, licence: jr > 200 ? "annuel" : "mensuel", fin: e.au }, "Convertir " + c.nom + " en licence payante jusqu'au " + e.au);
          else if (jr <= 400) await appsAgir(ap, { type: "prolonger", id: c.id, jours: jr }, "Prolonger " + c.nom + " de " + jr + " jours (jusqu'au " + e.au + ")"); } else if (!e.au) toast("Indiquez la date « au » pour activer la licence dans l'application"); }
        return; }
      case "paysend": { const r = await api("pay_send", { id: d.id }); if (r.paiements) { pay.paiements = r.paiements; prospects = r.prospects || prospects; draw(); } toast(r.ok ? "Reçu envoyé" : r.err === "email" ? "Pas d'adresse e-mail valide pour ce reçu" : "Envoi impossible"); return; }
      case "payvoid": { const m = prompt("Motif de l'annulation (obligatoire) ?"); if (!m || !m.trim()) return; const r = await api("pay_void", { id: d.id, motif: m }); if (r.paiements) { pay.paiements = r.paiements; draw(); toast("Reçu annulé"); } return; }
      case "paycsv": { const rows = [["N°", "Date", "Client", "E-mail", "Application", "Montant DA", "TVA %", "Mode", "Référence", "Du", "Au", "Désignation", "État", "Motif d'annulation"]].concat(pay.paiements.filter((x) => (!payF.mois || x.date.startsWith(payF.mois)) && (!payF.app || x.prod === payF.app)).map((x) => [x.num, x.date, x.client, x.email, x.prod, x.montant, x.tva, PAY_FMT(x.mode), x.ref, x.du, x.au, x.libelle, x.statut, x.motif]));
        const t = rows.map((r2) => r2.map((v) => '"' + String(v == null ? "" : v).replace(/"/g, '""').replace(/^([=+\-@])/, "'$1") + '"').join(",")).join("\n"); const a = document.createElement("a"); a.href = URL.createObjectURL(new Blob(["\ufeff" + t], { type: "text/csv" })); a.download = "paiements-" + today() + ".csv"; a.click(); return; }
      case "evalapp": { if (!p || !apps || !apps.apps[p.app]) return; const j = parseInt(prompt("Durée de l'évaluation en jours (1 à 60) ?", "14"), 10); if (!j) return; return appsAgir(p.app, { type: "evaluation", nom: p.societe || p.nom || p.email, email: p.email, jours: j }, "Évaluation de " + j + " j pour " + (p.societe || p.nom) + " (" + apps.apps[p.app] + ")"); }
      case "seqstart": { if (!p) return; const prod = $("#fpk").value || p.app; if (!PRODS.includes(prod)) { toast("Choisissez une application payante ou Darsy+"); return; } const r = await api("seq_etat", { id: p.id, act: "start", prod }); if (r.prospects) { prospects = r.prospects; draw(); toast("Relances lancées"); } return; }
      case "optout": if (p) return majP({ id: p.id, optout: !p.optout }, p.optout ? "Désinscription annulée" : "Marqué « STOP » : plus de messages automatiques");
      case "srsave": { if (await serSave(d.pr)) { draw(); toast("Série enregistrée"); } return; }
      case "srplan": { if (!(await serSave(d.pr))) return; const n = +((document.querySelector('[data-srn="' + d.pr + '"]') || {}).value) || 4; const r = await api("serie_planifier", { prod: d.pr, n }); if (r.posts) { soc.posts = r.posts; Object.assign(ser, r.series); draw(); } toast(r.ok ? r.crees + " publications planifiées dans le calendrier" : "Rien à planifier (aucune fonctionnalité activée ?)"); return; }
      case "srmove": { const it = ser[d.pr].items, i = +d.i, j = i + +d.d; if (j < 0 || j >= it.length) return; [it[i], it[j]] = [it[j], it[i]]; return draw(); }
      case "srreset": { const f = ser[d.pr].items.find((x) => x.id === d.id); if (f) { f.texte[ser[d.pr].conf.langue] = f.defaut[ser[d.pr].conf.langue]; draw(); } return; }
      case "rssave": { const n = d.net, g = (f) => (document.querySelector('[data-rs="' + n + ':' + f + '"]') || {}).value || ""; const r = await api("soc_reseau", { net: n, id: g("id").trim(), token: g("token").trim(), expire: g("expire") }); if (r.ok) { toast("Enregistré"); await socCharger(); } else toast(r.err === "jeton" ? "Jeton invalide" : r.err === "identifiant" ? "Identifiant invalide (chiffres)" : r.err === "date" ? "Date invalide" : "Enregistrement impossible"); return; }
      case "rstest": { toast("Test en cours…"); const r = await api("soc_reseau_test", { net: d.net }); toast(r.ok ? "Connexion OK : " + r.nom : r.err || "Échec du test"); return; }
      case "socsave": { const S = {}; document.querySelectorAll("[data-soc]").forEach((e) => { S[e.dataset.soc] = e.value; }); const of = {}; document.querySelectorAll("[data-of]").forEach((e) => { const [i, f] = e.dataset.of.split(":"); (of[i] = of[i] || {})[f] = e.value; });
        const r = await api("societe_save", { societe: S, offres: Object.values(of).filter((o) => (o.nom || "").trim()).map((o) => ({ nom: o.nom, prod: o.prod, prix: +o.prix || 0 })) }); if (r.ok) { com.societe = r.societe; com.offres = r.offres; draw(); toast("Enregistré"); } else toast("Enregistrement impossible"); return; }
      case "dvnew": dvEd = nouveauDevis(null); return draw();
      case "dvedit": { const x = com.devis.find((y) => y.id === d.id); if (x) { dvEd = JSON.parse(JSON.stringify(x)); draw(); } return; }
      case "dvcancel": dvEd = null; return draw();
      case "dvadd": dvLire(); dvEd.lignes.push({ d: "", q: 1, pu: 0 }); return draw();
      case "dvrm": dvLire(); dvEd.lignes.splice(+d.i, 1); if (!dvEd.lignes.length) dvEd.lignes.push({ d: "", q: 1, pu: 0 }); return draw();
      case "dvsave": case "dvsend": { dvLire(); const r = await api("devis_save", { devis: dvEd }); if (!r.ok) { toast("Enregistrement impossible"); return; } com.devis = r.devis; const sauve = com.devis.find((y) => y.num && (dvEd.id ? y.id === dvEd.id : y.client === dvEd.client && y.email === dvEd.email)) || com.devis[0];
        if (d.act === "dvsend") { const r2 = await api("devis_envoyer", { id: sauve.id }); if (r2.devis) com.devis = r2.devis; if (r2.prospects) prospects = r2.prospects; toast(r2.ok ? "Devis envoyé" : "Envoi impossible : " + (r2.err || "erreur")); } else toast("Devis enregistré"); dvEd = null; return draw(); }
      case "dvsend2": { if (!confirm("Envoyer ce devis au client ?")) return; const r = await api("devis_envoyer", { id: d.id }); if (r.devis) com.devis = r.devis; if (r.prospects) prospects = r.prospects; draw(); toast(r.ok ? "Devis envoyé" : "Envoi impossible : " + (r.err || "erreur")); return; }
      case "dvdel": { if (!confirm("Supprimer ce devis ?")) return; const r = await api("devis_delete", { id: d.id }); if (r.devis) { com.devis = r.devis; draw(); } return; }
      case "evalfiche": { if (!p) return; if (apps && p.app && apps.apps[p.app] && apps.etat[p.app] && apps.etat[p.app].ok && !clientsDe(p.email).length) { const j = parseInt(prompt("Durée de l'évaluation en jours (1 à 60) ?", "14"), 10); if (!j) return; return appsAgir(p.app, { type: "evaluation", nom: p.societe || p.nom || p.email, email: p.email, jours: j }, "Évaluation de " + j + " j pour " + (p.societe || p.nom) + " (" + apps.apps[p.app] + ")"); } const n = parseInt(prompt("Durée de l'évaluation en jours ?", "14"), 10); if (!(n > 0 && n < 400)) return; const d0 = new Date(), d1 = new Date(Date.now() + n * 864e5), iso = (d) => d.toISOString().slice(0, 10);
        lcEd = { id: "", client: p.nom || p.email, email: p.email || "", prod: PRODS.concat(Object.keys(NOMP)).includes(p.app) ? p.app : "siraj", type: "essai", debut: iso(d0), fin: iso(d1), montant: 0, langue: p.lang || "fr", rappel: true, notes: "Évaluation de " + n + " jours (demandée par le formulaire). Pour passer en payant : changer le type en mensuel ou annuel, la date de fin et le montant." };
        tab = "licences"; toast("Vérifiez la fiche puis enregistrez : le client sera rappelé 7 jours avant la fin"); return draw(); }
      case "devisfiche": if (p) { dvEd = nouveauDevis(p); tab = "devis"; return draw(); } return;
      case "secinit": { const r = await api("totp_init"); if (r.ok) { secuSetup = { secret: r.secret, uri: r.uri }; draw(); } return; }
      case "seccancel": secuSetup = null; return draw();
      case "secactive": { const r = await api("totp_active", { code: ($("#sccode").value || "").trim() }); if (r.ok) { secuSetup = null; secuCodes = r.codes; secu.totp = r.totp; secuCharger(); draw(); } else toast("Code incorrect : vérifiez l'heure du téléphone et recommencez"); return; }
      case "secdone": secuCodes = null; return draw();
      case "secnew": { const r = await api("totp_recup", { code: ($("#sccode").value || "").trim() }); if (r.ok) { secuCodes = r.codes; secu.totp = r.totp; secuCharger(); draw(); } else toast("Code incorrect"); return; }
      case "secoff": { if (!confirm("Désactiver la double authentification ?")) return; const r = await api("totp_off", { code: ($("#sccode").value || "").trim() }); if (r.ok) { secu.totp = r.totp; secuCharger(); draw(); toast("Double authentification désactivée"); } else toast("Code incorrect"); return; }
      case "kcapp": kcApp = d.id; kcMsg = ""; return draw();
      case "svconf": { const r = await api("sv_conf", { actif: $("#svact").checked, heure: $("#svh").value }); if (r.ok) { sva.conf = r.conf; toast("Programmateur enregistré"); } else toast("Heure invalide"); return draw(); }
      case "svref": svMsg = ""; return svCharger(true);
      case "svrun": { const esp = $("#svesp").value; svBusy = "run"; svMsg = ""; draw(); const r = await api("sv_run", { app: svApp, espace: esp }); svBusy = ""; svMsg = r.ok ? (r.n || 1) + " sauvegarde(s) faite(s)." : r.err === "2fa" ? "Active d'abord la double authentification (Réglages → Sécurité)." : "Échec : " + (r.err || "erreur"); await svCharger(true); return draw(); }
      case "svdl": { const r = await api("sv_lien", { app: svApp, id: d.id }); if (r.ok) { window.open(r.url, "_blank", "noopener"); toast("Lien à usage unique (5 minutes)"); } else toast(r.err === "2fa" ? "Double authentification requise" : "Lien impossible (" + (r.err || "erreur") + ")"); return; }
      case "svrest": {
        const x = (((sva.etat[svApp] || {}).lu || {}).liste || []).find((y) => y.id === d.id); if (!x) return;
        const nom = (prompt("RESTAURATION de l'espace « " + x.espace + " » (" + (x.portee === "editeur" ? "ÉDITEUR" : x.portee === "solo" ? "SOLO (comptes personnels)" : "entreprise") + ") de " + sva.apps[svApp] + " avec la sauvegarde du " + svDate(x.date) + ".\n\nLes données actuelles de cet espace seront remplacées (une sauvegarde « avant restauration » est faite juste avant).\n\nRetapez le nom exact de l'espace pour confirmer :") || "").trim();
        if (!nom) return; if (nom !== x.espace) return toast("Nom différent : restauration annulée");
        svBusy = "rest"; svMsg = "Restauration en cours…"; draw(); const r = await api("sv_restore", { app: svApp, id: d.id, espace: x.espace, confirme: nom }); svBusy = "";
        const E = { confirmation: "confirmation refusée (nom de l'espace non retapé)", espace_different: "le fichier vient d'un autre espace", espace: "le fichier vient d'un autre espace", application: "le fichier vient d'une autre application ou portée", portee: "portée refusée (jamais entreprise ↔ éditeur)", schema: "le fichier est plus récent que l'application", fichier: "fichier altéré (empreinte différente)", empreinte: "fichier altéré (empreinte différente)", espace_unique: "une seule restauration à la fois, sur un seul espace", valeurs: "valeurs refusées", id: "sauvegarde introuvable", sauvegarde: "sauvegarde introuvable", absent: "route absente dans l'application", "2fa": "double authentification requise" };
        svMsg = r.ok ? "Espace « " + x.espace + " » restauré. Sauvegarde de sécurité : " + (r.avant || "faite") + "." : "Restauration refusée : " + (E[r.err] || (/^refus_/.test(r.err || "") ? "refusée (" + r.err.slice(5) + ")" : r.err) || "erreur"); await svCharger(true); return draw(); }
      case "kcsync": await kcSync(d.id); return;
      case "kcsyncall": { kcMsg = ""; let t = ""; for (const id of kc.sync) { await kcSync(id); t += kcMsg + "\n"; } kcMsg = t.trim(); return draw(); }
      case "kctoksave": { const v = ($("#kctok").value || "").trim(); const r = await api("kit_token", { token: v }); if (r.ok) { toast(v ? "Jeton enregistré" : "Rien à enregistrer"); catCharger(); } else toast("Jeton invalide"); return; }
      case "kctokdel": { if (!confirm("Retirer le jeton GitHub ?")) return; await api("kit_token", { token: "" }); catCharger(); return; }
      case "kcvoir": { const items = kcItems(kcApp); kcVue = { items, i: Math.max(0, items.findIndex((x) => x.f === d.f)) }; kcCharge(); return; }
      case "kcclose": if (t.classList.contains("modal") && e.target !== t) return; kcVue = null; return draw();
      case "kcnav": { const v = kcVue; v.i = Math.max(0, Math.min(v.items.length - 1, v.i + Number(d.d))); kcCharge(); return; }
      case "kcdl": { const x = kcVue.items[kcVue.i]; if (x.k === "mail") { try { await navigator.clipboard.writeText(kcVue.texte || ""); toast("Texte copié"); } catch (z) { toast("Copie impossible"); } return; }
        const r = await api("doc_link", { f: x.f, jours: 1 }); if (r.ok) location.href = r.url; else toast("Lien impossible"); return; }
      case "kcprint": { const x = kcVue.items[kcVue.i]; const w = window.open("about:blank", "_blank");
        if (!w) { toast("Autorisez les fenêtres pour imprimer"); return; }
        if (x.k === "mail") { if (kcVue.html == null) { w.close(); return; } w.document.open(); w.document.write(kcVue.html); w.document.close(); w.focus(); setTimeout(() => { try { w.print(); } catch (z) {} }, 500); return; }
        const r = await api("doc_link", { f: x.f, jours: 1 }); if (!r.ok) { w.close(); toast("Lien impossible"); return; }
        w.location = r.url + (/\.pdf$/.test(x.f) ? "&v=1" : ""); return; }
      case "kapp": kitApp = d.id; kitJoint = []; return draw();
      case "kjoin": kitJoint = kitJoint.includes(d.f) ? kitJoint.filter((x) => x !== d.f) : kitJoint.concat(d.f); return draw();
      case "kjoinclr": kitJoint = []; return draw();
      case "kurl": try { await navigator.clipboard.writeText(d.u); toast("Lien copié"); } catch (x) { prompt("Copiez ce lien :", d.u); } return;
      case "kreseaux": tab = "reseaux"; if (["siraj", "sijil", "darsy", "horeca", "boutika", "pompa", "insaat", "domino"].includes(kitApp)) lib.prod = kitApp; return draw();
      case "kprev": { const r = await api("kit_mail", { f: d.f, prenom: kitDest.prenom, commerce: kitDest.commerce, docs: kitJoint }); if (r.ok) { apercu = { sujet: r.sujet || "Aperçu", html: r.format === "html" ? r.html : "<pre style=\"white-space:pre-wrap;font:15px/1.5 sans-serif;padding:16px\">" + esc(r.texte) + "</pre>" }; draw(); } else toast("Aperçu impossible"); return; }
      case "kcopy": { const r = await api("kit_mail", { f: d.f, prenom: kitDest.prenom, commerce: kitDest.commerce, docs: kitJoint }); if (!r.ok) return toast("Copie impossible");
        try { if (r.format === "html" && window.ClipboardItem) await navigator.clipboard.write([new ClipboardItem({ "text/html": new Blob([r.html], { type: "text/html" }), "text/plain": new Blob([r.texte], { type: "text/plain" }) })]); else await navigator.clipboard.writeText(r.texte); toast("Message copié : collez-le dans votre messagerie"); } catch (x) { prompt("Copiez ce message :", r.texte); } return; }
      case "ksend": { if (!/^\S+@\S+\.\S+$/.test(kitDest.a)) return toast("Saisissez d'abord l'adresse e-mail du destinataire");
        const m = kit.emails.find((x) => x.f === d.f) || {}; if (!confirm("Envoyer « " + (m.sujet || d.f) + " » à " + kitDest.a + " depuis " + m.app + "@jawladev.com" + (kitJoint.length ? " (avec " + kitJoint.length + " document(s)) ?" : " ?"))) return;
        const r = await api("kit_envoyer", { f: d.f, a: kitDest.a, prenom: kitDest.prenom, commerce: kitDest.commerce, id: kitDest.id, docs: kitJoint }); toast(r.ok ? "E-mail envoyé à " + kitDest.a : r.err === "limite" ? "Trop d'envois : patientez" : "Envoi impossible"); if (r.ok) { charger(); } return; }
      case "sasave": { const fetes = {}; document.querySelectorAll("[data-saf]").forEach((e) => { const k = e.dataset.saf, du = (document.querySelector(`[data-sadu="${k}"]`) || {}).value || "", au = (document.querySelector(`[data-saau="${k}"]`) || {}).value || ""; const o = {}; if (!e.checked) o.actif = false; if (du && au && du <= au) { o.du = du; o.au = au; } if (Object.keys(o).length) fetes[k] = o; });
        const conf = { actif: $("#saact").checked, guirlande: $("#sagl").checked, neige: $("#sane").checked, decalage: parseInt($("#sadec").value, 10) || 0, force: $("#saforce").value, fetes };
        const r = await api("saison_save", { conf }); if (r.ok) { toast(conf.actif ? "Thème saisonnier enregistré" : "Thème saisonnier désactivé"); sai = r.conf; draw(); } else toast("Enregistrement impossible"); return; }
      case "wasave": { const conf = { actif: $("#waact").checked, numero: $("#wanum").value, flottant: $("#wafl").checked, msg: { fr: $("#wafr").value, en: $("#waen").value, ar: $("#waar").value } };
        const r = await api("wa_save", { conf }); if (r.ok) { toast(conf.actif ? "WhatsApp activé sur la vitrine" : "WhatsApp désactivé"); wa = null; waCharger(); } else toast(r.err === "numero" ? "Numéro invalide (8 à 15 chiffres)" : "Enregistrement impossible"); return; }
      case "apeval": { const id = d.id, nom = prompt("Nom de l'entreprise ou de l'école ?"); if (!nom) return; const email = prompt("E-mail du responsable (il recevra l'invitation) ?"); if (!email) return; const j = parseInt(prompt("Durée de l'évaluation en jours (1 à 60) ?", "14"), 10); if (!j) return;
        return appsAgir(id, { type: "evaluation", nom, email, jours: j }, "Évaluation de " + j + " j pour " + nom + " (" + apps.apps[id] + ")"); }
      case "apact": { const c = ((apps.etat[d.app] || {}).clients || []).find((x) => x.id === d.id); if (!c) return; const t = d.t, base = { type: t, id: c.id }, nom = c.nom + " (" + apps.apps[d.app] + ")";
        if (t === "prolonger") { const j = parseInt(prompt("Prolonger de combien de jours ?", "14"), 10); if (!j) return; return appsAgir(d.app, Object.assign(base, { jours: j }), "Prolonger " + nom + " de " + j + " j"); }
        if (t === "convertir") { const ty = prompt("Type de licence : mensuel ou annuel ?", "annuel"); if (!["mensuel", "annuel"].includes(ty)) return; const fin = prompt("Date de fin (AAAA-MM-JJ) ?"); if (!/^\d{4}-\d{2}-\d{2}$/.test(fin || "")) return; const l = parseInt(prompt("Limite d'utilisateurs (vide = inchangée) ?", ""), 10) || 0;
          return appsAgir(d.app, Object.assign(base, { licence: ty, fin, limite: l }), "Convertir " + nom + " en " + ty + " jusqu'au " + fin); }
        return appsAgir(d.app, base, (t === "suspendre" ? "Suspendre " : "Réactiver ") + nom); }
      case "apref": { toast("Lecture en cours…"); const r = await appsCharger(d.id || "all"); draw(); toast(r.ok ? "Actualisé" : "Échec de la lecture"); return; }
      case "apcle": appsCle = d.id || ""; return draw();
      case "apcleok": { const v = ($("#apkey").value || "").trim(); if (v.length < 32) { toast("Clé trop courte (32 caractères minimum)"); return; } const r = await api("apps_cle", { app: d.id, cle: v }); if (r.ok) { appsCle = ""; await appsCharger(); draw(); toast(r.etat[d.id] && r.etat[d.id].ok ? "Connectée" : "Clé enregistrée : " + (APS_ERR[(r.etat[d.id] || {}).err] || "vérifiez l'API de l'application")); } else toast("Clé invalide"); return; }
      case "apclerm": { if (!confirm("Retirer la clé de cette application ?")) return; const r = await api("apps_cle", { app: d.id, cle: "" }); if (r.ok) { appsCle = ""; await appsCharger(); draw(); toast("Clé retirée"); } return; }
      case "lcnew": lcEd = { id: "", client: "", email: "", prod: "siraj", type: "essai", debut: new Date().toISOString().slice(0, 10), fin: "", montant: 0, langue: "fr", rappel: true, notes: "" }; return draw();
      case "lcedit": { const x = com.licences.find((y) => y.id === d.id); if (x) { lcEd = Object.assign({}, x); draw(); } return; }
      case "lccancel": lcEd = null; return draw();
      case "lcsave": { const o = { id: lcEd.id, client: $("#lcclient").value, email: $("#lcmail").value, prod: $("#lcprod").value, type: $("#lctype").value, debut: $("#lcdebut").value, fin: $("#lcfin").value, montant: +$("#lcmont").value || 0, langue: $("#lclang").value, rappel: $("#lcrap").checked, notes: $("#lcnotes").value, statut: "actif" };
        if (!o.client.trim()) { toast("Indiquez le client"); return; } const r = await api("lic_save", { lic: o }); if (r.ok) { com.licences = r.licences; lcEd = null; draw(); toast("Enregistré"); } else toast("Enregistrement impossible"); return; }
      case "lcdel": { if (!confirm("Supprimer cette ligne ?")) return; const r = await api("lic_delete", { id: d.id }); if (r.licences) { com.licences = r.licences; draw(); } return; }
      case "tgsave": { const r = await api("soc_compte", { token: $("#tgtok").value.trim(), chat: $("#tgchat").value.trim() }); if (r.ok) { toast("Telegram enregistré"); await socCharger(); } else toast(r.err === "jeton" ? "Jeton invalide (format 123456789:AA…)" : r.err === "canal" ? "Canal invalide (@nom_du_canal)" : "Enregistrement impossible"); return; }
      case "tgtest": { toast("Test en cours…"); const r = await api("soc_test", { message: !!d.msg }); toast(r.ok ? "Connexion OK : bot @" + r.bot + " → " + r.canal : r.err || "Échec du test"); return; }
      case "usemedia": cmp.media = d.m; cmp.prod = cmp.prod || lib.prod; return draw();
      case "usetext": { const tx = ((window.TEXTES_RESEAUX[lib.prod] || {})[lib.lang] || [])[+d.i]; if (!tx) return; cmp.texte = tx[1]; cmp.prod = lib.prod; cmp.lang = lib.lang; cmp.id = ""; if (!cmp.media) cmp.media = "image:" + lib.prod + "/carre-" + lib.lang + ".jpg"; draw(); const el = $("#ctx"); if (el) el.scrollIntoView({ behavior: "smooth", block: "center" }); return; }
      case "copytext": { const tx = ((window.TEXTES_RESEAUX[lib.prod] || {})[lib.lang] || [])[+d.i]; if (!tx) return; try { await navigator.clipboard.writeText(texteFinal({ texte: tx[1], prod: lib.prod }, "social")); toast("Texte copié"); } catch (x) {} return; }
      case "postnew": cmp = { id: "", texte: "", prod: "", media: "", cibles: ["telegram"], quand: "", lang: "fr" }; return draw();
      case "postedit": { const q = soc.posts.find((x) => x.id === d.id); if (!q) return; cmp = { id: q.id, texte: q.texte, prod: q.prod || "", media: q.media ? q.media.type + ":" + q.media.key : "", cibles: q.cibles.slice(), quand: dtLocal(q.quand), lang: "fr" }; draw(); const el = $("#ctx"); if (el) el.scrollIntoView({ behavior: "smooth", block: "center" }); return; }
      case "postdraft": { const q = await postSave("brouillon"); if (q) toast("Brouillon enregistré"); return; }
      case "postplan": { if (!cmp.quand) { toast("Choisissez la date et l'heure"); return; } const q = await postSave("programme"); if (q) toast("Publication programmée"); return; }
      case "postnow": { const q = await postSave("brouillon", true); if (!q) return; toast("Publication en cours…"); const r = await api("post_publish", { id: q.id }); if (r.posts) soc.posts = r.posts; draw(); toast(r.ok ? "Publié" : "Problème : " + (r.err || "voir le détail du calendrier")); return; }
      case "postpub": { if (!confirm("Publier maintenant ?")) return; toast("Publication en cours…"); const r = await api("post_publish", { id: d.id }); if (r.posts) soc.posts = r.posts; draw(); toast(r.ok ? "Publié" : "Problème : " + (r.err || "voir le détail")); return; }
      case "postdel": { if (!confirm("Supprimer cette publication ?")) return; const r = await api("post_delete", { id: d.id }); if (r.posts) { soc.posts = r.posts; draw(); } return; }
      case "postfait": { const r = await api("post_fait", { id: d.id, net: d.net }); if (r.posts) { soc.posts = r.posts; draw(); toast("Marqué comme publié"); } return; }
      case "plan4": { const lg = $("#plang").value, nets = [...document.querySelectorAll("[data-pnet]")].filter((e) => e.checked).map((e) => e.dataset.pnet); if (!nets.length) { toast("Choisissez au moins un réseau"); return; }
        const dt = new Date(); dt.setHours(10, 0, 0, 0); dt.setDate(dt.getDate() + 1); while (dt.getDay() !== 2) dt.setDate(dt.getDate() + 1); let n = 0;
        for (let w = 0; w < 4; w++) { const prod = PRODS_RES[w % 3], tx = (window.TEXTES_RESEAUX[prod] || {})[lg] || []; for (let k = 0; k < 3; k++) { const day = new Date(dt); day.setDate(dt.getDate() + w * 7 + k * 2);
          const r = await api("post_save", { post: { texte: (tx[k] || tx[0])[1], prod, media: { type: "image", key: prod + "/carre-" + lg + ".jpg" }, cibles: nets, quand: Math.floor(day.getTime() / 1000), statut: "programme" } }); if (r.ok) { soc.posts = r.posts; n++; } } }
        draw(); toast(n + " publications planifiées"); return; }
      case "qrpng": return qrTelecharge(d.url, "png");
      case "qrsvg": return qrTelecharge(d.url, "svg");
      case "all": return verifierTout();
      case "chk": return verifier(d.id);
      case "tkadd": { const i = $('[data-newtk="' + d.id + '"]'); if (i.value.trim()) { A(d.id).taches.push({ t: i.value.trim().slice(0, 200), fait: false }); save(); draw(); } return; }
      case "tkdel": { const [id, i] = d.id.split(":"); A(id).taches.splice(+i, 1); save(); return draw(); }
      case "newp": { const r = await api("prospect_save", { prospect: { nom: "Nouveau prospect", statut: "nouveau" } }); if (r.ok) { prospects.unshift(r.prospect); sel = r.prospect.id; draw(); } return; }
      case "close": sel = null; return draw();
      case "selq": { const f = QSEL[d.q][1], L = filtrer(); prospects.forEach((x) => { if (f(x, L)) selP.add(x.id); }); if (d.q === "archives" && !filt.archive) { filt.archive = true; filt.statut = ""; } return draw(); }
      case "selclear": selP.clear(); return draw();
      case "selarch": { const ids = [...selP]; if (!ids.length) return; const r = await api("prospect_bulk", { ids, op: "archive" }); if (r.ok) { prospects.forEach((x) => { if (selP.has(x.id)) x.archive = true; }); selP.clear(); toast(r.n + " fiche(s) archivée(s)"); draw(); } else toast("Archivage impossible"); return; }
      case "seldel": {
        const ids = [...selP]; if (!ids.length) return;
        const txt = "Supprimer définitivement " + ids.length + " fiche(s) prospect (historique compris) ?\n\nCette action est irréversible. Pensez à « Exporter CSV » avant.";
        if (ids.length > 5) { if ((prompt(txt + "\n\nTapez SUPPRIMER pour confirmer :") || "").trim() !== "SUPPRIMER") return toast("Suppression annulée"); } else if (!confirm(txt)) return;
        const r = await api("prospect_bulk", { ids, op: "delete" });
        if (r.ok) { prospects = prospects.filter((x) => !selP.has(x.id)); if (selP.has(sel)) sel = null; selP.clear(); toast(r.n + " fiche(s) supprimée(s)"); draw(); } else toast("Suppression impossible");
        return;
      }
      case "csv": return csv();
      case "savep": return majP(lire());
      case "arch": if (p) return majP({ id: p.id, archive: !p.archive }, p.archive ? "Désarchivé" : "Archivé"); return;
      case "delp": if (p && confirm("Supprimer définitivement cette fiche ?")) { await api("prospect_delete", { id: p.id }); prospects = prospects.filter((x) => x.id !== p.id); sel = null; draw(); } return;
      case "addh": { const n = $("#nh").value.trim(); if (n) return majP({ id: sel, note_hist: n }, "Note ajoutée"); return; }
      case "send": { const r = await api("envoyer", { id: sel, de: $("#de").value, a: (lire().email || "").trim(), sujet: $("#sj").value, texte: $("#tx").value }); toast(r.ok ? "E-mail envoyé" : "Envoi impossible (" + (r.err || "erreur") + ")"); if (r.ok) charger2(); return; }
    }
  });
  async function charger2() { const r = await api("etat"); if (r.ok) { prospects = r.prospects || []; draw(); } }
  // Infobulle de la demande du prospect (flottante : jamais coupée par un tableau)
  (() => { let box = null; const montre = (e) => { const t = e.target.closest && e.target.closest(".tipb"); if (!t) return; box = box || document.body.appendChild(Object.assign(document.createElement("div"), { id: "tipbox" })); box.textContent = t.dataset.t; box.style.display = "block"; const r = t.getBoundingClientRect(), w = box.offsetWidth; box.style.left = Math.max(8, Math.min(innerWidth - w - 8, r.left)) + "px"; box.style.top = (r.bottom + 6 + box.offsetHeight > innerHeight ? Math.max(8, r.top - box.offsetHeight - 6) : r.bottom + 6) + "px"; };
    document.addEventListener("mouseover", montre); document.addEventListener("focusin", montre); const cache = () => { if (box) box.style.display = "none"; }; document.addEventListener("mouseout", (e) => { if (e.target.closest && e.target.closest(".tipb")) cache(); }); document.addEventListener("focusout", cache); document.addEventListener("scroll", cache, true); })();
  document.addEventListener("change", (e) => {
    const t = e.target, d = t.dataset;
    if (tab === "reseaux" && soc && t.id !== "cprod") { cmpLire(); serSync(); }
    if (t.id === "kdpro") { const x = prospects.find((p) => p.id === t.value); kitDest = x ? { id: x.id, a: x.email || "", prenom: String(x.nom || "").split(" ")[0], commerce: x.societe || "" } : { a: "", prenom: "", commerce: "", id: "" }; return draw(); }
    if (t.id === "pfm") { payF.mois = t.value; return draw(); }
    if (t.id === "pfa") { payF.app = t.value; return draw(); }
    if (d.pf === "email" || d.pf === "prod") { payLire(); return draw(); }
    if (t.id === "apfa") { appsF.app = t.value; return draw(); }
    if (t.id === "apfe") { appsF.etat = t.value; return draw(); }
    if (t.id === "dk") { if (t.value !== "") { const x = DOCS[+t.value]; t.value = ""; api("doc_link", { f: x.f, jours: 30 }).then((r) => { if (r.ok) { const tx = $("#tx"); tx.value = tx.value.replace(/\s*$/, "") + "\n\n" + x.app + " — " + x.label + " (lien valable " + r.jours + " jours) : " + r.url + "\n"; } else toast("Lien impossible"); }); } return; }
    if (d.demo) { A(d.demo).demo = t.checked; save(); return draw(); }
    if (d.sr && d.sr.endsWith(":langue")) return draw();
    if (d.dvs) { api("devis_statut", { id: d.dvs, statut: t.value }).then((r) => { if (r.devis) { com.devis = r.devis; draw(); } }); return; }
    if (t.id === "dvoffre" && t.value !== "") { dvLire(); const o = com.offres[+t.value]; dvEd.lignes = dvEd.lignes.filter((l) => l.d.trim() || l.pu); dvEd.lignes.push({ d: o.nom, q: 1, pu: o.prix }); if (!dvEd.prod && o.prod) dvEd.prod = o.prod; return draw(); }
    if (d.lib) { lib[d.lib] = t.value; return draw(); }
    if (t.id === "cprod") { cmpLire(); return draw(); }
    if (d.lien) { lienSel[d.lien] = t.value; return draw(); }
    if (d.tk) { const [id, i] = d.tk.split(":"); A(id).taches[+i].fait = t.checked; save(); return draw(); }
    if (d.kit) { const [id, k] = d.kit.split(":"); A(id)[k].etat = t.value; if (t.value === "jour") A(id)[k].date = today(); save(); return draw(); }
    if (d.kd) { const [id, k] = d.kd.split(":"); A(id)[k].date = t.value; save(); return; }
  });
  start();
})();
