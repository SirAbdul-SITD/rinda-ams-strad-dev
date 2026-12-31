"""more helpers and small pictures for fig.py (it loads this file by itself). Same rules: F first, @kit(group, examples), pictures in the square -50..50 with @_ic(name)"""
from fig import *
from fig import _ic,_IC,_TL,_LAB,_WX,_n
import random as _random,json as _json,os as _os
from math import asin

# ---- pictures
P={};fig_ic=_IC;import fig as K
def _p(n):
    "a picture of the kit with the same name wins"
    def f(g):
        P[n]=g
        if n not in _IC:_IC[n]=g
        return g
    return f
@_p('door')
def _(F):F.rect(-28,-48,56,94,fill='mred');F.rect(-18,-38,36,32,fill='lred',sw=1.4);F.rect(-18,4,36,32,fill='lred',sw=1.4);F.dot(21,-1,4)
@_p('window')
def _(F):F.rect(-40,-38,80,74,fill='lblue',sw=4);F.line(0,-38,0,36,w=3);F.line(-40,-1,40,-1,w=3);F.line(-46,40,46,40,w=5)
@_p('board')
def _(F):
    F.rect(-50,-36,100,62,fill='green',sw=3)
    for y,b in((-18,22),(-4,34),(10,8)):F.curve([(-36,y),(-20,y-3),(0,y+2),(b,y)],stroke='white',w=2.4)
    F.line(-50,32,50,32,w=4);F.rect(20,26,14,5,fill='white',sw=1.2)
@_p('broom')
def _(F):
    F.path('M-7 -48 L7 -48 L9 -22 L24 46 L-24 46 L-9 -22 Z',fill='lred')
    for a,b in((-14,-5),(-5,-2),(5,2),(14,5)):F.line(b,-46,a,45,w=1.2)
    F.rect(-10,-30,20,9,r=2,fill='mred')
@_p('gate')
def _(F):
    for x in(-48,38):F.rect(x,-40,10,86,fill='mgrey')
    F.rect(-38,-28,76,68,fill='none',sw=3);F.line(0,-28,0,40,w=3);F.line(-38,6,38,6,w=2)
    for x in(-28,-19,-10,10,19,28):F.line(x,-28,x,40,w=2)
@_p('flag')
def _(F):
    F.line(-34,-46,-34,46,w=4)
    for i,c in enumerate(('green','white','green')):F.rect(-32+i*24,-42,24,42,fill=c,sw=1.4)
@_p('flower')
def _(F):
    F.line(0,-10,0,46,w=3.4,stroke='green');F.path('M0 32 C10 10 30 10 36 14 C30 30 14 36 0 32 Z M0 40 C-10 20 -28 20 -34 24 C-28 38 -14 44 0 40 Z',fill='mgreen')
    for a in range(0,360,60):F.ellipse(*pol(0,-22,15,a+30),12,8,rot=a+30,fill='lred')
    F.circle(0,-22,8,fill='red')
@_p('bird')
def _(F):
    F.path('M-50 -4 L-26 -6 C-14 -26 6 -30 16 -28 C20 -40 40 -42 42 -26 L54 -22 L42 -18 C40 4 20 18 -4 16 C-18 14 -26 8 -30 4 L-48 6 Z',fill='lblue');F.path('M-20 -4 C-4 -20 14 -14 18 -8 C10 8 -8 10 -20 -4 Z',fill='mblue');F.dot(32,-28,3)
    F.line(0,16,-3,36);F.line(9,15,8,36);F.line(-11,36,5,36);F.line(2,37,17,37)
@_p('stone')
def _(F):F.path('M-42 22 L-34 -10 L-8 -28 L24 -22 L42 4 L36 26 L-10 32 Z',fill='mgrey');F.path('M-34 -10 L-4 -2 L24 -22 M-4 -2 L-10 32',w=1.3)
@_p('market')
def _(F):
    F.line(-40,-20,-40,46,w=4);F.line(40,-20,40,46,w=4);F.path('M-38 -44 L38 -44 L50 -18 L-50 -18 Z',fill='white')
    for i in(0,2,4):F.path(f'M{-38+i*15.2} -44 L{-22.8+i*15.2} -44 L{-30+i*20} -18 L{-50+i*20} -18 Z',fill='mred')
    for x in(-26,-13,-19.5):F.circle(x,14 if x!=-19.5 else 4,7,fill='red',w=1.4)
    F.circle(8,12,9,fill='mgreen',w=1.4);F.circle(25,12,9,fill='mgreen',w=1.4);F.rect(-46,21,92,9,fill='lred')
@_p('farm')
def _(F):
    F.path('M-50 40 Q-38 16 -25 40 Q-12 16 0 40 Q12 16 25 40 Q38 16 50 40 Z',fill='mred')
    for x in(-37,-12.5,12.5,37):
        F.line(x,28,x,-26,w=2.6,stroke='green')
        for g,y in((-1,2),(1,-6),(-1,-16),(1,-24)):F.curve([(x,y+8),(x+g*7,y-4),(x+g*11,y+4)],w=2.2,stroke='green')
@_p('clinic')
def _(F):F.rect(-46,-22,92,66,fill='white');F.rect(-50,-34,100,13,fill='mblue');F.rect(-9,14,18,30,fill='mblue');F.rect(-36,6,18,18,fill='lblue',sw=1.6);F.rect(18,6,18,18,fill='lblue',sw=1.6);F.text(0,-8,'CLINIC',size=13,bold=True,halo=False)
@_p('church')
def _(F):F.path('M-34 44 L-34 2 L0 -22 L34 2 L34 44 Z',fill='lgrey');F.path('M-9 44 L-9 22 C-9 10 9 10 9 22 L9 44 Z',fill='mred');F.line(0,-50,0,-22,w=4);F.line(-9,-40,9,-40,w=4);F.rect(-27,14,10,16,fill='lblue',sw=1.4);F.rect(17,14,10,16,fill='lblue',sw=1.4)
@_p('mosque')
def _(F):
    F.path('M-20 6 C-34 -14 -8 -26 -2 -34 C4 -26 30 -14 16 6 Z',fill='mgreen');F.rect(-30,6,56,38,fill='lgrey');F.path('M-11 44 L-11 26 C-11 18 -2 14 -2 12 C-2 14 7 18 7 26 L7 44 Z',fill='white');F.rect(32,-20,12,64,fill='lgrey');F.path('M30 -20 L38 -36 L46 -20 Z',fill='mgreen')
    F.path('M1 -48 C-9 -50 -9 -36 1 -38 C-5 -40 -5 -46 1 -48 Z',fill='ink',w=1);F.line(-2,-36,-2,-33)
@_p('road')
def _(F):F.path('M-14 -40 L14 -40 L46 44 L-46 44 Z',fill='mgrey');[F.path(f'M{-a} {y} L{a} {y} L{a*1.35} {y+h} L{-a*1.35} {y+h} Z',fill='white',stroke='none') for y,h,a in((-34,10,1.4),(-14,16,2.2),(14,22,3.4))]
@_p('river')
def _(F):
    F.path('M-10 -40 C20 -20 -40 0 -20 20 C-10 30 -30 38 -40 44 L30 44 C46 30 20 20 14 8 C4 -10 40 -20 14 -40 Z',fill='mblue')
    F.path('M-46 -30 L-24 -30 M26 -22 L46 -22 M-46 6 L-32 6 M34 14 L48 14',stroke='green',w=3)
@_p('nest')
def _(F):
    for x in(-15,0,15):F.ellipse(x,-7,9,12,fill='white')
    F.path('M-42 -4 C-38 40 38 40 42 -4 C20 8 -20 8 -42 -4 Z',fill='mred');F.path('M-34 8 L6 18 M-20 26 L22 8 M-6 30 L34 10 M-30 18 L-4 12 M8 28 L30 20',w=1.4);F.line(-52,34,52,26,w=5)
@_p('kennel')
def _(F):F.rect(-34,-12,68,54,fill='lgrey');F.path('M-44 -10 L0 -44 L44 -10 Z',fill='mred');F.path('M-15 42 L-15 14 C-15 -4 15 -4 15 14 L15 42 Z',fill='ink')
@_p('hole')
def _(F):F.path('M-50 -12 L50 -12 L50 40 L-50 40 Z',fill='lred',stroke='none');F.path('M-50 -12 L-12 -12 M14 -12 L50 -12',w=2.6);F.path('M-12 -12 C-10 6 -22 10 -26 18 C-28 34 30 36 34 22 C32 8 12 8 14 -12 Z',fill='white');F.path('M-40 -12 L-42 -24 M-36 -12 L-34 -26 M34 -12 L32 -26 M39 -12 L42 -24',stroke='green',w=2.4)
@_p('soap')
def _(F):F.rect(-36,-12,72,36,r=12,fill='mgreen');F.rect(-24,-4,48,20,r=8,sw=1.4);[F.circle(x,y,r,fill='white',w=1.4) for x,y,r in((-24,-24,8),(-8,-30,6),(8,-22,7),(24,-30,5))]
@_p('sponge')
def _(F):
    F.path('M-38 -16 C-20 -26 20 -26 38 -16 C44 0 42 16 36 24 C14 32 -16 32 -36 24 C-44 12 -44 -2 -38 -16 Z',fill='lred');[F.ellipse(x,y,r,r*.7,w=1.4) for x,y,r in((-22,-6,5),(-4,-12,4),(14,-6,6),(28,4,4),(-28,12,4),(-8,8,6),(10,16,4),(0,22,3),(26,18,3))]
@_p('towel')
def _(F):F.line(-46,-40,46,-40,w=5);F.path('M-28 -44 L28 -44 L28 42 L-28 42 Z',fill='lblue');F.path('M-28 22 L28 22 M-28 29 L28 29',stroke='blue',w=3);[F.line(x,42,x,49,w=1.6) for x in range(-24,28,8)]
@_p('comb')
def _(F):F.path('M-44 -20 L44 -20 L44 -4 L-44 -4 Z',fill='mred');[F.line(x,-4,x,26,w=2.4) for x in range(-42,44,7)]
@_p('toothbrush')
def _(F):F.path('M-46 6 C-20 2 0 10 18 4 L46 4 L46 12 L18 14 C0 20 -20 12 -46 16 Z',fill='mblue');[F.line(x,4,x,-10,w=2.4) for x in range(21,46,4)]
@_p('chewing stick')
def _(F):F.path('M-44 14 L30 -14 L34 -6 L-40 22 Z',fill='mred');[F.line(32,-10,44+a,-20+b,w=1.4) for a,b in((-4,-3),(0,0),(2,4),(3,8))]
@_p('knife')
def _(F):F.path('M-6 -8 L48 -8 C40 8 20 12 -6 12 Z',fill='lgrey');F.rect(-48,-9,42,18,r=5,fill='mred');F.dot(-36,0,2.5);F.dot(-20,0,2.5)
@_p('socket')
def _(F):F.rect(-32,-34,64,64,r=6,fill='white',sw=2.4);F.rect(-4.5,-22,9,17,fill='ink',sw=0);F.rect(-22,6,15,8,fill='ink',sw=0);F.rect(7,6,15,8,fill='ink',sw=0)
@_p('matches')
def _(F):
    F.path('M-42 -2 L20 -2 L20 28 L-42 28 Z',fill='mblue');F.path('M-42 28 L20 28 L20 36 L-42 36 Z',fill='mred')
    F.line(-4,-10,34,-26,w=4,stroke='grey');F.ellipse(36,-27,6,5,fill='red')
    F.line(-30,-10,2,-32,w=4,stroke='grey');F.ellipse(4,-33,6,5,fill='red')
@_p('broken bottle')
def _(F):F.path('M-16 44 L-20 6 L-12 14 L-6 -4 L2 12 L10 -8 L20 4 L16 44 Z',fill='mgreen');F.path('M28 40 L40 18 L46 42 Z M-46 42 L-38 24 L-28 40 Z',fill='mgreen')
@_p('hot pot')
def _(F):
    F.path('M-34 -10 C-34 24 34 24 34 -10 Z',fill='mgrey');F.line(-42,-10,42,-10,w=4);[F.curve([(x,-18),(x-5,-26),(x+4,-34),(x,-44)],w=1.8) for x in(-16,0,16)]
    F.path('M-24 44 C-30 32 -18 30 -16 22 C-8 30 -6 26 0 20 C4 28 12 28 14 22 C20 30 28 34 22 44 Z',fill='mred',stroke='red')
@_p('medicine')
def _(F):F.rect(-12,-44,24,14,fill='mgrey');F.path('M-10 -30 L10 -30 L10 -22 L22 -14 L22 44 L-22 44 L-22 -14 L-10 -22 Z',fill='mred');F.rect(-22,-2,44,30,fill='white',sw=1.6);F.path('M-14 7 L14 7 M-14 13 L14 13 M-14 19 L4 19',w=1.6)
@_p('tomato')
def _(F):F.path('M0 -22 C30 -40 48 -8 40 16 C30 44 -30 44 -40 16 C-48 -8 -30 -40 0 -22 Z',fill='#d7261e');F.path('M0 -22 L-16 -30 M0 -22 L16 -30 M0 -22 L-10 -12 M0 -22 L12 -12 M0 -22 L2 -40',stroke='green',w=4)
@_p('banana')
def _(F):F.path('M-40 -28 C-30 20 10 38 42 22 L46 14 C16 22 -14 0 -30 -34 Z',fill='#f7d21e');F.path('M-34 -26 C-20 12 14 28 42 18',w=1.3);F.path('M-40 -28 L-42 -42 L-34 -44 L-30 -34 Z',fill='grey')
@_p('bottle')
def _(F):F.path('M-8 -36 L8 -36 L8 -24 C20 -16 18 -10 18 0 L18 44 L-18 44 L-18 0 C-18 -10 -20 -16 -8 -24 Z',fill='lblue');F.rect(-10,-47,20,11,fill='blue')
@_p('dry stick')
def _(F):F.path('M-46 18 L20 -8 L44 -26 L48 -20 L24 0 L-42 26 Z',fill='mred');F.path('M-8 4 L-18 -14 L-13 -16 L0 0 Z',fill='mred')
@_p('nail')
def _(F):F.path('M-34 -4 L42 -4 L50 0 L42 4 L-34 4 Z',fill='mgrey');F.rect(-42,-13,8,26,fill='grey')
@_p('key')
def _(F):F.circle(-28,0,17,fill='mgrey');F.circle(-28,0,8,fill='white');F.path('M-11 -4 L46 -4 L46 14 L38 14 L38 4 L30 4 L30 12 L22 12 L22 4 L-11 4 Z',fill='mgrey')
@_p('coin')
def _(F):F.circle(0,0,26,fill='mgrey');F.circle(0,0,20,w=1.4);F.text(0,0,'₦1',bold=True,halo=False)
@_p('spoon')
def _(F):F.ellipse(-30,0,18,12,fill='mgrey');F.path('M-12 -3 L48 -5 L48 5 L-12 3 Z',fill='mgrey')
@_p('chick')
def _(F):F.path('M-30 -4 C-20 -4 -14 -6 -6 -14 C-6 -34 24 -34 24 -14 L36 -10 L24 -6 C28 20 10 28 -4 26 C-22 24 -28 8 -30 -4 Z',fill='#f7e08a');F.dot(14,-18,3);F.line(-2,26,-4,42);F.line(8,25,8,42);F.line(-12,42,2,42);F.line(2,43,16,43)
@_p('tap')
def _(F):F.path('M-46 -14 L10 -14 C30 -14 32 0 32 14 L16 14 C16 4 12 2 6 2 L-46 2 Z',fill='mgrey');F.rect(-14,-28,10,14,fill='mgrey');F.line(-28,-31,10,-31,w=6);F.path('M24 22 C16 34 20 42 24 42 C28 42 32 34 24 22 Z',fill='mblue',w=1.4)
@_p('borehole')
def _(F):
    F.path('M-50 0 L50 0 L50 46 L-50 46 Z',fill='lred',stroke='none');F.rect(-50,32,100,14,fill='mblue',sw=0);F.line(-50,0,50,0,w=2.4)
    F.rect(-7,-30,14,70,fill='mgrey');F.path('M-4 -30 L-34 -44',w=5);F.path('M7 -20 L24 -20 L24 -14',w=5)
@_p('sea')
def _(F):
    F.rect(-50,-10,100,54,fill='mblue',sw=0)
    for y in(2,16,30):F.curve([(-50,y),(-38,y-6),(-25,y),(-12,y-6),(0,y),(12,y-6),(25,y),(38,y-6),(50,y)],stroke='white',w=2)
    F.path('M-20 -14 L20 -14 L12 0 L-14 0 Z',fill='mred');F.path('M0 -16 L0 -46 L20 -20 Z',fill='white')
@_p('meat')
def _(F):F.path('M-30 -20 C-10 -36 30 -28 34 -4 C36 18 10 28 -10 20 C-20 14 -40 0 -30 -20 Z',fill='mred');F.circle(4,-4,8,fill='white');F.path('M-18 -12 C-8 -20 16 -20 22 -8',w=1.4)
@_p('milk')
def _(F):F.path('M-20 -36 L20 -36 L16 40 L-16 40 Z',fill='white');F.path('M-19 -20 L19 -20 L16 40 L-16 40 Z',fill='lgrey')
@_p('rice')
def _(F):
    F.path('M-36 0 C-28 -34 28 -34 36 0 Z',fill='white');[F.ellipse(x,y,4,1.8,rot=r,w=1.2) for x,y,r in((-18,-8,20),(-8,-18,-30),(4,-8,10),(14,-18,40),(22,-7,-20),(0,-24,0))]
    F.path('M-46 0 L46 0 C40 34 -40 34 -46 0 Z',fill='mblue')
@_p('beans')
def _(F):[F.ellipse(x,y,14,9,rot=r,fill='mred') for x,y,r in((-22,8,20),(4,14,-25),(28,6,60),(-6,-12,40),(18,-18,0))]
@_p('ant')
def _(F):
    F.path('M-6 0 L-20 -22 L-28 -20 M0 2 L0 -24 M6 0 L20 -22 L27 -20 M-6 6 L-20 26 L-28 24 M0 6 L0 28 M6 6 L18 26 L26 24 M34 -10 L46 -22 M38 -6 L50 -10',w=2.2)
    F.ellipse(-26,3,20,13,fill='grey');F.ellipse(2,2,11,7,fill='grey');F.circle(26,0,11,fill='grey');F.dot(30,-3,2.4,'white')
@_p('worm')
def _(F):
    F.curve([(-44,10),(-24,-10),(-4,8),(16,-8),(42,4)],w=11);F.curve([(-44,10),(-24,-10),(-4,8),(16,-8),(42,4)],w=7,stroke='mred')
@_p('kid')
def _(F):F.icon('goat',0,0,100)
@_p('boat')
def _(F):F.path('M-46 0 L46 0 C36 24 -36 24 -46 0 Z',fill='mred');F.line(-10,-34,20,34,w=3)
@_p('shoe')
def _(F):F.path('M-40 -22 L-12 -22 C-8 -4 10 2 34 6 C44 8 44 20 40 24 L-42 24 C-46 8 -44 -8 -40 -22 Z',fill='mred');F.path('M-42 24 L40 24 L40 31 L-42 31 Z',fill='grey');F.path('M-8 -12 L4 -16 M-1 -5 L10 -10',w=2)
@_p('elephant')
def _(F):
    F.path('M-44 -6 C-40 -34 -4 -34 6 -30 C22 -42 42 -26 40 -6 C40 10 44 22 48 28 L40 32 C32 22 30 12 28 6 L18 6 L18 40 L4 40 L4 16 L-18 16 L-18 40 L-32 40 L-34 12 C-40 8 -44 4 -44 -6 Z',fill='mgrey');F.path('M4 -26 C-6 -10 0 8 12 6 C20 -4 20 -20 4 -26 Z',fill='lgrey');F.dot(28,-16,2.6);F.path('M29 4 C36 10 42 6 44 2',w=3);F.path('M-44 -6 L-50 14',w=2.4)
@kit('maths','F.balance(200,60,[("bag","x"),("stone",),("stone",)],[("stone",)]*5,words="x + 2 = 5")')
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
@kit('maths','F.jumplines(4,6,24)')
def jumplines(F,a,b,hi):
    "jumps of a and of b on two number lines under each other; common multiples joined"
    f=F.numberline(0,hi,step=a,y=70,jumps=[(i,i+a) for i in range(0,hi,a)]);g=F.numberline(0,hi,step=b,y=180,jumps=[(i,i+b) for i in range(0,hi,b)])
    X=lambda v:25+v/hi*350
    F.text(25,18,f'Jumps of {a}',anchor='start',bold=True);F.text(25,115,f'Jumps of {b}',anchor='start',bold=True);return X
@kit('maths','F.strips([(1,2),(2,4),(4,8)])')
def strips(F,parts,w=300,x=70,h=34,y=14,gap=12):
    "fraction strips under each other: parts=[(1,2),(2,4)]; the broken line shows that they are equal"
    for i,(s,n) in enumerate(parts):F.fractionbar(s,n,x=x,y=y+i*(h+gap),w=w,h=h,words=f'{s}/{n}')
    F.line(x+w*parts[0][0]/parts[0][1],y-10,x+w*parts[0][0]/parts[0][1],y+len(parts)*(h+gap),dash=True,stroke='red')
@kit('maths','F.rect(60,20,220,40,fill="lblue");F.brace(60,280,66,"12 cm");F.brace(60,170,14,"6 cm",up=True)')
def brace(F,x1,x2,y,t,up=False,**k):
    "bracket with words under (up=True: over) the length x1..x2 at height y"
    s=-1 if up else 1;m=(x1+x2)/2;F.path(f'M{x1} {y} L{x1} {y+7*s} L{x2} {y+7*s} L{x2} {y}',w=1.4);F.line(m,y+7*s,m,y+12*s,w=1.4);F.text(m,y+(23 if not up else -22),t,**k)
@kit('maths')
def carc(F,c,r,P,s=9):"compass mark round c with radius r through the point P";"compass mark round c through P";d=direction(c,P);F.arc(*c,r,d-s,d+s,stroke='blue',w=1.7)

def cross(c1,r1,c2,r2,up=True):
    "crossing point of two circles; up: the one higher on the paper"
    D=dist(c1,c2);a=(r1*r1-r2*r2+D*D)/(2*D);h=sqrt(r1*r1-a*a);M=mid(c1,c2,a/D);ux,uy=(c2[0]-c1[0])/D,(c2[1]-c1[1])/D
    Q=[(M[0]-uy*h,M[1]+ux*h),(M[0]+uy*h,M[1]-ux*h)];return sorted(Q,key=lambda q:q[1])[0 if up else 1]
@kit('people and letters')
def mark(F,x,y,n):"white number n in a blue circle";F.circle(x,y,9.5,fill='blue',w=0,stroke='none');F.text(x,y,str(n),bold=True,color='white',halo=False,size=13)
@kit('people and letters',"F.letter([('1','r','12 Oke Street,\\nIbadan,\\n4 May 2026.'),('2','l','Dear Amina,'),('3','p','I hope you are well ...'),('4','r','Your friend,\\nTunde')])")
def letter(F,parts,x=26,w=370,y=6):
    "parts=[(number or '',place,words[,bold])]; place l left, r right block, c centre, p indented; the number stands in the margin"
    n=len(F.items);F.items.append('');Y=y+18
    for m,p,t in parts:
        k=t.count('\n')+1;b=p.endswith('*');p=p[0]
        if p=='c':F.text(x+w/2,Y+(k-1)*8.4,t,bold=True)
        else:F.text({'l':x+12,'r':x+w-152,'p':x+12}[p],Y+(k-1)*8.4,('\u2003' if p=='p' else '')+t,anchor='start',bold=b)
        if m:F.mark(x-13 if p!='r' else x+w-168,Y,m)
        Y+=k*16.8+8
    F.rect(x,y,w,Y-y-2,fill='white',sw=2);F.items[n]=F.items.pop()
@kit('people and letters',"F.pencil(110,20,120,'long');F.pencil(110,50,180,'longer','mblue')")
def pencil(F,x,y,L,t,fill='mred'):
    "pencil of length L with words t to its left"
    F.rect(x,y-8,L-22,16,fill=fill);F.line(x,y,x+L-22,y,w=1);F.polygon([(x+L-22,y-8),(x+L,y),(x+L-22,y+8)],fill='white');F.polygon([(x+L-8,y-3),(x+L,y),(x+L-8,y+3)],fill='ink',stroke='none');F.text(x-10,y,t,anchor='end',bold=True)
@kit('people and letters',"F.tunes([('Falling tune',False,['Where do you live?']),('Rising tune',True,['Is it raining?'])])")
def tunes(F,groups):
    "groups=[(heading,up,[(words)])]"
    Y=12
    for h,up,L in groups:
        F.text(8,Y,h,anchor='start',bold=True);Y+=30
        for t in L:
            F.text(20,Y,t,anchor='start');X=max(20+textwidth(t,14)+16,250);c='red' if up else 'blue'
            F.curvearrow([(X,Y+6),(X+36,Y+4),(X+62,Y-6),(X+80,Y-20)] if up else [(X,Y-14),(X+36,Y-12),(X+62,Y-2),(X+80,Y+13)],stroke=c,w=3,size=13);Y+=38
        Y+=8
@kit('people and letters')
def ball(F,x,y,r=15):"football";F.circle(x,y,r,fill='mred');F.arc(x-r*1.1,y,r*.95,-52,52,w=1.4) if 0 else F.path(f'M{x-r} {y} L{x+r} {y} M{x} {y-r} C{x+r*.8} {y-r*.4} {x+r*.8} {y+r*.4} {x} {y+r}',w=1.3)
@kit('people and letters',"F.stick(80,130,1,mouth='smile',shirt='lblue');F.stick(200,130,1,arms=((-30,-50),(24,-90)),mouth='laugh');F.stick(320,130,1,legs=(((-14,-18),(-30,0)),((12,-18),(24,-2))),mouth='sad',lean=4)")
def stick(F,x,y,k=1,arms=((-18,-16),(18,-16)),legs=((-11,0),(11,0)),lean=0,c='ink',mouth='',shirt=''):
    "stick person; x,y = the ground under the feet, 100 high; arms, legs: ends (or two points: elbow, hand) measured from x,y"
    with F.at(x,y,k):
        N_=(lean,-68);H=(0,-34)
        for L in legs:F.polyline([H]+([L] if not isinstance(L[0],tuple) else list(L)),w=3.4,stroke=c)
        if shirt:F.polygon([(N_[0]-9,-66),(N_[0]+9,-66),(9,-34),(-9,-34)],fill=shirt,w=2)
        else:F.line(*N_,*H,w=3.4,stroke=c)
        for A in arms:F.polyline([(N_[0],-62)]+([A] if not isinstance(A[0],tuple) else list(A)),w=3.4,stroke=c)
        hx,hy=lean*1.3,-84;F.circle(hx,hy,15,fill='white',w=2.6);F.dot(hx-5,hy-3,1.8);F.dot(hx+5,hy-3,1.8)
        if mouth=='smile':F.path(f'M{hx-7} {hy+3} Q{hx} {hy+12} {hx+7} {hy+3}',w=2)
        elif mouth=='laugh':F.path(f'M{hx-7} {hy+2} L{hx+7} {hy+2} Q{hx} {hy+15} {hx-7} {hy+2} Z',fill='mred',w=1.6)
        elif mouth=='sad':F.path(f'M{hx-6} {hy+9} Q{hx} {hy+2} {hx+6} {hy+9}',w=2)
        elif mouth=='o':F.ellipse(hx,hy+6,3,4,w=1.8)
        else:F.line(hx-5,hy+6,hx+5,hy+6,w=2)
@kit('people and letters',"F.panel(10,10,185,110,1,'First he plays.');F.panel(205,10,185,110,2,'Then he looks\\nfor the key.');F.stick(100,112,.8,mouth='smile');F.stick(298,112,.8,mouth='sad')")
def panel(F,x,y,w,h,n,t):
    "one box of a picture story: number n in the corner, words t under it"
    F.rect(x,y,w,h,r=5,fill='white',sw=1.8);F.text(x+w/2,y+h+12+8.4*t.count('\n'),t);F.mark(x+13,y+13,n)
@kit('biology','F.fishbody()')
def fishbody(F):
    "a tilapia, seen from its left side, about 60..335 wide, 40..175 high"
    F.polygon([(112,72),(118,44),(150,34),(200,38),(240,50),(262,66),(268,92),(200,72)],fill='lgreen')
    for a,b,c,d in((128,66,130,41),(146,60,150,34),(164,58,170,35),(182,58,190,37),(200,62,209,40),(218,68,228,46),(236,76,246,55)):F.line(a,b,c,d,w=1.2)
    F.polygon([(284,98),(334,72),(328,113),(334,154),(284,128)],fill='lgreen')
    for y in(86,100,113,126,140):F.line(292,113+(y-113)*.5,324,y,w=1.2)
    F.path('M142 160 L150 190 L176 178 L172 162 Z',fill='lgreen');F.path('M206 154 L232 178 L262 158 L256 138 Z',fill='lgreen')
    F.path('M60 116 C82 74 128 56 170 56 C216 58 250 88 286 98 L286 128 C252 136 216 166 166 167 C118 166 80 146 60 116 Z',fill='lblue',w=2.4)
    F.circle(92,102,7,fill='white');F.dot(92,102,3);F.line(60,116,72,120,w=1.6)
    F.path('M116 74 C136 96 136 132 114 154',w=2.4)
    F.path('M134 116 C150 106 176 116 182 130 C166 140 144 134 134 116 Z',fill='lgreen')
    F.path('M136 88 C164 78 196 80 222 90',dash='5 3',w=1.8);F.path('M206 110 C236 110 260 112 284 113',dash='5 3',w=1.8)
@kit('pictures',"F.pictures(['door', 'window', 'board', 'broom', 'gate', 'flag', 'flower', 'bird', 'stone', 'market', 'farm', 'clinic'])", "F.pictures(['church', 'mosque', 'road', 'river', 'nest', 'kennel', 'hole', 'soap', 'sponge', 'towel', 'comb', 'toothbrush'])", "F.pictures(['chewing stick', 'knife', 'socket', 'matches', 'broken bottle', 'hot pot', 'medicine', 'tomato', 'banana', 'bottle', 'dry stick', 'nail'])", "F.pictures(['key', 'coin', 'spoon', 'chick', 'tap', 'borehole', 'sea', 'meat', 'milk', 'rice', 'beans', 'ant'])", "F.pictures(['worm', 'kid', 'boat', 'shoe', 'elephant'])")
def pictures(F,items,cols=4,s=62,x0=0,w=400,y=36,row=None):
    "small pictures in rows with their words; items = names of icons or tools, or (name,words)"
    row=row or s+34;c=w/cols
    for i,q in enumerate(items):
        n,t=q if isinstance(q,tuple) else (q,q);r,k=divmod(i,cols);left=len(items)-r*cols;sh=(cols-left)*c/2 if left<cols else 0
        (F.icon if n in _IC else F.tool)(n,x0+c*(k+.5)+sh,y+r*row,s,t)

# ---- whole ready figures of finished sets
_R=None
def _ready():
    global _R
    if _R is None:_R=_json.load(open(_os.path.join(HERE,'fig_ready.json'),encoding='utf-8'))
    return _R
@kit('ready','F.ready("mitosis")','F.ready("skeleton",{"clavicle":"collar bone","tibia":"","fibula":""})','with F.at(0,0,.5):F.ready("moss and fern",labels=False)\nF.text(100,150,"moss and fern")')
def ready(F,name,labels=True):
    """whole figure of a finished set, drawn as it was there (words, sizes, 400 wide). List: python3 fig.py ready
    labels=False: no words (then make it smaller with F.at and add your own); {"old words":"new words","old words":""}: change or leave out some. Words must be right for YOUR class: read them"""
    R=_ready()
    if name not in R:raise ValueError('ready: '+', '.join(R))
    d=labels if isinstance(labels,dict) else {};used=set()
    def new(t):
        t=str(t)
        if t in d:used.add(t);return d[t]
        return t
    K={k:getattr(F,k) for k in('text','label','labels')}
    if labels is False:F.text=F.label=F.labels=lambda *a,**k:None
    elif d:
        F.text=lambda x,y,t,**k:K['text'](x,y,new(t),**k)
        F.label=lambda t,*a,**k:K['label'](new(t),*a,**k) if new(t) else None
        F.labels=lambda I,*a,**k:K['labels']([(new(i[0]),*i[1:]) for i in I if new(i[0])],*a,**k)
    try:
        import fig,random
        ns=dict(vars(fig),**globals(),F=F,random=random);random.seed(1);exec(R[name]['code'],ns)
    finally:
        for k in K:F.__dict__.pop(k,None)
    for t in d:
        if t not in used:F.warn.append(f'ready "{name}" has no words "{t}"')
