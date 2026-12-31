# extra subject names of the curriculum of 2025, so that teachers find the notes; safe to run again
import json,glob,re
F=['Fashion Design and Garment Making','Fashion Design & Garment Making','Fashion Design']
R=[(r's[123]-garment-making',F),(r's[13]-catering-craft-practice',['Catering Craft','Catering & Craft Practice']),
 (r'(p[36]|j3)-social-studies',['Social and Citizenship Studies','Social & Citizenship Studies']),
 (r'j3-basic-science',['Intermediate Science']),(r'p6-computer-studies',['Basic Digital Literacy','Digital Literacy']),
 (r'(j3|s3)-computer-studies',['Digital Technologies','Digital Technology'])]
seen={}
for f in sorted(glob.glob('/work/ln/out/*.json')):
    if '.figures.' in f: continue
    k=f.split('/')[-1][:-5]; t=open(f).read(); d=json.loads(t)
    add=[n for p,ns in R if re.fullmatch(p,k) for n in ns if n.lower() not in [x.lower() for x in d['names']]]
    if add:
        i=t.index('"names"'); e=t.index(']',i); t=t[:e].rstrip()+', '+', '.join(json.dumps(n,ensure_ascii=False) for n in add)+t[e:]
        d2=json.loads(t); assert d2['notes']==d['notes'] and d2['names']==d['names']+add; open(f,'w').write(t); d=d2; print(k,add)
    for n in set(x.lower() for x in d['names']): seen.setdefault((d['level'],n),[]).append(k)
for a,b in seen.items():
    if len(b)>1 and any(x.lower()==a[1] for p,ns in R for x in ns): print('CLASH',a,b)
