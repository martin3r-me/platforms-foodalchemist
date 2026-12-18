# Prüft die geänderten Fassungen in bearbeitet/ (+ entwuerfe/) auf verbotene Muster und tote Verweise.
import re,glob,os,json
ALT=["3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen","3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen-2","49-attribute-klassen-pflicht-vokabular","510-markenregel-4-punkt-tiebreaker","6-benennungsschema-doppelnamen-fremdwoerter","61-singular-pflicht-produktnamen","66-geschmackszutat","78-grammatur-regeln-produktspezifische-pflichtangaben","72-74-toleranzen-keine-gp-merkmale","813-814-fleisch-wurst-herkunft-dry-aged","815-816-fisch-molkerei","817-zugekauftes-pueree-mus-mark","112-derivate-nebenprodukt-derivate--spezialregeln","12-anti-patterns","13-entscheidungsbaum-grundprodukt-ja-oder-nein","1820-governance-merksaetze","19-13-beispiele-warengruppen-01-05","19-23-beispiele-warengruppen-06-11","19-33-beispiele-warengruppen-12-15","19-43-beispiele-warengruppen-14-15"]
ALT=["regelwerk-gp-"+a for a in ALT]
files={}
for f in glob.glob('entwuerfe/*.md'): files[os.path.basename(f)[:-3]]=f
for f in glob.glob('bearbeitet/*.md'): files[os.path.basename(f)[:-3]]=f
# bekannte aktive Slugs: Liste + neue
known=set(files)
for lf in glob.glob('liste_regelwerk_*.json'):
    for x in json.load(open(lf))['documents']: known.add(x['slug'])
known|= {os.path.basename(f).rsplit('.v',1)[0] for f in glob.glob('backup/*.md')}
MUSTER=[("Händler-Eigenmarke",r"Händler-Eigenmarke"),("tiefgekühlt",r"tiefgek[üu]hlt"),("Sammelklammer",r"/ \([^()`]*, ?(vegan|Bio|glutenfrei|laktosefrei|Freiland)[^()`]*\)"),("Doppelname",r"`[A-ZÄÖÜ][\wäöüß]+ / [A-ZÄÖÜ][\wäöüß]+:"),("Dulcey im Namen",r"`[^`]*Dulcey[^`]*:"),("ae/oe/ue",r"\b(fuer|ueber|Gemuese|Kraeuter|Getraenk|Naehrwert|Diaet|ausser|schliess|gleichermassen|Mass-)"),("(FF)/(HF)",r"\((FF|HF)[,)]")]
for slug,f in sorted(files.items()):
    t=open(f,encoding='utf-8').read(); out=[]
    if len(t.rstrip('\n'))+1>4000: out.append(f"LÄNGE {len(t)}")
    for ref in set(re.findall(r'regelwerk(?:-(?:gp|basisrezepte|la)-|\.regelwerk_)[a-z0-9_.\-]+',t)):
        ref=ref.rstrip('.-')
        if ref==slug: continue
        if ref in ALT: out.append("ALTER SLUG "+ref)
        elif ref not in known: out.append("UNBEKANNT "+ref)
    if f.startswith('bearbeitet'):
        for name,pat in MUSTER:
            hits=[]
            for ln in t.split('\n'):
                if re.search(pat,ln):
                    # Gegenbeispiel-Zeilen (falsch → richtig) nur links vom Pfeil sind erlaubt
                    right=ln.split('→',1)[1] if '→' in ln else (ln if not re.search(r'falsch|statt|nicht|nie|kein',ln,re.I) else '')
                    if re.search(pat,right): hits.append(ln.strip()[:110])
            if hits: out.append(f"{name}: "+" || ".join(hits[:3]))
    if out:
        print(slug); [print("   ",o) for o in out]
print("geprüft:",len(files),"Dateien; bearbeitet:",len(glob.glob('bearbeitet/*.md')))
