"j2-arabic-2025: lessons from t1..t3.txt with ../p1-arabic-2025/ay.py, figures from figs.py. Run: python3 make.py [lint]"
import sys;sys.path.insert(0,'/work/ln/tmp/p1-arabic-2025')
import ay
from ay import *
OFF=['Arabic expressions','Reading Arabic texts: The man and the donkey','Reading: At the airport','Writing: the song Talaʿa l-badru','Digital learning tools: the mobile phone','Translation (continued)','Arabic grammar: inna and its sisters']
class _J:
    "the comparison file of j2-arabic has an empty official list (the list was only a picture); here the names read from the pictures"
    def __getattr__(s,k):return getattr(json,k)
    def load(s,f):
        d=json.load(f)
        if isinstance(d,dict) and d.get('set')=='j2-arabic' and 'official' in d:d['official']=[{'topic':t} for t in OFF]
        return d
ay.json=_J()
Y=build('j2-arabic','students')
if 'lint' in sys.argv:lint('j2-arabic')
import os
if os.path.exists('/work/ln/tmp/j2-arabic-2025/figs.py'):exec(open('/work/ln/tmp/j2-arabic-2025/figs.py',encoding='utf-8').read(),{'__name__':'figs'})
