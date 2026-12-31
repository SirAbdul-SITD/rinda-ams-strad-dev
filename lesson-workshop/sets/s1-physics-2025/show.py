import json,sys
for a in sys.argv[1:]:
    k=a.rsplit('-',2)[0]
    d=json.load(open(f'/work/ln/out/{k}.json'))
    care={}
    try: care={x['id']:x.get('care') for x in json.load(open(f'/home/user/rinda-ams-strad-dev/includes/data/lesson-notes/{k}.json'))['notes']}
    except Exception as e: pass
    for n in d['notes']:
        if n['id']==a:
            print('#####',a,n['topic'],'|',n['subtopic'],n['minutes'],'CARE:',care.get(a))
            for f in ['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']:print('['+f+']',n[f])
            print('FIGS',[(g['n'],g['title'],g['alt']) for g in n.get('figures',[])])
