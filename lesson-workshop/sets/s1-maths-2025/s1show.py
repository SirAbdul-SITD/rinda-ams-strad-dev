import json,sys
for i in sys.argv[1:]:
    k=i.rsplit('-',2)[0]
    if '2025' in i:k=i.rsplit('-',2)[0]
    d=json.load(open(f'/work/ln/out/{k}.json'))
    n=[x for x in d['notes'] if x['id']==i][0]
    print('=====',i,n['minutes'],n['topic'],'|',n['subtopic'],'| covers',n['covers'])
    for f in ['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']:print('['+f+']',n[f])
    for g in n.get('figures',[]):print('FIG',g['n'],g['title'],'::',g['alt'])
