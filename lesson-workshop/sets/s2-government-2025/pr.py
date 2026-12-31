import json,sys
full=True
for i in sys.argv[1:]:
    if i=='-p':full=False;continue
    k=i.rsplit('-',2)[0]
    n=[x for x in json.load(open(f'/work/ln/out/{k}.json'))['notes'] if x['id']==i][0]
    print('\n#####',i,'|',n['topic'],'|',n['subtopic'],'|',n['minutes'])
    if full:
        for p in ['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']:print('['+p+']',n[p])
        for g in n.get('figures',[]):print('FIG',g['n'],g['title'],'|',g['alt'])
    else:print(n['presentation'].split('Board summary')[0]);print('[As]',n['assignment'])
