"""texts of new and rewritten lessons (blocks in t*.txt) -> parts for y25.Year. Shared by the j1 and j2 set."""
import re
def nums(ls):return '\n'.join(f'{i}. {l}' for i,l in enumerate(ls,1))
def read(paths):
    out={}
    for p in paths:
        for blk in re.split(r'(?m)^@@@ ',open(p,encoding='utf-8').read())[1:]:
            head,body=blk.split('\n',1);ident,mins,src,rest=head.split(' ',3);topic,sub,cov=[x.strip() for x in rest.split('|')]
            q=re.split(r'(?m)^#([A-Z]+)\n',body);f={q[i]:q[i+1].strip() for i in range(1,len(q),2)}
            assert not set('OMKIPBEACH')-set(f),(ident,set('OMKIPBEACH')-set(f))
            L=lambda k:[l for l in f[k].split('\n') if l.strip()]
            E,A,H=L('E'),L('A'),L('H');assert len(E)==len(A) and 5<=len(E)<=7,(ident,len(E),len(A));assert 3<=len(H)<=5,ident
            assert all(o[0].islower() for o in L('O')),ident
            st=re.findall(r'(?m)^Step (\d+):',f['P']);assert 4<=len(st)<=6 and st==[str(i+1) for i in range(len(st))],(ident,st)
            assert f['P'].count('End of the first period.')==(1 if int(mins)==80 else 0),(ident,'period')
            bw=len(f['B'].split());pw=len(f['P'].split())+bw+2
            if not 80<=bw<=200 or not 280<=pw<=600:print('LENGTH',ident,'board',bw,'all',pw)
            t,w=map(int,ident.split('-'))
            out[(t,w)]=(src,[c.strip() for c in cov.split(';')],dict(topic=topic,subtopic=sub,minutes=int(mins),objectives='By the end of the lesson, students should be able to:\n'+nums(L('O')),
              materials=f['M'],previous_knowledge=f['K'],introduction=f['I'],presentation=f['P']+'\n\nBoard summary:\n'+f['B'],evaluation=nums(E)+'\nAnswers:\n'+nums(A),conclusion=f['C'],
              assignment=nums(H)+('\nAnswers:\n'+f['HA'] if f.get('HA') else '')),' '.join(f['CARE'].split()) if 'CARE' in f else None)
    return out
def put(Y,paths):
    for (t,w),(src,cov,parts,care) in sorted(read(paths).items()):
        if src=='new':Y.new(t,w,cov,parts,care)
        else:
            i=Y.adapt(src,t,w,cov,parts,care);old=Y.n[i].pop('figures',[])     # figures are set again in make.py
            for g in old:Y.f.pop(f"{i}-{g['n']}")
            if not care:Y.care.pop(i,None)
def fig(Y,t,w,n,src,k,title=None,alt=None):
    "figure k of the old lesson src becomes figure n of the lesson t,w"
    from y25 import old
    o,f,_=old(src);i=f'{Y.key}-{t}-{w:02d}';g=next(g for g in o['figures'] if g['n']==k)
    Y.n[i].setdefault('figures',[]).append({'n':n,'title':title or g['title'],'alt':alt or g['alt']});Y.f[f'{i}-{n}']=f[f'{src}-{k}']
