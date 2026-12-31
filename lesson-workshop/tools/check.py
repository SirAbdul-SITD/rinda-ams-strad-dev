#!/usr/bin/env python3
"""check.py [file.json ...] (no name: all sets in out/) : form and quality checks of ready-made lesson notes and of their drawings (<name>.figures.json, checked with its notes file)"""
import json,sys,re,collections,os
sys.path.insert(0,os.path.dirname(os.path.abspath(__file__)))
import fig
S=['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']
bad=0
def p(f,i,m):
    global bad;bad+=1;print(f"{f.split('/')[-1]} {i}: {m}")
warn=0
import glob
for f in sys.argv[1:] or sorted(glob.glob(os.path.join(os.path.dirname(os.path.abspath(__file__)),'out','*.json'))):
    if f.endswith('.figures.json'):continue
    raw=open(f,encoding='utf-8').read();d=json.loads(raw)
    for k in('level','subject','names','notes'):
        if k not in d:p(f,'-','no '+k)
    ids=set();wk=collections.Counter();intro=collections.Counter();lens=[]
    for n in d['notes']:
        i=n.get('id','?')
        if i in ids:p(f,i,'id twice')
        ids.add(i)
        if set(n)-set(S)-{'id','term','week','topic','subtopic','minutes','covers','figures','care','same','from'}:p(f,i,'unknown field '+str(set(n)))
        if n.get('term') not in(1,2,3) or not 1<=n.get('week',0)<=11:p(f,i,'term/week')
        wk[(n.get('term'),n.get('week'))]+=1
        for k in['topic','subtopic']:
            if not isinstance(n.get(k),str) or not 3<=len(n[k])<=150:p(f,i,k+' length')
        if not isinstance(n.get('minutes'),int) or not 25<=n['minutes']<=90:p(f,i,'minutes')
        for k in S:
            v=n.get(k)
            if not isinstance(v,str) or len(v.strip())<20:p(f,i,k+' missing or short');continue
            if re.search(r'[*#`]{2,}|\\[a-z(]|\$[^ ]|<[a-z/]+>|\bTODO\b|\blorem\b',v,re.I):p(f,i,k+' has markup')
            if '\u2014' in v or '\ufffd' in v:p(f,i,k+' has a long dash or broken letter')
        pr=n.get('presentation','');w=len(pr.split());lens.append(w)
        if w<200:p(f,i,f'presentation only {w} words')
        if len(re.findall(r'^Step \d+',pr,re.M))<3:p(f,i,'fewer than 3 steps')
        if not re.search(r'^(Board summary|Board work):',pr,re.M):p(f,i,'no Board summary')
        if len(re.findall(r'^\d+\.',n.get('objectives',''),re.M))<3:p(f,i,'fewer than 3 objectives')
        if len(re.findall(r'^\d+\.',n.get('evaluation',''),re.M))<4:p(f,i,'fewer than 4 evaluation questions')
        if 'Answers:' not in n.get('evaluation',''):p(f,i,'evaluation without Answers:')
        intro[n.get('introduction','')[:50]]+=1
    for k,v in intro.items():
        if v>2:p(f,'-',f'introduction starts the same {v} times: {k}')
    for t in(1,2,3):
        miss=[w for w in range(1,11) if not wk[(t,w)]]
        if miss:p(f,'-',f'term {t} has no note for weeks {miss}')
    E,W=fig.check_figures(f)
    for i,m in E:p(f,i,m)
    for i,m in W:warn+=1;print(f"warning {f.split('/')[-1]} {i}: {m}")
    nf=sum(len(n.get('figures',[])) for n in d['notes'] if isinstance(n.get('figures',[]),list))
    print(f.split('/')[-1],len(d['notes']),'notes, presentation words',min(lens),'to',max(lens),'avg',sum(lens)//len(lens),'size',len(raw)//1024,'KB,',nf,'figures')
print('PROBLEMS',bad,'WARNINGS',warn)
