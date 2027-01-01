"""python3 mkplan.py base 'way of the old sets' : plan.md from the finished set (list of lessons, old lessons left out with the reasons in left.txt)"""
import json,sys
b=sys.argv[1];H='/work/ln/tmp/'+b+'-2025/'
d=json.load(open(f'/work/ln/out/{b}-2025.json'));o=json.load(open(f'/work/ln/out/{b}.json'))
used={n.get('same') or n.get('from') for n in d['notes']}
L=[f"# Plan {b}-2025 ({d['level']}, {d['subject']}, curriculum 2025)",'','Source: official list in /work/newcur/cmp/'+b+'.json. All wording is our own.','',open(H+'head.txt').read().strip(),'']
for t in(1,2,3):
    L.append(f'## Term {t}')
    for n in d['notes']:
        if n['term']==t:L.append(f"- Week {n['week']}: {n['topic']}: {n['subtopic']} [{n['minutes']} min] | {'; '.join(n['covers'])} | "+(f"keep {n['same']}" if 'same' in n else f"adapt {n['from']}" if 'from' in n else 'new'))
    L.append('')
L+=['## Official topics and their lessons']
for c in [x['topic'] for x in json.load(open(f'/work/newcur/cmp/{b}.json'))['official']]:L.append(f"- {c}: "+', '.join(n['id'][-4:] for n in d['notes'] if c in n['covers']))
L+=['','## Old lessons left out']
R=dict(l.split(' | ',1) for l in open(H+'left.txt').read().strip().split('\n'))
out=[n for n in o['notes'] if n['id'] not in used]
assert {n['id'][-4:] for n in out}==set(R),({n['id'][-4:] for n in out}^set(R))
for n in out:L.append(f"- {n['id']} {n['topic']}: {R[n['id'][-4:]]}")
open(H+'plan.md','w').write('\n'.join(L)+'\n');print(len(out),'left out');print('\n'.join(L[6:45]))
