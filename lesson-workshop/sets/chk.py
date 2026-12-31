import json,sys,re
from fractions import Fraction as F
import math
d=json.load(open(sys.argv[1]))
SUB='₀₁₂₃₄₅₆₇₈₉';SUP='⁰¹²³⁴⁵⁶⁷⁸⁹'
def conv(s):
    s=s.replace('₦','').replace('π','3.14')
    s=re.sub(r'(\d+)([₀-₉]+)',lambda m:str(int(m[1],int(''.join(str(SUB.index(c)) for c in m[2])))),s)
    s=re.sub(r'(\d),(?=\d{3}\b)',r'\1',s);s=re.sub(r'(\d),(?=\d{3}\b)',r'\1',s)
    s=re.sub(r'([⁻]?[⁰¹²³⁴-⁹]+)',lambda m:'**('+m[1].replace('⁻','-').translate(str.maketrans(SUP,'0123456789'))+')',s)
    s=re.sub(r'(?<![\d/.*)])(\d+) (\d+/\d+)',r'(\1+\2)',s)
    s=re.sub(r'(?<![\d.*])(\d+)/(\d+)(?!\d)',r'(\1/\2)',s)
    s=s.replace('×','*').replace('÷','/').replace('−','-')
    s=re.sub(r'√\(([^()]+)\)',r'((\1)**0.5)',s);s=re.sub(r'√(\d+(\.\d+)?)',r'(\1**0.5)',s)
    s=re.sub(r'(\d+(\.\d+)?)%',r'(\1/100)',s)
    s=re.sub(r'\)\s*\(',')*(',s);s=re.sub(r'(\d)\(',r'\1*(',s)
    return s
UN=r'\s*(cm|mm|km|m|kg|g|litres|minutes|hours|oranges|naira|hectares|bottles|days|°)[²³]?\s*$'
def ev(s):
    s=re.sub(r'(?<=[\d)])'+UN,'',s.strip()).strip()
    try: c=conv(s)
    except ValueError: return None
    if not c or not re.fullmatch(r'[\d.+\-*/() ]+',c) or not re.search(r'\d',c): return None
    c=re.sub(r'\b0+(\d)',r'\1',c) if '.' not in c else c
    try: return float(eval(c))
    except Exception: return None
n=0
for x in d['notes']:
    for k in('presentation','evaluation','assignment','introduction','conclusion'):
        for ln in x[k].split('\n'):
            for seg in re.split(r'[;:]|, |\. |\bso\b|\band\b|,$|\.$',ln):
                if '=' not in seg: continue
                ps=seg.split('=')
                for a,b in zip(ps,ps[1:]):
                    va,vb=ev(a),ev(b)
                    if va is None or vb is None: continue
                    n+=1
                    if abs(va-vb)>1e-9*max(1,abs(va)): print(x['id'],k,'|',a.strip(),'=',b.strip(),va,vb)
print('checked',n)
