import json,sys
C={}
for i in sys.argv[2:]:
    k=i.rsplit('-',2)[0]
    if k not in C:C[k]={n['id']:n for n in json.load(open(f'/work/ln/out/{k}.json'))['notes']}
    n=C[k][i];print('\n#####',i,'|',n['topic'],'|',n['subtopic'],'|',n['minutes'])
    F={'full':['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment'],'edge':['previous_knowledge','introduction','conclusion'],'mid':['previous_knowledge','introduction','presentation','evaluation','conclusion','assignment'],'s':['previous_knowledge','introduction','presentation','conclusion']}[sys.argv[1]]
    for f in F:print(f'[{f}]',n[f])
    for g in n.get('figures',[]):print('FIG',g['n'],g['title'],'::',g['alt'])
