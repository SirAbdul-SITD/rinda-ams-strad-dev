"""parser for the note texts of j2-english and j3-english"""
import json,re,glob,sys
sys.path.insert(0,'/work/ln')
F=dict(O='objectives',M='materials',P='previous_knowledge',I='introduction',N='presentation',E='evaluation',Z='conclusion',A='assignment')
def load(name,level):
    pre=name.split('-')[0]+'-english';notes=[]
    cur=json.load(open('/home/user/rinda-ams-strad-dev/includes/data/nerdc-curriculum.json'))[level]['English Language'];items=[i for t in cur for i in t['items']]
    sub=lambda b:b
    if name=='j2-english':
        q=open('/work/ln/tmp/j2-english/speed.txt').read().strip();nw=len(q.split());assert nw==170
        sub=lambda b:b.replace('@PASS@',q).replace('@W@',str(nw)).replace('@B@','%g'%(nw/75*60)).replace('@D@','%g'%(nw/100*60))
    for f in sorted(glob.glob(f'/work/ln/tmp/{name}/t*.txt')):
        for b in re.split(r'^=== ',sub(open(f,encoding='utf-8').read()),flags=re.M)[1:]:
            h,b=b.split('\n',1);t,w,m=map(int,h.split());n=dict(id=f'{pre}-{t}-{w:02d}',term=t,week=w)
            hd,rest=b.split('[O]',1);g={l[0]:l[2:].strip() for l in hd.strip().split('\n')}
            n.update(topic=g['T'],subtopic=g['S'],minutes=m)
            c=[]
            for i in [x for x in g.get('C','').split(' | ') if x]:
                z=[q for q in items if q.replace('‘',"'").rstrip('.')==i.replace('‘',"'").rstrip('.')]
                if not z:raise SystemExit(f'{n["id"]}: no item {i}')
                c.append(z[0])
            n['covers']=c
            p=re.split(r'^\[([A-Z])\]\s*',('[O]'+rest),flags=re.M)[1:]
            for k,v in zip(p[::2],p[1::2]):n[F[k]]=v.strip()
            assert all(k in n for k in F.values()),n['id']
            notes.append(n)
    miss=[i for i in items if not any(i in n['covers'] for n in notes)]
    print(name,len(notes),'notes; items not covered:',miss)
    return dict(level=level,subject='English Language',names=['English Language','English Studies','English','English Lang'],notes=notes)
def report(d):
    for n in d['notes']:
        w=len(n['presentation'].split());b=len(n['presentation'].split('Board summary:')[-1].split());s=len(re.findall(r'^Step \d',n['presentation'],re.M));q=len(re.findall(r'^\d+\.',n['evaluation'].split('Answers:')[0],re.M));a=len(re.findall(r'^\d+\.',n['evaluation'].split('Answers:')[-1],re.M))
        fl=[]
        if not 280<=w<=620:fl.append('words')
        if not 75<=b<=205:fl.append('board')
        if not 4<=s<=6:fl.append('steps')
        if q!=a or not 5<=q<=7:fl.append(f'questions {q}/{a}')
        if n['minutes']>=70 and 'End of the first period.' not in n['presentation']:fl.append('period')
        if re.search(r'[—–’“”]',json.dumps(n,ensure_ascii=False).replace('‘','')):fl.append('odd sign')
        k=len(re.findall(r'^\d+\.',n['assignment'].split('Answers:')[0],re.M))
        if not 3<=k<=5:fl.append(f'assignment {k}')
        if fl:print(n['id'],w,b,s,q,a,fl)
