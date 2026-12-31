import sys;sys.path.insert(0,'/work/ln/tmp/phe25')
from common import *
import figs
K='p1-physical-and-health-education';o=K+'-';k=K+'-2025';HERE='/work/ln/tmp/'+k
Y=Year(K)
M1,M2,RU,SW,LG,TO,HH,FA,RS=OFF=['Moving our body parts (1)','Moving our body parts (2)','Running','Swimming','Local games','Toilet hygiene','Health and hygiene','First aid','Road signs and symbols']
Y.official(OFF)
for a,t,w,c in [('1-01',1,1,M1),('1-02',1,2,M1),('1-03',1,3,M1),('1-04',1,4,M2),('1-05',1,5,M2),('1-06',1,6,M2),('1-07',1,7,M2),('1-08',1,8,M2),('1-09',1,9,M2),('1-10',1,10,M2),
  ('2-01',2,1,RU),('2-02',2,2,RU),('2-03',2,3,RU),('2-04',2,4,M2),('2-09',2,5,LG),('3-02',2,10,SW),
  ('3-03',3,1,HH),('3-04',3,3,HH),('3-05',3,4,HH),('3-06',3,5,TO),('3-09',3,9,FA)]:Y.keep(o+a,t,w,[c])
Y.adapt(o+'3-01',2,8,[SW],{'previous_knowledge':'Pupils know rivers, wells, basins and rain. They can stop at a signal and call a teacher.'})
Y.adapt(o+'3-08',3,8,[FA],{'previous_knowledge':'Pupils have learnt to tell the teacher when they are hurt. They can shout for help.'})
Y.adapt(o+'2-10',2,11,[RU,M2],{
 'objectives':[('run, jump, throw, kick','run, jump, throw, balance')],
 'materials':[('three buckets with bean bags, a goal with balls;','three buckets with bean bags, a chalk line with folded cloths;')],
 'previous_knowledge':'Pupils can run in a lane, jump over a line, throw a soft bag and walk on a line without falling.',
 'presentation':[('4 Kick: the ball into the goal, three times.','4 Balance: walk along the line with a cloth on the head.'),('the teacher moves between throwing and kicking. In front of buckets and goal nobody stands.','the teacher stays near the throwing. In front of the buckets nobody stands.'),
  ('rolls the ball, throws from a chair, gives the signal.','holds a hand on the line, throws from a chair, gives the signal.'),('4. We kick.','4. We balance.')],
 'evaluation':[('What do you say to a friend who missed the goal?','What do you say to a friend whose cloth has fallen?'),('1. Run, jump, throw, kick','1. Run, jump, throw, balance')]})
Y.adapt(o+'3-10',3,10,[FA],{
 'presentation':[('hop, balance, throw, catch, swim on land, wash hands, press the nose.','hop, balance, march, throw, swim on land, wash hands, press the nose.'),('I can run, jump, throw, catch and help!','I can run, jump, throw, balance and help!')],
 'evaluation':[('5. For example hopping, catching, washing hands in five steps','5. For example hopping, balancing, washing hands in five steps')]})
addnew(Y,HERE+'/new.txt')
# ----- corrections of the subject editor (each old text must stand there exactly once)
def fix(ident,ch,care=None):
    i=f'{Y.key}-{ident}';n=Y.n[i]
    for k,v in ch.items():
        for a,b in (v if isinstance(v,list) else [(n[k],v)]):
            assert n[k].count(a)==1,(ident,k,n[k].count(a),a[:60]);n[k]=n[k].replace(a,b)
    if care:
        assert Y.care[i].count(care[0])==1,(ident,Y.care[i]);Y.care[i]=Y.care[i].replace(*care)
fix('2-11',{},('throwing and kicking places','throwing and jumping places'))
Y.save()
S=Set(k);figs.run(lambda i,n,F,t,a:S.add(f'{k}-{i}',n,F,t,a));final(S,k)
