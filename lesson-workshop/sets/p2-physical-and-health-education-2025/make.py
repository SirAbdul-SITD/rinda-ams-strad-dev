import sys;sys.path.insert(0,'/work/ln/tmp/phe25')
from common import *
import figs
K='p2-physical-and-health-education';o=K+'-';k=K+'-2025';HERE='/work/ln/tmp/'+k
Y=Year(K)
FU,GY,RU,LJ,BB,HB,SW,HI,FA,SH,EM,CO,NU=OFF=['Fundamental movements','Gymnastics','Running','Long jump','Basketball','Handball','Swimming','Health intelligence','First aid','Safety habits at school and home','Common health emergencies','Communication response','Nutrition for a growing mind']
if __name__=='__main__':
    Y.official(OFF)
    for a,t,w,c in [('1-01',1,1,FU),('1-04',1,2,FU),('1-05',1,3,FU),('1-06',1,4,FU),('1-07',1,6,GY),('1-08',1,8,GY),
      ('2-01',2,1,RU),('2-02',2,2,RU),('2-04',2,4,LJ),('2-05',2,6,FU),('3-01',2,10,SW),('3-02',2,11,SW),
      ('3-04',3,1,HI),('3-05',3,2,HI),('3-06',3,3,HI),('3-08',3,5,FA),('3-09',3,7,FA),('3-10',3,11,SH)]:Y.keep(o+a,t,w,[c])
    Y.adapt(o+'3-03',1,7,[HI],{'previous_knowledge':'Pupils have washed their hands after play in Primary 1. After the animal walks on hands and feet they have washed them, too.'})
    Y.adapt(o+'1-10',1,11,[FU,GY],{'previous_knowledge':'Pupils know bending, stretching, jumping, hopping, skipping, animal walks and balance.'})
    Y.adapt(o+'2-07',2,7,[BB,HB],{'previous_knowledge':'Pupils can throw a ball far with one hand and look at a target.'})
    addnew(Y,HERE+'/new.txt')
    Y.save()
    S=Set(k);figs.run(lambda i,n,F,t,a:S.add(f'{k}-{i}',n,F,t,a));final(S,k)
