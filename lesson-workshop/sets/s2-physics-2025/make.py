"""s2-physics-2025: python3 make.py (can run again). Texts t1.py to t3.py; figures figs.py."""
import sys;sys.path[:0]=['/work/ln']
from y25 import Year,old
from fig import *
D='/work/ln/tmp/s2-physics-2025/'
Y=Year('s2-physics');K='s2-physics-2025-'
Y.official('''Position and Cartesian Coordinate System; Scalars and Vectors; Speed, Velocity and Acceleration I; Speed, Velocity and Acceleration II; Equation of Uniformly Accelerated Motion; Projectile Motion; Simple Harmonic Motion; Laws of Motion; Equilibrium of Forces I; Equilibrium of Forces II; Applications of Equilibrium in Everyday Life; Mechanical Energy I; Mechanical Energy II; Heat Energy: Temperature Measurement I; Heat Energy: Temperature Measurement II; Heat Energy Measurements I; Heat Energy Measurements II; Gas Laws; Production and Propagation of Waves; Types of Waves; Properties of Waves; Light Waves I; Light Waves II; The Human Eye; Sound Waves; Application of Sound Waves; Electromagnetic Waves; Molecular Theory of Matter; Concept and Properties of Light I; Concept and Properties of Light II; Lenses and Mirrors as Optical Instruments; Musical Instruments; Standard Reference Temperature; Nuclear Energy for Electricity Generation; Internet and Intranet; Laboratory Use and Management; Introduction to Software Simulations; Software Fundamentals and Data Analysis'''.split('; '))
B='By the end of the lesson, students should be able to:\n'
for m in('t1','t2','t3'):exec(open(D+m+'.py',encoding='utf-8').read())
exec(open(D+'fix.py',encoding='utf-8').read())
Y.save()
from math import *
S=Set('s2-physics-2025')
def add(i,n,F,t,a):S.add(K+i,n,F,t,a)
exec(open(D+'figs.py',encoding='utf-8').read())
S.save()
