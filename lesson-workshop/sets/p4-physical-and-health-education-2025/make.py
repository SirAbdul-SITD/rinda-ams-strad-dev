import sys;sys.path.insert(0,'/work/ln/tmp/phe25')
from common import *
import figs
K='p4-physical-and-health-education';o=K+'-';k=K+'-2025';HERE='/work/ln/tmp/'+k;q='p5-physical-and-health-education-'
Y=Year(K)
LO,NL,PH,RE,MD,LD,LJ,HJ,TE,TT,SO,BB,VB,FA,SP,RL,DA=OFF=['Locomotor movements','Non-locomotor movements','Personal health','Relay races','Middle distance races','Long distance races','Long jump','High jump','Tennis','Table tennis','Soccer','Basketball','Volleyball','First aid','Safety precautions in games','Recreation and leisure','Drug and alcohol education']
Y.official(OFF)
for a,t,w,c in [('1-01',1,1,[LO]),('1-02',1,2,[LO]),('1-03',1,3,[NL]),('1-04',1,4,[PH,SP]),('3-03',1,6,[PH]),('2-02',2,1,[LJ]),('2-06',2,5,[SO]),('2-07',2,6,[SO]),('2-08',2,10,[VB]),
  ('3-04',3,1,[FA]),('3-05',3,2,[FA]),('3-06',3,3,[FA]),('3-07',3,4,[SP])]:Y.keep(o+a,t,w,c)
Y.adapt(o+'2-01',1,8,[RE],{'previous_knowledge':'Pupils have raced in lanes and in teams with a bean bag in lower classes. They know the commands and run through the finish.'})
Y.adapt(q+'2-02',2,3,[HJ],{
 'previous_knowledge':'Pupils know their take-off foot from the running long jump and take off from one foot.',
 'introduction':[('Ask, "Who can step over this desk bench without touching it?" One pupil lifts first one straight leg, then the other.','Hold a rope at the height of the knee. "Who can get over it without a jump and without touching it?" One pupil lifts first one straight leg, then the other.')],
 'materials':[('a stick with marks every 5 cm.','a stick with marks every 5 cm, Figure 1.')],
 'presentation':[('1. Run-up: five to seven light steps from the side','1. Run-up: five light steps from the side'),
  ('Begin at 30 cm. All go over. Then 40 cm, 50 cm, 60 cm.','Begin at 20 cm. All go over. Then 30 cm, 40 cm, 50 cm.'),
  ('A jumper who gets over goes on to the next height. After three misses in a row the pupil is out. The best height is the result. Example: Ovie clears 50 cm, 55 cm and 60 cm and misses 65 cm three times. The result is 60 cm. In a real contest a bar lies on the uprights; if it falls down, the jump is a miss.','A jumper who gets over goes on to the next height. The best height is the result. Example: Nneka clears 30 cm, 35 cm and 40 cm and misses 45 cm three times. The result is 40 cm. In a real contest a bar lies on the uprights; if it falls down, the jump is a miss. In the next lesson we hold a small contest ourselves; today everybody finds his or her side and a good style.'),
  ('1. Run-up: five to seven steps, slanting from the side','1. Run-up: five steps, slanting from the side')],
 'evaluation':[('5. Hassana clears 45 cm and 50 cm and misses 55 cm three times. What is her result?','5. Garba clears 35 cm and 40 cm and misses 45 cm three times. What is his result?'),('5. 50 cm\n','5. 40 cm\n')],
 'assignment':[('3. Heights: 40, 45, 50, 55, 60 cm. Ngozi clears the first four and misses the last three times. Write her result and how many centimetres it is above the first height.','3. Heights: 25, 30, 35, 40, 45 cm. Timi clears the first four and misses the last three times. Write his result and how many centimetres it is above the first height.'),('3. 55 cm; 55 − 40 = 15 cm','3. 40 cm; 40 − 25 = 15 cm')]})
Y.adapt(q+'3-04',3,9,[DA],{
 'previous_knowledge':'Pupils have taken medicine when they were ill and know that some things in the house are dangerous to swallow.',
 'presentation':[('says how to take it. A second scene: a seller on the bus shouts that one bottle heals ten illnesses.','says how to take it. A second scene: a seller at the motor park shouts that one bottle heals ten illnesses.')],
 'evaluation':[('5. A man on a bus sells one syrup for ten illnesses. What do you think of it?','5. A woman at the motor park sells one powder for ten illnesses. What do you think of it?'),('6. You find a tablet on the ground. What do you do?','6. Your little brother finds a tablet under the bed. What do you do?'),('6. Do not taste it; give it to or show it to an adult','6. Nobody tastes it; I give it to an adult at once')],
 'assignment':[('1. Write five words from today into the three groups.','1. Write into the three groups: malaria medicine, tobacco, cocaine, vaccine, beer.'),('Answers:\n','Answers:\n1. medicines: malaria medicine, vaccine; adults can buy, but they harm: tobacco, beer; forbidden: cocaine\n')]})
assert 40-25==15
addnew(Y,HERE+'/new1.txt');addnew(Y,HERE+'/new2.txt')
# ----- corrections of the subject editor (each old text must stand there exactly once)
def fix(ident,ch,care=None):
    i=f'{Y.key}-{ident}';n=Y.n[i]
    for k,v in ch.items():
        for a,b in (v if isinstance(v,list) else [(n[k],v)]):
            assert n[k].count(a)==1,(ident,k,n[k].count(a),a[:60]);n[k]=n[k].replace(a,b)
    if care:
        assert Y.care[i].count(care[0])==1,(ident,Y.care[i]);Y.care[i]=Y.care[i].replace(*care)
fix('2-03',{'topic':'High jump','conclusion':'Pupils stand on the spot and act the four parts while they say them: "Run, push, scissors, land!" Ask, "Which foot pushed you up today?" Each pupil lifts that foot. Three pupils tell what they want to do better in the contest.'})
fix('3-09',{'materials':'Word cards, also for water, bread, palm wine and malaria medicine; chalk, a clean empty carton as a pretend pharmacy. No real medicine or drug is brought into the class.',
 'introduction':'Hold up four word cards: water, bread, palm wine, malaria medicine. "Two of these are drugs. Which two?" Pupils stand up for the cards they choose. Write the number of votes beside each word on the board, but do not say yet who is right. "In a few minutes you can judge it yourselves."',
 'conclusion':'Hold up the four word cards of the beginning and vote again: palm wine and malaria medicine are drugs, water and bread are not. Compare with the first votes. The class says one sentence together: "Every medicine is a drug, but not every drug is a medicine."'})
Y.save()
S=Set(k);figs.run(lambda i,n,F,t,a:S.add(f'{k}-{i}',n,F,t,a));final(S,k)
