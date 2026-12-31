import json,sys,re
def show(i):
    k=i if i.endswith('-2025') else re.sub(r'(-\d(-\d\d)?)$','',i)
    d=json.load(open(f'/work/ln/out/{k}.json'))
    for n in d['notes']:
        if n['id'].startswith(i):
            print('#####',n['id'],n['topic'],'|',n['subtopic'],'|',n['minutes'],'| same',n.get('same'),'from',n.get('from'))
            for f in n.get('figures',[]):print('FIG',f['n'],f['title'],'--',f['alt'])
            for p in ['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']:print('['+p+']',n[p])
for a in sys.argv[1:]:show(a)
