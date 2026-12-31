"""reads lesson texts: @@ term week | new or old id | topic; topic   then name: value lines and [objectives] ... [assignment]"""
import re
P=['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']
B='By the end of the lesson, students should be able to:\n'
def load(Y,f):
    for bl in open(f,encoding='utf-8').read().split('\n@@ ')[0 if open(f,encoding='utf-8').read().startswith('@@') else 1:]:
        bl=bl[3:] if bl.startswith('@@ ') else bl
        head,rest=bl.split('\n',1);tw,how,cov=[x.strip() for x in head.split('|')];t,w=map(int,tw.split());cov=[c.strip() for c in cov.split(';')]
        parts=re.split(r'^\[(\w+)\]\s*',rest,flags=re.M);n={};care=None
        for l in parts[0].strip().split('\n'):
            k,v=l.split(':',1);v=v.strip()
            if k=='care':care=v
            elif k=='minutes':n[k]=int(v)
            else:n[k]=v
        for k,v in zip(parts[1::2],parts[2::2]):
            assert k in P,(head,k);n[k]=v.strip()
        if 'objectives' in n and not n['objectives'].startswith('By the'):n['objectives']=B+n['objectives']
        if how=='new':n.setdefault('minutes',80);Y.new(t,w,cov,n,care=care)
        else:
            i=Y.adapt(how,t,w,cov,n,care=care)
            if 'NOFIG' in n:pass
