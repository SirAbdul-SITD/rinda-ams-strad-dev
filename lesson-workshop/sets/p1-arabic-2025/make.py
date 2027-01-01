import sys;sys.path.insert(0,'/work/ln/tmp/p1-arabic-2025')
from ay import *
sys.path.insert(0,'/work/ln/tmp/p1-arabic')
Y=build('p1-arabic','pupils','\n')
if 'lint' in sys.argv:lint('p1-arabic')
exec(open('/work/ln/tmp/p1-arabic-2025/figs.py',encoding='utf-8').read(),{'__name__':'figs'})
