# sentences of the checkers (care-new*, care-trades*) win over the first drafts of the writers
import json,glob
fs=[f for f in sorted(glob.glob('/work/ln/care-*.json')) if 'care-zz-checked' not in f]; zz={}
for i,f in enumerate(fs):
    if not f.split('/')[-1].startswith(('care-new','care-trades','care-jtrades','care-islam-')): continue
    a=json.load(open(f))
    for g in fs[i+1:]:
        if 'fashion' in g or g.split('/')[-1].startswith(('care-new','care-trades','care-jtrades','care-islam-')): continue
        b=json.load(open(g))
        for k in a:
            if k in b and a[k]!=b[k]: zz[k]=a[k]
json.dump(zz,open('/work/ln/care-zz-checked.json','w'),ensure_ascii=False,indent=1); print('checked sentences that win',len(zz))
for f in fs:
    for k,v in json.load(open(f)).items():
        if v and not 15<=len(v)<=300: print('LEN',f,k,len(v))
