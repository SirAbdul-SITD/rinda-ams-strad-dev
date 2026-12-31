import sys
def ed(fn,L):
    s=open(fn,encoding='utf-8').read()
    for a,b in L:
        if s.count(a)!=1:raise SystemExit(f'{fn} {s.count(a)}x: {a[:70]}')
        s=s.replace(a,b)
    open(fn,'w',encoding='utf-8').write(s)
