"p4-french-2025: old lessons kept or adapted, new ones from new.txt"
import sys;sys.dont_write_bytecode=True;sys.path[:0]=['/work/ln/tmp/p4-french-2025']
from f25 import *
Y=F25('p4-french',["Saluer et se présenter","L'alphabet","Les numéros de 0 à 20","La taille, les couleurs et les formes","Les jours de la semaine","Lecture simple","Le verbe être","Masculin et féminin","Exprimer le besoin"],'pupils')
k=lambda o,t,w,c:Y.K(f'p4-french-{o}',t,w,c)
a=lambda o,t,w,c,ch,care=None:Y.A(f'p4-french-{o}',t,w,c,ch,care)
for w in range(1,11):k(f'1-{w:02}',1,w,{7:'3',8:'1,3',10:'1,6'}.get(w,'1'))
k('2-01',2,1,'3');k('2-02',2,2,'3')
a('2-10',2,3,'2',{'previous_knowledge':'Pupils know the English alphabet and can read many French words, for example zéro, après and feuille.',
 'presentation':[('é in bébé: the mark goes up','é in zéro: the mark goes up'),('è in père: the mark goes down','è in après: the mark goes down'),('ê in fenêtre: a little roof.','ê in fenêtre (window): a little roof.'),('each mark on the word labels in the classroom or in their notes','é, è and ç in their notes of the first term'),('F, effe, "frère"','F, effe, "feuille"'),('Marks: é (bébé), è (père), ê (fenêtre), ç (ça va)','Marks: é (zéro), è (après), ê (fenêtre = window), ç (ça va)')],
 'evaluation':[('5. Write the word for "baby" with the right marks.','5. Write the word for "zero" with the right mark.'),('5. bébé','5. zéro')],
 'assignment':[('(a) esse, a, cé (b) emme, u, erre','(a) o, u, i (b) dé, i, ixe'),('(a) sac (b) mur','(a) oui (b) dix')]})
a('2-07',2,4,'8,9',{'previous_knowledge':"Pupils know J'ai from telling their age, the numbers to 20 and the word un crayon."})
k('2-08',2,5,'8');k('2-09',2,6,'9')
a('3-09',2,7,'4',{'previous_knowledge':'Pupils name the things of the school bag and of the classroom with un and une and know une banane and une feuille.',
 'presentation':[("La tomate : c'est rouge.\nLa banane : c'est jaune.\nLa feuille : c'est vert.\nLe lait : c'est blanc.\nLe tableau : c'est noir. (or vert, if your board is green)","La tomate : c'est rouge. (the tomato)\nLa banane : c'est jaune.\nLa feuille : c'est vert.\nLe lait : c'est blanc. (the milk)\nLe tableau : c'est noir. (or vert, if your board is green)\nThe words la and le mean \"the\"; more about them next term."),
  ('Read, pupils guess the thing.','Read, pupils guess the thing. (un fruit = a fruit)'),
  ("Je bois. C'est blanc. (le lait)\nC'est un légume. C'est rouge. (la tomate)","C'est dans le sac. C'est bleu. (le stylo)\nC'est un fruit. C'est orange. (une orange)"),
  ("La tomate : c'est rouge.\nLa banane : c'est jaune.\nLa feuille : c'est vert.\nLe lait : c'est blanc.\nLe drapeau","La tomate : c'est rouge. = The tomato is red.\nLa banane : c'est jaune.\nLa feuille : c'est vert. = The leaf is green.\nLe lait : c'est blanc. = The milk is white.\nLe drapeau")],
 'evaluation':[('5. la banane (or une mangue)','5. la banane')]})
k('2-03',3,3,'8')
a('3-04',3,7,'9,8',{'previous_knowledge':"Pupils know le and la with the family and the question \"Qu'est-ce que c'est ?\" They can say J'ai.",
 'presentation':[("Nobody has to know all nine at once.","Before a vowel, le and la become l': l'œuf, l'eau. For many things we say les: les haricots. Nobody has to know all nine at once.")]})
a('3-08',3,8,'9',{'previous_knowledge':"Pupils know foods and drinks, s'il te plaît, s'il vous plaît and merci."})
a('3-10',3,10,'1,3,5,7',{'objectives':[('say in French what they like about their school or food','say with Je sais what they can do in French')],
 'previous_knowledge':'Pupils have learnt greetings, name and age, numbers to 20, the alphabet, school things, colours, shapes, days, family, the verb être and foods.',
 'presentation':[("6 Il est trois heures.","6 C'est mardi. (the real day)"),("8 une mangue","8 le riz"),("Bola : Maman, il est midi. J'ai faim !","Bola : Maman, nous sommes à la maison ! J'ai faim !"),("Hassan : Merci, Madame. Mmm ! J'aime le riz !","Hassan : Merci, Madame ! J'ai soif aussi.\nMaman : Voici de l'eau."),("I can count to 20; I can tell the time; I can name foods.","I can count to 20; I can say the days; I can name foods."),("Je sais dire l'heure. = I can tell the time.","Je sais dire les jours. = I can say the days.")],
 'evaluation':[('4. Say in French: It is half past nine.','4. Say in French: She is at home.'),('4. Il est neuf heures et demie.','4. Elle est à la maison.')],
 'assignment':[("J'... à Jos. J'... le riz.","J'... à Jos. Je ... un garçon."),('appelle, ai, habite, aime','appelle, ai, habite, suis')]})
Y.N(['/work/ln/tmp/p4-french-2025/new.txt'],{'3-02':"Helping at home and praying are spoken of with respect for every family and faith; nobody has to tell what happens at home or on the day of worship.",'3-06':"Describe invented or drawn children, never a classmate: no remarks about a pupil's body, size or illness.",'3-09':"No pupil has to say aloud what is missing at home. If a pupil says that he or she is ill, hurt or afraid, listen after the lesson and tell the head teacher or a health worker."})
Y.save()
import runpy;runpy.run_path('/work/ln/tmp/p4-french-2025/figs.py')
