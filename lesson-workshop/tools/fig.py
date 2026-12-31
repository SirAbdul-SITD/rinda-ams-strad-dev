#!/usr/bin/env python3
"""fig.py: drawing kit for the figures of the lesson notes. Python standard library only (sheets need node + playwright).

HOW TO MAKE A FIGURE
    import sys; sys.path.insert(0,'/work/ln')
    from fig import *
    S=Set('j1-maths')                         # out/j1-maths.json and out/j1-maths.figures.json
    F=Figure()                                # 400 units wide; the height is cut to the drawing by itself
    F.triangle(sides=(5,4,3),labels=("5 cm","4 cm","3 cm"))
    S.add('j1-maths-3-03',1,F,'Triangle ABC','A right-angled triangle with sides 3 cm, 4 cm and 5 cm; the right angle is at A.')
    S.save()                                  # writes the drawing AND n, title, alt into the note
  The text of the note must say "Figure 1" where it is wanted. At most 3 figures a note. S.remove(note,n) takes one out.
  Several scripts must not save the same set at the same time.

ONE SCRIPT FOR A SET, WHICH CAN RUN AGAIN AND AGAIN
    cp out/<set>.json tmp/fig-<set>/orig.json (once, before the first figure). The script begins with orig.json, changes the text, adds all
    figures and writes out/. Change words only with a function that stops unless the old words stand there exactly once. Pattern: tmp/fig-common/common.py (Notes).
    Number the figures of a note in the order in which the text names them (check.py looks).

THEN ALWAYS
    python3 /work/ln/fig.py sheet /work/ln/out/j1-maths.figures.json /work/ln/tmp/j1-maths/sheet.png [id-start ...]
    -> sheet.png or sheet-1.png, sheet-2.png ... (12 figures each, as wide as on a phone). LOOK at them with Read and repair.
    python3 /work/ln/check.py /work/ln/out/j1-maths.json      -> also checks the figures
  Messages: WARN = labels overlap, too wide, a part name that does not exist: repair. "look" = a line runs through a label (it has a
  white rim, so often fine): look at it. "graph line through the numbers of the axes": F.axes(...,edge='x' / 'y' / 'xy'). "seen" (from sheet) = real overlap measured in the browser: repair.
    python3 fig.py big <figures.json> <out.png> [id-start ...]     the same, twice as large: for every drawing with many labels or thin parts
  No message does not mean right. Look at each figure and ask: does every label line END ON its part? Do things stand on something, hang on something?
  Is every number the number of the text? Does the title promise what is seen? Is there a part that nobody names and nobody needs?

FIND A HELPER
    python3 fig.py help                all helpers by group
    python3 fig.py help circuit        how to call one, with examples (or a whole group: help maths)
    python3 fig.py icons               names of all small pictures, tools, lab apparatus, weather instruments
    /work/ln/examples.png (all in one; easier to read: examples-sheet-1.png, -2.png ...)  pictures of all examples; examples.json has the same ids; the id is the helper's name
    python3 fig.py ready               list of whole figures of finished sets that can be used again: F.ready("mitosis"), skeleton, pond, bottle filter ...
    python3 fig.py find leaf           looks for words in the titles and descriptions of ALL figures made so far (out/*.json). One that is not
                                       "ready" can still be copied: its code is in tmp/fig-<set>/make.py
  First look for a ready helper or figure, then draw freely only what is missing. New helpers: @kit(...) in fig_more.py, then: python3 fig.py examples

RULES OF THE PAPER
  x goes right, y goes DOWN, 0..400 wide. A point is a pair (x,y). Angles are in degrees counter-clockwise from the right, as in maths (90 = up).
  Colours: ink (default), blue, red, green, grey, white; light fills lblue lred lgreen lgrey; middle fills mblue mred mgreen mgrey. Use few,
  and never colour alone: add words, hatching or broken lines (many print in black and white).
  Line style of every shape: fill='lblue', stroke='blue', w=2 (thickness; F.rect uses sw), dash=True. Words are 14 units; never under 13.

DRAW FREELY
    F.line(x1,y1,x2,y2)  F.seg(P,Q)  F.arrow(x1,y1,x2,y2,both=False)  F.bend(x1,y1,x2,y2,k=.2) curved arrow  F.curvearrow([P,Q,R])
    F.polyline([P,Q,R])  F.polygon([P,Q,R],fill='lblue')  F.curve([P,Q,R,...],closed=False)  F.path('M.. L.. C.. Z')
    F.rect(x,y,w,h,r=0,fill='none',sw=2)  F.circle(x,y,r)  F.ellipse(x,y,rx,ry,rot=0)  F.arc(x,y,r,a0,a1)  F.sector(x,y,r,a0,a1)  F.dot(x,y)
    F.hatch([P,Q,R],gap=8,deg=45)  F.dots([P,Q,R])   fill a polygon with lines or dots
    F.text(x,y,'words',anchor='middle',bold=False,color='ink',rot=0,halo=True)   middle at x,y; '\\n' = new line; halo=False on a coloured box
    F.label('words',px,py,tx,ty)   words at tx,ty with a thin line to the point px,py
    F.labels([('cell wall',120,60),('nucleus',200,90)],side='both',x=(100,300))   tidy columns of labels left and right; nothing overlaps
    F.dim(P,Q,'5 cm',off=18)       measure line beside PQ (off negative: other side)
    with F.at(x,y,k,rot,flip): ... everything inside moved, scaled k times, turned (words keep their size)
  Points: pol(x,y,r,deg)  mid(P,Q,t=.5)  dist(P,Q)  direction(P,Q)  meet(P,Q,R,S)  foot(P,A,B)  tri_points(sides=.. | angles=.. | sas=..)
  Shape marks: F.poly(points,'ABCD')  F.side(P,Q,'5 cm')  F.angle(P,V,Q,'60°')  F.right(P,V,Q)  F.equal(P,Q,n)  F.parallel(P,Q,n)  F.height(P,A,B,'h')

WHERE PEOPLE STUMBLED
  Room: leave about 90 units left and right of a drawing for words (drawing from 100 to 300); long words go above or below, or in two lines with \\n.
  Three shapes beside each other: at least 20 units between the words of one and the next shape, or the "6 m" of one is read as the other's.
  A label line must not run across another part: take the other side (part, x, y, 'l' or 'r'), or a point further up or down.
  halo=False for words inside a coloured box; keep the halo for words over lines. Minus is − (not -): F.axes and F.table do not change your words.
  F.path knows only the big letters M L C Q Z. Several spaces are kept ('1  2').
  Small pictures of real things of different size (cell and frog, sun and earth): write "not to scale" in the drawing or the note.
  Values that are drawn (pie parts, curves, means, lengths) are computed in the script, not guessed; use assert for the answer in the note.
  Nigeria map: states=False when states do not matter (small file, quiet); town label side 'n','s','e','w','ne' ...; many coloured states make 25 KB and more.
  Roads: vehicles keep right, people look left first. Plants: F.plant draws fruit and bud only when you name them.
  Icons keep one direction; use F.at(x,y,1,0,True) to turn one round. Two batteries in a circuit: 'cells'; 'battery' has the broken line.

LABELS OF READY DRAWINGS (cells, organs, set-ups ...)
    labels=True all; False none; ['nucleus','cell wall'] only these; {'nucleus':'A'} other words, only these; 'letters' A, B, C ... for a test
    (the helper gives back which letter is which: key=F.plantcell(labels='letters')). A wrong name prints the right ones.

MORE EXAMPLES
    A=F.axes((-3,4),(-5,5)); A.plot(lambda x:x*x-2*x-3,name='y = x² − 2x − 3',at=2.2); A.point(3,0,'(3, 0)','nw')
    F.circuit(left=[('battery','6 V')],top=[('switch','')],right=[('bulb','L')])
    F.tree(('Matter',['Solid','Liquid','Gas']))      F.table([['x',1,2,3],['y',2,4,6]])
    F.plantcell(x=110,labels=False) and F.animalcell(x=300,labels=False) then F.text(...) : two drawings side by side, most helpers take x and y
    F.tool('hoe',100,60,label='hoe')                  F.icon('goat',200,60,80,'goat')
    F.map_nigeria(mark={'Kano':'mblue'},names=['Kano'])

LIMITS
  Maps: outlines from Natural Earth (public domain), simplified, kept in fig_maps.json; the 36 states and FCT, African countries, big rivers. Not for
  borders in dispute or small places. solarsystem and eclipse are not to scale: say so in the note. orthographic draws visible edges only.
  lens and mirror use the thin lens formula (rays near the axis). page_layout, table, flow are for layouts of letters, forms and lists.
"""
import json,math,os,re,sys,inspect
from math import sin,cos,tan,pi,sqrt,hypot,atan2,radians,degrees
HERE=os.path.dirname(os.path.abspath(__file__))
COL=dict(ink='#222',blue='#1f6391',red='#b5481f',green='#34743f',grey='#777',white='#fff',none='none',
  lblue='#d3e5f1',lred='#f7dccd',lgreen='#d9ead2',lgrey='#e6e6e2',mblue='#8fb9d6',mred='#e0a184',mgreen='#97c08d',mgrey='#b5b5b0')
_W=dict(zip(map(chr,range(32,127)),[278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278]+[556]*10+[278,278,584,584,584,556,1015,
 667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,
 556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584]))
def textwidth(t,size=14,bold=False):
    "estimated width of one line of text in units"
    w=0
    for c in t.replace('\u00a0',' '):
        o=ord(c)
        w+=_W.get(c) or (0 if 0x300<=o<0x370 else 340 if c in '⁰¹²³⁴⁵⁶⁷⁸⁹₀₁₂₃₄₅₆₇₈₉⁺⁻₊₋°' else 1000 if c in '→←↑↓↔⇌' else 600)
    return w*size/1000*(1.07 if bold else 1)
def _n(v):
    s='%.1f'%v
    if s.endswith('.0'):s=s[:-2]
    return '0' if s in('-0','') else s
def _esc(t):return str(t).replace('&','&amp;').replace('<','&lt;').replace('>','&gt;')
def col(c):
    if c in COL:return COL[c]
    if re.fullmatch(r'#[0-9a-fA-F]{3,6}',c or ''):return c
    raise ValueError(f'unknown colour {c!r}; use '+', '.join(COL))
def pol(cx,cy,r,deg):
    "point at distance r from (cx,cy); deg counter-clockwise from the right, as in maths"
    return (cx+r*cos(radians(deg)),cy-r*sin(radians(deg)))
def mid(P,Q,t=.5):return (P[0]+(Q[0]-P[0])*t,P[1]+(Q[1]-P[1])*t)
def dist(P,Q):return hypot(P[0]-Q[0],P[1]-Q[1])
def direction(P,Q):
    "angle in degrees of the way from P to Q, counter-clockwise from the right"
    return degrees(atan2(P[1]-Q[1],Q[0]-P[0]))
def meet(P,Q,R,S):
    "point where line PQ meets line RS"
    a,b=Q[0]-P[0],Q[1]-P[1];c,d=S[0]-R[0],S[1]-R[1];k=a*d-b*c
    if abs(k)<1e-9:return None
    t=((R[0]-P[0])*d-(R[1]-P[1])*c)/k
    return (P[0]+a*t,P[1]+b*t)
def foot(P,A,B):
    "foot of the perpendicular from P to line AB"
    dx,dy=B[0]-A[0],B[1]-A[1];t=((P[0]-A[0])*dx+(P[1]-A[1])*dy)/(dx*dx+dy*dy)
    return (A[0]+t*dx,A[1]+t*dy)
def num(v,nd=6):
    "number as text: 3.0 -> 3, thousands with comma, true minus sign"
    if isinstance(v,str):return v
    s=f'{round(v,nd):,.{nd}f}'
    if '.' in s:s=s.rstrip('0').rstrip('.')
    return s.replace('-','−')
def _smooth(P,closed=False):
    n=len(P);d='M'+_n2(P[0]);rng=range(n if closed else n-1)
    for i in rng:
        g=lambda k:P[k%n] if closed else P[max(0,min(n-1,k))]
        a,b,c,e=g(i-1),g(i),g(i+1),g(i+2)
        d+=f' C{b[0]+(c[0]-a[0])/6} {b[1]+(c[1]-a[1])/6} {c[0]-(e[0]-b[0])/6} {c[1]-(e[1]-b[1])/6} {c[0]} {c[1]}'
    return d+(' Z' if closed else '')
def _n2(p):return f'{p[0]} {p[1]}'
def _arcd(cx,cy,rx,ry,a0,a1,start='M'):
    n=max(1,math.ceil(abs(a1-a0)/90-1e-9));da=radians((a1-a0)/n);k=4/3*tan(da/4);t=radians(a0)
    d=f'{start}{cx+rx*cos(t)} {cy-ry*sin(t)}'
    for i in range(n):
        u=t+da
        d+=f' C{cx+rx*(cos(t)-k*sin(t))} {cy-ry*(sin(t)+k*cos(t))} {cx+rx*(cos(u)+k*sin(u))} {cy-ry*(sin(u)-k*cos(u))} {cx+rx*cos(u)} {cy-ry*sin(u)}'
        t=u
    return d
KIT={}
class _At:
    def __init__(s,F,m):s.F,s.m=F,m
    def __enter__(s):
        s.old=s.F.M;a,b,c,d,e,f=s.old;A,B,C,D,E,G=s.m
        s.F.M=(a*A+c*B,b*A+d*B,a*C+c*D,b*C+d*D,a*E+c*G+e,b*E+d*G+f);return s.F
    def __exit__(s,*x):s.F.M=s.old
class Figure:
    def __init__(s,w=400,h=None,size=14):
        s.w,s.h,s.size=w,h,size*w/400;s.items=[];s.lead=[];s.texts=[];s.boxes=[];s.segs=[];s.warn=[]
        s.M=(1,0,0,1,0,0);s.b=[1e9,1e9,-1e9,-1e9]
    # ---- frame
    def at(s,x=0,y=0,k=1,rot=0,flip=False):
        "with F.at(x,y,k,rot,flip): everything inside is moved to x,y, scaled k times, turned rot degrees counter-clockwise, mirrored; text keeps its size"
        r=radians(-rot);f=-1 if flip else 1
        return _At(s,(k*cos(r)*f,k*sin(r)*f,-k*sin(r),k*cos(r),x,y))
    def T(s,x,y):a,b,c,d,e,f=s.M;return (a*x+c*y+e,b*x+d*y+f)
    def _k(s):a,b,c,d,_,_=s.M;return sqrt(abs(a*d-b*c))
    def _grow(s,x,y,m=1):
        b=s.b;b[0]=min(b[0],x-m);b[1]=min(b[1],y-m);b[2]=max(b[2],x+m);b[3]=max(b[3],y+m)
    def _style(s,fill,stroke,w,dash,op=None):
        a=''
        if fill not in(None,'none'):a+=f' fill="{col(fill)}"'
        if stroke not in(None,'ink'):a+=f' stroke="{col(stroke)}"'
        if w!=2 and stroke!='none':a+=f' stroke-width="{_n(w)}"'
        if dash:a+=' stroke-dasharray="%s"'%('6 5' if dash is True else dash)
        if op:a+=f' opacity="{op}"'
        return a
    # ---- strokes and shapes
    def path(s,d,fill='none',stroke='ink',w=2,dash=None,lead=False):
        "SVG path; only absolute M L C Q Z"
        out='';cur=None;st=None
        for c,a in re.findall(r'([A-Za-z])([^A-Za-z]*(?:e-?\d+[^A-Za-z]*)*)',d):
            v=[float(q) for q in re.findall(r'-?\d*\.?\d+(?:e-?\d+)?',a)]
            if c not in'MLCQZ':raise ValueError('path: only M L C Q Z, not '+c)
            P=[s.T(v[i],v[i+1]) for i in range(0,len(v),2)]
            out+=c+' '.join(_n(x)+' '+_n(y) for x,y in P)
            if c=='Z':
                if cur and st:s.segs.append((*cur,*st));cur=st
                continue
            n={'M':1,'L':1,'Q':2,'C':3}[c]
            for i in range(0,len(P),n):
                q=P[i:i+n]
                if c=='M' and i==0:cur=st=q[0];s._grow(*cur,w/2);continue
                if n==1:pts=[q[0]]
                elif n==2:pts=[tuple((1-t)**2*cur[j]+2*t*(1-t)*q[0][j]+t*t*q[1][j] for j in(0,1)) for t in[k/8 for k in range(1,9)]]
                else:pts=[tuple((1-t)**3*cur[j]+3*t*(1-t)**2*q[0][j]+3*t*t*(1-t)*q[1][j]+t**3*q[2][j] for j in(0,1)) for t in[k/8 for k in range(1,9)]]
                for p in pts:
                    if stroke!='none':s.segs.append((*cur,*p))
                    s._grow(*p,w/2);cur=p
        (s.lead if lead else s.items).append(f'<path d="{out}"{s._style(fill,stroke,w,dash)}/>')
    def line(s,x1,y1,x2,y2,stroke='ink',w=2,dash=None):s.path(f'M{x1} {y1} L{x2} {y2}',stroke=stroke,w=w,dash=dash)
    def seg(s,P,Q,**k):"line from point P to point Q";s.line(*P,*Q,**k)
    def polyline(s,P,**k):s.path('M'+' L'.join(map(_n2,P)),**k)
    def polygon(s,P,**k):s.path('M'+' L'.join(map(_n2,P))+' Z',**k)
    def curve(s,P,closed=False,**k):"smooth line through all points P";s.path(_smooth(P,closed),**k)
    def rect(s,x,y,w,h,r=0,fill='none',stroke='ink',sw=2,dash=None):
        "rectangle; x,y = top left; r = round corners"
        r=min(r,w/2,h/2)
        if not r:return s.path(f'M{x} {y} L{x+w} {y} L{x+w} {y+h} L{x} {y+h} Z',fill=fill,stroke=stroke,w=sw,dash=dash)
        d=_arcd(x+w-r,y+r,r,r,90,0)+' '+_arcd(x+w-r,y+h-r,r,r,0,-90,'L')+' '+_arcd(x+r,y+h-r,r,r,-90,-180,'L')+' '+_arcd(x+r,y+r,r,r,180,90,'L')+' Z'
        s.path(d,fill=fill,stroke=stroke,w=sw,dash=dash)
    def circle(s,x,y,r,fill='none',stroke='ink',w=2,dash=None):
        X,Y=s.T(x,y);R=r*s._k();s._grow(X,Y,R+w/2)
        if stroke!='none':
            q=[pol(X,Y,R,a) for a in range(0,361,20)];s.segs+=[(*a,*b) for a,b in zip(q,q[1:])]
        s.items.append(f'<circle cx="{_n(X)}" cy="{_n(Y)}" r="{_n(R)}"{s._style(fill,stroke,w,dash)}/>')
    def ellipse(s,x,y,rx,ry,rot=0,**k):
        with s.at(x,y,1,rot):s.path(_arcd(0,0,rx,ry,0,360)+' Z',**k)
    def arc(s,x,y,r,a0,a1,ry=None,**k):
        "part of a circle (or ellipse with ry) from angle a0 to a1, degrees counter-clockwise from the right"
        s.path(_arcd(x,y,r,ry or r,a0,a1),**k)
    def sector(s,x,y,r,a0,a1,**k):"slice of a circle";s.path(f'M{x} {y} '+_arcd(x,y,r,r,a0,a1,'L')+' Z',**k)
    def segment(s,x,y,r,a0,a1,**k):"part between chord and arc";s.path(_arcd(x,y,r,r,a0,a1)+' Z',**k)
    def dot(s,x,y,r=3.5,fill='ink'):X,Y=s.T(x,y);k=s._k();s.circle(x,y,r/k,fill=fill,stroke='none')
    def head(s,x,y,deg,size=10,fill='ink'):
        "arrow head with its point at x,y, looking to deg"
        k=size/s._k();s.polygon([(x,y),pol(x,y,k,deg+180-21),pol(x,y,k,deg+180+21)],fill=fill,stroke='none')
    def arrow(s,x1,y1,x2,y2,stroke='ink',w=2,dash=None,both=False,size=10):
        "straight arrow; both=True: a point at each end"
        L=hypot(x2-x1,y2-y1) or 1;c=size*.7/s._k()/L;dx,dy=(x2-x1)*c,(y2-y1)*c
        s.line(x1+(dx if both else 0),y1+(dy if both else 0),x2-dx,y2-dy,stroke=stroke,w=w,dash=dash)
        a=direction((x1,y1),(x2,y2));s.head(x2,y2,a,size,stroke)
        if both:s.head(x1,y1,a+180,size,stroke)
    def curvearrow(s,P,both=False,stroke='ink',w=2,dash=None,size=10):
        "smooth arrow through the points P"
        s.curve(P,stroke=stroke,w=w,dash=dash)
        d=_smooth(P);v=[float(q) for q in re.findall(r'-?\d+\.?\d*(?:e-?\d+)?',d)]
        s.head(*P[-1],direction(v[-4:-2],v[-2:]),size,stroke)
        if both:s.head(*P[0],direction(v[2:4],v[:2]),size,stroke)
    def bend(s,x1,y1,x2,y2,k=.2,**a):
        "curved arrow; k = how much it bends to the left of its way (negative: right)"
        m=((x1+x2)/2+(y2-y1)*k,(y1+y2)/2-(x2-x1)*k)
        s.curvearrow([(x1,y1),m,(x2,y2)],**a)
    def hatch(s,P,gap=8,deg=45,stroke='ink',w=1):
        "fill the polygon P with thin slanting lines (good on black and white paper)"
        r=radians(deg);c,q=cos(r),sin(r);R=[(x*c-y*q,x*q+y*c) for x,y in P];y=min(p[1] for p in R)+gap/2;top=max(p[1] for p in R);d=''
        while y<top:
            X=sorted(a[0]+(y-a[1])*(b[0]-a[0])/(b[1]-a[1]) for a,b in zip(R,R[1:]+R[:1]) if (a[1]<=y)!=(b[1]<=y))
            for a,b in zip(X[::2],X[1::2]):d+=f' M{a*c+y*q} {-a*q+y*c} L{b*c+y*q} {-b*q+y*c}'
            y+=gap
        n=len(s.segs)
        if d:s.path(d.strip(),stroke=stroke,w=w)
        del s.segs[n:]
    def dots(s,P,gap=12,r=1.4,fill='ink'):
        "fill the polygon P with dots"
        ys=[p[1] for p in P];y=min(ys)+gap/2;i=0
        while y<max(ys):
            X=sorted(a[0]+(y-a[1])*(b[0]-a[0])/(b[1]-a[1]) for a,b in zip(P,P[1:]+P[:1]) if (a[1]<=y)!=(b[1]<=y))
            for a,b in zip(X[::2],X[1::2]):
                x=math.ceil((a+3-(i%2)*gap/2)/gap)*gap+(i%2)*gap/2
                while x<b-3:s.dot(x,y,r,fill);x+=gap
            y+=gap*.8;i+=1
    # ---- words
    def text(s,x,y,t,size=None,anchor='middle',color='ink',bold=False,italic=False,rot=0,halo=True,ok=False):
        "words with their middle at x,y (anchor 'start': left end at x; 'end': right end at x). \\n = new line. ok=True: no overlap warning"
        t=re.sub(r'^ | (?= )| $','\u00a0',str(t),flags=re.M)
        if not t.strip():return
        size=size or s.size;X,Y=s.T(x,y);L=t.split('\n');W=max(textwidth(l,size,bold) for l in L);lh=size*1.2;H=lh*(len(L)-1)
        x0=-W/2 if anchor=='middle' else 0 if anchor=='start' else -W
        B=(x0,-H/2-size*.38,x0+W,H/2+size*.38);r=radians(-rot)
        C=[(X+a*cos(r)-b*sin(r),Y+a*sin(r)+b*cos(r)) for a in(B[0],B[2]) for b in(B[1],B[3])]
        B=(min(c[0] for c in C),min(c[1] for c in C),max(c[0] for c in C),max(c[1] for c in C))
        s._grow(B[0],B[1]);s._grow(B[2],B[3]);s.boxes.append((B,str(t).replace('\n',' '),ok,halo))
        a=f' font-size="{_n(size)}"' if abs(size-s.size)>.01 else ''
        if anchor!='middle':a+=f' text-anchor="{anchor}"'
        if color!='ink':a+=f' fill="{col(color)}"'
        if bold:a+=' font-weight="bold"'
        if italic:a+=' font-style="italic"'
        if not halo:a+=' stroke="none"'
        y0=Y-H/2+size*.35
        if rot:a+=f' transform="rotate({_n(-rot)} {_n(X)} {_n(Y)})"'
        if len(L)==1:o=_esc(t)
        else:o=''.join(f'<tspan x="{_n(X)}" y="{_n(y0+i*lh)}">{_esc(l)}</tspan>' for i,l in enumerate(L))
        s.texts.append(f'<text x="{_n(X)}" y="{_n(y0)}"{a}>{o}</text>');return B
    def label(s,t,px,py,tx,ty,dot=False,**k):
        "words at tx,ty with a thin line to the point px,py of the drawing"
        size=k.get('size') or s.size;n=t.count('\n')+1;P=s.T(px,py);Q=s.T(tx,ty);old=s.M;s.M=(1,0,0,1,0,0)
        try:
            if abs(Q[0]-P[0])<abs(Q[1]-P[1])*.35 and 'anchor' not in k:
                s.text(*Q,t,**k);g=size*(.6*n+.05);E=(Q[0],Q[1]+(g if P[1]>Q[1] else -g))
            else:
                a=k.pop('anchor','start' if Q[0]>P[0] else 'end');s.text(*Q,t,anchor=a,**k)
                W=max(textwidth(l,size,k.get('bold')) for l in t.split('\n'))
                x0=Q[0] if a=='start' else Q[0]-W if a=='end' else Q[0]-W/2
                E=(x0-3,Q[1]) if P[0]<x0 else (x0+W+3,Q[1]) if P[0]>x0+W else (P[0],Q[1]+(1 if P[1]>Q[1] else -1)*size*.6*n)
            s.path(f'M{_n2(E)} L{_n2(P)}',w=1,lead=True);del s.segs[-1]
            if dot:s.dot(*P,2.5)
        finally:s.M=old
    def labels(s,items,side='right',x=None,y0=None,y1=None,gap=5,**k):
        "a tidy column of labels: items = [(words,px,py),...]; side 'left', 'right' or 'both'; x = where the words begin (right) or end (left)"
        items=[(t,*s.T(a,b)) for t,a,b in items];size=k.get('size') or s.size;old=s.M;s.M=(1,0,0,1,0,0)
        try:
            if side=='both':
                c=(min(i[1] for i in items)+max(i[1] for i in items))/2;xx=x or (100,s.w-100)
                for sd,xv,it in(('left',xx[0],[i for i in items if i[1]<c]),('right',xx[1],[i for i in items if i[1]>=c])):
                    if it:s.labels(it,sd,xv,y0,y1,gap,**k)
                return
            x=x or (s.w-100 if side=='right' else 100);it=sorted(items,key=lambda i:i[2]);H=[size*(1.2*i[0].count('\n')+1)+gap for i in it];Y=[i[2] for i in it]
            lo=y0 if y0 is not None else -1e9;hi=y1 if y1 is not None else 1e9
            for _ in range(300):
                mv=0
                for i in range(len(Y)-1):
                    o=(H[i]+H[i+1])/2-(Y[i+1]-Y[i])
                    if o>.01:Y[i]-=o/2;Y[i+1]+=o/2;mv=1
                if Y and Y[0]-H[0]/2<lo:Y[0]=lo+H[0]/2;mv=1
                if Y and Y[-1]+H[-1]/2>hi:Y[-1]=hi-H[-1]/2;mv=1
                if not mv:break
            for (t,a,b),y in zip(it,Y):s.label(t,a,b,x,y,anchor='start' if side=='right' else 'end',**k)
        finally:s.M=old
    def dim(s,P,Q,t,off=18,**k):
        "measure line with two arrow heads beside PQ (off units to the right of the way P to Q) and its words"
        L=dist(P,Q);nx,ny=(P[1]-Q[1])/L*off,(Q[0]-P[0])/L*off
        A=(P[0]+nx,P[1]+ny);B=(Q[0]+nx,Q[1]+ny)
        s.line(*mid(P,A,.25),*mid(P,A,1.2),w=1);s.line(*mid(Q,B,.25),*mid(Q,B,1.2),w=1);s.arrow(*A,*B,both=True,w=1,size=8)
        M=mid(A,B);W=textwidth(t,k.get('size') or s.size);u=(W/2+4)*abs(nx/off)+s.size*.75*abs(ny/off);g=1 if off>0 else -1
        s.text(M[0]+nx/off*u*g,M[1]+ny/off*u*g,t,**k)
    # ---- end
    def check(s):
        W=[];B=[b for b in s.boxes if not b[2]]
        for i,(a,t,*_) in enumerate(B):
            for b,u,*_ in B[i+1:]:
                if min(a[2],b[2])-max(a[0],b[0])>1 and min(a[3],b[3])-max(a[1],b[1])>1:W.append(f'labels "{t}" and "{u}" overlap')
        w=s.b[2]-s.b[0]
        if w>s.w+.5:W.append(f'drawing is {w:.0f} wide, frame is {s.w}: make it narrower')
        if s.h and s.b[3]-s.b[1]>s.h+.5:W.append(f'drawing is {s.b[3]-s.b[1]:.0f} high, frame is {s.h}')
        elif s.b[3]-s.b[1]>s.w*1.6:W.append('drawing is very high; use the width or make two figures')
        return s.warn+W
    def crossings(s):
        "labels with a line running through them"
        out=[]
        for (x0,y0,x1,y1),t,ok,halo in s.boxes:
            if ok or not halo:continue
            a,b,c,d=x0+2,y0+2,x1-2,y1-2
            for p in s.segs:
                if max(p[0],p[2])<a or min(p[0],p[2])>c or max(p[1],p[3])<b or min(p[1],p[3])>d:continue
                if any(a<p[0]+(p[2]-p[0])*k/12<c and b<p[1]+(p[3]-p[1])*k/12<d for k in range(13)):out.append(t);break
        return out
    def svg(s,name='',quiet=False):
        "the finished drawing as text; prints warnings. The frame is cut to the drawing: height by itself, width always s.w with the drawing in the middle"
        if not quiet:
            for m in s.check():print('WARN',name,m)
            c=s.crossings()
            if c:print('look',name,'line through label:',', '.join(c[:6]))
        p=6;x0,y0,x1,y1=s.b;w=max(s.w,x1-x0+4);x=0 if x0>=2 and x1<=s.w-2 and abs((x0+x1)/2-s.w/2)<s.w*.04 else (x0+x1)/2-w/2
        h=y1-y0+2*p;y=y0-p
        if s.h and s.h>h:y-=(s.h-h)/2;h=s.h
        T=f'<g font-size="{_n(s.size)}" text-anchor="middle" fill="{COL["ink"]}" stroke="#fff" stroke-width="4" paint-order="stroke">'+''.join(s.texts)+'</g>' if s.texts else ''
        return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{_n(x)} {_n(y)} {_n(w)} {_n(h)}" fill="none" stroke="{COL["ink"]}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" font-family="Arial,Helvetica,sans-serif">'+''.join(s.items+s.lead)+T+'</svg>'
def kit(group,*ex):
    "makes a helper a method of Figure and keeps its examples"
    def f(fn):KIT[fn.__name__]=(group,fn,ex);setattr(Figure,fn.__name__,fn);return fn
    return f
def _parts(F,parts,labels,xl=100,xr=300,cx=None,**k):
    "labels: True all, False none, list of wanted names, dict old name -> new name, 'letters' A B C ..."
    if not labels:return {}
    P=list(parts);nm={p[0]:p[0] for p in P}
    if labels=='letters':nm={p[0]:chr(65+i) for i,p in enumerate(P)}
    elif isinstance(labels,dict):nm=labels
    elif labels is not True:nm={l:l for l in labels}
    for l in nm:
        if l not in[p[0] for p in P]:F.warn.append(f'no part "{l}"; parts are: '+', '.join(p[0] for p in P))
    P=[p for p in P if p[0] in nm];cx=cx if cx is not None else (xl+xr)/2
    L=[(nm[p[0]],p[1],p[2]) for p in P if (p[3] if len(p)>3 else 'l' if p[1]<cx else 'r')=='l'];R=[(nm[p[0]],p[1],p[2]) for p in P if (p[3] if len(p)>3 else 'l' if p[1]<cx else 'r')=='r']
    if L:F.labels(L,'left',xl,**k)
    if R:F.labels(R,'right',xr,**k)
    return {v:n for n,v in nm.items()}
def _without(labels,names):
    "labels less some names"
    if labels in(True,False,None,'letters'):return labels
    return {k:v for k,v in labels.items() if k not in names} if isinstance(labels,dict) else [q for q in labels if q not in names]
# ==================================================================== mathematics
@kit('maths','F.numberline(-5,5,jumps=[(2,-3,"− 5")],points=[(2,"start"),(-3,"end")])','F.numberline(0,1,step=.25,labels=["0","1/4","1/2","3/4","1"],minor=2,rays=[(.25,.75,True,False)])')
def numberline(F,lo,hi,step=1,labels=None,x=25,y=60,w=350,minor=0,points=(),jumps=(),rays=(),ends=True):
    """number line from lo to hi. labels: list of words for the ticks. minor: small parts per step. points: [(value,words)].
    jumps: [(from,to,words)] curved arrows above. rays: [(a,b,closed_a,closed_b)] thick interval for inequalities, None = goes on. Gives back f(value) -> x"""
    X=lambda v:x+(v-lo)/(hi-lo)*w
    (F.arrow(x-16,y,x+w+16,y,both=True) if ends else F.line(x,y,x+w,y))
    n=round((hi-lo)/step)
    for i in range(n+1):
        v=lo+i*step;F.line(X(v),y-7,X(v),y+7);F.text(X(v),y+20,labels[i] if labels else num(v))
        if minor and i<n:
            for j in range(1,minor):q=X(v+j*step/minor);F.line(q,y-4,q,y+4,w=1.2)
    top=max([0]+[min(46,14+abs(X(b)-X(a))*.22) for a,b,*_ in jumps])
    for a,b,*t in jumps:
        A,B=X(a),X(b);h=min(46,14+abs(B-A)*.22);d=1 if B>A else -1
        F.path(f'M{A} {y-9} C{A+(B-A)*.12} {y-9-h*1.3} {B-(B-A)*.12} {y-9-h*1.3} {B-d*.6} {y-14}',stroke='blue');F.head(B,y-8,-90+d*8,10,'blue')
        if t:F.text((A+B)/2,y-h-20,t[0],color='blue',bold=True)
    for a,b,ca,cb in rays:
        A=X(a) if a is not None else x-14;B=X(b) if b is not None else x+w+14;yy=y-20
        F.line(A,yy,B-(0 if b is not None else 6),yy,stroke='blue',w=4)
        if a is None:F.head(A-4,yy,180,13,'blue')
        else:F.circle(A,yy,5.5,fill='blue' if ca else 'white',stroke='blue')
        if b is None:F.head(B+4,yy,0,13,'blue')
        else:F.circle(B,yy,5.5,fill='blue' if cb else 'white',stroke='blue')
    for v,*t in points:
        F.dot(X(v),y,5,'red')
        if t and t[0]:F.text(X(v),y+38,t[0],color='red')
    return X
class Axes:
    "what F.axes gives back"
    def __init__(s,F,x,y,w,h,xr,yr):s.F,s.x,s.y,s.w,s.h,s.xr,s.yr=F,x,y,w,h,xr,yr
    def X(s,v):return s.x+(v-s.xr[0])/(s.xr[1]-s.xr[0])*s.w
    def Y(s,v):return s.y+s.h-(v-s.yr[0])/(s.yr[1]-s.yr[0])*s.h
    def p(s,a,b):"units on the paper of the point (a,b)";return s.X(a),s.Y(b)
    def plot(s,f,a=None,b=None,name=None,at=None,stroke='blue',w=2.4,dash=None):
        "draw y=f(x) for a<=x<=b, cut at the frame; name is written near x=at"
        a=s.xr[0] if a is None else a;b=s.xr[1] if b is None else b;run=[];N=80
        def out():
            if len(run)>1:s.F.curve(run,stroke=stroke,w=w,dash=dash) if len(run)>2 else s.F.polyline(run,stroke=stroke,w=w,dash=dash)
        e=(s.yr[1]-s.yr[0])*1e-6;last=None;ok=lambda v:v is not None and s.yr[0]-e<=v<=s.yr[1]+e
        def val(q):
            try:v=f(q);return v if isinstance(v,(int,float)) and math.isfinite(v) else None
            except(ZeroDivisionError,ValueError,OverflowError):return None
        qs=[a+(b-a)*i/N for i in range(N+1)];vs=[val(q) for q in qs]
        def edge(q0,q1):
            for _ in range(40):
                m=(q0+q1)/2
                if ok(val(m)):q0=m
                else:q1=m
            return s.p(q0,val(q0))
        for i,(q,v) in enumerate(zip(qs,vs)):
            if ok(v):
                if i and not ok(vs[i-1]) and not run:run.append(edge(q,qs[i-1]))
                run.append(s.p(q,v))
            elif run:run.append(edge(qs[i-1],q));out();run=[]
        P=run[:];flat=len(P)>2 and all(abs((P[-1][0]-P[0][0])*(p[1]-P[0][1])-(P[-1][1]-P[0][1])*(p[0]-P[0][0]))<.5 for p in P)
        if flat:run=[P[0],P[-1]]
        elif len(run)>45:run=run[::2]+([run[-1]] if len(run)%2==0 else [])
        out()
        if name:
            q=at if at is not None else a+(b-a)*.8;X,Y=s.p(q,val(q));e=(b-a)*1e-3;U,V=s.p(q+e,val(q+e) if val(q+e) is not None else val(q));L=hypot(U-X,V-Y) or 1;nx,ny=-(V-Y)/L,(U-X)/L
            if nx<0 or (abs(nx)<.35 and ny>0):nx,ny=-nx,-ny
            if abs(nx)<.35:s.F.text(X,Y+ny*14,name,color=stroke)
            else:s.F.text(X+nx*9,Y+ny*12,name,anchor='start',color=stroke)
    def point(s,a,b,t='',where='ne',r=4,fill='red',guide=False):
        "dot with words; where: n s e w ne nw se sw; guide=True: broken lines to both axes"
        X,Y=s.p(a,b)
        if guide:s.F.line(X,Y,X,s.Y(max(0,s.yr[0])),w=1.2,dash='4 4');s.F.line(X,Y,s.X(max(0,s.xr[0])),Y,w=1.2,dash='4 4')
        s.F.dot(X,Y,r,fill)
        if t:
            dx=('e' in where)-('w' in where);dy=('s' in where)-('n' in where)
            s.F.text(X+dx*8,Y+dy*(14 if dx==0 else 10),t,anchor={1:'start',-1:'end',0:'middle'}[dx])
    def line(s,P,Q,**k):s.F.seg(s.p(*P),s.p(*Q),**k)
    def poly(s,P,**k):"closed shape through graph points";s.F.polygon([s.p(*p) for p in P],**k)
    def join(s,P,curve=False,dots=True,**k):
        "points joined by straight lines or a smooth curve";k.setdefault('stroke','blue');q=[s.p(*p) for p in P]
        (s.F.curve if curve else s.F.polyline)(q,**k)
        if dots:
            for p in q:s.F.dot(*p,3.5)
    def text(s,a,b,t,**k):s.F.text(*s.p(a,b),t,**k)
    def under(s,f,a,b,fill='lblue'):"shade between the curve and the x-axis";s.F.polygon([s.p(a,0)]+[s.p(a+(b-a)*i/30,f(a+(b-a)*i/30)) for i in range(31)]+[s.p(b,0)],fill=fill,stroke='none')
@kit('maths','A=F.axes((-3,4),(-5,5),h=300,x=42,w=312,edge="xy")\nA.plot(lambda x:x*x-2*x-3,name="y = x² − 2x − 3",at=2.2)\nA.point(3,0,"(3, 0)","nw")\nA.point(-1,0,"(−1, 0)","ne")','A=F.axes((0,8),(0,50),1,10,h=200,xlabel="Time (hours)",ylabel="Distance (km)")\nA.join([(0,0),(2,20),(4,20),(7,50)])','A=F.axes((0,360),(-1,1),90,.5,h=170,edge="x",xlabel="x°",ylabel="y")\nA.plot(lambda x:sin(radians(x)),name="sin x",at=100)\nA.plot(lambda x:cos(radians(x)),name="cos x",at=310,stroke="red",dash=True)')
def axes(F,xr,yr,xstep=1,ystep=1,x=None,y=20,w=None,h=260,xlabel='x',ylabel='y',grid=True,numbers=True,xnames=None,ynames=None,edge='',skip=()):
    """coordinate axes on a grid; xr=(lowest,highest). Long axis names (more than 2 letters) go under and beside. xnames/ynames: words in place of numbers.
    A curve that runs through the numbers: edge='x' puts the numbers of the x-axis under the grid, edge='y' those of the y-axis left of it, edge='xy' both; skip=(-1,): leave these numbers out.
    Gives back A: A.plot(f,a,b,name,at) A.point(x,y,words,where,guide=) A.join(points,curve=) A.line(P,Q) A.poly(points,fill=) A.under(f,a,b) A.text(x,y,words) A.p(x,y)"""
    ly=len(ylabel)>2;lx=len(xlabel)>2;fr=lambda lo,hi,st:[lo+i*st for i in range(int((hi-lo)/st+1e-6)+1)]
    xs=[v for v in fr(math.ceil(xr[0]/xstep-1e-9)*xstep,xr[1],xstep)];ys=[v for v in fr(math.ceil(yr[0]/ystep-1e-9)*ystep,yr[1],ystep)]
    nw=max(textwidth(num(v),F.size) for v in ys) if numbers and not ynames else max([textwidth(t,F.size) for t in ynames or ['']])
    lft=(nw+10 if xr[0]>=0 or 'y' in edge else 0)+(22 if ly else 6);x=lft if x is None else x;w=w or 378-x
    A=Axes(F,x,y,w,h,xr,yr);ox=A.X(min(max(0,xr[0]),xr[1]));oy=A.Y(min(max(0,yr[0]),yr[1]))
    if grid:
        for v in xs if grid!='h' else ():F.line(A.X(v),y,A.X(v),y+h,stroke='mgrey',w=.8)
        for v in ys:F.line(x,A.Y(v),x+w,A.Y(v),stroke='mgrey',w=.8)
    F.arrow(x,oy,x+w+14,oy);F.arrow(ox,y+h,ox,y-14)
    F.segs=[q for q in F.segs if not(abs(q[0]-q[2])>w*.95 or abs(q[1]-q[3])>h*.95)]
    both=xr[0]<0 and yr[0]<0
    if numbers or xnames:
        for i,v in enumerate(xs):
            t=xnames[i] if xnames and i<len(xnames) else '' if xnames else num(v)
            if t and(not(both and abs(v)<1e-9) or 'x' in edge):F.line(A.X(v),oy-3,A.X(v),oy+3,w=1.5);v not in skip and F.text(A.X(v),(y+h if 'x' in edge else oy)+15,t)
    if numbers or ynames:
        for i,v in enumerate(ys):
            t=ynames[i] if ynames and i<len(ynames) else '' if ynames else num(v)
            if t and(not(both and abs(v)<1e-9) or 'y' in edge):F.line(ox-3,A.Y(v),ox+3,A.Y(v),w=1.5);v not in skip and F.text((x if 'y' in edge else ox)-7,A.Y(v),t,anchor='end')
    if both and numbers and not edge:F.text(ox-7,oy+13,'0',anchor='end')
    if not xlabel.strip():pass
    elif lx:F.text(x+w/2,y+h+(36 if yr[0]>=0 or 'x' in edge else 14),xlabel)
    else:F.text(x+w+6,oy-14,xlabel,italic=True)
    if not ylabel.strip():pass
    elif ly:F.text(x-lft+8 if xr[0]>=0 or 'y' in edge else x-10,y+h/2,ylabel,rot=90)
    else:F.text(ox+12,y-10,ylabel,italic=True)
    return A
# ---- points and marks of plane shapes
@kit('maths','P=F.poly([(60,200),(330,200),(270,60),(120,60)],names="ABCD",fill="lblue")\nF.side(P[0],P[1],"12 cm")\nF.side(P[1],P[2],"6 cm")\nF.parallel(P[0],P[1])\nF.parallel(P[3],P[2])\nF.equal(P[1],P[2])\nF.equal(P[3],P[0])\nF.angle(P[1],P[0],P[3],"67°")\nF.height(P[3],P[0],P[1],"h")')
def poly(F,P,names='',**k):
    "polygon through the points P with a letter outside every corner. Gives back P"
    k.setdefault('fill','none');F.polygon(P,**k);F.corner(P,names);return P
@kit('maths')
def corner(F,P,names,away=14):
    "letters outside the corners of a shape"
    cx=sum(p[0] for p in P)/len(P);cy=sum(p[1] for p in P)/len(P)
    for i,(p,t) in enumerate(zip(P,names)):
        if not t.strip():continue
        a,b=P[i-1],P[(i+1)%len(P)]
        u=[(q[0]-p[0],q[1]-p[1]) for q in(a,b)];u=[(q[0]/(hypot(*q) or 1),q[1]/(hypot(*q) or 1)) for q in u];v=(-u[0][0]-u[1][0],-u[0][1]-u[1][1])
        if hypot(*v)<.2 or len(P)<3:v=(p[0]-cx,p[1]-cy)
        L=hypot(*v) or 1;F.text(p[0]+v[0]/L*away,p[1]+v[1]/L*away,t,bold=True)
@kit('maths')
def side(F,P,Q,t,off=None,**k):
    "words beside the middle of the line PQ, on the right of the way from P to Q (other side: off negative). Shapes drawn left to right along the bottom get them outside"
    L=dist(P,Q);nx,ny=(P[1]-Q[1])/L,(Q[0]-P[0])/L;g=1 if off is None or off>0 else -1
    W=textwidth(str(t),k.get('size') or F.size);d=(abs(off) if off else 5)+W/2*abs(nx)+F.size*.5*abs(ny);M=mid(P,Q);F.text(M[0]+g*nx*d,M[1]+g*ny*d,t,**k)
@kit('maths')
def angle(F,P,V,Q,t='',r=24,n=1,fill=None,stroke='ink'):
    "mark of the angle PVQ (the smaller one) with n arcs and words; 90 degrees gets the small square"
    a,b=direction(V,P),direction(V,Q);d=(b-a+180)%360-180
    if abs(abs(d)-90)<.05 and n==1:F.right(P,V,Q,min(12,r*.6))
    else:
        if fill:F.sector(*V,r,a,a+d,fill=fill,stroke='none')
        for i in range(n):F.arc(*V,r+i*4,a,a+d,w=1.6,stroke=stroke)
    if t:
        h=max(12,abs(d)/2);W=textwidth(t,F.size)/2;m=a+d/2;F.text(*pol(*V,max(r+n*4+4+abs(cos(radians(m)))*W+4*abs(sin(radians(m))),(F.size*.55)/sin(radians(min(h,90)))+W*.6),m),t)
@kit('maths')
def reflex(F,P,V,Q,t='',r=20,stroke='red'):
    "mark of the bigger angle PVQ (over 180 degrees)"
    a,b=direction(V,P),direction(V,Q);d=(b-a+180)%360-180;d=d-360 if d>0 else d+360;F.arc(*V,r,a,a+d,w=1.6,stroke=stroke)
    if t:F.text(*pol(*V,r+8+textwidth(t,F.size)/2,a+d/2),t)
@kit('maths')
def right(F,P,V,Q,s=11):
    "small square for a right angle at V"
    a,b=pol(*V,s,direction(V,P)),pol(*V,s,direction(V,Q));F.polyline([a,(a[0]+b[0]-V[0],a[1]+b[1]-V[1]),b],w=1.6)
@kit('maths')
def equal(F,P,Q,n=1):
    "n small strokes across PQ: equal lengths"
    M=mid(P,Q);a=direction(P,Q)
    for i in range(n):m=pol(*M,(i-(n-1)/2)*5,a);F.seg(pol(*m,6,a+90),pol(*m,6,a-90))
@kit('maths')
def parallel(F,P,Q,n=1,t=.56):
    "n arrow marks on PQ: parallel lines"
    M=mid(P,Q,t);a=direction(P,Q)
    for i in range(n):m=pol(*M,i*8,a);F.polyline([pol(*m,9,a+150),m,pol(*m,9,a-150)])
@kit('maths')
def height(F,P,A,B,t='',side=1):
    "broken line from P square on to the line AB, with right angle and words. Gives back the foot"
    H=foot(P,A,B);F.seg(P,H,dash=True,w=1.6);far=A if dist(A,H)>dist(B,H) else B;F.right(P,H,far)
    k=((H[0]-A[0])*(B[0]-A[0])+(H[1]-A[1])*(B[1]-A[1]))/dist(A,B)**2
    if k<0 or k>1:F.seg(A if k<0 else B,H,dash=True,w=1.6)
    if t:F.side(P,H,t,-5*side)
    return H
def tri_points(sides=None,angles=None,sas=None,w=260,x=70,y=220,maxh=230):
    """corners A (left), B (right), C (top). sides=(BC,CA,AB) as a,b,c; or angles=(A,B); or sas=(AB,angle A,AC). The base AB is w wide or less"""
    if sides:
        a,b,c=sides
        if a+b<=c or b+c<=a or a+c<=b:raise ValueError('no such triangle')
        A=degrees(math.acos((b*b+c*c-a*a)/(2*b*c)))
    elif sas:c,A,b=sas
    else:
        A,B=angles
        if A+B>=180:raise ValueError('angles too big')
        c=1;b=sin(radians(B))/sin(radians(180-A-B))
    C=(b*cos(radians(A)),b*sin(radians(A)));L=max(c,C[0])-min(0,C[0]);k=min(w/L,maxh/C[1]);x0=x+(w-L*k)/2-min(0,C[0])*k
    return [(x0,y),(x0+c*k,y),(x0+C[0]*k,y-C[1]*k)]
@kit('maths','F.triangle(sides=(5,4,3),labels=("5 cm","4 cm","3 cm"))','F.triangle(angles=(50,60),angle_labels=("50°","60°","x"),names="PQR",w=200,x=100,equal_sides=())','F.triangle(sides=(5,5,6),equal_sides=(1,1,0),angle_labels=("y","y",""),w=200,x=100)')
def triangle(F,sides=None,angles=None,sas=None,names='ABC',labels=('','',''),angle_labels=None,equal_sides=(),w=260,x=70,y=220,maxh=200,fill='none'):
    """true triangle, base AB at the bottom, C on top. Give sides=(BC,CA,AB) or angles=(A,B) or sas=(AB,angle A,AC). labels: words on BC, CA, AB.
    angle_labels: words at A, B, C. equal_sides: number of strokes on BC, CA, AB. A right angle gets its square. Gives back [A,B,C]"""
    P=tri_points(sides,angles,sas,w,x,y,maxh);A,B,C=P;F.poly(P,names,fill=fill);S=[(B,C),(C,A),(A,B)]
    for (p,q),t in zip(S,labels):
        if t:F.side(p,q,t)
    for (p,q),n in zip(S,equal_sides):
        if n:F.equal(p,q,n)
    for i,(p,v,q) in enumerate([(B,A,C),(C,B,A),(A,C,B)]):
        d=abs((direction(v,q)-direction(v,p)+180)%360-180);t=angle_labels[i] if angle_labels else ''
        if t or abs(d-90)<.05:F.angle(p,v,q,t)
    return P
@kit('maths','F.regular(5,110,100,70,diagonals=True)\nF.regular(6,290,100,70,names="ABCDEF",fill="lblue")')
def regular(F,n,x=200,y=130,r=95,names='',diagonals=False,fill='none',rot=None,**k):
    "regular polygon with n sides, r = distance middle to corner. diagonals: from one corner. Gives back the corners"
    a0=rot if rot is not None else 90 if n%2 else 90+180/n;P=[pol(x,y,r,a0+i*360/n) for i in range(n)];F.poly(P,names,fill=fill,**k)
    if diagonals:
        for i in range(2,n-1):F.seg(P[0],P[i],w=1.4,dash=True)
    return P
@kit('maths','F.symmetry("rectangle",80,80)\nF.symmetry("square",200,80)\nF.symmetry("equilateral",320,80)\nF.symmetry("isosceles",80,210)\nF.symmetry("hexagon",200,210)\nF.symmetry("kite",320,210)')
def symmetry(F,shape,x=200,y=120,r=45):
    "shape with its lines of symmetry (broken): square rectangle equilateral isosceles rhombus kite pentagon hexagon"
    S={'square':([(-.8,.8),(.8,.8),(.8,-.8),(-.8,-.8)],(0,45,90,135)),'rectangle':([(-1,.6),(1,.6),(1,-.6),(-1,-.6)],(0,90)),'equilateral':([pol(0,0,1,a) for a in(90,210,330)],(90,30,150)),
       'isosceles':([(-.65,.8),(.65,.8),(0,-1)],(90,)),'rhombus':([(-1,0),(0,.65),(1,0),(0,-.65)],(0,90)),'kite':([(0,-.75),(.6,-.25),(0,1),(-.6,-.25)],(90,)),
       'pentagon':([pol(0,0,1,90+72*i) for i in range(5)],[90+36*i for i in range(5)]),'hexagon':([pol(0,0,1,60*i) for i in range(6)],[30*i for i in range(6)])}
    P,A=S[shape]
    with F.at(x,y,r):
        F.polygon(P,fill='lblue')
        for a in A:F.seg(pol(0,0,1.18,a),pol(0,0,1.18,a+180),dash='5 4',w=1.5,stroke='red')
@kit('maths','F.transversal(60,all="abcdefgh")','F.transversal(65,{"ne1":"65°","sw2":"x"},f=("AB","CD"))')
def transversal(F,deg=60,marks=None,all=None,f=('',''),x=200,y=120,gap=90,w=300):
    """two parallel lines cut by a third at deg degrees. marks: {'ne1':words}: corner nw ne se sw at crossing 1 (upper) or 2 (lower). all: 8 letters in the order nw1 ne1 se1 sw1 nw2 ... f: names of the lines"""
    if all:marks=dict(zip([c+n for n in'12' for c in('nw','ne','se','sw')],all))
    dx=gap/2/tan(radians(deg));C={'1':(x+dx,y-gap/2),'2':(x-dx,y+gap/2)}
    for n,(cx,cy) in C.items():
        F.line(x-w/2,cy,x+w/2,cy);F.parallel((x-w/2,cy),(x+w/2,cy),t=.85)
        if f[int(n)-1]:
            F.text(x-w/2-8,cy,f[int(n)-1][0],anchor='end',bold=True);F.text(x+w/2+8,cy,f[int(n)-1][-1],anchor='start',bold=True)
    F.seg(pol(*C['1'],55,deg),pol(*C['2'],55,deg+180))
    R={'ne':(0,deg),'nw':(deg,180),'sw':(180,180+deg),'se':(180+deg,360)}
    for k,t in marks.items():
        a,b=R[k[:2]];c=C[k[2]];F.arc(*c,16,a,b,w=1.5);F.text(*pol(*c,24+textwidth(t,F.size)/2,(a+b)/2),t)
# ---- circles
@kit('maths','F.circleparts()')
def circleparts(F,x=200,y=130,r=100,labels=True):
    "parts of the circle: centre radius diameter chord tangent arc sector segment"
    P=lambda a:pol(x,y,r,a);F.sector(x,y,r,20,65,fill='lblue',stroke='none');F.segment(x,y,r,205,275,fill='lred',stroke='none')
    F.circle(x,y,r);F.seg(P(180),P(0));F.seg((x,y),P(65));F.seg((x,y),P(20));F.seg(P(205),P(275));F.dot(x,y)
    T=P(125);F.seg(pol(*T,75,35),pol(*T,75,215))
    _parts(F,[('tangent',*pol(*T,50,215),'l'),('chord',*mid(P(205),P(275),.3),'l'),('circumference',*P(300),'r'),('radius',*pol(x,y,70,65),'r'),('sector',*pol(x,y,75,42),'r'),('segment',*pol(x,y,r*.92,240),'l'),('arc',*P(45),'r')],_without(labels,['centre','diameter']),xl=92,xr=308)
    _setuplab(F,labels,[('diameter',x-62,y,92,y-26),('centre',x+1,y+1,308,y+34)],8)
@kit('maths','F.circletheorem("centre",50,x=100)\nF.circletheorem("semicircle",x=300)','F.circletheorem("segment",40,x=100)\nF.circletheorem("cyclic",70,x=300)','F.circletheorem("alternate",55,x=100)\nF.circletheorem("tangents",50,x=294)','F.circletheorem("chord",x=200)')
def circletheorem(F,kind,a=50,x=200,y=110,r=80,labels=None):
    """circle theorem figure; a = the angle at the circumference. kinds: centre (2x and x), semicircle (90), segment (same segment), cyclic (opposite angles),
    alternate (tangent and chord), tangents (two tangents from a point, a = angle between them), chord (perpendicular from centre). labels: words in place of the usual ones"""
    P=lambda d:pol(x,y,r,d);F.circle(x,y,r);L=lambda *t:labels or t
    if kind=='centre':
        A,B,C=P(270-a),P(270+a),P(100);O=(x,y);F.polyline([A,C,B]);F.polyline([A,O,B],stroke='blue');F.dot(x,y);t=L('x','2x');F.angle(A,C,B,t[0]);F.angle(A,O,B,t[1],r=16);F.corner([A,B,C],'ABC');F.text(x,y-13,'O',bold=True)
    elif kind=='semicircle':
        A,B,C=P(180),P(0),P(118);F.polygon([A,B,C]);F.dot(x,y);F.right(A,C,B);F.corner([A,B,C],'ABC');F.text(x,y+14,'O',bold=True)
    elif kind=='segment':
        A,B,C,D=P(270-a),P(270+a),P(118),P(55);F.polyline([A,C,B]);F.polyline([A,D,B],stroke='blue');t=L('x','x');F.angle(A,C,B,t[0]);F.angle(A,D,B,t[1]);F.corner([A,B,D,C],'ABDC');F.seg(A,B,dash=True,w=1.5)
    elif kind=='cyclic':
        A,B,C,D=P(200),P(170+2*a),P(20),P(95);Q=[A,B,C,D];F.poly(Q,'ABCD');t=L('a','b','c','d')
        for i in range(4):F.angle(Q[i-1],Q[i],Q[(i+1)%4],t[i],r=16)
    elif kind=='alternate':
        A=P(270);B=P(270+2*a);C=P(150);F.polygon([A,B,C]);F.line(x-r-10,A[1],x+r+10,A[1]);t=L('x','x');F.angle((x+r,A[1]),A,B,t[0]);F.angle(A,C,B,t[1]);F.text(A[0],A[1]+14,'A',bold=True);F.corner([A,B,C],[' ','B','C']);F.text(x+r+18,A[1],'T',bold=True)
    elif kind=='tangents':
        d=r/sin(radians(a/2))
        if d>2.7*r:F.warn.append('tangents: a too small')
        F.items.pop();F.segs=[];r*=.68;x-=36;F.circle(x,y,r);d=r/sin(radians(a/2));T=(x+d,y);u=90-a/2;A,B=pol(x,y,r,u),pol(x,y,r,-u);F.polyline([A,T,B]);F.seg((x,y),A,w=1.6);F.seg((x,y),B,w=1.6);F.seg((x,y),T,dash=True,w=1.5);F.right((x,y),A,T);F.right((x,y),B,T);F.equal(A,T);F.equal(B,T);F.dot(x,y)
        F.text(A[0]+4,A[1]-13,'A',bold=True);F.text(B[0]+4,B[1]+13,'B',bold=True);F.text(T[0]+12,y,'T',bold=True);F.text(x-12,y,'O',bold=True)
    elif kind=='chord':
        A,B=P(215),P(-35);F.seg(A,B);F.seg((x,y),A,w=1.6);F.seg((x,y),B,w=1.6);M=F.height((x,y),A,B);F.equal(A,M);F.equal(M,B);F.dot(x,y);F.corner([A,B],'AB');F.text(M[0],M[1]+14,'M',bold=True);F.text(x,y-13,'O',bold=True)
    else:raise ValueError(kind)
@kit('maths','F.sectorfig("7 cm",120,"120°")')
def sectorfig(F,rlabel,deg,alabel='',x=200,y=130,r=105,arc='',fill='lblue'):
    "sector with its angle, radius and arc words, rest of the circle broken"
    a=90-deg/2;F.circle(x,y,r,dash=True,w=1.2);F.sector(x,y,r,a,a+deg,fill=fill);A,B=pol(x,y,r,a+deg),pol(x,y,r,a);F.angle(B,(x,y),A,alabel or f'{num(deg)}°') if deg<180 else F.text(x,y+14,alabel or f'{num(deg)}°')
    F.side((x,y),B,rlabel);F.dot(x,y)
    if arc:F.text(*pol(x,y,r+14,90),arc)
# ---- constructions
@kit('construction','F.construct("perpendicular bisector")','F.construct("angle bisector",70)','F.construct("60")','F.construct("90")','F.construct("perpendicular from point")','F.construct("parallel")','F.construct("divide",5)','F.construct("circumcircle")','F.construct("incircle")')
def construct(F,kind,v=None):
    """ruler and compasses figure with true arcs. kinds: 'perpendicular bisector', 'angle bisector' (v=angle), '60', '90' (at a point on a line), 'perpendicular from point', 'parallel' (through a point),
    'divide' (a line in v equal parts), 'circumcircle', 'incircle'"""
    arc=lambda c,r,a,b:F.arc(*c,r,a,b,stroke='blue',w=1.6)
    def mark(c,r,P,s=9):d=direction(c,P);arc(c,r,d-s,d+s)
    if kind=='perpendicular bisector':
        A,B=(80,130),(320,130);r=150;h=sqrt(r*r-120*120);P,Q=(200,130-h),(200,130+h);F.seg(A,B)
        for c in(A,B):mark(c,r,P);mark(c,r,Q)
        F.seg((200,P[1]-22),(200,Q[1]+22),stroke='red');F.corner([A,B],'AB');F.text(236,P[1],'P',bold=True);F.text(236,Q[1],'Q',bold=True);M=(200,130);F.right(A,M,P);F.equal(A,M);F.equal(M,B);F.text(212,145,'M',bold=True)
    elif kind=='angle bisector':
        v=v or 70;B=(80,220);A,C=pol(*B,210,v),(310,220);F.polyline([A,B,C]);r=95;P,Q=pol(*B,r,v),pol(*B,r,0);arc(B,r,-7,v+7);q=max(100,r*sin(radians(v/2))*1.5);R=pol(*B,r*cos(radians(v/2))+sqrt(q*q-(r*sin(radians(v/2)))**2),v/2)
        mark(P,q,R);mark(Q,q,R);F.seg(B,pol(*R,45,v/2),stroke='red');F.corner([A,B,C],'ABC');F.text(P[0]-12,P[1]-8,'P',bold=True);F.text(Q[0]+10,Q[1]+13,'Q',bold=True);F.text(R[0]+4,R[1]+18,'R',bold=True)
        F.arc(*B,34,0,v/2,w=1.5);F.arc(*B,39,v/2,v,w=1.5);F.dot(*pol(*B,54,v*.25),2.5,'red');F.dot(*pol(*B,54,v*.75),2.5,'red')
    elif kind=='60':
        A,B=(90,210),(330,210);r=130;F.seg(A,B);P=(A[0]+r,210);Q=pol(*A,r,60);arc(A,r,-8,68);mark(P,r,Q,9);F.seg(A,pol(*A,200,60),stroke='red');F.angle(B,A,Q,'60°');F.corner([A,B],'AB');F.text(P[0]+11,P[1]+14,'P',bold=True);F.text(Q[0]-32,Q[1],'Q',bold=True)
    elif kind=='90':
        O=(200,200);F.line(50,200,350,200);r=80;A,B=(120,200),(280,200);q=135;arc(O,r,-10,12);arc(O,r,168,190);P=(200,200-sqrt(q*q-r*r));mark(A,q,P);mark(B,q,P);F.line(200,200,200,P[1]-28,stroke='red');F.right(B,O,P);F.dot(*O);F.text(200,216,'O',bold=True);F.text(110,214,'A',bold=True);F.text(290,214,'B',bold=True);F.text(234,P[1],'P',bold=True)
    elif kind=='perpendicular from point':
        P=(200,40);F.line(50,150,350,150);r=140;h=sqrt(r*r-110*110);A,B=(200-h,150),(200+h,150);d=direction(P,A);arc(P,r,d-8,-180-d+8);q=125;Q=(200,150+sqrt(q*q-h*h));mark(A,q,Q);mark(B,q,Q);F.seg(P,(200,Q[1]+14),stroke='red');F.right(B,(200,150),P);F.dot(*P)
        F.text(214,34,'P',bold=True);F.text(A[0]-6,165,'A',bold=True);F.text(B[0]+6,165,'B',bold=True);F.text(232,Q[1],'Q',bold=True)
    elif kind=='parallel':
        A,B=(60,200),(350,200);P=(210,80);Q=(120,200);F.seg(A,B);u=direction(Q,P);F.seg(pol(*Q,30,u+180),pol(*P,45,u));r=45
        arc(Q,r,-10,u+10);arc(P,r,-10,u+10);X,Y=pol(*Q,r,0),pol(*Q,r,u);c=dist(X,Y);Y2=pol(*P,r,u);X2=pol(*P,r,0);mark(Y2,c,X2,22);F.line(80,80,350,80,stroke='red');F.parallel((60,200),(350,200),t=.8);F.parallel((60,80),(350,80),t=.8);F.angle(X,Q,Y,'',r=18);F.angle(X2,P,Y2,'',r=18);F.dot(*P);F.text(196,66,'P',bold=True);F.text(132,214,'Q',bold=True);F.corner([A,B],'AB')
    elif kind=='divide':
        n=v or 5;A,B=(50,90),(350,90);u=-32;s=270/n;F.seg(A,B);F.seg(A,pol(*A,s*n+25,u),w=1.6);E=pol(*A,s*n,u)
        for i in range(1,n+1):
            p=pol(*A,s*i,u);q=mid(A,B,i/n);mark(pol(*A,s*(i-1),u),s,p,7);F.seg(p,q,stroke='red' if i==n else 'ink',dash=None if i==n else True,w=1.6)
            F.text(p[0]-8,p[1]+15,str(i))
            if i<n:F.line(q[0],84,q[0],96)
        F.text(40,82,'A',bold=True);F.text(360,82,'B',bold=True)
    elif kind=='circumcircle':
        A,B,C=(110,215),(300,215),(165,60);F.poly([A,B,C],'ABC')
        d=2*(A[0]*(B[1]-C[1])+B[0]*(C[1]-A[1])+C[0]*(A[1]-B[1]));s=[p[0]**2+p[1]**2 for p in(A,B,C)]
        O=((s[0]*(B[1]-C[1])+s[1]*(C[1]-A[1])+s[2]*(A[1]-B[1]))/d,(s[0]*(C[0]-B[0])+s[1]*(A[0]-C[0])+s[2]*(B[0]-A[0]))/d);F.circle(*O,dist(O,A),stroke='red')
        for p,q in((A,B),(B,C),(C,A)):M=mid(p,q);F.seg(pol(*M,16,direction(O,M)),pol(*O,15,direction(M,O)),dash=True,stroke='blue',w=1.6);F.right(p,M,O,9)
        F.dot(*O);F.text(O[0]+21,O[1]-1,'O',bold=True)
    elif kind=='incircle':
        A,B,C=(60,220),(340,220),(150,40);F.poly([A,B,C],'ABC');a,b,c=dist(B,C),dist(C,A),dist(A,B);I=((a*A[0]+b*B[0]+c*C[0])/(a+b+c),(a*A[1]+b*B[1]+c*C[1])/(a+b+c));r=dist(I,foot(I,A,B))
        for p in(A,B,C):F.seg(p,I,dash=True,stroke='blue',w=1.6)
        F.circle(*I,r,stroke='red');H=foot(I,A,B);F.seg(I,H,w=1.6);F.right(A,H,I,9);F.dot(*I);F.text(I[0]+14,I[1]-12,'I',bold=True)
    else:raise ValueError(kind)
@kit('maths','F.bearing([(60,8),(150,6)],unit=" km",names="ABC")','F.bearing([(230,5)],names="OP",unit=" km")')
def bearing(F,legs,names='ABCDEFG',unit='',x=None,y=None,size=230,close=False,north=46):
    "journey: legs=[(bearing in degrees, distance)]; true directions and one scale; a north line and the bearing arc at every start. close=True: broken line back to the start. Gives back the points"
    P=[(0,0)]
    for b,d in legs:P.append((P[-1][0]+d*sin(radians(b)),P[-1][1]-d*cos(radians(b))))
    X=[p[0] for p in P];Y=[p[1] for p in P];k=min(size/((max(X)-min(X)) or 1),size/((max(Y)-min(Y)) or 1),size*.75/max(d for b,d in legs));ox=200-(max(X)+min(X))/2*k if x is None else x;oy=60-min(Y)*k if y is None else y
    P=[(ox+p[0]*k,oy+p[1]*k) for p in P]
    for i,(b,d) in enumerate(legs):
        a,q=P[i],P[i+1];due=b%360<9 or b%360>351
        if not due:F.arrow(a[0],a[1],a[0],a[1]-north,w=1.5,stroke='grey');F.text(a[0],a[1]-north-10,'N')
        F.arc(*a,20,90,90-b,stroke='red',w=1.8);F.arrow(*a,*q)
        m=90-b/2 if b<180 else 90-b*.5;t=f'{num(b)}°' if b>=100 else '0'*(3-len(num(b)))+num(b)+'°' if float(b).is_integer() else f'{b}°'
        F.text(*(pol(*a,26+textwidth(t,F.size)/2,m) if not due else (a[0]-24,a[1]-28)),t,color='red');F.side(a,q,num(d)+unit) if d else 0
    if close:F.seg(P[-1],P[0],dash=True)
    for i,p in enumerate(P):
        F.dot(*p);b=legs[i][0] if i<len(legs) else None;occ=[]
        if b is not None:occ=[90,90-b]+[90-k for k in range(0,int(b)+1,6)]
        if i:occ.append(90-legs[i-1][0]-180)
        if close and i in(0,len(P)-1):occ.append(direction(p,P[0 if i else -1]))
        gap=lambda t:min(abs((t-q+180)%360-180) for q in occ);a=max(range(0,360,5),key=gap);F.text(*pol(*p,14 if gap(a)>45 else 26,a),names[i],bold=True)
    return P
@kit('maths','F.elevation(35,name="tree",dist_label="20 m",height_label="h")','F.elevation(40,down=True,dist_label="x",height_label="30 m",name="cliff")')
def elevation(F,deg,down=False,name='',dist_label='',height_label='',w=230,x=70):
    "angle of elevation (or depression with down=True) between a person and the top of a tree, tower, cliff"
    h=w*tan(radians(deg));g=50+h if h<240 else 290;w=min(w,240/tan(radians(deg)));h=w*tan(radians(deg));B=(x+w,g);T=(x+w,g-h);A=(x,g);F.line(x-25,g,x+w+45,g)
    F.rect(x+w,g-h,22,h,fill='lgrey');F.seg(A,T);F.seg(A,B)
    if down:F.line(T[0],T[1],x+20,T[1],dash=True);F.angle((x,T[1]),T,A,f'{num(deg)}°',r=34);F.angle(B,A,T,f'{num(deg)}°')
    else:F.angle(B,A,T,f'{num(deg)}°',r=32)
    F.right(A,B,T)
    if dist_label:F.side(A,B,dist_label)
    if height_label:F.text(x+w+30,g-h/2,height_label,anchor='start')
    if name:F.text(x+w+11,g-h-12,name)
    return A,B,T
# ---- solids
def _hid(F,*P):
    for p,q in P:F.seg(p,q,dash='5 4',w=1.4)
@kit('solids','F.cuboid(5,3,2,labels=("5 cm","3 cm","2 cm"))','F.cuboid(1,1,1,labels=("a","a","a"),size=150)','F.cuboid(4,2,3,units=True)')
def cuboid(F,l,b,h,labels=('','',''),x=200,y=130,size=260,units=False,names='',fill='lblue'):
    "cuboid or cube, l long, b deep, h high in the right proportion; labels for l, b, h; units=True shows unit cubes; names: 8 letters, front A B C D (from bottom left, anticlockwise), back E F G H"
    dx,dy=.5*cos(radians(40)),.5*sin(radians(40));k=min(size/(l+b*dx),size*.8/(h+b*dy));L,H,X,Y=l*k,h*k,b*dx*k,b*dy*k;x0=x-(L+X)/2;y0=y+(H+Y)/2
    A,B,C,D=(x0,y0),(x0+L,y0),(x0+L,y0-H),(x0,y0-H);E,G,H_,I=[(p[0]+X,p[1]-Y) for p in(A,B,C,D)]
    F.polygon([A,B,C,D],fill=fill);F.polygon([B,G,H_,C],fill='lgrey');F.polygon([D,C,H_,I],fill='white')
    if units:
        for i in range(1,int(l)):F.seg(mid(A,B,i/l),mid(D,C,i/l),w=1.2);F.seg(mid(D,C,i/l),mid(I,H_,i/l),w=1.2)
        for i in range(1,int(h)):F.seg(mid(A,D,i/h),mid(B,C,i/h),w=1.2);F.seg(mid(B,C,i/h),mid(G,H_,i/h),w=1.2)
        for i in range(1,int(b)):F.seg(mid(B,G,i/b),mid(C,H_,i/b),w=1.2);F.seg(mid(C,H_,i/b),mid(D,I,i/b),w=1.2)
    else:_hid(F,(A,E),(E,G),(E,I))
    if labels[0]:F.side(A,B,labels[0])
    if labels[1]:F.side(B,G,labels[1])
    if labels[2]:F.side(D,A,labels[2])
    P=[A,B,C,D,E,G,H_,I]
    if names:
        for p,t,o in zip(P,names,[(-10,9),(10,9),(-9,11),(-12,0),(10,-9),(13,0),(10,-9),(-10,-9)]):F.text(p[0]+o[0],p[1]+o[1],t,bold=True)
    return P
@kit('solids','F.cylinder(x=80,r=45,h=120,rl="r",hl="h")\nF.cone(x=200,r=45,h=120,rl="r",hl="h",ll="l")\nF.sphere(x=325,y=125,r=52,rl="r")')
def cylinder(F,x=200,y=190,r=60,h=130,rl='',hl='',fill='lblue'):
    "cylinder; x,y = middle of its base; rl, hl = words for radius and height"
    e=r*.28;F.path(f'M{x-r} {y-h} L{x-r} {y} '+_arcd(x,y,r,e,180,360,'L')+f' L{x+r} {y-h}',fill=fill,stroke='ink');F.arc(x,y,r,0,180,ry=e,dash='5 4',w=1.4);F.ellipse(x,y-h,r,e,fill='white')
    if rl:F.line(x,y,x+r,y,w=1.4,dash='5 4');F.dot(x,y,2.5);F.text(x+r/2,y+e+10,rl)
    if hl:F.text(x+r+6,y-h/2,hl,anchor='start')
@kit('solids')
def cone(F,x=200,y=190,r=60,h=130,rl='',hl='',ll='',fill='lblue'):
    "cone; words for radius rl, height hl, slant height ll"
    e=r*.28;t=degrees(math.asin(min(1,e/h)));F.path(_arcd(x,y,r,e,180-t,360+t)+f' L{x} {y-h} Z',fill=fill);F.arc(x,y,r,t,180-t,ry=e,dash='5 4',w=1.4)
    if hl:F.line(x,y-h,x,y,w=1.4,dash='5 4');F.text(x-9,y-h*.36,hl)
    if rl:F.line(x,y,x+r,y,w=1.4,dash='5 4');F.text(x+r/2,y+e+10,rl);F.dot(x,y,2.5)
    if ll:F.side((x+r,y),(x,y-h),ll)
@kit('solids','F.hemisphere(x=100,y=80,r=62,rl="r")\nF.frustum(x=290,y=150,rl="R",r2l="r",hl="h")')
def hemisphere(F,x=200,y=90,r=70,rl='',up=False,fill='lblue'):
    "half of a sphere, flat face on top (up=True: dome); x,y = middle of the flat face"
    e=r*.28
    if up:F.path(_arcd(x,y,r,r,180,0)+' '+_arcd(x,y,r,e,0,-180,'L')+' Z',fill=fill);F.arc(x,y,r,0,180,ry=e,dash='5 4',w=1.4)
    else:F.path(_arcd(x,y,r,r,180,360)+' Z',fill=fill,stroke='none');F.arc(x,y,r,180,360);F.ellipse(x,y,r,e,fill='white')
    if rl:F.line(x,y,x+r,y,w=1.4,dash='5 4');F.dot(x,y,2.5);F.text(x+r*.6,y-e-9 if not up else y+e+10,rl)
@kit('solids')
def sphere(F,x=200,y=120,r=70,rl='',fill='lblue'):
    "sphere with its equator"
    e=r*.28;F.circle(x,y,r,fill=fill);F.arc(x,y,r,180,360,ry=e,w=1.4);F.arc(x,y,r,0,180,ry=e,dash='5 4',w=1.4)
    if rl:q=pol(x,y,r,50);F.seg((x,y),q,w=1.6);F.dot(x,y,2.5);F.text(*pol(*mid((x,y),q,.62),12,145),rl)
@kit('solids')
def frustum(F,x=200,y=190,r=70,r2=38,h=100,rl='',r2l='',hl='',fill='lblue'):
    "cut cone (bucket upside down)"
    e,f=r*.28,r2*.28;F.path(f'M{x-r2} {y-h} L{x-r} {y} '+_arcd(x,y,r,e,180,360,'L')+f' L{x+r2} {y-h}',fill=fill);F.arc(x,y,r,0,180,ry=e,dash='5 4',w=1.4);F.ellipse(x,y-h,r2,f,fill='white')
    if hl:F.line(x,y-h,x,y,w=1.4,dash='5 4');F.text(x-10,y-h*.45,hl)
    if rl:F.line(x,y,x+r,y,w=1.4,dash='5 4');F.text(x+r/2,y+e+10,rl)
    if r2l:F.line(x,y-h,x+r2,y-h,w=1.4);F.text(x+r2/2,y-h-15,r2l)
@kit('solids','F.pyramid(x=110,y=170,labels=("6 cm","h"))\nF.prism(x=300,y=170,labels=("b","h","l"))')
def pyramid(F,x=200,y=190,b=120,h=125,labels=('',''),tri=False,fill='lblue'):
    "pyramid on a square base (tri=True: triangle base = tetrahedron); labels for base and height"
    if tri:
        A,B,C,T=(x-b/2,y),(x+b*.25,y+b*.12),(x+b/2,y-b*.2),(x,y-h);F.polygon([A,B,T],fill=fill);F.polygon([B,C,T],fill='lgrey');_hid(F,(A,C));return
    d=b*.42;A,B=(x-b/2-d/4,y),(x+b/2-d/4,y);C,D=(B[0]+d*.75,y-d*.6),(A[0]+d*.75,y-d*.6);O=mid(A,C);T=(O[0],O[1]-h);F.polygon([A,B,T],fill=fill);F.polygon([B,C,T],fill='lgrey');_hid(F,(A,D),(D,C),(D,T))
    if labels[1]:F.line(*T,*O,dash='5 4',w=1.4,stroke='red');F.dot(*O,2.5);F.text(O[0]-9,mid(T,O,.62)[1],labels[1],color='red')
    if labels[0]:F.side(A,B,labels[0])
@kit('solids')
def prism(F,x=200,y=190,b=90,h=80,l=90,labels=('','',''),fill='lblue'):
    "triangular prism; labels for base, height, length"
    dx,dy=l*.62,l*.42;x0=x-(b+dx)/2;A,B,T=(x0,y),(x0+b,y),(x0+b/2,y-h);a,c,t=[(p[0]+dx,p[1]-dy) for p in(A,B,T)];F.polygon([B,c,t,T],fill='lgrey');F.polygon([A,B,T],fill=fill);_hid(F,(A,a),(a,c),(a,t))
    if labels[0]:F.side(A,B,labels[0])
    if labels[1]:F.line(*T,x0+b/2,y,dash='5 4',w=1.4);F.text(x0+b/2-9,y-h*.35,labels[1])
    if labels[2]:F.side(B,c,labels[2])
@kit('solids','F.net("cube")','F.net("cuboid",(5,3,2))','F.net("cylinder")','F.net("pyramid")','F.net("cone")','F.net("prism")')
def net(F,kind,dims=None,x=200,y=130):
    "net (opened surface) of cube, cuboid (dims l,b,h), cylinder, cone, pyramid, prism; folds are broken lines"
    fold=lambda P,Q:F.seg(P,Q,dash='5 4',w=1.4)
    if kind in('cube','cuboid'):
        l,b,h=dims or (1,1,1);k=min(330/(2*l+2*h),230/(b+2*h));l,b,h=l*k,b*k,h*k;x0=x-(2*l+2*h)/2;y0=y-b/2
        F.polygon([(x0,y0),(x0+h,y0),(x0+h,y0-h),(x0+h+l,y0-h),(x0+h+l,y0),(x0+2*h+2*l,y0),(x0+2*h+2*l,y0+b),(x0+h+l,y0+b),(x0+h+l,y0+b+h),(x0+h,y0+b+h),(x0+h,y0+b),(x0,y0+b)],fill='lblue')
        for X in(x0+h,x0+h+l,x0+2*h+l):fold((X,y0),(X,y0+b))
        for Y in(y0,y0+b):fold((x0+h,Y),(x0+h+l,Y))
    elif kind=='cylinder':
        r=36;w=2*pi*r;F.rect(x-w/2,y-45,w,90,fill='lblue');F.circle(x,y-45-r,r,fill='lblue');F.circle(x,y+45+r,r,fill='lblue');F.text(x,y,'length = 2πr');F.line(x,y-45-r,x+r,y-45-r,w=1.4);F.text(x+r/2,y-54-r,'r');F.text(x+w/2+10,y,'h')
    elif kind=='cone':
        R,r=125,42;a=360*r/R;x-=20;F.sector(x,y+45,R,90-a/2,90+a/2,fill='lblue');F.circle(x+R+15,y+20,r,fill='lblue');F.line(x+R+15,y+20,x+R+15+r,y+20,w=1.4);F.text(x+R+15+r/2,y+10,'r');F.side(pol(x,y+45,R,90-a/2),(x,y+45),'l',-5)
    elif kind=='pyramid':
        s=42;h=85;F.polygon([(x-s,y-s),(x,y-s-h),(x+s,y-s),(x+s+h,y),(x+s,y+s),(x,y+s+h),(x-s,y+s),(x-s-h,y)],fill='lblue')
        P=[(x-s,y-s),(x+s,y-s),(x+s,y+s),(x-s,y+s)]
        for i in range(4):fold(P[i],P[(i+1)%4])
    elif kind=='prism':
        s=72;l=130;x0=x-1.5*s;h=s*sqrt(3)/2;F.polygon([(x0,y-l/2),(x0+s,y-l/2),(x0+1.5*s,y-l/2-h),(x0+2*s,y-l/2),(x0+3*s,y-l/2),(x0+3*s,y+l/2),(x0+2*s,y+l/2),(x0+1.5*s,y+l/2+h),(x0+s,y+l/2),(x0,y+l/2)],fill='lblue')
        for X in(x0+s,x0+2*s):fold((X,y-l/2),(X,y+l/2))
        for Y in(y-l/2,y+l/2):fold((x0+s,Y),(x0+2*s,Y))
    else:raise ValueError(kind)
# ---- primary number work
@kit('number','F.fractionbar(3,5,y=20)\nF.fractionbar(6,10,y=80)','F.fractionbar(1,2,words="1/2",y=20,h=30)\nF.fractionbar(2,4,words="2/4",y=60,h=30)\nF.fractionbar(4,8,words="4/8",y=100,h=30)')
def fractionbar(F,shaded,parts,x=45,y=30,w=310,h=40,words='',each='',fill='mblue'):
    "bar in equal parts, some shaded. words: at the left; each: words in every part"
    for i in range(parts):
        F.rect(x+i*w/parts,y,w/parts,h,fill=fill if i<shaded else 'white')
        if each:F.text(x+(i+.5)*w/parts,y+h/2,each,halo=False)
    if words:F.text(x-8,y+h/2,words,anchor='end',bold=True)
@kit('number','F.fractioncircle(1,2,70)\nF.fractioncircle(3,4,200)\nF.fractioncircle(5,6,330)')
def fractioncircle(F,shaded,parts,x=200,y=75,r=52,words=None,fill='mblue'):
    "circle in equal parts, some shaded, the fraction written below"
    F.circle(x,y,r,fill='white')
    if shaded==parts==1:F.circle(x,y,r,fill=fill)
    elif parts>1:
        for i in range(parts):F.sector(x,y,r,90-i*360/parts,90-(i+1)*360/parts,fill=fill if i<shaded else 'white')
    F.text(x,y+r+16,f'{shaded}/{parts}' if words is None else words)
@kit('number','F.fractionwall([1,2,3,4,6,8])')
def fractionwall(F,parts=(1,2,3,4,5,6),x=20,y=10,w=360,h=34):
    "wall of equal bars cut in halves, thirds ..."
    for j,n in enumerate(parts):F.fractionbar(0,n,x,y+j*h,w,h,each='1' if n==1 else f'1/{n}')
@kit('number','F.dots_array(3,5,y=30)','F.dots_array(2,4,x=70,groups=True,y=30,shape="ring")')
def dots_array(F,rows,cols,x=None,y=30,gap=36,groups=False,shape='dot',fill='mblue'):
    "rows of counters for multiplication and sharing; groups=True: a line round every row"
    x=200-(cols-1)*gap/2 if x is None else x
    for i in range(rows):
        if groups:F.rect(x-18,y+i*gap*1.2-15,(cols-1)*gap+36,30,r=15,stroke='red')
        for j in range(cols):F.circle(x+j*gap,y+i*gap*(1.2 if groups else 1),10,fill=fill if shape=='dot' else 'white')
@kit('number','F.placevalue(4275301)','F.placevalue(36.482)')
def placevalue(F,number,x=None,y=20,cw=None,short=True):
    "place value table of a number (up to billions, 4 decimals); give text such as '3,050.20' to keep zeros"
    s=str(number).replace(',','');a,_,b=s.partition('.');N=['U','T','H','Th','TTh','HTh','M','TM','HM','B','TB','HB'];D=['t','h','th','tth'];h=[N[i] for i in range(len(a)-1,-1,-1)];d=list(a)
    if b:h+=['.']+D[:len(b)];d+=['.']+list(b)
    cw=cw or min(48,370/len(h));x=200-cw*len(h)/2 if x is None else x
    for i,(t,q) in enumerate(zip(h,d)):F.rect(x+i*cw,y,cw,28,fill='lblue',sw=1.6);F.rect(x+i*cw,y+28,cw,38,sw=1.6);F.text(x+(i+.5)*cw,y+14,t,halo=False);F.text(x+(i+.5)*cw,y+47,q,size=F.size*1.45,bold=True)
@kit('number','F.abacus(3042)')
def abacus(F,number,x=None,y=30,gap=62,names=('U','T','H','Th','TTh','HTh','M')):
    "spike abacus that shows the number with beads"
    s=str(number).replace(',','');n=len(s);gap=min(gap,340/n);x=200-(n-1)*gap/2 if x is None else x;H=9*12+14
    F.rect(x-gap*.6,y+H,(n-1+1.2)*gap,14,r=3,fill='lgrey')
    for i,c in enumerate(s):
        X=x+i*gap;F.line(X,y,X,y+H,w=3)
        for j in range(int(c)):F.rect(X-15,y+H-12*(j+1),30,12,r=6,fill='mblue',sw=1.6)
        F.text(X,y+H+28,names[n-1-i],bold=True);F.text(X,y+H+48,c,size=F.size*1.2)
@kit('number','F.blocks(243)')
def blocks(F,number,x=20,y=20,u=8):
    "base ten blocks: hundreds as squares, tens as rods, units as small cubes"
    h,t,o=number//100,number//10%10,number%10;X=x
    for i in range(h):
        F.rect(X,y,10*u,10*u,fill='lblue',sw=1.6)
        F.path(' '.join(f'M{X+k*u} {y} L{X+k*u} {y+10*u} M{X} {y+k*u} L{X+10*u} {y+k*u}' for k in range(1,10)),w=.7);X+=11*u
    X+=6
    for i in range(t):F.rect(X,y,u,10*u,fill='lgreen',sw=1.6);F.path(' '.join(f'M{X} {y+k*u} L{X+u} {y+k*u}' for k in range(1,10)),w=.7);X+=1.6*u
    X+=8
    for i in range(o):F.rect(X+(i//5)*1.7*u,y+10*u-u-(i%5)*1.7*u,u,u,fill='lred',sw=1.6)
@kit('number','F.gridshape([(1,1),(6,1),(6,3),(3,3),(3,5),(1,5)],8,6)')
def gridshape(F,P,cols=10,rows=7,x=None,y=15,u=34,fill='lblue',unit='1 cm'):
    "shape on squared paper; P = corner points in squares from the bottom left. For area and perimeter"
    u=min(u,370/cols);x=200-cols*u/2 if x is None else x
    F.polygon([(x+a*u,y+(rows-b)*u) for a,b in P],fill=fill,stroke='none');F.path(' '.join([f'M{x+i*u} {y} L{x+i*u} {y+rows*u}' for i in range(cols+1)]+[f'M{x} {y+j*u} L{x+cols*u} {y+j*u}' for j in range(rows+1)]),w=.9,stroke='grey');F.polygon([(x+a*u,y+(rows-b)*u) for a,b in P],w=2.6)
    if unit:F.arrow(x,y+rows*u+9,x+u,y+rows*u+9,both=True,size=6,w=1.2);F.text(x+u+6,y+rows*u+11,unit,anchor='start')
@kit('number','F.venn2("A","B","1, 3","2, 4","5, 7","9",U="U")','F.venn2("Maths","English",12,5,9,3,U="U",shade=("both",))')
def venn2(F,A,B,a='',both='',b='',out='',U='',shade=(),x=200,y=120,r=72):
    "two sets. a, both, b, out = words in the parts; shade: any of 'a','both','b','out'"
    d=r*.62;c1,c2=(x-d,y),(x+d,y);h=degrees(math.acos(d/r));q=sin(radians(h))*r
    bx=(x-d-r-24,y-r-34,2*(d+r)+48,2*r+58);S='mblue'
    if 'out' in shade:F.rect(*bx,fill=S)
    lens=_arcd(*c1,r,r,-h,h)+' '+_arcd(*c2,r,r,180-h,180+h,'L')+' Z';La=_arcd(*c1,r,r,h,360-h)+' '+_arcd(*c2,r,r,180+h,180-h,'L')+' Z';Lb=_arcd(*c2,r,r,180-h,-180+h)+' '+_arcd(*c1,r,r,-h,h,'L')+' Z'
    for n,p in(('a',La),('both',lens),('b',Lb)):F.path(p,fill=S if n in shade else 'white' if 'out' in shade else 'none',stroke='none')
    if U:F.rect(*bx);F.text(bx[0]+14,bx[1]+14,U,bold=True)
    F.circle(*c1,r);F.circle(*c2,r);F.text(c1[0]-r*.35,y-r-11,A,bold=True);F.text(c2[0]+r*.35,y-r-11,B,bold=True)
    for t,X in((a,x-d*1.45),(both,x),(b,x+d*1.45)):F.text(X,y,str(t))
    if out!='':F.text(bx[0]+bx[2]-8,bx[1]+bx[3]-13,str(out),anchor='end')
@kit('number','F.venn3("M","P","C",dict(a=10,b=8,c=7,ab=4,bc=3,ac=5,abc=2,out=6),U="U")')
def venn3(F,A,B,C,v,U='',x=200,y=140,r=70,shade=()):
    "three sets; v = words for the parts a b c ab bc ac abc out"
    d=r*.62;P=[pol(x,y,d,150),pol(x,y,d,30),pol(x,y,d,270)]
    if U:F.rect(x-d-r-30,y-d*.5-r-26,2*(d+r)+60,1.5*d+2*r+54);F.text(x-d-r-16,y-d*.5-r-12,U,bold=True)
    if shade:
        ins=lambda q,i:dist(q,P[i])<=r;st=2.5;d_=''
        for j in range(int(-1.7*r/st*1),int(1.7*r/st)):
            Y=y+j*st;run=None
            for i in range(int(-1.8*r/2),int(1.8*r/2)+1):
                X=x+i*2;k=''.join(c for c,n in zip('abc',range(3)) if ins((X,Y),n));k=k or'out'
                if k in shade and k!='out':run=X if run is None else run;e=X
                elif run is not None:d_+=f' M{run} {Y} L{e} {Y}';run=None
        if d_:n=len(F.segs);F.path(d_.strip(),stroke='mblue',w=2.7);del F.segs[n:]
    for p in P:F.circle(*p,r)
    F.text(P[0][0]-r*.3,P[0][1]-r-12,A,bold=True);F.text(P[1][0]+r*.3,P[1][1]-r-12,B,bold=True);F.text(x,P[2][1]+r+13,C,bold=True)
    W=dict(a=(150,1.35),b=(30,1.35),c=(270,1.35),ab=(90,.82),ac=(210,.82),bc=(330,.82),abc=(0,0))
    for k,t in v.items():
        if k=='out':F.text(x+d+r+20,y+d+r-8,str(t),anchor='end')
        else:F.text(*pol(x,y,W[k][1]*d,W[k][0]),str(t))
@kit('number','F.clock(3,45,x=110,words="quarter to four")\nF.clock(7,20,x=290,words="7:20")')
def clock(F,h,m,x=200,y=95,r=80,words=''):
    "clock face with both hands at the true place"
    F.circle(x,y,r,fill='white',w=2.6)
    for i in range(60):F.seg(pol(x,y,r-(8 if i%5==0 else 4),90-6*i),pol(x,y,r-1,90-6*i),w=2 if i%5==0 else .9)
    for i in range(1,13):F.text(*pol(x,y,r-19,90-30*i),str(i),size=max(13,r*.18),bold=True,ok=True)
    a=90-30*(h%12+m/60);F.seg(pol(x,y,-r*.1,a),pol(x,y,r*(.48 if r>65 else .42),a),w=5);a=90-6*m;F.seg(pol(x,y,-r*.1,a),pol(x,y,r*(.7 if r>65 else .88),a),w=2.6,stroke='red');F.dot(x,y,5)
    if words:F.text(x,y+r+17,words)
@kit('number','F.ruler(8,objects=(0,5.4),name="pencil")')
def ruler(F,cm=10,x=30,y=70,w=340,objects=None,name=''):
    "ruler in cm and mm; objects=(from,to): a pencil above it"
    u=(w-20)/cm;F.rect(x,y,w,48,r=2,fill='lgrey')
    F.path(' '.join(f'M{x+10+i*u/10} {y} L{x+10+i*u/10} {y+(16 if i%10==0 else 11 if i%5==0 else 7)}' for i in range(cm*10+1)),w=1)
    for i in range(cm+1):F.text(x+10+i*u,y+28,str(i),halo=False)
    F.text(x+w-6,y+40,'cm',anchor='end',halo=False,size=13,ok=True)
    if objects:
        a,b=(x+10+v*u for v in objects);F.rect(a,y-32,b-a-22,16,fill='lred');F.polygon([(b-22,y-32),(b,y-24),(b-22,y-16)]);F.dot(b-3,y-24,2.5)
        for v in(a,b):F.line(v,y-20,v,y,dash='3 4',w=1.2)
        if name:F.text((a+b)/2,y-44,name)
@kit('number','F.protractor(50)')
def protractor(F,deg,x=200,y=170,r=145):
    "protractor on an angle of deg degrees"
    F.segment(x,y,r,0,180,fill='lgrey');F.path(' '.join('M%s %s L%s %s'%(*pol(x,y,r,a),*pol(x,y,r-(13 if a%10==0 else 8),a)) for a in range(0,181,5)),w=1)
    for a in range(0,181,30 if r<100 else 20):F.text(*pol(x,y,r-25,min(max(a,3.5),176.5)),str(a),halo=False,size=13)
    F.line(x,y,x+r+22,y,stroke='red',w=2.6);F.seg((x,y),pol(x,y,r+22,deg),stroke='red',w=2.6);F.arc(x,y,40,0,deg,stroke='red');F.text(*pol(x,y,62,deg/2),f'{num(deg)}°',bold=True,color='red');F.dot(x,y)
@kit('maths','F.vectors([((0,0),(4,1),"a"),((4,1),(1,3),"b")],sum="a + b")')
def vectors(F,V,sum=None,x=60,y=230,u=50):
    "arrows on squares: V=[(start,change,name)]; sum: name of the arrow from the first start to the last end"
    for a,d,t in V:
        A=(x+a[0]*u,y-a[1]*u);B=(A[0]+d[0]*u,A[1]-d[1]*u);F.arrow(*A,*B,stroke='blue',w=2.6);F.side(A,B,t,bold=True)
    if sum:a=V[0][0];e=V[-1];A=(x+a[0]*u,y-a[1]*u);B=(x+(e[0][0]+e[1][0])*u,y-(e[0][1]+e[1][1])*u);F.arrow(*A,*B,stroke='red',w=2.6);F.side(A,B,sum,-5,bold=True)
@kit('maths','F.protree([("red 3/5",[("red 2/4",[]),("blue 2/4",[])]),("blue 2/5",[("red 3/4",[]),("blue 1/4",[])])],ends=["6/20","6/20","6/20","2/20"])')
def protree(F,branches,x=30,y=20,h=200,w=330,ends=None):
    "probability tree from left to right: branches=[(words,[next branches])]; ends = words after the last ones"
    dep=lambda b:1+max([dep(c) for _,c in b],default=0) if b else 0
    lv=lambda b:sum(lv(c) or 1 for _,c in b);D=dep(branches);N=lv(branches);cw=w/(D+(.25 if ends else 0));k=[0]
    def go(b,X,Y,top,H):
        for t,c in b:
            n=lv(c) or 1;hh=H*n/(lv(b));y1=top+hh/2;F.line(X,Y,X+cw-54,y1);p=t.rsplit(' ',1);F.text(X+cw-32,y1,p[0]);M=mid((X,Y),(X+cw-54,y1),.55)
            if len(p)>1:F.text(M[0],M[1]+(-12 if y1<=Y else 12),p[1],color='blue')
            if c:go(c,X+cw-6,y1,top,hh)
            elif ends:F.text(X+cw+20,y1,'= '+ends[k[0]],anchor='start');k[0]+=1
            top+=hh
    go(branches,x,y+h/2,y,h)
# ==================================================================== charts
FILLS=['mblue','lred','mgreen','lgrey','mred','lblue','lgreen','mgrey']
def _nice(m):
    if m<=0:return 1
    e=10**math.floor(math.log10(m/5));q=m/5/e
    return (1 if q<=1 else 2 if q<=2 else 5 if q<=5 else 10)*e
def _frame(F,top,step,x,y,w,h,ylabel,xlabel):
    n=round(top/step);W=max(textwidth(num(i*step),F.size) for i in range(n+1));x0=x+W+10+(20 if ylabel else 0);w=w-(x0-x)
    for i in range(n+1):Y=y+h-h*i/n;F.line(x0,Y,x0+w,Y,stroke='mgrey',w=.8);F.segs.pop();F.text(x0-6,Y,num(i*step),anchor='end')
    if ylabel:F.text(x+7,y+h/2,ylabel,rot=90)
    if xlabel:F.text(x0+w/2,y+h+42,xlabel)
    return x0,w,lambda v:y+h-h*v/(n*step)
def _axis2(F,x0,y,w,h):F.polyline([(x0,y),(x0,y+h),(x0+w,y+h)])
@kit('charts','F.barchart({"Yam":12,"Rice":18,"Beans":7,"Garri":15},ylabel="Number of pupils",xlabel="Food")','F.barchart({"Ada":[6,8],"Musa":[5,9],"Bola":[7,4]},series=["Test 1","Test 2"],ylabel="Marks")')
def barchart(F,data,series=None,ylabel='',xlabel='',step=None,top=None,x=12,y=20,w=376,h=180,values=False,horizontal=False):
    "bar chart from 0. data={name:value} or {name:[values]} with series=[names of the groups]; values=True writes the numbers over the bars"
    K=list(data);V=[v if isinstance(v,(list,tuple)) else [v] for v in data.values()];m=max(map(max,V));step=step or _nice(m);top=top or math.ceil(m/step-1e-9)*step;x0,w,Y=_frame(F,top,step,x,y,w,h,ylabel,xlabel);n=len(K);s=w/n;g=len(V[0]);b=s*(.6 if g==1 else .74)/g
    for i,(k,v) in enumerate(zip(K,V)):
        for j,q in enumerate(v):
            X=x0+(i+.5)*s+(j-g/2)*b;F.rect(X,Y(q),b,y+h-Y(q),fill=FILLS[j] if g>1 else 'mblue',sw=1.6)
            if g>1 and j%2 and q:F.hatch([(X,Y(q)),(X+b,Y(q)),(X+b,y+h),(X,y+h)],gap=7,w=.8)
            if values:F.text(X+b/2,Y(q)-11,num(q))
        t=k
        if textwidth(k,F.size)>s-3 and ' ' in k:t=_wrap(k,s-3,F.size)
        F.text(x0+(i+.5)*s,y+h+16+(8 if '\n' in t else 0),t)
    _axis2(F,x0,y-6,w,h+6)
    if series:_legend(F,series,x0,y+h+(60 if xlabel else 42),hatch=True)
def _legend(F,names,x,y,hatch=False,fills=None):
    X=x
    for j,t in enumerate(names):
        W=26+textwidth(t,F.size)+14
        if X+W>396 and X>x:X=x;y+=22
        F.rect(X,y-7,18,14,fill=(fills or FILLS)[j%8],sw=1.4)
        if hatch and j%2:F.hatch([(X,y-7),(X+18,y-7),(X+18,y+7),(X,y+7)],gap=6,w=.8)
        F.text(X+24,y,t,anchor='start');X+=W
def _wrap(t,w,size=14):
    "breaks words into lines not wider than w"
    out=[]
    for p in str(t).split('\n'):
        l=''
        for q in p.split(' '):
            if l and textwidth(l+' '+q,size)>w:out.append(l);l=q
            else:l=(l+' '+q).strip()
        out.append(l)
    return '\n'.join(out)
@kit('charts','F.linegraph({"Mon":28,"Tue":31,"Wed":30,"Thu":33,"Fri":29},ylabel="Temperature (°C)",base=20,step=5)')
def linegraph(F,data,ylabel='',xlabel='',step=None,base=0,top=None,x=12,y=20,w=376,h=180):
    "line graph {name:value}; base = where the upright scale starts"
    V=list(data.values());step=step or _nice(max(V)-base);top=top or math.ceil((max(V)-base)/step)*step+base;n=len(V)
    A=F.axes((0,n-.6),(base,top),1,step,x=x+max(textwidth(num(top),F.size),20)+(34 if ylabel else 12),y=y,w=w-max(textwidth(num(top),F.size),20)-(48 if ylabel else 26),h=h,xlabel=xlabel or '   ',ylabel=ylabel or '   ',xnames=[''],grid='h')
    if base>0:F.polyline([(A.x,y+h-4),(A.x-5,y+h-7),(A.x+5,y+h-11),(A.x,y+h-14)],w=1.6)
    for i,k in enumerate(data):F.line(A.X(i+.2),y+h-3,A.X(i+.2),y+h+3);F.text(A.X(i+.2),y+h+16,k)
    A.join([(i+.2,v) for i,v in enumerate(V)]);return A
@kit('charts','F.piechart({"Food":120,"Rent":90,"School":60,"Transport":50,"Savings":40})')
def piechart(F,data,x=200,y=130,r=95,show='degrees',unit=''):
    "pie chart with true angles, starting at the top, clockwise. show: 'degrees', 'percent', 'value' or '' (names stand outside)"
    S=sum(data.values());a=90;L=[]
    for i,(k,v) in enumerate(data.items()):
        d=360*v/S;F.sector(x,y,r,a,a-d,fill=FILLS[i%8]) if d<359.9 else F.circle(x,y,r,fill=FILLS[0]);m=a-d/2
        q={'degrees':num(d,1)+'°','percent':num(100*v/S,1)+'%','value':num(v)+unit,'':''}[show]
        if d>=24:
            if q:F.text(*pol(x,y,r*.66,m),q,halo=False)
        elif q:k=k+' '+q
        c=cos(radians(m));X,Y=pol(x,y,r+11,m)
        if abs(c)<.25:F.text(X,Y-3*sin(radians(m)),k)
        else:F.text(X,Y,_wrap(k,F.w/2-r-20) if textwidth(k)>F.w/2-r-14 else k,anchor='start' if c>0 else 'end')
        a-=d
@kit('charts','F.histogram([10,20,30,40,50,60],[3,7,12,9,4],xlabel="Marks",polygon=True)','F.histogram([0,10,20,40,50],[4,9,12,5],xlabel="Age (years)",density=True)')
def histogram(F,edges,freq,xlabel='',ylabel=None,polygon=False,density=False,step=None,x=12,y=20,w=370,h=180):
    "histogram, bars touch; edges = class boundaries (one more than freq). polygon=True: frequency polygon. density=True: frequency density for unequal classes"
    D=[f/(b-a) if density else f for f,a,b in zip(freq,edges,edges[1:])];step=step or _nice(max(D));top=math.ceil(max(D)/step-1e-9)*step
    if len({round(b-a,6) for a,b in zip(edges,edges[1:])})>1 and not density:F.warn.append('unequal classes: use density=True')
    x0,w,Y=_frame(F,top,step,x,y,w,h,ylabel or ('Frequency density' if density else 'Frequency'),xlabel);c=edges[1]-edges[0];lo,hi=edges[0]-c*.75,edges[-1]+c*.75;X=lambda v:x0+(v-lo)/(hi-lo)*w
    for a,b,f in zip(edges,edges[1:],D):F.rect(X(a),Y(f),X(b)-X(a),y+h-Y(f),fill='lblue')
    for e in edges:F.line(X(e),y+h,X(e),y+h+5);F.text(X(e),y+h+17,num(e))
    _axis2(F,x0,y-6,w,h+6)
    if polygon:P=[(X(edges[0]-c/2),y+h)]+[(X((a+b)/2),Y(f)) for a,b,f in zip(edges,edges[1:],D)]+[(X(edges[-1]+c/2),y+h)];F.polyline(P,stroke='red',w=2.4);[F.dot(*p,3.5,'red') for p in P[1:-1]]
@kit('charts','F.ogive([10,20,30,40,50,60],[3,7,12,9,4],xlabel="Marks",median=True)')
def ogive(F,edges,freq,xlabel='',median=False,h=220):
    "cumulative frequency curve; median=True: broken lines for the median (and 'quartiles' for all three)"
    C=[0]
    for f in freq:C.append(C[-1]+f)
    st=_nice(C[-1]);A=F.axes((edges[0],edges[-1]),(0,math.ceil(C[-1]/st)*st),edges[1]-edges[0],st,h=h,xlabel=xlabel or 'Value',ylabel='Cumulative frequency');A.join(list(zip(edges,C)),curve=True)
    P=[A.p(a,b) for a,b in zip(edges,C)]
    for q in ([.5] if median is True else [.25,.5,.75] if median else []):
        Y=A.Y(q*C[-1]);d=re.findall(r'-?\d+\.?\d*(?:e-?\d+)?',_smooth(P));v=[float(z) for z in d];cur=(v[0],v[1]);X=None
        for i in range(2,len(v),6):
            for k in range(1,41):
                t=k/40;p=tuple((1-t)**3*cur[j]+3*t*(1-t)**2*v[i+j]+3*t*t*(1-t)*v[i+2+j]+t**3*v[i+4+j] for j in(0,1))
                if X is None and p[1]<=Y:X=p[0]
            cur=(v[i+4],v[i+5])
        F.line(A.x,Y,X,Y,stroke='red',dash=True,w=1.6);F.arrow(X,Y,X,A.y+A.h,stroke='red',dash=True,w=1.6,size=8)
    return A
@kit('charts','F.pictogram({"Bus":8,"Car":5,"Keke":6,"Walk":10},key=2,icon="ball",unit="pupils")')
def pictogram(F,data,key=1,icon='ball',unit='',x=20,y=15,row=34):
    "picture chart; one picture stands for key things, part of a picture for less. icon: any name of F.icon, or 'square'"
    W=max(textwidth(k,F.size) for k in data)+14;n=max(data.values())/key;g=min(34,(352-W)/max(n,1));L=x+W;H=len(data)*row;n=len(F.segs)
    for i,(k,v) in enumerate(data.items()):
        Y=y+(i+.5)*row;F.text(x+W-8,Y,k,anchor='end');q=v/key
        for j in range(int(q+1e-9)):_pic(F,icon,L+(j+.5)*g+4,Y,min(g,row)*.8)
        f=q-int(q+1e-9)
        if f>.01:X=L+(int(q)+.5)*g+4;r=min(g,row)*.4;(F.segment(X,Y,r,90,270,fill='mblue') if abs(f-.5)<.01 else F.sector(X,Y,r,90,90+360*f,fill='mblue')) if icon in('ball','square') else _halfpic(F,icon,X,Y,r,f)
        F.line(x,Y+row/2,x+370,Y+row/2,stroke='mgrey',w=1)
    F.rect(x,y,370,H);F.line(L,y,L,y+H);Y=y+H+22;_pic(F,icon,x+24,Y,24);F.text(x+42,Y,f'= {num(key)} {unit}',anchor='start');del F.segs[n:]
def _halfpic(F,icon,X,Y,r,f):
    "left part f of a small picture, closed by a line where it is cut"
    k=len(F.segs);_pic(F,icon,X,Y,2*r);c=X-r+2*r*f;q=[]
    for a,b,d,e in F.segs[k:]:
        if min(a,d)<=c<=max(a,d) and a!=d:q.append(b+(e-b)*(c-a)/(d-a))
    F.rect(c,Y-r-2,X+r+3-c,2*r+4,fill='white',stroke='none')
    if len(q)>1:F.line(c,min(q),c,max(q),w=1.2)
def _pic(F,n,x,y,s):
    if n=='square':F.rect(x-s/2,y-s/2,s,s,fill='mblue',sw=1.6)
    elif n=='ball':F.circle(x,y,s/2,fill='mblue',w=1.6)
    else:F.icon(n,x,y,s)
@kit('charts','F.table([["Mass (g)","0","50","100"],["Length (cm)","10","12","14"]])','F.table([["p","q","p AND q"],["T","T","T"],["T","F","F"],["F","T","F"],["F","F","F"]],w=240)','F.table([["Nouns","Verbs"],["farmer, market, happiness","buys, sells, is"],["goat","runs"]],align="start",widths=[2,1])')
def table(F,rows,x=None,y=10,w=370,widths=None,head=True,align='middle',size=None,firstcol=False,fills=None):
    "table with ruled lines; first row is the head; long words are broken into lines; widths = proportions; firstcol=True: first column as head too; fills={(row,col):colour}"
    size=size or F.size;n=max(map(len,rows));x=200-w/2 if x is None else x
    if not widths:widths=[max(textwidth(p,size,True) for r in rows if j<len(r) for p in str(r[j]).split('\n')[:1])+16 for j in range(n)];M=w/n;widths=[min(q,2.2*M) for q in widths] if sum(widths)>w else [q+(w-sum(widths))/n for q in widths]
    S=sum(widths);cw=[w*q/S for q in widths];Y=y
    for i,r in enumerate(rows):
        T=[_wrap(c,cw[j]-10,size*1.05) for j,c in enumerate(r)];h=max(t.count('\n')+1 for t in T)*size*1.2+12;X=x
        for j in range(n):
            hd=(head and i==0) or(firstcol and j==0);f=(fills or {}).get((i,j)) or ('lblue' if hd else 'none');F.rect(X,Y,cw[j],h,fill=f,sw=1.5)
            if j<len(T):
                a='middle' if hd else align
                if max(textwidth(q,size,hd) for q in T[j].split('\n'))>cw[j]-3:F.warn.append(f'table: "{r[j]}" too wide')
                F.text(X+(cw[j]/2 if a=='middle' else 7),Y+h/2,T[j],size=size,bold=hd,anchor=a,halo=False)
            X+=cw[j]
        Y+=h
    return Y
@kit('charts','F.tally({"Football":12,"Volleyball":5,"Running":8,"Chess":3},"Game")')
def tally(F,data,head='Item',x=40,y=10,w=320,row=32):
    "tally table: five as a gate"
    a,b,c=w*.36,w*.38,w*.26
    for i,(k,v) in enumerate([(head,'Frequency')]+list(data.items())):
        Y=y+i*row;X=x
        for q in(a,b,c):F.rect(X,Y,q,row,sw=1.5,fill='lblue' if i==0 else 'none');X+=q
        F.text(x+8,Y+row/2,k,anchor='start',bold=i==0,halo=False)
        if i==0:F.text(x+a+b/2,Y+row/2,'Tally',bold=True,halo=False);F.text(x+a+b+c/2,Y+row/2,v,bold=True,halo=False)
        else:
            F.text(x+a+b+c/2,Y+row/2,str(v),halo=False);X=x+a+10
            for j in range(v):
                if j%5==4:F.line(X-31,Y+row-8,X-4,Y+8);X+=6
                else:F.line(X,Y+8,X,Y+row-8);X+=7
@kit('charts','F.scatter([(1,4),(2,5),(3,9),(4,11),(5,12),(6,16)],(0,7),(0,20),1,5,xlabel="Hours of study",ylabel="Score",bestfit=True)')
def scatter(F,P,xr,yr,xstep=1,ystep=1,xlabel='',ylabel='',bestfit=False,h=200):
    "scatter diagram; bestfit: line through the mean by least squares"
    A=F.axes(xr,yr,xstep,ystep,h=h,xlabel=xlabel,ylabel=ylabel);[A.point(*p) for p in P]
    if bestfit:n=len(P);mx=sum(p[0] for p in P)/n;my=sum(p[1] for p in P)/n;b=sum((p[0]-mx)*(p[1]-my) for p in P)/sum((p[0]-mx)**2 for p in P);A.plot(lambda q:my+b*(q-mx))
    return A
# ==================================================================== boxes and arrows
def _box(F,x,y,w,h,t,kind='box',fill='white',size=None,bold=False,over=''):
    k=kind
    if k=='oval':F.rect(x-w/2,y-h/2,w,h,r=h/2,fill=fill)
    elif k=='diamond':F.polygon([(x-w/2,y),(x,y-h/2),(x+w/2,y),(x,y+h/2)],fill=fill)
    elif k=='io':d=min(12,h*.3);F.polygon([(x-w/2+d,y-h/2),(x+w/2+d,y-h/2),(x+w/2-d,y+h/2),(x-w/2-d,y+h/2)],fill=fill)
    elif k!='none':F.rect(x-w/2,y-h/2,w,h,r=6 if k=='round' else 0,fill=fill)
    F.text(x,y,t,size=size,bold=bold,halo=False)
def _bsize(t,w,size,kind='box'):
    f=.62 if kind=='diamond' else 1;t=_wrap(t,w*f-12,size);n=t.count('\n')+1;W=max(textwidth(l,size) for l in t.split('\n'));return t,W,(n*size*1.2+(14 if kind!='diamond' else 34))
def _edge(w,h,dx,dy,kind='box'):
    "distance from the middle of a box to its edge in direction dx,dy (unit)"
    if kind=='diamond':return 1/(abs(dx)/(w/2)+abs(dy)/(h/2))
    return min(w/2/abs(dx) if abs(dx)>1e-9 else 1e9,h/2/abs(dy) if abs(dy)>1e-9 else 1e9)
@kit('diagrams','F.tree(("Living things",[("Plants",["Flowering","Non-flowering"]),("Animals",["Vertebrates","Invertebrates"])]))','F.tree(("Principal",[("Vice Principal (Academic)",["Heads of department","Teachers"]),("Vice Principal (Admin)",["Bursar","Clerks"])]),fill="lgreen")','F.tree(("24",["2",("12",["2",("6",["2","3"])])]),boxes=False,elbow=False,w=230)')
def tree(F,node,x=200,y=10,w=384,boxes=True,elbow=True,fill='lblue',size=None,vgap=26,gap=8):
    "tree from the top: classification, organisation chart, family tree, factor tree. node = 'words' or ('words',[nodes])"
    size=size or F.size;nm=lambda n:n if isinstance(n,str) else n[0];ch=lambda n:[] if isinstance(n,str) else n[1]
    lv=lambda n:sum(map(lv,ch(n))) or 1;N=lv(node);cw=w/N;dep=[];
    need=lambda n:max(max(textwidth(q,size) for q in nm(n).replace('\n',' ').split(' '))+14,sum(map(need,ch(n)))+gap*(len(ch(n))-1 if ch(n) else 0))
    def lay(n,X,W,d):
        c=ch(n);bw=min(W-gap,170);t,q,h=_bsize(nm(n),bw,size)
        if q+10>W+1:F.warn.append(f'tree: "{nm(n)}" too wide, use fewer branches, shorter words or listtree')
        while len(dep)<=d:dep.append(0)
        dep[d]=max(dep[d],h);tot=sum(map(need,c)) or 1;k=[];q0=X-W/2;ex=max(0,W-tot);z=sum(map(lv,c)) or 1
        for m in c:v=need(m)+ex*lv(m)/z if ex or tot<=W else W*need(m)/tot;k.append(lay(m,q0+v/2,v,d+1));q0+=v
        return dict(t=t,x=X,w=min(q+16,max(W-4,20)) if boxes else q+4,h=h,k=k,d=d)
    r=lay(node,x,w,0);Y=[y]
    for h in dep:Y.append(Y[-1]+h+vgap)
    def draw(n):
        H=dep[n['d']];cy=Y[n['d']]+H/2;b=cy+(H/2 if boxes else size*.7)
        if n['k']:
            if elbow:
                m=b+vgap*.5
                if boxes:F.line(n['x'],b,n['x'],m)
                X=[c['x'] for c in n['k']]+[n['x']];F.line(min(X),m,max(X),m)
                for c in n['k']:F.line(c['x'],m,c['x'],Y[n['d']+1]+(0 if boxes else H/2-size*.8))
            else:
                for c in n['k']:F.line(n['x'],b,c['x'],Y[n['d']+1]+(0 if boxes else dep[n['d']+1]/2-size*.75))
        F.rect(n['x']-n['w']/2,Y[n['d']],n['w'],H,r=4,fill=fill if n['d']%2==0 else 'white') if boxes else 0;F.text(n['x'],cy,n['t'],size=size,bold=n['d']==0,halo=False)
        for c in n['k']:draw(c)
    draw(r);return Y[-1]
@kit('diagrams','F.listtree(("Kinds of nouns",[("Common",["boy, market"]),("Proper",["Kano, Amina"]),("Abstract",["joy, honesty"]),("Collective",["a team, a herd"])]))')
def listtree(F,node,x=20,y=10,size=None,row=27,fill='lblue'):
    "tree from left to right, one line per item: room for many branches and long words"
    size=size or F.size;nm=lambda n:n if isinstance(n,str) else n[0];ch=lambda n:[] if isinstance(n,str) else n[1];Y=[y+row/2]
    def go(n,X,d):
        t=_wrap(nm(n),380-X-20,size);k=t.count('\n');Y0=Y[0]+k*size*.6;W=max(textwidth(l,size,d==0) for l in t.split('\n'));h=(k+1)*size*1.2+6
        if d<2:F.rect(X,Y0-h/2,W+14,h,r=4,fill=fill if d==0 else 'white',sw=1.6)
        F.text(X+7 if d<2 else X+3,Y0,t,anchor='start',bold=d==0,size=size,halo=False);Y[0]+=row+k*size*1.2;last=None
        for c in ch(n):
            y1=go(c,X+38,d+1);F.line(X+16,y1,X+38,y1,w=1.6);last=y1
        if last:F.line(X+16,Y0+h/2,X+16,last,w=1.6)
        return Y0
    go(node,x,0)
@kit('diagrams','F.flow(["Collect refuse","Sort it","Reuse and recycle","Bury the rest"])','F.flow(["Farm","Factory","Shop","Home"],across=True)')
def flow(F,items,across=False,x=200,y=10,w=220,fill='lblue',labels=None):
    "simple chain of boxes with arrows, down or across (short words). labels: words beside the arrows"
    n=len(items);s=F.size
    if across:
        g=24 if not labels else 24+max(textwidth(l) for l in labels);bw=(384-(n-1)*g)/n;B=[_bsize(t,bw,s) for t in items];h=max(b[2] for b in B)
        for i,b in enumerate(B):
            X=8+bw/2+i*(bw+g)
            if b[1]>bw-4:F.warn.append(f'flow: "{items[i]}" too wide across')
            _box(F,X,y+h/2,bw,h,b[0],'round',fill)
            if i<n-1:
                F.arrow(X+bw/2+2,y+h/2,X+bw/2+g-1,y+h/2)
                if labels:F.text(X+bw/2+g/2,y+h/2-12,labels[i])
        return
    Y=y
    for i,t in enumerate(items):
        t,_,h=_bsize(t,w,s);_box(F,x,Y+h/2,w,h,t,'round',fill);Y+=h
        if i<n-1:
            F.arrow(x,Y+1,x,Y+25)
            if labels:F.text(x+10,Y+12,labels[i],anchor='start')
            Y+=26
@kit('diagrams','F.flowchart({"s":("oval","Start",0,0),"a":("io","Read mark",0,1),"d":("diamond","mark ≥ 50?",0,2),"p":("box","Print Pass",0,3),"f":("box","Print Fail",1,2),"e":("oval","Stop",0,4)},["s a","a d","d p Yes","d f No","p e","f e"])')
def flowchart(F,nodes,edges,cw=150,x=130,y=15,vgap=26,fill='white'):
    """flow chart on a grid. nodes={id:(kind,words,column,row)}, kind: oval (start, stop), io (slanted), box, diamond (question). edges: 'from to words'.
    Arrows go straight, or with one bend when the boxes are not in line (loop back up: 'from to words left' runs round the left, 'right' round the right)"""
    R={};s=F.size
    for i,(k,t,c,r) in nodes.items():
        W={'diamond':150,'oval':90}.get(k,125);t,w,h=_bsize(t,W,s,k);W=W if k in('diamond','oval') else max(100,w+16);R[i]=[k,t,c,r,W,max(h,30 if k!='diamond' else 56)]
    H={}
    for v in R.values():H[v[3]]=max(H.get(v[3],0),v[5])
    Y={};q=y
    for r in range(max(H)+1):h=H.get(r,0);Y[r]=q+h/2;q+=h+vgap
    P={i:(x+v[2]*cw,Y[v[3]],v[4],v[5],v[0]) for i,v in R.items()}
    for i,v in R.items():_box(F,P[i][0],P[i][1],v[4],v[5],v[1],v[0],fill)
    for e in edges:
        a,b,*t=e.split(' ');way=t.pop() if t and t[-1] in('left','right') else '';t=' '.join(t);A,B=P[a],P[b]
        if way:
            g=-1 if way=='left' else 1;X=min(p[0]-p[2]/2 for p in P.values())-22 if g<0 else max(p[0]+p[2]/2 for p in P.values())+22
            F.polyline([(A[0]+g*A[2]/2,A[1]),(X,A[1]),(X,B[1]),(B[0]+g*B[2]/2+g*8,B[1])]);F.head(B[0]+g*B[2]/2,B[1],180 if g>0 else 0);F.text(A[0]+g*(A[2]/2+12),A[1]-12,t) if t else 0
        elif abs(A[0]-B[0])<1:g=1 if B[1]>A[1] else -1;F.arrow(A[0],A[1]+g*A[3]/2,B[0],B[1]-g*B[3]/2);F.text(A[0]+8,A[1]+g*(A[3]/2+vgap*.42),t,anchor='start') if t else 0
        elif abs(A[1]-B[1])<1:g=1 if B[0]>A[0] else -1;d=5 if B[4]=='io' else 0;F.arrow(A[0]+g*A[2]/2,A[1],B[0]-g*(B[2]/2-d),B[1]);F.text((A[0]+g*A[2]/2+B[0]-g*B[2]/2)/2,A[1]-12,t) if t else 0
        else:
            g=1 if B[1]>A[1] else -1;gx=1 if B[0]>A[0] else -1
            if A[4]=='diamond':F.polyline([(A[0]+gx*A[2]/2,A[1]),(B[0],A[1]),(B[0],B[1]-g*(B[3]/2+7))]);F.head(B[0],B[1]-g*B[3]/2,-90*g);F.text(A[0]+gx*(A[2]/2+14),A[1]-12,t) if t else 0
            else:F.polyline([(A[0],A[1]+g*A[3]/2),(A[0],B[1]),(B[0]-gx*(B[2]/2+7),B[1])]);F.head(B[0]-gx*B[2]/2,B[1],0 if gx>0 else 180)
@kit('diagrams','F.cycle(["Egg","Larva","Pupa","Adult"],title="Life of a\\nmosquito")','F.cycle(["Evaporation","Condensation","Rain","Rivers and sea"],arrows=["heat","cooling","",""])')
def cycle(F,items,x=200,y=None,r=None,title='',arrows=None,fill='lblue'):
    "steps in a ring, clockwise from the top; title in the middle; arrows: words at the arrows"
    n=len(items);s=F.size;B=[_bsize(t,118,s) for t in items];w=max(b[1] for b in B)+18;h=max(b[2] for b in B);rx=min(196-w/2,150);ry=max(74,h*n/4.6+28) if r is None else r;rx=r or rx;y=ry+h/2+10 if y is None else y;pt=lambda a:(x+rx*cos(radians(a)),y-ry*sin(radians(a)))
    ins=lambda p,q:abs(p[0]-q[0])<w/2+5 and abs(p[1]-q[1])<h/2+5
    for i in range(n):
        a=90-i*360/n;b=a-360/n;P,Q=pt(a),pt(b);A=[a+(b-a)*k/60 for k in range(61)];A=[q for q in A if not ins(pt(q),P) and not ins(pt(q),Q)]
        if len(A)<4:F.warn.append('cycle: too many or too long items');continue
        L=[pt(q) for q in A[::max(1,len(A)//6)]]+[pt(A[-1])]
        if len(L)>1 and dist(L[-1],L[-2])<4:L.pop(-2)
        F.curvearrow(L)
        if arrows and arrows[i]:m=(a+b)/2;M=pt(m);F.text(M[0]+12*(1 if cos(radians(m))>0 else -1),M[1]-10*(1 if sin(radians(m))>0 else -1),arrows[i],anchor='start' if cos(radians(m))>0 else 'end',color='red')
    for i,b in enumerate(B):_box(F,*pt(90-i*360/n),w,h,b[0],'round',fill)
    if title:F.text(x,y,title,bold=True)
@kit('diagrams','F.chain(["maize","hen","hawk"],icons=["maize","hen","hawk"])','F.chain(["Producer","Herbivore","Carnivore","Decomposer"])')
def chain(F,items,icons=None,y=60,x0=8,x1=392):
    "food chain: names (with small pictures if icons are given) joined by arrows, which show where the food goes"
    n=len(items);W=[max(textwidth(t,F.size,not icons),58 if icons else 0) for t in items];g=min(90,(x1-x0-sum(W))/max(n-1,1));X=(x0+x1-sum(W)-g*(n-1))/2
    if g<20:F.warn.append('chain: too long, use fewer or shorter words')
    for i,t in enumerate(items):
        c=X+W[i]/2;X+=W[i]
        if icons and icons[i]:F.icon(icons[i],c,y,62)
        F.text(c,y+(48 if icons else 0),t,bold=not icons)
        if i<n-1:F.arrow(X+4,y,X+g-4,y);X+=g
@kit('diagrams','F.web({"grass":(100,220),"maize":(290,220),"goat":(50,150),"grasshopper":(170,150),"rat":(300,150),"lizard":(170,85),"snake":(310,75),"hawk":(200,20)},["grass goat","grass grasshopper","maize grasshopper","maize rat","grasshopper lizard","lizard snake","rat snake","lizard hawk","snake hawk","rat hawk"])')
def web(F,nodes,edges,box=False,fill='lgreen',size=None):
    "food web or network: nodes={name:(x,y)}, edges=['from to'] (or tuples when names have spaces: ('a','b','words')). An arrow points to the eater"
    size=size or F.size;S={k:(textwidth(k.split('\n')[0] if '\n' not in k else max(k.split('\n'),key=len),size)+14,size*1.2*(k.count('\n')+1)+8) for k in nodes}
    for e in edges:
        a,b,*t=e.split(' ') if isinstance(e,str) else e;P,Q=nodes[a],nodes[b];L=dist(P,Q);u=((Q[0]-P[0])/L,(Q[1]-P[1])/L);p=_edge(*S[a],*u)+2;q=_edge(*S[b],*u)+2
        A,B=(P[0]+u[0]*p,P[1]+u[1]*p),(Q[0]-u[0]*q,Q[1]-u[1]*q);F.arrow(*A,*B,w=1.7)
        if t:F.text(*mid(A,B),' '.join(t))
    for k,p in nodes.items():F.rect(p[0]-S[k][0]/2,p[1]-S[k][1]/2,*S[k],r=8,fill=fill,sw=1.5 if box else 1.2);F.text(*p,k,size=size,halo=False)
@kit('diagrams','F.mindmap("Uses of water",["drinking","cooking","washing","farming","fishing","transport"])')
def mindmap(F,centre,items,x=200,y=120,rx=140,ry=92,fill='lblue'):
    "one idea in the middle, others round it"
    n=len(items);s=F.size;t,w,h=_bsize(centre,120,s*1.05);B=[_bsize(q,112,s) for q in items]
    P=[(x+rx*cos(radians(90-(i+(.5 if n%2==0 else 0))*360/n)),y-ry*sin(radians(90-(i+(.5 if n%2==0 else 0))*360/n))) for i in range(n)]
    for p in P:F.line(x,y,*p)
    F.rect(x-w/2-12,y-h/2-3,w+24,h+6,r=20,fill=fill);F.text(x,y,t,bold=True,halo=False,size=s*1.0)
    for p,b in zip(P,B):F.rect(p[0]-b[1]/2-8,p[1]-b[2]/2,b[1]+16,b[2],r=8,fill='white',sw=1.6);F.text(*p,b[0],halo=False)
@kit('diagrams','F.timeline([(1914,"North and South joined"),(1960,"Independence"),(1963,"Republic"),(1999,"Civilian rule again")])')
def timeline(F,events,x=20,y=None,w=360,true_scale=True):
    "time line; events=[(year or words, words)]; years stand in true distance; words above and below in turn"
    num_=all(isinstance(e[0],(int,float)) for e in events) and true_scale;a,b=(events[0][0],events[-1][0]) if num_ else (0,len(events)-1);n=len(events);m=28;X=[x+m+(w-2*m)*(((e[0] if num_ else i)-a)/((b-a) or 1)) for i,e in enumerate(events)];y=100 if y is None else y
    F.arrow(x-4,y,x+w+8,y,w=2.6);T=[None,None]
    for i,(e,X_) in enumerate(zip(events,X)):
        u=-1 if i%2==0 else 1;nb=[q for j,q in enumerate(X) if j%2==i%2 and j!=i];rm=min([abs(q-X_) for q in nb]+[150]);t=_wrap(e[1],max(rm-8,56),F.size);k=t.count('\n')+1;W=max(textwidth(l) for l in t.split('\n'));c=min(max(X_,4+W/2),396-W/2)
        F.dot(X_,y,5,'red');F.line(X_,y,X_,y+u*14);F.text(X_,y+u*24,str(e[0]),bold=True,color='red');F.text(c,y+u*(34+k*F.size*.6),t)
@kit('diagrams','F.page_layout([("tr","12 Market Road,\\nIbadan.\\n4th May, 2026"),("l","Dear Amina,"),("c","TITLE (formal letters only)"),("lines",5),("br","Your friend,\\nTunde")])')
def page_layout(F,parts,x=60,y=10,w=280,fill='white'):
    "layout of a letter, notice, essay: parts=[(place,words)], place: l left, c centre, tr/br/r right half; ('lines',n) = n lines of writing"
    n=len(F.items);F.items.append('');Y=y+20;s=F.size
    for p,t in parts:
        if p=='lines':
            for i in range(t):F.line(x+(38 if i==0 else 16),Y+4,x+w-(16 if i<t-1 else 90),Y+4,stroke='mgrey',w=3);Y+=17
            Y+=6;continue
        k=t.count('\n')+1;H=k*s*1.2
        if p=='l':F.text(x+16,Y+H/2-6,t,anchor='start')
        elif p=='c':F.text(x+w/2,Y+H/2-6,t,bold=True)
        else:F.text(x+w*.5,Y+H/2-6,t,anchor='start')
        Y+=H+10
    F.rect(x,y,w,Y-y,fill=fill);F.items[n]=F.items.pop()
# ==================================================================== economics and accounts
@kit('economics','F.market()','F.market(shift="D")','F.market(show="D")','F.market(show="S",shift="S")')
def market(F,show='DS',shift='',words=True,x=70,y=20,w=260,h=210):
    "demand and supply: show 'D', 'S' or 'DS' (with equilibrium); shift 'D' or 'S' (add '-' for a shift to the left: 'D-') draws the second curve"
    F.arrow(x,y+h,x+w+20,y+h);F.arrow(x,y+h,x,y-12);F.text(x-10,y-4,'Price',anchor='end');F.text(x+w+22,y+h+14,'Quantity',anchor='end');F.text(x-9,y+h+12,'0')
    D=lambda o:((x+30+o,y+25),(x+185+o,y+185));S=lambda o:((x+30+o,y+185),(x+185+o,y+25));E=[];g=-1 if '-' in shift else 1;sh=shift[:1]
    def dr(P,n,c):F.seg(*P,stroke=c,w=2.6);e=max(P);F.text(e[0]+7,e[1]+(6 if n[0]=='D' else -4),n,anchor='start',color=c,bold=True)
    c1=D(0),S(0);b0=20 if g<0 else 0;D0,S0=D(b0),S(b0);two=len(show)>1
    if 'D' in show:dr(D0,'D' if sh!='D' else 'D₁','blue')
    if 'S' in show:dr(S0,'S' if sh!='S' else 'S₁','red')
    if two:E.append((meet(*D0,*S0),'E' if not sh else 'E₁','₁' if sh else 'ₑ'))
    if sh=='D':N=D(b0+48*g);dr(N,'D₂','blue')
    if sh=='S':N=S(b0+48*g);dr(N,'S₂','red')
    if sh:
        O=D0 if sh=='D' else S0
        for t in((.3,.8) if two else (.25,.75)):A,B=mid(*O,t),mid(*N,t);F.arrow(A[0]+6*g,A[1],B[0]-5*g,B[1],size=9,w=1.8)
        if two:E.append((meet(*N,*(S0 if sh=='D' else D0)),'E₂','₂'))
    for (a,b),n,k in E:
        F.line(a,b,x,b,dash='5 4',w=1.4);F.line(a,b,a,y+h,dash='5 4',w=1.4);F.dot(a,b,4.5);F.text(a+9,b,n,bold=True,anchor='start');F.text(x-8,b,'P'+k,anchor='end');F.text(a,y+h+14,'Q'+k)
@kit('economics','F.ppc("Yams","Cloth",points=True)')
def ppc(F,xname,yname,points=True,x=70,y=25,r=190):
    "production possibility curve; points: A and B on it, C inside (waste), D outside (cannot be reached)"
    F.arrow(x,y+r,x+r+60,y+r);F.arrow(x,y+r,x,y-14);F.text(x+r/2,y+r+18,xname);F.text(x-16,y+r/2,yname,rot=90);F.arc(x,y+r,r,0,90,stroke='blue',w=2.8)
    if points:
        for a,k,n in((62,1,'A'),(28,1,'B'),(45,.6,'C'),(48,1.25,'D')):p=pol(x,y+r,r*k,a);F.dot(*p,4.5,'red');F.text(p[0]+13,p[1]-9,n,bold=True)
@kit('economics','F.taccount("Cash account",[("Capital","50,000"),("Sales","20,000")],[("Rent","15,000"),("Purchases","30,000"),("Balance c/d","25,000")],total="70,000")')
def taccount(F,name,dr,cr,total='',x=8,y=14,w=384,row=24,cur='₦'):
    "T account: dr and cr = lists of (words, amount); total closes both sides with double line"
    n=max(len(dr),len(cr));m=x+w/2;t=y+22;F.text(x+w/2,y,name,bold=True);F.text(x+2,y,'Dr',anchor='start',bold=True);F.text(x+w-2,y,'Cr',anchor='end',bold=True);H=(n+1+(1 if total else 0))*row+6;F.line(x,t,x+w,t,w=2.6);F.line(m,t,m,t+H,w=2.6)
    for L,a,b in((dr,x,m),(cr,m,x+w)):
        F.text(b-8,t+row/2+2,cur,anchor='end');z=0
        for i,(q,v) in enumerate(L):
            Y=t+(i+1.5)*row+2;F.text(a+6,Y,q,anchor='start');F.text(b-8,Y,v,anchor='end')
            if textwidth(q)+textwidth(str(v))>w/2-20:F.warn.append(f'T account: "{q}" too long')
        if total:Y=t+(n+1.5)*row+4;F.text(b-8,Y,total,anchor='end',bold=True);X=b-14-textwidth(total,F.size,True);F.line(X,Y-row/2,b-4,Y-row/2,w=1.5);F.line(X,Y+row/2-3,b-4,Y+row/2-3,w=1.5);F.line(X,Y+row/2,b-4,Y+row/2,w=1.5)
# ==================================================================== physics
_HALF=dict(cell=5,cells=16,battery=20,bulb=13,resistor=22,rheostat=22,variable=22,switch=16,closed=16,ammeter=13,voltmeter=13,galvanometer=13,capacitor=5,coil=24,diode=11,led=11,fuse=20,motor=13,buzzer=12,ac=13,thermistor=22,ldr=22,wire=0,terminals=14)
@kit('electricity','F.component("cell",(20,30),(110,30),"cell")\nF.component("battery",(150,30),(250,30),"battery")\nF.component("switch",(290,30),(380,30),"switch")\nF.component("bulb",(20,100),(110,100),"lamp")\nF.component("resistor",(150,100),(250,100),"resistor")\nF.component("rheostat",(290,100),(380,100),"rheostat")\nF.component("ammeter",(20,170),(110,170),"ammeter")\nF.component("voltmeter",(150,170),(250,170),"voltmeter")\nF.component("fuse",(290,170),(380,170),"fuse")\nF.component("capacitor",(20,240),(110,240),"capacitor")\nF.component("coil",(150,240),(250,240),"coil")\nF.component("diode",(290,240),(380,240),"diode")\nF.component("motor",(20,310),(110,310),"motor")\nF.component("ac",(150,310),(250,310),"a.c. supply")\nF.component("led",(290,310),(380,310),"LED")')
def component(F,kind,P,Q,label='',side=1):
    """circuit symbol in the middle of the wire from P to Q, words on its right-hand side (side=-1: left): cell cells(exactly two) battery(broken line: several cells) bulb resistor rheostat variable switch(open) closed ammeter voltmeter galvanometer
    capacitor coil diode led fuse motor buzzer ac thermistor ldr terminals wire. Cell: long line (+) towards Q"""
    if kind not in _HALF:raise ValueError('component: '+' '.join(_HALF))
    L=dist(P,Q);h=_HALF[kind];M=mid(P,Q);a=direction(P,Q)
    if kind=='wire':F.seg(P,Q);return
    F.seg(P,pol(*M,h,a+180));F.seg(pol(*M,h,a),Q);R=lambda:F.rect(-22,-8,44,16,fill='white');up=0
    with F.at(*M,1,a):
        if kind=='cell':F.line(5,-16,5,16);F.line(-5,-8,-5,8,w=5);up=16
        elif kind=='cells':
            for x in(-16,6):F.line(x,-8,x,8,w=5);F.line(x+9,-16,x+9,16)
            F.line(-7,0,6,0);up=16
        elif kind=='battery':
            for x in(-20,10):F.line(x,-8,x,8,w=5);F.line(x+10,-16,x+10,16)
            F.line(-10,0,10,0,dash='4 4');up=16
        elif kind=='bulb':F.circle(0,0,13,fill='white');F.line(-9.2,-9.2,9.2,9.2);F.line(-9.2,9.2,9.2,-9.2);up=13
        elif kind in('resistor','rheostat','variable','thermistor','ldr'):
            R();up=9
            if kind in('rheostat','variable'):F.arrow(-15,17,15,-19,w=1.6);up=18
            if kind=='thermistor':F.polyline([(-22,16),(-12,16),(14,-16)],w=1.6);up=16
            if kind=='ldr':F.circle(0,0,26);F.arrow(-34,-34,-20,-20,w=1.6,size=8);F.arrow(-24,-42,-10,-28,w=1.6,size=8);up=28
        elif kind=='fuse':F.rect(-20,-7,40,14,fill='white');F.line(-20,0,20,0);up=8
        elif kind in('switch','closed'):F.line(-14,0,*( (13,-14) if kind=='switch' else (14,0)));F.circle(-15,0,2.8,fill='white');F.circle(15,0,2.8,fill='white');up=14 if kind=='switch' else 5
        elif kind in('ammeter','voltmeter','galvanometer','motor'):F.circle(0,0,13,fill='white');up=13
        elif kind=='ac':F.circle(0,0,13,fill='white');F.path('M-8 0 C-5 -9 -2 -9 0 0 C2 9 5 9 8 0');up=13
        elif kind=='capacitor':F.line(-5,-14,-5,14);F.line(5,-14,5,14);up=14
        elif kind=='coil':
            for i in range(4):F.arc(-18+12*i,0,6,180,0)
            up=7
        elif kind in('diode','led'):
            F.polygon([(-10,-11),(-10,11),(10,0)],fill='white');F.line(10,-11,10,11);F.line(-11,0,11,0);up=12
            if kind=='led':F.arrow(-2,-14,8,-26,w=1.5,size=7);F.arrow(7,-13,17,-25,w=1.5,size=7);up=25
        elif kind=='buzzer':F.path('M-12 8 L12 8 '+_arcd(0,8,12,14,0,180,'L')+' Z',fill='white');up=8
        elif kind=='terminals':F.circle(-12,0,3,fill='white');F.circle(12,0,3,fill='white');up=4
    l=dict(ammeter='A',voltmeter='V',galvanometer='G',motor='M').get(kind)
    if l:F.text(*M,l,bold=True,halo=False)
    if label:
        nx,ny=sin(radians(a))*side,cos(radians(a))*side;g=(up if side<0 or kind in('cell','cells','battery','bulb','capacitor','ammeter','voltmeter','motor','ac','galvanometer','rheostat','variable') else 9)+5
        x,y=M[0]+nx*g,M[1]+ny*g
        if abs(nx)>.7:F.text(x,y,label,anchor='start' if nx>0 else 'end')
        else:F.text(x,y+ny*F.size*.55*(1+label.count('\n')),label)
@kit('electricity','F.circuit(left=[("battery","6 V")],top=[("switch","S"),("ammeter","")],right=[("bulb","L₁")],bottom=[("resistor","R = 4 Ω")])','F.circuit(left=[("cell","1.5 V")],top=[("closed","")],rungs=[[("resistor","2 Ω")],[("resistor","3 Ω")]])','F.circuit(top=[("battery","")],bottom=[("resistor","R"),("ammeter","")],volt=("bottom",0))')
def circuit(F,left=(),top=(),right=(),bottom=(),rungs=(),volt=None,x=90,y=50,w=220,h=140,arrow=False):
    """closed circuit as a rectangle; every side is a list of (component, words), left to right or top to bottom. rungs: branches in parallel between the upper and lower wire, each a list.
    volt=(side,number): voltmeter across that component. arrow=True: conventional current"""
    n=len(rungs);X=x+w;A,B,C,D=(x,y),(X,y),(X,y+h),(x,y+h);n and right and F.warn.append('circuit: give right or rungs')
    def run(P,Q,L,sd):
        L=list(L) or [('wire','')];k=len(L)
        for i,c in enumerate(L):
            c=(c,'') if isinstance(c,str) else c;F.component(c[0],mid(P,Q,i/k),mid(P,Q,(i+1)/k),c[1],sd)
        return k
    # cells: plus towards the top / right
    s0=.5 if n>1 and (top or bottom) else 1/max(n,1);K=(x+w*s0,y),(x+w*s0,y+h)
    if n>1:run(A,K[0],top,-1);run(D,K[1],bottom,1);F.seg(K[0],B);F.seg(K[1],C)
    else:run(A,B,top,-1);run(D,C,bottom,1)
    run(D,A,left[::-1],-1)
    if n:
        for i,r in enumerate(rungs):
            q=x+w*(s0+(1-s0)*i/max(n-1,1));run((q,y),(q,y+h),r,-1)
            if i<n-1:F.dot(q,y,4);F.dot(q,y+h,4)
    else:run(B,C,right,-1)
    if volt:
        s,i=volt;P,Q,L,g=dict(top=(A,K[0] if n>1 else B,top,-1),bottom=(D,K[1] if n>1 else C,bottom,1))[s];k=len(L);a,b=mid(P,Q,(i+.12)/k),mid(P,Q,(i+.88)/k);d=52*g;F.dot(*a,4);F.dot(*b,4);F.seg(a,(a[0],a[1]+d));F.seg(b,(b[0],b[1]+d));F.component('voltmeter',(a[0],a[1]+d),(b[0],b[1]+d))
    if arrow:F.head(x,y+h*.13,90,12,'red')
@kit('electricity','F.gate("AND",x=62,y=40)\nF.gate("OR",x=200,y=40)\nF.gate("NOT",x=338,y=40)\nF.gate("NAND",x=62,y=130)\nF.gate("NOR",x=200,y=130)\nF.gate("XOR",x=338,y=130)','p=F.gate("AND",x=140,y=50,out="")\nq=F.gate("NOT",x=140,y=120,ins=("C",),out="")\nr=F.gate("OR",x=290,y=85,ins=("",""),name=False)\nF.wire(p[-1],r[0])\nF.wire(q[-1],r[1])')
def gate(F,kind,x=200,y=60,ins=('A','B'),out='Q',name=True):
    "logic gate AND OR NOT NAND NOR XOR XNOR; gives back the ends of its wires [in, in, out] for F.wire(P,Q)"
    k=kind;b=k in('NOT','NAND','NOR','XNOR');one=k=='NOT';w=22;e=w+(7 if b else 0)
    with F.at(x,y):
        ys=(0,) if one else(-9,9);d=0 if k in('AND','NAND','NOT') else 5
        for q in ys:F.line(-w-20,q,-w+d,q)
        F.line(e,0,w+24,0)
        if k in('AND','NAND'):F.path(f'M{-w} -20 L2 -20 '+_arcd(2,0,20,20,90,-90,'L')+f' L{-w} 20 Z',fill='white')
        elif one:F.polygon([(-w,-18),(-w,18),(w,0)],fill='white')
        else:
            F.path(f'M{-w} -20 Q8 -20 {w} 0 Q8 20 {-w} 20 Q{-w+13} 0 {-w} -20 Z',fill='white')
            if k[0]=='X':F.path(f'M{-w-7} -20 Q{-w+6} 0 {-w-7} 20')
        if b:F.circle(w+3.5,0,3.5,fill='white')
    P=[(x-w-20,y+q) for q in ys]
    for p,t in zip(P,ins):
        if t:F.text(p[0]-9,p[1],t)
    if out:F.text(x+w+35,y,out)
    if name:F.text(x,y+34,name if isinstance(name,str) else k,bold=True)
    return P+[(x+w+24,y)]
@kit('electricity')
def wire(F,P,Q,at=.5,dot=False):
    "wire from P to Q with two square bends"
    m=P[0]+(Q[0]-P[0])*at;F.polyline([P,(m,P[1]),(m,Q[1]),Q]) if abs(P[1]-Q[1])>.5 else F.seg(P,Q)
    if dot:F.dot(*P,4)
@kit('physics','F.forces(up="normal reaction 20 N",down="weight 20 N",right="pull 15 N",left="friction 5 N")')
def forces(F,up='',down='',left='',right='',x=200,y=120,w=80,h=50,lengths=None,ground=True,name=''):
    "forces on a block; arrow lengths follow the numbers in the words ('15 N') when there are any; name: words in the block"
    T=dict(up=up,down=down,left=left,right=right);N={k:float(re.findall(r'(\d+\.?\d*) ?N\b',t)[-1]) if re.findall(r'(\d+\.?\d*) ?N\b',t) else None for k,t in T.items() if t};m=max([v for v in N.values() if v] or [1]);Z=lengths or {k:max(18,62*v/m) if v else 50 for k,v in N.items()}
    if ground:F.line(x-150,y+h/2,x+150,y+h/2,w=2.4);P=[(x-150,y+h/2),(x+150,y+h/2),(x+150,y+h/2+9),(x-150,y+h/2+9)];F.hatch(P,gap=9)
    F.rect(x-w/2,y-h/2,w,h,fill='lgrey')
    if name:F.text(x,y-8 if down else y,name,halo=False)
    for k,l in Z.items():
        if not T.get(k):continue
        a,b,c,d={'up':(x,y-h/2,0,-1),'down':(x,y+(h/2 if not ground else 6),0,1),'left':(x-w/2,y,-1,0),'right':(x+w/2,y,1,0)}[k];l=l+(h/2-6 if k=='down' and ground else 0);e=(a+c*l,b+d*l);F.arrow(a,b,*e,stroke='red' if k in('up','down') else 'blue',w=3,size=12)
        if d:F.text(e[0]+10,e[1]+(4 if d<0 else 2),T[k],anchor='start')
        else:F.text(e[0]+c*6 if textwidth(T[k])<x-w/2-l-14 else a+c*l/2+c*6,e[1] if textwidth(T[k])<x-w/2-l-14 else e[1]-16,_wrap(T[k],110),anchor='start' if c>0 else 'end')
@kit('physics','F.incline(30,weight="W = mg",normal="R",friction="F")')
def incline(F,deg=30,weight='W',normal='R',friction='F',components=False,w=270,x=60,y=215):
    "block on a slope of deg degrees with its forces; components=True: broken parts of the weight"
    h=w*tan(radians(deg));h=h if h<190 else 190;w=h/tan(radians(deg));A,B,C=(x,y),(x+w,y),(x+w,y-h);F.polygon([A,B,C],fill='lgrey');F.angle(B,A,C,f'{num(deg)}°',r=36);F.right(A,B,C);M=mid(A,C,.55);c=pol(*M,20,deg+90)
    with F.at(*c,1,deg):F.rect(-30,-20,60,40,fill='white')
    F.arrow(*c,c[0],c[1]+78,stroke='red',w=3,size=12);F.text(c[0]+(8 if not components else -8),c[1]+72-(16 if components else 0),weight,anchor='start' if not components else 'end');s=pol(*c,20,deg+90);e=pol(*s,52,deg+90);F.arrow(*s,*e,stroke='blue',w=3,size=12);F.text(e[0]-6,e[1]-8,normal)
    if friction:s=pol(*c,30,deg);e=pol(*s,46,deg);F.arrow(*s,*e,stroke='blue',w=3,size=12);F.text(e[0]+12,e[1]-6,friction,anchor='start')
    if components:
        g=78;p=pol(*c,g*cos(radians(deg)),deg-90);q=pol(*c,g*sin(radians(deg)),deg+180);F.arrow(*c,*p,stroke='red',dash=True,w=1.8);F.arrow(*c,*q,stroke='red',dash=True,w=1.8);F.text(p[0]+4,p[1]+14,weight+' cos θ',anchor='start') if p[0]<230 else F.text(p[0]+12,p[1]+2,weight+' cos θ',anchor='start');F.text(q[0]-16,q[1]-14,weight+' sin θ',anchor='end')
@kit('physics','F.lever(1,effort="E",load="L")','F.lever(2)','F.lever(3)')
def lever(F,cls=1,load='load',effort='effort',arms=('',''),x=200,y=110,w=280):
    "lever of class 1 (pivot between), 2 (load between), 3 (effort between). arms: words for the distance pivot to effort, pivot to load"
    a,b=x-w/2,x+w/2;p,l,e={1:(x+20,b-12,a+12),2:(a+14,x,b-12),3:(a+14,b-12,x)}[cls];F.rect(a,y-5,w,10,r=3,fill='lgrey');F.polygon([(p,y+6),(p-15,y+32),(p+15,y+32)],fill='mgrey');F.text(p,y+45,'pivot');F.rect(l-15,y-35,30,30,fill='lblue');F.arrow(l,y-5,l,y+42,stroke='red',w=2.8,size=12) if abs(l-p)>45 else 0;F.text(l,y-48,load,bold=True)
    if cls==1:F.arrow(e,y-52,e,y-6,stroke='blue',w=2.8,size=12);F.text(e,y-64,effort,bold=True)
    else:F.arrow(e,y-6,e,y-52,stroke='blue',w=2.8,size=12);F.text(e,y-64,effort,bold=True)
    one=(e-p)*(l-p)<0;far=abs(e-p)>abs(l-p)
    for q,t,k in((e,arms[0],62 if one or not far else 92),(l,arms[1],62 if one or far else 92)):
        if t:F.arrow(p,y+k,q,y+k,both=True,w=1.3,size=8);F.line(q,y+k-6,q,y+k+6,w=1.3);F.line(p,y+k-6,p,y+k+6,w=1.3);F.text((p+q)/2,y+k+13,t)
@kit('physics','F.pulley("fixed",x=80)\nF.pulley("movable",x=200)\nF.pulley("block",x=330)')
def pulley(F,kind='fixed',x=200,y=20,load='load',effort='effort'):
    "pulleys: fixed, movable, block (one fixed and one movable wheel, 2 ropes carry the load)"
    F.line(x-42,y,x+42,y,w=3);F.hatch([(x-42,y-9),(x+42,y-9),(x+42,y),(x-42,y)],gap=8)
    def wh(X,Y,r=20):F.circle(X,Y,r,fill='lblue');F.dot(X,Y,3)
    def ld(X,Y):F.line(X,Y,X,Y+22);F.rect(X-20,Y+22,40,28,fill='lgrey');F.text(X,Y+64,load)
    if kind=='fixed':F.line(x,y,x,y+38);wh(x,y+38);F.line(x-20,y+38,x-20,y+100,w=2.4);ld(x-20,y+100);F.arrow(x+20,y+38,x+20,y+120,w=2.4);F.text(x+20,y+132,effort)
    elif kind=='movable':F.line(x-20,y,x-20,y+95,w=2.4);F.arrow(x+20,y+95,x+20,y+28,w=2.4);wh(x,y+95);F.text(x+26,y+34,effort,anchor='start');F.line(x,y+95,x,y+118);ld(x,y+112)
    elif kind=='block':F.line(x,y,x,y+34);wh(x,y+34,20);F.line(x-14,y+110,x-20,y+34,w=2.4);F.arrow(x+20,y+34,x+34,y+118,w=2.4);F.text(x+38,y+130,effort);F.line(x+14,y+110,x,y+54,w=2.4);wh(x,y+110,14);F.line(x,y+110,x,y+128);ld(x,y+122)
    else:raise ValueError(kind)
@kit('physics','F.reflection(40)')
def reflection(F,deg=40,x=200,y=170,r=130):
    "plane mirror, incident and reflected ray, angles measured from the normal"
    F.line(x-150,y,x+150,y,w=3);F.hatch([(x-150,y),(x+150,y),(x+150,y+9),(x-150,y+9)],gap=9);F.line(x,y,x,y-r-8,dash=True,w=1.6);A,B=pol(x,y,r,90+deg),pol(x,y,r,90-deg)
    for P,Q in((A,(x,y)),((x,y),B)):F.seg(P,Q,stroke='red',w=2.4);F.head(*mid(P,Q,.55),direction(P,Q),12,'red')
    F.angle(A,(x,y),(x,y-r),'i',r=34);F.angle(B,(x,y),(x,y-r),'r',r=34);F.text(x,y-r-18,'normal');F.text(A[0]-4,A[1]-12,'incident ray');F.text(B[0]+4,B[1]-12,'reflected ray');F.text(x,y+22,'plane mirror')
@kit('physics','F.refraction(45,1,1.5)','F.refraction(35,1.33,1,names=("water","air"))')
def refraction(F,i=45,n1=1,n2=1.5,names=('air','glass'),x=200,y=125,r=105):
    "ray through the border of two materials; the second angle comes from Snell's law (or total internal reflection)"
    F.rect(x-150,y-(0 if n2>=n1 else 110),300,110,fill='lblue',stroke='none');F.line(x-150,y,x+150,y);F.line(x,y-115,x,y+115,dash=True,w=1.6);A=pol(x,y,r,90+i);s=n1*sin(radians(i))/n2;q=degrees(math.asin(s)) if s<=1 else None;B=pol(x,y,r,-90+q) if q is not None else pol(x,y,r,90-i)
    for P,Q in((A,(x,y)),((x,y),B)):F.seg(P,Q,stroke='red',w=2.4);F.head(*mid(P,Q,.55),direction(P,Q),12,'red')
    F.angle(A,(x,y),(x,y-r),'i',r=32);F.angle(B,(x,y),(x,y+r if q is not None else y-r),'r',r=36)
    F.text(x-140,y-14,names[0],anchor='start',halo=False);F.text(x-140,y+16,names[1],anchor='start',halo=False);F.text(x+8,y-108,'normal',anchor='start',halo=False)
def _axisfig(F,y,name=''):F.line(8,y,392,y,w=1.2)
@kit('physics','F.lens(f=10,u=30)','F.lens(f=10,u=6)','F.lens(f=10,u=20,kind="diverging")')
def lens(F,f=10,u=30,kind='converging',y=110,labels=True,_mirror=False):
    "ray diagram of a thin lens, true to 1/f = 1/u + 1/v; f and u in cm. Broken lines = virtual rays and image. Gives back v"
    conv=kind in('converging','concave');g=f if conv else -f
    if abs(u-g)<1e-6:raise ValueError('object at the focus: no image')
    v=u*g/(u-g);m=-v/u;mr=_mirror;S=lambda q:q if not mr else -q   # side of a real image
    lx=[-u,-2*f if u>f*1.2 or not conv else -f*1.3,S(v),S(f)*(1.3 if v<0 else 1),f*.5];lo,hi=min(lx),max(lx)
    if mr and not conv:lo,hi=-u,2*f
    if v>0 and not mr:hi=max(hi,v*1.08)
    k=min(352/(hi-lo),15);O=200-(lo+hi)/2*k;X=lambda q:O+q*k;ho=min(56,78/abs(m),80);H=max(ho,abs(ho*m));y=H+18
    F.line(6,y,394,y,w=1.2);yh=H+12;x0=X(0)
    if mr:
        c=9 if conv else -9;F.path(f'M{x0-c} {y-yh} Q{x0+c} {y} {x0-c} {y+yh}',w=3)
        for t in range(-4,5):q=t/4.3;xx=x0-c*q*q;F.line(xx,y+yh*q,xx+7,y+yh*q-6,w=1.1)
    else:
        b=12
        if conv:F.path(f'M{x0} {y-yh} Q{x0+b*1.6} {y} {x0} {y+yh} Q{x0-b*1.6} {y} {x0} {y-yh} Z',fill='lblue')
        else:F.path(f'M{x0-b} {y-yh} L{x0+b} {y-yh} Q{x0-b*.6} {y} {x0+b} {y+yh} L{x0-b} {y+yh} Q{x0+b*.6} {y} {x0-b} {y-yh} Z',fill='lblue')
        F.line(x0,y-yh,x0,y+yh,w=1,dash='4 4')
    A=(X(-u),y-ho);I=(X(S(v)),y-ho*m);P1=(x0-(c*(ho/yh)**2 if mr else 0),y-ho)
    def ray(P,Q,h=True):F.seg(P,Q,stroke='red',w=1.9);h and dist(P,Q)>26 and F.head(*mid(P,Q,.55),direction(P,Q),10,'red')
    def ext(P,Q,L):d=dist(P,Q);return mid(P,Q,L/d)
    ray(A,P1);far=1 if not mr else -1;edge=390 if not mr else 10
    def go(P):   # from P away along the line through the image
        d=(I[0]-P[0],I[1]-P[1]);s=1 if (d[0]*far)>0 else -1;d=(d[0]*s,d[1]*s);t=min((edge-P[0])/d[0] if abs(d[0])>1e-9 else 9,(y+(H+16)*(1 if d[1]>0 else -1)-P[1])/d[1] if abs(d[1])>1e-9 else 9e9,max((I[0]-P[0])/d[0]*1.15 if v>0 else 1e9,0) if v>0 else 1e9);E=(P[0]+d[0]*t,P[1]+d[1]*t);ray(P,E)
        if v<0:F.seg(P,I,stroke='red',dash='5 4',w=1.5)
    go(P1)
    if not conv:F.line(*I,X(f if mr else -f),y,stroke='red',dash='5 4',w=1.5)
    if not mr:ray(A,(x0,y));go((x0,y))
    else:
        ray(A,(x0,y));go((x0,y))
    F.arrow(A[0],y,*A,stroke='blue',w=3.4,size=12);F.arrow(I[0],y,*I,stroke='green',w=3.4,size=12,dash=None if v>0 else '5 5')
    T=[(-f,'F')]+([(f,'F')] if not mr else [])
    if mr:T=[(-f,'F'),(-2*f,'C')] if conv else [(f,'F'),(2*f,'C')]
    else:T+=[(q,'2F') for q in(-2*f,2*f)]
    for q,t in T:
        if 14<X(q)<386:F.line(X(q),y-4,X(q),y+4);F.dot(X(q),y,2.5);both=abs(X(q)-A[0])<14 and abs(X(q)-I[0])<14;side=(t=='F' and conv and (q<0 if mr else q>0));F.text(X(q)+((-10 if mr else 10) if side else 12 if both else 0),y-13 if side or (abs(X(q)-I[0])<14 and m<0) else y+13,t,ok=True)
    if labels:F.text(A[0],A[1]-12 if mr else y+(29 if any(abs(X(q)-A[0])<26 for q,_ in T) else 14),'object',color='blue');F.text(I[0],I[1]+(19 if m<0 else -12),'image',color='green')
    return v
@kit('physics','F.mirror(f=10,u=30)','F.mirror(f=10,u=5)','F.mirror(f=10,u=15,kind="convex")')
def mirror(F,f=10,u=30,kind='concave',labels=True):
    "ray diagram of a curved mirror (concave or convex), true to 1/f = 1/u + 1/v. Gives back v";return F.lens(f,u,'concave' if kind=='concave' else 'convex',labels=labels,_mirror=True)
@kit('physics','F.planeimage()')
def planeimage(F,d=95,x=200,y=150):
    "image in a plane mirror: as far behind as the object is in front; two rays to an eye"
    F.line(x,y-115,x,y+20,w=3);F.hatch([(x,y-115),(x+9,y-115),(x+9,y+20),(x,y+20)],gap=9);A=(x-d,y-70);I=(x+d,y-70);E=(x-118,y-112)
    F.arrow(x-d,y,*A,stroke='blue',w=3.4,size=12);F.arrow(x+d,y,*I,stroke='green',w=3.4,size=12,dash='5 5')
    for dy in(-5,5):
        e=(E[0],E[1]+dy);M=meet(I,e,(x,0),(x,9));F.seg(A,M,stroke='red',w=1.8);F.seg(M,e,stroke='red',w=1.8);F.head(*mid(A,M,.5),direction(A,M),9,'red');F.head(*mid(M,e,.45),direction(M,e),9,'red');F.seg(M,I,stroke='red',dash='5 4',w=1.4)
    F.icon('eye',E[0]-14,E[1],30);F.text(x-d-8,y-40,'object',anchor='end',color='blue');F.text(x+d+8,y-40,'image',anchor='start',color='green');F.text(x,y+34,'mirror');F.line(x-d,y+1,x+d,y+1,w=1);F.text(x-d*.5,y+12,'d');F.text(x+d*.5,y+12,'d')
@kit('physics','F.pinhole()')
def pinhole(F,y=90):
    "pinhole camera: small upside down image"
    F.rect(230,y-60,130,120,fill='lgrey');F.line(230,y-5,230,y+5,stroke='white',w=4);A,B=(60,y-55),(60,y+55);k=130/170;F.arrow(60,y+55,60,y-55,stroke='blue',w=3.4,size=12);F.arrow(360,y-55*k,360,y+55*k,stroke='green',w=3.4,size=12)
    for P in(A,B):Q=mid(P,(230,y),300/170);F.seg(P,Q,stroke='red',w=1.8);F.head(*mid(P,Q,.3),direction(P,Q),10,'red')
    F.text(60,y+72,'object',color='blue');F.label('pinhole',228,y-3,190,y-72);F.text(295,y+74,'camera box');F.text(352,y-48,'image',anchor='end',color='green',halo=False)
@kit('physics','F.prismrays()')
def prismrays(F,x=190,y=190):
    "white light split by a glass prism into its colours"
    P=[(x-85,y),(x+85,y),(x,y-147)];F.polygon(P,fill='lblue');A=(20,y-38);M=mid(P[0],P[2],.45);F.seg(A,M,w=2.6);F.head(*mid(A,M,.6),direction(A,M),12);T=['red','orange','yellow','green','blue','indigo','violet']
    for i,t in enumerate(T):
        N=mid(P[1],P[2],.50-i*.022);E=(322,y-72+i*18);F.seg(M,N,w=1);F.seg(N,E,w=2.6,stroke=('#c4161c','#e8741a','#e0b000','#2e8b3a','#2a7fc9','#3b3f9e','#7a2f95')[i]);F.text(328,E[1],t,anchor='start')
    F.text(10,y-14,'white light',anchor='start');F.text(x,y+15,'glass prism')
@kit('physics','F.wave()','F.wave(cycles=3,amplitude=30,labels=dict(crest=0,trough=0,wavelength="4 m",amplitude="0.3 m"))')
def wave(F,cycles=2,amplitude=45,labels=True,x=40,y=90,w=320):
    "transverse wave with crest, trough, amplitude, wavelength (labels: dict to change the words; 0 = leave out)"
    N=cycles*8;L=w/cycles;P=[(x+w*i/N,y-amplitude*sin(2*pi*i/8)) for i in range(N+1)];F.line(x-14,y,x+w+14,y,dash=True,w=1.4);F.curve(P,stroke='blue',w=2.8);d=dict(crest='crest',trough='trough',wavelength='wavelength λ',amplitude='amplitude')
    if isinstance(labels,dict):d.update(labels)
    elif not labels:return
    if d['wavelength']:F.dim((x+L/4,y-amplitude),(x+L*1.25,y-amplitude),d['wavelength'],off=-24)
    if d['amplitude']:q=x+L*(cycles-.75);F.arrow(q,y,q,y-amplitude+3,both=True,w=1.5,size=8,stroke='red');F.text(q,y+13,d['amplitude'],color='red') if textwidth(d['amplitude'])<L*.52 else F.label(d['amplitude'],q,y+1,q,y+amplitude+15,color='red')
    if d['crest']:F.text(x+L/4-(L*.12),y-amplitude-13,d['crest'],anchor='end') if L>120 else F.text(x+L/4-8,y-amplitude-13,d['crest'],anchor='end')
    if d['trough']:F.text(x+L*.75,y+amplitude+14,d['trough'])
@kit('physics','F.longwave()')
def longwave(F,cycles=3,x=30,y=20,w=340,h=60,labels=True):
    "longitudinal (sound) wave: compressions and rarefactions"
    n=cycles*16
    for i in range(n+1):
        t=i/n;q=x+w*(t+.115/cycles*sin(2*pi*cycles*t));F.line(q,y,q,y+h,w=1.6)
    L=w/cycles;C=[x+L*(j+.5) for j in range(cycles)]
    if labels:
        F.label('compression',C[0],y+h+2,C[0],y+h+28);F.label('rarefaction',C[0]+L*.5,y+h+2,C[0]+L*.5+ (0 if L>90 else 60),y+h+46);F.dim((C[-2],y),(C[-1],y),'wavelength λ',off=-14)
@kit('physics','F.field([(-55,0,1,"N"),(55,0,-1,"S")],bar=True)','F.field([(-75,0,1,"+"),(75,0,1,"+")])')
def field(F,Q,x=200,y=130,w=380,h=240,n=12,bar=False):
    "field lines, computed: Q=[(x,y,strength,words)] poles or charges, + = lines go out. bar=True: Q is one bar magnet with its two poles"
    def E(a,b):
        ex=ey=0
        for q in Q:dx,dy=a-q[0],b-q[1];r=hypot(dx,dy) or 1e-6;ex+=q[2]*dx/r**3;ey+=q[2]*dy/r**3
        m=hypot(ex,ey) or 1e-9;return ex/m,ey/m
    pos=any(q[2]>0 for q in Q)
    for q in Q:
        s=1 if q[2]>0 else -1
        for i in range(n):
            a=360*(i+.5)/n;p=(q[0]+9*cos(radians(a)),q[1]+9*sin(radians(a)));P=[p];hit=False
            for _ in range(900):
                u=E(*p);m=(p[0]+s*u[0]*1.5,p[1]+s*u[1]*1.5);u=E(*m);p=(p[0]+s*u[0]*3,p[1]+s*u[1]*3)
                if abs(p[0])>w/2 or abs(p[1])>h/2:break
                P.append(p)
                if any(hypot(p[0]-t[0],p[1]-t[1])<9 for t in Q if t is not q):hit=True;break
            if len(P)<6 or (hit and q[2]<0 and pos):continue
            R=[(x+a,y+b) for a,b in P];k=max(1,len(R)//9);C=R[::k];C=C if C[-1]==R[-1] else C+[R[-1]];F.curve(C,stroke='blue',w=1.6);j=len(R)//2;A,B=(R[j-1],R[j+1]) if s>0 else (R[j+1],R[j-1]);F.head(*R[j],direction(A,B),9,'blue')
    if bar:
        a,b=sorted(Q[:2]);X0,X1=x+a[0]-22,x+b[0]+22;m=(X0+X1)/2;F.rect(X0,y-16,m-X0,32,fill='lred' if a[3]=='N' else 'white');F.rect(m,y-16,X1-m,32,fill='lred' if b[3]=='N' else 'white')
        for q in(a,b):F.text(x+q[0]-(6 if q is a else -6),y,q[3],bold=True,halo=False,size=17)
    else:
        for q in Q:F.circle(x+q[0],y+q[1],14,fill='lred' if q[2]>0 else 'white');F.text(x+q[0],y+q[1],q[3],bold=True,halo=False,size=17)
@kit('physics','F.pendulum()')
def pendulum(F,x=200,y=20,L=150,deg=28):
    "simple pendulum with its swing"
    F.line(x-50,y,x+50,y,w=3);F.hatch([(x-50,y-9),(x+50,y-9),(x+50,y),(x-50,y)],gap=8);F.line(x,y,x,y+L,dash=True,w=1.4)
    A,B=pol(x,y,L,-90-deg),pol(x,y,L,-90+deg);F.seg((x,y),B);F.seg((x,y),A,dash=True,w=1.4);F.arc(x,y,L,-90-deg+7,-90+deg-7,dash='4 5',w=1.4);F.circle(*A,12,fill='white',dash='4 3');F.circle(x,y+L,12,fill='white',dash='4 3');F.circle(*B,12,fill='mblue');F.angle(B,(x,y),(x,y+L),'θ',r=42);F.label('string',*mid((x,y),B,.55),B[0]+30,y+L*.4);F.label('bob',B[0]+11,B[1],B[0]+40,B[1]);F.text(x,y+L+24,'rest position')
@kit('physics','F.spring(x=120,load="2 N",ext=30)\nF.spring(x=260,load="4 N",ext=60)')
def spring(F,x=200,y=20,n=7,ext=30,load='',natural=70):
    "spring stretched by a load (Hooke's law): length = natural + ext"
    F.line(x-36,y,x+36,y,w=3);F.hatch([(x-36,y-9),(x+36,y-9),(x+36,y),(x-36,y)],gap=8);L=natural+ext;P=[(x,y),(x,y+8)]+[(x+(12 if i%2 else -12),y+8+(L-16)*(i+.5)/(2*n)) for i in range(2*n)]+[(x,y+L-8),(x,y+L+6)];F.polyline(P);F.rect(x-22,y+L+6,44,30,fill='lgrey')
    if load:F.text(x,y+L+21,load,halo=False)
@kit('physics','F.solarsystem()')
def solarsystem(F,y=70):
    "the eight planets in order from the sun (sizes and distances not to scale)"
    F.segment(-2,y,46,-90,90,fill='lred');F.text(17,y,'Sun',halo=False);N=[('Mercury',4),('Venus',7),('Earth',8),('Mars',5.5),('Jupiter',20),('Saturn',16),('Uranus',12),('Neptune',11)];X=[68,103,140,176,222,280,330,374]
    for i,((t,r),q) in enumerate(zip(N,X)):
        F.circle(q,y,r,fill='lblue' if i in(2,6,7) else 'lgrey')
        if t=='Saturn':F.ellipse(q,y,26,7,rot=15,w=1.6)
        F.label(t,q,y+r+1 if i%2==0 else y-r-1,min(q,366),y+48 if i%2==0 else y-48)
@kit('physics','F.eclipse("solar")','F.eclipse("lunar")')
def eclipse(F,kind='solar',y=80):
    "eclipse of the sun or the moon (not to scale): sun, moon, earth and the shadow"
    S,r=(55,y),42;solar=kind=='solar';M,m=((235,y),11) if solar else((345,y),9);E,e=((330,y),24) if solar else((230,y),26);O,o=(M,m) if solar else (E,e);t=(O[0]-S[0]);tip=O[0]+o*t/(r-o)
    lim=E[0]-e+4 if solar else 392;wd=lambda X:max(0,o*(tip-X)/(tip-O[0]));F.polygon([(O[0],y-o),(lim,y-wd(lim)),(lim,y+wd(lim)),(O[0],y+o)],fill='mgrey',stroke='none')
    for g in(-1,1):F.line(S[0],y+g*r,lim,y+g*wd(lim),stroke='red',w=1.4)
    F.circle(*S,r,fill='lred');F.circle(*E,e,fill='lblue');F.circle(*M,m,fill='grey' if not solar else 'mgrey');F.text(*S,'Sun',halo=False);F.text(E[0],y,'Earth',halo=False,size=13) if e>=24 else 0;F.text(M[0],y+(m+15),'Moon');F.label('shadow',(O[0]+lim)/2+2,y+2,(O[0]+lim)/2,y+58)
@kit('physics','F.orbit_seasons()')
def orbit_seasons(F,x=200,y=105,rx=150,ry=62):
    "the earth in four places on its way round the sun, with its slanting axis"
    F.ellipse(x,y,rx,ry,w=1.4,dash=True);F.circle(x,y,22,fill='lred');F.text(x,y,'Sun',halo=False)
    for a,t in((0,'December'),(90,'March'),(180,'June'),(270,'September')):
        X,Y=x+rx*cos(radians(a)),y-ry*sin(radians(a));F.circle(X,Y,15,fill='lblue');F.seg(pol(X,Y,24,66.5),pol(X,Y,24,246.5),w=1.6)
        with F.at(X,Y,1,-23.5):F.arc(0,0,15,180,360,ry=4,w=1.2)
        F.text(X,Y+(36 if a==270 else -34),t) if a in(90,270) else F.text(X+(26 if a==180 else -26),Y,t,anchor='start' if a==180 else 'end')
    F.head(*(x+rx*cos(radians(45)),y-ry*sin(radians(45))),155,12);F.head(*(x+rx*cos(radians(225)),y-ry*sin(radians(225))),-25,12)
# ==================================================================== chemistry
_LAB={}
def _lab(n):
    def f(g):_LAB[n]=g;return g
    return f
def _liq(F,x0,x1,y,h,f='lblue'):F.polygon([(x0,y-h),(x1,y-h),(x1,y),(x0,y)],fill=f,stroke='none');F.line(x0,y-h,x1,y-h,w=1.4,stroke='blue')
@_lab('beaker')
def _(F,q):
    q and _liq(F,-32,32,0,74*q);F.path('M-38 -84 Q-32 -84 -32 -76 L-32 -5 Q-32 0 -27 0 L27 0 Q32 0 32 -5 L32 -84')
    for i in(1,2,3):F.line(20,-18*i,32,-18*i,w=1.2)
@_lab('conical flask')
def _(F,q):
    if q:h=62*q;w=38-(38-10)*h/68;F.polygon([(-38,0),(38,0),(w,-h),(-w,-h)],fill='lblue',stroke='none');F.line(-w,-h,w,-h,w=1.4,stroke='blue')
    F.path('M-13 -98 L-10 -96 L-10 -68 L-38 -4 Q-39 0 -34 0 L34 0 Q39 0 38 -4 L10 -68 L10 -96 L13 -98')
@_lab('round flask')
def _(F,q):
    if q:a=degrees(math.asin(2*q-1));F.segment(0,-34,34,180-a,360+a,fill='lblue',stroke='none');c=34*cos(radians(a));F.line(-c,-34-34*(2*q-1),c,-34-34*(2*q-1),w=1.4,stroke='blue')
    a=degrees(math.acos(9/34));F.path(f'M-12 -112 L-9 -110 L-9 {-34-34*sin(radians(a))} '+_arcd(0,-34,34,34,180-a,360+a,'L')+' L9 -110 L12 -112')
@_lab('test tube')
def _(F,q):
    if q:F.path(f'M-9 {-10-80*q} L-9 -9 '+_arcd(0,-9,9,9,180,360,'L')+f' L9 {-10-80*q} Z',fill='lblue',stroke='none');F.line(-9,-10-80*q,9,-10-80*q,w=1.4,stroke='blue')
    F.path('M-12 -100 L-9 -98 L-9 -9 '+_arcd(0,-9,9,9,180,360,'L')+' L9 -98 L12 -100')
@_lab('burner')
def _(F,q):
    F.path('M-24 0 L24 0 L19 -9 L-19 -9 Z',fill='mgrey');F.rect(-6,-56,12,47,fill='lgrey');F.rect(-8,-22,16,8,fill='mgrey',sw=1.6);F.path('M19 -5 L40 -5',w=5,stroke='grey')
    if q!=0:F.path('M-6 -57 C-13 -72 -3 -78 0 -96 C3 -78 13 -72 6 -57 Z',fill='lred',stroke='red');F.path('M-3 -58 C-4 -68 0 -70 0 -76 C0 -70 4 -68 3 -58',stroke='red',w=1.3)
@_lab('spirit lamp')
def _(F,q):
    F.path('M-24 0 L24 0 C32 -12 28 -30 10 -34 L-10 -34 C-28 -30 -32 -12 -24 0 Z',fill='lblue');F.rect(-9,-42,18,8,fill='mgrey');F.line(0,-42,0,-50,w=4)
    if q!=0:F.path('M-5 -48 C-13 -62 -3 -70 0 -88 C3 -70 13 -62 5 -48 Z',fill='lred',stroke='red')
@_lab('funnel')
def _(F,q):F.path('M-32 -78 L-4 -44 L-4 0 L4 -6 L4 -44 L32 -78 Z',fill='white')
@_lab('separating funnel')
def _(F,q):
    F.segment(0,-86,28,180,360,fill='lblue',stroke='none');F.path('M-23.5 -70 L-4 -46 L-4 -40 L4 -40 L4 -46 L23.5 -70 Z',fill='mblue',stroke='none')
    F.path('M-5 -124 L-5 -113 C-40 -104 -34 -78 -4 -46 L-4 0 L4 -5 L4 -46 C34 -78 40 -104 5 -113 L5 -124');F.line(-28,-86,28,-86,w=1.2,stroke='blue');F.line(-23.5,-70,23.5,-70,w=1.4,stroke='blue');F.rect(-6,-33,12,9,fill='white');F.line(6,-28.5,16,-28.5,w=4);F.rect(-7,-133,14,9,r=2,fill='mgrey')
@_lab('thermometer')
def _(F,q):
    F.rect(-5,-120,10,112,r=5,fill='white',sw=1.7);F.circle(0,-6,7,fill='red',stroke='ink',w=1.7);F.line(0,-8,0,-8-96*(q or .4),stroke='red',w=3)
    F.path(' '.join(f'M1.5 {-22-9*i} L5 {-22-9*i}' for i in range(10)),w=1.1)
@_lab('measuring cylinder')
def _(F,q):
    q and _liq(F,-12,12,-6,100*q);F.path('M-17 -118 L-12 -112 L-12 -6 L12 -6 L12 -118');F.polygon([(-24,0),(24,0),(16,-6),(-16,-6)],fill='lgrey')
    F.path(' '.join(f'M{12-(9 if i%5==0 else 5)} {-16-9*i} L12 {-16-9*i}' for i in range(11)),w=1.1)
@_lab('tripod')
def _(F,q):F.line(-36,-60,36,-60,w=4);F.line(-32,-60,-40,0,w=2.6);F.line(32,-60,40,0,w=2.6);F.line(0,-60,0,-8,w=1.6)
@_lab('gauze')
def _(F,q):F.line(-38,0,38,0,w=3,dash='5 4',stroke='grey')
@_lab('stand')
def _(F,q):F.rect(-40,-8,80,8,fill='mgrey');F.line(-28,-8,-28,-190,w=4)
@_lab('clamp')
def _(F,q):F.rect(-6,-6,12,12,fill='mgrey');F.line(6,0,30,0,w=3.6);F.line(30,-9,30,9,w=3)
@_lab('gas jar')
def _(F,q):q and _liq(F,-18,18,0,90*q);F.path('M-23 -96 L-18 -94 L-18 0 L18 0 L18 -94 L23 -96')
@_lab('trough')
def _(F,q):_liq(F,-75,75,0,44*(q or .8));F.polyline([(-75,-50),(-75,0),(75,0),(75,-50)])
@_lab('evaporating dish')
def _(F,q):F.path(_arcd(0,-28,34,28,180,360)+' Z',fill='white');F.path(_arcd(0,-28,32.5,26.5,205,335)+' Z',fill='lblue',stroke='none')
@_lab('burette')
def _(F,q):
    F.rect(-6,-190+(1-(q or .8))*140,12,140*(q or .8)+4,fill='lblue',stroke='none');F.path('M-6 -200 L-6 -46 L-2 -36 L-2 0 M6 -200 L6 -46 L2 -36 L2 0');F.path(' '.join(f'M{0 if i%5==0 else 3} {-190+7*i} L6 {-190+7*i}' for i in range(21)),w=1);F.rect(-5,-32,10,8,fill='white');F.line(5,-28,15,-28,w=4)
@_lab('pipette')
def _(F,q):F.path('M-3 -170 L-3 -105 C-13 -98 -13 -68 -3 -60 L-1 0 L1 0 L3 -60 C13 -68 13 -98 3 -105 L3 -170 Z',fill='lblue');F.line(-6,-135,6,-135,w=1.4)
@_lab('dropper')
def _(F,q):F.rect(-6,-80,12,24,r=6,fill='mred');F.path('M-4 -56 L-4 -18 L-1 0 L1 0 L4 -18 L4 -56',fill='white')
@_lab('crucible')
def _(F,q):F.polygon([(-22,-34),(22,-34),(13,0),(-13,0)],fill='white');F.path('M-25 -36 Q0 -48 25 -36 Z',fill='lgrey');F.circle(0,-45,3,fill='white')
@_lab('mortar')
def _(F,q):F.path('M20 -78 L-6 -14',w=9,stroke='grey');F.path('M-34 -40 L34 -40 C32 -14 20 -8 18 0 L-18 0 C-20 -8 -32 -14 -34 -40 Z',fill='lgrey')
@_lab('candle')
def _(F,q):F.rect(-8,-50,16,50,fill='lblue');F.line(0,-50,0,-57);F.path('M0 -56 C-9 -66 -2 -72 0 -84 C2 -72 9 -66 0 -56 Z',fill='lred',stroke='red')
@_lab('balance')
def _(F,q):F.rect(-44,-26,88,26,r=4,fill='lgrey');F.rect(-18,-19,36,13,fill='white',sw=1.5);F.line(0,-26,0,-34);F.path('M-34 -40 L34 -40 L28 -34 L-28 -34 Z',fill='white')
@_lab('spring balance')
def _(F,q):
    F.rect(-10,-120,20,84,r=3,fill='lgrey');F.arc(0,-126,6,-60,240);F.path(' '.join(f'M2 {-112+9*i} L10 {-112+9*i}' for i in range(8)),w=1.1);F.line(-6,-80,4,-80,stroke='red',w=3);F.line(0,-36,0,-14);F.arc(0,-8,6,90,-150)
@_lab('watch glass')
def _(F,q):F.path('M-34 -10 Q0 8 34 -10',w=3)
@_lab('test tube rack')
def _(F,q):
    for x in(-36,0,36):
        with F.at(x,-4):_LAB['test tube'](F,.35 if x else .6)
    F.rect(-60,-62,120,9,fill='lred');F.rect(-60,-8,120,8,fill='lred');F.line(-55,-53,-55,-8,w=4);F.line(55,-53,55,-8,w=4)
@kit('chemistry','F.lab("beaker",60,130,q=.4,label="beaker")\nF.lab("conical flask",155,130,q=.4,label="conical flask")\nF.lab("round flask",255,130,q=.5,label="round flask")\nF.lab("test tube",345,130,q=.3,label="test tube")\nF.lab("burner",60,290,label="Bunsen burner")\nF.lab("funnel",160,290,label="funnel")\nF.lab("thermometer",235,290,label="thermometer")\nF.lab("measuring cylinder",340,290,q=.5,label="measuring\\ncylinder")','F.lab("tripod",60,130,label="tripod")\nF.lab("evaporating dish",160,130,label="evaporating\\ndish")\nF.lab("crucible",255,130,label="crucible")\nF.lab("mortar",345,130,label="mortar\\nand pestle")\nF.lab("spirit lamp",60,310,label="spirit lamp")\nF.lab("balance",165,310,label="balance")\nF.lab("spring balance",255,310,label="spring\\nbalance")\nF.lab("dropper",345,310,label="dropper")','F.lab("stand",70,250,label="stand")\nF.lab("burette",150,250,q=.8,label="burette")\nF.lab("pipette",210,250,label="pipette")\nF.lab("separating funnel",280,250,label="separating\\nfunnel")\nF.lab("gas jar",355,250,label="gas jar")','F.lab("test tube rack",90,140,label="test tube rack")\nF.lab("trough",280,140,label="trough")')
def lab(F,kind,x,y,k=1,q=None,label='',rot=0):
    """laboratory apparatus standing with its foot at x,y; k = size; q = how full (0 to 1; burner q=0: no flame). kinds: beaker, conical flask, round flask, test tube, test tube rack, burner, spirit lamp, funnel,
    separating funnel, thermometer, measuring cylinder, tripod, gauze, stand, clamp, gas jar, trough, evaporating dish, burette, pipette, dropper, crucible, mortar, candle, balance, spring balance, watch glass"""
    if kind not in _LAB:raise ValueError('lab: '+', '.join(_LAB))
    with F.at(x,y,k,rot):_LAB[kind](F,q)
    if label:F.text(x,y+10+F.size*.6*(1+label.count('\n')),label)
@kit('chemistry','F.setup("heating")','F.setup("filtration")','F.setup("distillation")','F.setup("gas over water")','F.setup("evaporation")','F.setup("titration")','F.setup("electrolysis")','F.setup("chromatography")','F.setup("separating funnel")')
def setup(F,kind,labels=True):
    "whole set-ups with labels: heating filtration evaporation distillation 'gas over water' titration electrolysis chromatography 'separating funnel'. labels: True, False, list, dict old -> new, 'letters'"
    L=F.lab
    if kind in('heating','evaporation'):
        L('tripod',200,230,k=1.35);L('burner',200,230);L('gauze',200,148)
        if kind=='heating':L('beaker',200,146,q=.6);L('thermometer',204,134,k=.95,q=.55);P=[('thermometer',204,40,'r'),('beaker',168,85,'l'),('water',190,115,'l'),('wire gauze',240,148,'r'),('tripod stand',249,185,'r'),('Bunsen burner',194,200,'l')]
        else:L('evaporating dish',200,146,k=1.2);[F.path(f'M{x} 92 C{x-6} 84 {x+6} 78 {x} 68',w=1.4,stroke='blue') for x in(185,200,215)];P=[('steam',216,80,'r'),('evaporating dish',165,125,'l'),('salt solution',200,132,'r'),('wire gauze',240,148,'r'),('tripod stand',151,190,'l'),('Bunsen burner',206,200,'r')]
        F.line(130,231,270,231);return _parts(F,P,labels,xl=112,xr=288)
    if kind=='filtration':
        L('stand',205,235,k=1.1);F.line(174,110,196,110,w=3.6);L('beaker',240,227,q=.35);L('funnel',240,160,k=1.15);F.path('M212 76 L240 108 L268 76 Z',fill='white',stroke='red',w=1.8);F.polygon([(219,84),(261,84),(240,108)],fill='lblue',stroke='none');F.polygon([(232,99),(248,99),(240,108)],fill='grey',stroke='none');F.ellipse(240,110,9,3.5,w=2.4);F.line(196,110,231,110,w=3.6)
        F.line(240,162,240,200,stroke='blue',dash='4 4');return _parts(F,[('mixture',250,86,'r'),('filter paper',266,79,'r'),('funnel',250,130,'r'),('residue',240,103,'l'),('filtrate',250,215,'r'),('beaker',272,180,'r'),('stand',174,190,'l')],labels,xl=140,xr=300)
    if kind=='distillation':
        L('tripod',75,262,k=1.4);L('burner',75,262,k=.9);L('gauze',75,177);L('round flask',75,176,q=.45);F.rect(65,56,20,10,fill='mgrey');L('thermometer',75,96,k=.7,q=.6)
        F.line(84,82,84,90,stroke='white',w=4);F.polyline([(84,81),(110,81),(262,160)]);F.polyline([(84,90),(108,90),(258,168)])
        with F.at(182,123,1,-27.4):F.rect(-58,-15,116,30,fill='lblue');F.line(-60,-4.6,60,-4.6,w=1.8);F.line(-60,4.6,60,4.6,w=1.8);F.rect(-60,-3.6,120,7.2,fill='white',stroke='none');F.line(40,15,40,29,w=6,stroke='mblue');F.line(-40,-15,-40,-29,w=6,stroke='mblue')
        L('conical flask',272,262,k=.9,q=.35);F.line(20,263,320,263)
        P=[('thermometer',75,22,'l'),('flask',44,130,'l'),('salt water',62,155,'l'),('Bunsen burner',70,235,'l'),('water out',159,78,'r'),('condenser',205,121,'r'),('water in',206,168,'l'),('distilled water',284,252,'r')]
        if labels:
            T={('thermometer'):(100,16,'start'),'flask':(20,112,'middle'),'salt water':(18,140,'middle'),'Bunsen burner':(70,276,'middle'),'water out':(172,70,'start'),'condenser':(250,96,'start'),'water in':(196,190,'middle'),'distilled water':(316,214,'start')}
            nm={p[0]:p[0] for p in P} if labels is True else {p[0]:chr(65+i+first) for i,p in enumerate(P)} if labels=='letters' else labels if isinstance(labels,dict) else {l:l for l in labels}
            for p in P:
                if p[0] in nm:
                    a,b,c=T[p[0]]
                    if c=='middle' or p[0]=='water out':F.text(a,b,nm[p[0]].replace('salt water','salt\nwater') ,anchor=c)
                    else:F.label(nm[p[0]].replace('distilled water','distilled\nwater'),p[1],p[2],a,b,anchor=c)
        return
    if kind=='gas over water':
        L('conical flask',85,190,q=.35);F.rect(75,88,20,10,fill='mgrey');L('trough',275,190);F.rect(247,166,56,24,fill='lgrey');F.rect(267,164,16,7,fill='white',stroke='none')
        F.path('M85 118 L85 70 L190 70 L190 180 L275 180 L275 160',w=7);F.path('M85 118 L85 70 L190 70 L190 180 L275 180 L275 160',w=3.6,stroke='white');F.rect(257,72,36,94,fill='white',stroke='none');F.rect(257,130,36,36,fill='lblue',stroke='none');F.line(257,130,293,130,stroke='blue',w=1.4);F.path('M257 166 L257 72 L293 72 L293 166')
        for x,y in((275,150),(270,140),(279,136)):F.circle(x,y,3,fill='white',w=1.2)
        F.line(20,191,380,191);return _setuplab(F,labels,[('delivery tube',140,69,140,48),('flask',66,130,38,118),('reacting mixture',85,178,85,208),('gas jar',293,110,330,100),('gas',275,88,330,76),('water',335,172,356,140),('beehive shelf',275,184,275,208)])
    if kind=='titration':
        L('stand',190,262,k=1.22);L('burette',216,150,k=.75,q=.75);F.rect(149,60,12,12,fill='mgrey');F.line(160,66,210,66,w=3.6);L('conical flask',216,252,q=.35);return _parts(F,[('burette',220,40,'r'),('acid in the burette',216,80,'r'),('tap',226,129,'r'),('conical flask',235,205,'r'),('alkali and indicator',225,243,'r'),('clamp',154,66,'l'),('stand',156,160,'l')],labels,xl=128,xr=262)
    if kind=='electrolysis':
        F.component('battery',(150,30),(250,30));F.line(150,30,150,150);F.line(250,30,250,150);_liq(F,120,280,200,95);F.path('M120 85 L120 200 L280 200 L280 85')
        for x in(150,250):F.rect(x-7,80,14,95,fill='mgrey')
        F.text(142,18,'−',size=20);F.text(258,18,'+',size=20);return _parts(F,[('cathode (−)',143,95,'l'),('electrolyte',135,160,'l'),('anode (+)',257,95,'r'),('beaker',280,150,'r')],labels,xl=100,xr=300)
    if kind=='chromatography':
        F.rect(150,30,100,190,sw=2);_liq(F,150,250,220,26);F.line(140,30,260,30,w=4);F.rect(180,32,40,178,fill='white',sw=1.6);F.line(180,182,220,182,dash='4 3',w=1.3)
        for x,y,c in((200,182,'ink'),(200,140,'blue'),(200,100,'red')):F.dot(x,y,5,c)
        F.line(180,60,220,60,w=1.3,stroke='blue');return _parts(F,[('solvent front',219,60,'r'),('separated colours',204,100,'r'),('chromatography\npaper',180,120,'l'),('start line',218,182,'r'),('solvent',240,208,'r'),('jar',150,75,'l')],labels,xl=132,xr=272)
    if kind=='separating funnel':
        L('stand',190,262,k=1.15);F.line(158,104,196,104,w=3.6);L('separating funnel',222,190,k=1.1);L('beaker',222,253,k=.75,q=.3);return _parts(F,[('stopper',228,50,'r'),('oil',225,100,'r'),('water',222,120,'r'),('tap',238,159,'r'),('beaker',246,225,'r'),('stand',158,170,'l')],labels,xl=128,xr=276)
    raise ValueError(kind)
def _setuplab(F,labels,P,first=0):
    if not labels:return
    nm={p[0]:p[0] for p in P} if labels is True else {p[0]:chr(65+i+first) for i,p in enumerate(P)} if labels=='letters' else labels if isinstance(labels,dict) else {l:l for l in labels}
    if not first:[F.warn.append(f'no part "{q}"; parts are: '+', '.join(p[0] for p in P)) for q in nm if q not in [p[0] for p in P]]
    for n,a,b,c,d in P:
        if n in nm:F.label(nm[n],a,b,c,d) if hypot(a-c,b-d)>16 and c>0 else F.text(c,d,nm[n])
    return nm
@kit('chemistry','F.atom("C",[2,4],p=6,n=6,x=110)\nF.atom("Na",[2,8,1],p=11,n=12,x=290)')
def atom(F,sym,shells,p=None,n=None,x=200,y=100,r0=24,gap=21,charge='',name=True):
    "atom with electron shells: shells=[2,8,1]; nucleus with p and n (or only the symbol). charge: brackets for an ion, e.g. '+' or '2−'"
    F.circle(x,y,r0-4 if p is None else r0,fill='lred');F.text(x,y,sym if p is None else f'{p}p\n{n}n',bold=p is None,halo=False,size=13 if p is not None else None,ok=True)
    for i,e in enumerate(shells):
        R=r0+gap*(i+1)-3;F.circle(x,y,R,w=1.4)
        for a in _spread(e):F.dot(*pol(x,y,R,a),4.2,'blue')
    R=r0+gap*len(shells)+8
    if charge:
        for g in(-1,1):F.polyline([(x+g*(R-8),y-R),(x+g*R,y-R),(x+g*R,y+R),(x+g*(R-8),y+R)])
        F.text(x+R+4,y-R+4,charge,anchor='start',bold=True)
    if name:F.text(x,y+R+10,f'{sym}  '+', '.join(map(str,shells)) if name is True else name)
def _spread(e):
    "angles for e electrons on a shell, in pairs as schoolbooks draw them"
    if e<=4:return [90,270,0,180][:e]
    out=[]
    for i in range(e):q=[90,0,270,180][i%4];out.append((q,i//4))
    n=[sum(1 for a,_ in out if a==q) for q in(90,0,270,180)];R=[]
    for q,k in zip((90,0,270,180),n):R+=[q] if k==1 else [q-6,q+6] if k==2 else [q-12+24*j/(k-1) for j in range(k)]
    return R
@kit('chemistry','F.ionic("Na",[2,8],"+","Cl",[2,8,8],"−",moved=1)')
def ionic(F,a,sa,ca,b,sb,cb,moved=1,y=105):
    "two ions side by side with brackets; crosses = the moved electrons in the outer shell of the second ion"
    for s,sh,c,x in((a,sa,ca,95),(b,sb,cb,290)):
        F.atom(s,sh,x=x,y=y,charge=c,r0=20,gap=19,name=f'{s}{c.translate(str.maketrans("+−23","⁺⁻²³"))} ion')
    R=20+19*len(sb)-3;A=_spread(sb[-1])
    for t in A[-moved:]:
        P=pol(290,y,R,t);F.circle(*P,6.5,fill='white',stroke='none');F.line(P[0]-5,P[1]-5,P[0]+5,P[1]+5,stroke='red',w=2.6);F.line(P[0]-5,P[1]+5,P[0]+5,P[1]-5,stroke='red',w=2.6)
_COV={'H2':([('H',0,0),('H',1,0)],[(0,1,1)]),'Cl2':([('Cl',0,0),('Cl',1,0)],[(0,1,1)]),'O2':([('O',0,0),('O',1,0)],[(0,1,2)]),'N2':([('N',0,0),('N',1,0)],[(0,1,3)]),'HCl':([('H',0,0),('Cl',1,0)],[(0,1,1)]),
 'H2O':([('O',0,0),('H',.79,.61),('H',-.79,.61)],[(0,1,1),(0,2,1)]),'NH3':([('N',0,0),('H',1,0),('H',-1,0),('H',0,1)],[(0,1,1),(0,2,1),(0,3,1)]),'CH4':([('C',0,0),('H',1,0),('H',-1,0),('H',0,1),('H',0,-1)],[(0,i,1) for i in(1,2,3,4)]),'CO2':([('C',0,0),('O',1,0),('O',-1,0)],[(0,1,2),(0,2,2)])}
@kit('chemistry','F.dotcross("H2O",x=110,y=80)\nF.dotcross("CO2",x=275,y=80,k=.8)','F.dotcross("CH4",x=110,y=100)\nF.dotcross("NH3",x=290,y=100)','F.dotcross("H2",x=70,y=70)\nF.dotcross("HCl",x=195,y=70)\nF.dotcross("N2",x=325,y=70)')
def dotcross(F,name,x=200,y=100,k=1):
    "dot and cross figure of the outer electrons: H2 Cl2 O2 N2 HCl H2O NH3 CH4 CO2; x,y = middle"
    at,bo=_COV[name];V=dict(H=1,C=4,N=5,O=6,Cl=7);rad=lambda s:(24 if s=='H' else 34)*k;R=[rad(a[0]) for a in at];D=lambda i,j:(R[i]+R[j])*.76;P=[None]*len(at);P[0]=(0,0)
    for i,j,_ in bo:h=hypot(at[j][1],at[j][2]) or 1;P[j]=(P[i][0]+at[j][1]/h*D(i,j),P[i][1]+at[j][2]/h*D(i,j))
    mx=(min(p[0]-r for p,r in zip(P,R))+max(p[0]+r for p,r in zip(P,R)))/2;my=(min(p[1]-r for p,r in zip(P,R))+max(p[1]+r for p,r in zip(P,R)))/2;P=[(x+p[0]-mx,y+p[1]-my) for p in P]
    def e(q,cross):
        if cross:s=3.6;F.line(q[0]-s,q[1]-s,q[0]+s,q[1]+s,stroke='red',w=2);F.line(q[0]-s,q[1]+s,q[0]+s,q[1]-s,stroke='red',w=2)
        else:F.dot(*q,3.8,'blue')
    for p,r in zip(P,R):F.circle(*p,r,w=1.7)
    for i,a in enumerate(at):
        B=[(direction(P[u],P[v]) if u==i else direction(P[v],P[u]),o) for u,v,o in bo if i in(u,v)];lone=(V[a[0]]-sum(o for _,o in B))//2;A=[b for b,_ in B];F.text(*(pol(*P[i],6*k,A[0]+180) if len(A)==1 else P[i]),a[0],bold=True,halo=False,ok=True,size=13 if a[0]=='H' else None)
        Z=sorted(q%360 for q in A);G=[[(Z[(j+1)%len(Z)]-z)%360 or 360,z,0] for j,z in enumerate(Z)]
        for _ in range(lone):g=max(G,key=lambda g:g[0]/(g[2]+1)-abs((g[1]+g[0]/2-90+180)%360-180)*1e-3);g[2]+=1
        for best in [z+a*(j+1)/(k+1) for a,z,k in G for j in range(k)]:
            q=R[i]*.8
            for s in(-9,9):e(pol(*P[i],q,best+s),i!=0)
    for u,v,o in bo:
        dd=dist(P[u],P[v]);q=(dd*dd+R[u]**2-R[v]**2)/(2*dd);M=pol(*P[u],q,direction(P[u],P[v]));a=direction(P[u],P[v])
        for j in range(o):
            c=pol(*M,(j-(o-1)/2)*11*k**.5,a+90)
            for s,cr in((-4.6,0),(4.6,1)):e(pol(*c,s,a),cr)
    sub=re.sub(r'\d',lambda m:'₀₁₂₃₄₅₆₇₈₉'[int(m[0])],name);F.text(x,max(p[1]+r for p,r in zip(P,R))+16,sub)
@kit('chemistry','F.carbonchain(3,x=110)\nF.carbonchain(2,double=1,x=300)','F.carbonchain(2,end="OH",x=110)\nF.carbonchain(2,triple=1,x=300)')
def carbonchain(F,n,double=None,triple=None,end='H',x=200,y=70,u=36,name=''):
    "full structure of a straight carbon chain; double/triple = number of the first carbon of that bond; end: group in place of the last H (OH, Cl, COOH ...)"
    X=[x+(i-(n-1)/2)*u-(6 if end!='H' else 0) for i in range(n)];val=[4]*n
    def b(P,Q,o=1):
        a=direction(P,Q);P,Q=pol(*P,9.5,a),pol(*Q,9.5,a+180)
        for j in range(o):s=(j-(o-1)/2)*5;F.seg(pol(*P,s,a+90),pol(*Q,s,a+90),w=1.8)
    for i in range(n-1):o=2 if double==i+1 else 3 if triple==i+1 else 1;b((X[i],y),(X[i+1],y),o);val[i]-=o;val[i+1]-=o
    for i in range(n):
        F.text(X[i],y,'C',bold=True,halo=False);S=([(-u,0)] if i==0 else [])+([(u,0)] if i==n-1 else [])+[(0,-u),(0,u)]
        if val[i]==1 and n==2:S=[(-u if i==0 else u,0)]
        elif val[i]==2 and i in(0,n-1):g=-1 if i==0 else 1;S=[(g*u*.62,-u*.78),(g*u*.62,u*.78)]
        for j,(dx,dy) in enumerate(S[:val[i]]):
            t=end if i==n-1 and j==0 and end!='H' else 'H';b((X[i],y),(X[i]+dx,y+dy));F.text(X[i]+dx-(5 if len(t)>1 else 0),y+dy,t,anchor='start' if len(t)>1 else 'middle',halo=False)
    if name:F.text(x,y+u+24,name)
@kit('chemistry','F.particles()')
def particles(F,labels=('solid','liquid','gas'),y=15,s=104):
    "particles in a solid, a liquid and a gas"
    R=8;G=[[(12+16*i,s-10-16*j) for j in range(5) for i in range(6)],[(11,94),(28,93),(45,95),(63,94),(80,95),(95,91),(18,78),(36,77),(54,79),(71,77),(88,75),(10,62),(28,60),(46,62),(63,61),(82,59)],[(18,20),(60,34),(88,14),(30,62),(82,74),(50,92)]]
    for j,(t,P) in enumerate(zip(labels,G)):
        x=14+j*(s+30);F.rect(x,y,s,s)
        for a,b in P:F.circle(x+a,y+b,R-.5,fill='mblue',w=1.3)
        if j==2:
            for (a,b),d in zip(P,(30,200,240,100,20,150)):F.arrow(*pol(x+a,y+b,9,d),*pol(x+a,y+b,22,d),w=1.3,size=7)
        F.text(x+s/2,y+s+16,t,bold=True)
@kit('chemistry','F.phscale({"lemon":2,"milk":6.5,"pure water":7,"soap":10,"caustic soda":14})')
def phscale(F,marks=None,x=14,y=60,w=372):
    "pH scale 0 to 14 with acid, neutral, alkaline and examples above"
    c=w/15
    for i in range(15):F.rect(x+i*c,y,c,30,fill='mred' if i<3 else 'lred' if i<7 else 'mgreen' if i==7 else 'lblue' if i<12 else 'mblue',sw=1.5);F.text(x+(i+.5)*c,y+15,str(i),halo=False)
    F.arrow(x+6*c,y+44,x,y+44);F.arrow(x+9*c,y+44,x+w,y+44);F.text(x+3*c,y+60,'more acidic');F.text(x+7.5*c,y+44,'neutral');F.text(x+12*c,y+60,'more alkaline')
    M=[[x+(p+.5)*c,t,'middle',0] for t,p in sorted((marks or {}).items(),key=lambda q:q[1])];W=lambda q:textwidth(q[1])
    for a,b in zip(M,M[1:]):
        if a[2]=='middle' and b[0]-a[0]<(W(a)+W(b))/2+8 :a[2],b[2]='end','start'
    last=[-99,-99]
    for q in M:
        X,t,a,_=q;b=X-(W(q)/2 if a=='middle' else W(q)-4 if a=='end' else 4);b=min(max(b,4),396-W(q));l=0 if b>last[0]+5 else 1;last[l]=b+W(q);h=16+20*l;F.line(X,y,X,y-h+7,w=1.3);F.text(b,y-h,t,anchor='start')
@kit('chemistry','F.periodic20()')
def periodic20(F,y=30,mark=()):
    "first 20 elements with group and period numbers; mark = symbols to shade"
    E='H,,,,,,,He,Li,Be,B,C,N,O,F,Ne,Na,Mg,Al,Si,P,S,Cl,Ar,K,Ca'.split(',');c=43;h=42;z=0
    for i,s in enumerate(E):
        r,q=divmod(i,8);X=36+q*c;Y=y+r*h
        if s:z+=1;F.rect(X,Y,c,h,fill='mblue' if s in mark else 'white',sw=1.6);F.text(X+4,Y+11,str(z),anchor='start',size=13,halo=False);F.text(X+c/2+5,Y+h*.62,s,bold=True,halo=False,size=17)
    for q,t in enumerate(['I','II','III','IV','V','VI','VII','0']):F.text(36+(q+.5)*c,y-12 if q in(0,7) else y+h-12,t,color='blue')
    for r in range(4):F.text(22,y+(r+.5)*h,str(r+1),color='blue')
# ==================================================================== biology
@kit('biology','F.plantcell()')
def plantcell(F,labels=True,x=200,y=120):
    "plant cell"
    F.rect(x-82,y-98,164,196,r=16,fill='mgreen');F.rect(x-75,y-91,150,182,r=13,fill='lgreen',sw=1.6);F.curve([(x-48,y-62),(x+8,y-72),(x+42,y-40),(x+36,y+30),(x+10,y+62),(x-40,y+54),(x-54,y)],closed=True,fill='white');F.circle(x+42,y+60,24,fill='lred');F.dot(x+46,y+56,6,'red')
    for a,b,r in((x-60,y-76,20),(x+52,y-72,-30),(x-62,y+68,-25),(x+58,y+8,80),(x-5,y+78,5),(x-63,y+22,85)):
        F.ellipse(a,b,12,6.5,rot=r,fill='mgreen',w=1.5);F.seg(pol(a,b,7,r),pol(a,b,7,r+180),w=1)
    return _parts(F,[('cell wall',x-79,y-55,'l'),('cell membrane',x-74,y-20,'l'),('cytoplasm',x-62,y+45,'l'),('chloroplast',x+58,y-72,'r'),('vacuole',x+15,y-25,'r'),('nucleus',x+52,y+66,'r')],labels,xl=x-96,xr=x+96)
@kit('biology','F.animalcell()')
def animalcell(F,labels=True,x=200,y=110):
    "animal cell"
    F.curve([(x-85,y-10),(x-55,y-72),(x+15,y-84),(x+76,y-48),(x+88,y+18),(x+45,y+76),(x-30,y+82),(x-78,y+44)],closed=True,fill='lred',w=2.6);F.circle(x+8,y,27,fill='mred');F.dot(x+13,y-5,6.5,'red')
    for a,b,r in((x-48,y-38,30),(x+52,y-38,-35),(x-30,y+54,10)):F.ellipse(a,b,14,7,rot=r,fill='white',w=1.5);F.polyline([pol(a,b,10,r+180),pol(a,b,5,r+130),pol(a,b,3,r-90),pol(a,b,5,r+50),pol(a,b,10,r)],w=1)
    for a,b in((x+50,y+38),(x-58,y+16)):F.circle(a,b,8,fill='white',w=1.5)
    return _parts(F,[('cell membrane',x-83,y-22,'l'),('cytoplasm',x-62,y+35,'l'),('mitochondrion',x+56,y-40,'r'),('nucleus',x+22,y+4,'r'),('small vacuole',x+54,y+40,'r')],labels,xl=x-98,xr=x+98)
@kit('biology','F.leaf()')
def leaf(F,labels=True,x=200,y=110):
    "outside parts of a leaf"
    U=[(x-108,y),(x-60,y-46),(x,y-54),(x+62,y-32),(x+122,y)];F.path(_smooth(U)+' '+_smooth([(a,2*y-b) for a,b in U[::-1]]).replace('M','L',1)+' Z',fill='lgreen');F.line(x-160,y+10,x-108,y,w=4);F.line(x-108,y,x+118,y,w=2.4)
    for i in range(6):
        a=x-84+i*33;l=[34,44,44,38,28,15][i]
        for g in(-1,1):F.curve([(a,y),(a+l*.42,y+g*l*.52),(a+l*.75,y+g*l*.98)],w=1.4)
    return _setuplab(F,labels,[('leaf stalk\n(petiole)',x-145,y+7,x-140,y+44),('midrib',x+40,y,x+100,y+66),('vein',x+26,y+22,x+18,y+76),('leaf blade\n(lamina)',x-30,y-32,x-110,y-66),('margin',x+36,y-44,x+58,y-74),('tip (apex)',x+121,y-1,x+140,y-40)])
@kit('biology','F.leafsection()')
def leafsection(F,labels=True,x=70,y=20,w=200):
    "section through a leaf"
    F.path(f'M{x} {y} L{x+w} {y}',w=4,stroke='green');n=8;c=w/n;Y=y+3
    for i in range(n):F.rect(x+i*c,Y,c,17,r=3,fill='white',sw=1.5)
    for i in range(12):
        q=x+i*w/12;F.rect(q+1,Y+19,w/12-2,50,r=6,fill='lgreen',sw=1.5)
        for k in(8,20,32,43):F.dot(q+w/24+(3 if k%3 else -3),Y+20+k,2.4,'green')
    for a,b in((14,86),(42,96),(76,84),(30,116),(62,113),(97,104),(122,86),(150,97),(178,84),(130,116),(166,120),(190,108)):
        F.circle(x+a,Y+b,11,fill='lgreen',w=1.5)
        for t in(40,200):F.dot(*pol(x+a,Y+b,6,t),2.2,'green')
    b=Y+134
    for i in range(n):
        if i in(5,):F.ellipse(x+i*c+7,b+8,5,9,rot=-12,fill='mgreen',w=1.5);F.ellipse(x+i*c+c-7,b+8,5,9,rot=12,fill='mgreen',w=1.5)
        else:F.rect(x+i*c,b,c,17,r=3,fill='white',sw=1.5)
    return _parts(F,[('waxy cuticle',x+w,y,'r'),('upper epidermis',x+w-8,Y+9,'r'),('palisade layer',x+w-6,Y+42,'r'),('spongy layer',x+188,Y+86,'r'),('air space',x+148,Y+118,'r'),('lower epidermis',x+w-6,b+9,'r'),('guard cell',x+6*c-6,b+12,'r'),('stoma',x+5.5*c,b+15,'r')],labels,xr=x+w+20,xl=60)
@kit('biology','F.flower()')
def flower(F,labels=True,x=200,y=195):
    "half of a flower cut open"
    F.path(f'M{x-5} {y+50} L{x-5} {y+16} L{x+5} {y+16} L{x+5} {y+50}',fill='lgreen')
    for g in(-1,1):
        with F.at(x,y,1,0,g<0):
            F.path('M10 4 C40 -8 100 -40 96 -128 C58 -128 30 -70 10 -4 Z',fill='lred');F.path('M12 12 C40 14 62 -2 66 -28 C46 -20 26 -12 10 0 Z',fill='mgreen')
            for a,b in((36,-104),(24,-78)):F.curve([(8,-4),(a*.6,b*.5),(a,b)],w=2);F.ellipse(a,b-6,6,10,rot=-15,fill='mred',w=1.6)
    F.path(f'M{x-18} {y+8} Q{x} {y+26} {x+18} {y+8} L{x+10} {y} L{x-10} {y} Z',fill='mgreen');F.path(f'M{x-4} {y-46} L{x-4} {y-112} L{x+4} {y-112} L{x+4} {y-46}',fill='lgreen');F.ellipse(x,y-24,18,26,fill='lgreen');F.ellipse(x,y-116,11,6,fill='mgreen')
    for q in(-34,-20,-6):F.circle(x,y+q,5,fill='white',w=1.5)
    return _parts(F,[('petal',x-82,y-108,'l'),('anther',x-37,y-112,'l'),('filament',x-29,y-78,'l'),('sepal',x-56,y-8,'l'),('receptacle',x-12,y+10,'l'),('flower stalk',x-4,y+38,'l'),('stigma',x+9,y-116,'r'),('style',x+4,y-72,'r'),('ovary',x+17,y-30,'r'),('ovule',x+4,y-6,'r')],labels,xl=x-108,xr=x+108)
@kit('biology','F.root("tap",x=100)\nF.root("fibrous",x=300)','F.root("tip")')
def root(F,kind='tap',labels=True,x=200,y=20):
    "root systems 'tap' and 'fibrous', or 'tip': the end of a root enlarged"
    if kind=='tip':
        F.path(f'M{x-26} {y} L{x-26} {y+130} C{x-26} {y+175} {x-10} {y+196} {x} {y+196} C{x+10} {y+196} {x+26} {y+175} {x+26} {y+130} L{x+26} {y}',fill='lgrey')
        for g in(-1,1):
            for i in range(6):F.curve([(x+g*26,y+12+i*13),(x+g*(44+4*(i%2)),y+8+i*13),(x+g*(58-6*(i%3)),y+14+i*13)],w=1.5)
        F.path(f'M{x-25} {y+150} C{x-20} {y+192} {x+20} {y+192} {x+25} {y+150} C{x+34} {y+190} {x+14} {y+210} {x} {y+210} C{x-14} {y+210} {x-34} {y+190} {x-25} {y+150} Z',fill='mred');F.line(x-7,y,x-7,y+140,w=1.4);F.line(x+7,y,x+7,y+140,w=1.4)
        return _parts(F,[('root hairs',x+50,y+36,'r'),('growing point',x+4,y+176,'r'),('root cap',x+20,y+198,'r'),('region of\ngrowing longer',x-18,y+120,'l'),('water tubes\n(xylem)',x-5,y+50,'l')],labels,xl=x-72,xr=x+72)
    F.line(x-78,y+34,x+78,y+34,stroke='grey',w=1.6);F.rect(x-5,y,10,34,fill='lgreen')
    if kind=='tap':
        F.path(f'M{x-8} {y+34} C{x-7} {y+90} {x-3} {y+130} {x+2} {y+175} C{x+4} {y+130} {x+8} {y+90} {x+8} {y+34} Z',fill='lgrey')
        for i,(g,l) in enumerate([(-1,56),(1,60),(-1,50),(1,46),(-1,34),(1,30)]):Y=y+50+i*17;F.curve([(x,Y),(x+g*l*.6,Y+14),(x+g*l,Y+34)],w=2);F.curve([(x+g*l*.6,Y+14),(x+g*l*.7,Y+30),(x+g*l*.62,Y+42)],w=1.4)
        _setuplab(F,labels,[('main root',x+2,y+150,x+44,y+168),('side root',x-54,y+82,x-62,y+140)])
    else:
        for a in range(-80,81,16):r=radians(a);F.curve([(x,y+34),(x+62*sin(r)*.6,y+34+60*cos(r)*.7+8),(x+78*sin(r)*.9,y+34+120*cos(r)*.8+20)],w=2)
    if labels:F.text(x,y+202,{'tap':'tap root','fibrous':'fibrous roots'}[kind],bold=True)
@kit('biology','F.seed()','F.seed("maize")')
def seed(F,kind='bean',labels=True,x=200,y=105):
    "bean seed: outside and opened; or maize grain cut lengthwise"
    def bean(X):F.curve([(X-28,y-62),(X+20,y-72),(X+48,y-30),(X+46,y+34),(X+16,y+72),(X-30,y+62),(X-34,y+22),(X-22,y),(X-36,y-24)],closed=True,fill='lred')
    if kind=='bean':
        a,b=x-78,x+58;bean(a);F.ellipse(a-27,y-2,5,12,fill='white');F.dot(a-31,y+20,2.6);bean(b)
        F.path(f'M{b-24} {y+16} C{b-44} {y+16} {b-46} {y+38} {b-32} {y+44} C{b-26} {y+36} {b-22} {y+28} {b-16} {y+18} Z',fill='white');F.path(f'M{b-20} {y+14} C{b-8} {y-6} {b+8} {y-14} {b+16} {y-6} C{b+8} {y+6} {b-4} {y+10} {b-16} {y+18} Z',fill='mgreen');F.line(b-16,y+14,b+8,y-6,w=1.2)
        F.text(a,y+94,'outside') if labels else 0;F.text(b,y+94,'opened') if labels else 0
        return _parts(F,[('seed coat\n(testa)',a+10,y-62,'l'),('scar (hilum)',a-28,y-2,'l'),('tiny hole\n(micropyle)',a-32,y+20,'l'),('seed leaf\n(cotyledon)',b+30,y-38,'r'),('young shoot\n(plumule)',b+10,y-6,'r'),('young root\n(radicle)',b-30,y+38,'r')],labels,xl=a-48,xr=b+54)
    F.path(f'M{x-14} {y+82} C{x-80} {y+20} {x-72} {y-66} {x-30} {y-76} C{x} {y-82} {x+20} {y-82} {x+42} {y-72} C{x+78} {y-50} {x+70} {y+30} {x+14} {y+82} Z',fill='lred');F.path(f'M{x-14} {y+80} C{x-70} {y+20} {x-50} {y-26} {x-26} {y-22} C{x+6} {y-10} {x+8} {y+40} {x+8} {y+80} Z',fill='white');F.path(f'M{x-30} {y-4} C{x-42} {y+10} {x-36} {y+24} {x-26} {y+28} C{x-20} {y+16} {x-22} {y+4} {x-30} {y-4} Z',fill='mgreen');F.path(f'M{x-26} {y+30} C{x-32} {y+50} {x-22} {y+66} {x-12} {y+70} C{x-10} {y+54} {x-14} {y+38} {x-22} {y+30} Z',fill='mred')
    return _parts(F,[('fruit wall and\nseed coat',x+62,y-40,'r'),('food store\n(endosperm)',x+34,y-6,'r'),('seed leaf\n(scutellum)',x-2,y+22,'r'),('young shoot\n(plumule)',x-34,y+10,'l'),('young root\n(radicle)',x-24,y+52,'l')],labels,xl=x-88,xr=x+92)
@kit('biology','F.germination()')
def germination(F,y=120,words=('1','2','3','4')):
    "a bean growing in four steps"
    F.line(8,y,392,y,stroke='grey',w=2.4);sd=lambda X,Y,r=0:F.ellipse(X,Y,15,10,rot=r,fill='lred')
    sd(55,y+20);X=150;F.curve([(X+10,y+22),(X+16,y+40),(X+10,y+58)],w=3.4);sd(X,y+18,20)
    X=245;F.curve([(X,y+2),(X-2,y+34),(X+3,y+66)],w=3.4);[F.curve([(X,y+30+i*12),(X+g*12,y+38+i*12),(X+g*20,y+48+i*12)],w=1.4) for i,g in enumerate((-1,1,-1))];F.curve([(X,y+6),(X+4,y-30),(X+18,y-44),(X+26,y-32)],w=3.4,stroke='green');sd(X+28,y-24,-60)
    X=345;F.curve([(X,y+2),(X+2,y+36),(X-3,y+72)],w=3.4);[F.curve([(X,y+22+i*10),(X+g*15,y+32+i*10),(X+g*26,y+44+i*10)],w=1.4) for i,g in enumerate((-1,1,-1,1))];F.line(X,y+2,X,y-78,w=3.4,stroke='green');sd(X-13,y-38,-35);sd(X+13,y-38,35)
    for g in(-1,1):F.path(f'M{X} {y-76} C{X+g*14} {y-104} {X+g*38} {y-100} {X+g*42} {y-82} C{X+g*28} {y-72} {X+g*12} {y-70} {X} {y-76} Z',fill='mgreen')
    for q,t in zip((55,150,245,345),words):F.text(q,y+92,t,bold=True)
@kit('biology','F.plant()')
def plant(F,labels=True,x=200,y=170,extra=None):
    """whole plant with root, stem, leaves, flower; fruit and bud are drawn when their names are wanted (labels=True, or 'fruit' / 'bud' in labels)
    or with extra=['fruit','bud']"""
    ex=extra if extra is not None else ['fruit','bud'] if labels is True or labels=='letters' else labels or []
    F.line(x-120,y,x+120,y,stroke='grey',w=2);F.path(f'M{x-4} {y} C{x-5} {y-60} {x-3} {y-100} {x-2} {y-140} L{x+2} {y-140} C{x+3} {y-100} {x+5} {y-60} {x+4} {y} Z',fill='mgreen')
    F.curve([(x,y),(x+2,y+34),(x-1,y+70)],w=3.2)
    for i,(g,l) in enumerate([(-1,44),(1,46),(-1,34),(1,30)]):Y=y+10+i*12;F.curve([(x,Y),(x+g*l*.5,Y+8),(x+g*l,Y+22)],w=1.7)
    for g,Y,r in((-1,y-30,18),(1,y-52,24),(-1,y-82,28)):
        with F.at(x,Y,1,g*0,g<0):
            F.line(0,0,18,-8);F.path('M18 -8 C28 -36 66 -40 82 -26 C70 -4 40 4 18 -8 Z',fill='lgreen');F.line(18,-8,72,-24,w=1.3)
    if 'fruit' in ex:F.curve([(x+2,y-94),(x+12,y-101),(x+24,y-104)],w=2);F.circle(x+33,y-103,10,fill='mred')
    if 'bud' in ex:F.curve([(x+2,y-114),(x+16,y-121),(x+28,y-131)],w=2);F.ellipse(x+34,y-138,6,10,rot=-35,fill='mgreen')
    for a in range(0,360,60):F.ellipse(*pol(x,y-152,13,a+30),10,7,rot=a+30,fill='lred',w=1.6)
    F.circle(x,y-152,6,fill='red')
    return _parts(F,[('flower',x-16,y-158,'l'),('leaf',x-60,y-104,'l'),('stem',x+3,y-26,'r'),('root',x-28,y+21,'l'),('bud',x+39,y-140,'r'),('fruit',x+43,y-103,'r'),('leaf stalk',x+12,y-57,'r'),('soil level',x+100,y,'r')],labels,xl=x-126,xr=x+126)
@kit('biology','F.stemsection("stem",x=110,labels=False)\nF.stemsection("root",x=290,labels=False)','F.stemsection("stem")')
def stemsection(F,kind='stem',labels=True,x=200,y=95,r=80):
    "cross section of a young dicot stem or root"
    F.circle(x,y,r,fill='lgreen',w=2.6);F.circle(x,y,r-7,w=1.3)
    if kind=='stem':
        for a in range(0,360,45):
            with F.at(*pol(x,y,r*.62,a),r/80,a):F.path('M-16 0 C-14 -9 4 -10 5 -9 L5 9 C4 10 -14 9 -16 0 Z',fill='mred');F.line(5,-10,5,10,w=3);F.path('M7 -9 C18 -9 18 9 7 9 Z',fill='mblue')
        c=pol(x,y,r*.62,0);return _parts(F,[('epidermis',*pol(x,y,r-3,50),'r'),('phloem',c[0]+11*r/80,y-3,'r'),('cambium',c[0]+5*r/80,y+7,'r'),('xylem',*pol(*pol(x,y,r*.62,-45),8,135),'r'),('cortex',*pol(x,y,r*.75,158),'l'),('pith',x-5,y+4,'l')],labels,xl=x-r-20,xr=x+r+20)
    F.circle(x,y,r*.36,fill='white')
    for a in(45,135,225,315):F.circle(*pol(x,y,r*.24,a),r*.07,fill='mblue',w=1.4)
    F.rect(x-r*.06,y-r*.27,r*.12,r*.54,fill='mred',sw=1.4);F.rect(x-r*.27,y-r*.06,r*.54,r*.12,fill='mred',sw=1.4);F.rect(x-r*.055,y-r*.055,r*.11,r*.11,fill='mred',stroke='none')
    for a in range(10,360,30):F.seg(pol(x,y,r,a),pol(x,y,r+15,a+4),w=1.4)
    return _parts(F,[('root hair',*pol(x,y,r+12,41),'r'),('epidermis',*pol(x,y,r-3,15),'r'),('phloem',*pol(x,y,r*.26,-45),'r'),('cortex',*pol(x,y,r*.65,150),'l'),('xylem',x-r*.2,y,'l')],labels,xl=x-r-26,xr=x+r+26)
def _torso(F,x,y,fill='white'):
    "head and upper body, about 150 wide, 270 high; y = top of the head"
    F.path(f'M{x-13} {y+72} C{x-14} {y+84} {x-22} {y+90} {x-44} {y+96} C{x-66} {y+102} {x-74} {y+116} {x-76} {y+140} L{x-82} {y+262} M{x+13} {y+72} C{x+14} {y+84} {x+22} {y+90} {x+44} {y+96} C{x+66} {y+102} {x+74} {y+116} {x+76} {y+140} L{x+82} {y+262} M{x-56} {y+140} C{x-52} {y+180} {x-48} {y+205} {x-54} {y+262} M{x+56} {y+140} C{x+52} {y+180} {x+48} {y+205} {x+54} {y+262}');F.path(f'M{x} {y} C{x+34} {y} {x+36} {y+36} {x+26} {y+58} C{x+18} {y+76} {x-18} {y+76} {x-26} {y+58} C{x-36} {y+36} {x-34} {y} {x} {y} Z',fill=fill)
@kit('biology','F.digestive()')
def digestive(F,labels=True,x=200,y=10):
    "food canal in the body, seen from the front (the liver on the left of the paper)"
    _torso(F,x,y);F.path(f'M{x-11} {y+50} Q{x} {y+44} {x+11} {y+50} Q{x} {y+62} {x-11} {y+50} Z',fill='mred',w=1.6);F.path(f'M{x-3} {y+58} L{x-3} {y+128} C{x-2} {y+136} {x+4} {y+138} {x+8} {y+138} M{x+3} {y+58} L{x+3} {y+122}',w=1.8)
    F.path(f'M{x+3} {y+122} C{x+4} {y+132} {x+14} {y+122} {x+24} {y+120} C{x+46} {y+118} {x+42} {y+162} {x+14} {y+166} C{x+2} {y+167} {x-6} {y+164} {x-12} {y+160} L{x-12} {y+151} C{x-2} {y+154} {x+6} {y+150} {x+8} {y+138} C{x+4} {y+136} {x-3} {y+134} {x-3} {y+126} Z',fill='mred')
    F.path(f'M{x-44} {y+122} C{x-30} {y+112} {x+2} {y+120} {x+14} {y+126} C{x-2} {y+138} {x-20} {y+140} {x-40} {y+152} C{x-48} {y+144} {x-48} {y+132} {x-44} {y+122} Z',fill='lred')
    F.path(f'M{x-12} {y+156} C{x-28} {y+158} {x-24} {y+172} {x-12} {y+170}',w=6);F.path(f'M{x-12} {y+156} C{x-28} {y+158} {x-24} {y+172} {x-12} {y+170}',w=3,stroke='lblue')
    d=f'M{x-32} {y+232} L{x-32} {y+186} C{x-32} {y+178} {x-28} {y+177} {x-20} {y+178} L{x+22} {y+176} C{x+33} {y+175} {x+34} {y+180} {x+34} {y+188} L{x+34} {y+226} C{x+34} {y+240} {x+6} {y+234} {x+3} {y+246} L{x+2} {y+264}'
    F.path(d,w=14);F.path(d,w=10.4,stroke='lblue')
    d=f'M{x-12} {y+192} C{x+34} {y+184} {x+28} {y+202} {x} {y+200} C{x-30} {y+198} {x-26} {y+212} {x} {y+210} C{x+32} {y+208} {x+26} {y+222} {x+2} {y+220} C{x-28} {y+218} {x-18} {y+232} {x-30} {y+229}'
    F.path(d,w=8.4);F.path(d,w=5,stroke='white')
    F.path(f'M{x-34} {y+238} L{x-34} {y+246}',w=4)
    return _parts(F,[('mouth',x+9,y+51,'r'),('gullet\n(oesophagus)',x+3,y+96,'r'),('stomach',x+30,y+140,'r'),('small intestine',x+16,y+209,'r'),('rectum',x+4,y+250,'r'),('liver',x-34,y+132,'l'),('large intestine',x-34,y+196,'l'),('appendix',x-33,y+242,'l'),('anus',x+2,y+266,'l')],labels,xl=x-96,xr=x+96)
@kit('biology','F.heart()')
def heart(F,labels=True,x=200,y=130):
    "heart cut open, from the front (its right side is on the left of the paper); arrows: way of the blood"
    F.path(f'M{x-22} {y-60} C{x-22} {y-104} {x+32} {y-104} {x+32} {y-62} L{x+14} {y-58} C{x+14} {y-82} {x-4} {y-82} {x-4} {y-58} Z',fill='lred');F.path(f'M{x-76} {y-104} L{x-76} {y-40} L{x-56} {y-40} L{x-56} {y-104}',fill='lblue');F.path(f'M{x-76} {y+30} L{x-76} {y+92} L{x-56} {y+92} L{x-56} {y+30}',fill='lblue')
    F.path(f'M{x-60} {y-62} C{x-100} {y-60} {x-98} {y+10} {x-70} {y+40} C{x-44} {y+72} {x-2} {y+94} {x+24} {y+104} C{x+62} {y+90} {x+92} {y+40} {x+90} {y-10} C{x+90} {y-50} {x+64} {y-68} {x+34} {y-62} Z',fill='white',w=2.6)
    F.path(f'M{x-58} {y-50} C{x-84} {y-48} {x-84} {y-12} {x-70} {y-6} L{x-16} {y-6} L{x-14} {y-48} Z',fill='lblue');F.path(f'M{x-66} {y+6} L{x-14} {y+6} L{x+6} {y+76} C{x-22} {y+66} {x-56} {y+40} {x-66} {y+6} Z',fill='lblue')
    F.path(f'M{x+4} {y-48} L{x+50} {y-50} C{x+76} {y-46} {x+76} {y-14} {x+68} {y-6} L{x+4} {y-6} Z',fill='lred');F.path(f'M{x+8} {y+6} L{x+66} {y+6} C{x+66} {y+36} {x+52} {y+66} {x+28} {y+82} Z',fill='lred')
    F.path(f'M{x-26} {y+6} L{x-14} {y-64} C{x-6} {y-92} {x+40} {y-100} {x+72} {y-96} L{x+72} {y-78} C{x+40} {y-82} {x+10} {y-78} {x+4} {y-58} L{x-8} {y+6}',fill='lblue')
    for a,b in((x+78,y-40),(x+80,y-22)):F.rect(a-8,b-6,34,12,fill='lred')
    for X in(-52,34):F.path(f'M{x+X-6} {y-6} L{x+X+4} {y+8} L{x+X+14} {y-6}',w=2)
    F.arrow(x-66,y-92,x-66,y-54,stroke='blue',size=9);F.arrow(x-50,y-34,x-50,y+30,stroke='blue',size=9);F.arrow(x-16,y+2,x-6,y-52,stroke='blue',size=9);F.arrow(x+98,y-31,x+60,y-31,stroke='red',size=9);F.arrow(x+40,y-28,x+36,y+40,stroke='red',size=9)
    return _parts(F,[('main vein\n(vena cava)',x-72,y-80,'l'),('right atrium',x-70,y-26,'l'),('valve',x-52,y+1,'l'),('right ventricle',x-48,y+26,'l'),('pulmonary\nartery',x+64,y-88,'r'),('pulmonary vein',x+94,y-19,'r'),('left atrium',x+62,y-14,'r'),('left ventricle',x+54,y+30,'r'),('thick wall',x+66,y+58,'r'),('aorta',x+4,y-92,'r')],labels,xl=x-104,xr=x+112,y0=y-118)
@kit('biology','F.lungs()')
def lungs(F,labels=True,x=200,y=15):
    "windpipe, lungs and diaphragm"
    for g in(-1,1):
        with F.at(x,y,1,0,g<0):
            F.path('M22 62 C38 26 74 66 82 120 C88 160 84 176 74 180 C52 166 34 164 20 170 C14 140 14 100 22 62 Z' if g>0 else 'M22 62 C38 26 74 66 82 120 C88 160 84 176 74 180 C52 164 30 164 14 168 C12 140 14 100 22 62 Z',fill='lred')
            F.path('M0 64 L0 74 C18 84 26 92 34 104 M30 98 C44 96 54 98 62 106 M34 104 C36 124 44 136 56 146 M35 112 C28 126 28 138 30 148 M48 98 C54 88 54 84 52 78 M42 128 C54 126 62 128 68 134',w=2.6)
    F.path(f'M{x-8} {y} L{x-8} {y+72} L{x} {y+80} L{x+8} {y+72} L{x+8} {y}',fill='white')
    for i in range(7):F.line(x-8,y+6+i*9,x+8,y+6+i*9,w=1.5)
    for a,b in((x+66,y+108),(x+60,y+149),(x+30,y+151),(x+71,y+136),(x-66,y+108),(x-60,y+149)):
        for t in(0,120,240):F.circle(*pol(a,b,4,t),3.6,fill='white',w=1.2)
    F.curve([(x-96,y+206),(x-54,y+182),(x,y+184),(x+54,y+182),(x+96,y+206)],w=4,stroke='red')
    return _parts(F,[('windpipe\n(trachea)',x+8,y+20,'r'),('bronchus',x+20,y+86,'r'),('bronchiole',x+56,y+100,'r'),('air sacs\n(alveoli)',x+70,y+140,'r'),('lung',x-56,y+88,'l'),('diaphragm',x-70,y+189,'l')],labels,xl=x-104,xr=x+104)
@kit('biology','F.eye()')
def eye(F,labels=True,x=190,y=110,r=78):
    "section through the eye, the front on the left"
    F.path(f'M{x+r-4} {y+8} L{x+r+42} {y+24} L{x+r+38} {y+44} L{x+r-12} {y+32} Z',fill='mred');F.path(_arcd(x-r*.72,y,30,42,90,270)+f' L{x-r*.6} {y} Z',fill='lblue');F.circle(x,y,r,fill='white',w=3);F.arc(x,y,r-6,-128,128,stroke='red',w=2);F.arc(x,y,r-11,-112,112,w=2.4,stroke='ink')
    F.path(_arcd(x-r*.72,y,30,42,90,270),fill='lblue');F.polygon([(x-r*.72,y-41),(x-r*.6,y-41),(x-r*.6,y+41),(x-r*.72,y+41)],fill='lblue',stroke='none')
    for g in(-1,1):F.path(f'M{x-r*.72} {y+g*46} L{x-r*.62} {y+g*12}',w=6,stroke='green');F.ellipse(x-r*.46,y+g*40,9,7,fill='mred',w=1.6);F.line(x-r*.42,y+g*34,x-r*.4,y+g*24,w=1.3)
    F.ellipse(x-r*.42,y,13,27,fill='mblue')
    return _parts(F,[('cornea',x-r*.72-28,y-14,'l'),('pupil',x-r*.64,y,'l'),('iris',x-r*.68,y+27,'l'),('ciliary muscle',x-r*.48,y+42,'l'),('lens',x-r*.36,y-14,'r'),('retina',*pol(x,y,r-11,40),'r'),('choroid',*pol(x,y,r-6,55),'r'),('sclera (white)',*pol(x,y,r,72),'r')],_without(labels,['optic nerve']),xl=x-r*.72-44,xr=x+r+24,y0=4),_setuplab(F,labels,[('optic nerve',x+r+22,y+36,x+r+18,y+72)],8)
@kit('biology','F.ear()')
def ear(F,labels=True,x=190,y=100):
    "parts of the ear: outer, middle and inner"
    F.path(f'M{x-88} {y+18} C{x-104} {y+50} {x-120} {y+66} {x-136} {y+48} C{x-150} {y+20} {x-172} {y-20} {x-150} {y-56} C{x-126} {y-86} {x-84} {y-66} {x-86} {y-14} Z',fill='lred');F.curve([(x-98,y-30),(x-112,y-56),(x-138,y-46),(x-144,y-12),(x-128,y+20)],w=1.6)
    F.path(f'M{x-88} {y-14} C{x-60} {y-20} {x-30} {y-12} {x-8} {y-18} L{x-2} {y+18} C{x-30} {y+22} {x-60} {y+12} {x-88} {y+18} Z',fill='white');F.path(f'M{x-6} {y-34} L{x+58} {y-34} L{x+58} {y+26} L{x+28} {y+26} L{x+40} {y+86} L{x+22} {y+86} L{x+8} {y+26} L{x} {y+26} Z',fill='lblue');F.line(x-8,y-20,x,y+20,w=4.4,stroke='red')
    F.path(f'M{x-3} {y+4} L{x+8} {y-20} L{x+16} {y-18}',w=4.6);F.path(f'M{x+14} {y-24} L{x+30} {y-20} L{x+32} {y-2}',w=4.6);F.path(f'M{x+32} {y-4} L{x+54} {y-9} L{x+54} {y+5} Z',w=2.4,fill='white')
    for r,a in((0,16),(62,16),(118,15)):F.ellipse(x+74+14*cos(radians(r)),y-40-10*sin(radians(r))+(6 if r==0 else 0),8,18,rot=-r+20,w=3.2)
    F.circle(x+76,y-14,14,fill='mred');P=[pol(x+92,y+20,26-24*i/40,170-i*22) for i in range(41)];F.circle(x+92,y+20,27,fill='mred');F.curve(P[::2],w=2.2);F.path(f'M{x+104} {y-10} C{x+126} {y-14} {x+134} {y-26} {x+152} {y-28} L{x+152} {y-14} C{x+138} {y-10} {x+130} {y+2} {x+118} {y+8} Z',fill='lgreen')
    return _setuplab(F,labels,[('pinna',x-140,y+44,x-140,y+84),('ear canal',x-50,y,x-60,y+48),('ear drum',x-3,y+14,x-30,y+72),('small bones\n(ossicles)',x+12,y-20,x-18,y-66),('semicircular\ncanals',x+78,y-58,x+74,y-92),('auditory nerve',x+145,y-26,x+150,y-54),('cochlea',x+106,y+40,x+146,y+58),('Eustachian\ntube',x+34,y+72,x+66,y+92)])
@kit('biology','F.tooth()')
def tooth(F,labels=True,x=200,y=10):
    "section through a back tooth"
    F.path(f'M{x-92} {y+78} C{x-70} {y+66} {x-56} {y+72} {x-46} {y+86} L{x+46} {y+86} C{x+56} {y+72} {x+70} {y+66} {x+92} {y+78} L{x+92} {y+118} L{x-92} {y+118} Z',fill='mred');F.rect(x-92,y+112,184,96,fill='lgrey');F.dots([(x-92,y+114),(x+92,y+114),(x+92,y+206),(x-92,y+206)],gap=13,r=1.3)
    out=f'M{x-48} {y+84} C{x-62} {y+40} {x-54} {y+6} {x-30} {y+8} C{x-16} {y+8} {x-10} {y+18} {x} {y+18} C{x+10} {y+18} {x+16} {y+8} {x+30} {y+8} C{x+54} {y+6} {x+62} {y+40} {x+48} {y+84} C{x+48} {y+130} {x+42} {y+168} {x+30} {y+188} C{x+20} {y+180} {x+16} {y+140} {x} {y+136} C{x-16} {y+140} {x-20} {y+180} {x-30} {y+188} C{x-42} {y+168} {x-48} {y+130} {x-48} {y+84} Z'
    F.path(out,fill='white',w=2.6);F.path(f'M{x-48} {y+84} C{x-48} {y+130} {x-42} {y+168} {x-30} {y+188} C{x-20} {y+180} {x-16} {y+140} {x} {y+136} C{x+16} {y+140} {x+20} {y+180} {x+30} {y+188} C{x+42} {y+168} {x+48} {y+130} {x+48} {y+84} Z',fill='mgrey',w=2.6);F.path(f'M{x-44} {y+84} C{x-46} {y+46} {x-42} {y+24} {x-28} {y+24} C{x-14} {y+24} {x-10} {y+34} {x} {y+34} C{x+10} {y+34} {x+14} {y+24} {x+28} {y+24} C{x+42} {y+24} {x+46} {y+46} {x+44} {y+84} C{x+44} {y+124} {x+38} {y+160} {x+31} {y+182} C{x+22} {y+172} {x+20} {y+134} {x} {y+130} C{x-20} {y+134} {x-22} {y+172} {x-31} {y+182} C{x-38} {y+160} {x-44} {y+124} {x-44} {y+84} Z',fill='lblue',w=1.6)
    F.path(f'M{x-22} {y+92} C{x-26} {y+64} {x-24} {y+52} {x-18} {y+52} C{x-10} {y+52} {x-8} {y+60} {x} {y+60} C{x+8} {y+60} {x+10} {y+52} {x+18} {y+52} C{x+24} {y+52} {x+26} {y+64} {x+22} {y+92} C{x+28} {y+124} {x+32} {y+152} {x+31} {y+182} C{x+26} {y+150} {x+18} {y+118} {x} {y+112} C{x-18} {y+118} {x-26} {y+150} {x-31} {y+182} C{x-32} {y+152} {x-28} {y+124} {x-22} {y+92} Z',fill='mred',w=1.6)
    F.path(f'M{x-31} {y+182} C{x-32} {y+192} {x-34} {y+200} {x-38} {y+208} M{x+31} {y+182} C{x+32} {y+192} {x+34} {y+200} {x+38} {y+208}',stroke='red',w=2.6)
    r=_parts(F,[('enamel',x+46,y+22,'r'),('dentine',x+38,y+52,'r'),('pulp cavity',x+16,y+82,'r'),('gum',x+76,y+92,'r'),('cement',x+44,y+128,'r'),('jaw bone',x+74,y+156,'r'),('nerve and\nblood vessels',x+35,y+203,'r')],labels,xl=x-100,xr=x+108)
    if labels is True:
        for a,b,t in((y+8,y+78,'crown'),(y+84,y+190,'root')):F.path(f'M{x-102} {a} L{x-108} {a} L{x-108} {b} L{x-102} {b}',w=1.6);F.text(x-116,(a+b)/2,t,anchor='end',bold=True)
    return r
@kit('biology','F.kidney()')
def kidney(F,labels=True,x=180,y=100):
    "kidney cut open"
    F.path(f'M{x+20} {y-84} C{x-60} {y-92} {x-84} {y-30} {x-80} {y+10} C{x-76} {y+70} {x-30} {y+94} {x+20} {y+80} C{x+58} {y+68} {x+50} {y+30} {x+30} {y+18} C{x+20} {y+8} {x+20} {y-12} {x+32} {y-22} C{x+56} {y-40} {x+56} {y-78} {x+20} {y-84} Z',fill='lred',w=2.6);F.path(f'M{x+12} {y-64} C{x-44} {y-70} {x-62} {y-28} {x-60} {y+8} C{x-56} {y+52} {x-20} {y+72} {x+14} {y+62} C{x+34} {y+54} {x+24} {y+30} {x+10} {y+18} L{x+10} {y-20} C{x+30} {y-34} {x+34} {y-58} {x+12} {y-64} Z',fill='mred',w=1.5)
    for a,b,c in((95,42,20),(135,46,20),(175,46,20),(215,46,20),(258,42,20)):
        m=(x-6,y);F.polygon([pol(*m,18,a),pol(*m,b+12,a-14),pol(*m,b+12,a+14)],fill='white',w=1.5)
    F.path(f'M{x-22} {y-22} C{x-34} {y-6} {x-34} {y+10} {x-20} {y+26} C{x-4} {y+36} {x+22} {y+26} {x+42} {y+34} C{x+54} {y+44} {x+54} {y+70} {x+54} {y+112} L{x+66} {y+112} C{x+66} {y+60} {x+68} {y+30} {x+44} {y+18} C{x+20} {y+10} {x+8} {y-14} {x-22} {y-22} Z',fill='white');F.path(f'M{x+24} {y-6} L{x+100} {y-22}',w=9);F.path(f'M{x+24} {y-6} L{x+99} {y-21.8}',w=5.4,stroke='mred');F.path(f'M{x+26} {y+8} L{x+100} {y}',w=11);F.path(f'M{x+26} {y+8} L{x+99} {y+.1}',w=7.4,stroke='mblue')
    return _parts(F,[('cortex',x-68,y-18,'l'),('medulla',x-50,y+14,'l'),('pyramid',x-44,y+36,'l'),('renal artery',x+92,y-20,'r'),('renal vein',x+92,y+2,'r'),('pelvis',x-14,y+18,'l'),('ureter',x+62,y+84,'r')],labels,xl=x-94,xr=x+112)
@kit('biology','F.body()')
def body(F,labels=True,x=200,y=8):
    "simple outline of a person with parts of the body; labels: list of parts or dict to change words"
    F.circle(x,y+26,24,fill='lgrey');F.path(f'M{x-8} {y+48} L{x-8} {y+58} C{x-30} {y+60} {x-38} {y+66} {x-42} {y+80} L{x-66} {y+150} C{x-70} {y+162} {x-58} {y+166} {x-54} {y+154} L{x-30} {y+96} L{x-28} {y+150} L{x-34} {y+258} L{x-50} {y+266} C{x-52} {y+272} {x-48} {y+274} {x-44} {y+274} L{x-16} {y+274} L{x-14} {y+262} L{x} {y+166} L{x+14} {y+262} L{x+16} {y+274} L{x+44} {y+274} C{x+48} {y+274} {x+52} {y+272} {x+50} {y+266} L{x+34} {y+258} L{x+28} {y+150} L{x+30} {y+96} L{x+54} {y+154} C{x+58} {y+166} {x+70} {y+162} {x+66} {y+150} L{x+42} {y+80} C{x+38} {y+66} {x+30} {y+60} {x+8} {y+58} L{x+8} {y+48}',fill='lgrey')
    F.arc(x,y+26,24,0,360,w=2);F.dot(x-8,y+22,2.4);F.dot(x+8,y+22,2.4);F.arc(x,y+30,9,215,325,w=1.7);F.line(x,y+24,x,y+30,w=1.4)
    return _parts(F,[('head',x-20,y+14,'l'),('neck',x-7,y+53,'l'),('chest',x-14,y+86,'l'),('elbow',x-52,y+112,'l'),('hand',x-62,y+158,'l'),('knee',x-22,y+212,'l'),('foot',x-40,y+270,'l'),('eye',x+9,y+22,'r'),('mouth',x+5,y+38,'r'),('shoulder',x+36,y+66,'r'),('arm',x+48,y+98,'r'),('belly',x+14,y+126,'r'),('leg',x+24,y+184,'r'),('toes',x+44,y+270,'r')],labels,xl=x-86,xr=x+86)
@kit('biology','F.organs()')
def organs(F,labels=True,x=200,y=10):
    "where the main organs lie in the body: brain, lungs, heart, liver, stomach, kidneys, intestines"
    _torso(F,x,y);F.path(f'M{x-22} {y+30} C{x-28} {y+6} {x+28} {y+6} {x+22} {y+30} C{x+14} {y+38} {x-14} {y+38} {x-22} {y+30} Z',fill='mred');F.curve([(x-14,y+22),(x-6,y+16),(x,y+24),(x+8,y+16),(x+14,y+24)],w=1.3);F.line(x,y+74,x,y+106,w=5)
    for g in(-1,1):F.path(f'M{x+g*6} {y+108} C{x+g*18} {y+92} {x+g*42} {y+112} {x+g*46} {y+156} C{x+g*32} {y+150} {x+g*18} {y+152} {x+g*6} {y+156} Z',fill='lblue')
    F.path(f'M{x-6} {y+128} C{x+4} {y+118} {x+24} {y+124} {x+22} {y+138} C{x+20} {y+150} {x+12} {y+156} {x+8} {y+160} C{x-6} {y+152} {x-12} {y+138} {x-6} {y+128} Z',fill='mred');F.path(f'M{x-46} {y+162} C{x-20} {y+156} {x+4} {y+160} {x+10} {y+166} C{x-4} {y+178} {x-22} {y+182} {x-42} {y+192} C{x-50} {y+182} {x-50} {y+170} {x-46} {y+162} Z',fill='mgreen');F.path(f'M{x+14} {y+166} C{x+36} {y+156} {x+46} {y+176} {x+34} {y+190} C{x+24} {y+200} {x+4} {y+196} {x-4} {y+190} C{x+8} {y+190} {x+14} {y+182} {x+14} {y+166} Z',fill='lred')
    F.rect(x-36,y+206,72,48,r=14,fill='lred')
    for i in range(4):F.curve([(x-28,y+214+i*10),(x-10,y+219+i*10),(x+10,y+212+i*10),(x+28,y+217+i*10)],w=1.6)
    return _parts(F,[('brain',x+14,y+18,'r'),('windpipe',x+2,y+92,'r'),('heart',x+16,y+136,'r'),('stomach',x+32,y+178,'r'),('lung',x-34,y+126,'l'),('liver',x-34,y+172,'l'),('intestines',x-26,y+232,'l')],labels,xl=x-94,xr=x+94)
@kit('biology','F.neuron()')
def neuron(F,labels=True,x=70,y=80):
    "nerve cell"
    F.line(x+20,y,x+232,y,w=3)
    for i in range(5):F.rect(x+42+i*36,y-9,30,18,r=8,fill='lblue')
    for a in(20,75,130,180,230,285,335):
        if a!=20 and a!=335:P=pol(x,y,48,a);F.line(x,y,*P,w=4);F.seg(P,pol(*P,16,a+30));F.seg(P,pol(*P,16,a-30))
    F.circle(x,y,25,fill='lred');F.circle(x,y,10,fill='mred')
    for a in(-45,-15,15,45):P=pol(x+232,y,34,a);F.line(x+232,y,*P);F.dot(*P,4)
    return _setuplab(F,labels,[('nucleus',x+4,y+6,x+46,y+52),('dendrite',x+12,y-46,x+66,y-52),('axon',x+75,y,x+110,y+38),('fatty sheath\n(myelin)',x+165,y-8,x+165,y-46),('nerve ending',x+257,y+24,x+250,y+54)])
@kit('biology','F.microbe("amoeba",x=105,labels=True)\nF.microbe("bacterium",x=300,y=70)','F.microbe("paramecium")')
def microbe(F,kind='amoeba',labels=True,x=200,y=70):
    "amoeba, paramecium, bacterium"
    if kind=='amoeba':
        F.curve([(x-60,y-10),(x-34,y-26),(x-22,y-52),(x-6,y-28),(x+24,y-40),(x+30,y-16),(x+62,y-8),(x+34,y+10),(x+36,y+38),(x+8,y+24),(x-18,y+44),(x-28,y+16)],closed=True,fill='lgrey');F.circle(x-6,y,10,fill='mred');F.circle(x+18,y-14,7,fill='white',w=1.5);F.circle(x+14,y+12,6,fill='mgreen',w=1.5)
        P=[('false foot',x-20,y-46,x-30,y-68),('nucleus',x-10,y+4,x-46,y+62),('food vacuole',x+14,y+15,x+44,y+58),('water vacuole',x+20,y-18,x+48,y-60)]
    elif kind=='bacterium':
        F.rect(x-48,y-22,96,44,r=22,fill='mgreen');F.rect(x-42,y-16,84,32,r=16,fill='lgreen',sw=1.5);F.curve([(x-24,y),(x-10,y-9),(x,y+7),(x+12,y-8),(x+26,y+3),(x+8,y+9),(x-14,y+7)],closed=True,w=1.8,stroke='red');F.curve([(x+48,y),(x+58,y-8),(x+68,y+6),(x+78,y-6),(x+88,y+4)])
        P=[('cell wall',x-10,y-21,x+16,y-46),('DNA',x+12,y+7,x-10,y+46),('flagellum',x+72,y+2,x+62,y+34)]
    else:
        F.path(f'M{x-90} {y} C{x-84} {y-36} {x-20} {y-44} {x+50} {y-34} C{x+88} {y-26} {x+96} {y-6} {x+92} {y+4} C{x+80} {y+30} {x+20} {y+40} {x-30} {y+36} C{x-66} {y+32} {x-88} {y+20} {x-90} {y} Z',fill='lgrey')
        E=[(x+91*cos(radians(a)),y-1-37*sin(radians(a)),a) for a in range(0,360,12)]
        for a,b,t in E:F.line(a,b,a+9*cos(radians(t)),b-9*sin(radians(t)),w=1.3)
        F.path(f'M{x-30} {y+35} C{x-20} {y+20} {x-4} {y+16} {x+8} {y+14}',w=2.4);F.ellipse(x+14,y-6,15,10,fill='mred');F.dot(x+12,y+11,4);F.circle(x-58,y-4,9,fill='white',w=1.6);F.circle(x+62,y-6,9,fill='white',w=1.6);F.circle(x-26,y-10,7,fill='mgreen',w=1.5)
        P=[('cilia',x-78,y-29,x-112,y-46),('large nucleus',x+14,y-10,x+48,y-62),('mouth groove',x-22,y+24,x-60,y+62),('small nucleus',x+13,y+12,x+50,y+62),('water vacuole',x+66,y-8,x+112,y-40),('food vacuole',x-28,y-12,x-46,y-66)]
    _setuplab(F,labels,P)
    return F.text(x,y+(82 if kind=='amoeba' else 74),kind,bold=True) if labels else None
# ==================================================================== small pictures
_IC={}
def _ic(n):
    def f(g):_IC[n]=g;return g
    return f
# every picture stands in the square -50..50
@_ic('grass')
def _(F):
    for a,b,c in((-30,-44,8),(-14,-20,-10),(0,2,-34),(14,24,-14),(28,42,6)):F.path(f'M{a-5} 40 Q{a} 0 {b} {c} Q{a+8} 6 {a+5} 40 Z',fill='mgreen')
@_ic('maize')
def _(F):
    F.path('M0 44 C-26 24 -22 -30 0 -46 C22 -30 26 24 0 44 Z',fill='lred');F.path('M-8 -34 L-8 34 M0 -44 L0 42 M8 -34 L8 34 M-17 -14 L17 -14 M-19 -2 L19 -2 M-19 10 L19 10 M-16 22 L16 22 M-15 -26 L15 -26',w=1.2);F.path('M0 46 C-40 30 -38 -2 -30 -18 C-24 8 -12 30 0 46 Z',fill='mgreen');F.path('M0 46 C40 30 38 -2 30 -18 C24 8 12 30 0 46 Z',fill='mgreen')
@_ic('tree')
def _(F):F.path('M-7 46 L-5 6 L5 6 L7 46 Z',fill='mred');F.curve([(-34,8),(-42,-14),(-24,-32),(0,-44),(26,-32),(42,-12),(32,8),(0,14)],closed=True,fill='mgreen')
@_ic('leaf')
def _(F):F.path('M-34 30 C-40 -20 0 -40 40 -36 C40 10 10 40 -34 30 Z',fill='mgreen');F.path('M-44 40 L24 -22 M-14 12 L-14 -12 M4 -4 L4 -24 M-10 8 L14 10',w=1.6)
@_ic('sun')
def _(F):
    F.circle(0,0,20,fill='lred')
    for a in range(0,360,45):F.seg(pol(0,0,27,a),pol(0,0,42,a),w=2.6)
@_ic('cloud')
def _(F):F.path('M-30 18 C-50 18 -48 -8 -28 -8 C-28 -30 6 -34 12 -14 C30 -24 46 -8 38 4 C46 14 36 18 28 18 Z',fill='lblue')
@_ic('rain')
def _(F):
    with F.at(0,-12):_IC['cloud'](F)
    for x in(-22,-4,14,30):F.line(x,16,x-7,34,stroke='blue',w=2.6)
@_ic('goat')
def _(F):
    F.path('M-30 -4 C-20 -14 8 -12 18 -10 L26 -28 C28 -36 40 -34 42 -24 L48 -14 C46 -8 38 -10 34 -10 L28 8 C24 14 20 14 18 14 L18 40 L12 40 L10 16 L-16 16 L-20 40 L-26 40 L-26 14 C-36 8 -34 2 -30 -4 Z',fill='lgrey');F.path('M30 -32 C24 -44 18 -44 14 -42 M36 -32 C34 -44 28 -48 24 -48 M42 -10 L42 0 M-32 -2 L-40 -10');F.dot(38,-24,2)
@_ic('cow')
def _(F):
    F.path('M-36 -14 C-20 -20 10 -18 20 -16 L28 -26 C36 -30 46 -24 46 -12 C46 -4 40 -2 34 -4 L24 10 L22 40 L14 40 L12 14 L-18 14 L-22 40 L-30 40 L-32 10 C-40 2 -40 -8 -36 -14 Z',fill='lgrey');F.path('M30 -28 C26 -36 28 -40 32 -42 M40 -28 C44 -36 42 -40 38 -42 M-37 -12 C-46 -4 -42 12 -44 20 M-14 14 C-12 22 0 22 2 14');F.path('M-22 -17 C-24 -4 -8 -4 -6 -18 Z',fill='grey',w=1);F.dot(38,-17,2)
@_ic('hen')
def _(F):F.path('M-40 -22 C-34 6 -18 10 -4 4 C6 -2 10 -16 14 -28 C18 -38 32 -36 32 -24 C32 -10 34 10 14 20 C-6 30 -34 18 -40 -22 Z',fill='lred');F.path('M32 -28 L44 -24 L32 -20 Z',fill='mgrey');F.path('M16 -34 C16 -44 22 -42 22 -38 C24 -46 30 -42 28 -34',fill='red',w=1.5);F.path('M-6 24 L-6 42 L-14 42 M-6 42 L4 42 M6 23 L6 42 L-2 42 M6 42 L16 42 M-20 4 C-12 14 2 12 8 4');F.dot(25,-27,2.2)
@_ic('hawk')
def _(F):F.path('M0 -10 C-10 -34 -34 -40 -48 -32 C-40 -26 -36 -12 -26 -2 C-18 4 -10 4 -8 4 L-14 30 L0 24 L14 30 L8 4 C10 4 18 4 26 -2 C36 -12 40 -26 48 -32 C34 -40 10 -34 0 -10 Z',fill='mgrey');F.circle(0,-12,8,fill='white');F.path('M-3 -8 L0 0 L3 -8 Z',fill='ink',w=1);F.path('M-36 -28 L-24 -8 M-26 -28 L-16 -4 M36 -28 L24 -8 M26 -28 L16 -4',w=1.4)
@_ic('snake')
def _(F):
    P=[(-44,28),(-28,14),(-10,28),(8,34),(20,18),(2,4),(-14,-8),(0,-24),(20,-26),(34,-28)];F.curve(P,w=12);F.curve(P,w=8,stroke='mgreen');F.ellipse(36,-29,9,7,fill='mgreen');F.dot(38,-31,1.8);F.path('M45 -28 L52 -27 L55 -31 M52 -27 L55 -24',w=1.4,stroke='red')
@_ic('frog')
def _(F):F.path('M-34 26 C-36 2 -14 -14 6 -18 C12 -32 26 -28 26 -18 C38 -14 40 -2 28 2 C20 6 18 14 18 26 Z',fill='mgreen');F.path('M-34 26 C-46 8 -22 -4 -14 12 L-26 28 L-6 28 M18 26 L30 28');F.circle(20,-20,5,fill='white',w=1.6);F.dot(21,-20,2)
@_ic('lizard')
def _(F):F.path('M-46 20 C-30 4 -20 -2 -6 -4 C10 -8 18 -12 26 -16 C36 -22 46 -12 38 -6 C30 0 18 6 6 8 C-10 10 -24 8 -46 20 Z',fill='mgreen');F.path('M12 4 L22 18 L30 18 M8 -8 L2 -22 L-6 -22 M-14 6 L-10 22 L-2 22 M-16 -2 L-26 -14 L-34 -12');F.dot(33,-12,2)
@_ic('grasshopper')
def _(F):F.path('M-40 6 C-20 -10 14 -14 24 -12 C36 -12 40 0 32 6 C14 12 -20 12 -40 6 Z',fill='mgreen');F.path('M-8 6 L-24 -24 L-34 26 L-42 26 M8 9 L4 26 L-2 26 M20 8 L22 26 L28 26 M32 -10 C38 -24 44 -28 50 -28 M30 -11 C34 -26 38 -32 44 -34 M-30 2 C-10 -4 6 -4 16 -10');F.dot(31,-5,2)
@_ic('rat')
def _(F):F.path('M-24 14 C-26 -14 6 -18 20 -4 C30 -6 44 6 46 12 C40 18 -10 20 -24 14 Z',fill='mgrey');F.path('M-24 12 C-36 16 -40 4 -50 10 M-10 17 L-14 24 M22 17 L24 24');F.circle(20,-8,6,fill='white',w=1.6);F.dot(33,4,2);F.path('M44 14 L36 20 M44 14 L40 22',w=1)
@_ic('fish')
def _(F):F.path('M-24 0 C-8 -24 24 -20 40 0 C24 20 -8 24 -24 0 Z',fill='mblue');F.path('M-24 0 L-44 -18 L-40 0 L-44 18 Z',fill='mblue');F.path('M16 -12 C10 -4 10 4 16 12 M0 -16 L8 -26 L14 -17');F.dot(26,-3,2.4)
@_ic('mosquito')
def _(F):F.ellipse(-14,10,24,5,rot=25,fill='mgrey');F.circle(8,-2,7,fill='mgrey');F.circle(18,-6,5,fill='mgrey');F.line(22,-4,38,12);F.path('M6 -8 C-6 -36 -30 -38 -36 -28 C-30 -18 -12 -10 6 -8 Z',fill='white',w=1.5);F.path('M8 4 L16 18 L12 38 M4 4 L2 20 L-6 38 M12 2 L26 14 L28 36 M20 -10 L30 -20 M18 -10 L24 -24',w=1.5)
@_ic('housefly')
def _(F):F.ellipse(-8,6,18,12,rot=0,fill='mgrey');F.circle(16,2,9,fill='mred');F.path('M4 -2 C-10 -30 -36 -26 -42 -14 C-34 -4 -10 2 4 -2 Z',fill='white',w=1.6);F.path('M-14 16 L-22 34 M-4 18 L-4 36 M6 16 L14 34',w=1.7)
@_ic('person')
def _(F):F.circle(0,-34,12,fill='lgrey');F.path('M-14 -20 L14 -20 C22 -20 24 -14 24 -8 L24 12 L16 12 L16 -6 L14 -6 L12 46 L2 46 L0 14 L-2 46 L-12 46 L-14 -6 L-16 -6 L-16 12 L-24 12 L-24 -8 C-24 -14 -22 -20 -14 -20 Z',fill='lgrey')
@_ic('girl')
def _(F):F.circle(0,-34,12,fill='lgrey');F.path('M-10 -21 L10 -21 L24 20 L10 20 L10 46 L2 46 L2 20 L-2 20 L-2 46 L-10 46 L-10 20 L-24 20 Z',fill='lred');F.path('M-10 -18 L-24 4 M10 -18 L24 4',w=4)
@_ic('house')
def _(F):F.rect(-34,-8,68,50,fill='lgrey');F.polygon([(-44,-8),(0,-42),(44,-8)],fill='mred');F.rect(-9,12,18,30,fill='white');F.rect(-27,4,12,12,fill='lblue',sw=1.6);F.rect(15,4,12,12,fill='lblue',sw=1.6)
@_ic('school')
def _(F):
    F.rect(-46,-8,92,44,fill='lgrey');F.polygon([(-50,-8),(-38,-24),(38,-24),(50,-8)],fill='mred');F.rect(-7,8,14,28,fill='white')
    for x in(-38,-24,14,28):F.rect(x,4,10,11,fill='lblue',sw=1.5)
    F.line(0,-24,0,-48);F.polygon([(0,-48),(16,-44),(0,-38)],fill='mgreen',w=1.4)
@_ic('eye')
def _(F):F.path('M-40 0 Q0 -36 40 0 Q0 36 -40 0 Z',fill='white');F.circle(0,0,15,fill='mblue');F.circle(0,0,6,fill='ink')
@_ic('ear')
def _(F):F.path('M-14 -4 C-26 -42 34 -46 28 -4 C26 14 10 16 8 32 C4 46 -14 42 -14 28',fill='lred');F.path('M-2 -4 C-6 -26 18 -26 14 -4 C12 6 2 8 2 16')
@_ic('nose')
def _(F):F.path('M-6 -40 C-4 -10 -24 8 -26 20 C-26 32 -12 30 -8 26 C-2 34 6 34 10 26 C16 30 28 30 26 18 C24 8 8 -10 8 -40',fill='lred');F.dot(-14,22,3);F.dot(14,22,3)
@_ic('tongue')
def _(F):F.path('M-36 -14 Q0 -34 36 -14 Q0 8 -36 -14 Z',fill='lgrey');F.path('M-18 -8 C-22 34 22 34 18 -8 Z',fill='mred');F.line(0,-4,0,18,w=1.5)
@_ic('hand')
def _(F):F.path('M-20 44 L-22 10 L-40 -10 C-42 -18 -34 -20 -28 -14 L-16 -2 L-18 -36 C-16 -42 -8 -42 -8 -36 L-6 -10 L-4 -42 C-2 -48 6 -48 6 -42 L6 -10 L12 -38 C14 -44 22 -42 20 -36 L16 -6 L26 -24 C30 -28 36 -24 34 -18 L22 18 L18 44 Z',fill='lred')
@_ic('cup')
def _(F):F.path('M-24 -26 L-18 32 L18 32 L24 -26 Z',fill='lblue');F.path('M23 -16 C42 -16 40 14 20 14')
@_ic('pot')
def _(F):F.path('M-38 -14 L38 -14 C40 20 26 34 0 34 C-26 34 -40 20 -38 -14 Z',fill='mgrey');F.path('M-34 -18 Q0 -32 34 -18 Z',fill='lgrey');F.circle(0,-28,4,fill='white');F.path('M-38 -8 L-48 -8 M38 -8 L48 -8',w=5)
@_ic('bucket')
def _(F):F.path('M-28 -18 L-20 38 L20 38 L28 -18 Z',fill='lblue');F.ellipse(0,-18,28,7,fill='white');F.arc(0,-18,28,8,172,ry=26,w=1.8)
@_ic('book')
def _(F):F.path('M0 -22 C-16 -32 -36 -30 -44 -26 L-44 26 C-34 22 -14 22 0 32 C14 22 34 22 44 26 L44 -26 C36 -30 16 -32 0 -22 Z',fill='white');F.path('M0 -22 L0 32 M-36 -14 L-8 -10 M-36 -2 L-8 2 M-36 10 L-8 14 M36 -14 L8 -10 M36 -2 L8 2 M36 10 L8 14',w=1.6)
@_ic('chair')
def _(F):F.path('M-20 -42 L-20 42 M-20 4 L20 4 L20 42 M-20 -38 L-14 -38 L-14 -10 L-20 -10',w=4)
@_ic('table')
def _(F):F.rect(-44,-16,88,9,fill='mred');F.path('M-36 -7 L-36 36 M36 -7 L36 36',w=4.4)
@_ic('pencil')
def _(F):
    with F.at(0,0,1,-35):F.rect(-38,-7,60,14,fill='lred');F.polygon([(22,-7),(40,0),(22,7)],fill='white');F.dot(38,0,2.6);F.rect(-46,-7,8,14,fill='mgrey')
@_ic('bag')
def _(F):F.rect(-34,-20,68,54,r=8,fill='mblue');F.path('M-14 -20 C-14 -42 14 -42 14 -20',w=3.4);F.line(-34,-2,34,-2);F.rect(-6,-7,12,11,fill='white',sw=1.6)
@_ic('ball')
def _(F):F.circle(0,0,34,fill='white');F.polygon([pol(0,0,13,90+72*i) for i in range(5)],fill='ink');[F.seg(pol(0,0,13,90+72*i),pol(0,0,34,90+72*i)) for i in range(5)]
@_ic('car')
def _(F):F.path('M-46 14 L-44 -2 L-28 -4 L-16 -22 L16 -22 L30 -4 L44 0 L46 14 Z',fill='mblue');F.path('M-22 -5 L-13 -17 L-2 -17 L-2 -5 Z',fill='white',w=1.6);F.path('M3 -5 L3 -17 L13 -17 L23 -5 Z',fill='white',w=1.6);[(F.circle(x,15,10,fill='mgrey'),F.circle(x,15,4,fill='white')) for x in(-26,27)]
@_ic('bus')
def _(F):F.rect(-47,-28,94,42,r=6,fill='mgreen');[F.rect(x,-20,13,14,fill='white',sw=1.6) for x in(-41,-24,-7,10)];F.rect(28,-20,14,33,fill='white',sw=1.6);[(F.circle(x,16,9,fill='mgrey'),F.circle(x,16,3.6,fill='white')) for x in(-26,16)]
@_ic('drum')
def _(F):F.path('M-26 -24 L-10 6 L-22 36 L22 36 L10 6 L26 -24',fill='lred');F.ellipse(0,-24,26,7,fill='white');F.path('M-20 -18 L-8 6 L-17 34 M0 -17 L0 36 M20 -18 L8 6 L17 34',w=1.3)
@_ic('yam')
def _(F):F.path('M-40 6 C-44 -16 -20 -18 0 -14 C22 -18 44 -14 42 4 C40 20 16 16 0 18 C-20 24 -38 22 -40 6 Z',fill='mred');F.path('M-24 -4 L-18 -2 M-6 4 L0 6 M14 -4 L22 -2 M26 8 L30 9',w=1.5)
@_ic('egg')
def _(F):F.path('M0 -34 C22 -34 34 32 0 34 C-34 32 -22 -34 0 -34 Z',fill='white')
@_ic('orange')
def _(F):F.circle(0,4,32,fill='mred');F.path('M0 -28 L2 -38');F.path('M2 -32 C10 -46 28 -44 32 -36 C24 -26 10 -26 2 -32 Z',fill='mgreen')
@_ic('hill')
def _(F):F.path('M-48 34 C-24 -40 -4 -40 10 -6 C20 -20 34 -10 48 34 Z',fill='lgreen')
@_ic('well')
def _(F):F.rect(-28,6,56,32,fill='lgrey');F.ellipse(0,6,28,7,fill='mblue');F.path('M-24 4 L-24 -34 M24 4 L24 -34 M-30 -34 L30 -34 M0 -34 L0 -12',w=3);F.path('M-7 -12 L7 -12 L5 0 L-5 0 Z',fill='white',w=1.6)
@_ic('bulb')
def _(F):F.path('M-10 22 C-12 6 -28 0 -28 -16 C-28 -48 28 -48 28 -16 C28 0 12 6 10 22 Z',fill='white');F.rect(-10,22,20,16,fill='mgrey');F.path('M-8 20 L-8 -8 L-3 -14 L0 -6 L3 -14 L8 -8 L8 20',w=1.5)
@_ic('fire')
def _(F):F.path('M0 40 C-36 34 -30 -2 -12 -14 C-12 -2 -4 0 -2 -4 C-8 -24 4 -40 10 -46 C8 -24 32 -14 30 12 C28 32 16 40 0 40 Z',fill='mred',stroke='red');F.path('M2 38 C-14 32 -8 12 2 4 C6 14 18 20 12 34 Z',fill='white',stroke='red',w=1.4)
@_ic('drop')
def _(F):F.path('M0 -40 C14 -14 26 0 26 14 C26 46 -26 46 -26 14 C-26 0 -14 -14 0 -40 Z',fill='mblue')
@_ic('refuse bin')
def _(F):F.path('M-24 -20 L-18 40 L18 40 L24 -20 Z',fill='mgrey');F.rect(-29,-29,58,9,fill='lgrey');F.path('M-8 -29 L-8 -36 L8 -36 L8 -29 M-10 -10 L-7 30 M0 -10 L0 30 M10 -10 L7 30',w=1.7)
@_ic('butterfly')
def _(F):
    for g in(-1,1):
        with F.at(0,0,1,0,g<0):F.path('M2 -4 C10 -36 44 -42 44 -20 C44 -4 20 0 2 0 Z',fill='mred');F.path('M2 0 C24 2 36 12 28 28 C18 36 6 20 2 6 Z',fill='lred');F.path('M1 -18 C4 -32 10 -36 14 -38',w=1.4);F.circle(28,-20,4,fill='white',w=1.4)
    F.ellipse(0,2,4,22,fill='ink')
@_ic('dog')
def _(F):F.path('M-30 -6 C-12 -10 8 -10 16 -12 L20 -30 L28 -24 C38 -24 46 -16 46 -12 C44 -6 34 -8 32 -4 L26 10 L24 38 L17 38 L15 14 L-16 14 L-22 38 L-29 38 L-30 12 C-36 4 -34 -2 -30 -6 Z',fill='lgrey');F.path('M-31 -4 C-40 -10 -42 -20 -38 -26',w=3);F.dot(32,-17,2);F.dot(45,-13,2.4)
@kit('pictures',*['\n'.join(f'F.icon("{n}",{50+100*(i%4)},{45+112*(i//4)},80,"{n}")' for i,n in enumerate(p)) for p in(['grass','maize','tree','leaf','sun','cloud','rain','goat','cow','hen','hawk','snake'],['frog','lizard','grasshopper','rat','fish','mosquito','housefly','butterfly','person','girl','house','school'],['eye','ear','nose','tongue','hand','cup','pot','bucket','book','chair','table','pencil'],['bag','ball','car','bus','drum','yam','egg','orange','hill','well','bulb','fire'],['drop','refuse bin','dog'])])
def icon(F,name,x=200,y=60,s=80,label=''):
    "small picture, s units wide, middle at x,y; for lower classes, food chains, pictograms. See the list with: python3 fig.py icons"
    if name not in _IC:raise ValueError('icon: '+', '.join(_IC))
    k=s/100;n=len(F.items)
    with F.at(x,y,k):_IC[name](F)
    if k<.6:
        f=max(.55,k*1.35);F.items[n:]=[re.sub(r'stroke-width="([\d.]+)"',lambda m:f'stroke-width="{_n(float(m[1])*f)}"',i) if 'stroke-width' in i else i.replace('/>',f' stroke-width="{_n(2*f)}"/>',1) if 'stroke="none"' not in i else i for i in F.items[n:]]
    if label:F.text(x,y+s*.5+F.size*.6+1,label)
# ==================================================================== maps
_M=None
def _maps():
    global _M
    if _M is None:_M=json.load(open(os.path.join(HERE,'fig_maps.json'),encoding='utf-8'))
    return _M
class Map:
    "what the map helpers give back: m.p(longitude, latitude) -> point on the paper"
    def __init__(s,x,y,k,lon,lat,c):s.a=(x,y,k,lon,lat,c)
    def p(s,lon,lat):x,y,k,a,b,c=s.a;return x+(lon-a)*c*k,y+(b-lat)*k
def _ring(T,L):
    P=[]
    for i in L:a=T['arcs'][i] if i>=0 else T['arcs'][~i][::-1];P+=a[:-1]
    return P
def _pmap(F,m,P,close=True,**k):
    Q=[];o=None
    for p in P:
        q=m.p(*p)
        if o is None or abs(q[0]-o[0])+abs(q[1]-o[1])>1.1:Q.append(q);o=q
    if len(Q)>1:(F.polygon if close and len(Q)>2 else F.polyline)(Q,**k)
def _arcs(F,m,L,**k):
    "many lines of the map as one path"
    d='';n=len(F.segs)
    for A in L:
        o=None
        for i,q in enumerate(A):
            X,Y=m.p(*q)
            if o is None or i==len(A)-1 or abs(X-o[0])+abs(Y-o[1])>1.5:d+=f'{"L" if o else " M"}{X:.1f} {Y:.1f}';o=(X,Y)
    if d:F.path(d.strip(),**k)
    del F.segs[n:]
def _centre(P):
    a=x=y=0
    for p,q in zip(P,P[1:]+P[:1]):c=p[0]*q[1]-q[0]*p[1];a+=c;x+=(p[0]+q[0])*c;y+=(p[1]+q[1])*c
    return x/3/a,y/3/a
def _north(F,x,y):F.arrow(x,y+34,x,y,w=2.4,size=13);F.text(x,y-10,'N',bold=True)
def _towns(F,m,cities):
    for t,(a,b,*q) in (cities or {}).items():
        X,Y=m.p(a,b);F.dot(X,Y,4.5,'red');q=q[0] if q else 'ne' if X+textwidth(t)<380 else 'nw';dx=('e' in q)-('w' in q);dy=('s' in q)-('n' in q);F.text(X+dx*8,Y+dy*((9 if dx else 15)+8.4*t.count('\n')),t,anchor={1:'start',-1:'end',0:'middle'}[dx])
_NN={1:'Abia',2:'Adamawa',3:'Akwa Ibom',4:'Anambra',5:'Bauchi',6:'Bayelsa',7:'Benue',8:'Borno',9:'Cross River',10:'Delta',11:'Ebonyi',12:'Edo',13:'Ekiti',14:'Enugu',15:'Gombe',16:'Imo',17:'Jigawa',18:'Kaduna',19:'Kano',20:'Katsina',21:'Kebbi',22:'Kogi',23:'Kwara',24:'Lagos',25:'Nasarawa',26:'Niger',27:'Ogun',28:'Ondo',29:'Osun',30:'Oyo',31:'Plateau',32:'Rivers',33:'Sokoto',34:'Taraba',35:'Yobe',36:'Zamfara',37:'FCT'}
@kit('maps','F.map_nigeria(states=False,cities={"Abuja":(7.49,9.06),"Lagos":(3.39,6.45),"Kano":(8.52,12.0),"Port Harcourt":(7.03,4.82,"n"),"Maiduguri":(13.16,11.85)},rivers=True)','F.map_nigeria(numbers=True)','F.map_nigeria(mark={"Kano":"mblue","Kaduna":"lred","Rivers":"mgreen"},names=["Kano","Kaduna","Rivers"])')
def map_nigeria(F,states=True,mark=None,names=(),numbers=False,rivers=False,cities=None,neighbours=False,scale=True,x=14,y=16,w=372,fill='white'):
    """map of Nigeria from real coordinates (Natural Earth, public domain). states: borders of the 36 states and FCT; mark={state:colour}; names=[states to write in]; numbers=True: numbers with a key;
    rivers: Niger and Benue; cities={name:(longitude,latitude)} or (lon,lat,'sw') to place the name; neighbours: names of the countries around"""
    T=_maps()['N'];R=T['rivers'];k=w/(12.05*.988);m=Map(x,y,k,2.66,13.9,.988);bad=set(list(mark or {})+list(names))-set(T['shapes'])
    if bad:F.warn.append('unknown state: '+', '.join(bad))
    cnt={}
    for L in T['shapes'].values():
        for r in L:
            for i in r:j=i if i>=0 else ~i;cnt[j]=cnt.get(j,0)+1
    for n,L in T['shapes'].items():
        f=(mark or {}).get(n,fill)
        if f!='white':[_pmap(F,m,_ring(T,r),fill=f,stroke='none') for r in L]
    if states:_arcs(F,m,[T['arcs'][i] for i,c in cnt.items() if c>1],w=.9,stroke='grey')
    _arcs(F,m,[T['arcs'][i] for i,c in cnt.items() if c==1],w=2.2)
    n=len(F.segs)
    if rivers:
        for P in R['Niger']+R['Benue']:
            P=[p for p in P if 3.55<p[0]<13.3 and p[1]<11.75]
            if len(P)>1:_pmap(F,m,P,False,stroke='blue',w=2.8)
        F.text(*m.p(4.0,9.05),'River\nNiger',color='blue',italic=True);F.text(*m.p(10.5,7.55),'River Benue',color='blue',italic=True)
    cn=lambda s:m.p(*_centre(_ring(T,max(T['shapes'][s],key=len))))
    for s in names:F.text(*cn(s),s.replace(' ','\n'))
    if numbers:
        for i,s in _NN.items():
            a,b=cn(s);dx,dy={'Lagos':(0,1),'Abia':(2,-2),'Imo':(-4,0),'Osun':(0,3)}.get(s,(0,0));F.text(a+dx,b+dy,str(i),size=13,ok=True)
        y1=y+k*9.75+26
        for i,s in _NN.items():c,r=divmod(i-1,13);F.text(20+c*128,y1+r*17,f'{i}  {s}',anchor='start')
    _towns(F,m,cities)
    if neighbours:
        for t,a,b,q in(('BENIN',2.35,9.9,90),('NIGER',8.6,13.55,0),('CHAD',14.35,13.45,0),('CAMEROON',12.6,6.5,42),('Gulf of Guinea',4.6,4.55,0)):F.text(*m.p(a,b),t,rot=q,italic='Gulf' in t,color='blue' if 'Gulf' in t else 'grey',ok=True)
    _north(F,x+w-8,y+12)
    if scale:X,Y=x+w-120,y+k*9.3;L=300/111.2*k*.9;L=300/(111.32*cos(radians(9)))*.988*k;F.line(X,Y,X+L,Y,w=2.4);[F.line(X+q,Y-5,X+q,Y+5) for q in(0,L/3,2*L/3,L)];F.text(X+L/2,Y+15,'300 km')
    del F.segs[n:];return m
_AL={'Dem. Rep. Congo':'DR Congo','S. Sudan':'South\nSudan','Central African Rep.':'CAR',"Côte d'Ivoire":"Côte\nd'Ivoire",'South Africa':'South Africa'}
@kit('maps','F.map_africa(names=["Nigeria","Egypt","Ghana","Kenya","South Africa","Algeria","Ethiopia"],mark={"Nigeria":"mgreen"})','F.map_africa(rivers=True,lines=True,borders=False)')
def map_africa(F,mark=None,names=(),rivers=False,lines=False,borders=True,oceans=True,cities=None,x=40,y=14,w=320,fill='white'):
    """map of Africa from real coordinates (Natural Earth, public domain). mark={country:colour}; names=[countries to write in]; rivers: Nile, Niger, Congo, Zambezi, Orange; lines: equator, tropics.
    Country names as in Natural Earth: 'Dem. Rep. Congo', 'S. Sudan', 'Central African Rep.', "Côte d'Ivoire", 'Eq. Guinea', 'eSwatini' ..."""
    T=_maps()['C'];k=w/69.5;m=Map(x,y,k,-18,37.6,1);S=dict(T['shapes']);S['Somalia']=S['Somalia']+S.pop('Somaliland',[]);bad=set(list(mark or {})+list(names))-set(S)
    if bad:F.warn.append('unknown country: '+', '.join(bad)+'; known: '+', '.join(S))
    cnt={}
    for n_,L in S.items():
        for r in L:
            for i in r:j=i if i>=0 else ~i;cnt.setdefault(j,[]).append(n_)
    for s,L in S.items():
        f=(mark or {}).get(s,fill)
        if f!='white':[_pmap(F,m,_ring(T,r),fill=f,stroke='none') for r in L]
    if borders:_arcs(F,m,[T['arcs'][i] for i,c in cnt.items() if len(c)>1 and c[0]!=c[1]],w=.9,stroke='grey')
    _arcs(F,m,[T['arcs'][i] for i,c in cnt.items() if len(c)==1],w=1.8)
    for a,b in((-23.6,15.1),(6.6,.2),(43.4,-11.8),(57.5,-20.2),(55.5,-4.6)):F.dot(*m.p(a,b),1.8) if m.p(a,b)[0]<394 else 0
    n=len(F.segs)
    if lines:
        for t,b in(('Equator',0),('Tropic of Cancer',23.44),('Tropic of Capricorn',-23.44)):F.line(m.p(-22,b)[0],m.p(0,b)[1],m.p(56,b)[0],m.p(0,b)[1],stroke='red',dash=True,w=1.3);F.text(m.p(-21,b)[0],m.p(0,b)[1]+(11 if b!=23.44 else -11),t,anchor='start',color='red')
    if rivers:
        for r,L in T['rivers'].items():
            for P in L:_pmap(F,m,P,False,stroke='blue',w=1.9)
        for P in T['lakes']:_pmap(F,m,P,fill='mblue',stroke='blue',w=1)
        for t,a,b in(('Nile',35.5,20.5),('Niger',-3.6,13.6),('Congo',21,-1.6),('Zambezi',29,-19.4),('Orange',20.5,-31)):F.text(*m.p(a,b),t,color='blue',italic=True)
    for s in names:
        P=_centre(_ring(T,max(S[s],key=lambda r:len(_ring(T,r)))));X,Y=m.p(*P);t=_AL.get(s,s);q=[_ring(T,r) for r in S[s]];wd=(max(p[0] for r in q for p in r)-min(p[0] for r in q for p in r))*k
        if textwidth(t.split('\n')[0])>wd*1.25 and P[0]<12 and P[1]<12:F.label(t,X,Y,X-26,m.p(0,1.5)[1]+(names.index(s)%2)*20,anchor='end')
        else:F.text(X,Y,t)
    _towns(F,m,cities)
    if oceans:
        for t,a,b in(('Atlantic\nOcean',-8,-13),('Indian\nOcean',50,-5)):F.text(*m.p(a,b),t,italic=True,color='blue')
        F.text(*m.p(18,39),'Mediterranean Sea',italic=True,color='blue')
    _north(F,m.p(47,0)[0],m.p(0,28)[1]);del F.segs[n:];return m
@kit('maps','F.map_world()')
def map_world(F,lines=True,names=True,cities=None,x=8,y=10,w=384,fill='lgreen'):
    "outline of the continents with equator, tropics and Greenwich meridian"
    k=w/360;m=Map(x,y,k*1.0,-180,84,1);n=len(F.segs);F.rect(x,y,w,k*142,sw=1.6,fill='lblue')
    for P in _maps()['W']:
        P=[p for p in P]
        if min(p[1] for p in P)<-58:continue
        run=[[]]
        for a,b in zip(P,P[1:]+P[:1]):
            run[-1].append(a)
            if abs(a[0]-b[0])>180:run.append([])
        if len(run)>2:run[0]=run.pop()+run[0]
        for q in run:
            if len(q)>2:_pmap(F,m,q,fill=fill,w=1.1)
    if lines:
        for b in(23.44,0,-23.44):F.line(x,m.p(0,b)[1],x+w,m.p(0,b)[1],stroke='red',dash=None if b==0 else '4 4',w=1.3)
        F.line(m.p(0,0)[0],y,m.p(0,0)[0],y+k*142,stroke='red',w=1.3);F.text(x+4,m.p(0,0)[1]-10,'Equator',anchor='start',color='red')
    if names:
        for t,a,b in(('North\nAmerica',-102,45),('South\nAmerica',-60,-13),('Africa',19,9),('Europe',18,53),('Asia',92,46),('Australia',134,-25)):F.text(*m.p(a,b),t,bold=True)
    del F.segs[n:];return m
# ==================================================================== geography
@kit('geography','F.compass()')
def compass(F,x=200,y=110,r=74,points=8):
    "the 4 or 8 compass points"
    for i in range(8 if points>4 else 4):
        a=90-i*(45 if points>4 else 90);l=r if a%90==0 else r*.62;P=pol(x,y,l,a);F.polygon([P,pol(x,y,l*.22,a-45),(x,y)],fill='white',w=1.6);F.polygon([P,pol(x,y,l*.22,a+45),(x,y)],fill='mblue',w=1.6);t=('N','NE','E','SE','S','SW','W','NW')[i*(1 if points>4 else 2)];F.text(*pol(x,y,l+14,a),t,bold=a%90==0)
@kit('geography','F.globe()')
def globe(F,x=200,y=110,r=92,labels=True):
    "globe with equator, tropics, polar circles, poles"
    F.circle(x,y,r,fill='lblue',w=2.4)
    for t,b in(('Arctic Circle',66.5),('Tropic of Cancer',23.44),('Equator',0),('Tropic of Capricorn',-23.44),('Antarctic Circle',-66.5)):
        q=r*cos(radians(b));Y=y-r*sin(radians(b));F.line(x-q,Y,x+q,Y,stroke='red' if b==0 else 'ink',w=2.4 if b==0 else 1.5,dash=None if b==0 else '5 4')
        if labels:F.label({66.5:'Arctic Circle 66½° N',23.44:'Tropic of Cancer\n23½° N',0:'Equator 0°',-23.44:'Tropic of\nCapricorn 23½° S',-66.5:'Antarctic Circle 66½° S'}[b],x+q,Y,x+(r+10 if abs(b)<30 else r*.62),Y,anchor='start')
    for l in(30,60):
        for g in(-1,1):F.arc(x,y,r*sin(radians(l)),90,90-180*g,ry=r,w=1)
    F.line(x,y-r,x,y+r,w=1.2)
    if labels:F.text(x,y-r-12,'North Pole');F.text(x,y+r+12,'South Pole')
@kit('geography','F.earthlayers()')
def earthlayers(F,x=165,y=115,r=100,labels=True):
    "crust, mantle, outer core, inner core"
    for q,c in((r,'mgreen'),(r*.94,'lred'),(r*.55,'mred'),(r*.2,'white')):F.circle(x,y,q,fill=c)
    return _parts(F,[('crust',*pol(x,y,r*.97,38),'r'),('mantle',*pol(x,y,r*.75,20),'r'),('outer core',*pol(x,y,r*.4,-14),'r'),('inner core',*pol(x,y,r*.08,-40),'r')],labels,xr=x+r+28)
@kit('geography','F.soilprofile()')
def soilprofile(F,labels=True,x=60,y=40,w=150):
    "soil profile with its layers (horizons)"
    H=[26,44,62,46];Y=y;C=['mgreen','mred','lred','lgrey']
    for i,(h,c) in enumerate(zip(H,C)):
        F.rect(x,Y,w,h,fill=c);B=[(x,Y),(x+w,Y),(x+w,Y+h),(x,Y+h)]
        if i==1:F.dots(B,gap=11,r=1.3)
        elif i==2:[F.ellipse(x+a,Y+b,5,3.5,fill='white',w=1.2) for a,b in((14,12),(44,22),(80,10),(118,20),(134,46),(28,44),(66,46),(100,40))]
        elif i==3:[F.curve([(x+a,Y+b),(x+a+14,Y+b-9),(x+a+30,Y+b-2),(x+a+25,Y+b+12),(x+a+6,Y+b+11)],closed=True,fill='white',w=1.5) for a,b in((6,14),(48,18),(92,13),(116,32),(16,34))]
        Y+=h
    F.rect(x,Y,w,34,fill='mgrey');F.path(f'M{x+30} {Y} L{x+44} {Y+34} M{x+84} {Y} L{x+78} {Y+18} L{x+92} {Y+34} M{x+120} {Y} L{x+130} {Y+34}',w=1.6)
    for a in range(8,int(w),13):F.path(f'M{x+a} {y} L{x+a-3} {y-13} M{x+a} {y} L{x+a+4} {y-15}',stroke='green',w=1.8)
    for a in(22,64,108,136):F.curve([(x+a,y),(x+a+3,y+22),(x+a-3,y+44)],w=1.3)
    return _parts(F,[('plants and humus (O)',x+w,y+13,'r'),('topsoil (A)',x+w,y+48,'r'),('subsoil (B)',x+w,y+100,'r'),('weathered rock (C)',x+w,y+155,'r'),('parent rock (R)',x+w,Y+17,'r')],labels,xr=x+w+22)
@kit('geography','F.landform("volcano")','F.landform("fold")','F.landform("block")','F.landform("rift")','F.landform("relief")','F.landform("river")')
def landform(F,kind,labels=True):
    "volcano (section), fold (fold mountains: upfold and downfold), block (block mountains and rift valley, faults of pressure), rift (the same, but the usual case: crust pulled apart, sunken block narrow below), relief (mountain, hill, plateau, valley, plain), river (upper, middle, lower course in section)"
    if kind=='volcano':
        F.path('M20 190 L160 60 Q172 72 184 70 Q198 72 210 60 L350 190 Z',fill='lgrey');[F.path(d,w=1.5) for d in('M62 190 L172 88','M106 190 L176 112','M308 190 L198 88','M264 190 L194 112')];F.path('M176 262 L178 72 L192 72 L194 262',fill='mred');F.ellipse(185,262,86,26,fill='mred');F.path('M193 150 L250 118 L256 124 L194 164',fill='mred',w=1.6);F.line(4,190,366,190,w=1.6)
        F.curve([(178,58),(150,40),(162,16),(190,20),(214,8),(236,26),(220,46),(192,58)],closed=True,fill='mgrey',w=1.6);return _setuplab(F,labels,[('ash and gases',230,26,276,22),('crater',206,64,262,66),('main vent',180,140,96,60),('side vent',250,121,318,100),('lava and\nash layers',90,164,64,92),('magma\nchamber',262,262,310,236)])
    if kind=='fold':
        f=lambda q,o:o-34*cos((q-200)/360*4*pi)*1
        for i,(o,c) in enumerate([(60,'lgreen'),(88,'lred'),(116,'lgrey'),(144,'lblue')]):P=[(20+10*j,f(20+10*j,o)) for j in range(37)];F.polygon(P+[(380,226),(20,226)],fill=c)
        F.arrow(3,236,58,236,stroke='red',w=3,size=13);F.arrow(397,236,342,236,stroke='red',w=3,size=13);_setuplab(F,labels,[('upfold (anticline)',200,24,200,4),('downfold\n(syncline)',290,92,290,34),('layers\nof rock',110,120,110,34)]);F.text(200,238,'pressure from both sides') if labels else 0;return
    if kind=='block':
        for x0,t in((20,70),(140,120),(260,70)):
            a=x0+(18 if x0==140 else 0);b=x0+120-(18 if x0==140 else 0);P=[(20,t),(158,t),(128,210),(20,210)] if x0==20 else [(147.3,t),(252.7,t),(272,210),(128,210)] if x0==140 else [(242,t),(380,t),(380,210),(272,210)];F.polygon(P,fill='lgrey')
            for d,c in((26,'lred'),(52,'lblue')):
                X=lambda Y,s:158-(Y-70)*30/140 if s=='l' else 242+(Y-70)*30/140
                y0,y1=t+d,t+d+16
                if x0==20:q=[(20,y0),(X(y0,'l'),y0),(X(y1,'l'),y1),(20,y1)]
                elif x0==140:q=[(X(y0,'l'),y0),(X(y0,'r'),y0),(X(y1,'r'),y1),(X(y1,'l'),y1)]
                else:q=[(X(y0,'r'),y0),(380,y0),(380,y1),(X(y1,'r'),y1)]
                F.polygon(q,fill=c,w=1.3)
        F.seg((158,70),(128,210),w=3,stroke='red');F.seg((242,70),(272,210),w=3,stroke='red');F.arrow(200,140,200,196,w=3,size=13);0
        return _setuplab(F,labels,[('block mountain\n(horst)',84,70,84,40),('rift valley',200,120,200,88),('block mountain\n(horst)',318,70,318,40),('fault',135,176,100,232),('fault',265,176,300,232)])
    if kind=='rift':
        XL=lambda Y:148+(Y-70)*26/140;XR=lambda Y:400-XL(Y)
        for s,t in(('l',70),('m',120),('r',70)):
            q=lambda a,b:[(20,a),(XL(a),a),(XL(b),b),(20,b)] if s=='l' else [(XL(a),a),(XR(a),a),(XR(b),b),(XL(b),b)] if s=='m' else [(XR(a),a),(380,a),(380,b),(XR(b),b)]
            F.polygon(q(t,210),fill='lgrey');[F.polygon(q(t+d,t+d+16),fill=c,w=1.3) for d,c in((26,'lred'),(52,'lblue'))]
        F.seg((148,70),(174,210),w=3,stroke='red');F.seg((252,70),(226,210),w=3,stroke='red');F.arrow(200,130,200,190,w=3,size=13)
        F.arrow(62,222,24,222,stroke='red',w=3,size=13);F.arrow(338,222,376,222,stroke='red',w=3,size=13)
        return _setuplab(F,labels,[('block mountain\n(horst)',84,70,84,40),('rift valley',200,120,200,88),('block mountain\n(horst)',318,70,318,40),('fault',171,196,128,232),('fault',229,196,272,232)])
    if kind=='relief':
        F.curve([(8,170),(28,120),(44,96),(58,34),(74,70),(88,48),(106,120),(126,166),(140,150)],w=.1);F.items.pop();F.segs=[]
        d=_smooth([(8,172),(34,104),(56,34),(74,66),(90,44),(112,120),(134,168),(156,130),(178,112),(200,136),(218,170)])+' L236 170 L246 96 L318 96 L330 170 L392 170 L392 204 L8 204 Z';F.path(d,fill='lgreen',w=2.6)
        F.path('M46 60 L52 56 L56 62 L62 54 L66 58',w=1.3);return [F.text(a,b,t) for t,a,b in(('mountain',56,16),('valley',134,190),('hill',178,96),('plateau',282,82),('plain',362,154))] if labels else None
    if kind=='river':
        F.path('M10 40 C70 44 96 96 150 124 C220 158 300 172 390 176 L390 214 L10 214 Z',fill='lgreen',stroke='none');F.path('M10 40 C70 44 96 96 150 124 C220 158 300 172 390 176',stroke='blue',w=4);[F.line(x,y,x,214,dash=True,w=1.4) for x,y in((122,112),(262,166))]
        if labels:[F.text(a,b,t,halo=False) for t,a,b in(('upper\ncourse',64,176),('middle\ncourse',194,186),('lower\ncourse',328,194))];F.text(20,24,'source',anchor='start');F.text(388,160,'mouth (sea)',anchor='end');F.text(112,60,'steep, fast,\nV-shaped valley',anchor='start');F.text(214,128,'wider valley, bends',anchor='start')
        return
    raise ValueError(kind)
@kit('geography','F.contour()','F.contour(peak=(.3,.5),heights=(100,150,200,250,300))')
def contour(F,heights=(50,100,150,200),peak=(.5,.5),x=200,y=80,w=300,h=130,unit=' m',profile=True):
    "contour lines of a hill with its cross-section A to B computed below; peak = place of the top (0..1); lines close together = steep"
    n=len(heights);px,py=x-w/2+w*peak[0],y-h/2+h*peak[1];st=heights[1]-heights[0];Y0=y+h/2+40+n*22;Y=lambda v:Y0-(v-heights[0]+st)/st*22;P=[];n0=len(F.segs)
    for i,v in enumerate(heights):
        t=i/n;cx=x+(px-x)*t;cy=y+(py-y)*t;rx,ry=w/2*(1-t),h/2*(1-t);Q=[]
        for a in range(0,360,20):k=1+.035*sin(radians(3*a+20))+.02*sin(radians(5*a));Q.append((cx+rx*k*cos(radians(a)),cy-ry*k*sin(radians(a))))
        F.curve(Q,closed=True,stroke='red',w=1.8);F.text(cx,cy+ry*.985,num(v),size=13,ok=True);s=ry*.0
        lo=cx-rx*(1+.035*sin(radians(200))+0);hi=cx+rx*(1+.035*sin(radians(20)));P=P;P.append((lo,hi,v))
    F.dot(px,py,3);A,B=x-w/2-18,x+w/2+18;F.line(A,py,B,py,dash=True,w=1.4);F.text(A-9,py,'A',bold=True);F.text(B+9,py,'B',bold=True);del F.segs[n0:]
    if profile:
        base=Y0;q=[(A,base)]+[(a,Y(v)) for a,_,v in P]+[(px,Y(heights[-1]+st*.55))]+[(b,Y(v)) for _,b,v in P[::-1]]+[(B,base)];F.path(_smooth(q)+f' Z',fill='lgreen')
        for a,b,v in P:F.line(a,py,a,Y(v),w=.9,dash='3 4');F.line(b,py,b,Y(v),w=.9,dash='3 4');F.line(A,Y(v),a,Y(v),w=.8,stroke='grey')
        del F.segs[n0:]
        for v in heights:F.text(A-3,Y(v),num(v),anchor='end',size=13)
        F.text(A-3,Y0+4,'A',anchor='end',bold=True);F.text(B+9,Y0,'B',bold=True);F.text(x,Y0+16,f'cross-section (heights in{unit})')
@kit('geography','F.watercycle()')
def watercycle(F,labels=True):
    "the water cycle"
    F.path('M8 210 L8 150 C40 60 70 60 104 104 C130 130 150 150 214 172 L392 172 L392 210 Z',fill='lgreen',stroke='none');F.path('M200 172 C240 176 270 172 392 172 L392 210 L186 210 Z',fill='mblue');F.path('M8 150 C40 60 70 60 104 104 C130 130 150 150 200 172');F.path('M76 82 C92 110 100 128 128 146 C152 160 176 168 200 176',stroke='blue',w=4)
    F.icon('sun',360,30,62);F.icon('cloud',110,34,96);F.icon('cloud',222,34,84)
    for a in(84,100,118,134):F.line(a,54,a-6,72,stroke='blue',w=2.2)
    for a in(290,310,330):F.path(f'M{a} 164 C{a-8} 150 {a+8} 142 {a} 126 C{a-6} 114 {a+4} 106 {a} 98',w=1.8,stroke='red');F.head(a,92,90,10,'red')
    F.arrow(178,34,152,34,w=2.4)
    if labels:
        for t,a,b,c in(('condensation',214,72,'middle'),('evaporation',344,116,'start'),('rain',56,58,'middle'),('surface run-off',176,136,'start'),('underground water',14,192,'start'),('sea',310,192,'middle')):F.text(min(a,320) if t=='evaporation' else a,b,t,anchor=c,halo=t not in('sea','underground water')) if t!='evaporation' else F.text(268,112,t,anchor='end')
_WX={}
def _wx(n):
    def f(g):_WX[n]=g;return g
    return f
@_wx('rain gauge')
def _(F):F.path('M-24 -96 L-24 -72 L-5 -52 L5 -52 L24 -72 L24 -96',fill='white');F.rect(-18,-58,36,58,fill='lgrey');F.rect(-10,-46,20,42,fill='white',sw=1.6);F.rect(-10,-22,20,18,fill='mblue',stroke='none');F.path('M-24 -96 L-24 -72 L-5 -52 L-5 -40 M5 -40 L5 -52 L24 -72 L24 -96');F.line(-40,-24,-18,-24);F.line(18,-24,40,-24)
@_wx('wind vane')
def _(F):F.line(0,0,0,-96,w=4);F.line(-34,-50,34,-50);F.line(-20,-42,20,-58,w=2);F.text(-41,-50,'W');F.text(41,-50,'E');F.path('M-40 -92 L30 -92',w=3.4);F.head(46,-92,0,22);F.polygon([(-46,-104),(-28,-92),(-46,-80),(-38,-92)],fill='red',w=1.4)
@_wx('anemometer')
def _(F):
    F.line(0,0,0,-80,w=4);F.line(-34,-84,34,-84,w=2.6);F.line(-14,-92,14,-76,w=2.6);F.rect(-9,-46,18,20,fill='white')
    for x,y,a in((-40,-84,90),(28,-84,90)):F.path(_arcd(x+6,y,11,11,a,a+180)+' Z',fill='mblue')
    F.circle(-16,-95,9,fill='mblue');F.circle(16,-73,9,fill='white')
@_wx('wind sock')
def _(F):
    F.line(-30,0,-30,-100,w=4)
    for i in range(4):a,b=-28+i*18,-28+(i+1)*18;f=lambda q:14-(q+28)*.09;F.polygon([(a,-90-f(a)+(a+28)*.1),(b,-90-f(b)+(b+28)*.1),(b,-90+f(b)+(b+28)*.1),(a,-90+f(a)+(a+28)*.1)],fill='red' if i%2==0 else 'white')
@_wx('barometer')
def _(F):
    F.circle(0,-46,42,fill='white',w=2.6)
    for a in range(-40,221,26):F.seg(pol(0,-46,33,a),pol(0,-46,40,a))
    F.seg(pol(0,-46,10,-50),pol(0,-46,28,130),stroke='red',w=2.6);F.dot(0,-46,4);F.circle(0,-94,6)
@_wx('hygrometer')
def _(F):
    F.rect(-32,-104,64,86,fill='white')
    for x,q in((-15,.55),(15,.4)):
        with F.at(x,-30,.62):_LAB['thermometer'](F,q)
    F.rect(7,-40,16,14,fill='lblue',sw=1.6);F.path('M15 -26 C15 -16 12 -14 12 -8');F.rect(4,-16,18,16,fill='mblue');F.text(-15,-114,'dry');F.text(17,-114,'wet')
@_wx('stevenson screen')
def _(F):
    F.path('M-34 -36 L-40 0 M34 -36 L40 0 M-20 -36 L-22 0 M20 -36 L22 0',w=3);F.rect(-38,-90,76,54,fill='white');[F.line(-36,-82+7*i,36,-82+7*i,w=1.5) for i in range(7)];F.line(0,-90,0,-36);F.polygon([(-46,-90),(-36,-102),(36,-102),(46,-90)],fill='lgrey')
@_wx('thermometer')
def _(F):_LAB['thermometer'](F,.55)
@kit('geography','F.weather("rain gauge",70,130,"rain gauge")\nF.weather("wind vane",195,130,"wind vane")\nF.weather("anemometer",325,130,"anemometer")\nF.weather("wind sock",70,275,"wind sock")\nF.weather("barometer",195,275,"barometer")\nF.weather("stevenson screen",325,275,"Stevenson screen")','F.weather("hygrometer",130,130,"wet and dry bulb\\nhygrometer")\nF.weather("thermometer",290,130,"thermometer")')
def weather(F,kind,x=200,y=130,label='',k=1):
    "weather instrument standing at x,y: rain gauge, wind vane, anemometer, wind sock, barometer, hygrometer, stevenson screen, thermometer"
    if kind not in _WX:raise ValueError('weather: '+', '.join(_WX))
    with F.at(x,y,k):_WX[kind](F)
    if label:F.text(x,y+10+F.size*.6*(1+label.count('\n')),label)
# ==================================================================== tools (each in the square -50..50)
_TL={}
def _tl(n):
    def f(g):_TL[n]=g;return g
    return f
@_tl('hammer')
def _(F):F.rect(-6,-26,12,74,r=4,fill='mred');F.path('M-30 -44 L16 -44 L16 -26 L-30 -26 Z',fill='mgrey');F.path('M16 -44 C32 -44 40 -36 44 -24 C34 -32 26 -30 16 -28 Z',fill='mgrey')
@_tl('mallet')
def _(F):F.rect(-6,-10,12,58,r=4,fill='mred');F.rect(-34,-44,68,34,r=4,fill='lred')
@_tl('saw')
def _(F):
    P=[(-14,-10),(48,-6),(48,2)];n=12
    for i in range(n):P+=[(48-(i+.5)*62/n,10+i*.8),(48-(i+1)*62/n,3+i*.9)]
    F.polygon(P+[(-14,14)],fill='lgrey');F.path('M-12 -16 L-12 18 L-34 22 C-52 20 -52 -14 -36 -18 Z M-22 -6 L-36 -8 C-42 -6 -42 8 -36 10 L-22 8 Z',fill='mred')
@_tl('spanner')
def _(F):
    with F.at(0,0,1,25):F.path('M-24 -7 L22 -7 C26 -18 40 -20 48 -14 L36 -6 L36 6 L48 14 C40 20 26 18 22 7 L-24 7 C-28 18 -42 18 -48 10 L-38 5 L-38 -5 L-48 -10 C-42 -18 -28 -18 -24 -7 Z',fill='lgrey')
@_tl('screwdriver')
def _(F):
    with F.at(0,0,1,25):F.rect(-50,-10,42,20,r=7,fill='mred');F.path('M-8 -4 L36 -4 L48 -6 L48 6 L36 4 L-8 4 Z',fill='lgrey');F.line(-42,-3,-16,-3,w=1.2);F.line(-42,3,-16,3,w=1.2)
@_tl('pliers')
def _(F):F.path('M6 -8 C10 -26 6 -40 -2 -48 L-10 -44 L-8 -10 C-16 0 -26 20 -24 46 L-14 46 C-14 24 -4 8 6 -2 Z',fill='mgrey');F.path('M-6 -8 C-10 -26 -6 -40 2 -48 L10 -44 L8 -10 C16 0 26 20 24 46 L14 46 C14 24 4 8 -6 -2 Z',fill='lgrey');F.circle(0,-7,4.5,fill='white')
@_tl('chisel')
def _(F):
    with F.at(0,0,1,25):F.rect(-48,-9,38,18,r=5,fill='mred');F.rect(-10,-5,8,10,fill='mgrey');F.path('M-2 -7 L36 -7 L48 7 L-2 7 Z',fill='lgrey')
@_tl('plane')
def _(F):F.path('M-48 22 L-48 6 L40 6 L48 22 Z',fill='lred');F.path('M-38 6 C-44 -14 -36 -24 -26 -22 C-30 -10 -26 -2 -22 6 Z',fill='mred');F.circle(30,-4,9,fill='mred');F.polygon([(-10,-24),(-3,-26),(14,22),(6,22)],fill='lgrey')
@_tl('try square')
def _(F):
    F.rect(-20,-44,16,62,fill='lgrey');F.rect(-20,18,66,18,fill='mred');[F.line(-20,-38+8*i,-14,-38+8*i,w=1.2) for i in range(7)]
@_tl('vice')
def _(F):F.path('M-30 -26 L-8 -26 L-8 8 L12 8 L12 26 L-30 26 Z',fill='mgrey');F.path('M4 -26 L26 -26 L26 8 L16 8 L4 2 Z',fill='lgrey');F.line(26,-6,46,-6,w=5);F.line(46,-24,46,14,w=3.4);F.rect(-40,26,62,10,fill='mgrey')
@_tl('paint brush')
def _(F):F.rect(-6,-48,12,42,r=5,fill='mred');F.rect(-16,-8,32,14,fill='mgrey');F.path('M-16 6 L-20 42 L20 42 L16 6 Z',fill='white');F.path('M-9 8 L-11 40 M0 8 L0 40 M9 8 L11 40',w=1.2)
@_tl('tape measure')
def _(F):F.circle(-10,0,30,fill='mblue');F.circle(-10,0,12,fill='white');F.rect(-10,18,58,12,fill='white');F.path(' '.join(f'M{-2+7*i} 18 L{-2+7*i} {24 if i%2 else 27}' for i in range(7)),w=1.2);F.line(48,16,48,34,w=3)
@_tl('hoe')
def _(F):
    F.path('M-29 -34 L-16 -34 C-7 -12 0 7 2 30 C-11 39 -37 39 -48 30 C-46 7 -39 -14 -29 -34 Z',fill='mgrey');F.line(-27,-39,42,35,w=8);F.line(-27,-39,42,35,w=4,stroke='mred');F.line(-31,-28,-14,-28,w=3)
@_tl('cutlass')
def _(F):F.path('M-20 -8 L34 -20 C46 -22 50 -8 44 4 C28 12 0 10 -20 6 Z',fill='lgrey');F.path('M-50 -4 L-20 -9 L-20 8 L-46 10 Z',fill='mred');F.dot(-40,3,2);F.dot(-29,1,2)
@_tl('rake')
def _(F):F.line(0,48,0,-22,w=5);F.line(-36,-24,36,-24,w=5);[F.line(-36+12*i,-24,-36+12*i,-42,w=3) for i in range(7)]
@_tl('spade')
def _(F):F.line(0,-40,0,4,w=5);F.line(-14,-44,14,-44,w=5);F.path('M-18 4 L18 4 L16 32 C10 44 -10 44 -16 32 Z',fill='mgrey')
@_tl('garden fork')
def _(F):F.line(0,-40,0,6,w=5);F.line(-14,-44,14,-44,w=5);F.path('M-18 48 L-18 8 L18 8 L18 48 M-6 8 L-6 48 M6 8 L6 48',w=3.4)
@_tl('watering can')
def _(F):F.path('M-22 -12 L18 -12 L22 32 L-26 32 Z',fill='mblue');F.path('M20 18 L44 -18',w=6);F.polygon([(36,-22),(52,-14),(50,-26),(44,-30)],fill='lgrey');F.path('M-22 -6 C-52 -10 -48 24 -26 22 M-16 -12 C-12 -40 10 -36 14 -12',w=3.4)
@_tl('wheelbarrow')
def _(F):F.path('M-30 -20 L36 -14 L22 14 L-16 14 Z',fill='mgrey');F.line(-50,-8,26,22,w=4);F.circle(32,28,13,fill='white',w=4);F.dot(32,28,3);F.line(-12,14,-16,38,w=4)
@_tl('sickle')
def _(F):F.path('M-8 18 C36 26 52 -20 10 -44 C64 -34 60 46 -10 30 Z',fill='lgrey');F.line(-8,24,-46,32,w=10);F.line(-8,24,-45,31.8,w=6,stroke='mred')
@_tl('axe')
def _(F):F.path('M-5 -40 L5 -40 L7 48 L-7 48 Z',fill='mred');F.path('M5 -36 L28 -44 C40 -30 40 -14 28 -2 L5 -12 Z',fill='lgrey')
@_tl('shears')
def _(F):
    for g in(-1,1):
        with F.at(0,0,1,0,g<0):F.path('M-4 4 L10 -46 L14 -44 L6 8 Z',fill='lgrey');F.path('M2 6 C16 14 26 28 26 44',w=6)
    F.circle(0,3,3.4,fill='white')
@_tl('head pan')
def _(F):F.path('M-46 -8 L-28 24 L28 24 L46 -8 Z',fill='mgrey');F.ellipse(0,-8,46,11,fill='white')
@_tl('knapsack sprayer')
def _(F):F.rect(-30,-30,38,58,r=8,fill='mblue');F.rect(-20,-40,18,10,fill='mgrey');F.path('M8 20 C26 30 22 6 34 -8 L46 -34',w=3);F.path('M44 -36 L36 -46 M46 -36 L46 -48 M48 -34 L56 -44',w=1.6);F.path('M-30 -20 C-46 -10 -46 14 -30 20',w=3);F.line(-24,28,-40,28,w=3.4)
@_tl('basket')
def _(F):F.path('M-38 -14 L-26 32 L26 32 L38 -14 Z',fill='lred');F.path('M-34 2 L34 2 M-30 17 L30 17 M-20 -14 L-14 32 M0 -14 L0 32 M20 -14 L14 32',w=1.5);F.ellipse(0,-14,38,8,fill='white')
@_tl('needle and thread')
def _(F):F.path('M-40 34 L30 -36',w=3.4);F.ellipse(31,-37,6,2.6,rot=45,fill='white',w=1.6);F.curve([(31,-37),(46,-10),(20,4),(40,26),(10,40)],stroke='red')
@_tl('scissors')
def _(F):F.path('M-14 -46 L8 12 M14 -46 L-8 12',w=5);F.circle(-13,26,12,w=4);F.circle(13,26,12,w=4);F.dot(0,-8,3)
@kit('tools',*['\n'.join(f'F.tool("{n}",{50+100*(i%4)},{48+116*(i//4)},80,"{n}")' for i,n in enumerate(p)) for p in(['hammer','mallet','saw','spanner','screwdriver','pliers','chisel','plane','try square','vice','paint brush','tape measure'],['hoe','cutlass','rake','spade','garden fork','watering can','wheelbarrow','sickle','axe','shears','head pan','basket'],['knapsack sprayer','needle and thread','scissors'])])
def tool(F,name,x=200,y=60,s=90,label=''):
    "workshop, farm and home tools: hammer mallet saw spanner screwdriver pliers chisel plane 'try square' vice 'paint brush' 'tape measure' hoe cutlass rake spade 'garden fork' 'watering can' wheelbarrow sickle axe shears 'head pan' 'knapsack sprayer' basket 'needle and thread' scissors"
    if name not in _TL:raise ValueError('tool: '+', '.join(_TL))
    with F.at(x,y,s/100):_TL[name](F)
    if label:t=_wrap(label,96);F.text(x,y+s*.5+F.size*.6*(1+t.count('\n'))+2,t)
# ==================================================================== computer
@kit('computer','F.computer()')
def computer(F,labels=True,x=0,y=10):
    "desktop computer: monitor, system unit, keyboard, mouse, printer, speakers"
    with F.at(x,y):
        F.rect(108,24,132,92,r=5,fill='lgrey');F.rect(117,33,114,74,fill='lblue');F.path('M164 116 L160 134 L188 134 L184 116',fill='mgrey');F.rect(146,134,56,7,r=2,fill='mgrey');F.rect(252,18,56,124,r=4,fill='lgrey');F.rect(259,28,42,11,fill='white',sw=1.6);F.rect(259,45,42,8,fill='white',sw=1.6);F.circle(280,72,6,fill='mgreen',w=1.6);F.path('M262 104 L298 104 M262 112 L298 112 M262 120 L298 120',w=1.5)
        F.polygon([(112,162),(236,162),(248,194),(100,194)],fill='lgrey')
        for r in range(4):
            y0=167+r*6.3;a,b=112-r*2+4,236+r*2-4;F.path(' '.join(f'M{a+(b-a)*i/13+1.6} {y0} L{a+(b-a)*(i+1)/13-1.6} {y0}' for i in range(13)),w=3)
        F.ellipse(274,180,13,17,fill='white');F.line(274,163,274,176,w=1.5);F.curve([(274,163),(280,152),(272,146)],w=1.5);F.rect(66,70,32,70,r=4,fill='lgrey');F.circle(82,90,8,fill='white');F.circle(82,118,12,fill='white')
        F.rect(322,88,66,42,r=4,fill='lgrey');F.polygon([(334,88),(376,88),(380,62),(338,62)],fill='white');F.rect(330,112,50,24,fill='white',sw=1.6)
    return _setuplab(F,labels,[('monitor',x+174,y+24,x+174,y+4),('system unit',x+284,y+18,x+292,y+2),('speaker',x+76,y+84,x+50,y+48),('keyboard',x+174,y+194,x+174,y+214),('mouse',x+282,y+194,x+300,y+214),('printer',x+360,y+136,x+352,y+158)])
@kit('computer','F.keyboard(mark=["Enter","Space","Shift","Caps"])')
def keyboard(F,mark=(),x=6,y=10,w=388):
    "typing part of an English keyboard; mark = keys to shade (letters, digits, Esc Tab Caps Shift Ctrl Alt Space Enter Back)"
    u=w/15;R=[[(c,1) for c in'`1234567890-=']+[('Back',2)],[('Tab',1.5)]+[(c,1) for c in'QWERTYUIOP[]']+[('\\',1.5)],[('Caps',1.75)]+[(c,1) for c in"ASDFGHJKL;'"]+[('Enter',2.25)],[('Shift',2.25)]+[(c,1) for c in'ZXCVBNM,./']+[('Shift',2.75)],[('Ctrl',1.5),('Win',1.5),('Alt',1.5),('Space',6),('Alt',1.5),('Menu',1.5),('Ctrl',1.5)]];h=27
    F.rect(x-3,y-3,w+6,h*5+6,r=5,fill='lgrey')
    for r,L in enumerate(R):
        X=x
        for t,k in L:F.rect(X+1.2,y+r*h+1.2,k*u-2.4,h-2.4,r=4,fill='mblue' if t in mark else 'white',sw=1.4);F.text(X+k*u/2,y+(r+.5)*h,t,size=13,halo=False);X+=k*u
@kit('computer','F.ipo()')
def ipo(F,items=('Input\n(keyboard, mouse)','Processing\n(CPU)','Output\n(monitor, printer)'),store='Storage\n(hard disk, flash drive)',y=10):
    "input, processing, output and storage"
    B=[(72,items[0]),(200,items[1]),(328,items[2])]
    for x,t in B:F.rect(x-56,y,112,62,r=6,fill='lblue');F.text(x,y+31,_wrap(t,100),halo=False)
    F.arrow(129,y+31,143,y+31);F.arrow(257,y+31,271,y+31);F.arrow(200,y+64,200,y+96,both=True);F.rect(110,y+98,180,46,r=6,fill='lgreen');F.text(200,y+121,store,halo=False)
# ==================================================================== technical drawing
def _iso(F,H,x,y,u,fills=('white','lblue','lgrey')):
    nr,nc=len(H),len(H[0]);c30=cos(radians(30));h=lambda d,c:H[nr-1-d][c] if 0<=d<nr and 0<=c<nc else 0
    p=lambda c,d,z:(x+(c+d)*c30*u,y+(c-d)*.5*u-z*u);n=len(F.segs)
    def face(Q,f,edges):
        F.polygon(Q,fill=f,stroke=f,w=.8)
        for i,e in enumerate(edges):
            if e:F.seg(Q[i],Q[(i+1)%4])
    for d in range(nr-1,-1,-1):
        for c in range(nc):
            t=h(d,c)
            for z in range(t):
                F0=lambda d,c,z:0<=z<h(d,c)
                if not F0(d-1,c,z):face([p(c,d,z),p(c+1,d,z),p(c+1,d,z+1),p(c,d,z+1)],fills[1],[not(F0(d,c,z-1) and not F0(d-1,c,z-1)),not(F0(d,c+1,z) and not F0(d-1,c+1,z)),not(F0(d,c,z+1) and not F0(d-1,c,z+1)),not(F0(d,c-1,z) and not F0(d-1,c-1,z))])
                if not F0(d,c+1,z):face([p(c+1,d,z),p(c+1,d+1,z),p(c+1,d+1,z+1),p(c+1,d,z+1)],fills[2],[not(F0(d,c,z-1) and not F0(d,c+1,z-1)),not(F0(d+1,c,z) and not F0(d+1,c+1,z)),not(F0(d,c,z+1) and not F0(d,c+1,z+1)),not(F0(d-1,c,z) and not F0(d-1,c+1,z))])
            if t:e=lambda dd,cc:h(dd,cc)!=t;face([p(c,d,t),p(c+1,d,t),p(c+1,d+1,t),p(c,d+1,t)],fills[0],[e(d-1,c),e(d,c+1),e(d+1,c),e(d,c-1)])
    del F.segs[n:];return p
@kit('technical','F.isometric([[3,1],[3,1]],grid=True)','F.isometric([[2,2,2],[1,1,2],[1,1,1]])')
def isometric(F,H,x=None,y=None,u=None,front=True,grid=False):
    "isometric drawing of a solid built of cubes. H = heights seen from above, row by row, first row at the back, last row in front (the front is the lower left face). grid=True: isometric dots around"
    nr,nc=len(H),len(H[0]);m=max(map(max,H));u=u or min(46,300/((nr+nc)*.866),230/((nr+nc)/2+m));W=(nr+nc)*.866*u;x=200-W/2 if x is None else x;y=(m+nr/2)*u+14 if y is None else y
    if grid:
        for i in range(-1,nr+nc+2):
            for j in range(-2*m-nr-1,nc+2):
                if (i+j)%2==0:F.dot(x+i*cos(radians(30))*u,y+j*u*.5,1.6,'grey')
    p=_iso(F,H,x,y,u)
    if front:a=p(nc/2,0,0);F.arrow(a[0]-34,a[1]+30+u*.1,a[0]-10,a[1]+12,w=2.4);F.text(a[0]-42,a[1]+40,'front',anchor='end' if not grid else 'end')
@kit('technical','F.orthographic([[3,1],[3,1]])','F.orthographic([[2,2,2],[1,1,2],[1,1,1]],angle="third")')
def orthographic(F,H,angle='first',u=None,y=14,iso=True,names=True):
    """front view, side view and plan of a solid built of cubes (H as in isometric) in 'first' or 'third' angle projection, with the isometric view beside. Only visible edges are drawn"""
    nr,nc=len(H),len(H[0]);m=max(map(max,H));first=angle=='first';u=u or min(34,(215 if iso else 340)/(nr+nc+1),230/(nr+m+1.2));g=u*.9 if u>26 else 24;x=14
    h=lambda r,c:H[r][c]
    def view(X,Y,W,Z,f):   # f(i,j) -> depth of the face seen in cell i (left to right), j (bottom to top) or None
        for i in range(W):
            for j in range(Z):
                if f(i,j) is not None:F.rect(X+i*u,Y+(Z-1-j)*u,u,u,fill='lblue',stroke='lblue',sw=.8)
        for i in range(W+1):
            for j in range(Z):
                a=f(i-1,j) if i else None;b=f(i,j) if i<W else None
                if a!=b:F.line(X+i*u,Y+(Z-1-j)*u,X+i*u,Y+(Z-j)*u,w=2.4)
        for i in range(W):
            for j in range(Z+1):
                a=f(i,j-1) if j else None;b=f(i,j) if j<Z else None
                if a!=b:F.line(X+i*u,Y+(Z-j)*u,X+(i+1)*u,Y+(Z-j)*u,w=2.4)
    fr=lambda c,z:next((r for r in range(nr-1,-1,-1) if h(r,c)>z),None);lf=lambda i,z:next((c for c in range(nc) if h(i,c)>z),None);rt=lambda i,z:next((c for c in range(nc-1,-1,-1) if h(nr-1-i,c)>z),None);pl=lambda c,j:h(nr-1-j,c) or None
    lab=18 if names else 0;yf=y if first else y+nr*u+g+lab;yp=y+m*u+g+lab if first else y;xs=x+nc*u+max(g,30)
    view(x,yf,nc,m,fr);view(xs,yf,nr,m,lf if first else rt);view(x,yp,nc,nr,pl)
    for c in range(0,nc+1,nc):F.line(x+c*u,min(yf+m*u,yp+nr*u)+4,x+c*u,max(yf,yp)-4,w=.9,stroke='grey')
    for z in(0,m):F.line(x+nc*u+4,yf+(m-z)*u,xs-4,yf+(m-z)*u,w=.9,stroke='grey')
    if names:F.text(x+nc*u/2,yf+m*u+13,'front');F.text(xs+nr*u/2,yf+m*u+13,'side');F.text(x+nc*u/2,yp+nr*u+13,'plan')
    if iso:v=min(u*.85,150/((nr+nc)*.866)) if first else min(u*.7,140/((nr+nc)*.866));X=xs+nr*u+22;X=max(X,390-(nr+nc)*.866*v-4);F.isometric(H,x=X,y=(yf if first else yp)+(m+nr/2)*v+8+(0 if first else -6),u=v)
    F.text(x+nc*u+g+12,yp+nr*u*.5+(24 if first else 10),f'{angle} angle\nprojection',anchor='start') if names else 0
# ==================================================================== music
_Y={'C':0,'D':1,'E':2,'F':3,'G':4,'A':5,'B':6}
@kit('music','F.staff("C4 1 | D4 2 E4 2 | F4 4 G4 4 A4 4 B4 4 | C5 8 D5 8 E5 4 R 2 ||",time="4/4",names=True)','F.staff("G2 4 B2 4 D3 4 F#3 4 | Bb2 2 R 4 R 8 A2 8 ||",clef="bass",time="4/4")')
def staff(F,notes='',clef='treble',time='',x=10,y=40,w=380,g=10,names=False,words=None):
    "music on a staff. notes: pitch and length by turns, 'C4 4' = crotchet on middle C; lengths 1 semibreve 2 minim 4 crotchet 8 quaver, dot: '4.'; R = rest; | bar line, || end; F#4, Bb3. names=True writes the letters below; words = list to write below"
    n0=len(F.segs)
    for i in range(5):F.line(x,y+i*g,x+w,y+i*g,w=1.3)
    if clef=='treble':
        q=lambda a,b:(x+18+a*g,y+3*g+b*g);F.curve([q(.15,.55),q(-.55,.35),q(-.45,-.65),q(.35,-.95),q(1.15,-.1),q(.7,.95),q(-.35,1.05),q(-1.35,.1),q(-1.0,-1.3),q(.1,-2.5),q(.62,-3.6),q(.25,-4.35),q(-.3,-3.3),q(0,-1.2),q(.45,1.6),q(.35,2.4),q(-.35,2.45)],w=2.4);F.dot(*q(-.38,2.2),3)
    else:q=lambda a,b:(x+12+a*g,y+g+b*g);F.dot(*q(.1,.05),3.8);F.curve([q(.1,.1),q(.2,-.8),q(1.1,-.95),q(1.75,0),q(1.2,1.5),q(-.2,2.5)],w=2.8);F.dot(*q(2.3,-.5),2.2);F.dot(*q(2.3,.5),2.2)
    X=x+(40 if clef=='treble' else 50)
    if time:a,b=time.split('/');F.text(X+4,y+g,a,size=2.3*g,bold=True,halo=False,ok=True);F.text(X+4,y+3*g,b,size=2.3*g,bold=True,halo=False,ok=True);X+=20
    T=notes.split();ev=[];i=0
    while i<len(T):
        if T[i][0]=='|':ev.append((T[i],None));i+=1
        else:ev.append((T[i],T[i+1]));i+=2
    st=(x+w-X-6)/max(1,sum(.7 if e[1] is None else 1 for e in ev));X+=6;base=30 if clef=='treble' else 18;j=0
    for t,L in ev:
        if L is None:
            c=x+w if t=='||' else X+st*.35
            if t=='||':F.line(c-6,y,c-6,y+4*g,w=1.5);F.line(c-1,y,c-1,y+4*g,w=4)
            else:F.line(c,y,c,y+4*g,w=1.5)
            X+=st*.7;continue
        c=X+st/2;X+=st;d=L.endswith('.');L=int(L.rstrip('.'))
        if t=='R':
            if L==1:F.rect(c-6,y+g,12,g*.5,fill='ink')
            elif L==2:F.rect(c-6,y+1.5*g,12,g*.5,fill='ink')
            elif L==4:F.path(f'M{c-3} {y+.6*g} L{c+4} {y+1.6*g} C{c-3} {y+2.1*g} {c-1} {y+2.4*g} {c+5} {y+3*g} C{c-3} {y+2.6*g} {c-6} {y+3.1*g} {c+1} {y+3.7*g}',w=2.8)
            else:F.dot(c-3,y+1.4*g,2.8);F.path(f'M{c-3} {y+1.5*g} Q{c+2} {y+1.9*g} {c+5} {y+1.2*g} L{c} {y+3*g}')
            Y=y+2*g
        else:
            m=re.fullmatch(r'([A-G])([#b]?)(\d)',t)
            if not m:raise ValueError('staff: note '+t)
            s=int(m[3])*7+_Y[m[1]]-base;Y=y+4*g-s*g/2
            for k in range(-2,s-1,-2):F.line(c-11,y+4*g-k*g/2,c+11,y+4*g-k*g/2,w=1.3)
            for k in range(10,s+1,2):F.line(c-11,y+4*g-k*g/2,c+11,y+4*g-k*g/2,w=1.3)
            F.ellipse(c,Y,g*.64,g*.46,rot=20 if L>1 else 0,fill='ink' if L>=4 else 'white',w=1.8 if L>=4 else 2.2)
            if L>1:
                u=s<4;sx=c+g*.58 if u else c-g*.58;e=Y-3.4*g if u else Y+3.4*g;F.line(sx,Y,sx,e,w=1.8)
                if L>=8:F.path(f'M{sx} {e} C{sx+2} {e+(8 if u else -8)} {sx+11} {e+(10 if u else -10)} {sx+7} {e+(22 if u else -22)}',w=2.2)
            if m[2]=='#':a=c-17;F.path(f'M{a-2} {Y-8} L{a-2} {Y+9} M{a+3} {Y-9} L{a+3} {Y+8} M{a-6} {Y-2} L{a+7} {Y-5} M{a-6} {Y+5} L{a+7} {Y+2}',w=1.6)
            if m[2]=='b':a=c-17;F.path(f'M{a-3} {Y-14} L{a-3} {Y+5} C{a+6} {Y} {a+5} {Y-7} {a-3} {Y-2}',w=1.8)
        if d:F.dot(c+g*1.25,Y-(g*.25),2.2)
        if (names and t!='R') or(words and j<len(words)):F.text(c,y+4*g+38,words[j] if words else t.rstrip('0123456789'));
        j+=1
    del F.segs[n0:]
# ==================================================================== sports fields
_FD=dict(football=(105,68),basketball=(28,15),volleyball=(18,9),handball=(40,20),tennis=(23.77,10.97),badminton=(13.4,6.1),**{'table tennis':(2.74,1.525)},hockey=(91.4,55),netball=(30.5,15.25),track=(176.91,92.52))
@kit('sport','F.field_of("football")','F.field_of("volleyball")','F.field_of("basketball")','F.field_of("handball")','F.field_of("tennis")','F.field_of("badminton")','F.field_of("table tennis")','F.field_of("hockey")','F.field_of("netball")','F.field_of("track")')
def field_of(F,game,labels=True,x=16,y=14,w=322,sizes=True):
    "football, basketball, volleyball, handball, tennis, badminton, 'table tennis', hockey, netball, track (400 m, 8 lanes) with lines in true proportion. Gives back p(metres along, metres across from the top left corner)"
    if game not in _FD:raise ValueError('field_of: '+', '.join(_FD))
    L,B=_FD[game];w=min(w,250*L/B);k=w/L;x=x+(322-w)/2;h=B*k;p=lambda a,b:(x+a*k,y+b*k);n=len(F.segs)
    def ln(a,b,c,d,**q):F.seg(p(a,b),p(c,d),**q)
    def rc(a,b,c,d,**q):X,Y=p(a,b);F.rect(X,Y,c*k,d*k,**q)
    def ar(a,b,r,s,e,**q):F.arc(*p(a,b),r*k,s,e,**q)
    if game!='track':rc(0,0,L,B,sw=2.6,fill='lgreen' if game in('football','hockey') else 'white')
    LB=[];both=lambda f:[f(lambda a:a,lambda a:a),f(lambda a:L-a,lambda a:180-a)]
    if game=='football':
        ln(L/2,0,L/2,B);F.circle(*p(L/2,B/2),9.15*k);F.dot(*p(L/2,B/2),3)
        for X,A in((lambda a:a,lambda a:a),(lambda a:L-a,lambda a:180-a)):
            rc(min(X(0),X(16.5)),(B-40.32)/2,16.5,40.32);rc(min(X(0),X(5.5)),(B-18.32)/2,5.5,18.32);F.dot(*p(X(11),B/2),2.5);ar(X(11),B/2,9.15,A(-53.05),A(53.05));rc(min(X(0),X(-2.4)),(B-7.32)/2,2.4,7.32,sw=2,fill='white')
        for a,b,s in((0,0,270),(L,0,180),(L,B,90),(0,B,0)):ar(a,b,2,s,s+90)
        LB=[('centre circle',L/2-9,B/2-3,L*.36,B*.12),('penalty area',L-16.5,B*.24,L*.67,B*.1),('penalty spot',11,B/2,L*.3,B*.88)]
    elif game=='basketball':
        ln(L/2,0,L/2,B);F.circle(*p(L/2,B/2),1.8*k)
        for X,A in((lambda a:a,lambda a:a),(lambda a:L-a,lambda a:180-a)):
            rc(min(X(0),X(5.8)),(B-4.9)/2,5.8,4.9,fill='lred');ar(X(5.8),B/2,1.8,A(-90),A(90));t=degrees(math.asin((B/2-.9)/6.75));e=1.575+6.75*cos(radians(t));ln(X(0),.9,X(e),.9);ln(X(0),B-.9,X(e),B-.9);ar(X(1.575),B/2,6.75,A(-t),A(t));ln(X(1.2),B/2-.9,X(1.2),B/2+.9,w=3);F.circle(*p(X(1.575),B/2),.23*k+1,stroke='red')
        LB=[('three-point line',L-7.9,B/2-2.2,L*.6,B*.09),('free-throw line',5.8,B*.62,L*.36,B*.91)]
    elif game=='volleyball':
        ln(L/2,-.6,L/2,B+.6,w=4);ln(6,0,6,B);ln(12,0,12,B);LB=[('net',L/2,B*.3,L*.58,B*.14),('attack line',12,B*.3,L*.85,B*.16)]
        if labels:
            for i,(a,b) in enumerate([(1.5,B-1.5),(4.5,B-1.5),(4.5,B/2),(4.5,1.5),(1.5,1.5),(1.5,B/2)]):F.text(*p(a,b),str([1,2,3,4,5,6][i]),bold=True)
    elif game=='handball':
        ln(L/2,0,L/2,B)
        for X,A in((lambda a:a,lambda a:a),(lambda a:L-a,lambda a:180-a)):
            for r,d in((6,None),(9,'6 5')):
                t=min(90,degrees(math.asin(min(1,(B/2-1.5)/r)))) if r>8.5 else 90;ar(X(0),B/2-1.5,r,A(0),A(t),dash=d);ar(X(0),B/2+1.5,r,A(-t),A(0),dash=d);ln(X(r),B/2-1.5,X(r),B/2+1.5,dash=d)
            ln(X(7),B/2-.5,X(7),B/2+.5,w=3);rc(min(X(0),X(-1)),B/2-1.5,1,3,fill='white')
        LB=[('6 m line',L-5.2,B*.27,L*.62,B*.1),('9 m line',8,B*.74,L*.36,B*.9)]
    elif game=='tennis':
        q=(B-8.23)/2;ln(0,q,L,q);ln(0,B-q,L,B-q);ln(L/2,-.7,L/2,B+.7,w=4)
        for s in(-1,1):ln(L/2+s*6.4,q,L/2+s*6.4,B-q)
        ln(L/2-6.4,B/2,L/2+6.4,B/2);ln(0,B/2,.35,B/2);ln(L,B/2,L-.35,B/2);LB=[('net',L/2,B*.42,L*.57,B*.3),('service\nline',L/2+6.4,B*.66,L*.88,B*.72)]
    elif game=='badminton':
        ln(0,.46,L,.46);ln(0,B-.46,L,B-.46);ln(L/2,-.4,L/2,B+.4,w=4)
        for s in(-1,1):a=L/2+s*1.98;ln(a,0,a,B);b=L/2+s*(L/2-.76);ln(b,0,b,B);ln(a,B/2,L/2+s*L/2,B/2)
        LB=[('net',L/2,B*.3,L*.44,B*.2),('short\nservice line',L/2+1.98,B*.64,L*.8,B*.75)]
    elif game=='table tennis':ln(0,B/2,L,B/2,w=1.2);ln(L/2,-.1525,L/2,B+.1525,w=4);LB=[('net',L/2,B*.25,L*.6,B*.2)]
    elif game=='hockey':
        for a in(L/2,22.9,L-22.9):ln(a,0,a,B)
        for X,A in((lambda a:a,lambda a:a),(lambda a:L-a,lambda a:180-a)):
            ar(X(0),B/2-1.83,14.63,A(0),A(90));ar(X(0),B/2+1.83,14.63,A(-90),A(0));ln(X(14.63),B/2-1.83,X(14.63),B/2+1.83);F.dot(*p(X(6.4),B/2),2.6);rc(min(X(0),X(-1.8)),B/2-1.83,1.8,3.66,fill='white')
        LB=[('shooting\ncircle',13.5,B*.62,L*.37,B*.84)]
    elif game=='netball':
        for a in(L/3,2*L/3):ln(a,0,a,B)
        F.circle(*p(L/2,B/2),.45*k)
        for X,A in((lambda a:a,lambda a:a),(lambda a:L-a,lambda a:180-a)):ar(X(0),B/2,4.9,A(-90),A(90));F.dot(*p(X(.1),B/2),3.4,'red')
        if labels:
            for a,t in((L*.235,'goal\nthird'),(L/2,'centre third'),(L*.765,'goal\nthird')):F.text(*p(a,B*.15 if a==L/2 else B*.5),t)
            LB=[('goal circle',L-3.6,B*.72,L*.87,B*.93)]
    elif game=='track':
        S,r=84.39,36.5;cx0,cx1,cy=(L-S)/2,(L+S)/2,B/2
        for i in range(9):
            q=r+1.22*i;A,Bp=p(cx0,cy-q),p(cx1,cy-q);F.path(f'M{A[0]} {A[1]} L{Bp[0]} {Bp[1]} '+_arcd(*p(cx1,cy),q*k,q*k,90,-90,'L')+f' L{p(cx0,0)[0]} {p(0,cy+q)[1]} '+_arcd(*p(cx0,cy),q*k,q*k,270,90,'L')+' Z',w=2 if i in(0,8) else 1)
        ln(cx1,cy+r,cx1,cy+r+9.76,w=3.4,stroke='red')
        if labels:F.text(*p(L/2,B/2),'field');F.label('finish',*p(cx1,cy+r),*p(cx1-14,cy+r-12))
    del F.segs[n:]
    if labels:
        for t,a,b,c,d in LB:F.label(t,*p(a,b),*p(c,d),anchor='middle')
    if sizes:F.dim(p(0,B),p(L,B),f'{L:g} m' if game!='track' else '84.39 m straight, 400 m round',off=20) if game!='track' else F.text(x+w/2,y+h+16,'one lap in lane 1 = 400 m')
    if sizes and game!='track':F.dim(p(L,B),p(L,0),f'{B:g} m',off=16 if game not in('football','hockey','handball') else 18)
    return p
@kit('signs','F.sign("warning",70,60,icon="cow",label="animals on road")\nF.sign("no",200,60,icon="bus",label="no buses")\nF.sign("order",330,60,arrow=0,label="turn right")\nF.sign("stop",70,200,label="stop")\nF.sign("give way",200,200,label="give way")\nF.sign("lights",330,200,label="traffic light")')
def sign(F,kind,x=200,y=60,icon=None,words='',arrow=None,label='',s=84):
    "road and safety signs: warning (triangle), no (red ring with bar), limit (red ring with number in words), order (blue disc), stop, give way, lights; icon = picture of F.icon; arrow = angle"
    r=s/2;c=(x,y)
    if kind=='warning':P=[pol(x,y+r*.22,r*1.12,a) for a in(90,210,330)];F.polygon(P,fill='white',stroke='red',w=7);c=(x,y+r*.3);q=s*.46
    elif kind in('no','limit'):F.circle(x,y,r-3,fill='white',stroke='red',w=7);q=s*.6
    elif kind=='order':F.circle(x,y,r-2,fill='mblue');q=s*.6
    elif kind=='stop':F.polygon([pol(x,y,r,22.5+45*i) for i in range(8)],fill='red');F.text(x,y,'STOP',color='white',bold=True,halo=False,size=s*.24);q=0
    elif kind=='give way':F.polygon([pol(x,y-r*.22,r*1.1,a) for a in(270,30,150)],fill='white',stroke='red',w=8);q=0
    elif kind=='lights':
        F.rect(x-15,y-r,30,s,r=6,fill='mgrey')
        for i,(f,t) in enumerate((('red','red'),('mred','amber'),('green','green'))):F.circle(x,y-r+15+i*(s-30)/2,10,fill=f,w=1.6);F.text(x+22,y-r+15+i*(s-30)/2,t,anchor='start')
        q=0
    else:raise ValueError(kind)
    if icon:F.icon(icon,*c,q)
    if words:F.text(*c,words,size=s*.3,bold=True,halo=False)
    if arrow is not None:F.arrow(*pol(*c,r*.55,arrow+180),*pol(*c,r*.6,arrow),w=6,size=20)
    if kind=='no':F.seg(pol(x,y,r-4,135),pol(x,y,r-4,-45),stroke='red',w=5)
    if label:t=_wrap(label,118);F.text(x,y+r+F.size*.6*(1+t.count('\n'))+4,t)
# ==================================================================== set of figures, checks, contact sheets
class Set:
    """figures of one set of notes:  S=Set('j1-maths'); S.add('j1-maths-1-03',1,F,'Factors of 24 and 36','Two circles that overlap ...'); S.save()
    save() writes out/<name>.figures.json and puts n, title, alt into "figures" of the notes in out/<name>.json (figures added before stay; same number = replaced)"""
    def __init__(s,name,folder=None):
        s.base=os.path.join(folder or os.path.join(HERE,'out'),name);s.figs={};s.meta={}
        if os.path.exists(s.base+'.figures.json'):s.figs=json.load(open(s.base+'.figures.json',encoding='utf-8'))
    def add(s,note,n,F,title,alt):k=f'{note}-{n}';s.figs[k]=F if isinstance(F,str) else F.svg(k);s.meta.setdefault(note,{})[n]=dict(n=n,title=title,alt=alt)
    def remove(s,note,n):s.figs.pop(f'{note}-{n}',None);s.meta.setdefault(note,{})[n]=None
    def save(s):
        def w(p,d,**k):
            with open(p+'.tmp','w',encoding='utf-8') as f:json.dump(d,f,ensure_ascii=False,**k)
            os.replace(p+'.tmp',p)
        if os.path.exists(s.base+'.json'):
            d=json.load(open(s.base+'.json',encoding='utf-8'));ids={n['id'] for n in d['notes']}
            for i in s.meta:
                if i not in ids:raise ValueError('no note '+i)
            for n in d['notes']:
                if n['id'] in s.meta:
                    m={f['n']:f for f in n.get('figures',[])};m.update(s.meta[n['id']]);n['figures']=[m[k] for k in sorted(m) if m[k]]
                    if not n['figures']:del n['figures']
            w(s.base+'.json',d,indent=1)
        else:print('WARN no notes file',s.base+'.json')
        w(s.base+'.figures.json',dict(sorted(s.figs.items())),indent=0);print(len(s.figs),'figures in',s.base+'.figures.json')
_OK={'svg','g','path','circle','ellipse','rect','line','polyline','polygon','text','tspan','title','desc'}
def check_svg(t):
    "problems and warnings of one drawing: (errors, warnings)"
    import xml.etree.ElementTree as ET
    E=[];W=[]
    if not isinstance(t,str):return ['not a text'],[]
    if '<!' in t or '<?' in t:E.append('comment, DOCTYPE or <? not allowed')
    try:r=ET.fromstring(t) if '<!' not in t else None
    except ET.ParseError as e:return E+[f'broken XML: {e}'],W
    if r is None:return E,W
    loc=lambda q:q.split('}')[-1]
    if loc(r.tag)!='svg':return ['root is not svg'],W
    if not r.tag.startswith('{http://www.w3.org/2000/svg}'):E.append('no xmlns')
    for a in('width','height'):
        if a in r.attrib:E.append(a+' on the svg')
    vb=[]
    try:vb=[float(q) for q in re.split(r'[ ,]+',r.get('viewBox','').strip())]
    except ValueError:pass
    if len(vb)!=4 or not all(map(math.isfinite,vb)) or vb[2]<=0 or vb[3]<=0:return E+['viewBox missing or wrong'],W
    if vb[3]>vb[2]*1.75:W.append(f'very high: {vb[2]:.0f} x {vb[3]:.0f}')
    fam=set();small=[1e9,''];n=[0]
    def go(e,fs):
        n[0]+=1;g=loc(e.tag)
        if g not in _OK:E.append(f'<{g}> not allowed')
        for a,v in e.attrib.items():
            a=loc(a).lower()
            if a.startswith('on') or a in('href','src','style','class','id'):E.append(f'attribute {a} not allowed')
            if re.search(r'url\s*\(|https?:|javascript:|data:',v,re.I):E.append(f'outside thing in {a}')
            if a=='font-size':
                try:fs=float(v)
                except ValueError:E.append('font-size not a number')
            if a in('fill','stroke') and re.fullmatch(r'#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?',v):
                h=v[1:] if len(v)==7 else ''.join(c*2 for c in v[1:]);R,G,B=[int(h[i:i+2],16)/255 for i in(0,2,4)];m,q=max(R,G,B),min(R,G,B)
                if m-q>.09:fam.add(round((60*((G-B)/(m-q)%6 if m==R else (B-R)/(m-q)+2 if m==G else (R-G)/(m-q)+4))/45)%8)
        if g in('text','tspan') and (e.text or '').strip() and fs<small[0]:small[:]=[fs,e.text.strip()]
        for c in e:go(c,fs)
    go(r,16)
    if small[0]<13*vb[2]/400-.3:E.append(f'text too small: {small[0]:g} in a {vb[2]:g} wide frame ("{small[1][:30]}"), at least {13*vb[2]/400:.1f}')
    if len(fam)>4:W.append(f'{len(fam)} colours')
    if n[0]<3:E.append('empty drawing')
    k=len(t.encode())/1024
    if k>40:E.append(f'{k:.0f} KB, too big')
    elif k>24:W.append(f'{k:.0f} KB')
    return list(dict.fromkeys(E)),W
def check_figures(notes_file):
    "used by check.py: (errors, warnings) as lists of (note id, words) for one notes file and its .figures.json"
    E=[];W=[];d=json.load(open(notes_file,encoding='utf-8'));p=re.sub(r'\.json$','.figures.json',notes_file);figs={}
    if os.path.exists(p):
        try:figs=json.load(open(p,encoding='utf-8'))
        except ValueError as e:return [('-',f'figures file is broken: {e}')],W
        if not isinstance(figs,dict):return [('-','figures file is not {id: svg}')],W
    want=set();tot=0
    for n in d.get('notes',[]):
        i=n.get('id','?');L=n.get('figures',[]);txt='\n'.join(str(n.get(k,'')) for k in('introduction','presentation','evaluation','assignment'));N=[]
        if not isinstance(L,list) or not all(isinstance(f,dict) for f in L):E.append((i,'figures is not a list of {n,title,alt}'));continue
        if len(L)>3:E.append((i,f'{len(L)} figures, at most 3'))
        for f in L:
            k=f.get('n');N.append(k);tot+=1;key=f'{i}-{k}';want.add(key)
            if set(f)-{'n','title','alt'}:E.append((i,f'figure {k}: unknown field {sorted(set(f)-{"n","title","alt"})}'))
            for a,lo,hi in(('title',3,110),('alt',15,400)):
                v=f.get(a)
                if not isinstance(v,str) or not lo<=len(v.strip())<=hi:E.append((i,f'figure {k}: {a} missing, too short or too long'))
                elif '\u2014' in v:E.append((i,f'figure {k}: long dash in {a}'))
            if key not in figs:E.append((i,f'figure {k}: no drawing {key} in the figures file'))
            if not re.search(rf'\bFigure {k}\b',txt):E.append((i,f'"Figure {k}" is not named in the text'))
        if N!=list(range(1,len(N)+1)):E.append((i,f'figure numbers {N}, should be 1, 2, 3'))
        for m in sorted({m for a in re.findall(r'\bFig(?:ure|ures|\.)? ?(\d+(?:(?:, | and | or | to )\d+)*)',txt) for m in re.findall(r'\d+',a)},key=int):
            if int(m) not in N:E.append((i,f'text names Figure {m}, which does not exist'))
        o=[(m.start(),k) for k in N for m in [re.search(rf'\bFigures? (?:\d, |\d and |\d or |\d to )*{k}\b',txt)] if m];q=[k for _,k in sorted(o)]
        if q!=sorted(q):E.append((i,f'the text names the figures in the order {q}: number them in the order of the text (introduction, presentation, evaluation, assignment)'))
    for k,t in figs.items():
        if k not in want:E.append((k,'drawing that no note names'))
        e,w=check_svg(t);E+=[(k,m) for m in e];W+=[(k,m) for m in w]
    if not figs and not tot:W.append(('-','set has no figures yet'))
    return E,W
_JS=r'''
const {chromium}=require('playwright');const fs=require('fs');(async()=>{
const b=await chromium.launch();const p=await b.newPage({viewport:{width:1130,height:900},deviceScaleFactor:1.25});
const jobs=JSON.parse(fs.readFileSync(process.argv[2],'utf8'));
for(const j of jobs){await p.goto('file://'+j.html);
const m=await p.evaluate(()=>{const out=[];for(const c of document.querySelectorAll('.c')){const s=c.querySelector('svg');if(!s){out.push(c.id+': no svg');continue}const f=s.getBoundingClientRect(),T=[...s.querySelectorAll('text')].map(t=>[t.textContent,t.getBoundingClientRect()]);
for(let i=0;i<T.length;i++){const a=T[i][1];if(a.left<f.left-1||a.right>f.right+1||a.top<f.top-2||a.bottom>f.bottom+3)out.push(c.id+': "'+T[i][0]+'" leaves the frame');
for(let k=i+1;k<T.length;k++){const d=T[k][1],w=Math.min(a.right,d.right)-Math.max(a.left,d.left),h=Math.min(a.bottom,d.bottom)-Math.max(a.top,d.top);if(w>1.5&&h>4.5)out.push(c.id+': "'+T[i][0]+'" on "'+T[k][0]+'"')}}}return out});
m.forEach(x=>console.log('seen '+x));await p.screenshot({path:j.png,fullPage:true})}await b.close()})().catch(e=>{console.error(e.message);process.exit(1)})'''
def sheet(figs,out,per=12,big=False):
    "contact sheets of {id: svg}: 12 a sheet, every figure 340 px wide as on a phone; big=True: 2 a sheet, side by side, 540 px wide. Gives back the names of the pictures"
    import subprocess,tempfile
    if isinstance(figs,str):figs=json.load(open(figs,encoding='utf-8'))
    if big:per=min(per,4)
    W,C=(530,2) if big else (340,3);K=list(figs);stem=re.sub(r'\.png$','',os.path.abspath(out));J=[]
    with tempfile.TemporaryDirectory() as D:
        for q in range(0,len(K),per):
            png=stem+('.png' if len(K)<=per else f'-{q//per+1}.png');h=os.path.join(D,f'{q}.html');cols=[[] for _ in range(C)];H=[0]*C
            for k in K[q:q+per]:
                v=re.search(r'viewBox="([^"]*)"',figs[k]);v=[float(z) for z in v[1].split()] if v else [0,0,400,300];c=H.index(min(H));H[c]+=W*v[3]/v[2]+50;cols[c].append(f'<div class=c id="{_esc(k)}"><b>{_esc(k)}</b>{figs[k]}</div>')
            open(h,'w',encoding='utf-8').write('<!doctype html><meta charset=utf-8><style>body{margin:0;padding:8px;width:1114px;display:flex;gap:8px;align-items:flex-start;background:#ddd;font:13px Arial}.k{width:'+str(W+26)+'px}.c{background:#fff;margin-bottom:8px;padding:6px 12px 10px}.c b{display:block;margin-bottom:4px;color:#555}svg{width:'+str(W)+'px;display:block}</style>'+''.join('<div class=k>'+''.join(c)+'</div>' for c in cols));J.append(dict(html=h,png=png))
        js=os.path.join(D,'s.js');open(js,'w').write(_JS);jf=os.path.join(D,'j.json');json.dump(J,open(jf,'w'));env=dict(os.environ)
        env.setdefault('NODE_PATH',subprocess.run(['npm','root','-g'],capture_output=True,text=True).stdout.strip());env.setdefault('PLAYWRIGHT_BROWSERS_PATH','/opt/pw-browsers')
        r=subprocess.run(['node',js,jf],env=env,capture_output=True,text=True)
        if r.returncode:raise SystemExit('sheet: '+r.stderr)
        if r.stdout:print(r.stdout.strip())
    return [j['png'] for j in J]
def example(code,name='example'):
    "runs the lines of an example on a new Figure F and gives back F"
    F=Figure();exec(code,dict(globals(),F=F));return F
def manual(what=''):
    "text of the manual for one helper, one group, or all"
    L=[];G={}
    for n,(g,f,ex) in KIT.items():G.setdefault(g,[]).append(n)
    if what in KIT or what in G:
        for n in([what] if what in KIT else G[what]):g,f,ex=KIT[n];L+=[f'F.{n}{str(inspect.signature(f)).replace("(F, ","(").replace("(F)","()")}','    '+(f.__doc__ or '').replace('\n','\n    ')]+['    example: '+e.replace('\n','\n             ') for e in(ex if n not in('icon','tool') else ex[:0])]+['']
    elif what:return f'nothing called {what}; groups: '+', '.join(G)
    else:
        for g,N in G.items():L.append(f'{g}: '+' '.join(N))
    return '\n'.join(L)
def main(a):
    c=a[0] if a else 'help'
    if c in('sheet','big') and len(a)>=3:
        d=json.load(open(a[1],encoding='utf-8'));d={k:v for k,v in d.items() if len(a)<4 or any(k.startswith(q) for q in a[3:])};print(*sheet(d,a[2],big=c=='big'),sep='\n')
    elif c=='examples':
        out={}
        for n,(g,f,ex) in KIT.items():
            for i,e in enumerate(ex):k=f'{n}-{i+1}' if len(ex)>1 else n;out[k]=example(e).svg(k)
        p=a[1] if len(a)>1 else os.path.join(HERE,'examples.json');json.dump(out,open(p,'w',encoding='utf-8'),ensure_ascii=False,indent=0);print(len(out),'examples in',p)
        import glob
        if len(a)<2:
            [os.remove(q) for q in glob.glob(os.path.join(HERE,'examples-sheet-*.png'))]
            sheet(out,os.path.join(HERE,'examples.png'),per=len(out));sheet(out,os.path.join(HERE,'examples-sheet.png'))
        for k,v in out.items():
            e,w=check_svg(v)
            for m in e+w:print(k,m)
    elif c=='icons':print('icons:',', '.join(_IC),'\ntools:',', '.join(_TL),'\nlab:',', '.join(_LAB),'\nweather:',', '.join(_WX))
    elif c in('ready','find'):
        w=' '.join(a[1:]).lower();L=[(f'F.ready("{k}")',v['title'],v['source']) for k,v in fig_more._ready().items()]
        if c=='find':
            import glob
            s={q[2] for q in L}
            for f in sorted(glob.glob(os.path.join(HERE,'out','*.json'))):
                if not f.endswith('.figures.json'):L+=[('',g['title']+' :: '+g['alt'],f"{n['id']}-{g['n']}") for n in json.load(open(f,encoding='utf-8'))['notes'] for g in n.get('figures',[]) if f"{n['id']}-{g['n']}" not in s]
        [print(x,b,'[from '+z+']') for x,b,z in L if all(q in (x+b+z).lower() for q in w.split())]
    elif c=='check':
        for f in a[1:]:
            E,W=check_figures(f);[print(f'{os.path.basename(f)} {i}: {m}') for i,m in E];[print(f'warning {os.path.basename(f)} {i}: {m}') for i,m in W]
    elif c=='help':print(manual(a[1]) if len(a)>1 else __doc__+'\n'+manual())
    else:print(__doc__)
# ==================================================================== more helpers, pictures and ready figures
if __name__=='__main__':sys.modules['fig']=sys.modules['__main__']
if os.path.exists(os.path.join(HERE,'fig_more.py')) and os.environ.get('FIG_MORE')!='0':
    if HERE not in sys.path:sys.path.insert(0,HERE)
    import fig_more
    cross=getattr(fig_more,"cross",None)
if __name__=='__main__':main(sys.argv[1:])
