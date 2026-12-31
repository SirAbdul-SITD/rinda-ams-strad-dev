import json,sys,re,importlib.util,glob,os
# usage: build.py dir slug level out
d,slug,level,out=sys.argv[1:5]
K={'O':'objectives','M':'materials','K':'previous_knowledge','I':'introduction','P':'presentation','E':'evaluation','C':'conclusion','A':'assignment'}
notes=[]
def N(term,week,topic,subtopic,covers,text,minutes=80):
    n=dict(id=f"{slug}-{term}-{week:02d}",term=term,week=week,topic=topic,subtopic=subtopic,minutes=minutes,covers=covers)
    parts=re.split(r'^@([A-Z])\s*\n',text.strip()+'\n',flags=re.M)
    got={}
    for k,v in zip(parts[1::2],parts[2::2]): got[K[k]]=v.strip()
    assert set(got)==set(K.values()),(n['id'],set(K.values())-set(got))
    got['objectives']="By the end of the lesson, students should be able to:\n"+got['objectives']
    for k in K.values(): n[k]=got[k]
    notes.append(n)
for f in sorted(glob.glob(d+'/n_*.py')):
    exec(compile(open(f,encoding='utf-8').read(),f,'exec'),{'N':N})
notes.sort(key=lambda n:(n['term'],n['week']))
json.dump({"level":level,"subject":"Mathematics","names":["Mathematics","General Mathematics","Maths"],"notes":notes},open(out,'w',encoding='utf-8'),ensure_ascii=False,indent=1)
