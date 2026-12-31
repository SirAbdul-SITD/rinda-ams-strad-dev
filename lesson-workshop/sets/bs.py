import json,sys,re
for n in json.load(open(sys.argv[1]))['notes']:
    p=n['presentation'];b=p.split('Board summary:')[1];w=len(b.split());t=len(p.split())
    f=[]
    if not 80<=w<=200:f.append(f'board {w}')
    if not 280<=t<=600:f.append(f'pres {t}')
    ev=n['evaluation'].split('Answers:');q=len(re.findall(r'^\d+\.',ev[0],re.M));a=len(re.findall(r'^\d+\.',ev[1],re.M))
    if q!=a or not 5<=q<=7:f.append(f'q{q} a{a}')
    as_=n['assignment'].split('Answers:')[0];k=len(re.findall(r'^\d+\.',as_,re.M))
    if not 3<=k<=5:f.append(f'ass {k}')
    if f:print(n['id'],f)
