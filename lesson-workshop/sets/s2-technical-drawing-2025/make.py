"""s2-technical-drawing-2025: python3 make.py (can run again). Texts t1..t3.txt, figures figs.py."""
import sys;D_='/work/ln/tmp/s2-technical-drawing-2025/';sys.path[:0]=['/work/ln',D_,'/work/ln/tmp/s2-technical-drawing']
from y25 import Year,old
from txt import load
from fig import Set
Y=Year('s2-technical-drawing');K='s2-technical-drawing-2025-';O='s2-technical-drawing-'
OP,PD,M1,M2,M3,M4,M5,BD,CD='Orthographic Projection; Pictorial Drawing; Mechanical Engineering Drawing 1; Mechanical Engineering Drawing 2; Mechanical Engineering Drawing 3; Mechanical Engineering Drawing 4; Mechanical Engineering Drawing 5; Introduction to Building Drawing; Basic Tools of CAD Software'.split('; ')
Y.official([OP,PD,M1,M2,M3,M4,M5,BD,CD])
for o,t,w,c in [('2-04',1,3,[PD,OP]),('3-08',1,5,[PD]),('3-06',1,9,[M1,M5]),('1-10',2,8,[M2]),('2-02',3,5,[OP]),('2-05',3,6,[OP]),('2-07',3,7,[OP]),('1-01',3,11,[M4])]:Y.keep(O+o,t,w,c)
Y.adapt(O+'3-07',1,4,[PD],{'previous_knowledge':[('Students draw isometric circles','In SS 1 students drew isometric circles')],'introduction':[('What did we do last term with ellipses that had no centre for the compasses?','How did we draw an ellipse without compasses last year?')]})
Y.adapt(O+'3-05',1,8,[M1,M5],{'previous_knowledge':'Students can draw three views of a block and know the rules of hidden lines.'})
Y.adapt(O+'3-09',2,1,[M3,M1],{'previous_knowledge':'Students can divide a circle into twelve parts, know its circumference and the theorem of Pythagoras.','presentation':[('The curve is flat at the outlines and steepest in the middle.','The curve stands upright at the outlines and is flattest in the middle.')]})
Y.adapt(O+'3-03',3,9,[OP],{'previous_knowledge':'Students divide the end of a pipe into twelve parts and draw its generators, as in the lesson on developing cylinders.'})
Y.adapt(O+'2-08',3,8,[OP],{'previous_knowledge':'Students can develop prisms and divide a circle into twelve parts with compasses or the 60° set square.'})
Y.adapt(O+'1-07',3,10,[M2],{'previous_knowledge':'Students know the circumference of a circle, have drawn loci of mechanisms in twelve steps and can divide a circle with the 60° set square.','presentation':[('in the tread of a tyre flies on cycloids','in the tread of a tyre moves on cycloids')]})
for f in('t1.txt','t2.txt','t3.txt'):load(Y,D_+f)
Y.save()
exec(compile(open(D_+'figs.py').read(),'figs.py','exec'),globals())
