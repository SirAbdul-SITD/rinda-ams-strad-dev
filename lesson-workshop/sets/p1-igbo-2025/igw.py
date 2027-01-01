"python3 igw.py regex ... : where a word stands in the old Igbo sets (with a little context)"
import json,glob,re,sys,unicodedata
nfc=lambda s:unicodedata.normalize('NFC',s)
T=[(n['id'],v) for f in sorted(glob.glob('/work/ln/out/??-igbo.json')) for n in json.load(open(f))['notes'] for v in n.values() if isinstance(v,str)]
for q in sys.argv[1:]:
    h=[(i,m) for i,v in T for m in re.finditer(r'.{0,28}(?<!\w)'+nfc(q)+r'(?!\w).{0,38}',nfc(v),re.I)];print('##',q,len(h));[print('   ',i,m[0]) for i,m in h[:int(5)]]
