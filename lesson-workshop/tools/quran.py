#!/usr/bin/env python3
"""quran.py get 112:1-4      prints the verses exactly as in the Tanzil text (copy them by script, never type them)
quran.py find <arabic words>  finds a verse, vowel signs ignored
quran.py check <set.json>...  every run of 3 or more Arabic words in the notes: exact verse text, WRONG (a verse with other letters or signs) or NOT QURAN (hadith, dua, own sentence: check by hand)"""
import re,sys,json,os
V=[]
for l in open(os.path.join(os.path.dirname(os.path.abspath(__file__)),'quran-tanzil-simple.txt'),encoding='utf-8'):
    m=re.match(r'(\d+)\|(\d+)\|(.*)',l.rstrip('\n'))
    if m: V.append((int(m[1]),int(m[2]),m[3]))
def bare(s):
    s=re.sub('[\u0610-\u061a\u064b-\u065f\u0670\u06d6-\u06ed\u0640]','',s)
    return re.sub(r'\s+',' ',re.sub('[إأآٱ]','ا',s).replace('ى','ي').replace('ؤ','و').replace('ئ','ي')).strip()
FULL=' '.join(v[2] for v in V); FB=bare(FULL)
def verses(ref):
    s,r=ref.split(':'); a,_,b=r.partition('-'); return [v for v in V if v[0]==int(s) and int(a)<=v[1]<=int(b or a)]
if __name__=='__main__':
    c=sys.argv[1] if len(sys.argv)>1 else ''
    if c=='get':
        for r in sys.argv[2:]:
            for v in verses(r): print(f'{v[0]}:{v[1]}\t{v[2]}')
    elif c=='find':
        q=bare(' '.join(sys.argv[2:])); [print(f'{v[0]}:{v[1]}\t{v[2]}') for v in V if q in bare(v[2])]
    elif c=='check':
        bad=0
        for f in sys.argv[2:]:
            for n in json.load(open(f,encoding='utf-8'))['notes']:
                for k,t in n.items():
                    if not isinstance(t,str): t=json.dumps(t,ensure_ascii=False)
                    t=re.sub(r'<[^>]+>','\n',t)
                    for run in re.findall('[\u0610-\u06ff]+(?:[ \u00a0]+[\u0610-\u06ff]+){2,}',t):
                        run=run.replace('\u00a0',' ').strip(' ،؟؛')
                        if run in FULL: print('exact    ',n['id'],k,run[:60])
                        elif bare(run) in FB: bad+=1; print('WRONG    ',n['id'],k,run[:90])
                        else: print('NOT QURAN',n['id'],k,run[:90])
        print('WRONG',bad); sys.exit(bad>0)
    else: print(__doc__)
