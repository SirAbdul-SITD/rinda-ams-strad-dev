"j1-french-2025: old lessons kept or adapted, new ones from new.txt"
import sys;sys.dont_write_bytecode=True;sys.path[:0]=['/work/ln/tmp/p4-french-2025']
from f25 import *
Y=F25('j1-french',["Alphabet and numbers 0 to 100","Se présenter et présenter ses amis","Caractéristiques personnelles","Annonces, signes de route et panneaux","Documents simples","Lecture des documents simples","L'écriture des phrases courtes","Goûts et préférences","Clips audio et vidéo"],'students')
k=lambda o,t,w,c:Y.K(f'j1-french-{o}',t,w,c)
a=lambda o,t,w,c,ch,care=None:Y.A(f'j1-french-{o}',t,w,c,ch,care)
for o,c in(('1-01','2'),('1-02','1'),('1-03','1'),('1-04','2'),('1-05','1'),('1-06','7'),('1-07','2,7')):k(o,1,int(o[2:]),c)
k('2-02',1,8,'1,5')
a('3-07',1,9,'1',{'subtopic':'Numbers from 21 to 100 and on to the thousands, for prices and years','presentation':[('This is needed for the market in week 9.','We need such numbers for prices and for the year on papers: 2014 is deux mille quatorze.')]})
k('1-08',2,1,'3');k('1-09',2,2,'3')
a('1-10',2,3,'3',{'assignment':[('3. Revise all words of this term: greetings, numbers, classroom, body, descriptions.','3. Revise the words of these three weeks: the body, size and hair, personal qualities.')]})
k('2-01',2,4,'2,7');k('2-03',2,5,'1,6')
a('3-03',2,8,'4',{'previous_knowledge':"Students know J'habite à + town, the time and days, and chez moi from the invitation card.",
 'presentation':[('la bibliothèque (library) - lire; le marché - acheter des tomates (to buy tomatoes); la rivière - pêcher.','la bibliothèque (library) - lire (to read); le marché - acheter des tomates (to buy tomatoes); la rivière - pêcher (to fish).')]})
k('3-04',2,9,'4')
k('3-01',3,2,'8');k('3-02',3,3,'8')
a('3-05',3,4,'6,7',{'previous_knowledge':'Students know the means of transport, the time, the verb aller and big numbers.','presentation':[('Le prix est sur le billet. (Big numbers come in week 7.)','Le prix est neuf mille cinq cents nairas.')]})
k('2-04',3,7,'9')
Y.N(['/work/ln/tmp/j1-french-2025/new.txt'],{'2-06':"Use only invented cards and certificates. Real birth dates, numbers and papers of students are not read aloud, copied or photographed; some students have no certificate at home, and nobody is asked why.",
 '2-10':"Act the crossing in the classroom or the yard, never on a real road. Signs are looked at from a safe place beside the road and with an adult.",
 '3-09':"Film or record only students who agree and whose parents and school allow it. The clip stays with the teacher and is not put on the internet or sent on.",
 '3-08':"Record only people who agree. Nobody has to speak alone before the class."})
Y.save()
import runpy;runpy.run_path('/work/ln/tmp/j1-french-2025/figs.py')
