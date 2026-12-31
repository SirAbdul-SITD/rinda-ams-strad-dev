import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/p4-english-2025']
from y25 import Year,old
from new3 import N
import fig
from fig import *
Y=Year('p4-english');K=Y.keep;b='p4-english-'
MOD,TAG,ORAL,AUR,STR,INT,SONG='Conversations with modal auxiliaries','Dialogue with tag questions','Oral composition','Aural discrimination','Introduction to stress','Intonation','Songs and poems'
IDI,HOM,TEN,NOUN,ADJ,SENSE,VOC='Common idioms','Homophones and homographs','Tenses','Nouns and pronouns','Adjectives and adverbs','Sense relations','Vocabulary of different fields'
LIT,CLUE,MAIN,LET,COMP='Poems, short stories and plays','Context clues','Main and supporting ideas','Informal letters','Narrative and descriptive composition'
Y.official([MOD,TAG,ORAL,AUR,STR,INT,SONG,IDI,HOM,TEN,NOUN,ADJ,SENSE,VOC,LIT,CLUE,MAIN,LET,COMP])
for o,t,w,c in [('1-03',1,2,NOUN),('1-07',1,3,AUR),('1-06',1,4,NOUN),('1-08',1,5,TEN),('1-10',1,7,[COMP,VOC]),('2-05',1,10,AUR),
  ('2-02',2,1,TEN),('2-03',2,2,ORAL),('2-06',2,4,LET),('2-08',2,5,ADJ),('2-10',2,9,[COMP,VOC]),
  ('3-01',3,1,TEN),('3-03',3,3,ADJ),('3-05',3,4,TAG),('3-06',3,5,TAG),('3-09',3,7,ORAL),('3-10',3,11,COMP)]:
    K(b+o,t,w,c if isinstance(c,list) else [c])
for (t,w),v in N.items():Y.new(t,w,v[0],v[1],v[2] if len(v)>2 else None)

# 1-06 story
def cut(o,part,a,z,new):
    "replaces everything from a up to (not with) z"
    s=old(b+o)[0][part];assert s.count(a)==1 and s.count(z)>=1,(a,z);i=s.index(a);j=s.index(z,i);return (s[i:j],new)
Y.adapt(b+'1-04',1,6,[LIT],{'topic':'Reading a Story','subtopic':'The Honest Cobbler: characters, setting and plot',
 'objectives':'''By the end of the lesson, pupils should be able to:
1. read a short story aloud with correct pauses
2. tell the meaning of new words from the story
3. name the characters and the setting of the story
4. tell the plot: the beginning, the middle and the end
5. say what the story teaches''',
 'presentation':[("Pupils say each word three times. Ask, \"Who has seen a cobbler? Where?\"","Pupils say each word three times."),
  cut('1-04','presentation','Step 5: How to answer.','Board summary:','''Step 5: The parts of a story. Every story has three things. Draw Figure 1 and fill it in with the class.
Characters: the people or animals in the story. "Who are they here?" (Mr Dogo, the tall woman, his friend Ladan)
Setting: where and when the story happens. (near the motor park, on a Saturday)
Plot: what happens, in order. In the beginning Mr Dogo gets a shoe to mend. In the middle he finds money and must choose. At the end he gives it back, and many customers come.
Ask, "Which character is the most important?" (Mr Dogo) "What if he had kept the money? Which part of the plot would change?" (the end) Pupils then answer the evaluation questions in full sentences.

'''),
  ('''honest: telling the truth and not stealing
Question words: who asks for a person; where asks for a place; what asks for a thing; when asks for a time; why asks for a reason.
''','''honest: telling the truth and not stealing
Characters: the people or animals in a story: Mr Dogo, the tall woman, Ladan
Setting: where and when it happens: near the motor park, on a Saturday
Plot: what happens in the beginning, the middle and the end
''')],
 'evaluation':'''1. What work does Mr Dogo do?
2. Name two characters of the story.
3. What is the setting of the story?
4. What did Mr Dogo find in the sole of the shoe?
5. What happens at the end of the story?
6. What does the story teach us?
Answers:
1. Mr Dogo mends shoes. (He is a cobbler.)
2. Any two: Mr Dogo, the tall woman, Ladan.
3. A place near the motor park, on a Saturday.
4. He found some money folded in a piece of paper.
5. He gives the money back, and many new customers come to him.
6. We should be honest, even when nobody is watching.''',
 'conclusion':'Ask the class again what they would do if they found money. See if anyone has changed the answer. Let three pupils retell the plot, one the beginning, one the middle and one the end, and praise clear reading.',
 'assignment':[('2. Write three sentences about an honest thing that you or someone you know has done.','2. Think of a story that you know. Write its characters, its setting and what happens at the end.')]})

# 1-08 adjectives
Y.adapt(b+'2-04',1,8,[ADJ],{'objectives':[('4. make a dull sentence better with adjectives','4. put two or three adjectives in the right order\n5. make a dull sentence better with adjectives')],
 'presentation':[cut('2-04','presentation','Step 4: More than one.','Step 5:','''Step 4: More than one. We can use two or three adjectives together, but they stand in a queue. Draw Figure 1.
Number, then opinion (what we think of it), then size, then colour, then the noun.
two small boxes (number, size)
a big red bus (size, colour), not "a red big bus"
a beautiful blue bird (opinion, colour)
three lovely small white cats (number, opinion, size, colour)
Pupils arrange: (green / long / a) snake: a long green snake. (black / three / big) pots: three big black pots. (brown / a / nice) bag: a nice brown bag. More than three adjectives together sound heavy, so choose the best ones.

'''),
  ('Order: number, size, colour: two big red buses','Order: number, opinion, size, colour\ntwo big red buses; a beautiful blue bird')],
 'evaluation':[('4. Put in the right order: (white / a / big) cow.','4. Put in the right order: (a) (white / a / big) cow (b) (yellow / two / lovely) flowers.'),('4. a big white cow','4. (a) a big white cow (b) two lovely yellow flowers')],
 'assignment':[('2. Write three sentences to describe your school bag. Use at least four adjectives.','2. Write three sentences to describe your school bag. In one of them put two adjectives before the noun in the right order.')]})

# 2-07 intonation
Y.adapt(b+'2-09',2,7,[INT],{'topic':'Intonation','subtopic':'When the voice falls and when it rises',
 'objectives':'''By the end of the lesson, pupils should be able to:
1. say what intonation is
2. let the voice fall at the end of telling sentences, orders and questions with words such as who and where
3. let the voice rise at the end of yes or no questions
4. change the tune of one word to show a feeling
5. read a short talk with the right tune''',
 'materials':'Chalkboard, strips with telling sentences and questions, a length of string, Figure 1 on the board.',
 'previous_knowledge':'Pupils know the strong parts of words and sentences and can tell a question from a telling sentence.',
 'introduction':'Hum a tune without words: first "Mm-mm" with a rising voice, as when you ask something, then with a falling voice, as when you agree. Ask, "I said no word. Which one was a question? Which one was an answer?" Pupils hum both to a neighbour. Tell them, "Our voice makes music when we speak. If the music is wrong, people may think that we are asking when we are telling."',
 'presentation':'''Step 1: What intonation is. Intonation is the way the voice goes up and down when we speak. Stretch the string on the board and let it go up at the end, then down. The words stay the same, but the tune can change the meaning. Say, "You are ready." (falling: I tell you) Then, "You are ready?" (rising: I ask you) Pupils say both.

Step 2: Falling voice. Draw an arrow that goes down, as in Figure 1. The voice falls at the end of:
a telling sentence: "I live in Asaba." "The food is ready."
an order: "Close the door." "Sit down, please."
a question with who, what, where, when, why or how: "Where do you live?" "What is your name?"
Say each one. Pupils repeat it and let one hand sink at the last word.

Step 3: Rising voice. Draw an arrow that goes up. In a question that needs the answer yes or no, the voice rises at the end: "Are you hungry?" "Is it raining?" "Can you swim?" Pupils repeat and lift the hand. Now mix the two kinds: "Is this your cup? Whose cup is this?" (up, down)

Step 4: Hear it. Read the strips. Pupils say nothing and show only with the hand if the voice goes up or down.
Do you like yam? (up)    My brother is a driver. (down)
When does the bus come? (down)    Did you see the goat? (up)
Bring me the broom. (down)
Read one strip with the wrong tune, for example "Is it raining?" with a falling voice, and let the class correct you.

Step 5: One word, many tunes. Say "Yes" in these ways and let pupils guess the feeling: a flat yes (tired), a rising yes? (asking), a strong falling yes! (happy or sure). Pupils try it with "Me" and with "Really".

Step 6: Pair talk. Pupils read this in pairs, with hands showing up or down. Then they change parts.
Obi: Are you going to the market? (up)
Hadiza: Yes, I am. (down)
Obi: What will you buy? (down)
Hadiza: Tomatoes and pepper. (down)
Obi: Can I come with you? (up)
Hadiza: Of course! (down)

Board summary:
Intonation is the way the voice goes up and down when we speak.
The voice falls at the end of:
telling sentences: I live in Asaba.
orders: Close the door.
questions with who, what, where, when, why, how: Where do you live?
The voice rises at the end of questions with the answer yes or no:
Are you hungry? Is it raining?
The tune can change the meaning:
You are ready. (I tell you.)
You are ready? (I ask you.)
The tune also shows a feeling: tired, happy, sure, surprised.''',
 'evaluation':'''1. What is intonation?
2. Does the voice rise or fall at the end of "My name is Osas."?
3. Does the voice rise or fall at the end of "Is this your bag?"
4. Does the voice rise or fall at the end of "Why are you late?"
5. Write one order in which the voice falls at the end.
6. Say aloud with the right tune: "Where is my book? Is it on the table?"
Answers:
1. The way the voice goes up and down when we speak.
2. It falls.
3. It rises.
4. It falls, because the question begins with why.
5. Example: Open the window.
6. The voice falls after book and rises after table.''',
 'conclusion':'Say five sentences. Pupils do not speak. They only show with a hand if the voice goes up or down. Tell them to listen to how people who read the news on the radio use their voices.',
 'assignment':'''1. Copy and draw an arrow up or down at the end: (a) Can you ride a bicycle? (b) The rain has stopped. (c) Who took my pen? (d) Wash your hands.
2. Write three questions with the answer yes or no and three telling sentences. Read them aloud to someone at home with the right tune.
3. Write a talk of four lines between a buyer and a seller. Put up or down after each line.
Answers:
1. (a) up (b) down (c) down (d) down'''})

# 3-08 songs and poems
Y.adapt(b+'3-04',3,8,[SONG,LIT],{'subtopic':'Rhyme, beat and pictures made with words',
 'objectives':[('3. recite a short poem with a good beat and with actions\n4. write two lines that rhyme','3. recite a short poem and sing a short song with a good beat\n4. tell what a simile and a personification are and give an example of each')],
 'presentation':[cut('3-04','presentation','Step 5: Recite with actions.','Board summary:','''Step 5: Pictures made with words. A poet paints with words. Such pictures are called figures of speech. Learn two of them.
Simile: we say that one thing is like another. We use like or as. "The kite is like a bird." "Her hands were as cold as ice."
Personification: we speak of a thing or an animal as if it were a person. Ask, "What does the kite want in the second verse?" (It wants to fly and to play with the birds.) "Can paper want something?" (No, but in the poem the kite is alive like a child.)
Pupils finish: "The moon is like ____." "The wind ____ at my window." (Example: The moon is like a white plate. The wind knocks at my window.)

Step 6: Recite and sing. Give each line of the poem an action: flat hands for the paper, arms rising for "up it will go". Groups recite. Remind them: do not shout, look up, keep the beat. Then say the words of a song and sing them to a simple tune the class knows.
"Wash your hands before you eat,
Wash your face and wash your feet,
Clean and neat, clean and neat,
Everyone will find you sweet."

'''),
  cut('3-04','presentation','When I recite a poem I','I saw a goat\ninside a boat.','''Figures of speech in poems:
Simile: one thing is like another (like, as): The kite is like a bird.
Personification: a thing acts like a person: The kite wants to play with the birds.
When I recite a poem I stand straight, speak clearly, keep the beat and show the feeling.
Two lines that rhyme:
'''),],
 'evaluation':'''1. What do we call a person who writes poems?
2. How many verses has the poem "My Kite"?
3. Which word rhymes with "string" in the poem?
4. Which word does not rhyme with the others: tree, bee, top, see?
5. What is the difference between a poem and a song?
6. Simile or personification? (a) The sun smiled at us. (b) The baby is as light as a feather.
Answers:
1. A poet
2. Two
3. wing
4. top
5. A song has a tune and is sung; a poem is said or read.
6. (a) personification (b) simile''',
 'conclusion':[('Ask pupils to learn the first verse by heart for the next lesson. Display the best rhymes written by pupils.','Ask pupils to learn the first verse by heart for the next lesson. Let two pupils each make a simile about something in the classroom.')],
 'assignment':[('Try to make at least two lines rhyme.','Try to make at least two lines rhyme and use one simile with like or as.')]})
Y.save()

S=fig.Set('p4-english-2025');P='p4-english-2025-'
# 1-06 story plan
F=Figure()
F.text(200,16,'The Honest Cobbler',bold=True)
F.rect(15,32,180,92,r=8,fill='lblue');F.text(105,48,'Characters: who?',bold=True,halo=False);F.text(105,85,'Mr Dogo\nthe tall woman\nhis friend Ladan',halo=False)
F.rect(205,32,180,92,r=8,fill='lgreen');F.text(295,48,'Setting: where, when?',bold=True,halo=False);F.text(295,85,'near the motor park,\non a Saturday',halo=False)
F.text(200,146,'Plot: what happens?',bold=True)
for i,(h,t) in enumerate([('Beginning','He gets\na shoe\nto mend.'),('Middle','He finds\nmoney and\nmust choose.'),('End','He gives it\nback. Many\ncome to him.')]):
    x=15+i*130;F.rect(x,160,110,92,r=8,fill='white');F.text(x+55,176,h,bold=True);F.text(x+55,215,t)
    if i<2:F.arrow(x+111,206,x+129,206)
S.add(P+'1-06',1,F,'The parts of a story','Boxes for the story The Honest Cobbler: characters and setting on top, and under them the plot in three boxes joined by arrows: beginning, middle and end.')
# 1-08 queue
F=Figure()
W=[('Number','three'),('Opinion','lovely'),('Size','small'),('Colour','white'),('Noun','cats')]
for i,(h,t) in enumerate(W):
    x=8+i*77;F.rect(x,30,70,58,r=6,fill='lgreen' if i==4 else 'lblue');F.text(x+35,46,h,bold=True,halo=False);F.text(x+35,72,t,halo=False)
    F.circle(x+18,96,7,fill='white');F.circle(x+52,96,7,fill='white')
    if i<4:F.line(x+70,78,x+77,78,w=3)
S.add(P+'1-08',1,F,'Adjectives stand in a queue','A small train with five wagons in this order: number, three; opinion, lovely; size, small; colour, white; and last the noun, cats.')
# 2-06 stress
F=Figure()
W=[('pencil','PEN  cil',(1,0)),('today','to  DAY',(0,1)),('holiday','HOL  i  day',(1,0,0)),('potato','po  TA  to',(0,1,0))]
for i,(w,t,c) in enumerate(W):
    y=30+i*66;F.text(20,y,w,anchor='start',bold=True)
    for j,q in enumerate(t.split()):
        x=150+j*82;F.circle(x,y-6,15 if c[j] else 7,fill='mblue' if c[j] else 'white');F.text(x,y+20,q,bold=bool(c[j]))
S.add(P+'2-06',1,F,'Big and small circles for stress','Four words with a circle over each syllable. Pencil: big, small. Today: small, big. Holiday: big, small, small. Potato: small, big, small.')
# 2-10 table
F=Figure()
F.rect(20,14,360,50,r=4,fill='lblue');F.text(200,29,'Main idea',bold=True,halo=False);F.text(200,49,'The leaves of the tree are useful.',halo=False)
for x,t in [(75,'Brooms are\nmade from\nthe ribs.'),(200,'Strips are\nwoven into\nbaskets.'),(325,'Big leaves\ncover the\nroofs of huts.')]:
    F.rect(x-50,64,100,82,fill='white');F.text(x,106,t)
F.line(8,146,392,146,w=2);F.text(200,166,'Supporting ideas',bold=True)
S.add(P+'2-10',1,F,'A main idea stands on supporting ideas','A table. On the top stands the main idea: the leaves of the tree are useful. Three legs carry it: brooms, baskets and roofs.')
# 3-02 weather
F=Figure()
def cap(i,t):
    x=70+(i%3)*130;y=(i//3)*125;F.rect(x-58,y+8,116,112,r=8,fill='none');F.text(x,y+106,t,bold=True);return x,y
x,y=cap(0,'sunny');F.icon('sun',x,y+50,62)
x,y=cap(1,'cloudy');F.icon('cloud',x-10,y+42,60);F.icon('cloud',x+14,y+62,60)
x,y=cap(2,'rainy');F.icon('rain',x,y+50,66)
x,y=cap(3,'windy')
F.line(x-48,y+90,x+48,y+90);F.curve([(x-22,y+90),(x-18,y+66),(x-4,y+48)],w=5)
F.ellipse(x+12,y+40,24,13,rot=-12,fill='lgreen')
for q in (28,56,72):F.line(x-50,y+q,x-26,y+q,w=1.6)
x,y=cap(4,'stormy');F.icon('cloud',x,y+40,72);F.polygon([(x-2,y+54),(x-14,y+76),(x-3,y+76),(x-10,y+94),(x+12,y+69),(x+1,y+69),(x+8,y+54)],fill='lred')
for q in (-30,-22,24,32):F.line(x+q,y+62,x+q-5,y+78,w=1.8,stroke='blue')
x,y=cap(5,'dusty')
F.icon('house',x,y+58,46)
import random;R=random.Random(4)
for _ in range(60):F.dot(x+R.uniform(-50,50),y+R.uniform(18,90),1.3)
S.add(P+'3-02',1,F,'Six kinds of weather','Six pictures: the sun, sunny; two clouds, cloudy; a cloud with rain, rainy; a tree bent by the wind, windy; a cloud with rain and lightning, stormy; a house in dusty air, dusty.')
# 3-06 tree
F=Figure()
F.tree(('animal',[('bird',['hen','eagle','duck']),('insect',['ant','bee','fly'])]),w=384,fill='lblue')
S.add(P+'3-06',1,F,'A tree of words','At the top stands animal, under it bird and insect. Under bird stand hen, eagle and duck, under insect stand ant, bee and fly.')
S.save()
