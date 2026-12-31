import json,sys
from textwrap import dedent
sys.argv
for i in sys.argv[1:]:
    k=i.rsplit('-',2)[0] if not i.startswith('/') else i
    d=json.load(open(f'/work/ln/out/{k}.json'))
    n=[x for x in d['notes'] if x['id']==i][0]
    print('=====',i,n['topic'],'|',n['subtopic'],'|',n['minutes'])
    for p in ['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']:print('['+p+']',n[p])
    for f in n.get('figures',[]):print('  FIG',f['n'],f['title'],'::',f['alt'])
