# checks every "a op b (op c) = d" in new and adapted lessons (left to right with × ÷ first)
import json,re,sys
n=bad=0
for x in json.load(open('/work/ln/out/%s-2025.json'%sys.argv[1]))['notes']:
    for k in('presentation','evaluation','assignment','introduction','conclusion'):
        t=x[k].replace('₦','').replace('N=','')
        t=re.sub(r'(?<=\d),(?=\d{3})','',t)
        U=r'(?: ?(?:m²|m³|kg|km|cm|mm|ml|litres?|ha|g|m|l|N|kW|W|J|%|hours?|days?|weeks?|minutes?|plants|goats|rows|thousand|bags?|buckets|cows|naira|a day))?'
        num=r'\(?\d+(?:\.\d+)?'+U+r'\)?'
        for m in re.finditer(r'(?<![\d.,])('+num+r'(?: ?[×÷+*/-] ?'+num+r')+)((?: = (?:about )?'+num+r'(?: ?[×÷+-] ?'+num+r')*)+)',t):
            c=lambda s:re.sub(r'[^\d.+*/()-]','',re.sub(r'm²|m³','',s).replace('×','*').replace('÷','/').replace('about',''))
            parts=[m[1]]+[p for p in m[2].split(' = ') if p]
            try:v=[eval(c(p)) for p in parts]
            except Exception as e:print('??',x['id'][-4:],m[0]);continue
            n+=1
            for a,b,p in zip(v,v[1:],parts[1:]):
                d=len(re.search(r'\d+(?:\.(\d+))?',p)[1] or '')
                if abs(a-b)>.5*10**-d+1e-9:bad+=1;print('SUM',x['id'][-4:],k,m[0],'->',a)
print(n,'sums',bad,'to look at')
