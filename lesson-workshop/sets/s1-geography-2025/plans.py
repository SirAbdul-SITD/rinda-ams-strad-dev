import json
MOVES={'s1':'''## Moves
- From SS 2 to here: bearing, types of rainfall, the four climates of Africa, both settlement lessons, energy (now renewable and non-renewable resources).
- From SS 1 to SS 2: structure of the earth, rocks, mountains, lowlands, cultural features on maps, reducing and enlarging, relief and drainage, climate and vegetation of Nigeria, the components of GIS.
- Fieldwork (1-03 to 1-05) stays near the school, with adults, never in the water.''',
's2':'''## Moves
- From old SS 1: see the table (nine lessons). From old SS 3: map extract, remote sensing, reading images, Nigeria on one page.
- Bearing, rainfall, climates of Africa, settlements and energy are now in SS 1.
- Order: earth and landforms first, then maps, then Nigeria and its resources, then GIS and remote sensing.
## Old SS 2 lessons left out (no official topic)
1-05 underground water and limestone, 1-07 atmosphere and pressure belts, 1-09 Koeppen, 2-04, 2-06, 2-08, 2-09, 2-10, 3-03, 3-06, 3-07, 3-08, 3-09; and the old SS 3 lessons not in the table.'''}
for s in('s1','s2'):
    N=json.load(open(f'/work/ln/out/{s}-geography-2025.json'))['notes'];care=json.load(open(f'/work/ln/care-y25-{s}-geography-2025.json'))
    o=[f'# {s}-geography-2025: plan ({len(N)} weeks, 80 minutes each)','kept = old lesson word for word, adapted = old lesson with changes, NEW = written for this year.','','| T-W | Lesson | From | Official topics |','|---|---|---|---|']
    for n in N:
        f='kept '+n['same'] if n.get('same') else 'adapted '+n['from'] if n.get('from') else 'NEW'
        o.append(f"| {n['term']}-{n['week']:02d} | {n['topic']}: {n['subtopic']} | {f} | {'; '.join(n['covers'])} |")
    open(f'/work/ln/tmp/{s}-geography-2025/plan.md','w').write('\n'.join(o+['',MOVES[s],''])) ;print(s,len(care))
