import json,sys
n={x['id'][len(sys.argv[1])+1:]:x for x in json.load(open(f'/work/ln/tmp/fig-orig/{sys.argv[1]}.json'))['notes']}
for i in sys.argv[2:]:
  x=n[i];print('\n#####',i,x['minutes'],x['topic'],'|',x['subtopic']);print('[obj]',x['objectives'].split('\n',1)[1]);print('[mat]',x['materials']);print('[intro]',x['introduction'][:500]);print(x['presentation'])
