// Baukasten „Angebot zusammenstellen“. Pakete bleiben ganz, einzelne Speisen gehen in halben Schritten, Baukästen fragen ihre Wahlgruppen ab.
            document.querySelectorAll('[data-pt-baukasten]').forEach(function (block) {
                var D = JSON.parse(block.querySelector('script').textContent), w = block.querySelector('.pt-wide');
                var pax = D.gaeste, ab = null, bis = null, korb = [], suche = '', alles = false, tags = [], uhr = null, lauf = 0;
                var euro = function (n) { return n.toLocaleString('de-DE', { style: 'currency', currency: 'EUR' }); };
                var zahl = function (n) { return n.toLocaleString('de-DE'); };
                var neu = function (art, text, klasse) {
                    var e = document.createElement(art);
                    if (text !== undefined && text !== null) { e.textContent = text; }
                    if (klasse) { e.className = klasse; }
                    if (art === 'button') { e.type = 'button'; }
                    return e;
                };
                var ART = { paket: 'Paket, bleibt zusammen', speise: 'Einzelne Speise', baukasten: 'Baukasten zum Auswählen' };
                var artText = function (e) {
                    if (e.art !== 'module') { return ART[e.art]; }
                    return e.regel === 'je_gang' ? 'Je Gang ein Paket wählen' : 'Pakete frei kombinieren' + (e.min > 1 ? ', mindestens ' + e.min : '');
                };
                var von = {};
                D.wahl.forEach(function (e) { von[e.id] = e; });

                // Auswahl übersteht das Neuladen der Seite, bleibt aber in diesem Browser-Fenster
                var ablage = 'pt-baukasten:' + location.pathname;
                var merke = function () { try { sessionStorage.setItem(ablage, JSON.stringify({ pax: pax, von: ab, bis: bis, korb: korb })); } catch (x) { /* gesperrter Speicher: nur ohne Merken */ } };
                try {
                    var alt = JSON.parse(sessionStorage.getItem(ablage) || 'null');
                    if (alt) { pax = alt.pax; if (D.budget) { ab = alt.von || null; bis = alt.bis || null; } korb = alt.korb.filter(function (x) { return von[x.id]; }); }
                } catch (x) { korb = []; }

                var imKorb = function (id) { return korb.filter(function (x) { return x.id === id; })[0]; };
                var preis = function (x) {
                    var e = von[x.id];
                    if (!e.g) { return e.p * x.je; }
                    return (e.art === 'module' ? 0 : e.p) + e.g.reduce(function (s, g) { return s + g.w.reduce(function (t, o) { return t + (x.wahl.indexOf(o[0]) >= 0 ? o[2] : 0); }, 0); }, 0);
                };
                // Wie viele Pakete fehlen noch, bis die Zusammenstellung zählt? Alles andere ist immer vollständig.
                var fehlt = function (x) {
                    var e = von[x.id];
                    return (e.g || []).reduce(function (s, g) { return s + (g.z ? 0 : Math.max(0, g.n - g.w.filter(function (o) { return x.wahl.indexOf(o[0]) >= 0; }).length)); }, 0);
                };
                var hinweis = function (x) { var n = fehlt(x); return 'Noch ' + n + (von[x.id].art === 'module' ? (n === 1 ? ' Paket' : ' Pakete') : (n === 1 ? ' Speise' : ' Speisen')) + ' wählen, dann zählt der Preis.'; };
                // Budget je Gast (Verkauf netto) für das ganze Angebot: die Liste zeigt nur, was noch hineinpasst
                var grenzen = function () { return ab !== null && bis !== null && ab > bis ? [bis, ab] : [ab, bis]; };
                var jeGast = function () { return korb.reduce(function (s, x) { return s + (fehlt(x) ? 0 : preis(x)); }, 0); };
                var rest = function () { return Math.round((grenzen()[1] - jeGast()) * 100) / 100; };
                var kurz = function (n) { return n.toLocaleString('de-DE', { minimumFractionDigits: n % 1 ? 2 : 0 }); };
                var budgetText = function () {
                    var g = grenzen();
                    return g[0] === null && g[1] === null ? '' : (g[0] === null ? 'bis ' : g[1] === null ? 'ab ' : kurz(g[0]) + '–') + kurz(g[1] === null ? g[0] : g[1]) + ' €';
                };
                var budgetStand = function (n) {
                    var g = grenzen();
                    if (g[1] !== null && n > g[1] + .004) { return euro(n - g[1]) + ' über dem Budget (' + budgetText() + ' je Gast)'; }
                    if (g[0] !== null && n < g[0] - .004) { return 'Noch ' + euro(g[0] - n) + ' je Gast bis zum Budget (' + budgetText() + ')'; }
                    return 'Im Budget (' + budgetText() + ' je Gast)' + (g[1] !== null && g[1] - n > .004 ? ', noch ' + euro(g[1] - n) + ' frei' : '');
                };
                var anfangsWahl = function (e) { if (e.regel === 'frei') { return []; }  var a = []; (e.g || []).forEach(function (g) { if (!g.z) { g.w.slice(0, g.n).forEach(function (o) { a.push(o[0]); }); } }); return a; };

                // ── Kopf ──
                w.appendChild(neu('h2', D.titel, 'pt-finder-titel'));
                var felder = neu('div', null, 'pt-finder-felder');
                var feld = function (text, e) { var l = neu('label', text); l.appendChild(e); felder.appendChild(l); return e; };
                var gi = feld('Gäste', neu('input'));
                gi.type = 'number'; gi.min = 1; gi.max = 5000; gi.inputMode = 'numeric'; gi.value = pax;
                var si = feld('Suchen', neu('input'));
                si.type = 'search'; si.placeholder = 'z. B. Sandwich, Kuchen, Lachs';
                si.addEventListener('input', function () { suche = si.value.trim().toLowerCase(); alles = false; liste(); });
                gi.addEventListener('input', function () { pax = Math.max(1, Math.min(5000, parseInt(gi.value, 10) || 1)); merke(); summe(); });
                w.appendChild(felder);

                // ── Filterzeile: je Gruppe ein Knopf, der seine Auswahl aufklappt (Handy: von unten). Gewähltes steht im Knopf. ──
                var orte = D.wahl.map(function (e) { return e.b; }).filter(function (b, i, a) { return b && a.indexOf(b) === i; });
                var filter = (D.bereich && orte.length > 1 ? [{ key: 'bereich', titel: 'Bereich', tags: orte, eins: true }] : []).concat(D.budget ? [{ key: 'budget', titel: 'Budget', tags: [], budget: true }] : [], D.tags);
                var leiste = neu('div', null, 'pt-bk-filter'), grund = neu('div', null, 'pt-bk-grund'), offenerFilter = null;
                leiste.setAttribute('role', 'group');
                leiste.setAttribute('aria-label', 'Filter');
                grund.hidden = true;
                var klappe = function (f) {
                    filter.forEach(function (x) { x.feld.hidden = x !== f; x.knopf.setAttribute('aria-expanded', x === f ? 'true' : 'false'); });
                    if (!f && offenerFilter && offenerFilter.feld.contains(document.activeElement)) { offenerFilter.knopf.focus(); }
                    offenerFilter = f;
                    grund.hidden = !f;
                    if (f) {   // am rechten Rand nach links aufklappen
                        f.feld.classList.remove('pt-bk-links');
                        f.feld.classList.toggle('pt-bk-links', f.feld.getBoundingClientRect().right > document.documentElement.clientWidth - 12);
                    }
                };
                filter.forEach(function (f, i) {
                    var huelle = neu('div', null, 'pt-bk-filter-gruppe'), kopf = neu('div', null, 'pt-bk-filter-kopf'), optionen = neu('div', null, 'pt-bk-optionen');
                    f.knopf = neu('button', null, 'pt-bk-filter-knopf');
                    f.feld = neu('div', null, 'pt-bk-feld');
                    f.feld.id = 'pt-bk-filter-' + i;
                    f.feld.hidden = true;
                    f.feld.setAttribute('role', 'dialog');
                    f.feld.setAttribute('aria-label', f.titel);
                    f.knopf.setAttribute('aria-controls', f.feld.id);
                    f.knopf.addEventListener('click', function (e) { e.stopPropagation(); klappe(offenerFilter === f ? null : f); });
                    f.fertig = neu('button', null, 'pt-bk-fertig');
                    f.fertig.addEventListener('click', function () { klappe(null); });
                    if (f.budget) {
                        optionen.className = 'pt-bk-budget';
                        f.eingaben = ['von', 'bis'].map(function (name) {
                            var l = neu('label', name), i = neu('input');
                            i.type = 'number'; i.min = 0; i.max = 9999; i.step = 'any'; i.inputMode = 'decimal'; i.placeholder = '€';
                            i.setAttribute('aria-label', 'Budget je Gast ' + name + ', in Euro');
                            i.value = (name === 'von' ? ab : bis) || '';
                            i.addEventListener('input', function () {
                                var n = parseFloat(i.value) > 0 ? parseFloat(i.value) : null;
                                if (name === 'von') { ab = n; } else { bis = n; }
                                alles = false;
                                neuZeichnen();
                            });
                            l.appendChild(i);
                            optionen.appendChild(l);
                            return i;
                        });
                        optionen.appendChild(neu('p', 'Euro je Gast, netto, für das ganze Angebot. Die Liste zeigt, was noch hineinpasst.'));
                    }
                    f.tags.forEach(function (wert) {
                        var t = { g: f.key, wert: wert, an: false, k: neu('button', null, 'pt-bk-option'), n: neu('span') };
                        t.k.append(neu('b', wert), t.n);
                        t.k.addEventListener('click', function () {
                            var an = !t.an;
                            if (f.eins) { tags.forEach(function (x) { if (x.g === f.key) { x.an = false; } }); }
                            t.an = an;
                            alles = false;
                            liste();
                        });
                        optionen.appendChild(t.k);
                        tags.push(t);
                    });
                    kopf.appendChild(neu('b', f.titel));
                    f.feld.append(kopf, optionen, f.fertig);
                    huelle.append(f.knopf, f.feld);
                    leiste.appendChild(huelle);
                });
                var leeren = neu('button', 'Zurücksetzen', 'pt-bk-filter-weg');
                leeren.addEventListener('click', function () { tags.forEach(function (x) { x.an = false; }); ab = bis = null; filter.forEach(function (f) { (f.eingaben || []).forEach(function (i) { i.value = ''; }); }); suche = si.value = ''; alles = false; klappe(null); neuZeichnen(); });
                leiste.appendChild(leeren);
                grund.addEventListener('click', function () { klappe(null); });
                document.addEventListener('click', function (e) { if (offenerFilter && !leiste.contains(e.target)) { klappe(null); } });
                document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && offenerFilter) { klappe(null); } });
                w.append(leiste, grund);
                var raster = neu('div', null, 'pt-bk-raster'), links = neu('div'), karte = neu('div', null, 'pt-finder-kalk pt-bk-summe');
                karte.setAttribute('aria-live', 'polite');
                raster.append(links, karte);
                w.appendChild(raster);

                // ── Liste ──
                var hat = function (e, g, wert) { return g === 'bereich' ? e.b === wert : (e.tags[g] || []).indexOf(wert) >= 0; };
                var passt = function (e, ohne) {
                    if (grenzen()[1] !== null && !imKorb(e.id) && e.p > rest() + .004) { return false; }
                    var wahl = {};
                    tags.forEach(function (t) { if (t.an && t.g !== ohne) { (wahl[t.g] = wahl[t.g] || []).push(t.wert); } });
                    return (!suche || (e.n + ' ' + e.k + ' ' + (e.s || '')).toLowerCase().indexOf(suche) >= 0)
                        && Object.keys(wahl).every(function (g) { return wahl[g].some(function (x) { return hat(e, g, x); }); });
                };
                var knopf = function (text, name, tun) { var k = neu('button', text, 'pt-bk-knopf'); k.setAttribute('aria-label', text + ': ' + name); k.addEventListener('click', tun); return k; };
                var entferne = function (x) { korb = korb.filter(function (y) { return y !== x; }); neuZeichnen(); };
                var menge = function (x) {
                    var d = neu('div', null, 'pt-bk-menge'), weniger = neu('button', '−'), mehr = neu('button', '+');
                    weniger.setAttribute('aria-label', 'Weniger: ' + von[x.id].n);
                    mehr.setAttribute('aria-label', 'Mehr: ' + von[x.id].n);
                    weniger.addEventListener('click', function () { x.je -= .5; if (x.je <= 0) { entferne(x); } else { neuZeichnen(); } });
                    mehr.addEventListener('click', function () { x.je = Math.min(20, x.je + .5); neuZeichnen(); });
                    d.append(weniger, neu('span', zahl(x.je) + ' je Gast'), mehr);
                    return d;
                };
                var speisen = function (ziel, namen) { (namen || []).forEach(function (n) { ziel.appendChild(neu('small', n, 'pt-bk-speise')); }); };
                var offenInhalt = {};   // aufgeklappte „Was ist drin?“ überstehen das Neuzeichnen
                var inhaltVon = function (e) {
                    var d = neu('details', null, 'pt-bk-inhalt');
                    d.open = !!offenInhalt[e.id];
                    d.appendChild(neu('summary', 'Was ist drin?'));
                    e.d.forEach(function (t) { var a = neu('div'); if (t[0]) { a.appendChild(neu('b', t[0])); } speisen(a, t[1]); d.appendChild(a); });
                    d.addEventListener('toggle', function () { offenInhalt[e.id] = d.open; });
                    return d;
                };
                // Aufpreis bei Baukästen, voller Preis bei Paketen eines Formats
                var optionPreis = function (e, o) { return e.art === 'module' ? euro(o[2]) : o[2] ? (o[2] > 0 ? '+' : '') + euro(o[2]) : ''; };
                var gewaehlt = function (x, g) { return g.w.filter(function (o) { return x.wahl.indexOf(o[0]) >= 0; }); };

                // ── Auswahlblatt: ein Fenster für alle Wahlgruppen, am Handy von unten. Eine Wahl schließt es, mehrere bestätigt der Knopf. ──
                var blatt = neu('dialog', null, 'pt-bk-blatt');
                w.appendChild(blatt);
                blatt.addEventListener('click', function (e) { if (e.target === blatt) { blatt.close(); } });
                var waehle = function (x, nr) {
                    var e = von[x.id], g = e.g[nr], frei = e.regel === 'frei', eins = !frei && g.n === 1, ort = null;
                    var kopf = neu('div', null, 'pt-bk-blatt-kopf'), titel = neu('h3', frei ? e.n : g.t), stand = neu('p'), inhalt = neu('div', null, 'pt-bk-blatt-liste'), fertig = neu('button', null, 'pt-bk-blatt-fertig'), zu = neu('button', '×', 'pt-bk-blatt-zu');
                    var knoepfe = [];
                    zu.setAttribute('aria-label', 'Schließen');
                    stand.setAttribute('role', 'status');
                    [zu, fertig].forEach(function (k) { k.addEventListener('click', function () { blatt.close(); }); });
                    var zeig = function () {
                        var da = gewaehlt(x, g).length, offen = g.z ? 0 : Math.max(0, g.n - da);
                        stand.textContent = eins ? (g.z ? 'Zusatz, eine Wahl oder ohne' : 'Eine Wahl') : da + ' gewählt, ' + (frei ? (g.n > 1 ? 'mindestens ' : 'ab ') : 'genau ') + g.n;
                        fertig.textContent = offen ? 'Noch ' + offen + ' wählen' : 'Fertig, ' + euro(preis(x)) + ' je Gast';
                        fertig.classList.toggle('pt-bk-blatt-offen', offen > 0);
                        knoepfe.forEach(function (k) {
                            var an = k.nr === null ? da === 0 : x.wahl.indexOf(k.nr) >= 0;
                            k.k.setAttribute('aria-pressed', an ? 'true' : 'false');
                            k.k.disabled = !frei && !eins && !an && da >= g.n;
                        });
                    };
                    var option = function (o) {
                        var k = neu('button', null, 'pt-bk-option' + (eins ? ' pt-bk-rund' : '')), text = neu('b', o ? (o[3] ? o[1].replace(' (' + o[3] + ')', '') : o[1]) : 'Ohne');
                        if (o) { speisen(text, o[4]); }
                        k.append(text, neu('span', o ? optionPreis(e, o) : ''));
                        k.addEventListener('click', function () {
                            var an = o && x.wahl.indexOf(o[0]) >= 0;
                            if (eins) { var alle = g.w.map(function (y) { return y[0]; }); x.wahl = x.wahl.filter(function (i) { return alle.indexOf(i) < 0; }); if (o) { x.wahl.push(o[0]); } }
                            else if (an) { x.wahl = x.wahl.filter(function (i) { return i !== o[0]; }); }
                            else { x.wahl.push(o[0]); }
                            zeig();
                            neuZeichnen();
                            if (eins) { blatt.close(); }
                        });
                        knoepfe.push({ k: k, nr: o ? o[0] : null });
                        inhalt.appendChild(k);
                    };
                    if (eins && g.z) { option(null); }
                    g.w.forEach(function (o) {
                        if (o[3] && o[3] !== ort) { ort = o[3]; inhalt.appendChild(neu('h4', ort)); }
                        option(o);
                    });
                    kopf.append(titel, zu, stand);
                    blatt.textContent = '';
                    blatt.setAttribute('aria-label', titel.textContent);
                    blatt.append(kopf, inhalt);
                    if (!eins) { blatt.appendChild(fertig); }
                    // Die Liste dahinter wird neu gezeichnet: beim Schließen den Knopf an derselben Stelle wiederfinden
                    blatt.onclose = function () { var k = links.querySelector('[data-pt-wahl="' + x.id + '/' + nr + '"]'); if (k) { k.focus({ preventScroll: true }); } };
                    zeig();
                    blatt.showModal();
                    var erste = inhalt.querySelector('[aria-pressed="true"]');
                    if (erste) { erste.scrollIntoView({ block: 'center' }); }
                };
                var gruppen = function (x) {
                    var d = neu('div', null, 'pt-bk-gruppen'), e = von[x.id], frei = e.regel === 'frei';
                    e.g.forEach(function (g, nr) {
                        var da = gewaehlt(x, g), feld = neu('div', null, 'pt-bk-wahl'), k = neu('button', null, 'pt-bk-wahl-knopf'), text = neu('span');
                        k.setAttribute('data-pt-wahl', x.id + '/' + nr);
                        k.setAttribute('aria-haspopup', 'dialog');
                        var zeile = neu('small', frei ? (da.length ? da.length + (da.length === 1 ? ' Paket' : ' Pakete') : 'Pakete') : g.t + (g.z ? ' (Zusatz)' : ''));
                        zeile.appendChild(neu('em', da.length ? 'Ändern' : 'Wählen'));
                        text.appendChild(zeile);
                        if (!da.length) { text.appendChild(neu('b', g.z ? 'Ohne' : 'Bitte wählen')); }
                        da.forEach(function (o) { var z = neu('b', o[1]); z.appendChild(neu('i', optionPreis(e, o))); text.appendChild(z); speisen(text, o[4]); });
                        k.appendChild(text);
                        k.addEventListener('click', function () { waehle(x, nr); });
                        feld.appendChild(k);
                        d.appendChild(feld);
                    });
                    if (fehlt(x)) { d.appendChild(neu('p', hinweis(x), 'pt-bk-offen')); }
                    return d;
                };
                var liste = function () {
                    var t = D.wahl.filter(function (e) { return passt(e); }), kapitel = null;
                    tags.forEach(function (x) {
                        x.k.setAttribute('aria-pressed', x.an ? 'true' : 'false');
                        var n = D.wahl.filter(function (e) { return hat(e, x.g, x.wert) && passt(e, x.g); }).length;
                        x.n.textContent = zahl(n);
                        x.k.disabled = !x.an && !n;
                    });
                    filter.forEach(function (f) {
                        var an = tags.filter(function (x) { return x.g === f.key && x.an; });
                        var b = f.budget && budgetText();
                        f.knopf.textContent = b ? b : an.length ? an[0].wert + (an.length > 1 ? ' +' + (an.length - 1) : '') : f.titel;
                        f.knopf.setAttribute('aria-label', f.titel + (b ? ': ' + b + ' je Gast' : an.length ? ': ' + an.map(function (x) { return x.wert; }).join(', ') : ''));
                        f.knopf.classList.toggle('pt-bk-an', !!b || an.length > 0);
                        f.fertig.textContent = t.length + (t.length === 1 ? ' Ergebnis anzeigen' : ' Ergebnisse anzeigen');
                    });
                    leeren.hidden = !suche && !budgetText() && !tags.some(function (x) { return x.an; });
                    links.textContent = '';
                    var stand = neu('p', t.length ? t.length + ' zur Auswahl' + (grenzen()[1] !== null && korb.length && rest() > 0 ? ', passend zu den restlichen ' + euro(rest()) : '') : 'Nichts gefunden. Nehmen Sie einen Filter weg' + (grenzen()[1] !== null ? ', erhöhen Sie das Budget' : '') + ' oder suchen Sie anders.', 'pt-finder-stand');
                    stand.setAttribute('role', 'status');
                    links.appendChild(stand);
                    (alles ? t : t.slice(0, 30)).forEach(function (e) {
                        if (e.k !== kapitel) { kapitel = e.k; links.appendChild(neu('h3', e.k, 'pt-bk-kapitel')); }
                        var x = imKorb(e.id), z = neu('div', null, 'pt-bk-zeile'), text = neu('div');
                        text.append(neu('b', e.n), neu('small', artText(e)));
                        z.append(text, neu('strong', e.art !== 'module' ? euro(e.p) : x && !fehlt(x) ? euro(preis(x)) : 'ab ' + euro(e.p)));
                        if (!x) {
                            var plus = knopf('Hinzufügen', e.n, function () {
                                var neuer = { id: e.id, je: 1, wahl: anfangsWahl(e) };
                                korb.push(neuer);
                                neuZeichnen();
                                if (e.regel === 'frei') { waehle(neuer, 0); }   // leer beginnen heißt: gleich auswählen
                            });
                            plus.disabled = korb.length >= D.max;
                            z.appendChild(plus);
                        } else {
                            z.classList.add('pt-bk-drin');
                            z.appendChild(e.art === 'speise' ? menge(x) : knopf('Entfernen', e.n, function () { entferne(x); }));
                            if (e.g) { z.appendChild(gruppen(x)); }
                        }
                        if (e.d && e.d.length) { z.appendChild(inhaltVon(e)); }
                        links.appendChild(z);
                    });
                    if (!alles && t.length > 30) {
                        var mehr = neu('button', 'Alle ' + t.length + ' anzeigen', 'pt-finder-mehr');
                        mehr.addEventListener('click', function () { alles = true; liste(); });
                        links.appendChild(mehr);
                    }
                };

                // ── Kalkulation ──
                var tabelle = function (titel, zeilen) {
                    var t = neu('table'), kopf = neu('tr');
                    [titel, 'je Gast', 'gesamt'].forEach(function (x) { var th = neu('th', x); th.scope = 'col'; kopf.appendChild(th); });
                    t.appendChild(kopf);
                    zeilen.forEach(function (z) { var r = neu('tr', null, z[2]); r.append(neu('td', z[0]), neu('td', euro(z[1] / pax)), neu('td', euro(z[1]))); t.appendChild(r); });
                    return t;
                };
                var hole = function (ziel, netto) {
                    var nr = ++lauf, adresse = korb.filter(function (x) { return !fehlt(x); }).map(function (x) { return x.id + (x.je !== 1 ? '*' + x.je : '') + (von[x.id].g ? ':' + x.wahl.join('.') : ''); }).join(',');
                    ziel.appendChild(neu('p', 'Selbstkosten werden berechnet …'));
                    clearTimeout(uhr);
                    uhr = setTimeout(function () {
                        fetch(D.url + '?pax=' + pax + '&auswahl=' + encodeURIComponent(adresse), { headers: { Accept: 'application/json' } })
                            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
                            .then(function (k) {
                                if (nr !== lauf) { return; }
                                ziel.textContent = '';
                                ziel.appendChild(tabelle('Selbstkosten', k.zeilen.map(function (z) { return [z.stufe === 'total' ? 'Selbstkosten (Vollkosten)' : z.label, z.betrag, z.stufe === 'total' || z.stufe === 'subtotal' ? 'pt-kalk-summe' : '']; })
                                    .concat([['Verkauf netto', netto], [netto >= k.selbstkosten ? 'Gewinn nach Vollkosten' : 'Verlust nach Vollkosten', netto - k.selbstkosten, 'pt-kalk-summe']])));
                            })
                            .catch(function () { if (nr === lauf) { ziel.textContent = ''; ziel.appendChild(neu('p', 'Die Selbstkosten ließen sich nicht berechnen. Bitte gleich noch einmal versuchen.')); } });
                    }, 600);
                };
                var summe = function () {
                    karte.textContent = '';
                    var netto = 0, offen = korb.filter(fehlt), zeilen = korb.filter(function (x) { return !fehlt(x); }).map(function (x) {
                        var e = von[x.id], g = Math.round(preis(x) * pax * 100) / 100, dazu = [];
                        (e.g || []).forEach(function (gr) { gr.w.forEach(function (o) { if (x.wahl.indexOf(o[0]) >= 0) { dazu.push(o[1]); } }); });
                        netto += g;
                        return [e.n + (x.je !== 1 ? ' × ' + zahl(x.je) : '') + (dazu.length ? ': ' + dazu.join(', ') : ''), g];
                    });
                    fuss.hidden = !korb.length;
                    lauf++;
                    clearTimeout(uhr);
                    if (!korb.length) { karte.append(neu('h3', 'Ihr Angebot'), neu('p', 'Pakete und Speisen hinzufügen. Hier entsteht die Kalkulation für ' + zahl(pax) + (pax === 1 ? ' Gast.' : ' Gäste.'))); return; }
                    var offenText = function () { offen.forEach(function (x) { karte.appendChild(neu('p', von[x.id].n + ': ' + hinweis(x), 'pt-bk-offen')); }); };
                    if (!zeilen.length) { karte.appendChild(neu('h3', 'Ihr Angebot')); offenText(); fuss.textContent = ''; fuss.append(neu('span', hinweis(offen[0]))); return; }
                    zeilen.push(['Verkauf netto', netto, 'pt-kalk-summe']);
                    if (D.mwst) { var st = Math.round(netto * D.mwst) / 100; zeilen.push(['zzgl. ' + zahl(D.mwst) + ' % MwSt.', st], ['Verkauf brutto', netto + st, 'pt-kalk-summe']); }
                    karte.append(neu('h3', 'Ihr Angebot: ' + euro(netto / pax) + ' je Gast'), neu('p', 'Kalkulation für ' + zahl(pax) + (pax === 1 ? ' Gast' : ' Gäste')));
                    if (budgetText()) { karte.appendChild(neu('p', budgetStand(netto / pax), 'pt-bk-budgetstand' + (grenzen()[1] !== null && netto / pax > grenzen()[1] + .004 ? ' pt-bk-drueber' : ''))); }
                    offenText();
                    karte.appendChild(tabelle('Auswahl', zeilen));
                    if (D.intern) {
                        var ziel = neu('div');
                        karte.append(neu('p', 'Intern, nicht an Endkunden weitergeben', 'pt-kalk-intern'), ziel);
                        if (D.url) { hole(ziel, netto); } else { ziel.appendChild(neu('p', 'Die Selbstkosten erscheinen im veröffentlichten Link.')); }
                    }
                    var leer = neu('button', 'Auswahl leeren', 'pt-bk-leeren');
                    leer.addEventListener('click', function () { korb = []; neuZeichnen(); });
                    karte.appendChild(leer);
                    fuss.textContent = '';
                    fuss.append(neu('span', korb.length + ' gewählt'), neu('b', euro(netto / pax) + ' je Gast'), neu('span', 'Kalkulation'));
                };
                // Handy: die Summe bleibt unten sichtbar und führt zur Kalkulation
                var fuss = neu('button', null, 'pt-bk-fuss');
                fuss.addEventListener('click', function () { karte.scrollIntoView({ block: 'start', behavior: ruhig ? 'auto' : 'smooth' }); });
                block.appendChild(fuss);
                var neuZeichnen = function () {
                    merke();
                    var r = document.querySelector('.pt-leiste a[href="#pt-baukasten"]');
                    if (r) { r.textContent = block.getAttribute('data-pt-reiter') + (korb.length ? ' (' + korb.length + ')' : ''); }
                    liste();
                    summe();
                };
                block.hidden = false;
                neuZeichnen();
            });
