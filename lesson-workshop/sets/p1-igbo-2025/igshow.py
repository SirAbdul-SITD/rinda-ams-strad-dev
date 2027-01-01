import json,sys
def sh(i,full=True):
    k=i.rsplit('-',2)[0];d=json.load(open(f'/work/ln/out/{k}.json'))
    for n in d['notes']:
        if n['id']==i:
            print('=====',i,n['minutes'],'|',n['topic'],'|',n['subtopic'],'| cov',n['covers'],n.get('same',''),n.get('from',''))
            for p in ['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']:print('['+p[:4]+']',n[p])
            for g in n.get('figures',[]):print('FIG',g['n'],g['title'],'|',g['alt'])
for i in sys.argv[1:]:
    if i[-3:-2]!='-':
        for n in json.load(open(f'/work/ln/out/{i}.json'))['notes']:sh(n['id'])
    else:sh(i)
