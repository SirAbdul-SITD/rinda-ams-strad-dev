"""hb.py: text file -> lessons for y25.Year. Block: @@ t-w | minutes | topic | subtopic | covers; covers [| from <old id>], then %o %m %k %i %p %e %c %a (and %care)."""
import re,sys
sys.path.insert(0,'/work/ln')
K={'o':'objectives','m':'materials','k':'previous_knowledge','i':'introduction','p':'presentation','e':'evaluation','c':'conclusion','a':'assignment'}
def load(Y,path,only=None):
    for blk in re.split(r'(?m)^@@ ',open(path,encoding='utf-8').read())[1:]:
        head,body=blk.split('\n',1);h=[x.strip() for x in head.split('|')]
        t,w=map(int,h[0].split('-'));n=dict(topic=h[2],subtopic=h[3],minutes=int(h[1]));care=None
        for q in re.split(r'(?m)^%',body)[1:]:
            tag,val=q.split(None,1);val=val.strip()
            if tag=='care':care=val
            elif tag=='o':n['objectives']='By the end of the lesson, students should be able to:\n'+val
            else:n[K[tag]]=val
        assert len(n)==11,(h[0],[k for k in K.values() if k not in n])
        cov=[c.strip() for c in h[4].split(';')]
        if len(h)>5:Y.adapt(h[5].replace('from ',''),t,w,cov,n,care)
        else:Y.new(t,w,cov,n,care)
def form(Y):
    "STYLE rules that check.py does not look at"
    for i,n in sorted(Y.n.items()):
        p=n['presentation'];f=[];pw=len(p.split());st=len(re.findall(r'(?m)^Step \d+: ',p));q,a=n['evaluation'].split('Answers:')
        nq=len(re.findall(r'(?m)^\d+\.',q));na=len(re.findall(r'(?m)^\d+\.',a));bs=len(p.split('Board summary:')[1].split());nt=len(re.findall(r'(?m)^\d+\.',n['assignment'].split('Answers:')[0]))
        if not 280<=pw<=600:f.append(f'words {pw}')
        if not 4<=st<=6:f.append(f'steps {st}')
        if nq!=na or not 5<=nq<=7:f.append(f'eval {nq}/{na}')
        if not 80<=bs<=200:f.append(f'board {bs}')
        if not 3<=nt<=5:f.append(f'tasks {nt}')
        if (n['minutes']>=80)!=('End of the first period.' in p):f.append('period')
        t=' '.join(str(v) for v in n.values())
        for x in re.findall(r"\bthe own\b|\ban own\b|ʼ|‘|’|\bya na\b|\bta na\b",t):f.append('look '+x)
        if f:print(i,f)
