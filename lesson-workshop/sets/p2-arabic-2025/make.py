"p2-arabic-2025: text from t1..t3.txt, figures from figs.py; can run again. Arguments: lint"
import sys;sys.dont_write_bytecode=True
sys.path.insert(0,'/work/ln/tmp/p1-arabic-2025')
from ay import *
H='/work/ln/tmp/p2-arabic-2025/'
OFF=['Writing Arabic letters and words','Writing Arabic words','Writing Arabic numerals from 1 to 50','Writing the Arabic vowel signs, short and long','Greetings and conversation','Sizes, shapes, colours, measures, weights and games','Parts of speech: noun, verb and particle']
Y=Year('p2-arabic');Y.official(OFF)
for f in('t1','t2','t3'):
    for b in re.split(r'(?m)^=== ',open(H+f+'.txt',encoding='utf-8').read())[1:]:
        h,_,txt=b.partition('\n');P=[x.strip() for x in h.split('|')];w=P[0].split();cov=[OFF[int(i)-1] for i in P[1].split(',')]
        if w[0]=='K':assert not txt.strip(),h;Y.keep(w[1],int(w[2]),int(w[3]),cov)
        elif w[0]=='A':
            ch={}
            for q in re.split(r'(?m)^(?=R \w+$)',txt):
                if q.strip():
                    a,_,v=q.partition('\n');o,n=v.strip('\n').split('\n=>\n');k=a.split()[1]
                    if k=='objectives':n=re.sub(r'\n(?!\d)','\n4. ',n)
                    ch.setdefault(k,[]).append((o,fin(n)))
            Y.adapt(w[1],int(w[2]),int(w[3]),cov,ch)
        else:
            try:d,care=new(txt,'pupils','\n')
            except Exception as e:raise SystemExit(f'{h}: {e!r}')
            Y.new(int(w[1]),int(w[2]),cov,dict(topic=nfc(P[2]),subtopic=nfc(P[3]),minutes=int(P[4]),**d),care)
Y.save();form(Y,'p1')
if 'lint' in sys.argv:lint('p2-arabic')
sys.path.insert(0,'/work/ln/tmp/p1-arabic')
exec(open(H+'figs.py',encoding='utf-8').read(),{'__name__':'figs'})
