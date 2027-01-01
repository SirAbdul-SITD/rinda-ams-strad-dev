import sys;sys.path.insert(0,'/work/ln/tmp/p1-arabic-2025')
from ay import *
Y=build('p4-arabic','pupils')
if 'lint' in sys.argv:lint('p4-arabic')
exec(open('/work/ln/tmp/p4-arabic-2025/figs.py',encoding='utf-8').read(),{'__name__':'figs'})
