import sys;sys.path[:0]=['/work/ln/tmp/p1-hausa-2025']
from hy import build
build('p1-hausa')
import os
if os.path.exists('/work/ln/tmp/p1-hausa-2025/figs.py'):exec(open('/work/ln/tmp/p1-hausa-2025/figs.py',encoding='utf-8').read())
