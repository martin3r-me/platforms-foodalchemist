# Zieht alle vollstaendigen knowledge.GET-Ergebnisse aus den Sitzungsprotokollen in backup/<slug>.v<version>.md
import json,glob,os,sys
P="/Users/dbeutin/.claude/projects/-Users-dbeutin-Library-Application-Support-Claude-scratch-workspaces-88d5905c-4e39-4698-8faa-f3cd86edaba7-cf12cf4b-600c-488f-b5b6-ae9f8897155b-scratch-2026-11-12-7ee13a"
files=glob.glob(P+"/*.jsonl")+glob.glob(P+"/*/subagents/*.jsonl")
os.makedirs("backup",exist_ok=True)
n=0; seen={}
def texts(c):
    if isinstance(c,str): yield c
    elif isinstance(c,list):
        for x in c:
            if isinstance(x,dict):
                if x.get('type')=='text': yield x.get('text','')
                elif x.get('type')=='tool_result': yield from texts(x.get('content'))
for f in files:
    for line in open(f,encoding='utf-8',errors='replace'):
        if 'content_md' not in line: continue
        try: o=json.loads(line)
        except Exception: continue
        m=o.get('message',{})
        for t in texts(m.get('content')):
            t=t.strip()
            if not t.startswith('{'): continue
            try: d=json.loads(t)
            except Exception: continue
            if not isinstance(d,dict) or 'slug' not in d or 'content_md' not in d: continue
            if d.get('truncated'): continue
            key=(d['slug'],d.get('version'))
            c=d['content_md']
            if key in seen and len(seen[key])>=len(c): continue
            seen[key]=c
for (slug,ver),c in seen.items():
    fn=f"backup/{slug}.v{ver}.md"
    open(fn,'w',encoding='utf-8').write(c); n+=1
print(n,"Sicherungen;", len({s for s,_ in seen}),"Slugs")
