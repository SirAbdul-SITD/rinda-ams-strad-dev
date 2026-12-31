"""s2-health-education-2025: python3 make.py (can run again). Texts t1..t3.txt, figures figs.py."""
import sys;D_='/work/ln/tmp/s2-health-education-2025/';sys.path[:0]=['/work/ln',D_]
from y25 import Year,old
from txt import load
from fig import *
from math import *
import json
Y=Year('s2-health-education');K='s2-health-education-2025-';O='s2-health-education-'
Y.official([t['topic'] for t in json.load(open('/work/newcur/cmp/s2-health-education.json'))['official']])
PT='Personality Trait (contents page: Attributes of Mental and Emotional Health)'
def pv(o,t,w,c,p,**k):Y.adapt(O+o,t,w,c,{'previous_knowledge':p,**k})
pv('3-02',1,5,['Communicable Diseases'],'Students know the groups of diseases and the stages of an infection.',presentation=[('Check: 26 weeks of treatment; Chinedu stops after 8. Missing: 26 − 8 = 18 weeks.\n', '')])
pv('3-03',1,6,['Communicable Diseases'],'Students know diseases that travel through the air, and that germs also travel by water, food and touch.',presentation=[('Not the germ itself, but the loss of water and salts kills, within hours.', 'The loss of water and salts kills within hours.'), ('Another bacterium by the same way from faeces to mouth. It comes slowly: fever that climbs over days,', 'Also a bacterium, by the same way. Fever climbs slowly over days,'), (' After weeks the bowel can break.', ''), ('Named after the town of Lassa in Borno State, where it was first found in 1969.', 'First found in Lassa, Borno State, in 1969.')])
pv('3-04',1,7,['Communicable Diseases','Reproductive System'],'Students know the organs of reproduction and, from JSS 3, the ways in which HIV is passed on.')
pv('3-05',1,8,['Non-Communicable Diseases'],'Students know heart, vessels and blood pressure, and the groups of diseases that are not catching.',presentation=[(' In poor and rich quarters alike.', ''), ('; the tongue gets used to it in some weeks', ''), ('30 tablets, one a day, from the 5th of June. How many days? 30. The last tablet is on the 4th of July, for June has 30 days; get', '30 tablets from the 5th of June last to the 4th of July; get')])
pv('3-06',1,9,['Non-Communicable Diseases'],'Students know that cells divide, that the HPV vaccine exists and that sickle cell disease is inherited.',presentation=[('it is many different illnesses, and many can be cured if found early.', 'many cancers can be cured if found early.'), ('free way to the toilet, for much drinking means much urine;', 'free way to the toilet;')])
pv('3-10',2,1,['Consumer Health Education'],'Students know that medicines and packaged food are registered, and that there are health centres and hospitals of different levels.',conclusion=[('Then look back on the year: every student names the one lesson that changed something at home.','Then every student names one thing that he or she will look for on the next packet at home.')],presentation=[(' A wise consumer notices the second group and decides with the first.', ''), (' A table helps to think; it does not think for us.', ''), ("In Nigeria a Patients' Bill of Rights lists what a patient may expect. Among them: information", "The Patients' Bill of Rights in Nigeria lists among others: information"), (' What does this test cost, and is it needed?', '')])
pv('2-04',2,6,['Pollution'],'Students know kinds of pollution from biology and how a town handles its solid waste. In SS 1 they met the 3 dB rule with the ear; today it is used for work and parties, and air and metals are new.')
pv('3-08',3,1,['Family Planning and Safe Motherhood','Population Education'],'Students know reproduction, the menstrual cycle, infections passed on by sex and challenges of family life.',presentation=[('Birth on 1 March, 24 months later is 1 March two years on; pregnancy lasts about 9 months; the next birth', 'Pregnancy lasts about 9 months, so the next birth'), (' Explain by groups.', ''), ('Which one is suitable is found out with a health worker, for', 'A health worker helps to choose, for'), (' World-wide, problems of pregnancy and birth are among the main causes of death of girls from 15 to 19.', '')])
Y.keep(O+'1-08',3,4,['Mental Health','Stress and Stress Management','Emotional Health'])
Y.keep(O+'1-09',3,5,['Mental Health'])
Y.keep(O+'3-09',3,7,['Behaviour Altering Chemicals'])
for f in('t1.txt','t2.txt','t3.txt'):load(Y,D_+f)
Y.save()
import os
if os.path.exists(D_+'figs.py'):exec(compile(open(D_+'figs.py').read(),'figs.py','exec'),globals())
