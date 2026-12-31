"""y25.py: helper for a year of the 2025 curriculum. A set is out/<level>-<subject>-2025.json; the old sets are only read.
from y25 import Year
Y=Year('p1-english')                                   # makes p1-english-2025
Y.keep('p1-english-1-05',1,3,['official topic'])        # the old lesson word for word at term 1, week 3 (note, figures, care); field same = old id
Y.adapt('p2-english-1-06',1,4,['official topic'],{'topic':'New topic','presentation':[('old words','new words')],'evaluation':'whole new text','minutes':40})
                                                       # a lesson changed for this class: str = whole new text, list = replacements (each old text must stand there exactly once)
Y.new(1,5,['official topic'],{'topic':..,'subtopic':..,'minutes':..,'objectives':..,...all parts})
Y.official(['topic', ...])                             # the whole official list; save() stops when a topic has no lesson
Y.save()                                               # writes notes and the figures of kept and adapted lessons
then S=fig.Set('p1-english-2025'); S.add(...); S.save() for new or changed figures (same number replaces; S.remove(note,n) takes one away)"""
import json,os,copy
H='/work/ln';P=['objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']
_c={}
def old(i):
    k=i.rsplit('-',2)[0]
    if k.endswith('-2025'):raise ValueError('take the old lesson, not '+i)
    if k not in _c:
        d=json.load(open(f'{H}/out/{k}.json',encoding='utf-8'));f=f'{H}/out/{k}.figures.json'
        care={x['id']:x['care'] for x in json.load(open(f'/home/user/rinda-ams-strad-dev/includes/data/lesson-notes/{k}.json',encoding='utf-8'))['notes'] if x.get('care')}
        _c[k]=({n['id']:n for n in d['notes']},json.load(open(f,encoding='utf-8')) if os.path.exists(f) else {},care)
    a,b,c=_c[k];return copy.deepcopy(a[i]),b,c.get(i)
class Year:
    def __init__(s,base):
        s.base=base;s.key=base+'-2025';s.d=json.load(open(f'{H}/out/{base}.json',encoding='utf-8'));s.n={};s.f={};s.care={};s.off=None
    def _put(s,t,w,n,covers):
        i=f'{s.key}-{t}-{w:02d}'
        if i in s.n:raise ValueError(i+' twice')
        assert covers and all(isinstance(x,str) for x in covers),i+' covers'
        n.update(id=i,term=t,week=w,covers=list(covers));s.n[i]=n;return i
    def keep(s,o,t,w,covers):
        n,f,c=old(o);n['same']=o;n.pop('care',None);i=s._put(t,w,n,covers)
        for g in n.get('figures',[]):s.f[f"{i}-{g['n']}"]=f[f"{o}-{g['n']}"]
        if c:s.care[i]=c
        return i
    def adapt(s,o,t,w,covers,ch,care=None):
        n,f,c=old(o);n.pop('care',None);n['from']=o
        for k,v in ch.items():
            if isinstance(v,list):
                for a,b in v:
                    if n[k].count(a)!=1:raise ValueError(f'{o} {k}: {n[k].count(a)} times: {a[:60]}')
                    n[k]=n[k].replace(a,b)
            else:n[k]=v
        i=s._put(t,w,n,covers)
        for g in n.get('figures',[]):s.f[f"{i}-{g['n']}"]=f[f"{o}-{g['n']}"]
        if care or c:s.care[i]=care or c
        return i
    def new(s,t,w,covers,n,care=None):
        assert not [k for k in P+['topic','subtopic','minutes'] if k not in n],(t,w,'parts missing')
        i=s._put(t,w,dict(n),covers)
        if care:s.care[i]=care
        return i
    def official(s,l):s.off=list(l)
    def save(s):
        assert s.off,'official list missing'
        have={c for n in s.n.values() for c in n['covers']}
        if set(s.off)-have or have-set(s.off):raise ValueError(f'official topics without lesson: {sorted(set(s.off)-have)}; covers not on the list: {sorted(have-set(s.off))}')
        s.care={i:c if c.startswith('Read this first:') else 'Read this first: '+c for i,c in s.care.items()}
        for i,c in s.care.items():assert 15<=len(c)<=300,(i,len(c))
        same=[n['same'] for n in s.n.values() if 'same' in n];assert len(same)==len(set(same)),'an old lesson is kept twice'
        N=sorted(s.n.values(),key=lambda n:(n['term'],n['week']))
        o={'level':s.d['level'],'subject':s.d['subject'],'names':s.d['names'],'curriculum':'2025','notes':N}
        json.dump(o,open(f'{H}/out/{s.key}.json','w',encoding='utf-8'),ensure_ascii=False,indent=1)
        json.dump(dict(sorted(s.f.items())),open(f'{H}/out/{s.key}.figures.json','w',encoding='utf-8'),ensure_ascii=False,indent=0)
        json.dump(s.care,open(f'{H}/care-y25-{s.key}.json','w',encoding='utf-8'),ensure_ascii=False,indent=1)
        print(s.key,len(N),'lessons:',len(same),'kept,',sum('from' in n for n in N),'adapted,',sum('from' not in n and 'same' not in n for n in N),'new')
