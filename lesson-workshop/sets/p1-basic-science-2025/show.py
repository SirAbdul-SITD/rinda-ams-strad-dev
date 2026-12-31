import json,sys
D={}
for a in sys.argv[1:]:
    k,t,w=a.rsplit('-',2)
    if k not in D:D[k]={n['id']:n for n in json.load(open(f'/work/ln/out/{k}.json'))['notes']}
    n=D[k][a]
    print('#####',n['id'],'|',n['topic'],'|',n['subtopic'],'|',n['minutes'],n['covers'],n.get('same') or n.get('from') or '')
    for x in ['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']:print('['+x[:5]+']',n[x].replace('By the end of the lesson, pupils should be able to:\n',''))
    for g in n.get('figures',[]):print('  FIG',g['n'],g['title'],'::',g['alt'])
