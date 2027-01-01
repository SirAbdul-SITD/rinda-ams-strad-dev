import sys;sys.path.insert(0,'/work/ln/tmp/p1-arabic-2025')
from ay import *
Y=build('j1-arabic','students')
if 'lint' in sys.argv:lint('j1-arabic')
exec(open('/work/ln/tmp/j1-arabic-2025/figs.py',encoding='utf-8').read(),{'__name__':'figs'})
