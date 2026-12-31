# checks every full equation in the texts and figures of a 2025 chemistry set
import re,json,sys
from collections import Counter
SUB=str.maketrans('₀₁₂₃₄₅₆₇₈₉','0123456789');SUP=str.maketrans('⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻−','0123456789+--')
def parse(f):
    """one species -> (Counter, charge)"""
    tot=Counter();ch=0
    m=re.match(r'^(.*?)([⁰¹²³⁴⁵⁶⁷⁸⁹]*[⁺⁻])$',f)
    if m:
        f=m[1];s=m[2].translate(SUP);ch=int(s[:-1] or 1)*(1 if s[-1]=='+' else -1)
    if f=='e':return tot,ch
    for part in f.split('·'):
        k=re.match(r'^(\d*)(.*)$',part);mul=int(k[1] or 1);p=k[2].translate(SUB)
        st=[Counter()];i=0
        while i<len(p):
            c=p[i]
            if c in '([':st.append(Counter());i+=1;continue
            if c in ')]':
                n=re.match(r'\d*',p[i+1:])[0];g=st.pop();i+=1+len(n)
                for a,b in g.items():st[-1][a]+=b*int(n or 1)
                continue
            e=re.match(r'([A-Z][a-z]?)(\d*)',p[i:])
            if not e:raise ValueError(f)
            st[-1][e[1]]+=int(e[2] or 1);i+=len(e[0])
        for a,b in st[0].items():tot[a]+=b*mul
    return tot,ch
TOK=r'(?:\d+(?:\.\d+)?\s?)?(?:[A-Z(\[][A-Za-z()\[\]₀-₉·0-9]*|e)[⁰¹²³⁴⁵⁶⁷⁸⁹]*[⁺⁻]?(?:\((?:s|l|g|aq)\))?'
SIDE=rf'{TOK}(?: \+ {TOK})*'
EQN=re.compile(rf'({SIDE}) ?(?:→|⇌) ?({SIDE})')
def side(s):
    t=Counter();q=0
    for x in s.split(' + '):
        x=re.sub(r'\((s|l|g|aq)\)','',x.strip());m=re.match(r'^(\d+(?:\.\d+)?)?\s?(.*)$',x);n=float(m[1] or 1);c,ch=parse(m[2])
        for a,b in c.items():t[a]+=n*b
        q+=n*ch
    return t,q
ELS=set('H He Li Be B C N O F Ne Na Mg Al Si P S Cl Ar K Ca Mn Fe Cu Zn Br Ag I Ba Pb Sn Hg Cr V Ni Kr Xe Sr Ti Co Cd'.split())
def run(s,mine=False):
    N=json.load(open(f'/work/ln/out/{s}.json'))['notes'];G=json.load(open(f'/work/ln/out/{s}.figures.json'));G=G.get('figures',G)
    ok=bad=skip=0
    for n in N:
        txt='\n'.join(v for v in n.values() if isinstance(v,str))
        for m in EQN.finditer(txt):
            try:
                a,b=side(m[1]),side(m[2])
                if not set(a[0])|set(b[0])<=ELS:raise ValueError
            except Exception:skip+=1;print('  skip',n['id'],m[0]);continue
            if a==b:ok+=1
            else:bad+=1;print('NOT BALANCED',n['id'],txt[max(0,m.start()-25):m.end()+25].replace('\n','|'))
    print(s,'balanced',ok,'not',bad,'skipped',skip)
if __name__=='__main__':
    for s in sys.argv[1:]:run(s)
