import json,sys
d=json.load(open(sys.argv[1])); d=d.get('result',d)
if isinstance(d,str): d=json.loads(d)
for g in d:
    if not g: print('!! GROUP EMPTY'); continue
    for r in g['r']: print('\n## WRITER',r and r['sets']); [print('  o',s[:260]) for s in (r or {}).get('open',[])]
    c=g['c']; 
    if not c: print('!! NO CHECK'); continue
    print('\n#### CHECK read',c['read'],'corrected',len(c['corrected']),'\n ',c['verdict'][:900]); [print('  O',s[:420]) for s in c['open']]; [print('  A',s[:300]) for s in c.get('advice') or []]
