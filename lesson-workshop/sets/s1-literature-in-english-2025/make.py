# makes out/s1-literature-in-english-2025.json: kept and adapted here, new lessons in t1, t2, t3.txt, figures in figs.py
import sys,json;B='s1-literature-in-english';H=f'/work/ln/tmp/{B}-2025/';sys.path[:0]=['/work/ln',H]
from y25 import Year
from lib25 import load
Y=Year(B);OFF=[o['topic'] for o in json.load(open(f'/work/newcur/cmp/{B}.json'))['official']];Y.official(OFF)
def o(w):
    L=[x for x in OFF if x.startswith(w)];assert len(L)==1,(w,L);return L[0]
GEN,PLO,THE,CHA,SET,POV=map(o,('Genres','Plot','Theme','Charact','Setting','Point of'));FIG,POE,TON,LAN=map(o,('Figures','Poetic','Tone','Language'))
DK,GE=o('The Trials'),o('Great')
k=lambda i,t,w,*c:Y.keep(B+'-'+i,t,w,list(c))
a=lambda i,t,w,c,ch,**q:Y.adapt(B+'-'+i,t,w,c,ch,**q)
k('1-01',1,1,o('Introduction to Literature-in'));k('1-02',1,2,GEN);k('1-03',1,3,THE,LAN);k('1-05',1,4,GEN);k('1-08',1,7,CHA);k('1-09',1,8,POV);k('1-04',1,9,FIG)
a('1-06',1,5,[PLO],{
 'objectives':[('1. explain the difference between story and plot.','1. explain the difference between story and plot and name three kinds of plot.')],
 'presentation':[('so that one leads to another: because, therefore, but.','so that one leads to another: because, therefore, but.\nKinds of plot. Linear: the events stand in the order of time. Non-linear: the story begins in the middle or near the end, or jumps back (flashback). Episodic: several adventures, joined mainly by the same hero.'),
  ('Step 3: The stages. Draw the line of the plot and fill it in.','Step 3: The stages. The plot is linear. Draw its line and fill it in.'),
  ('Stages: exposition,','Kinds: linear (order of time), non-linear (starts in the middle, goes back), episodic (loosely joined adventures).\nStages: exposition,')],
 'evaluation':[('6. What is a sub-plot?','6. Name the kind of plot: (a) an old woman at a grave remembers her youth, and we go back with her (b) a hunter has ten adventures that hardly touch each other. What is a sub-plot?'),
  ('6. A second, smaller','6. (a) non-linear, with flashback (b) episodic. A sub-plot is a second, smaller')]})
a('1-07',1,6,[SET],{'presentation':[('Step 6: Set novel. Students write one line each: main place, period, social surroundings, one event that could not happen elsewhere.','Step 6: A story you know. For a story read in JSS students write one line each: main place, period, social surroundings, one event that could not happen elsewhere. They will do the same for the set novel when they read it.'),
  ('Set novel: place, period','For every story note: place, period')]})
a('1-10',1,10,[GE],{'materials':[('The novel that the school has chosen, one copy','The set novel, "Great Expectations" by Charles Dickens, one copy'),('The method fits every novel or collection of stories.','The method fits every other novel too.')],'presentation':[('Compare with the guesses of week 5.','Compare with the guesses of week 4.')]},care='Read this first: The set novel of this class is Great Expectations. Students begin it now and read on in the holidays; the four lessons on it stand in weeks 8 to 11 of the second term.')
k('2-01',2,1,GEN)
a('2-02',2,2,[PLO],{'previous_knowledge':[('first term, week 6','first term, week 5')],'assignment':[('4. List the acts or scenes of the set play with place and time.','4. Look through the set play and list its parts (acts, scenes or movements) with place and time.')]})
k('2-03',2,3,LAN)
a('2-06',2,5,[DK],{
 'topic':'The Trials of Dedan Kimathi 1: Approaching the Play','subtopic':'The facts behind the play, a cast map, a scene sheet and the way to quote',
 'objectives':[('1. prepare a set play with title, cast list, setting and background.','1. state the main facts about the play, its two authors and its time.')],
 'materials':[('The play that the school has chosen, Figure 1, exercise books, a few simple props. This is a double period. The method fits every play, African or not.',"The class's own copies of the play, Figure 1, exercise books, a few simple props. This is a double period.")],
 'previous_knowledge':[('and studied a scene closely last week','and know dialogue, aside, dramatic irony and symbol')],
 'introduction':[('Read the cast list of the set play aloud and stop. Ask, "Who will be in trouble with whom?" Names and small notes such as "his second wife", "her brother, a policeman" already smell of conflict. The class writes three guesses. Playwrights put the first clue on the first page.','Write the word "trial" on the board. Ask, "What can it mean?" Students find a case before a judge, a test of a person, an attempt. Ask, "Who can be on trial in a court besides the accused?" Sometimes the judge, sometimes the law. Then open the book at the list of persons. The class writes three guesses about who will be in trouble with whom.')],
 'presentation':[('Step 1: Before the first scene. Fifteen minutes in groups.\nTitle: a person, a place, an image, a proverb? Cast list: draw a small map with lines for family, love, power and enmity. Setting: place, period; what does the set look like? Background: what must one know about author, time and custom? Keep to facts that explain something in the play. Kind: does the start sound like tragedy or comedy?',
  'Step 1: The facts. The authors are two Kenyans: Ngugi wa Thiong\'o, novelist and playwright (1938 to 2025), and Micere Githae Mugo (1942 to 2023), poet, playwright and professor. The play was first published in 1976. Many copies have the title "The Trial of Dedan Kimathi"; check yours.\nDedan Kimathi (1920 to 1957) really lived. Kenya was under British colonial rule, and much land had been taken from its people. In the 1950s a rising, called Mau Mau, fought against this rule; Kimathi was one of its leaders. He was captured and tried in 1956 and executed in February 1957. Kenya became independent in 1963. This is history; what the play makes of it, the class must find in the play.\nThen ten minutes in groups: title, list of persons (draw a small map with lines for family, power and enmity), place, period, first stage direction. Look also at the parts: this play has an opening and three movements in place of acts.'),
  ('Never invent a quotation. Do not write','Our set play has movements: write the movement and the page. Never invent a quotation. Do not write'),
  ('Quote: speaker, exact words, act and scene.','Quote: speaker, exact words, act and scene (set play: movement and page).'),
  ('It replaces the reading log for a play. Explain it with an invented play','It replaces the reading log for a play. Explain it with another play, invented for practice'),
  ('Themes often met in African plays: tradition and change, power and its abuse, marriage and family, corruption, faith and fate, the place of women. Students must prove a theme and not just expect it.','Do not write down a theme because you expect it; write it down when you can prove it.')],
 'evaluation':[('1. What can a cast list tell you before you read?','1. Who wrote the play, and who was the real Dedan Kimathi?'),('1. Names, relations, rank and possible conflicts','1. Ngugi wa Thiong\'o and Micere Githae Mugo; Kimathi was a leader of the Mau Mau rising against British colonial rule in Kenya, executed in 1957.')],
 'assignment':[('1. Draw the cast map of the set play in your exercise book.','1. Draw the cast map of the play in your exercise book and write one fact of history under it.')]},
 care='Read this first: The class needs its own copies of the play; this note gives facts and a method and does not tell the story. Colonial rule, resistance and an execution lie behind it: speak calmly and with respect, and blame no people of today.')
k('3-01',3,1,GEN,POE);k('3-02',3,2,GEN,POE);k('3-03',3,3,POE);k('3-04',3,4,POE);k('3-05',3,5,POE,LAN);k('2-09',3,6,FIG);k('3-06',3,7,TON)
a('3-10',3,11,[POE,TON],{'previous_knowledge':[('(weeks 1 to 6) and practised unseen prose last term','(weeks 1 to 7) and have studied two set poems')]})
for n in '123':load(Y,H+f't{n}.txt')
Y.save()
exec(open(H+'figs.py',encoding='utf-8').read())
