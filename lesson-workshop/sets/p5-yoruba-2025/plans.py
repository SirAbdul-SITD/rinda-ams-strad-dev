import json
out={'p1':"""3-06 | note taken from p2-yoruba-1-02 | that lesson must not be used again in Primary 2 (it is not)
1-10 | onígun mẹ́ta, onígun mẹ́rin, onígun mẹ́rin gígùn | names of the shapes differ between schemes; the note tells the teacher so
2-04 | àwọ̀ ewé | green; some homes say it in another way
2-10 | Ẹ kú ọjọ́ ìbí, O kú ọjọ́ ìbí | modern greeting, please confirm
3-08 | sílébù pieces | the teacher is told to join only the given pieces
1-04 | Ẹ tò | short order for "line up", please confirm""",
'p2':"""1-07, 2-01 | the twelve old names of the months | sources disagree on marks and on some names; the forms are those of the common language data (CLDR); the notes tell the teacher
2-02 | róbótó | used as "round"; no name for the circle itself could be confirmed
2-02, 2-03 | búlúù, yẹ́lò, àwọ̀ ìyeyè, àwọ̀ ọsàn, àwọ̀ eérú | loan words and descriptions; other names are in use
2-05 | Múra sílẹ̀, Máa lọ, ojú pópó | everyday words chosen for the lights; no official text found
1-09 | Ojú rí, ẹnu dúpẹ́ | own sentence, not a proverb; the note says so
3-05 | the text Títí, Efe àti agbòjò | own text""",
'p4':"""1-04 | Ina kwana, tuwo, babban riga, Ụtụtụ ọma, ofe onugbu, isi agu, edikang ikong; Tiv and Edo dress | to be checked by speakers of these languages
1-04 | ìpínsísọ̀rí; Ó jọra, Ó yàtọ̀ | please confirm as class words
1-07 | Ẹ kú ewu ọmọ, Ẹ kú ìjókòó, Ẹ kú ìsinmi, Ẹ kú oríire | found by search; the usual answers differ from place to place
2-04 | Ilé ni a ti ń kó ẹ̀ṣọ́ ròde | old proverb with several wordings
2-06, 2-07 | nǹkan ìṣẹ̀ǹbáyé; ilé ìṣẹ̀ǹbáyé for museum | the second could not be confirmed
3-02 | meaning of water, honey, salt, kola nut; meaning of the names | explanations differ from family to family
3-04 | Ọ̀pọ̀ ọwọ́ ń mú iṣẹ́ yá | own sentence, not a proverb; the note says so
3-04 | ilé búlọ́ọ̀kù | loan word
3-07 | asáájú, sọ̀rọ̀sọ̀rọ̀, olùtọ́jú àkókò, adájọ́ | roles of the contest, please confirm
1-02, 3-10 | dialogue and news | own work""",
'p5':"""1-03, 1-04, 3-08 | àríyànjiyàn, alága | words for debate and chairperson, please confirm
1-06 | inú rírun | also said inú dídùn or inú ríro in some places
2-01 | èrè, àdánù | profit and loss
2-04 | ìlapa èrò | word for outline
2-06 | tírákítọ̀, ẹ̀rọ omi, ẹ̀rọ ìfọṣọ, ẹ̀rọ akóbàtà | the last is an own joke; the note says so
2-07 | kọ̀ǹpútà | several spellings exist
2-09 | gíloòbù, dígí, pálọ̀ | loan words
2-10 | eyín ń dun | some say eyín ń ro; orín for the chewing stick
3-01 | Ẹ kú ìyèdún; Ọdún á yabo | common greetings, please confirm the marks
3-01 | Ọ̀ṣun festival in August; Argungu, Durbar, Iri ji | dates and names to be checked
3-07 | ẹgbẹ̀rún, ẹgbẹ̀rin, òṣùwọ̀n, Ẹ dín in kù | please check
1-06, 2-10, 3-02, 3-04, 3-09 | texts, work song, dialogue | own work; Ìlú Ayọ̀ is an invented town"""}
for p in out:
    s=p+'-yoruba';d=json.load(open(f'/work/ln/out/{s}-2025.json'));N=d['notes'];cmp=json.load(open(f'/work/newcur/cmp/{s}.json'))
    off=[o['topic'] for o in cmp['official']];cov={c for n in N for c in n['covers']}
    print(p,'missing',[o for o in off if o not in cov],'strange',cov-set(off))
    used={n.get('same') or n.get('from') for q in out for n in json.load(open(f'/work/ln/out/{q}-yoruba-2025.json'))['notes']}
    old=json.load(open(f'/work/ln/out/{s}.json'))['notes']
    L=[f'# Plan {s}-2025',f'Source: /work/newcur/cmp/{s}.json (the public viewer page gives no text to read).','Way of the old sets kept: orders, frame and explanations in English; topics, words, sentences, texts and board in Yoruba with English beside them.']
    for t in (1,2,3):
        L+=['',f'Term {t}']
        for n in sorted((n for n in N if n['term']==t),key=lambda n:n['week']):
            st='keep '+n['same'] if 'same' in n else 'adapt '+n['from'] if 'from' in n else 'new'
            L.append(f"{n['week']:2}  {n['topic']}: {n['subtopic']} [{n['minutes']} min] | {'; '.join(n['covers'])} | {st}")
    L+=['','Old lessons left out: '+('; '.join(f"{n['id'][len(s)+1:]} {n['topic']}" for n in old if n['id'] not in used))]
    open(f'/work/ln/tmp/{s}-2025/plan.md','w').write('\n'.join(L)+'\n')
    open(f'/work/ln/tmp/{s}-2025/doubts.md','w').write(f'{s}-2025: things a Yoruba teacher should look at (note id | text | doubt)\nall | tone marks and dots | no native speaker at hand; compared by script with the old sets\n'+out[p]+'\n')
    print(L[-1][:900])
