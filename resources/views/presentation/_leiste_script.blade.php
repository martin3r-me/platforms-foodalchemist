// Leiste oben: Reiter Foodbook/Finder und der Knopf „Allergene einblenden“. Nur mit JavaScript, sonst bleibt alles ein Dokument.
            var wrap = document.querySelector('.pt-wrap'), reiterFinder = document.querySelector('.pt-finder[data-pt-reiter]');
            var allergene = document.body.classList.contains('pt-allergenknopf') && document.querySelector('.pt-codes');
            var zeigeAnsicht = function () {};
            if (reiterFinder || allergene) {
                var oben = document.createElement('div'), rest = document.createElement('div');
                oben.className = 'pt-leiste';
                rest.className = 'pt-leiste-rest';
                document.body.classList.add('pt-hat-leiste');
                if (reiterFinder) {
                    var stelle = 0, reiter = {};
                    var tabs = document.createElement('nav');
                    tabs.setAttribute('aria-label', 'Ansicht');
                    [['foodbook', document.body.getAttribute('data-foodalchemist-presentation') === 'angebot' ? 'Angebot' : 'Foodbook'], ['finder', 'Finder']].forEach(function (r) {
                        var a = document.createElement('a');
                        a.href = '#pt-' + r[0];
                        a.textContent = r[1];
                        a.addEventListener('click', function (e) {
                            e.preventDefault();
                            if (document.body.classList.contains('pt-ansicht-finder') === (r[0] === 'finder')) { window.scrollTo(0, 0); return; }
                            var ziel = r[0] === 'finder' ? 0 : stelle;
                            zeigeAnsicht(r[0]);
                            window.scrollTo({ top: ziel, behavior: 'instant' });
                            if (location.protocol !== 'about:') { history.pushState(null, '', a.href); }
                        });
                        reiter[r[0]] = a;
                        tabs.appendChild(a);
                    });
                    oben.appendChild(tabs);
                    document.body.classList.add('pt-mit-reiter');
                    zeigeAnsicht = function (name) {
                        var finder = name === 'finder';
                        if (finder && !document.body.classList.contains('pt-ansicht-finder')) { stelle = window.scrollY; }
                        document.body.classList.toggle('pt-ansicht-finder', finder);
                        Object.keys(reiter).forEach(function (n) { if (n === name) { reiter[n].setAttribute('aria-current', 'page'); } else { reiter[n].removeAttribute('aria-current'); } });
                    };
                    // Zurück-Taste und direkter Aufruf mit #pt-finder
                    var nachAdresse = function () { zeigeAnsicht(location.hash === '#pt-finder' ? 'finder' : 'foodbook'); };
                    window.addEventListener('popstate', nachAdresse);
                    nachAdresse();
                    // Kapitelmenü führt immer ins Foodbook (vor dem eigentlichen Sprung)
                    document.addEventListener('click', function (e) { if (e.target.closest('[data-pt-navlink]')) { zeigeAnsicht('foodbook'); } }, true);
                }
                if (allergene) {
                    var an = document.createElement('button'), legKnopf = document.createElement('button'), legende = document.createElement('div');
                    var vorlage = document.querySelector('template[data-pt-legende]'), inhalt = vorlage && vorlage.content.querySelector('.pt-legend');
                    an.type = legKnopf.type = 'button';
                    an.setAttribute('data-pt-allergene', '');
                    legKnopf.textContent = 'Legende';
                    legKnopf.setAttribute('aria-expanded', 'false');
                    legende.className = 'pt-leiste-legende';
                    legende.hidden = true;
                    if (inhalt) { legende.appendChild(inhalt.cloneNode(true)); }
                    var klappe = function (auf) { legende.hidden = !auf; legKnopf.setAttribute('aria-expanded', auf ? 'true' : 'false'); };
                    var schalte = function (ein) {
                        document.body.classList.toggle('pt-allergene-an', ein);
                        an.setAttribute('aria-pressed', ein ? 'true' : 'false');
                        an.textContent = window.innerWidth < 480 ? 'Allergene' : (ein ? 'Allergene ausblenden' : 'Allergene einblenden');
                        an.setAttribute('aria-label', ein ? 'Allergene ausblenden' : 'Allergene einblenden');
                        legKnopf.hidden = !ein || !inhalt;
                        if (!ein) { klappe(false); }
                    };
                    an.addEventListener('click', function () { schalte(!document.body.classList.contains('pt-allergene-an')); });
                    legKnopf.addEventListener('click', function (e) { e.stopPropagation(); klappe(legende.hidden); });
                    document.addEventListener('click', function (e) { if (!legende.contains(e.target)) { klappe(false); } });
                    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { klappe(false); } });
                    rest.append(legKnopf, an);
                    oben.append(rest, legende);
                    schalte(false);
                }
                wrap.insertBefore(oben, wrap.firstChild);
            }

            // Kalkulation zur Auswahl im Finder: Verkaufspreis rechnet hier, Selbstkosten kommen vom Server (nur freigegebene Vorlagen).
            var kalkulation = function (f, liste, cfg, alsSprung) {
                var kasten = document.createElement('section'), rahmen = document.createElement('div');
                var wahl = null, pax = 1, uhr = null, lauf = 0;
                var breit = window.matchMedia('(min-width: 1100px)');
                var euro = function (n) { return n.toLocaleString('de-DE', { style: 'currency', currency: 'EUR' }); };
                var zahl = function (n) { return n.toLocaleString('de-DE'); };
                var neu = function (art, text, klasse) { var e = document.createElement(art); if (text !== undefined) { e.textContent = text; } if (klasse) { e.className = klasse; } return e; };
                kasten.className = 'pt-finder-kalk';
                kasten.setAttribute('aria-live', 'polite');
                rahmen.className = 'pt-finder-ergebnis';
                liste.before(rahmen);
                rahmen.appendChild(liste);
                while (rahmen.nextSibling) { rahmen.appendChild(rahmen.nextSibling); }   // Knöpfe „Alle anzeigen“ und „Zurücksetzen“ bleiben unter der Liste
                // Zeilen: [Text, Betrag gesamt, Klasse]
                var tabelle = function (zeilen, titel) {
                    var t = neu('table'), kopf = neu('tr');
                    [titel, 'je Gast', 'gesamt'].forEach(function (x) { var th = neu('th', x); th.scope = 'col'; kopf.appendChild(th); });
                    t.appendChild(kopf);
                    zeilen.forEach(function (z) {
                        var r = neu('tr', undefined, z[2] || '');
                        r.append(neu('td', z[0]), neu('td', euro(z[1] / pax)), neu('td', euro(z[1])));
                        t.appendChild(r);
                    });
                    return t;
                };
                var klappliste = function (titel, inhalt) { var d = neu('details'); d.append(neu('summary', titel), inhalt); return d; };
                var kosten = function (ziel, k, verkauf) {
                    var stufen = { subtotal: 'pt-kalk-summe', total: 'pt-kalk-summe' };
                    ziel.textContent = '';
                    ziel.appendChild(tabelle(k.zeilen.map(function (z) { return [z.stufe === 'total' ? 'Selbstkosten (Vollkosten)' : z.label, z.betrag, stufen[z.stufe]]; })
                        .concat([['Verkauf netto', verkauf], [verkauf >= k.selbstkosten ? 'Gewinn nach Vollkosten' : 'Verlust nach Vollkosten', verkauf - k.selbstkosten, 'pt-kalk-summe']]), 'Selbstkosten'));
                    if (k.service) { ziel.appendChild(neu('p', 'Service vor Ort ist nicht enthalten: ' + euro(k.service.betrag) + ' (' + zahl(k.service.stunden) + ' Stunden), als eigene Position anbieten.')); }
                    if (!k.vollstaendig) { ziel.appendChild(neu('p', 'Die Daten sind noch nicht vollständig, siehe Hinweise zur Rechnung.')); }
                    if (k.gerichte.length) {
                        ziel.appendChild(klappliste('Selbstkosten je Gericht (' + k.gerichte.length + ')', tabelle(k.gerichte.map(function (g) { return [g.name, g.betrag]; }), 'Gericht')));
                    }
                    if (k.hinweise.length) {
                        var ul = neu('ul');
                        k.hinweise.forEach(function (h) { ul.appendChild(neu('li', h)); });
                        ziel.appendChild(klappliste('Hinweise zur Rechnung (' + k.hinweise.length + ')', ul));
                    }
                };
                var hole = function (ziel, verkauf) {
                    var nr = ++lauf;
                    ziel.appendChild(neu('p', 'Selbstkosten werden berechnet …'));
                    clearTimeout(uhr);
                    uhr = setTimeout(function () {
                        fetch(cfg.url + '?ziel=' + encodeURIComponent(wahl.ziel) + '&pax=' + pax, { headers: { Accept: 'application/json' } })
                            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
                            .then(function (k) { if (nr === lauf) { kosten(ziel, k, verkauf); } })
                            .catch(function () { if (nr === lauf) { ziel.textContent = ''; ziel.appendChild(neu('p', 'Die Selbstkosten ließen sich nicht berechnen. Bitte gleich noch einmal versuchen.')); } });
                    }, 350);
                };
                var ort = function () {
                    if (!wahl) { return; }
                    var treffer = liste.querySelector('[data-ziel="' + wahl.ziel + '"]');
                    if (breit.matches || !treffer) { rahmen.insertBefore(kasten, breit.matches ? null : liste); } else { treffer.after(kasten); }
                };
                var male = function () {
                    if (!wahl) { return; }
                    var netto = Math.round(wahl.pp * 100) * pax / 100, zeilen = [['Verkauf netto', netto, 'pt-kalk-summe']];
                    if (cfg.mwst) { var st = Math.round(netto * cfg.mwst) / 100; zeilen.push(['zzgl. ' + zahl(cfg.mwst) + ' % MwSt.', st], ['Verkauf brutto', netto + st, 'pt-kalk-summe']); }
                    kasten.textContent = '';
                    kasten.append(neu('h3', wahl.name), neu('p', 'Kalkulation für ' + zahl(pax) + (pax === 1 ? ' Gast' : ' Gäste') + (wahl.vorlaeufig ? ', Preis vorläufig' : '')));
                    var teile = (wahl.teile || []).filter(function (t) { return t[1]; }).map(function (t) { return [t[0], t[1] * pax]; });
                    kasten.appendChild(tabelle(teile.concat(zeilen), teile.length ? 'Pakete und Preis' : 'Preis'));
                    if (cfg.intern) {
                        var ziel = neu('div');
                        kasten.append(neu('p', 'Intern, nicht an Endkunden weitergeben', 'pt-kalk-intern'), ziel);
                        if (cfg.url) { hole(ziel, netto); } else { ziel.appendChild(neu('p', 'Die Selbstkosten erscheinen im veröffentlichten Link.')); }
                    }
                    var a = neu('a', 'Im Foodbook ansehen');
                    a.href = '#' + wahl.ziel;
                    alsSprung(a);
                    kasten.appendChild(a);
                };
                breit.addEventListener('change', ort);

                return {
                    waehle: function (e) {
                        var gleich = wahl && wahl.ziel === e.ziel;
                        wahl = e;
                        rahmen.classList.add('pt-hat-auswahl');
                        this.markiere();
                        ort();
                        if (!gleich) { male(); }
                        // Kalkulation ins Bild holen: am Handy der Treffer mit ihr darunter, sonst der Anfang des Ergebnisses
                        if (!breit.matches) { liste.querySelector('[data-ziel="' + e.ziel + '"]').scrollIntoView({ block: 'start', behavior: ruhig ? 'auto' : 'smooth' }); }
                        else if (kasten.getBoundingClientRect().top > window.innerHeight / 3) { rahmen.scrollIntoView({ block: 'start', behavior: ruhig ? 'auto' : 'smooth' }); }
                    },
                    markiere: function () { liste.querySelectorAll('[data-ziel]').forEach(function (b) { b.setAttribute('aria-pressed', wahl && b.getAttribute('data-ziel') === wahl.ziel ? 'true' : 'false'); }); },
                    // nach jedem Neuzeichnen der Liste: Auswahl wieder markieren, bei neuer Gästezahl neu rechnen
                    gaeste: function (n) { this.markiere(); ort(); if (n !== pax) { pax = n; male(); } }
                };
            };
