import json,re,sys
from decimal import Decimal
bad=n=0
num=r'₦?\d[\d,]*(?:\.\d+)?%?'
for s in ('s1-foods-and-nutrition','s2-foods-and-nutrition','s1-catering-craft-practice','s2-catering-craft-practice'):
    d=json.load(open(f'/work/ln/out/{s}-2025.json'));L=d if isinstance(d,list) else d.get('lessons') or d.get('notes')
    for l in L:
        for f,v in l.items():
            if not isinstance(v,str):continue
            v=v.replace('−','-')
            v2=re.sub(r'(?<=\d) ?(?:kg|g|ml|litres?|l|m²|minutes|boxes|bottles|days|plates|portions|pieces|guests|cm|mg)\b(?! a\b)','',v)
            for m in re.finditer(r'(?:\(?'+num+r'\)?\s*[+\-×÷]\s*)+\(?'+num+r'\)?(?:\s*(?:=|is)\s*(?:about )?(?:₦|- )?'+num+r'(?:\s*[+\-×÷]\s*'+num+r')*)+',v2):
                parts=re.split(r'\s(?:=|is)\s',m.group())
                val=[]
                for p in parts:
                    e=p.replace('about','').replace('₦','').replace(',','').replace('×','*').replace('÷','/')
                    pc=e.strip().endswith('%') and not re.search(r'[*+/]',e)
                    e=re.sub(r'([\d.]+)%',r'\1' if pc else r'(\1/100)',e)
                    try:val.append(eval(e))
                    except Exception as x:val.append(None)
                n+=1
                if None in val or max(val)-min(val)>max(.006*abs(max(val)),.006):bad+=1;print(s,l.get('term'),l.get('week'),f,'|',m.group(),val)
print(n,'checked',bad,'to look at')
