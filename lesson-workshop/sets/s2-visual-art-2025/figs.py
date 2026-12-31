import sys,math;sys.path.insert(0,'/work/ln/tmp/s1-marketing-2025')
from mk import *
S=Set('s2-visual-art-2025');I='s2-visual-art-2025-'
C=lambda x,y,r,a:(x+r*math.cos(math.radians(a)),y+r*math.sin(math.radians(a)))
def tri(F,x,y,w,h,**k):F.polygon([(x-w/2,y+h/2),(x+w/2,y+h/2),(x,y-h/2)],**k)
def cells(F,names,cols=3,w=124,h=142,g=8,lh=2):
    out=[]
    n=len(names)
    for i,(a,b) in enumerate(names):
        row=i//cols;inrow=min(cols,n-row*cols);off=(cols-inrow)*(w+g)/2
        x=6+off+(w+g)*(i%cols);y=6+(h+g)*row
        F.rect(x,y,w,h,r=6,fill='none',sw=1);t(F,x+w/2,y+h-(31 if b else 16),a,'middle',True)
        if b:t(F,x+w/2,y+h-14,b,'middle',z=13)
        out.append((x+w/2,y+(h-38)/2))
    return out
# 1-11 five actions
F=Figure()
c=cells(F,[('Repeat','rhythm'),('Overlap','depth begins'),('Turn','awake or calm'),('Grow','distance'),('Cut','empty form')])
x,y=c[0];[F.rect(x-52+28*i,y-12,20,24,fill='ink') for i in range(4)]
x,y=c[1];F.circle(x-16,y,28,fill='mgrey');F.rect(x-8,y-12,44,44,fill='white');tri(F,x+26,y-18,40,36,fill='ink')
x,y=c[2];F.rect(x-50,y-10,36,36,fill='ink');F.polygon([(x+26,y-26),(x+52,y),(x+26,y+26),(x,y)],fill='ink')
x,y=c[3];tri(F,x-42,y+26,14,14,fill='ink');tri(F,x-16,y+18,30,30,fill='ink');tri(F,x+28,y+5,54,56,fill='ink')
x,y=c[4];F.circle(x-6,y,38,fill='ink');F.polygon([(x-6,y),(x+46,y-32),(x+46,y+32)],fill='white',stroke='white')
S.add(I+'1-11',1,F,'Five actions with plane shapes','Repeat: four equal bars in a row. Overlap: circle, square and triangle cover each other. Turn: a square on its side and one on its corner. Grow: three triangles, small to large. Cut: a circle with a piece taken out.')
# nets
F=Figure();k=9;x0=10;y0=60
xs=[0,6,10,16,20]
for a,b,f in((0,6,'lblue'),(6,10,'lgrey'),(10,16,'lblue'),(16,20,'lgrey')):F.rect(x0+k*a,y0,k*(b-a),90,fill=f)
F.rect(x0,y0-36,54,36,fill='white');F.rect(x0,y0+90,54,36,fill='white')
t(F,x0+27,y0-18,'top','middle');t(F,x0+27,y0+108,'base','middle')
for a,s in((27,'wall'),(72,'wall'),(117,'wall'),(162,'wall')):t(F,x0+a,y0+45,s,'middle',z=13)
F.polygon([(x0+180,y0+4),(x0+189,y0+10),(x0+189,y0+80),(x0+180,y0+86)],fill='white',dash=True)
F.label('tab',x0+185,y0+20,x0+178,y0-18)
yb=y0+90
for a,b,s in((6,10,'4 cm'),(10,16,'6 cm'),(16,20,'4 cm')):F.dim((x0+k*a,yb+8),(x0+k*b,yb+8),s,14)
F.dim((x0,yb+44),(x0+54,yb+44),'6 cm',14)
F.line(x0+186,y0+90,x0+210,y0+90,w=1);F.line(x0+192,y0,x0+210,y0,w=1);F.arrow(x0+204,y0+46,x0+204,y0,both=False);F.arrow(x0+204,y0+46,x0+204,y0+90)
t(F,x0+204,y0+104,'10 cm','middle',z=13)
px,py=318,y0+45;h=22.5;H=52.5
F.rect(px-h,py-h,45,45,fill='lgrey');t(F,px,py-8,'base','middle',z=13);t(F,px,py+9,'6 cm','middle',z=13)
for P in(((px-h,py-h),(px+h,py-h),(px,py-h-H)),((px-h,py+h),(px+h,py+h),(px,py+h+H)),((px-h,py-h),(px-h,py+h),(px-h-H,py)),((px+h,py-h),(px+h,py+h),(px+h+H,py))):F.polygon(list(P),fill='lblue')
F.line(px,py+h,px,py+h+H,w=1.2,dash='4 3');t(F,px+30,py+h+38,'7 cm')
t(F,118,yb+96,'Cuboid','middle',True);t(F,px,yb+96,'Square pyramid','middle',True)
S.add(I+'1-11',2,F,'Two nets','Left: the net of a cuboid with four walls in a row, 6, 4, 6 and 4 cm wide and 10 cm high, top and base of 6 cm by 4 cm and a tab. Right: the net of a pyramid, a square of 6 cm with four triangles 7 cm high.')
# 2-07 land & work
F=Figure();t(F,66,16,'Land','middle',True);t(F,200,16,'Material','middle',True);t(F,334,16,'Work','middle',True)
R=[('Savanna\n(north)','cotton, leather,\ngrass, calabash','weaving, leather\nwork, baskets','white'),('Forest\n(south)','hard wood, raffia,\npalm, camwood','carving, mats,\nbody colour','lgreen'),('Rivers and\nvalleys','clay, reeds','pots, figures,\nmats','lblue'),('Mines and\ntrade','tin, copper, iron,\nglass beads','casting, forging,\nbeadwork','lgrey')]
for i,(a,b,c1,f) in enumerate(R):
    y=32+72*i
    F.rect(6,y,110,58,r=6,fill=f);F.rect(138,y,124,58,r=6,fill='white');F.rect(284,y,112,58,r=6,fill='white') if 0 else F.rect(282,y,114,58,r=6,fill='white')
    for x,s,bb in((61,a,True),(200,b,False),(339,c1,False)):
        n=s.split('\n')
        for j,q in enumerate(n):t(F,x,y+29+17*(j-(len(n)-1)/2),q,'middle',bb,13)
    F.arrow(118,y+29,137,y+29);F.arrow(263,y+29,281,y+29)
S.add(I+'2-07',1,F,'From the land to the work','Four rows from land to material to work. Savanna: cotton, leather, grass, calabash for weaving, leather work, coiled baskets. Forest: hard wood, raffia, palm, camwood for carving, mats, body colour. Rivers and valleys: clay and reeds for pots, figures, mats. Mines and trade: tin, copper, iron and glass beads for casting, forging and beadwork.')
# 2-08 motifs
F=Figure()
c=cells(F,[('Knot','Hausa'),('Birds','Yoruba'),('Uli curve','Igbo'),('Guilloche','Benin'),('Stripes, squares','Tiv, Nupe'),('Nsibidi sign','Efik, Ejagham')])
x,y=c[0]
for w,col in((13,'ink'),(8,'white')):
    F.polygon([(x-30,y-30),(x+30,y-30),(x+30,y+30),(x-30,y+30)],fill='none',w=w,stroke=col);F.polygon([(x,y-42),(x+42,y),(x,y+42),(x-42,y)],fill='none',w=w,stroke=col)
x,y=c[1]
for s in(-1,1):
    X=lambda a:x+s*a
    F.path(f'M{X(4)} {y+10} C{X(10)} {y+34} {X(40)} {y+30} {X(52)} {y+4} C{X(40)} {y+8} {X(32)} {y-2} {X(26)} {y-14} C{X(22)} {y-30} {X(8)} {y-28} {X(8)} {y-14} L{X(2)} {y-10} L{X(9)} {y-6} C{X(10)} {y} {X(4)} {y+2} {X(4)} {y+10} Z',fill='ink');F.circle(X(14),y-16,3,fill='white')
x,y=c[2];F.polyline([(x-14+a*2.7*math.cos(a),y+4+a*2.7*math.sin(a)) for a in[i*.25 for i in range(3,38)]],w=4);F.path(f'M{x+18} {y+34} Q{x+52} {y+20} {x+42} {y-36}',fill='none',w=4);[F.circle(x+a,y+b,3.5,fill='ink') for a,b in((24,-30),(12,-38),(30,-16))]
x,y=c[3]
import math as m
def wave(F,x0,x1,y,A,L,sg,w,col):F.polyline([(q,y-sg*A*m.cos(2*m.pi*(q-x0)/L)) for q in[x0+(x1-x0)*i/60 for i in range(61)]],w=w,stroke=col)
for w,col in((10,'ink'),(6,'white')):
    wave(F,x-54,x+54,y,18,54,1,w,col);wave(F,x-54,x+54,y,18,54,-1,w,col)
[F.circle(x-54+27*i,y,4,fill='ink') for i in range(1,4) if 1]
F.line(x-56,y-32,x+56,y-32,w=2);F.line(x-56,y+32,x+56,y+32,w=2)
x,y=c[4];[F.rect(x-50+16*i,y-38,8,76,fill='ink') for i in range(2)];[F.rect(x+20+16*i,y-38,8,76,fill='ink') for i in range(2)];[F.rect(x-14+12*(i%2),y-38+12.6*i,12,12.6,fill='ink') for i in range(6)]
x,y=c[5];F.path(f'M{x-22} {y-36} Q{x+14} {y} {x-22} {y+36}',fill='none',w=4);F.path(f'M{x+22} {y-36} Q{x-14} {y} {x+22} {y+36}',fill='none',w=4)
S.add(I+'2-08',1,F,'Motifs from six traditions','Six simplified drawings: an interlaced knot (Hausa), two birds back to back (Yoruba), an uli curve with dots (Igbo), a guilloche band (Benin), stripes and squares (Tiv, Nupe), two arcs that meet (nsibidi, Efik and Ejagham).')
# plait
F=Figure();x0=25;k=19;W=18*k;H=3*k;y=52
def wv(sg,off,q):return y+H/2-sg*(H/2-6)*m.cos(m.pi*(q-x0)/(3*k))+off
F.rect(x0,y-4,W,H+8,fill='none',sw=1)
for i in range(7):F.line(x0+3*k*i,y-12,x0+3*k*i,y+H+4,w=1,dash='4 3');t(F,x0+3*k*i,y-22,str(3*i),'middle')
def st(sg,a,b,yy=0,w=1):
    pts=[(q,wv(sg,yy,q)) for q in[a+(b-a)*i/40 for i in range(41)]];return pts
F.polyline(st(1,x0,x0+W),w=3,stroke='blue');F.polyline(st(-1,x0,x0+W),w=3,stroke='red')
t(F,x0,y+H+22,'1  Two waves between marks of 3 cm')
y=172
B=y
def strand(sg,a,b,col):
    p=st(sg,a,b);F.polyline(p,w=15,stroke='ink');F.polyline(p,w=11,stroke=col)
strand(1,x0,x0+W,'mblue');strand(-1,x0,x0+W,'mred')
for i in range(6):
    cx=x0+k*(1.5+3*i)
    if i%2==0:
        p=st(1,cx-20,cx+20);F.polyline(p,w=15,stroke='ink');p=st(1,cx-22,cx+22);F.polyline(p,w=11,stroke='mblue')
for i in range(7):F.circle(x0+3*k*i,y+H/2,4,fill='ink') if 0<i<6 else None
t(F,x0,y+H+30,'2  Bands: A over, under, over ...')
F.rect(x0+250,y+H+22,16,16,fill='mblue');t(F,x0+272,y+H+30,'A');F.rect(x0+296,y+H+22,16,16,fill='mred');t(F,x0+318,y+H+30,'B')
S.add(I+'2-08',2,F,'A plait of two strands','Above: two waves run against each other between marks at 0, 3, 6 to 18 cm; they cross six times. Below: the waves have become bands; strand A goes over at the first crossing, under at the second, over at the third and so on. Dots fill the eyes.')
# 2-09 table
S.add(I+'2-09',1,tab([['Approach','In or on?','Edge','Good for'],['Weaving','in','stepped','stripes, checks'],['Resist dyeing','on','soft','single pieces'],['Printing','on','sharp','many pieces'],['Hand painting','on','free','one or few'],['Embroidery','on','raised','precious clothes'],['Applique','on','sharp','flags, costumes'],['Digital printing','on','sharp','many colours']],[118,68,72,128]),'Seven approaches compared','A table of seven approaches. Weaving is structural, in the cloth; resist dyeing, printing, hand painting, embroidery, applique and digital printing are put on the cloth. It gives the kind of edge and what each is good for.')
# 3-01 six techniques
F=Figure()
c=cells(F,[('Scraping','two tones'),('Carving','motif stands up'),('Pressure','fine cut lines'),('Scorching','browned parts'),('Pyro-engraving','burnt dark lines'),('Colouring','dyed ground')])
def bowl(x,y,f):F.path(f'M{x-50} {y-26} C{x-48} {y+52} {x+48} {y+52} {x+50} {y-26} Z',fill=f)
def leaf(x,y,f,**k):F.path(f'M{x} {y-20} C{x+20} {y-6} {x+16} {y+14} {x} {y+22} C{x-16} {y+14} {x-20} {y-6} {x} {y-20} Z',fill=f,**k)
for i,(f) in enumerate(('lgrey','lgrey','white','white','white','mred')):
    x,y=c[i];bowl(x,y,f);F.ellipse(x,y-26,50,7,fill='white')
x,y=c[0];[leaf(x+a,y+5,'white',w=1.2) for a in(-26,0,26)] if 0 else [leaf(x+a,y+5,'mgrey',w=1.2) for a in(-24,0,24)]
x,y=c[1];[leaf(x+a+3,y+8,'ink') for a in(-22,14)];[leaf(x+a,y+5,'white') for a in(-22,14)]
x,y=c[2];[F.line(x-34+9*i,y-10,x-30+7.5*i,y+20-abs(i-4)*0,w=1) for i in range(9)];F.line(x-44,y-10,x+44,y-10,w=1);F.line(x-36,y+20,x+36,y+20,w=1)
x,y=c[3];[F.circle(x+a,y+4,11,fill='mgrey',stroke='grey') for a in(-28,0,28)]
x,y=c[4];F.polyline([(x-42+12*i,y-8 if i%2 else y+10) for i in range(8)],w=4.5);F.line(x-30,y+20,x+30,y+20,w=4.5)
x,y=c[5];[F.circle(x+a,y+2,7,fill='white') for a in(-30,-10,10,30)];F.line(x-34,y+18,x+34,y+18,w=4,stroke='white')
S.add(I+'3-01',1,F,'Six ways to decorate a calabash','Six half calabashes. Scraping leaves darker leaves on a paler ground; carving makes leaves stand up; pressure engraving gives thin lines; scorching browns round parts; pyro-engraving gives thick dark zigzag lines; colouring shows light dots on a dyed ground.')
F=Figure();x,y,r=150,150,118
F.circle(x,y,r,fill='white');F.circle(x,y,r-20,fill='none');F.circle(x,y,34,fill='lgrey')
for i in range(5):
    a=-90+72*i;p=C(x,y,r,a);q=C(x,y,34,a);F.line(*p,*q,w=2);F.circle(*p,5,fill='red')
    b=a+36
    for rr,s in((82,13),(50,7)):F.circle(*C(x,y,rr,b),s,fill='lblue')
P5=[C(x,y,(26 if j%2==0 else 11),-90+36*j) for j in range(10)];F.polygon(P5,fill='mred',w=1.5)
for tx,ty,s,px,py in((290,36,'mark at the rim',*C(x,y,r,-90)),(290,92,'narrow band',*C(x,y,r-10,-25)),(290,150,'motif: large above,',*C(x,y,82,18)),(290,262,'star at the bottom',*C(x,y,15,55))):
    t(F,tx,ty,s,z=13);F.line(tx-4,ty,px,py,w=1,)
t(F,290,167,'small below',z=13)
F.arc(x,y,r+12,18+0,90-3) if 0 else None
t(F,x,290,'60 cm ÷ 5 = 12 cm from mark to mark','middle',True)
S.add(I+'3-01',2,F,'The round divided into five fields','A bowl seen from below. Five marks on the rim, 12 cm apart, are joined with the middle. A narrow band runs along the rim, a star sits at the bottom; in each field the motifs grow smaller towards the middle.')
# 3-02
F=Figure()
def wall(i,a,b):
    y=6+128*i;F.rect(150,y,240,112,fill='white');F.rect(246,y+34,48,78,fill='mgrey');t(F,6,y+36,a,b=True)
    for j,q in enumerate(b.split('\n')):t(F,6,y+56+17*j,q,z=13)
    return y
y=wall(0,'North','relief in plaster\nround the entrance')
F.rect(236,y+24,68,88,fill='none',sw=3)
F.rect(246,y+34,48,78,fill='mgrey')
for x in(196,344):
    F.polygon([(x,y+30),(x+26,y+56),(x,y+82),(x-26,y+56)],fill='none',w=5);F.rect(x-17,y+39,34,34,fill='none',sw=5)
F.polyline([(156+12*i,y+100 if i%2 else y+90) for i in range(7)],w=3);F.polyline([(310+12*i,y+100 if i%2 else y+90) for i in range(7)],w=3)
[F.polygon([(156+a,y+0),(166+a,y-0+0),(161+a,y+0)],fill='ink') for a in()]
y=wall(1,'South-east','uli: long curves,\nmuch empty space')
F.path(f'M160 {y+92} C170 {y+20} 214 {y+16} 214 {y+50} C214 {y+72} 188 {y+70} 192 {y+50}',fill='none',w=4)
F.path(f'M310 {y+24} C350 {y+30} 372 {y+60} 366 {y+98}',fill='none',w=4,stroke='red');F.circle(334,y+70,10,fill='none');F.circle(334,y+70,3,fill='ink');[F.circle(a,y+b,3,fill='ink') for a,b in((318,44),(328,50),(338,57),(176,100),(188,102))]
y=wall(2,'South-west','bands and figures,\nrenewed for feasts')
F.rect(150,y+80,96,32,fill='mred');F.rect(294,y+80,96,32,fill='mred');[F.circle(162+18*i,y+96,5,fill='white') for i in range(5)];[F.circle(306+18*i,y+96,5,fill='white') for i in range(5)]
F.rect(150,y+68,96,12,fill='mblue');F.rect(294,y+68,96,12,fill='mblue')
for x in(192,346):
    F.path(f'M{x-22} {y+50} C{x-10} {y+30} {x+4} {y+34} {x+8} {y+24} L{x+20} {y+26} L{x+12} {y+32} C{x+14} {y+54} {x-4} {y+58} {x-22} {y+50} Z',fill='white');F.line(x-4,y+54,x-4,y+66);F.line(x+4,y+52,x+4,y+66)
S.add(I+'3-02',1,F,'Three walls','Three walls with a door. North: knots and zigzags in raised plaster round the entrance. South-east: uli with long curves, few signs and much empty space. South-west: painted bands with dots and birds above them.')
# 3-04
F=Figure()
c=cells(F,[('Coiling','rounds are sewn'),('Plaiting','flat strips cross'),('Wickerwork','stakes and weaver')],h=160)
x,y=c[0];F.polyline([(x+(4+1.35*a)*math.cos(a),y+(4+1.35*a)*math.sin(a)) for a in[i*.15 for i in range(0,222)]],w=5,stroke='grey')
for rr in(14,22.5,31,39.5):
    for i in range(int(rr/2.6)):a=i*360/int(rr/2.6);F.line(*C(x,y,rr-1,a),*C(x,y,rr+6,a+6),w=1.4,stroke='red')
x,y=c[1];s=18
for i in range(5):
    for j in range(5):
        a,b=x-45+s*i,y-45+s*j;v=(i+j)%2
        F.rect(a,b,s,s,fill='mgrey' if v else 'white',sw=1.2)
x,y=c[2]
for i in range(7):F.line(x-36+12*i,y-50,x-30+10*i,y+46,w=4)
for r0 in range(7):
    yy=y+40-12*r0;ww=32+.9*r0*1.0
    pts=[]
    F.line(x-ww-5,yy,x+ww+5,yy,w=6,stroke='mred')
    for i in range(7):
        if (i+r0)%2:
            f=(yy-(y-50))/96;xx=(x-36+12*i)+(6-2*i)*f;F.line(xx,yy-6,xx,yy+6,w=4)
S.add(I+'3-04',1,F,'Three techniques of basketry','Coiling: a bundle laid in a spiral, each round sewn to the one before. Plaiting: flat strips cross over and under. Wickerwork: a soft weaver goes in front of one stiff stake and behind the next.')
F=Figure()
def ring(x,y,n,ttl,two):
    pos=[C(x,y,62,-90+360*i/n) for i in range(n)]
    def path(k0,turn,col):
        pts=[]
        for i in range(0,n*12+1):
            a=-90+360*i/(n*12);ph=math.cos(math.pi*(i/12+k0));pts.append(C(x,y,62+turn+11*ph,a))
        F.polyline(pts,w=3,stroke=col)
    path(0,0,'blue')
    if two:path(n,0,'red')
    for p in pos:F.circle(*p,5,fill='ink')
    t(F,x,y-10,ttl,'middle',True)
ring(100,92,7,'7 stakes',True);ring(300,92,8,'8 stakes',False)
t(F,100,y+0+0,'') if 0 else None
t(F,100,102,'odd','middle');t(F,300,102,'even','middle')
F.line(30,190,56,190,w=3,stroke='blue');t(F,62,190,'round 1');F.line(130,190,156,190,w=3,stroke='red');t(F,162,190,'round 2')
t(F,100,214,'round 2 goes the other','middle',z=13);t(F,100,231,'way: the weave holds','middle',z=13)
t(F,300,214,'round 2 lies on round 1:','middle',z=13);t(F,300,231,'nothing holds','middle',z=13)
S.add(I+'3-04',2,F,'Odd and even number of stakes from above','Left: seven stakes in a ring; in the second round the weaver passes each stake on the other side than in the first. Right: eight stakes; the second round takes the same way as the first, so the weave does not hold.')
# 3-10
F=Figure()
F.rect(150,10,100,18,fill='lgrey');t(F,200,19,'wall','middle',z=13)
F.rect(165,28,70,6,fill='mblue');F.label('work',230,31,285,48)
F.rect(6,40,14,120,fill='lblue');t(F,28,176,'window','middle',z=13)
for q in(60,90,120):F.arrow(26,q,120,q-14,w=1.6,color='ink') if 0 else F.arrow(26,q,120,q-14)
t(F,76,132,'even light','middle',z=13)
F.line(200,36,200,128,w=1.2,dash='5 4')
F.rect(180,128,40,16,r=3,fill='ink');F.rect(193,120,14,10,fill='grey')
t(F,200,158,'camera straight','middle',b=True);t(F,200,175,'in front','middle',b=True)
F.rect(186+110,96,30,14,fill='white');F.line(290,90,334,116,w=2.5,stroke='red');F.line(334,90,290,116,w=2.5,stroke='red');t(F,312,134,'no flash','middle',z=13)
y=200
F.rect(40,y,80,92,fill='white');F.circle(80,y+36,16,fill='mred');F.line(48,y+74,112,y+74,w=3);t(F,80,y+112,'right: true shape','middle',z=13)
F.polygon([(262,y),(338,y),(322,y+92),(278,y+92)],fill='white');F.ellipse(300,y+34,16,15,fill='mred');F.line(286,y+74,314,y+74,w=3);t(F,300,y+112,'wrong: camera too high','middle',z=13)
S.add(I+'3-10',1,F,'Photographing a flat work','Above, seen from the top: the work hangs on a wall, even light comes from a window at the side, the camera stands straight in front, no flash. Below: the photograph taken rightly shows a true rectangle; taken from too high it shows a trapezium.')
# 3-11
F=Figure();N=['1 What?\nproduct or\nservice','2 For whom?\ncustomers','3 Why us?\nwhat is special','4 Where?\nplace of sale','5 How known?\nportfolio, poster','6 Who?\ntasks of each','7 We need\ntools, material','8 Costs\n₦ for a month','9 Income\n₦ for a month']
for i,s in enumerate(N):
    x=6+131*(i%3);y=6+96*(i//3);box(F,x,y,126,84 if 1 else 0,s,['white','lblue','lgreen'][i//3],z=13 if 0 else 13.5)
t(F,200,312,'income − costs = what is left','middle',True)
S.add(I+'3-11',1,F,'A business plan on one page','Nine fields: what, for whom, why us; where, how known, who; what we need, costs, income. Below: income minus costs is what is left.')
S.save()
