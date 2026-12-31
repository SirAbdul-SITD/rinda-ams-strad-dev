import sys,os,json,re
K=os.path.basename(os.path.dirname(os.path.abspath(__file__)));B=K[:-5];D=f'/work/ln/tmp/{K}/'
sys.path[:0]=['/work/ln','/work/ln/tmp/s1-marketing-2025']
from y25 import Year
from mvh import load,sums,plan
Y=Year(B)
load(Y,*[D+f't{i}.txt' for i in(1,2,3)])
# a replaced field in an adapted lesson keeps the numbering; check of the length of the board work
Y.official([o['topic'] for o in json.load(open(f'/work/newcur/cmp/{B}.json'))['official']])
Y.save()
if os.path.exists(D+'figs.py'):exec(compile(open(D+'figs.py').read(),D+'figs.py','exec'),{})
sums(f'/work/ln/out/{K}.json')
for n in json.load(open(f'/work/ln/out/{K}.json'))['notes']:
    if 'same' in n:continue
    p,b=n['presentation'].split('Board summary:') if 'Board summary:' in n['presentation'] else (n['presentation'],'')
    w=len(n['presentation'].split());t=n['presentation']+n['evaluation']+n['assignment'];fg={g['n'] for g in n.get('figures',[])};nm={int(x) for x in re.findall(r'Figure (\d)',t)}
    print(n['id'],'words',w,'board',len(b.split()),'steps',len(re.findall(r'^Step \d',p,re.M)),'' if fg==nm else f'FIGS {fg} named {nm}','LONG' if w>600 else '')
if os.path.exists(D+'dec.py'):
    ns={};exec(open(D+'dec.py').read(),ns);plan(B,ns['intro'],ns['dec'],D[:-1])
