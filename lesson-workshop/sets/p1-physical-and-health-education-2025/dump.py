import json,sys
# dump.py key id-part... : print old lessons in full (ids like 1-02)
k=sys.argv[1];d=json.load(open(f'/work/ln/out/{k}.json'));w=sys.argv[2:]
for n in d['notes']:
    s=n['id'][len(k)+1:]
    if w and s not in w: continue
    print(f"\n=== {n['id']} | {n['topic']} | {n['subtopic']} | {n['minutes']}")
    for p in ['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']:
        print(f"[{p[:4]}] {n[p]}")
