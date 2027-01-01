"s2-french-2025: old lessons of SS 2 and SS 1 kept or adapted, new ones from new.txt"
import sys;sys.dont_write_bytecode=True;sys.path[:0]=['/work/ln/tmp/p4-french-2025']
from f25 import *
Y=F25('s2-french',["Se connaître","Se saluer de manière formelle","Accepter ou refuser","Dire l'heure, les saisons et le temps qu'il fait","Goûts, préférences et émotions","Raconter des évènements","Demander et donner une direction"],'students')
for o,t,w,c in(('s1-french-3-01',1,8,'5'),('s1-french-3-03',1,9,'5'),('s1-french-3-04',1,10,'5'),('s2-french-1-01',2,1,'6'),('s2-french-1-02',2,2,'6'),('s2-french-1-03',2,3,'6'),('s2-french-1-04',2,4,'6'),('s2-french-1-05',2,5,'6'),('s2-french-1-08',2,6,'6'),('s2-french-2-01',2,10,'6'),
 ('s2-french-2-02',3,1,'6'),('s2-french-2-03',3,2,'6'),('s2-french-3-01',3,5,'5'),('s2-french-3-08',3,8,'6'),('s2-french-3-09',3,9,'6')):Y.K(o,t,w,c)
a=lambda o,t,w,c,ch,care=None:Y.A('s2-french-'+o,t,w,c,ch,care)
a('1-09',2,7,'6',{'presentation':[('which comes in second term;','which comes in third term;')]})
a('1-10',2,8,'6',{'previous_knowledge':'Students know the imperfect, passé composé, pluperfect and the words of time.'})
a('2-04',3,3,'5',{'previous_knowledge':'Students know from junior school je pense que, à mon avis, parce que and simple reactions; they know the present of croire.'})
a('2-05',3,4,'3',{'previous_knowledge':'Students know il faut + infinitive and the fixed sentence Il faut que je me sauve ! from SS 1; they know the present tense with ils and the nous and vous forms of the imperfect.'})
a('3-02',3,6,'1',{'presentation':[('Compare with reported questions from last term.','Compare with the reported questions of week 2.')]})
a('2-10',3,7,'2',{'previous_knowledge':"Students know the friendly letter with Cher, Chère and Je t'embrasse from SS 1, formal greetings and the closing of a formal card from first term."})
a('3-10',3,10,'5',{'previous_knowledge':'Students can say and defend an opinion, give reasons with car, comme and puisque, and refuse or soften politely with the conditional.','presentation':[('New: salir (to make dirty),','New: il me semble que (it seems to me that), certes (admittedly, it is true), salir (to make dirty),')]})
Y.N(['/work/ln/tmp/s2-french-2025/new.txt'],{
 '1-01':"Describe invented people or well-known figures. Nobody writes about the body of a classmate, and a habit is chosen that would make the person smile.",
 '1-03':"Work with the invented family. Nobody has to draw or explain his or her own family; some students have lost parents or live with guardians. All kinds of families are spoken of with the same respect.",
 '1-04':"The phrases for a death may touch a student who is in mourning. Keep this part short and quiet, and let nobody act a funeral. Feasts of all faiths are named with the same respect.",
 '2-09':"Say clearly: a young person who is lost asks in a shop, a school or a police station and does not get into a stranger's car. A driver stops before using the telephone."})
Y.save()
import runpy;runpy.run_path('/work/ln/tmp/s2-french-2025/figs.py')
