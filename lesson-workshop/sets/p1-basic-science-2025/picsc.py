"small pictures for p1- and p2-basic-science-2025; uses the drawings of the old sets of the lower primary"
import sys
sys.dont_write_bytecode=True
sys.path[:0]=['/work/ln','/work/ln/tmp/p6-cultural-and-creative-arts','/work/ln/tmp/p1-basic-technology']
from fig import *
import importlib.util as _u
def _load(n,p):
    s=_u.spec_from_file_location(n,p);m=_u.module_from_spec(s);s.loader.exec_module(m);return m
import figt
from figt import who,lampo,fan_h,mortar,blender,plane,ship,canoe,waves
bt=_load('btdraw','/work/ln/tmp/p4-basic-technology/bt_draw.py')
SK='#c98d5b';YEL='#f7d21e';BROWN='#d9b58c'
def T(F,x,y,t,**k):F.text(x,y,t,**k)
def grid(F,items,cols,w,h,x0=4,y0=4,gap=6,cap=22,bold=True,num=False):
    "boxes with words at the bottom inside; gives middle x, ground y, left, top"
    R=[]
    for i,t in enumerate(items):
        x=x0+i%cols*(w+gap);y=y0+i//cols*(h+gap);F.rect(x,y,w,h,r=6,fill='white',sw=1.5)
        c=cap+(17*t.count('\n'))
        T(F,x+w/2,y+h-c/2-1,t,bold=bold)
        if num:F.mark(x+15,y+15,i+1)
        R.append((x+w/2,y+h-c-4,x,y))
    return R
def radio(F,x,y,k=1):
    with F.at(x,y,k):
        F.line(24,-20,40,-44,w=2.4);F.rect(-40,-20,80,44,r=6,fill='mred');F.circle(-17,2,14,fill='white');[F.circle(-17,2,r,w=1.2) for r in(5,9.5)];F.rect(6,-12,27,11,fill='white',sw=1.5);F.circle(13,13,4,fill='white',w=1.5);F.circle(27,13,4,fill='white',w=1.5)
def soundw(F,x,y,n=3,flip=1,r0=8,d=7):[F.arc(x,y,r0+i*d,-38,38,stroke='blue',w=2.4) if flip>0 else F.arc(x,y,r0+i*d,142,218,stroke='blue',w=2.4) for i in range(n)]
def fire(F,x,y,k=1):
    "logs on y"
    with F.at(x,y,k):F.icon('fire',0,-36,62)
def logs(F,x,y,k=1):
    with F.at(x,y,k):
        for a,r in((-16,12),(16,-12)):
            with F.at(a,-5,1,r):F.rect(-24,-5,48,10,r=4,fill=BROWN,sw=1.8)
