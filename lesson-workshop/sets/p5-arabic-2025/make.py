"p5-arabic-2025: t1..t3.txt and figs.py -> out/ ; python3 make.py [lint]"
import sys,io;sys.path.insert(0,'/work/ln/tmp/p1-arabic-2025')
import ay,json,builtins
OFF=['Aspects of culture','Conversation','Conversation and dialogue','Basic concepts and terms, and use of the computer','Writing short stories','Reading and writing sentences and short stories']
# the comparison file has no list for this set (the pages are pictures); the names come from the pictures, see plan.md
ay.open=lambda p,*a,**k:io.StringIO(json.dumps({'official':[{'topic':t} for t in OFF]})) if str(p).endswith('/cmp/p5-arabic.json') else builtins.open(p,*a,**k)
ay.build('p5-arabic','pupils')
if 'lint' in sys.argv:ay.lint('p5-arabic')
exec(open('/work/ln/tmp/p5-arabic-2025/figs.py',encoding='utf-8').read(),{'__name__':'figs'})
