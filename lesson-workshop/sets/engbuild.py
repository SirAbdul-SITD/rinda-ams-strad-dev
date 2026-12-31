#!/usr/bin/env python3
# engbuild.py j1|p4 : builds the JSON from note files n*.py (each holds NOTES = """ ... """)
import sys,re,json,glob,runpy
k=sys.argv[1]
C={'j1':dict(level='JSS 1',names=["English Language","English Studies","English"],who='students'),
   'p4':dict(level='Primary 4',names=["English Language","English Studies","English"],who='pupils')}[k]
cur=json.load(open('/home/user/rinda-ams-strad-dev/includes/data/nerdc-curriculum.json'))[C['level']]['English Language']
code={}
for t,l in zip(cur,'RWSGL'):
    for i,x in enumerate(t['items'],1):code[f'{l}{i}']=x
F={'o':'objectives','m':'materials','k':'previous_knowledge','i':'introduction','p':'presentation','e':'evaluation','c':'conclusion','a':'assignment'}
out=[];used=set()
for f in sorted(glob.glob(f'/work/ln/tmp/{k}-english/n*.py')):
    txt=runpy.run_path(f)['NOTES']
    for b in re.split(r'^@@ ',txt,flags=re.M)[1:]:
        head,body=b.split('\n',1)
        tw,topic,sub,cov,mins=[x.strip() for x in head.split('|')]
        t,w=map(int,tw.split())
        cs=cov.split();used|=set(cs)
        n=dict(id=f'{k}-english-{t}-{w:02d}',term=t,week=w,topic=topic,subtopic=sub,minutes=int(mins),covers=[code[c] for c in cs])
        for part in re.split(r'^@(?=[a-z]$)',body,flags=re.M)[1:]:
            n[F[part[0]]]=part[1:].strip()
        n['objectives']=f"By the end of the lesson, {C['who']} should be able to:\n"+n['objectives']
        out.append(n)
out.sort(key=lambda n:(n['term'],n['week']))
json.dump(dict(level=C['level'],subject='English Language',names=C['names'],notes=out),open(f'/work/ln/out/{k}-english.json','w'),ensure_ascii=False,indent=1)
print('notes',len(out),'curriculum left out:',[code[c] for c in code if c not in used])
for n in out:
    w=len(n['presentation'].split());b=n['presentation'].split('Board summary:')[-1];bw=len(b.split())
    q=n['evaluation'].split('Answers:');qn=[len(re.findall(r'^\d+\.',x,re.M)) for x in q]
    a=n['assignment'].split('Answers:');an=[len(re.findall(r'^\d+\.',x,re.M)) for x in a]
    fl=''
    if not 280<=w<=600:fl+=f' WORDS {w}'
    if not 80<=bw<=200:fl+=f' BOARD {bw}'
    if len(qn)!=2 or qn[0]!=qn[1] or not 5<=qn[0]<=7:fl+=f' EVAL {qn}'
    if not 3<=an[0]<=5:fl+=f' ASSIGN {an}'
    bad=set(re.findall('[\u2013\u2014\u201c\u201d]',json.dumps(n,ensure_ascii=False)))-set()
    if fl:print(n['id'],fl)
