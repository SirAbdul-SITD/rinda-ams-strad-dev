"french 2025: text builder for the four sets. nNN.txt holds new lessons (@@ t-ww minutes), make.py the kept and adapted ones"
import sys,re;sys.path[:0]=['/work/ln']
from y25 import Year
K={'T':'topic','S':'subtopic','C':'covers','O':'objectives','M':'materials','K':'previous_knowledge','I':'introduction','P':'presentation','E':'evaluation','F':'conclusion','A':'assignment'}
def fr(t):return re.sub(r' ([?!:;»])','\u00a0\\1',t).replace('« ','«\u00a0')
class F25(Year):
    def __init__(s,base,official,who):super().__init__(base);s.official(official);s.who=who;s.o=official
    def cov(s,c):return [s.o[int(x)-1] for x in str(c).split(',')]
    def K(s,o,t,w,c):s.keep(o,t,w,s.cov(c))
    def A(s,o,t,w,c,ch,care=None):s.adapt(o,t,w,s.cov(c),{k:([(fr(a),fr(b)) for a,b in v] if isinstance(v,list) else fr(v) if isinstance(v,str) else v) for k,v in ch.items()},care)
    def N(s,files,care={}):
        for f in files:
            for b in re.split(r'(?m)^@@ ',open(f,encoding='utf-8').read())[1:]:
                h,b=b.split('\n',1);w,m=h.split();q=re.split(r'(?m)^([TSCOMKIPEFA])> ?',b);v={K[a]:x.strip() for a,x in zip(q[1::2],q[2::2])}
                assert set(v)==set(K.values()) and len(q)==2*len(K)+1,(w,set(K.values())-set(v))
                c=s.cov(v.pop('covers'));v['objectives']=f'By the end of the lesson, {s.who} should be able to:\n'+v['objectives']
                n={k:fr(v[k]) for k in['topic','subtopic']};n['minutes']=int(m);n.update({k:fr(v[k]) for k in['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']})
                s.new(int(w[0]),int(w[2:]),c,n,care.get(w))
def bubble(F,x,y,w,h,t,px,py):
    "speech balloon, top left x,y; tail points to px,py; several lines with \\n"
    e=y+h;c=min(max(px,x+16),x+w-16);F.path(f'M{x+8} {y} L{x+w-8} {y} Q{x+w} {y} {x+w} {y+8} L{x+w} {e-8} Q{x+w} {e} {x+w-8} {e} L{c+7} {e} L{px} {py} L{c-7} {e} L{x+8} {e} Q{x} {e} {x} {e-8} L{x} {y+8} Q{x} {y} {x+8} {y} Z',fill='white',w=1.8)
    L=t.split('\n')
    for j,q in enumerate(L):F.text(x+w/2,y+h/2+(j-(len(L)-1)/2)*17,q,halo=False,size=15,bold=True)
