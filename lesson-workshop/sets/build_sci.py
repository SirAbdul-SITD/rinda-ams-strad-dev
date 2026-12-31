import sys,json,re,glob,runpy
slug,level,subj,prefix,names=sys.argv[1],sys.argv[2],sys.argv[3],sys.argv[1],sys.argv[4].split('|')
M={'obj':'objectives','mat':'materials','prev':'previous_knowledge','intro':'introduction','pres':'presentation','eval':'evaluation','con':'conclusion','ass':'assignment'}
notes=[]
for f in sorted(glob.glob(f'/work/ln/tmp/{slug}/n*.py')):
    T=runpy.run_path(f)['T']
    for ch in re.split(r'^@@ ',T,flags=re.M)[1:]:
        head,rest=ch.split('\n',1)
        t,w,mins,topic,sub=[x.strip() for x in head.split('|')]
        n=dict(id=f'{prefix}-{t}-{int(w):02d}',term=int(t),week=int(w),topic=topic,subtopic=sub,minutes=int(mins),covers=[])
        parts=re.split(r'^=(\w+)[ ]*\n?',rest,flags=re.M)
        for k,v in zip(parts[1::2],parts[2::2]):
            v=v.strip()
            if k=='cov': n['covers']=[x.strip() for x in v.split('\n') if x.strip()]
            else:
                if k=='obj': v='By the end of the lesson, students should be able to:\n'+v
                n[M[k]]=v
        notes.append(n)
notes.sort(key=lambda n:(n['term'],n['week']))
json.dump(dict(level=level,subject=subj,names=names,notes=notes),open(f'/work/ln/out/{slug}.json','w'),ensure_ascii=False,indent=1)
