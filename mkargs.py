import json,sys,re
# usage: mkargs.py slug alias1,alias2
slug=sys.argv[1]; aliases=[a for a in (sys.argv[2].split(',') if len(sys.argv)>2 else []) if a]
t=open(f'entwuerfe/{slug}.md',encoding='utf-8').read().rstrip('\n')+'\n'
title=re.search(r'^# (.+)$',t,re.M).group(1)
d={"slug":slug,"title":title,"category":"regelwerk","art":"regel","content_md":t}
if aliases: d["aliases"]=aliases
print(len(t)); print(json.dumps(d,ensure_ascii=False))
