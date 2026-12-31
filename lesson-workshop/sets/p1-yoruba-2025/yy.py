"""shared by the four <class>-yoruba-2025 sets: text file t.txt -> Y.new, official list, drawing helpers (yf of p5-yoruba), checks"""
import sys;sys.dont_write_bytecode=True
sys.path[:0]=['/work/ln','/work/ln/tmp/p5-yoruba','/work/ln/tmp/p3-yoruba']
import json,re,unicodedata
from yf import *
import yb
from y25 import Year
import y25
K=dict(o='objectives',m='materials',k='previous_knowledge',i='introduction',p='presentation',e='evaluation',c='conclusion',a='assignment')
nfc=lambda t:unicodedata.normalize('NFC',t)
class Yset:
    def __init__(s,base):
        s.Y=Year(base);s.base=base
        s.off=[o['topic'] for o in json.load(open(f'/work/newcur/cmp/{base}.json'))['official']];s.Y.official(s.off);s.figs=[]
    def c(s,*i):return [s.off[j] for j in i]
    def keep(s,o,t,w,*c):s.Y.keep(o,t,w,s.c(*c))
    def adapt(s,o,t,w,c,ch,care=None):s.Y.adapt(o,t,w,s.c(*c),{k:([(nfc(a),nfc(b)) for a,b in v] if isinstance(v,list) else nfc(v) if isinstance(v,str) else v) for k,v in ch.items()},care)
    def text(s,f):
        txt=nfc(open(f,encoding='utf-8').read());txt=re.sub(r'\{(\d+)\}',lambda m:nfc(yb.yo(int(m[1]))),txt)
        z=re.findall(r'.{0,20}(?:[{}—–’“”*]|\bthe own\b|\ban own\b)',txt);assert not z,z[:4]
        for blk in re.split(r'(?m)^@@ ',txt)[1:]:
            head,body=blk.split('\n',1);w,mins,topic,sub=[x.strip() for x in head.split('|')];t,wk=map(int,w.split('-'))
            n=dict(topic=topic,subtopic=sub,minutes=int(mins));cov=care=None
            for q in re.split(r'(?m)^%',body)[1:]:
                tag,val=(q.split(None,1)+[''])[:2];val=val.strip()
                if tag=='cov':cov=s.c(*map(int,val.split()))
                elif tag=='care':care=val
                else:n[K[tag]]=('By the end of the lesson, pupils should be able to:\n' if tag=='o' else '')+val
            s.Y.new(t,wk,cov,n,care)
    def fig(s,i,n,F,t,a):s.figs.append((f'{s.base}-2025-{i}',n,F,nfc(t),nfc(a)))
    def save(s):
        s.Y.save()
        S=Set(s.base+'-2025')
        for x in s.figs:S.add(*x)
        S.save();low=s.base[1] in '12'
        for n in json.load(open(f'/work/ln/out/{s.base}-2025.json'))['notes']:
            if 'same' in n:continue
            P=n['presentation'];p,b=P.split('Board summary:');w=len(P.split());B=len(b.split());st=len(re.findall(r'(?m)^Step \d+',p));go=len(re.findall(r'(?m)^Step \d+: [^.?!:\n]{3,60}[.?!](?=[ \n]|$)',p));q,a=n['evaluation'].split('Answers:');c=lambda z:len(re.findall(r'(?m)^\d+\.',z));f=[]
            if not (280 if low else 300)<=w<=(450 if low else 600):f.append(f'words {w}')
            if B<(20 if low else 60) or B>200:f.append(f'board {B}')
            if st!=go or not 4<=st<=6:f.append(f'steps {go}/{st}')
            if c(q)!=c(a) or not 5<=c(q)<=7:f.append(f'eval {c(q)}/{c(a)}')
            if not 3<=c(n['assignment'].split('Answers:')[0])<=5:f.append('tasks')
            if c(n['objectives'])<3 or re.findall(r'(?m)^\d+\. ([A-Z])',n['objectives']):f.append('objectives')
            z=set(map(int,re.findall(r'Figure (\d)',' '.join(v for v in n.values() if isinstance(v,str)))));g={x['n'] for x in n.get('figures',[])}
            if z!=g:f.append(f'figures text {z} drawn {g}')
            if f:print(n['id'],f)
