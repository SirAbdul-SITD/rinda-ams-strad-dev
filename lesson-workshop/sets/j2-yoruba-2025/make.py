import sys,json;sys.path[:0]=['/work/ln','/work/ln/tmp/j1-yoruba-2025']
from y25 import Year;import fig;from fig import Figure;import yy
O=[x['topic'] for x in json.load(open('/work/newcur/cmp/j2-yoruba.json'))['official']]
AS,IG,OD,ES,IO,IGB,AW,IW,AR,AK,IT,AN,AO,AY,AT,IB=O
Y=Year('j2-yoruba');a='j1-yoruba-';b='j2-yoruba-';c='j3-yoruba-'
yy.load('/work/ln/tmp/j2-yoruba-2025',Y,{'1-01':[AS],'1-02':[IW],'2-01':[AK],'2-02':[IT],'2-03':[OD],'2-06':[AW],'2-09':[ES],'3-02':[AN],'3-05':[AO],'3-07':[AY],'3-08':[AT],'3-09':[IB],'3-10':[IO,AW,AS,IT]})
K='previous_knowledge'
Y.adapt(b+'1-05',1,3,[IO],{K:'Students know nouns and simple verbs from primary school and can write correct sentences.'})
Y.keep(b+'1-06',1,4,[IO])
Y.adapt(a+'2-07',1,5,[IG],{
 'introduction':'Write on the board: "Wọ́n ṣe ìgbéyàwó ní àná. Lónìí, wọ́n ń wá alárinà." (They held the wedding yesterday. Today they are looking for a go-between.) Ask, "Kí ni ó burú nínú ìròyìn yìí?" Students laugh, because the end stands before the beginning. "Kí ni ó yẹ kí ó ṣẹlẹ̀ kí ọjọ́ ìgbéyàwó tó dé?" Today they put the way in order.',
 'presentation':[('"Èmi ni ìtọrọ. Ẹbí ọkọ wá tọrọ ìyàwó."','"Èmi ni ìwádìí. Ẹbí méjèèjì ń béèrè nípa ara wọn."')],
 'evaluation':'1. Kí ni ìgbéyàwó ń so pọ̀?\n2. Ta ni ó ń gbé ọ̀rọ̀ láàárín ọkùnrin àti obìnrin?\n3. Ta ni ó gbọ́dọ̀ gbà nígbà ìjọ́hẹn?\n4. Ìgbésẹ̀ wo ni ó ṣáájú ìdána?\n5. Tò wọ́n: ìtọrọ, alárinà, ìgbéyàwó, ìjọ́hẹn.\n6. Kọ nǹkan méjì tí ẹbí ń béèrè nípa rẹ̀ nígbà ìwádìí.\nAnswers:\n1. Ẹbí méjì\n2. Alárinà\n3. Obìnrin náà fúnra rẹ̀\n4. Ìtọrọ\n5. Alárinà, ìjọ́hẹn, ìtọrọ, ìgbéyàwó\n6. Méjì nínú ìwà, ìlera àti ìdílé',
 'assignment':'1. Béèrè lọ́wọ́ àgbà méjì: Ìgbésẹ̀ wo ni ó ti yí padà láti ìgbà èwe wọn? Kọ ìdáhùn wọn ní gbólóhùn mẹ́rin.\n2. Kọ ìjíròrò kúkúrú láàárín alárinà àti ìyá kan (gbólóhùn mẹ́fà).\n3. Kọ ìbéèrè mẹ́ta tí ẹbí lè béèrè nígbà ìwádìí.\nAnswers:\n3. Àpẹẹrẹ: Ṣé ó ní ìwà rere? Iṣẹ́ wo ni ó ń ṣe? Ṣé ara rẹ̀ yá?',
 K:'Students know that marriage is one of the fields of Yoruba custom and what makes an ọmọlúàbí.'})
Y.keep(a+'2-08',1,6,[IG])
Y.keep(b+'2-03',1,7,[IO])
Y.adapt(b+'2-04',1,8,[IO],{'presentation':[('Next year the class will meet pronouns after the verb and after the noun.','Pronouns after the verb and after the noun, such as mi and rẹ̀, wait for a later class.')]})
Y.keep(b+'2-05',1,9,[IO])
Y.adapt(b+'1-08',1,10,[AK],{K:'Students know that helping one another is a Yoruba custom and can multiply and subtract amounts of money.'})
Y.keep(b+'3-01',2,4,[IGB])
Y.keep(b+'3-02',2,5,[IGB])
Y.keep(b+'3-03',2,7,[IGB])
Y.adapt(b+'2-08',2,8,[ES],{K:'Students know festivals such as Ọ̀ṣun and that customs differ from town to town and from family to family.'})
Y.keep(c+'2-01',2,10,[AR])
Y.keep(c+'2-02',3,1,[AR])
Y.adapt(a+'3-04',3,3,[AO],{
 'introduction':'Say, "Ọ̀rẹ́ mi kan ń ṣe ọ̀lẹ. I want to tell him without hurting him. What can I say?" Write two of the suggestions of the class; most of them are hard words. Then recite: "Òwe lẹṣin ọ̀rọ̀. Bí ọ̀rọ̀ bá sọnù, òwe ni a fi ń wá a." The proverb is the horse of speech. It carries a heavy word softly to the listener, and it finds a word that is lost.',
 'presentation':[('5. Ọmọdé tí ó bá mọ ọwọ́ wẹ̀ yóò bá àgbà jẹun: ọmọ tí ó ní ìwà rere yóò ní ọ̀wọ̀ láàárín àwọn àgbà.','5. Kékeré ni a ti ń pẹ̀ka ìrókò: a gbọ́dọ̀ tọ́ ọmọ sọ́nà láti ìgbà èwe.'),
  ('7. Ẹni tí ó bá da omi síwájú yóò tẹ ilẹ̀ tútù: ẹni tí ó bá ṣe rere yóò rí rere.','7. Ohun tí ènìyàn bá gbìn ni yóò ká: ẹni tí ó bá ṣe rere yóò rí rere.'),
  ('Kíláàsì kan jọ gbin ọgbà ewébẹ̀.','Àwọn ará àdúgbò kan jọ tún afárá wọn ṣe.'),
  ('Ọmọ kan kí àwọn àgbà dáadáa, wọ́n sì pè é wá jókòó pẹ̀lú wọn. (Ọmọdé tí ó bá mọ ọwọ́ wẹ̀ ...)','Òbí kan ń kọ́ ọmọ ọdún mẹ́ta pé kí ó máa sọ òótọ́. (Kékeré ni a ti ń pẹ̀ka ìrókò.)'),
  ('Sànyà ń fi náírà mẹ́wàá pamọ́ lójoojúmọ́.','Títí ń ka ojú ìwé méjì lójoojúmọ́, ó sì ti parí ìwé ńlá kan.'),
  ('Ẹni tí ó bá da omi síwájú yóò tẹ ilẹ̀ tútù: ẹ jẹ́ kí a ṣe rere.','Ohun tí ènìyàn bá gbìn ni yóò ká: ẹ jẹ́ kí a ṣe rere.')],
 'evaluation':'1. Kí ni òwe?\n2. Parí òwe yìí: Kékeré ni a ti ń ____.\n3. Parí òwe yìí: Àgbájọ ọwọ́ ____.\n4. Kí ni ìtumọ̀ "Ohun tí ènìyàn bá gbìn ni yóò ká"?\n5. Òwe wo ni ó bá ẹni tí ó ń ka ìwé ńlá díẹ̀díẹ̀ mu?\n6. Ìgbà wo ni ọmọdé máa ń sọ pé "Tótó, ó ṣe bí òwe"?\nAnswers:\n1. Ọ̀rọ̀ ọgbọ́n kúkúrú tí ó ní ìtumọ̀ jíjinlẹ̀ ni.\n2. pẹ̀ka ìrókò\n3. la fi ń sọ̀yà\n4. Ẹni tí ó bá ṣe rere yóò rí rere.\n5. Díẹ̀ díẹ̀ ni imú ẹlẹ́dẹ̀ ń wọgbà.\n6. Nígbà tí ó bá pa òwe níwájú àwọn àgbà',
 'assignment':'1. Béèrè òwe méjì nípa iṣẹ́ tàbí nípa sùúrù lọ́wọ́ àgbà kan. Kọ wọ́n àti ìtumọ̀ wọn.\n2. Kọ ìtàn kúkúrú (gbólóhùn mẹ́fà) tí ó parí pẹ̀lú "Ohun tí ènìyàn bá gbìn ni yóò ká".\n3. Parí wọn: (a) Iṣẹ́ ni ____. (b) Igi kan ____. (d) Ilé ni a ti ń ____.\nAnswers:\n3. (a) oògùn ìṣẹ́ (b) kì í dá igbó ṣe (d) kó ẹ̀ṣọ́ ròde',
 K:'Students know some proverbs from primary school and can tell a proverb from an idiom.'})
Y.adapt(b+'3-10',3,4,[AO],{'conclusion':'Read the best sentence of five students without their names. Then each student describes the classroom of today in one word, for example "mímọ́" or "aláriwo". Tell the class to keep the essays: next week idioms and proverbs join the adjectives.'})
Y.adapt(b+'1-03',3,6,[AY],{K:'Students can clap the syllables of a word and know the vowels, the consonants and the three tones.'})
Y.official(O);Y.save()
S=fig.Set('j2-yoruba-2025')
def add(w,n,F,t,a):S.add('j2-yoruba-2025-'+w,n,F,t,a)
F=Figure();F.mindmap('ÀṢÀ\nYORÙBÁ',['ìkíni','aṣọ','oúnjẹ','ìsọmọlórúkọ','ìgbéyàwó','ọdún ìbílẹ̀','ìsìnkú','ìrànra-ẹni-\nlọ́wọ́'],y=130,ry=104)
add('1-01',1,F,'Ẹ̀ka àṣà mẹ́jọ','In the middle Yoruba custom. Round it eight fields: greeting, dress, food, naming, marriage, traditional festivals, burial, helping one another.')
V=[('oúnjẹ',18000),('ilé-ìwé',9000),('ọkọ̀',5000),('ìfowópamọ́',8000)];assert sum(v for _,v in V)==40000
F=Figure();F.text(200,14,'Owó tí ó wọlé: ₦40,000',bold=True)
for i,(t,v) in enumerate(V):
    y=36+i*38;F.text(112,y+13,t,anchor='end');F.rect(120,y,v/100,26,fill='lgreen' if i==3 else 'lblue');F.text(128+v/100,y+13,'₦'+format(v,','),anchor='start',bold=True)
F.line(120,30,120,184,w=2.4);F.text(200,204,'18,000 + 9,000 + 5,000 + 8,000 = 40,000')
add('2-01',1,F,'Ètò ìnáwó oṣù kan','Four bars for a budget of 40,000 naira: food 18,000, school 9,000, transport 5,000, saving 8,000. Below the sum of the four amounts, 40,000.')
F=Figure();F.tree(('Awẹ́ gbólóhùn',[('Olórí awẹ́\nó lè dá dúró',['Mo sùn.']),('Awẹ́ afarahẹ\nkò lè dá dúró',['asàpèjúwe\ntí ó wọ fìlà','asàpọ́nlé\nnígbà tí iná lọ','asọdorúkọ\npé o ń bọ̀'])]))
add('2-06',1,F,'Oríṣìí awẹ́ gbólóhùn','A tree. Clauses are main clauses, which can stand alone, as in Mo sùn, and dependent clauses, which cannot. The dependent ones are adjectival with tí, adverbial with nígbà tí and nominal with pé.')
F=Figure();F.table([['Gẹ̀ẹ́sì','Yorùbá','Ìyípadà'],['bread','bú-rẹ́-dì','fáwẹ́lì láàárín b àti r;\nfáwẹ́lì ní ìparí'],['ball','bọ́-ọ̀-lù','fáwẹ́lì ní ìparí'],['vote','fó-ò-tù','v di f'],['church','ṣọ́-ọ̀-ṣì','ch di ṣ']],widths=[1,1.2,2.2])
add('3-07',1,F,'Bí ọ̀rọ̀ Gẹ̀ẹ́sì ṣe ń di Yorùbá','A table with four words. bread becomes bú-rẹ́-dì with vowels between b and r and at the end; ball becomes bọ́-ọ̀-lù with a vowel at the end; vote becomes fó-ò-tù, v changes to f; church becomes ṣọ́-ọ̀-ṣì, ch changes to ṣ.')
F=Figure();F.rect(50,8,300,250,r=8,fill='white');F.rect(50,8,300,26,r=8,fill='mgrey')
for i in range(3):F.circle(66+i*16,21,4,fill='white')
F.text(210,21,'Atúmọ̀ Èdè',bold=True,halo=False)
F.rect(74,50,196,28,r=6,fill='lgrey');F.text(88,64,'ìlù',anchor='start',halo=False);F.rect(278,50,48,28,r=6,fill='lblue');F.text(302,64,'wá a',halo=False)
F.text(74,112,'ìlù',anchor='start',bold=True,size=24);F.text(74,142,'ọ̀rọ̀-orúkọ',anchor='start',color='blue');F.text(74,172,'drum',anchor='start',bold=True)
F.text(74,206,'Ó ń lu ìlù ní ọjọ́ ọdún.',anchor='start')
for n,y in((1,64),(2,112),(3,142),(4,172),(5,206)):F.mark(26,y,n);F.line(38,y,70,y,w=1.4)
add('3-08',1,F,'Ojú ìwé atúmọ̀ èdè orí ayélujára','A page of an online dictionary for the word ìlù. 1 the search box, 2 the word with its marks, 3 the word class, noun, 4 the meaning, drum, 5 a sentence as example.')
S.save()
