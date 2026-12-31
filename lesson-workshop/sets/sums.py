import json,sys,re
from fractions import Fraction as F
d=json.load(open(sys.argv[1]));tot=0
num=r'(?:₦)?\d[\d,]*(?:\.\d+)?(?: \d+/\d+|/\d+)?'
def v(s):
    s=s.replace('₦','').replace(',','').strip();r=F(0)
    for p in s.split(): r+=F(p)
    return r
pat=re.compile(rf'(?<![\d/(])({num}(?: [+\-x÷] {num})+) = ({num})(?: remainder (\d+))?(?! [+\-x÷] )')
for n in d['notes']:
    for k in ('introduction','presentation','evaluation','conclusion','assignment'):
        for m in pat.finditer(n[k]):
            tot+=1
            e=re.sub(num,lambda q:f"v('{q.group()}')",m[1]).replace(' x ','*').replace('÷','/')
            try: a=eval(e)
            except Exception as x: print('?',n['id'],m[0],x);continue
            if m[3]:
                q=re.findall(num,m[1]); ok=v(q[0])//v(q[1])==v(m[2]) and v(q[0])%v(q[1])==int(m[3])
            else: ok=a==v(m[2])
            if not ok: print('BAD',n['id'],k,m[0])
    # numbered answers for bare sums
    for k in('evaluation','assignment'):
        if 'Answers:' not in n[k]: continue
        q,a=n[k].split('Answers:')[:2]
        Q=dict(re.findall(r'^(\d)\. (.*)$',q,re.M));A=dict(re.findall(r'^(\d)\. (.*)$',a,re.M))
        if set(Q)!=set(A) and A: print('COUNT',n['id'],k,set(Q)^set(A))
        for i,x in Q.items():
            m=re.match(rf'^({num} [+\-x÷] {num}(?: [+] {num})*)(?: \(.*\))?$',x)
            if m:
                tot+=1
                e=eval(re.sub(num,lambda q:f"v('{q.group()}')",m[1]).replace(' x ','*').replace('÷','/'))
                ans=A[i];r=re.match(rf'^({num})(?: remainder (\d+))?',ans)
                if r[2]: 
                    dv=v(m[1].split(' ÷ ')[1]);val=v(r[1])+F(int(r[2]))/dv
                else: val=v(r[1])
                if val!=e: print('BADANS',n['id'],k,i,x,ans,e)
            m=re.match(r'^([^\[]*)\[ \]([^\[]*)$',x)
            if m and '=' in x and A[i][:1].isdigit():
                tot+=1;y=x.replace('[ ]',re.match(r'\d+',A[i])[0]);L,R=y.split('=')
                if eval(L.replace(' x ','*').replace('÷','/'))!=eval(R): print('BADOPEN',n['id'],i,y)
print('checked',tot)
