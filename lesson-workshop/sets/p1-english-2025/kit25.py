"""shared by p1-english-2025, p1-maths-2025, p2-english-2025, p2-maths-2025: reads a lesson from plain text, checks sums and length.
Marks at the start of a line: O objectives, M materials, P previous knowledge, I introduction, S one step (many), B board summary,
E evaluation, C conclusion, A assignment. In E and A: question|answer."""
import sys,re,json
sys.dont_write_bytecode=True
sys.path[:0]=['/work/ln','/work/ln/tmp/p1-english']
from y25 import Year,old
def ev(x):
    x=re.sub(r'\s*(kg|cm|m|L|₦)(?![a-z])','',x).replace('₦','').replace('−','-').replace('×','*')
    assert re.fullmatch(r'[\d+\-* ]+',x),x
    return eval(x)
def parts(txt):
    D={};cur=None
    for ln in txt.strip('\n').split('\n'):
        m=re.match(r'([OMPISBECA]):\s?(.*)',ln)
        if m:
            cur=m[1]
            if cur=='S':D.setdefault('S',[]).append([m[2]])
            else:D[cur]=[m[2]] if m[2] else []
        elif cur=='S':D['S'][-1].append(ln)
        else:D[cur].append(ln)
    def qa(k):
        Q=[];A=[]
        for n,l in enumerate(D[k],1):
            q,_,a=l.partition('|');Q.append(f'{n}. {q}')
            if a:A.append(f'{n}. {a}')
            m=re.fullmatch(r'([₦\dkgcmL +−×]+) = ___',q)
            if m:assert ev(m[1])==ev(re.match(r'₦?\d+',a)[0]),(q,a)
            if '[   ]' in q and re.fullmatch(r'[\d\[\] +−=]+',q):
                l,r=q.replace('[   ]',a).split('=');assert ev(l)==ev(r),(q,a)
        return '\n'.join(Q)+('\nAnswers:\n'+'\n'.join(A) if A else '')
    assert 4<=len(D['S'])<=6,len(D['S'])
    j='\n'.join
    return dict(objectives='By the end of the lesson, pupils should be able to:\n'+j(f'{n}. {o}' for n,o in enumerate(D['O'],1)),
      materials=j(D['M']),previous_knowledge=j(D['P']),introduction=j(D['I']),
      presentation=j(f'Step {n}: '+j(s) for n,s in enumerate(D['S'],1))+'\nBoard summary:\n'+j(D['B']),
      evaluation=qa('E'),conclusion=j(D['C']),assignment=qa('A'))
def lesson(topic,sub,txt,minutes=30):return dict(topic=topic,subtopic=sub,minutes=minutes,**parts(txt))
def check(Y):
    c=0
    for i,n in Y.n.items():
        w=len(n['presentation'].split());t='kept' if 'same' in n else 'adapted' if 'from' in n else 'new'
        if t!='kept':print(i,t,w,'words')
        if not 280<=w<=600 and t!='kept':print('  !! words',i,w)
        for k,v in n.items():
            if not isinstance(v,str):continue
            v=re.sub(r'\[ (\d+) \]',r'\1',v)
            for m in re.finditer(r'(?<![\d+−×/=] )(?<![\d/])(₦?\d+(?: (?:kg|cm|m|L))?(?: [+−×] ₦?\d+(?: (?:kg|cm|m|L))?(?!/))+) = (₦?\d+(?: (?:kg|cm|m|L)\b)?)(?! [+−×])',v):
                c+=1
                if ev(m[1])!=ev(m[2]):print('  !! SUM',i,k,m[0])
        for b in(' the own ',' an own ','—','–'):
            for k,v in n.items():
                if isinstance(v,str) and b in v:print('  !!',i,k,b)
    print(c,'sums right')
