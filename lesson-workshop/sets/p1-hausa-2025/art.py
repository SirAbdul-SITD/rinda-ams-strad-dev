"""pictures for the four Hausa sets of 2025. Takes small drawings from finished sets by reading their source (nothing there is run or changed)."""
import sys,re,ast
sys.dont_write_bytecode=True
sys.path[:0]=['/work/ln','/work/ln/tmp/p1-hausa']
from hlib import *
FUR='#e7c48f'
def take(path,names,ns=None):
    "functions and small constants with these names from a file"
    src=open('/work/ln/tmp/'+path,encoding='utf-8').read();t=ast.parse(src);g=ns if ns is not None else globals()
    for n in t.body:
        ok=isinstance(n,(ast.FunctionDef,ast.ClassDef)) and n.name in names
        ok=ok or isinstance(n,ast.Assign) and any(isinstance(x,ast.Name) and x.id in names for q in n.targets for x in ast.walk(q))
        ok=ok or isinstance(n,ast.FunctionDef) and any(isinstance(d,ast.Call) and d.args and isinstance(d.args[0],ast.Constant) and '@'+str(d.args[0].value) in names for d in n.decorator_list)
        if ok:exec(compile(ast.Module([n],[]),path,'exec'),g)
def T(F,x,y,t,**k):F.text(x,y,t,halo=False,**k)
take('p1-arabic/adraw.py',['@lion','@monkey','@camel','@giraffe'])
take('p2-hausa/make.py',['@kura','boat'])
BR='#8a5a34';TAN='#d9b48f'
take('p5-hausa/kit5.py',['spool','cloth','potc','gazelle'])
take('p1-social-and-citizenship-studies/make.py',['coatarms','_hs'])
_ca=coatarms
def coat(F,x,y,k):
    globals()['F']=F;_ca(x,y,k)
def flag(F,x,y,w,h,pole=0):
    for i in range(3):F.rect(x+i*w/3,y,w/3,h,fill='green' if i!=1 else 'white',sw=1.4)
    if pole:F.line(x-2,y-5,x-2,y+pole,w=4)
def money(F,x,y,t,w=54,h=28,fill='lgreen',size=14):
    F.rect(x-w/2,y-h/2,w,h,r=2,fill=fill,sw=1.8);F.rect(x-w/2+3,y-h/2+3,w-6,h-6,fill='none',sw=1);T(F,x,y,t,bold=True,size=size)
def tick(F,x,y,r=9):F.polyline([(x-r,y),(x-r*.25,y+r*.8),(x+r,y-r)],w=4,stroke='green')
def cross(F,x,y,r=8):F.line(x-r,y-r,x+r,y+r,w=4,stroke='red');F.line(x-r,y+r,x+r,y-r,w=4,stroke='red')
@new('barewa')
def _(F):gazelle(F,-4,46,.86)
def num(F,x,y,n,r=11):F.circle(x,y,r,fill='white',w=1.8);T(F,x,y,str(n),bold=True)
def cells(F,names,cols=2,w=192,h=112,hy=40,gap=8,x0=4,y0=4,n=False,size=None):
    "boxes with words under each; gives i, x, y, middle, ground"
    for i,t in enumerate(names):
        x=x0+i%cols*(w+gap);y=y0+i//cols*(h+hy);F.rect(x,y,w,h,r=5,fill='white',sw=1.6);T(F,x+w/2,y+h+(hy-6)/2+1,t,bold=True,size=size)
        if n:num(F,x+15,y+15,i+1)
        yield i,x,y,x+w/2,y+h-9
def bx(F,x,y,w,h,t,c='white',**k):F.rect(x,y,w,h,r=6,fill=c,sw=1.6);T(F,x+w/2,y+h/2,t,**k)
def bench(F,x,g,w=60,h=30):F.rect(x-w/2,g-h,w,6,fill=TAN,sw=1.8);F.line(x-w/2+5,g-h+6,x-w/2+5,g,w=3);F.line(x+w/2-5,g-h+6,x+w/2-5,g,w=3)
def dogrun(F,x,y,k=1,flip=False):
    with F.at(x,y,k,0,flip):pic(F,'dog',0,0,60)
take('p4-igbo/draw.py',['shirt'])
PIC['riga']=lambda F:shirt(F,0,0,.9,'mblue')
import math
take('p1-computer-studies/compfig.py',['phone','key_','_ph'])
take('p1-computer-studies/lib.py',['screen','kboard','cmouse','tower','radio','tv','phone2','tablet','laptop','desktop','key'])
def sticks(F,x,y,n=10,h=50,tie=True):
    for j in range(n):
        d=j-(n-1)/2;F.line(x+d*2.6,y,x+d*3.4,y-h,w=1.7)
    if tie:F.rect(x-16,y-h*.58,32,7,r=2,fill='mred',sw=1.4)
def sewm(F,x,y,k=1):
    "sewing machine on a table; ground at y"
    with F.at(x,y,k):
        F.rect(-52,-42,104,7,fill=TAN,sw=1.8);F.line(-42,-35,-42,0,w=3);F.line(42,-35,42,0,w=3)
        F.path('M-34 -46 L34 -46 L34 -54 L-34 -54 Z',fill='ink');F.path('M18 -54 L18 -82 C18 -92 6 -94 -28 -92 L-34 -78 L-26 -72 L-20 -80 L2 -80 L2 -54 Z',fill='mgrey');F.line(-29,-73,-29,-55,w=2);F.circle(30,-78,11,fill='white',w=2.4);F.dot(30,-78,2.4)
        F.path('M-50 -44 C-40 -52 -20 -52 -10 -44 Z',fill='mblue',w=1.6)
def bin_(F,x,g,k=1):
    with F.at(x,g,k):F.path('M-16 -36 L16 -36 L12 0 L-12 0 Z',fill='mgreen');F.rect(-19,-41,38,6,r=2,fill='green',sw=1.6)
def zebra(F,x,y,w,h,n=5):
    for i in range(n):F.rect(x+i*w/n+w/n*.15,y,w/n*.65,h,fill='white',sw=1.2)
take('j2-hausa/own.py',['kalangu','goge','kakaki','sarewa'])
def ganga(F,x,y,k=1):
    with F.at(x,y,k):F.path('M-30 -30 L-26 34 C-14 42 14 42 26 34 L30 -30 Z',fill='mred');F.ellipse(0,-30,30,9,fill='white');F.path('M-29 -22 L-14 38 L0 -21 L14 38 L29 -22',w=1.6);F.line(28,-56,6,-34,w=4,stroke=BR)
def garaya(F,x,y,k=1):
    with F.at(x,y,k):
        F.path('M2 -6 L56 -34 L59 -28 L6 2 Z',fill=BR,w=1.8);F.path('M-46 14 C-50 -6 -8 -22 6 -8 C20 8 -8 38 -30 34 C-40 32 -45 24 -46 14 Z',fill='#f0dfc0');F.line(-32,22,52,-33,w=1.3);F.line(-28,26,55,-29,w=1.3);F.line(-34,16,-24,32,w=3)
def algaita(F,x,y,k=1):
    with F.at(x,y,k,18):F.path('M-46 -4 L22 -6 C34 -8 44 -18 50 -24 L50 24 C44 18 34 8 22 6 L-46 4 Z',fill='#b98a5e');F.line(-46,0,-60,0,w=3);F.circle(-49,0,6,fill='lgrey',w=1.6);[F.circle(-24+i*14,0,2.6,fill='ink',w=1) for i in range(4)]
def river(F,x,y,w,h):
    F.path(f'M{x} {y} Q{x+w*.125} {y-6} {x+w*.25} {y} Q{x+w*.375} {y+6} {x+w*.5} {y} Q{x+w*.625} {y-6} {x+w*.75} {y} Q{x+w*.875} {y+6} {x+w} {y} L{x+w} {y+h} L{x} {y+h} Z',fill='lblue',stroke='blue',w=1.6)
def hnet(F,x,y,k=1):
    "koma: hand net with two handles"
    with F.at(x,y,k):
        F.path('M-28 -30 C-30 10 -12 28 0 28 C12 28 30 10 28 -30 Z',fill='white',w=2);[F.line(a,-28,a*.55,24-abs(a)*.3,w=1) for a in(-20,-10,0,10,20)];[F.line(-28+abs(b+28)*.12,b,28-abs(b+28)*.12,b,w=1) for b in(-18,-6,6)]
        F.line(-28,-34,-28,4,w=4,stroke=BR);F.line(28,-34,28,4,w=4,stroke=BR)
def lock(F,x,y,k=1):
    with F.at(x,y,k):F.path('M-13 -6 L-13 -18 C-13 -36 13 -36 13 -18 L13 -6',w=5,stroke='grey');F.rect(-20,-8,40,32,r=4,fill=YE);F.circle(0,5,4.5,fill='ink',w=1);F.line(0,6,0,15,w=3)
def flame(F,x,y,k=1):
    with F.at(x,y,k):F.path('M0 0 C-26 -2 -28 -26 -12 -42 C-12 -32 -6 -28 -2 -32 C-6 -46 2 -58 10 -64 C8 -48 26 -40 24 -20 C23 -6 12 0 0 0 Z',fill='red',w=1.8);F.path('M0 -2 C-12 -4 -10 -18 0 -28 C10 -18 12 -4 0 -2 Z',fill=YE,w=1.4)
def hut(F,x,g,k=1,c='lblue'):
    with F.at(x,g,k):F.rect(-30,-40,60,40,fill=c);F.polygon([(-38,-40),(0,-68),(38,-40)],fill='mred');F.rect(-8,-24,16,24,fill=TAN,sw=1.8)
def flow(F,rows,x=200,y0=6,w=330,h=34,gap=16,cols=None,size=15.5):
    for i,t in enumerate(rows):
        y=y0+i*(h+gap);F.rect(x-w/2,y,w,h,r=8,fill=(cols or ['lblue'])[i%len(cols or [1])],sw=1.7);T(F,x,y+h/2,t,bold=True,size=size)
        if i:F.arrow(x,y-gap,x,y-1.5,w=2.4)
take('p6-hausa/make.py',['donkey'])
@new('agwagwa')
def _(F):
    F.path('M-4 30 L-4 42 L8 42 M8 30 L8 42 L20 42',w=3,stroke='#d98a1f');F.path('M-44 -8 C-34 0 -20 -2 -8 -2 C8 -4 12 -14 12 -24 C12 -42 38 -42 38 -24 C38 -12 32 -8 32 6 C32 26 10 34 -8 32 C-34 30 -46 12 -44 -8 Z',fill='white');F.path('M37 -28 L54 -23 L37 -18 Z',fill='#f0a030',w=1.8);F.dot(28,-28,2.4);F.path('M-24 10 C-10 22 8 18 12 6',w=2)
@new('hula')
def _(F):F.path('M-34 26 L-29 -18 Q0 -28 29 -18 L34 26 Q0 36 -34 26 Z',fill='white');F.path('M-32 10 L-21 -4 L-10 10 L0 -3 L10 10 L21 -4 L32 10',stroke='blue',w=2.6)
