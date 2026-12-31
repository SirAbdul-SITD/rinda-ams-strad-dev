import sys,os;sys.path[:0]=['/work/ln/tmp/p1-hausa-2025']
from hy import build
build('p2-hausa')
f='/work/ln/tmp/p2-hausa-2025/figs.py'
if os.path.exists(f):exec(open(f,encoding='utf-8').read())
