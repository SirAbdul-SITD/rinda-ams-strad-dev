import sys;sys.path.insert(0,'/work/ln');sys.path.insert(0,'/work/ln/tmp/s1-home-management-2025')
import json,os
from y25 import Year
from h import load,sums
B='s1-home-management';D=f'/work/ln/tmp/{B}-2025/'
if __name__=='__main__':
    Y=Year(B)
    load(Y,*[D+x for x in('t1.txt','t2.txt','t3.txt') if os.path.exists(D+x)])
    if len(sys.argv)>1:Y.official(sorted({c for n in Y.n.values() for c in n['covers']}))
    else:Y.official([o['topic'] for o in json.load(open(f'/work/newcur/cmp/{B}.json'))['official']])
    Y.save()
    if os.path.exists(D+'figs.py'):exec(open(D+'figs.py').read(),{})
    sums(f'/work/ln/out/{B}-2025.json')
