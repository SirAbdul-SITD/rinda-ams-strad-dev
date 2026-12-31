import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/s2-english-2025']
from y25 import Year
Y=Year('s2-english')
B='By the end of the lesson, students should be able to:\n'
def N(t,w,c,m,topic,sub,obj,mat,prev,intro,pres,ev,con,ass,care=None):
    Y.new(t,w,c,dict(topic=topic,subtopic=sub,minutes=m,objectives=B+obj,materials=mat,previous_knowledge=prev,introduction=intro,presentation=pres,evaluation=ev,conclusion=con,assignment=ass),care)
def K(o,t,w,c):Y.keep('s2-english-'+o,t,w,c)
