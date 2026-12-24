// Baukasten „Angebot zusammenstellen“. Pakete bleiben ganz, einzelne Speisen gehen in halben Schritten, Baukästen fragen ihre Wahlgruppen ab.
            document.querySelectorAll('[data-pt-baukasten]').forEach(function (block) {
                var D = JSON.parse(block.querySelector('script').textContent), w = block.querySelector('.pt-wide');
                var pax = D.gaeste, korb = [], suche = '', bereich = '', alles = false, tags = [], uhr = null, lauf = 0;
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
                var von = {};
                D.wahl.forEach(function (e) { von[e.id] = e; });

                // Auswahl übersteht das Neuladen der Seite, bleibt aber in diesem Browser-Fenster
                var ablage = 'pt-baukasten:' + location.pathname;
                var merke = function () { try { sessionStorage.setItem(ablage, JSON.stringify({ pax: pax, korb: korb })); } catch (x) { /* gesperrter Speicher: nur ohne Merken */ } };
                try {
                    var alt = JSON.parse(sessionStorage.getItem(ablage) || 'null');
                    if (alt) { pax = alt.pax; korb = alt.korb.filter(function (x) { return von[x.id]; }); }
                } catch (x) { korb = []; }

                var imKorb = function (id) { return korb.filter(function (x) { return x.id === id; })[0]; };
                var preis = function (x) {
                    var e = von[x.id];
                    if (!e.g) { return e.p * x.je; }
                    return e.p + e.g.reduce(function (s, g) { return s + g.w.reduce(function (t, o) { return t + (x.wahl.indexOf(o[0]) >= 0 ? o[2] : 0); }, 0); }, 0);
                };
                var anfangsWahl = function (e) { var a = []; (e.g || []).forEach(function (g) { if (!g.z) { g.w.slice(0, g.n).forEach(function (o) { a.push(o[0]); }); } }); return a; };

                // ── Kopf ──
                w.appendChild(neu('h2', D.titel, 'pt-finder-titel'));
                var felder = neu('div', null, 'pt-finder-felder');
                var feld = function (text, e) { var l = neu('label', text); l.appendChild(e); felder.appendChild(l); return e; };
                var gi = feld('Gäste', neu('input'));
                gi.type = 'number'; gi.min = 1; gi.max = 5000; gi.inputMode = 'numeric'; gi.value = pax;
                var orte = D.wahl.map(function (e) { return e.b; }).filter(function (b, i, a) { return b && a.indexOf(b) === i; });
                if (D.bereich && orte.length > 1) {
                    var bs = feld('Bereich', neu('select'));
                    bs.appendChild(new Option('Alle Bereiche', ''));
                    orte.forEach(function (b) { bs.appendChild(new Option(b, b)); });
                    bs.addEventListener('change', function () { bereich = bs.value; alles = false; liste(); });
                }
                var si = feld('Suchen', neu('input'));
                si.type = 'search'; si.placeholder = 'z. B. Sandwich, Kuchen, Lachs';
                si.addEventListener('input', function () { suche = si.value.trim().toLowerCase(); alles = false; liste(); });
                gi.addEventListener('input', function () { pax = Math.max(1, Math.min(5000, parseInt(gi.value, 10) || 1)); merke(); summe(); });
                w.appendChild(felder);
                D.tags.forEach(function (gr) {
                    var zeile = neu('div', null, 'pt-finder-tags'), reihe = neu('div');
                    zeile.setAttribute('role', 'group');
                    zeile.setAttribute('aria-label', gr.titel);
                    gr.tags.forEach(function (wert) {
                        var t = { g: gr.key, wert: wert, an: false, k: neu('button', wert, 'pt-finder-tag') };
                        t.k.addEventListener('click', function () { t.an = !t.an; alles = false; liste(); });
                        reihe.appendChild(t.k);
                        tags.push(t);
                    });
                    zeile.append(neu('span', gr.titel), reihe);
                    w.appendChild(zeile);
                });
                var raster = neu('div', null, 'pt-bk-raster'), links = neu('div'), karte = neu('div', null, 'pt-finder-kalk pt-bk-summe');
                karte.setAttribute('aria-live', 'polite');
                raster.append(links, karte);
                w.appendChild(raster);

                // ── Liste ──
                var passt = function (e, ohne) {
                    var wahl = {};
                    tags.forEach(function (t) { if (t.an && t.g !== ohne) { (wahl[t.g] = wahl[t.g] || []).push(t.wert); } });
                    return (!bereich || e.b === bereich)
                        && (!suche || (e.n + ' ' + e.k + ' ' + (e.s || '')).toLowerCase().indexOf(suche) >= 0)
                        && Object.keys(wahl).every(function (g) { return wahl[g].some(function (x) { return (e.tags[g] || []).indexOf(x) >= 0; }); });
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
                var gruppen = function (x) {
                    var d = neu('div', null, 'pt-bk-gruppen');
                    von[x.id].g.forEach(function (g) {
                        var nummern = g.w.map(function (o) { return o[0]; }), da = x.wahl.filter(function (i) { return nummern.indexOf(i) >= 0; });
                        for (var n = 0; n < g.n; n++) {
                            (function (n) {
                                var l = neu('label', g.t + (g.z ? ' (Zusatz)' : '') + (g.n > 1 ? ' ' + (n + 1) : '')), s = neu('select');
                                if (g.z) { s.appendChild(new Option('ohne', '')); }
                                g.w.forEach(function (o) { if (o[0] === da[n] || da.indexOf(o[0]) < 0) { s.appendChild(new Option(o[1] + (o[2] ? ' (' + (o[2] > 0 ? '+' : '') + euro(o[2]) + ')' : ''), o[0])); } });
                                s.value = da[n] === undefined ? '' : da[n];
                                s.addEventListener('change', function () {
                                    x.wahl = x.wahl.filter(function (i) { return i !== da[n]; });
                                    if (s.value !== '') { x.wahl.push(+s.value); }
                                    neuZeichnen();
                                });
                                l.appendChild(s);
                                d.appendChild(l);
                            })(n);
                        }
                    });
                    return d;
                };
                var liste = function () {
                    var t = D.wahl.filter(function (e) { return passt(e); }), kapitel = null;
                    tags.forEach(function (x) {
                        x.k.setAttribute('aria-pressed', x.an ? 'true' : 'false');
                        x.k.disabled = !x.an && !D.wahl.some(function (e) { return (e.tags[x.g] || []).indexOf(x.wert) >= 0 && passt(e, x.g); });
                    });
                    links.textContent = '';
                    var stand = neu('p', t.length ? t.length + ' zur Auswahl' : 'Nichts gefunden. Nehmen Sie einen Filter weg oder suchen Sie anders.', 'pt-finder-stand');
                    stand.setAttribute('role', 'status');
                    links.appendChild(stand);
                    (alles ? t : t.slice(0, 30)).forEach(function (e) {
                        if (e.k !== kapitel) { kapitel = e.k; links.appendChild(neu('h3', e.k, 'pt-bk-kapitel')); }
                        var x = imKorb(e.id), z = neu('div', null, 'pt-bk-zeile'), text = neu('div');
                        text.append(neu('b', e.n), neu('small', ART[e.art]));
                        z.append(text, neu('strong', euro(e.p)));
                        if (!x) {
                            var plus = knopf('Hinzufügen', e.n, function () { korb.push({ id: e.id, je: 1, wahl: anfangsWahl(e) }); neuZeichnen(); });
                            plus.disabled = korb.length >= D.max;
                            z.appendChild(plus);
                        } else {
                            z.classList.add('pt-bk-drin');
                            z.appendChild(e.art === 'speise' ? menge(x) : knopf('Entfernen', e.n, function () { entferne(x); }));
                            if (e.g) { z.appendChild(gruppen(x)); }
                        }
                        links.appendChild(z);
                    });
                    if (!alles && t.length > 30) {
                        var mehr = neu('button', 'Alle ' + t.length + ' anzeigen', 'pt-finder-mehr');
                        mehr.addEventListener('click', function () { alles = true; liste(); });
                        links.appendChild(mehr);
                    }
                    if (tags.some(function (x) { return x.an; }) || bereich || suche) {
                        var leer = neu('button', 'Filter zurücksetzen', 'pt-finder-mehr');
                        leer.addEventListener('click', function () { tags.forEach(function (x) { x.an = false; }); bereich = suche = si.value = ''; if (bs) { bs.value = ''; } alles = false; liste(); si.focus(); });
                        links.appendChild(leer);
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
                    var nr = ++lauf, adresse = korb.map(function (x) { return x.id + (x.je !== 1 ? '*' + x.je : '') + (von[x.id].g ? ':' + x.wahl.join('.') : ''); }).join(',');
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
                    var netto = 0, zeilen = korb.map(function (x) {
                        var e = von[x.id], g = Math.round(preis(x) * pax * 100) / 100, dazu = [];
                        (e.g || []).forEach(function (gr) { gr.w.forEach(function (o) { if (x.wahl.indexOf(o[0]) >= 0) { dazu.push(o[1]); } }); });
                        netto += g;
                        return [e.n + (x.je !== 1 ? ' × ' + zahl(x.je) : '') + (dazu.length ? ': ' + dazu.join(', ') : ''), g];
                    });
                    fuss.hidden = !korb.length;
                    lauf++;
                    clearTimeout(uhr);
                    if (!korb.length) { karte.append(neu('h3', 'Ihr Angebot'), neu('p', 'Pakete und Speisen hinzufügen. Hier entsteht die Kalkulation für ' + zahl(pax) + (pax === 1 ? ' Gast.' : ' Gäste.'))); return; }
                    zeilen.push(['Verkauf netto', netto, 'pt-kalk-summe']);
                    if (D.mwst) { var st = Math.round(netto * D.mwst) / 100; zeilen.push(['zzgl. ' + zahl(D.mwst) + ' % MwSt.', st], ['Verkauf brutto', netto + st, 'pt-kalk-summe']); }
                    karte.append(neu('h3', 'Ihr Angebot: ' + euro(netto / pax) + ' je Gast'), neu('p', 'Kalkulation für ' + zahl(pax) + (pax === 1 ? ' Gast' : ' Gäste')), tabelle('Auswahl', zeilen));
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
