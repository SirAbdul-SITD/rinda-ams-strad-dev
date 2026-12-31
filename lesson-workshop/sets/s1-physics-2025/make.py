"""s1-physics-2025: python3 make.py (can run again). Texts t1.py, t2.py; figures figs.py."""
import sys;sys.path[:0]=['/work/ln']
from y25 import Year,old
from fig import *
from math import *
D='/work/ln/tmp/s1-physics-2025/'
Y=Year('s1-physics');K='s1-physics-2025-'
Y.official('''Fundamental and Derived Quantities; Position, Distance and Displacement; Time; Electric Charge; Motion; Speed and Velocity; Rectilinear Acceleration; Scalar and Vector Quantities; Fluids at Rest and in Motion; Particulate Nature of Matter; Work, Energy and Power; Heat Energy; Description and Property of Fields; Gravitational Field; Electric Field; Magnetic Field; Electromagnetic Field; Quantities and Measurements; Construction of Simple Measuring Instruments; Solar Energy; Solar Harnessing Devices; Sensors and Detectors; Software and Data Analysis; Introduction to Artificial Intelligence; Laboratory Safety; Laboratory Use and Management; Care of Laboratory Tools; Physics and Biogas Production; Physics and Environmental Science; Physics and Chemistry'''.split('; '))
B='By the end of the lesson, students should be able to:\n'
Y.keep('s1-physics-1-02',1,4,['Fundamental and Derived Quantities','Quantities and Measurements'])
Y.keep('s1-physics-1-03',1,5,['Quantities and Measurements'])
Y.keep('s1-physics-1-04',1,6,['Time','Quantities and Measurements'])
Y.keep('s1-physics-1-05',1,7,['Position, Distance and Displacement','Scalar and Vector Quantities'])
Y.keep('s1-physics-1-06',1,8,['Motion','Speed and Velocity'])
Y.keep('s1-physics-1-07',1,9,['Rectilinear Acceleration'])
Y.keep('s1-physics-1-09',1,10,['Motion'])
Y.keep('s1-physics-2-01',1,11,['Work, Energy and Power'])
for m in('t1','t2'):exec(open(D+m+'.py',encoding='utf-8').read())
exec(open(D+'fix.py',encoding='utf-8').read())
Y.save()
S=Set('s1-physics-2025')
def add(i,n,F,t,a):S.add(K+i,n,F,t,a)
exec(open(D+'figs.py',encoding='utf-8').read())
S.save()
