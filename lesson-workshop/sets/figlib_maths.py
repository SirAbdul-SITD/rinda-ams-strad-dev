"""shared by the three maths scripts: text edits on a clean copy of the notes, and a few drawings the kit does not have"""
import sys,json,re,os
sys.path.insert(0,'/work/ln')
from fig import *
from math import *
class Notes:
    "always starts from orig.json, so a script can run again and again"
    def __init__(s,name):
        s.name=name;s.p=f'/work/ln/out/{name}.json';s.d=json.load(open(f'/work/ln/tmp/fig-{name}/orig.json',encoding='utf-8'));s.N={n['id'][len(name)+1:]:n for n in s.d['notes']}
        q=f'/work/ln/out/{name}.figures.json'
        if os.path.exists(q):os.remove(q)
    def r(s,i,f,a,b):
        v=s.N[i][f]
        assert v.count(a)==1,(i,f,v.count(a),a)
        s.N[i][f]=v.replace(a,b)
    def end(s,i,step):
        "End of the first period after this step"
        v=s.N[i]['presentation'];m=re.search(rf'\n+Step {step+1}:',v);assert m,(i,step)
        s.N[i]['presentation']=v[:m.start()]+'\nEnd of the first period.'+v[m.start():]
    def save(s):
        with open(s.p,'w',encoding='utf-8') as f:json.dump(s.d,f,ensure_ascii=False,indent=1)
def balance(F,x,y,left,right,tilt=0,w=150,words=''):
    """beam balance hung from a string; left/right = list of ('bag',word) ('stone',) ('biro',); tilt = degrees, + = left side down"""
    F.line(x,y-34,x,y);F.dot(x,y,3.5)
    L=pol(x,y,w/2,180+tilt);R=pol(x,y,w/2,tilt);F.seg(L,R,w=5)
    for P,it in((L,left),(R,right)):
        X,Y=P;b=Y+72;F.polyline([(X-32,b),(X,Y),(X+32,b)],w=1.4);F.path(f'M{X-34} {b} L{X+34} {b} L{X+26} {b+10} L{X-26} {b+10} Z',fill='lgrey')
        n=sum(q[0]=='stone' for q in it);bag=[q for q in it if q[0]=='bag'];x0=X-(6 if bag else 0)
        if bag:F.path(f'M{X-28} {b} L{X-30} {b-22} L{X-22} {b-28} L{X-8} {b-28} L{X-1} {b-22} L{X-3} {b} Z',fill='lred');F.text(X-15,b-12,bag[0][1],halo=False,bold=True)
        pos=[(7,0),(17,0),(12,1)] if bag else [(-15,0),(-5,0),(5,0),(15,0),(-10,1),(0,1),(10,1)] if n!=4 else [(-15,0),(-5,0),(5,0),(15,0)]
        if n==1:F.ellipse(X,b-9,13,9,fill='mgrey')
        else:
            for k in range(n):F.circle(X+pos[k][0]+(4 if bag else 0),b-6-pos[k][1]*9,4.8,fill='mgrey',w=1.4)
        if any(q[0]=='biro' for q in it):F.rect(X-20,b-6,34,5,fill='mblue',sw=1.3);F.polygon([(X+14,b-6),(X+22,b-3.5),(X+14,b-1)],w=1.3)
    if words:F.text(x,y+112+abs(sin(radians(tilt))*w/2),words)
def jumplines(F,a,b,hi):
    "jumps of a and of b on two number lines under each other; common multiples joined"
    f=F.numberline(0,hi,step=a,y=70,jumps=[(i,i+a) for i in range(0,hi,a)]);g=F.numberline(0,hi,step=b,y=180,jumps=[(i,i+b) for i in range(0,hi,b)])
    X=lambda v:25+v/hi*350
    F.text(25,18,f'Jumps of {a}',anchor='start',bold=True);F.text(25,115,f'Jumps of {b}',anchor='start',bold=True);return X
def strips(F,parts,w=300,x=70,h=34,y=14,gap=12):
    for i,(s,n) in enumerate(parts):F.fractionbar(s,n,x=x,y=y+i*(h+gap),w=w,h=h,words=f'{s}/{n}')
    F.line(x+w*parts[0][0]/parts[0][1],y-10,x+w*parts[0][0]/parts[0][1],y+len(parts)*(h+gap),dash=True,stroke='red')
def brace(F,x1,x2,y,t,up=False,**k):
    s=-1 if up else 1;m=(x1+x2)/2;F.path(f'M{x1} {y} L{x1} {y+7*s} L{x2} {y+7*s} L{x2} {y}',w=1.4);F.line(m,y+7*s,m,y+12*s,w=1.4);F.text(m,y+(23 if not up else -22),t,**k)
def grid(F,x,y,c,r,u):F.path(' '.join([f'M{x+i*u} {y} L{x+i*u} {y+r*u}' for i in range(c+1)]+[f'M{x} {y+j*u} L{x+c*u} {y+j*u}' for j in range(r+1)]),w=.9,stroke='grey')
def carc(F,c,r,P,s=9):"compass mark round c through P";d=direction(c,P);F.arc(*c,r,d-s,d+s,stroke='blue',w=1.7)
def cross(c1,r1,c2,r2,up=True):
    "crossing point of two circles; up: the one higher on the paper"
    D=dist(c1,c2);a=(r1*r1-r2*r2+D*D)/(2*D);h=sqrt(r1*r1-a*a);M=mid(c1,c2,a/D);ux,uy=(c2[0]-c1[0])/D,(c2[1]-c1[1])/D
    Q=[(M[0]-uy*h,M[1]+ux*h),(M[0]+uy*h,M[1]-ux*h)];return sorted(Q,key=lambda q:q[1])[0 if up else 1]
def name(F,P,t,dx=0,dy=0):F.text(P[0]+dx,P[1]+dy,t,bold=True)
