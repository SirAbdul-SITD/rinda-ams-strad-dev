"""reads the text files t1.txt t2.txt t3.txt of a set (own short form) and makes the notes; used by j2- and j3-social-studies/make.py"""
import sys,re,json,os
sys.path.insert(0,'/work/ln')
from fig import *
K=dict(C='covers',O='objectives',M='materials',K='previous_knowledge',I='introduction',P='presentation',E='evaluation',L='conclusion',A='assignment')
NAMES=['Social Studies','Social Studies Education','SOS','Religion and National Values (Social Studies)','Social Std','S.O.S.']
def build(name,level):
    d=dict(level=level,subject='Social Studies',names=NAMES,notes=[])
    cur=json.load(open('/home/user/rinda-ams-strad-dev/includes/data/nerdc-curriculum.json'))[level]['Social Studies'];items=[i for t in cur for i in t['items']];seen=set()
    for t in(1,2,3):
        f=f'/work/ln/tmp/{name}/t{t}.txt'
        if not os.path.exists(f):continue
        for b in re.split(r'(?m)^@',open(f,encoding='utf-8').read())[1:]:
            head,body=b.split('\n',1);w,topic,sub=head.split('|');p=re.split(r'(?m)^##([A-Z]) ?',body);v={}
            for k,x in zip(p[1::2],p[2::2]):v.setdefault(k,[]).append(x.strip())
            assert set(v)-{'C'}==set(K)-{'C'},(head,set(K)-set(v))
            n=dict(id=f'{name}-{w}',term=int(w[0]),week=int(w[2:]),topic=topic,subtopic=sub,minutes=40,covers=v.get('C',[]))
            for c in n['covers']:assert c in items,c;seen.add(c)
            for k,q in K.items():
                if k!='C':assert len(v[k])==1,(head,k);n[q]=v[k][0]
            n['objectives']='By the end of the lesson, students should be able to:\n'+n['objectives']
            q,a=n['evaluation'].split('\nAnswers:\n')
            nq,na=(re.findall(r'(?m)^(\d+)\.',z) for z in(q,a))
            if nq!=na or not 5<=len(nq)<=7:print('evaluation',w,nq,na)
            if 'Answers:' in n['assignment']:
                q,a=n['assignment'].split('\nAnswers:\n')
                if not set(re.findall(r'(?m)^(\d+)\.',a))<=set(re.findall(r'(?m)^(\d+)\.',q)):print('assignment',w)
            pr=n['presentation'];ns=len(re.findall(r'(?m)^Step \d',pr));wn=len(pr.split())
            if not 4<=ns<=6 or not 280<=wn<=600:print('presentation',w,ns,'steps',wn,'words')
            d['notes'].append(n)
    if set(items)-seen:print('NOT COVERED',set(items)-seen)
    return d
class Book:
    def __init__(s,name,level):s.name=name;s.d=build(name,level);s.X=[]
    def fig(s,i,n,F,t,a):s.X.append((f'{s.name}-{i}',n,F,t,a))
    def save(s):
        json.dump(s.d,open(f'/work/ln/out/{s.name}.json','w',encoding='utf-8'),ensure_ascii=False,indent=1)
        fp=f'/work/ln/out/{s.name}.figures.json'
        if os.path.exists(fp):os.remove(fp)
        S=Set(s.name)
        for x in s.X:S.add(*x)
        S.save()
        have={x[0] for x in s.X}
        for n in s.d['notes']:
            for m in set(re.findall(r'Figure (\d)',json.dumps(n,ensure_ascii=False))):
                if (n['id'],int(m)) not in {(x[0],x[1]) for x in s.X}:print('text names a figure that is missing:',n['id'],m)
def person(F,x,y,g=0,s=44,t='',**k):
    F.icon('girl' if g else 'person',x,y,s)
    if t:F.text(x,y+s*.5+12+8.4*t.count('\n'),t,**k)
