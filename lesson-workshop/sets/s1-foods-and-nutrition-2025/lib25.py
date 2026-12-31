# cov = numbers of the official topics (1 = first one in cmp/<set>.json, given in Y._names)
# reads lesson texts: "=== new T W" or "=== adapt old-id T W"; lines cov/top/sub/min/care; then [obj] [mat] [prev] [intro] [pres] [eval] [conc] [assi] (each a whole text); [name~] = replacements "<<old>> old words >>> new words", one per <<...>> block
import sys,re
sys.path.insert(0,'/work/ln')
K=dict(obj='objectives',mat='materials',prev='previous_knowledge',intro='introduction',pres='presentation',eval='evaluation',conc='conclusion',assi='assignment')
HEAD='By the end of the lesson, students should be able to:\n'
def load(Y,fn):
    for b in re.split(r'^=== ',open(fn,encoding='utf-8').read(),flags=re.M)[1:]:
        h,_,b=b.partition('\n');h=h.split();P=re.split(r'^\[(\w+~?)\][ \n]?',b,flags=re.M);m={}
        for l in P[0].strip().split('\n'):
            if l.strip():k,_,v=l.partition(': ');m[k]=v.strip()
        t={}
        for k,v in zip(P[1::2],P[2::2]):
            v=v.strip()
            if k.endswith('~'):
                L=[]
                for r in re.split(r'^<<',v,flags=re.M)[1:]:
                    a,s,c=r.partition('>>>');assert s,(h,r[:50]);L.append((a.strip(),c.strip()))
                t[K[k[:-1]]]=L
            else:
                if k=='obj':v=HEAD+v
                t[K[k]]=v
        for a,c in(('top','topic'),('sub','subtopic')):
            if a in m:t[c]=m[a]
        if 'min' in m:t['minutes']=int(m['min'])
        cov=[Y._names[int(x)-1] for x in m['cov'].split()];care=m.get('care')
        if h[0]=='new':t.setdefault('minutes',80);Y.new(int(h[1]),int(h[2]),cov,t,care=care)
        elif h[0]=='adapt':Y.adapt(h[1],int(h[2]),int(h[3]),cov,t,care=care)
        else:raise ValueError(h)
