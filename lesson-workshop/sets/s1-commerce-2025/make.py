import sys;sys.path.insert(0,'/work/ln');sys.path.insert(0,'/work/ln/tmp/s1-commerce-2025')
import json,os
from y25 import Year
from h import load,sums
D='/work/ln/tmp/s1-commerce-2025/';B='s1-commerce'
Y=Year(B)
load(Y,*[D+x for x in('t1.txt','t2.txt','t3.txt') if os.path.exists(D+x)])
Y.official([o['topic'] for o in json.load(open(f'/work/newcur/cmp/{B}.json'))['official']])
if __name__=='__main__':
    sys.path.insert(0,'/work/ln/tmp');from edrev import review;review(Y,D+'review.txt')   # corrections of the editor
    Y.save()
    if os.path.exists(D+'figs.py'):exec(open(D+'figs.py').read(),{})
    sums(f'/work/ln/out/{B}-2025.json')
