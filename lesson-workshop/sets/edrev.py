"""Corrections of the subject editor. review.txt of a set: a head "## 1-02 S" (term-week, field letter as in h.py), then
<<<old words>>>new words   (old words must stand there exactly once)   or   <<<*>>>whole new text.   Used in make.py before Y.save()."""
import re
K={'O':'objectives','M':'materials','P':'previous_knowledge','I':'introduction','S':'presentation','E':'evaluation','C':'conclusion','A':'assignment','T':'subtopic'}
def review(Y,fn):
    bad=0
    for b in re.split(r'(?m)^## ',open(fn,encoding='utf-8').read())[1:]:
        h,b=b.split('\n',1);i,k=h.split();n=Y.n[f'{Y.key}-{i}'];k=K[k]
        for o,w in re.findall(r'<<<(.*?)>>>(.*?)(?=\n<<<|\Z)',b,flags=re.S):
            w=w.strip('\n')
            if o=='*':n[k]=w
            elif n[k].count(o)!=1:print('REVIEW',i,k,n[k].count(o),'times:',o[:70]);bad+=1
            else:n[k]=n[k].replace(o,w)
        if 'same' in n:n['from']=n.pop('same')
    if bad:raise SystemExit('review.txt does not fit')
