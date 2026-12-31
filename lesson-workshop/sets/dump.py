import json,sys
d=json.load(open(f'/work/ln/out/{sys.argv[1]}.json'))
if sys.argv[2]=='0':print(d['names'])
for n in d['notes'][int(sys.argv[2]):int(sys.argv[3])]:
    print('=====',n['id'],n['minutes'],n['topic'],'|',n['subtopic'],[f for f in n if f=='figures'])
    for k in ['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']:print('['+k+']',n[k])
