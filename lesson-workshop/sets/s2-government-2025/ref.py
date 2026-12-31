import json,re,sys
for x in json.load(open(f'/work/ln/out/{sys.argv[1]}.json'))['notes']:
    t=' '.join(str(x[k]) for k in ['introduction','presentation','conclusion','assignment','evaluation'])
    print('\n'+x['id'][-4:],x.get('same',x.get('from','new')),x['subtopic'],x['minutes'],'\n   PK:',x['previous_knowledge'],'\n   C:',x['conclusion'][:260])
    for m in re.finditer(r'[^.\n]*\b(last (week|term|lesson)|next (week|term|lesson|topic|year)|earlier (lesson|this)|previous lesson|lesson on|later (lesson|in the)|SS [123]|you (learnt|learned)|we (learnt|met)|revision|first term|second term|this term|end (of )?the year)\b[^.\n]*',t,re.I):print('   *',m.group(0).strip()[:240])
