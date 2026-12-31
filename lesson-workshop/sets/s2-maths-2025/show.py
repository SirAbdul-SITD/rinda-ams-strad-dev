import json,sys
def show(i):
    d=json.load(open(f"/work/ln/out/{i.rsplit('-',2)[0]}.json"))
    n=[x for x in d['notes'] if x['id']==i][0]
    print('#####',i,'|',n['topic'],'|',n['subtopic'],'|',n['minutes'])
    for k in ['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']:print(f'[{k}]',n[k])
    for g in n.get('figures',[]):print('FIG',g)
for i in sys.argv[1:]:show(i)
