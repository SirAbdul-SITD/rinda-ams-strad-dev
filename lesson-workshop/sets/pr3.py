import json,sys
d=json.load(open('/work/ln/out/'+sys.argv[1]+'.json'))
print({k:v for k,v in d.items() if k!='notes'})
for n in d['notes']:
    if len(sys.argv)>2 and any(n['id'].endswith(a) for a in sys.argv[2:]):
        for k,v in n.items(): print('##',k,':',v)
    elif len(sys.argv)==2: print(n['id'],n['minutes'],n['topic'],'|',n['subtopic'],'|',n['covers'],'|',[f['title'] for f in n.get('figures',[])])
