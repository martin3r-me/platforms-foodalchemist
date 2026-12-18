import json,sys,re
# usage: mkput.py <slug> [--post "alias1,alias2"]   liest bearbeitet/<slug>.md
slug=sys.argv[1]
t=open(f'bearbeitet/{slug}.md',encoding='utf-8').read().rstrip('\n')+'\n'
m=re.search(r'^# (.+)$',t,re.M); title=m.group(1).strip() if m else None
d={"slug":slug,"content_md":t}
if title: d["title"]=title
if '--post' in sys.argv:
    al=[a.strip() for a in sys.argv[sys.argv.index('--post')+1].split(',') if a.strip()]
    d.update({"category":"regelwerk","art":"regel"})
    if al: d["aliases"]=al
n=len(t)
print(n, "ZEICHEN", "!!! UEBER 4000 – kuerzen oder teilen !!!" if n>4000 else "ok")
print(json.dumps(d,ensure_ascii=False))
