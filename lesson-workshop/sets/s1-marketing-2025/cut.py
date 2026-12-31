"""cut.py folder: applies cuts.txt (lines: old ||| new ; new may be empty) to t1..t3, once each"""
import sys,os
D=sys.argv[1];T={f:open(f'{D}/{f}').read() for f in('t1.txt','t2.txt','t3.txt') if os.path.exists(f'{D}/{f}')};bad=0
for l in sys.stdin.read().split('\n'):
    if not l.strip():continue
    o,_,n=l.partition('|||');n=n.replace('\\n','\n');o=o.replace('\\n','\n')
    h=[f for f in T if o in T[f]]
    c=sum(t.count(o) for t in T.values())
    if c!=1:print(c,'times:',o[:80]);bad+=1;continue
    T[h[0]]=T[h[0]].replace(o,n)
for f in T:open(f'{D}/{f}','w').write(T[f])
print('bad',bad)
