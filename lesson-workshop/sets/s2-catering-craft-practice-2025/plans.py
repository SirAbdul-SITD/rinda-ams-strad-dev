import json,glob
W='/work/ln/'
def ls(p):
    d=json.load(open(p));return d if isinstance(d,list) else d.get('lessons') or d.get('notes')
sets=('s1-foods-and-nutrition','s2-foods-and-nutrition','s1-catering-craft-practice','s2-catering-craft-practice')
used={}
def org(l,old):return l.get('from') or next((i for i,o in old.items() if o['presentation']==l['presentation']),None)
R={'s1-foods-and-nutrition':'reproductive health, kitchen plans, food agencies and flour study are not in the 2025 list of SS 1; the food tests of 1-09 and 1-10 gave way to the new topics',
's2-foods-and-nutrition':'equipment, flour mixtures, food studies and seasonings are not in the 2025 list of SS 2',
's1-catering-craft-practice':'replaced by the ICT lessons with a closing round; stores, portion control, drinks and costing are not left out but adapted in SS 2',
's2-catering-craft-practice':'equipment, stocks, soups, sauces, single dishes and table service are not in the 2025 list of SS 2'}
from importlib import import_module
import sys;sys.path.insert(0,W)
import y25
for s in sets:
    old={}
    for q in glob.glob(W+'out/s?-foods-and-nutrition.json')+glob.glob(W+'out/s?-catering-craft-practice.json'):
        for l in ls(q):old[l['id']]=l
    L=ls(f'{W}out/{s}-2025.json');Y=y25.Year(s)
    out=[f'# Plan {s}-2025',f'Source: /work/newcur/cmp/{s}.json. Order: prerequisites before the official order. Lessons of SS 1, SS 2 and old SS 3 of both subjects were compared.']
    k=a=n=0;cov=set();t=0
    for l in L:
        if l['term']!=t:t=l['term'];out.append(f'\nTerm {t}')
        f=org(l,old)
        if not f:st='new';n+=1
        else:
            o=old[f];same=all(o.get(x)==l.get(x) for x in('objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment'))
            st=('keep ' if same else 'adapt ')+f;k+=same;a+=not same
            assert f not in used,(f,used.get(f));used[f]=l['id']
        cov|=set(l['covers'])
        out.append(f"{l['week']:2}  {l['topic']}: {l['subtopic']} [{l['minutes']} min] | {'; '.join(l['covers'])} | {st}")
    out+=['',f'{len(L)} lessons: {k} kept, {a} adapted, {n} new',f'Official topics covered: {len(cov)}']
    left=[i for i in old if i.startswith(s) and i not in used and not any(org(x,old)==i for q in sets for x in ls(f'{W}out/{q}-2025.json'))]
    out+=['','Old lessons left out ('+R[s]+'):']+[f"- {i}: {old[i]['topic']}: {old[i]['subtopic']}" for i in left]
    open(f'{W}tmp/{s}-2025/plan.md','w').write('\n'.join(out)+'\n');print(s,len(L),k,a,n,len(cov),'of',len(set(o['topic'] for o in json.load(open(f'/work/newcur/cmp/{s}.json'))['official'])),set(o['topic'] for o in json.load(open(f'/work/newcur/cmp/{s}.json'))['official'])-cov,'left',len(left))
    for i in left:print('   ',i[-4:],old[i]['topic'],'|',old[i]['subtopic'])
