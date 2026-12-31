"""Reads the text files of the four commerce/accounting sets. Block head:
=new t w min | covers;covers | topic | subtopic
=ad oldid t w | covers | topic | subtopic | min      (topic, subtopic, min may be empty = as old)
=keep oldid t w | covers
Fields: @O objectives (one a line, no numbers) @M @P @I @S @E @C @A (whole), @W care, @X n,n figures to take out
Replacements in =ad: @S~ then lines <<<old >>>new (may run over lines)."""
import re,sys
sys.path.insert(0,'/work/ln')
K={'O':'objectives','M':'materials','P':'previous_knowledge','I':'introduction','S':'presentation','E':'evaluation','C':'conclusion','A':'assignment'}
def obj(t):
    return 'By the end of the lesson, students should be able to:\n'+'\n'.join(f'{i}. {l.strip()}' for i,l in enumerate(t.strip().split('\n'),1))
def load(Y,*files):
    out=[]
    for fn in files:
        for b in re.split(r'^(?==(?:new|ad|keep) )',open(fn,encoding='utf-8').read(),flags=re.M):
            if not b.strip():continue
            b=re.sub(r'^(@[A-Z]~)<<<',r'\1\n<<<',b,flags=re.M)
            assert not re.search(r'^@[A-Z]~?(?![ \n~])',b,flags=re.M),b[:80]
            head,_,body=b.partition('\n');h=[x.strip() for x in head.split('|')];a=h[0].split();cov=[c.strip() for c in h[1].split(';')]
            F={}
            for m in re.finditer(r'^@([A-Z]~?)(?: |\n)(.*?)(?=^@[A-Z]~?(?: |\n)|\Z)',body,flags=re.M|re.S):F[m[1]]=m[2].strip()
            care=F.pop('W',None);X=[int(x) for x in F.pop('X','').split(',') if x]
            if a[0]=='=keep':Y.keep(a[1],int(a[2]),int(a[3]),cov);continue
            d={}
            for k,v in F.items():
                if k.endswith('~'):
                    d[K[k[0]]]=[(o.strip('\n'),n.strip('\n')) for o,n in re.findall(r'<<<(.*?)>>>(.*?)(?=<<<|\Z)',v,flags=re.S)]
                else:d[K[k]]=obj(v) if k=='O' else v
            if a[0]=='=new':
                d.update(topic=h[2],subtopic=h[3],minutes=int(a[3]));i=Y.new(int(a[1]),int(a[2]),cov,d,care=care)
            else:
                for j,k in((2,'topic'),(3,'subtopic'),(4,'minutes')):
                    if len(h)>j and h[j]:d[k]=int(h[j]) if k=='minutes' else h[j]
                i=Y.adapt(a[1],int(a[2]),int(a[3]),cov,d,care=care)
            for k_ in K.values():Y.n[i][k_]=re.sub(r'\n{3,}','\n\n',Y.n[i][k_]).strip()
            for x in X:
                Y.n[i]['figures']=[g for g in Y.n[i]['figures'] if g['n']!=x];Y.f.pop(f'{i}-{x}')
            if not Y.n[i].get('figures'):Y.n[i].pop('figures',None)
    return Y
NUM=r'-?₦?\d[\d,]*(?:\.\d+)?%?'
def sums(f,ids=None,verbose=False):
    """checks every chain  a op b op c = d  in the text; prints what does not agree"""
    import json;bad=0;n_=0
    u=r'(?: (?:dollars|bags|units|cartons|pairs|shares|months|days|tonnes|goods|loaves|tins))?'
    term=r'\(?-?₦?\d[\d,]*(?:\.\d+)?%?'+u+r'\)?'
    rx=re.compile(r'(?<![\d,.])'+term+r'(?: [-+×÷−] '+term+r')+(?: = (?:about |-)?'+term+r'(?: [-+×÷−] '+term+r')*)+')
    for n in json.load(open(f))['notes']:
        if ids and n['id'] not in ids:continue
        for k in K.values():
            for m in rx.finditer(n[k]):
                n_+=1;vals=[]
                for p in m[0].split(' = '):
                    e=re.sub(u[3:-2] if 0 else r' (?:dollars|bags|units|cartons|pairs|shares|months|days|tonnes|goods|loaves|tins)','',p).replace('about ','').replace('₦','').replace(',','').replace('%','').replace('×','*').replace('÷','/').replace('−','-')
                    if e.count('(')!=e.count(')'):e=e.replace('(','').replace(')','')
                    try:vals.append(eval(e))
                    except Exception as x:vals.append(None)
                v=[x for x in vals if x is not None]
                if any(abs(x-v[0])>max(0.006*abs(v[0]) if abs(v[0])<1000 and x!=int(x) else 0.51 if 'about' in m[0] else 0.051,1e-9) for x in v):
                    print('SUM?',n['id'],k[:4],m[0],v);bad+=1
    print('sums looked at',n_,'to check',bad)
def plan(base,intro,dec,folder):
    import json
    d=json.load(open(f'/work/ln/out/{base}-2025.json'));o=[f'# Plan: {base}-2025','',intro,'']
    for t in(1,2,3):
        o.append(f'Term {t}')
        for n in d['notes']:
            if n['term']==t:o.append(f"{n['week']} {n['topic']}: {n['subtopic']} [{n['minutes']}] | {'; '.join(n['covers'])} | "+('keep '+n['same'] if 'same' in n else 'adapt '+n['from'] if 'from' in n else 'new'))
        o.append('')
    o+=['Decisions']+['- '+x for x in dec];open(folder+'/plan.md','w').write('\n'.join(o)+'\n')
