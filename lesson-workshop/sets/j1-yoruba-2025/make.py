import sys,json;sys.path[:0]=['/work/ln','/work/ln/tmp/j1-yoruba-2025']
from y25 import Year;import fig;from fig import Figure;import yy
sys.path.append('/work/ln/tmp/p5-yoruba');from zoom import zoom_nigeria
O=[x['topic'] for x in json.load(open('/work/newcur/cmp/j1-yoruba.json'))['official']]
FE,AF,AI,EW,IJ,IT,IK,AA,ER,IS,AK,MA,EI,AO,LG,LA,IM=O
Y=Year('j1-yoruba');k='j1-yoruba-'
yy.load('/work/ln/tmp/j1-yoruba-2025',Y,{'1-01':[AA],'1-04':[IJ],'1-05':[IT],'1-06':[FE],'1-10':[AK],'2-02':[IS],'2-04':[AF],'2-06':[AI],'2-07':[MA],'3-03':[EI],'3-04':[EW],'3-05':[ER],'3-07':[IM],'3-09':[IK,AA,IJ,FE],'3-10':[LG,LA,IS]})
Y.adapt(k+'3-09',1,2,[IK],{'previous_knowledge':'Students can introduce themselves and use o for a friend and ẹ for an elder.'})
Y.keep(k+'1-04',1,3,[IJ])
Y.adapt(k+'1-08',1,7,[AO],{'presentation':[('The second comes next term.','The second comes in the third term.')]})
Y.keep(k+'3-05',1,8,[AO])
Y.keep(k+'3-06',1,9,[AO])
Y.keep(k+'2-10',2,1,[IS])
Y.adapt(k+'2-04',2,3,[AF],{'presentation':[('Students choose a title for next week and write a plan like this.','Students choose one of the titles on the board and write a plan like this.')],
 'conclusion':[('Tell everybody to keep the plan, because next week it becomes a full essay.','Tell everybody to keep the plan safely: next week the class uses the same three parts for a festival, and in the third term this plan becomes a full essay.')]})
Y.adapt('j2-yoruba-2-06',2,5,[AI],{
 'introduction':'Knock on your own table like a messenger and announce, "Ẹ gbọ́ o! Ẹbí wa ti bí ọmọ tuntun!" Ask, "Kí ni ẹ máa kí wa?" (Ẹ kú ewu ọmọ.) Then ask, "Ẹ máa wá jẹ ìrẹsì. Ṣùgbọ́n kí ni ó máa ṣẹlẹ̀ kí ìrẹsì tó dé?" Let students tell what they know about the morning on which a baby receives its name.',
 'evaluation':'1. Kí ni ìsọmọlórúkọ?\n2. Ọjọ́ wo ni a ń sọ ọmọbìnrin lórúkọ ní àtijọ́?\n3. Kí ni a fi obì gbàdúrà fún?\n4. Kí ni a fi omi gbàdúrà fún?\n5. Tò wọ́n: ẹ̀bùn, ìkéde orúkọ, ìpéjọ ẹbí.\n6. Kọ ìkíni kan fún àwọn òbí ọmọ tuntun.\nAnswers:\n1. Ayẹyẹ tí a ń ṣe láti fún ọmọ tuntun ní orúkọ ni.\n2. Ọjọ́ keje\n3. Kí ibi kúrò lọ́nà ọmọ náà\n4. Kí ọmọ má ní ọ̀tá\n5. Ìpéjọ ẹbí, ìkéde orúkọ, ẹ̀bùn\n6. Ẹ kú ewu ọmọ. (tàbí: Ọlọ́run yóò wò ó.)',
 'assignment':'1. Kọ ètò ìsọmọlórúkọ ní àdúgbò tàbí nínú ẹbí rẹ ní gbólóhùn mẹ́fà.\n2. Kọ ọ̀rọ̀ tí àgbà kan lè sọ nígbà tí ó bá ń kéde orúkọ ọmọ, ní gbólóhùn mẹ́rin.\n3. Yan ohun méjì nínú omi, iyọ̀, oyin, orógbó àti obì. Kọ àdúrà tí ó bá ọ̀kọ̀ọ̀kan mu.\nAnswers:\n3. Àpẹẹrẹ: omi: kí ọmọ má ní ọ̀tá; orógbó: kí ó gbó, kí ó sì tọ́',
'previous_knowledge':'Students know festivals and their greetings and can name things such as oyin, iyọ̀, obì and omi.',
 'presentation':[('Let students remember, then add the prayer:','Let students name them, then add the prayer:'),('iyọ̀: "Ayé rẹ yóò dùn bí iyọ̀."','iyọ̀: "Iyọ̀ ní ń mú ọbẹ̀ dùn. Ayé rẹ yóò dùn."')],
 'conclusion':[('Next week the names themselves will speak.','Next week this ceremony and the wedding become an essay.')]})
Y.keep(k+'1-10',2,8,[LG])
Y.keep(k+'3-02',2,9,[LG])
def ren(o):
    n,_,_=__import__('y25').old(o);d={}
    for f,v in n.items():
        if isinstance(v,str) and f not in('id','from'):
            w=v.replace('àìgbagbẹ̀fẹ́','àìgbẹ̀fẹ́').replace('Àìgbagbẹ̀fẹ́','Àìgbẹ̀fẹ́')
            if w!=v:d[f]=w
    return d
d=ren(k+'3-03');a='Examples: to the head of the school, to a manager';assert d['presentation'].count(a)==1
d['presentation']=d['presentation'].replace(a,'Many books also write àìgbagbẹ̀fẹ́; both names mean the same letter. '+a)
Y.adapt(k+'3-03',2,10,[LA],d)
Y.keep(k+'2-03',3,1,[LA])
Y.adapt(k+'3-07',3,2,[EW],{'previous_knowledge':'Students know that literature is spoken or written and have looked closely at a folktale with five questions.'})
Y.keep(k+'3-08',3,6,[IM])
Y.adapt(k+'2-05',3,8,[MA],{'materials':[('the plans of last week','the plans from the second term')],'previous_knowledge':'Students have a plan for a narrative essay from the second term, know words of time and have read and written about unforgettable events.'})
Y.official(O);Y.save()
S=fig.Set('j1-yoruba-2025')
def add(w,n,F,t,a):S.add('j1-yoruba-2025-'+w,n,F,t,a)
F=Figure();F.rect(20,10,360,232,r=10,fill='lblue');F.rect(36,52,90,110,fill='white')
F.circle(81,90,21,fill='lgrey');F.dot(74,88,2);F.dot(88,88,2);F.path('M73 98 Q81 105 89 98',w=1.6);F.path('M46 162 Q46 122 81 122 Q116 122 116 162 Z',fill='mgrey')
F.text(200,32,'KÁÀDÌ ÀFIHÀN',bold=True,halo=False)
for i,(a,b) in enumerate([('Orúkọ:','Àdùkẹ́ Àlàbí'),('Ọjọ́ orí:','ọdún méjìlá'),('Ìlú:','Ṣakí'),('Ibùgbé:','Ìbàdàn'),('Kíláàsì:','JSS 1')]):
    F.text(142,64+i*23,a,anchor='start',bold=True,halo=False);F.text(218,64+i*23,b,anchor='start',halo=False)
F.text(36,186,'Mo fẹ́ràn:',anchor='start',bold=True,halo=False);F.text(128,186,'ìwé kíkà, eré ìdárayá',anchor='start',halo=False)
F.text(36,214,'Mo fẹ́ di:',anchor='start',bold=True,halo=False);F.text(128,214,'onímọ̀ ẹ̀rọ',anchor='start',halo=False)
add('1-01',1,F,'Káàdì àfihàn Àdùkẹ́','A card with a small face and seven lines: name Àdùkẹ́ Àlàbí, age twelve years, home town Ṣakí, lives in Ìbàdàn, class JSS 1, likes reading and sport, wants to become an engineer.')
F=Figure()
C={'Òṣogbo':(4.57,7.77,'n'),'Ilé-Ifẹ̀':(4.56,7.48,'s'),'Adó-Èkìtì':(5.22,7.62,'n'),'Ìbàdàn':(3.90,7.39,'s'),'Èkó':(3.39,6.45,'s')}
m=zoom_nigeria(F,2.62,9.22,107,(3.9,3.4),states=('Oyo','Osun','Ogun','Lagos','Ondo','Ekiti'),cities=C,x=8,y=10) 
F.arrow(384,60,384,30);F.text(384,18,'N',bold=True)
kk=107/111.2;F.line(290,330,290+100*kk,330,w=2.4);F.line(290,325,290,335);F.line(290+100*kk,325,290+100*kk,335);F.text(290+50*kk,346,'100 km')
F.table([['Òṣogbo','ọdún Ọ̀ṣun'],['Ilé-Ifẹ̀','ọdún Ọlọ́jọ́'],['Èkìtì','ọdún Ìjẹṣu'],['ọ̀pọ̀ ìlú','ọdún Egúngún']],y=384,head=False,w=300)
add('1-06',1,F,'Ibi tí a ti ń ṣe àwọn ọdún','A map of the south-west of Nigeria with Òṣogbo, Ilé-Ifẹ̀, Adó-Èkìtì, Ìbàdàn and Èkó. A table below: Òṣogbo, the Ọ̀ṣun festival; Ilé-Ifẹ̀, Ọlọ́jọ́; Èkìtì, the new yam festival; many towns, Egúngún.')
F=Figure();F.timeline([(1900,'wọ́n bí i ní\nAbẹ́òkúta'),(1946,'ìwọ́de nítorí\nowó orí'),(1978,'ó kú')])
add('1-10',1,F,'Ìgbé ayé Fúnmiláyọ̀ Ransome-Kútì','A time line with the years in true distance: 1900 born in Abẹ́òkúta, 1946 the protest about the tax begins, 1978 she died.')
F=Figure()
for i,(w,t,c) in enumerate([(380,'1  Kà á lẹ́ẹ̀mejì.','lblue'),(338,'2  Fa ìlà sí abẹ́ kókó.','lblue'),(296,'3  Yọ àpẹẹrẹ àti àsọtúnsọ kúrò.','lblue'),(246,'4  Kọ ọ́ ní ọ̀rọ̀ tìrẹ.','lblue'),(214,'5  Ka iye ọ̀rọ̀; tún un kà.','lgreen')]):
    y=14+i*56;F.rect(200-w/2,y,w,36,r=5,fill=c);F.text(200,y+18,t,bold=True,halo=False)
    if i<4:F.arrow(200,y+37,200,y+55)
add('2-02',1,F,'Ìgbésẹ̀ márùn-ún sí ìsọníṣókí','Five boxes from top to bottom that grow narrower: read it twice; underline the points; take out examples and repetition; write it in your words; count the words and read it again.')
F=Figure();F.flow(['ÌFÁÁRÀ\norúkọ ọdún, ibi, ìgbà, ìdí','ÌMÚRASÍLẸ̀\nohun tí a ṣe kí ọjọ́ náà tó dé','ỌJỌ́ ỌDÚN\nohun tí a rí, tí a gbọ́, tí a jẹ','ÌGÚNLẸ̀\nbí ó ṣe parí, èrò mi'],w=290)
add('2-04',1,F,'Ìlapa èrò àròkọ ọdún','Four boxes joined by arrows: opening with name, place, time and reason; preparation; the day of the festival with what we saw, heard and ate; ending with my opinion.')
F=Figure();F.flow(['1  Yan ohun kan:\nòjò','2  Kó ọ̀rọ̀ jọ:\nòórùn ilẹ̀, páànù, tutù, ijó','3  Tò ó ní ìlà kúkúrú:\nÒjò, o dé tán.','4  Kà á sókè,\nkí o sì ṣe àtúnṣe.'],w=270,fill='lgreen')
add('3-04',1,F,'Láti èrò dé ewì','Four boxes joined by arrows: choose a thing, rain; collect words, smell of earth, roof, cool, dance; put them in short lines; read it aloud and correct it.')
F=Figure();F.rect(110,8,180,300,r=16,fill='mgrey');F.rect(120,30,160,250,fill='white');F.circle(200,294,8,fill='white')
F.text(200,50,'ÌJÀPÁ ÀTI AJÁ',bold=True,size=15)
F.rect(150,101,46,22,r=3,fill='lblue',stroke='none');F.text(200,84,'Ní ọjọ́ kan,',size=20);F.text(200,112,'ìyàn mú ní',size=20,halo=False);F.text(200,140,'ìlú àwọn',size=20);F.text(200,168,'ẹranko.',size=20)
F.polygon([(262,30),(276,30),(276,58),(269,50),(262,58)],fill='mred')
F.path('M150 232 L160 232 L172 222 L172 256 L160 246 L150 246 Z',fill='mblue');F.curve([(180,230),(185,239),(180,248)]);F.curve([(188,224),(196,239),(188,254)]);F.text(236,239,'gbọ́ ọ')
F.label('1 lẹ́tà ńlá',146,86,48,86);F.label('2 ìtumọ̀\nọ̀rọ̀',154,121,48,136);F.label('3 ohùn',150,239,48,239);F.label('4 àmì',276,40,340,44)
add('3-07',1,F,'Ojú ìwé kan lórí fóònù','A phone with the page of a story in big letters. 1 big letters, 2 a coloured word whose meaning can be looked up, 3 a loudspeaker for listening, 4 a red ribbon that marks the page.')
S.save()
D='/work/ln/out/j1-yoruba-2025.json';d=json.load(open(D,encoding='utf-8'))   # name of the letter in the title of its figure
for n in d['notes']:
    for g in n.get('figures',[]):
        for q in('title','alt'):g[q]=g[q].replace('àìgbagbẹ̀fẹ́','àìgbẹ̀fẹ́')
json.dump(d,open(D,'w',encoding='utf-8'),ensure_ascii=False,indent=1)
