"lets Figure.path take small (relative) letters, h and v: turned into M L C Q Z"
import re,fig as FG
def absd(d):
    if not re.search('[a-ln-zmhvHV]',d.replace('e-','')):return d
    T=re.findall(r'[A-Za-z]|-?\d*\.?\d+(?:e-?\d+)?',d);o=[];x=y=sx=sy=0;i=0;c=''
    N={'m':2,'l':2,'h':1,'v':1,'c':6,'q':4}
    while i<len(T):
        if T[i].isalpha():c=T[i];i+=1
        k=c.lower()
        if k=='z':o.append('Z');x,y=sx,sy;continue
        n=[float(t) for t in T[i:i+N[k]]];i+=N[k];rel=c.islower()
        if k=='h':n=[n[0]+(x if rel else 0),y];k='l'
        elif k=='v':n=[x,n[0]+(y if rel else 0)];k='l'
        elif rel:n=[a+(y if j%2 else x) for j,a in enumerate(n)]
        x,y=n[-2:];o.append(k.upper()+' '.join(f'{a:.1f}' for a in n))
        if k=='m':sx,sy=x,y;c='l' if rel else 'L'
    return ' '.join(o)
if not hasattr(FG.Figure,'_op'):
    FG.Figure._op=FG.Figure.path
    FG.Figure.path=lambda s,d,**k:s._op(absd(d),**k)
