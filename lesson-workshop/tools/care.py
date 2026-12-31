"""care.py <folder>: puts the sentences of /work/ln/care-*.json ({"note id":"sentence"}) as field care into the note files of a folder"""
import json,glob,sys
c={}
for f in sorted(glob.glob('/work/ln/care-*.json')): c.update(json.load(open(f)))
H=[x.strip() for x in open('/work/ln/hold.all') if x.strip()]
n=0
for f in glob.glob(sys.argv[1]+'/*.json'):
    if f.endswith(('.figures.json','index.json')): continue
    if f.split('/')[-1][:-5] in H: continue  # still being written: the old notes keep their own sentences
    raw=open(f,encoding='utf-8').read(); d=json.loads(raw); ch=False
    for x in d['notes']:
        s=c.pop(x['id'],None)
        if s:
            assert 15<=len(s)<=300,(x['id'],len(s)); x['care']=s; ch=True; n+=1
    if ch: open(f,'w',encoding='utf-8').write(json.dumps(d,ensure_ascii=False,indent=1 if '\n' in raw.strip() else None))
held=[i for i in c if any(i.startswith(h+'-') for h in H)]
for i in held: c.pop(i)
print('care',n,'of held sets',len(held),'unknown ids',list(c))
if c: sys.exit(1)
