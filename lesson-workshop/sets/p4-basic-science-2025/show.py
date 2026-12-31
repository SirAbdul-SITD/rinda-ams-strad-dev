import json,sys
for a in sys.argv[1:]:
    k=a.rsplit('-',2)[0]
    if not k.endswith('2025') and k not in globals():pass
    n=[n for n in json.load(open(f'/work/ln/out/{k}.json'))['notes'] if n['id']==a][0]
    print('\n########',a,n['topic'],'|',n['subtopic'],n.get('minutes'))
    for p in ['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']:print(f'[{p}]',n[p])
    for g in n.get('figures',[]):print('FIG',g)
