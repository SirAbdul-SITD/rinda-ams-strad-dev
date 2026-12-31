"""text blocks (@@ term-week | minutes | topic | subtopic, %o %m %k %i %p %e %c %a %care) -> notes for y25.Year.new; used by j1-yoruba-2025 and j2-yoruba-2025"""
import re,unicodedata as ud
K={'o':'objectives','m':'materials','k':'previous_knowledge','i':'introduction','p':'presentation','e':'evaluation','c':'conclusion','a':'assignment'}
def check(i,n):
    P=n['presentation'];f=[];pw=len(P.split());st=len(re.findall(r'(?m)^Step \d+: [^.?\n]{3,60}[.?][ \n]',P));al=len(re.findall(r'(?m)^Step \d+',P))
    q,a=n['evaluation'].split('Answers:');nq=len(re.findall(r'(?m)^\d+\.',q));na=len(re.findall(r'(?m)^\d+\.',a));bs=len(P.split('Board summary:')[1].split())
    nt=len(re.findall(r'(?m)^\d+\.',n['assignment'].split('Answers:')[0]))
    if not 280<=pw<=600:f.append(f'words {pw}')
    if st!=al or not 4<=al<=6:f.append(f'steps {st}/{al}')
    if nq!=na or not 5<=nq<=7:f.append(f'eval {nq}/{na}')
    if not 80<=bs<=200:f.append(f'board {bs}')
    if not 3<=nt<=5:f.append(f'tasks {nt}')
    if (n['minutes']>=80)!=('End of the first period.' in P):f.append('period')
    if f:print('  CHECK',i,f)
def load(folder,Y,cov):
    for t in(1,2,3):
        txt=ud.normalize('NFC',open(f'{folder}/t{t}.txt',encoding='utf-8').read())
        for blk in re.split(r'(?m)^@@ ',txt)[1:]:
            head,body=blk.split('\n',1);w,mins,topic,sub=[x.strip() for x in head.split('|')];tt,wk=map(int,w.split('-'));assert tt==t,w
            n=dict(topic=topic,subtopic=sub,minutes=int(mins));care=None
            for q in re.split(r'(?m)^%(?=(?:o|m|k|i|p|e|c|a|care)\s)',body)[1:]:
                tag,val=q.split(None,1);val=val.strip()
                if tag=='care':care=val
                else:n[K[tag]]=('By the end of the lesson, students should be able to:\n' if tag=='o' else '')+val
            check(w,n);Y.new(tt,wk,cov[w],n,care)
