import json,sys
d=json.load(open(f'/work/ln/out/{sys.argv[1]}.json'))
for n in d['notes']:
    k=f"{n['term']}-{n['week']:02d}"
    if k in sys.argv[2:]:
        print('########',k,n['topic'],'|',n['subtopic'])
        for p in 'objectives materials previous_knowledge introduction presentation evaluation conclusion assignment'.split():print(f'[{p}]',n[p])
