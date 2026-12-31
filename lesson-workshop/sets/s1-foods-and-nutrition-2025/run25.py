"start(set) gives Year, keep-function and the names of the official topics; finish() saves, makes the figures"
import sys,json;sys.path[:0]=['/work/ln','/work/ln/tmp/s1-foods-and-nutrition-2025']
from y25 import Year
from lib25 import load
def start(s):
    Y=Year(s);Y._names=[o['topic'] for o in json.load(open(f'/work/newcur/cmp/{s}.json'))['official']];Y.official(Y._names)
    def k(o,t,w,*c):
        if '-' not in o[:2]and not o[0].isdigit():pass
        i=o if o.count('-')>2 else s+'-'+o
        Y.keep(i,t,w,[Y._names[x-1] for x in c])
    return Y,k
