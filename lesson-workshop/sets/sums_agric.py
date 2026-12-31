"checks every 'a op b = c' in the texts of both agriculture sets"
import re,json
N=r'\(?₦?\d[\d,]*(?:\.\d+)?\)?(?:%| (?:kg|m²|m³|m|cm|mm|litres?|bags?|days?|baskets|person-days|fish|young|birds|fingerlings|g|ml|crates|trees|cm|years|parts|seeds|plants|bunches|cows|months|°C|per m²|stands|beds)(?![a-z]))?'
n=bad=0
for s in('j1','j2'):
    d=json.load(open(f'/work/ln/out/{s}-agricultural-science.json'))
    for x in d['notes']:
        for k,v in x.items():
            t=json.dumps(v,ensure_ascii=False).replace('\\n','\n')
            for m in re.finditer(rf'((?:{N}\s*[×÷+-]\s*)+{N}(?:\s*[×÷+-]\s*{N})*)\s*=\s*(about )?₦?(\d[\d,]*(?:\.\d+)?)',t):
                e=re.sub(r'[^\d.+\-×÷() ]','',re.sub(r'm²|m³|°C','',m[1])).replace('×','*').replace('÷','/')
                try:r=eval(e)
                except Exception:print('?',s,x['id'],m[0]);continue
                w=float(m[3].replace(',',''));n+=1
                if abs(r-w)>1e-6 and round(r,len(m[3].partition('.')[2]))!=w:bad+=1;print('CHECK',x['id'],k,m[0],r)
print(n,'sums',bad,'to look at')
