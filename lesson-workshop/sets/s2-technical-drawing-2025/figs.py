from td2 import *
import td2
SET_=Set('s2-technical-drawing-2025')
def fig(i,F,t,a,n=1,K=K,SET_=SET_):
    w=F.check();
    if w:print(i,n,w)
    x=F.crossings()
    if x:print('  look',i,n,x)
    SET_.add(K+i,n,F,t,a)
import os
for f_n in('figs1.py','figs2.py','figs3.py'):
    if os.path.exists(D_+f_n):exec(compile(open(D_+f_n).read(),f_n,'exec'),globals())
SET_.save()
