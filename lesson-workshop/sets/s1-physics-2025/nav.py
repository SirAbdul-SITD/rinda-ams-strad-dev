import json,sys,re
d={n['id']:n for n in json.load(open('/work/ln/out/'+sys.argv[1]+'.json'))['notes']}
for i in sys.argv[2:] or d:
    n=d[i] if i in d else d[sys.argv[1]+'-'+i];print('##',n['id'],n['topic'],'|',n['subtopic'],n.get('periods',''),n.get('minutes',''));print('  PK:',n['previous_knowledge'])
    print('  CON:',n['conclusion'][:260])
    for k in('introduction','presentation','evaluation','assignment'):
        for m in re.finditer(r'[^.\n]*\b(last week|last lesson|next lesson|next week|last term|next term|earlier|later|already|this year|this term|before)\b[^.\n]*\.',n[k]):print('  >',k[:4],m.group(0).strip()[:230])
