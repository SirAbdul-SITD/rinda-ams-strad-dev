import json,sys
# show.py <set> id-ends...   prints lessons for reading
k=sys.argv[1];d=json.load(open(f'/work/ln/out/{k}.json'))
import glob
C={}
for f in glob.glob('/work/ln/care*.json'):
    try:C.update(json.load(open(f)))
    except Exception:pass
for n in d['notes']:
    if len(sys.argv)>2 and not any(n['id'].endswith(x) or n['id'][-4:].startswith(x) for x in sys.argv[2:]):continue
    print('#####',n['id'],n['minutes'],'|',n['topic'],'|',n['subtopic'],'|',n.get('same') or n.get('from') or '')
    if n['id'] in C:print('CARE',C[n['id']])
    for p in ['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']:print('['+p[:4]+']',n[p].replace('By the end of the lesson, students should be able to:\n',''))
    for g in n.get('figures',[]):print('FIG',g['n'],g['title'],'|',g['alt'])
