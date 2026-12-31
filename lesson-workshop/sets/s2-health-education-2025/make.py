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
pv('3-02',1,5,['Communicable Diseases'],'Students know the groups of diseases and the stages of an infection.')
pv('3-03',1,6,['Communicable Diseases'],'Students know diseases that travel through the air, and that germs also travel by water, food and touch.')
pv('3-04',1,7,['Communicable Diseases','Reproductive System'],'Students know the organs of reproduction and, from JSS 3, the ways in which HIV is passed on.')
pv('3-05',1,8,['Non-Communicable Diseases'],'Students know heart, vessels and blood pressure, and the groups of diseases that are not catching.')
pv('3-06',1,9,['Non-Communicable Diseases'],'Students know that cells divide, that the HPV vaccine exists and that sickle cell disease is inherited.')
pv('3-10',2,1,['Consumer Health Education'],'Students know that medicines and packaged food are registered, and that there are health centres and hospitals of different levels.',conclusion=[('Then look back on the year: every student names the one lesson that changed something at home.','Then every student names one thing that he or she will look for on the next packet at home.')])
pv('2-04',2,6,['Pollution'],'Students know kinds of pollution from biology and how a town handles its solid waste. In SS 1 they met the 3 dB rule with the ear; today it is used for work and parties, and air and metals are new.')
pv('3-08',3,1,['Family Planning and Safe Motherhood','Population Education'],'Students know reproduction, the menstrual cycle, infections passed on by sex and challenges of family life.')
Y.keep(O+'1-08',3,4,['Mental Health','Stress and Stress Management','Emotional Health'])
Y.keep(O+'1-09',3,5,['Mental Health'])
Y.keep(O+'3-09',3,7,['Behaviour Altering Chemicals'])
for f in('t1.txt','t2.txt','t3.txt'):load(Y,D_+f)
Y.save()
import os
if os.path.exists(D_+'figs.py'):exec(compile(open(D_+'figs.py').read(),'figs.py','exec'),globals())
