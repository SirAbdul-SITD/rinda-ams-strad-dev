"""shared by the four Hausa sets of 2025: reads the lessons from t*.txt.
=== K old term week | 3,5          the old lesson word for word; numbers = places in the official list
=== A old term week | 3,5          then blocks: 'W field' + whole new text, or 'R field' + old text + '=>' + new text
=== N term week | 3,5 | Topic | Subtopic | minutes
C1: care   O: objectives  M: P: I:  S: one step (many)  B: board  E: question|answer  C:  T: task|answer"""
import sys,re,json,glob
sys.dont_write_bytecode=True
sys.path[:0]=['/work/ln']
from y25 import Year
J='\n'.join
def qa(L):
    Q=[];A=[]
    for n,l in enumerate(L,1):
        q,_,a=l.partition('|');Q.append(f'{n}. {q.strip()}')
        if a:A.append(f'{n}. {a.strip()}')
    return J(Q)+('\nAnswers:\n'+J(A) if A else '')
def new(txt,big):
    D={};cur=None
    for ln in txt.strip('\n').split('\n'):
        m=re.match(r'(C1|[OMPISBECT]):\s?(.*)',ln)
        if m:
            cur=m[1]
            if cur=='S':D.setdefault('S',[]).append([m[2]])
            else:
                assert cur not in D,ln;D[cur]=[m[2]] if m[2] else []
        elif cur=='S':D['S'][-1].append(ln)
        else:D[cur].append(ln)
    assert 4<=len(D['S'])<=6,len(D['S'])
    sp='\n\n' if big else '\n'
    return dict(objectives='By the end of the lesson, pupils should be able to:\n'+J(f'{n}. {o}' for n,o in enumerate(D['O'],1)),
      materials=J(D['M']),previous_knowledge=J(D['P']),introduction=J(D['I']),
      presentation=sp.join(f'Step {n}: '+J(s) for n,s in enumerate(D['S'],1))+sp+'Board summary:\n'+J(D['B']),
      evaluation=qa(D['E']),conclusion=J(D['C']),assignment=qa(D['T'])),' '.join(D.get('C1',[])) or None
def build(base,big=False):
    Y=Year(base);off=[x['topic'] for x in json.load(open(f'/work/newcur/cmp/{base}.json',encoding='utf-8'))['official']];Y.official(off)
    for f in sorted(glob.glob(f'/work/ln/tmp/{base}-2025/t*.txt')):
        for b in re.split(r'(?m)^=== ',open(f,encoding='utf-8').read())[1:]:
            h,_,txt=b.partition('\n');P=[x.strip() for x in h.split('|')];w=P[0].split();cov=[off[int(i)-1] for i in P[1].split(',')]
            try:
                if w[0]=='K':assert not txt.strip(),h;Y.keep(w[1],int(w[2]),int(w[3]),cov)
                elif w[0]=='A':
                    ch={};care=None
                    for q in re.split(r'(?m)^(?=[RW] \w+$)',txt):
                        if not q.strip():continue
                        a,_,v=q.partition('\n');k,fld=a.split();v=v.strip('\n')
                        if fld=='care':care=v
                        elif k=='W':ch[fld]=v
                        else:
                            o,n=v.split('\n=>\n') if '\n=>\n' in v else (v[:-3].rstrip('\n'),'')
                            ch.setdefault(fld,[]).append((o,n))
                    Y.adapt(w[1],int(w[2]),int(w[3]),cov,ch,care)
                else:
                    d,care=new(txt,big);Y.new(int(w[1]),int(w[2]),cov,dict(topic=P[2],subtopic=P[3],minutes=int(P[4]),**d),care)
            except Exception as e:raise SystemExit(f'{f} {h}: {e!r}')
    Y.save();lint(base);return Y
def lint(base):
    d=json.load(open(f'/work/ln/out/{base}-2025.json',encoding='utf-8'))
    for n in d['notes']:
        t=J(str(n[k]) for k in('topic','subtopic','objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment'))
        if re.search('[\u0400-\u04ff]',t+J(n['covers'])):print(n['id'],'CYRILLIC')
        if 'same' in n:continue
        for m in re.finditer(r'[ƴ“”‘’—–…*#]|\bthe own\b|\ban own\b|  ',t):print(n['id'],'?',repr(t[max(0,m.start()-20):m.end()+20]))
        w=len(n['presentation'].split())
        lo,hi=(240,410) if base[:2] in('p1','p2') else (280,620)
        if not lo<=w<=hi or 'from' not in n and w>hi:print(n['id'],'words',w)
