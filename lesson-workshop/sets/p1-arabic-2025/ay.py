"""ay.py: shared by p1-, p4- and j1-arabic-2025: lessons from t*.txt -> y25.Year, and a lint of the vowel signs against all old Arabic sets.
=== K old term week | 3,5            the old lesson word for word; numbers = places in the official list
=== A old term week | 3,5            then 'R field', old words, '=>', new words; or 'W field' + whole new text
=== N term week | 3,5 | Topic | Subtopic | minutes
C1: care  O: objectives  M: P: I:  S: one step (many)  B: board  E: question|answer  C:  T: task|answer ;  ' // ' = new line"""
import sys,re,json,glob,unicodedata,collections
sys.dont_write_bytecode=True
sys.path[:0]=['/work/ln']
from y25 import Year
J='\n'.join
nfc=lambda s:unicodedata.normalize('NFC',s)
AR=re.compile('[\u0600-\u06ff]')
def rlm(l):
    if not AR.search(l):return l
    l=re.sub(r'(?<![\u0600-\u06ff\u200f] )(_{2,})(?= [\u0600-\u06ff])','\u200f\\1',l)
    if not re.search('[A-Za-z]',l) and not re.match(r'[\u0600-\u06ff\u200f\d]',l):l='\u200f'+l
    if re.search('[\u0600-\u06ff][ .!:)_=]+$',l):l+='\u200f'
    return l
def fin(s):return J(rlm(l.rstrip()) for l in nfc(s).replace(' // ','\n').split('\n'))
def qa(L):
    Q=[];A=[]
    for n,l in enumerate(L,1):
        q,_,a=l.partition('|');Q.append(f'{n}. {q.strip()}')
        if a:A.append(f'{n}. {a.strip()}')
    return fin(J(Q)+('\nAnswers:\n'+J(A) if A else ''))
def new(txt,who,gap):
    D={};cur=None
    for ln in txt.strip('\n').split('\n'):
        m=re.match(r'(C1|[OMPISBECT]):(?:\s|$)(.*)',ln)
        if m:
            cur=m[1]
            if cur=='S':D.setdefault('S',[]).append([m[2]])
            else:
                assert cur not in D,ln;D[cur]=[m[2]] if m[2] else []
        elif cur=='S':D['S'][-1].append(ln)
        else:D[cur].append(ln)
    for o in D['O']:assert o[0].islower(),o
    for s in D['S']:assert re.match(r'.{2,60}?[.?!]( |$)',s[0]) and len(re.match(r'(.*?)[.?!]( |$)',s[0])[1].split())<=8,s[0][:60]
    return dict(objectives=f'By the end of the lesson, {who} should be able to:\n'+J(f'{n}. {o}' for n,o in enumerate(D['O'],1)),
      materials=fin(J(D['M'])),previous_knowledge=fin(J(D['P'])),introduction=fin(J(D['I'])),
      presentation=fin(gap.join(f'Step {n}: '+J(s).strip() for n,s in enumerate(D['S'],1))+gap+'Board summary:\n'+J(D['B'])),
      evaluation=qa(D['E']),conclusion=fin(J(D['C'])),assignment=qa(D['T'])),' '.join(D.get('C1',[])) or None
def build(base,who,gap='\n\n',extra={}):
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
                        elif k=='W':ch[fld]=fin(v)
                        else:
                            o,n=v.split('\n=>\n');ch.setdefault(fld,[]).append((o,fin(n)))
                    Y.adapt(w[1],int(w[2]),int(w[3]),cov,ch,care)
                else:
                    d,care=new(txt,who,gap);Y.new(int(w[1]),int(w[2]),cov,dict(topic=nfc(P[2]),subtopic=nfc(P[3]),minutes=int(P[4]),**d),care)
            except Exception as e:raise SystemExit(f'{f} {h}: {e!r}')
    Y.save();form(Y,base);return Y
F8=['topic','subtopic','objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']
def form(Y,base):
    for i,n in sorted(Y.n.items()):
        if 'same' in n:continue
        p=n['presentation'];f=[];pw=len(p.split());st=re.findall(r'(?m)^Step (\d+): ',p);q,a=n['evaluation'].split('Answers:')
        nq=len(re.findall(r'(?m)^\d+\.',q));na=len(re.findall(r'(?m)^\d+\.',a));bs=len(p.split('Board summary:')[1].split());nt=len(re.findall(r'(?m)^\d+\.',n['assignment'].split('Answers:')[0]))
        if not (280 if 'from' not in n else 250)<=pw<=600:f.append(f'words {pw}')
        if ''.join(st)!='123456'[:len(st)] or not 4<=len(st)<=6:f.append(f'steps {st}')
        if nq!=na or not 5<=nq<=7:f.append(f'eval {nq}/{na}')
        if not (25 if base[:2]=='p1' else 80)<=bs<=200:f.append(f'board {bs}')
        if not 3<=nt<=5:f.append(f'tasks {nt}')
        t=J(str(n[k]) for k in F8)
        for x in re.findall(r"\bthe own\b|\ban own\b|.{8}[‘’“”—–…*#]|[^\n]  [^\n]",t):f.append('look '+x)
        if base[0]=='p' and 'student' in t.lower():f.append('student')
        if base[0]=='j' and 'pupil' in t.lower():f.append('pupil')
        if f:print(i,f)
H='\u064b-\u0652\u0670'
WR=re.compile('[\u0621-\u0652\u0670]+')
def words(d):return [(n['id'],w) for n in d['notes'] for k in F8 for w in WR.findall(nfc(n[k]))]
sk=lambda w:re.sub(f'[{H}]','',w)
def lint(base):
    O=collections.defaultdict(set)
    for s in('p1','p2','p3','p4','p5','p6','j1','j2','j3'):
        for i,w in words(json.load(open(f'/work/ln/out/{s}-arabic.json',encoding='utf-8'))):O[sk(w)].add(w)
    d=json.load(open(f'/work/ln/out/{base}-2025.json',encoding='utf-8'));d['notes']=[n for n in d['notes'] if 'same' not in n]
    W=collections.defaultdict(set);[W[w].add(i[-4:]) for i,w in words(d)]
    bare=[]
    for w in W:
        L=re.findall(f'([\u0621-\u064a])([{H}]*)',w)
        if len(L)<2:continue
        for i,(c,h) in enumerate(L):
            n=L[i+1] if i+1<len(L) else ('','');p=L[i-1] if i else ('','')
            if h=='' and not(c in 'اىآ' or c=='و' and 'ُ' in p[1] or c=='ي' and 'ِ' in p[1] or c=='ل' and p[0]=='ا' and 'ّ' in n[1] or c=='ل' and p[0]=='ل'):bare.append((w,sorted(W[w])));break
    print('words',len(W),'BARE',bare)
    print('-- letters known, signs not seen before');[print(w,'| old:',' '.join(sorted(O[sk(w)])),'|',*sorted(W[w])) for w in sorted(W) if w not in O[sk(w)] and O.get(sk(w))]
    print('-- new words');print(' ; '.join(w+' '+sorted(W[w])[0] for w in sorted(W) if not O.get(sk(w))))
    S=collections.defaultdict(set);[S[sk(w)].add(w) for w in W]
    print('-- several signs in this set');[print(' '.join(sorted(v))) for v in S.values() if len(v)>1]
