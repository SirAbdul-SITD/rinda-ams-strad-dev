"rd.py <set> <out> ids... : old lessons as text"
import json,sys
d={n['id'][-4:]:n for n in json.load(open(f'/work/ln/out/{sys.argv[1]}.json'))['notes']}
o=''
for i in sys.argv[3:]:
    n=d[i];o+=f"\n######## {sys.argv[1]} {i} {n['minutes']}min {n['topic']} | {n['subtopic']}\n"
    for k in ['objectives','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']:
        v=n[k].replace('By the end of the lesson, students should be able to:\n','');o+=f"[{k[:4]}] {v}\n"
    for f in n.get('figures',[]):o+=f"[FIG {f['n']}] {f['title']} | {f['alt']}\n"
open(sys.argv[2],'w').write(o);print(len(o))
