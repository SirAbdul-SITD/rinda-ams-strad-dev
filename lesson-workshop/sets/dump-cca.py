import json,sys
S=['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']
for i in sys.argv[1:]:
    k=i.rsplit('-',2)[0]
    n=[x for x in json.load(open(f'/work/ln/out/{k}.json'))['notes'] if x['id']==i][0]
    print('\n#####',i,n['minutes'],n['topic'],'|',n['subtopic'],[(g['n'],g['title']) for g in n.get('figures',[])])
    for s in S:print(f'[{s}]',n[s])
