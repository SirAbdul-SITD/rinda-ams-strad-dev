# lessons, first half (terms 1 and 2); make.py runs make1, make2 and then the figures
import sys;sys.path.insert(0,'/work/ln')
from y25 import Year,old
Y=Year('s1-english')
OFF=['Debate','Monophthongs','Diphthongs','Consonants','Consonant Clusters','Semi-vowels','Stress in Two-syllable Words','Stress in Three-syllable Words','Stress in Four-syllable Words','Stress in Connected Speech','Intonation','Registers','Registers (houses and homes, family relations, medicine, banking, law)','Register: Entrepreneurship','Capital Market','Registers (journalism, advertising, publishing)','Affixation','Antonyms and Synonyms','Collocation','Use of Dictionary','Commonly Misspelt Words','Idiomatic Expressions','Phrasal Verbs','Adjuncts (adverbs)','Complex Sentence','Nominalization','Phrase, Clause and Sentence','Noun Phrase','Comprehension: mood, tone and purpose of the writer','Reading for Summary','Comprehension: Cyber Security / Online Safety','Digital Communication (email)','Digital Communication (social media)','Cohesion and Coherence in Writing','Narrative Composition','Descriptive Essay','Expository Essay','Speech Writing','Formal Letter Writing','Informal Letter Writing']
Y.official(OFF)
O='By the end of the lesson, students should be able to:\n'
KEYS=['topic','subtopic','minutes','objectives','materials','previous_knowledge','introduction','presentation','evaluation','conclusion','assignment']
def parts(a):
    d=dict(zip(KEYS,a));assert len(a)==len(KEYS),len(a)
    for k,v in d.items():
        if isinstance(v,str):d[k]=v.strip()
    d['objectives']=O+d['objectives'];return d
def N(t,w,cov,*a,care=None):Y.new(t,w,cov,parts(a),care=care)
def AD(o,t,w,cov,*a,care=None):Y.adapt('s1-english-'+o,t,w,cov,parts(a),care=care)
def K(o,t,w,*c):Y.keep('s1-english-'+o,t,w,list(c))
RG='Registers (houses and homes, family relations, medicine, banking, law)'

# ------------------------------------------------ TERM 1
N(1,1,['Phrase, Clause and Sentence'],'Phrase, Clause and Sentence','How groups of words grow into sentences, and how to repair broken ones',40,"""
1. tell a phrase from a clause with the test of the finite verb.
2. tell a main clause from a subordinate clause.
3. build a phrase up to a clause and to a full sentence.
4. repair sentence fragments and run-on sentences.
""","""Chalkboard with Figure 1, ten strips of paper with the groups of words in Step 4.""","""Students know subject, verb and object and met phrases and clauses in JSS 3.""","""
Play a phone call with a bad network. Say only: "... after the football match ..." and stop. Then: "... when I reached the gate ..." and stop. Then: "The goalkeeper fainted." Ask, "Which of the three messages told you some news?" Only the last one. The first had no verb. The second had a verb, but it left us waiting.
""","""
Step 1: The finite verb. Everything in this lesson hangs on one test: is there a finite verb? A finite verb shows time and belongs to a subject: she sells, she sold, they are selling. The forms selling, to sell and having sold alone are not finite.
Compare: "the woman selling oranges" has no finite verb. "The woman sells oranges" has one.

Step 2: Phrase. A phrase is a group of words that belong together but have no subject with a finite verb. It does the work of one word.
noun phrase: the old ferry
prepositional phrase: across the river
adjective phrase: full of passengers
adverb phrase: very slowly
verb phrase: has been waiting (the verb part of a clause)
Students find a phrase in "The girl with the red scarf laughed" (the girl with the red scarf; with the red scarf).

Step 3: Clause. A clause has a subject and a finite verb.
A main clause can stand alone: the passengers clapped.
A subordinate clause has a subject and a finite verb, but begins with a word that makes it lean on another clause: when, because, if, although, that, who, which. "When the old ferry arrived" leaves us waiting.

Step 4: Sentence. A sentence has at least one main clause, makes complete sense, begins with a capital letter and ends with a full stop, a question mark or an exclamation mark. Draw Figure 1 and climb the stairs with the class.
the old ferry (phrase)
when the old ferry arrived (subordinate clause)
When the old ferry arrived, the passengers clapped. (sentence)
Hand out the strips. Each student stands at the wall under Phrase, Clause or Sentence: under the bridge; because he was hungry; Birds sing.; a basket of ripe mangoes; if you call me; Sit down.; to win the race; who lives next door; The baby is asleep.; much too late.
Three are sentences (Birds sing. Sit down. The baby is asleep.), three are clauses (because, if, who), four are phrases. In "Sit down." the subject you is understood.

Step 5: The repair shop. Two faults cost marks in every essay.
Fragment: a piece that is written like a sentence. "Because the road was flooded." Join it to a main clause: We stayed at home because the road was flooded.
Run-on: two main clauses pushed together. "The bell rang we ran out." Put a full stop, or a joining word: The bell rang, and we ran out.
Pairs repair: (a) "The man who mended our roof." (b) "Running down the hill with a basket." (c) "Ngozi cooks well her soup won a prize."
Possible answers: (a) The man who mended our roof sang all day. (b) Running down the hill with a basket, she slipped. (c) Ngozi cooks well; her soup won a prize.

Board summary:
Finite verb: shows time and belongs to a subject (sells, sold, is selling).
Phrase: no subject with a finite verb: across the river.
Clause: subject + finite verb.
Main clause: can stand alone: the passengers clapped.
Subordinate clause: leans on another clause: when the old ferry arrived.
Sentence: at least one main clause; complete sense; capital letter; full stop.
Stairs (Figure 1): phrase, clause, sentence.
Fragment: "Because the road was flooded." Join it to a main clause.
Run-on: "The bell rang we ran out." Use a full stop or a joining word.
""","""
1. Phrase, clause or sentence? (a) behind the mosque (b) although it rained (c) Goats climb.
2. Which words are the finite verb in "The children playing outside are my cousins"?
3. Add a main clause to "If the well runs dry, ..."
4. Build "the new teacher" up to a full sentence.
5. Repair: "Although he had no shoes."
6. Repair: "The rain stopped the match continued."
Answers:
1. (a) phrase (b) subordinate clause (c) sentence
2. are (playing is not finite here)
3. For example: If the well runs dry, we fetch water from the river.
4. For example: When the new teacher smiled, everybody relaxed.
5. For example: Although he had no shoes, he won the race.
6. For example: The rain stopped, and the match continued.
""","""
Say the three pieces of the phone call again. This time the class completes the first two so that they become news. Ask for the one test that decides between a phrase and a clause.
""","""
1. Write two phrases, two subordinate clauses and two sentences about a wedding.
2. Copy a paragraph from one of your essays of last year. Underline every finite verb and look for a fragment or a run-on.
3. Join each group into one good sentence: (a) at sunrise / the fishermen / they pushed out the boats (b) because the bus was late / we missed the first lesson (c) a girl in odd boots / she scored the goal.
Answers:
3. (a) At sunrise the fishermen pushed out the boats. (b) We missed the first lesson because the bus was late. (c) A girl in odd boots scored the goal.
""")

N(1,2,['Monophthongs','Diphthongs'],'Oral English','The twenty vowels: twelve monophthongs and eight diphthongs',80,"""
1. define a monophthong and a diphthong.
2. produce the twelve monophthongs and place them on the map of the mouth.
3. produce the eight diphthongs as glides and group them by their last sound.
4. tell apart vowels that are often confused.
5. choose the word that has a given vowel sound, whatever its spelling.
""","""Chalkboard with Figure 1 and Figure 2, a small mirror if there is one, a word list. This is a double period.""","""Students know from the junior classes that English has more vowel sounds than vowel letters.""","""
Write "leave" and "live" on the board and read: "I want to live here. I want to leave here." Say both sentences first with one and the same vowel, then correctly. Ask, "What would the landlord understand?" One vowel decides whether you stay or go. Ask how many vowel letters English has (five) and how many vowel sounds (twenty).
""","""
Step 1: Two families. A monophthong, or pure vowel, is one steady sound: the mouth stays as it is. A diphthong begins as one vowel and glides to another within one syllable: the mouth moves. Let students say "ah" and then "eye" with a finger on the chin. There are 12 monophthongs and 8 diphthongs.

Step 2: The map of the mouth. Draw Figure 1. Left is the front of the mouth, right the back; above the mouth is nearly closed, below it is open. Two dots mean a long vowel. Go round the map, sound first, then words.
Front: /iː/ seat, piece, key; /ɪ/ sit, busy, village; /e/ pen, many, breath; /æ/ cat, hand, plait
Middle: /ɜː/ girl, journey, worth; /ə/ ago, sugar, pilot; /ʌ/ cup, blood, onion
Back: /uː/ fool, fruit, move; /ʊ/ full, woman, could; /ɔː/ port, walk, caught; /ɒ/ pot, what, cough; /ɑː/ calm, laugh, aunt
The five long ones are /iː, ɑː, ɔː, uː, ɜː/. /ə/ is always weak and never stressed.

Step 3: Neighbours that get mixed up. The class repeats, then you say one word of a pair and students show one or two fingers.
/iː/ and /ɪ/: leave, live; feel, fill; sheep, ship
/uː/ and /ʊ/: pool, pull; fool, full
/ɔː/ and /ɒ/: port, pot; short, shot
/ɑː/ and /æ/: heart, hat; cart, cat
/ɜː/ and /ʌ/: hurt, hut; burn, bun
Not only the length but also the place changes: for /ɪ/ the tongue is lower than for /iː/.
End of the first period.

Step 4: The eight glides. Draw Figure 2 and read it by columns.
to /ɪ/: /eɪ/ pain, great, they; /aɪ/ pie, guide, height; /ɔɪ/ coin, voice, destroy
to /ʊ/: /əʊ/ road, toe, sew; /aʊ/ loud, crowd, plough
to /ə/: /ɪə/ fear, beard, idea; /eə/ fare, pear, their; /ʊə/ cure, tourist (many speakers now say /ɔː/ in poor)
The first part is strong, the second short and soft. Let the glide be heard: pen, pain; rod, road; spot, spout.

Step 5: Examination practice. Ears first, eyes last. Which word has the same vowel sound?
bead: (a) bread (b) key (c) bid (d) head. Answer: (b), /iː/.
coast: (a) cost (b) cloth (c) toe (d) court. Answer: (c), /əʊ/.
wear: (a) fear (b) beard (c) pear (d) here. Answer: (c), /eə/.
In bread, bead, great and heard the letters ea stand for four different sounds.

Step 6: Reading. Pairs read slowly, then at normal speed: "The lean man lives near the pool. He leaves his boat in the shade and pulls out a chair. No noise, no crowd: only the sound of the water." The partner notes one vowel that was not clear.

Board summary:
Monophthong: one steady vowel. Diphthong: a glide from one vowel to another in one syllable.
12 monophthongs (Figure 1):
long: /iː/ seat, /ɑː/ calm, /ɔː/ port, /uː/ fool, /ɜː/ girl
short: /ɪ/ sit, /e/ pen, /æ/ cat, /ʌ/ cup, /ɒ/ pot, /ʊ/ full, /ə/ ago
8 diphthongs (Figure 2):
/eɪ/ pain, /aɪ/ pie, /ɔɪ/ coin; /əʊ/ road, /aʊ/ loud; /ɪə/ fear, /eə/ fare, /ʊə/ cure
Pairs: leave, live; pool, pull; port, pot; heart, hat; hurt, hut
One spelling, many sounds: bead, bread, great, heard.
""","""
1. What is the difference between a monophthong and a diphthong?
2. Which of these are diphthongs: /ɔɪ/, /ɔː/, /eə/, /ʌ/?
3. Which word has /ʊ/: (a) pool (b) woman (c) fruit (d) blood?
4. Which word has the same vowel as "caught": (a) cot (b) coat (c) walk (d) cut?
5. Find the odd one out: height, guide, weight, pie.
6. Which vowel is never stressed? Give a word.
7. Write the vowel sound of (a) key (b) plough (c) journey (first syllable).
Answers:
1. A monophthong is one steady sound; in a diphthong the mouth glides from one vowel to another.
2. /ɔɪ/ and /eə/
3. (b)
4. (c), /ɔː/
5. weight; it has /eɪ/, the others have /aɪ/
6. /ə/, for example in ago, sugar, pilot
7. (a) /iː/ (b) /aʊ/ (c) /ɜː/
""","""
Silent film: form a vowel with your mouth without a voice. The class guesses the sound and gives a word. Then a student does the same with a diphthong. Ask why the diphthongs are easier to guess (we see the movement).
""","""
1. Sort by the vowel sound: said, seed, laid, friend, chief, break. Use /iː/, /e/ and /eɪ/.
2. Write three words with different spellings for each: /ɔː/, /ʌ/, /əʊ/.
3. Choose the right word and say both: (a) Do not (fill, feel) the pot too full. (b) The (ship, sheep) ate the grass. (c) She (pulled, pooled) the rope.
4. Practise the text of Step 6 five times aloud at home.
Answers:
1. /iː/: seed, chief; /e/: said, friend; /eɪ/: laid, break
2. For example: /ɔː/ door, talk, taught; /ʌ/ sun, love, touch; /əʊ/ go, boat, know
3. (a) fill (b) sheep (c) pulled
""")

N(1,3,['Registers'],'Vocabulary Development','Registers: what they are, formal and informal language, and the words of social media',80,"""
1. explain what a register is.
2. tell formal from informal language by its words and forms.
3. say the same message in three registers.
4. explain and use fifteen words of social media.
5. change a chat message into language that fits a letter or an essay.
""","""Chalkboard with Figure 1, twelve slips of paper with the expressions of Step 5, exercise books; no phone is needed. This is a double period.""","""Students know that we do not speak to a principal as we speak to a friend.""","""
Say to the class in a solemn voice: "I hereby request that you be seated and commence the consumption of your mid-day meal." Then, to the same class: "Sit down and eat." Ask which one they would hear at home, and who would laugh if a grandmother used the first. The words were correct both times. Only one of them fitted.
""","""
Step 1: What is a register? A register is the kind of language that belongs to a certain subject or situation. Two questions decide it.
What is it about? Goalkeeper, penalty and extra time belong to football; flour, oven and knead to baking. This is the register of a field.
Who speaks to whom? A judge in court, a friend in the hostel. This decides whether the language is formal or informal.

Step 2: Formal and informal. Build two columns with the class.
informal: ask for, get, kids, a lot of, sorry, find out, can't
formal: request, obtain, children, many (much), I regret, discover, cannot
Marks of formal language: full forms, full sentences, exact words, no slang, polite distance. Marks of informal language: short forms, phrasal verbs, exclamations, words such as okay and guys.
Neither is better: formal language at a birthday party is as wrong as slang in a report.

Step 3: One message, three registers. Draw Figure 1. Read the message to a friend's phone, the sentence to a friend's face and the sentence to the drama teacher. Pairs do the same with "The bus is late, so I shall miss the test": (a) to a friend by phone (b) to a parent (c) in a note to the principal.
End of the first period.

Step 4: The register of social media. Explain and use each word in a sentence.
account, profile: my place on a service and what it shows about me
to post, a post: to publish something; what is published
to share, to comment, to like; to follow, a follower
a hashtag: a word with the sign # by which posts on one subject are found
to tag somebody: to join a person's name to a post
a direct message: a message to one person only
the administrator (admin): the person who runs a group
to mute: to hear nothing from somebody for a time; to block: to shut somebody out
to go viral: to spread very fast to very many people
an emoji: a small picture that shows a feeling; a troll: a person who provokes others for fun
Many are old words with new work. Ask what follow, wall, viral and troll meant before. (To walk behind; part of a house; caused by a virus; an ugly creature in tales.)
Word friends: to open an account, to post a picture, to leave a comment, to join a group, to start a rumour.

Step 5: In its place. Chat language saves time: "gm", "u", "2moro", "lol". It belongs to private messages only. Hand out the slips; students put each under Chat, Speech to friends or Formal writing: gm; Good morning, Sir; c u; I look forward to; kinda; I should be grateful; lol; That's funny; pls; Kindly; gonna; I am going to.
Rewrite together: "Hi sir, pls i need d result asap thx" becomes "Good morning, Sir. May I please have my result as soon as possible? Thank you." Then each student writes a chat message about a lost school bag, and the neighbour turns it into two formal sentences.

Board summary:
Register: the kind of language that belongs to a subject or a situation.
Field: football, baking, law, social media.
Formal: request, obtain, children, cannot; full sentences, no slang.
Informal: ask for, get, kids, can't; short forms, phrasal verbs.
One message, three registers: Figure 1.
Social media: account, profile, post, share, comment, follow, hashtag, tag, direct message, admin, mute, block, go viral, emoji, troll
Chat forms (u, 2moro, lol) stay in private messages.
"pls i need d result asap" = May I please have my result as soon as possible?
Ask first: What is it about? Who is it for?
""","""
1. What is a register?
2. Formal or informal? (a) I regret to inform you (b) Guess what! (c) We've got loads of time.
3. Give a formal word for (a) get (b) kids (c) find out.
4. Explain: to go viral; a hashtag.
5. What is the difference between muting and blocking somebody?
6. Write formally: "cant come 2day, am sick, sry".
7. Why is "lol" wrong in an essay, though everybody understands it?
Answers:
1. The kind of language that belongs to a certain subject or situation
2. (a) formal (b) informal (c) informal
3. (a) obtain, receive (b) children (c) discover
4. To spread very fast to very many people; a word with # by which posts on one subject are found
5. A muted person can still write, but we do not notice it; a blocked person is shut out.
6. For example: I regret that I cannot come today because I am ill.
7. It belongs to the register of private chat; an essay needs formal language.
""","""
Call a listener: principal, best friend, bank manager, little sister. A student asks each of them to open a window. The class judges whether the register fits. End with the two questions: What is it about? Who is it for?
""","""
1. Collect ten words of one field that you know well: tailoring, farming, hairdressing, music. Explain three of them.
2. Write one message, "I broke your cup", in three registers: chat, speech to a friend, note to a neighbour whom you respect.
3. Write a paragraph of about 80 words: "How a rumour goes viral". Use six words of social media and formal language.
4. Turn into informal speech: (a) Kindly refrain from shouting. (b) We were unable to obtain transport.
Answers:
4. For example (a) Please don't shout. (b) We couldn't get a bus.
""")
K('1-02',1,4,'Noun Phrase');K('1-05',1,5,'Narrative Composition')

N(1,6,['Consonants'],'Oral English','The twenty-four consonants: voice, place, spelling and endings',80,"""
1. say what makes a sound a consonant.
2. pair the consonants into voiceless and voiced ones.
3. say where in the mouth a consonant is made.
4. tell apart consonants that are often exchanged.
5. find silent letters and pronounce the endings -ed and -s correctly.
""","""Chalkboard with Figure 1, a strip of thin paper to hold before the lips, a word list. This is a double period.""","""Students know the vowels from the second week and can feel the voice with two fingers on the throat.""","""
Hold the strip of paper before your lips and say "pan". The paper jumps. Say "man". It hangs still. Ask, "What did my lips do in both words?" They closed. "What was different?" In the first word the air burst out, in the second it went through the nose and the throat was humming. Today every student learns to ask such questions about a sound.
""","""
Step 1: What is a consonant? For a vowel the air flows out freely. For a consonant something is in its way: the lips, the teeth or the tongue. English has 24 consonants. Three questions describe each one: Does the voice hum? Where is the air held? How does it get out?

Step 2: Voice. Draw Figure 1. Eight pairs are made in the same way; only the voice differs. Fingers on the throat:
/p, b/ pan, ban; /t, d/ town, down; /k, g/ coat, goat; /f, v/ fan, van
/θ, ð/ thigh, thy; /s, z/ ice, eyes; /ʃ, ʒ/ mission, vision; /tʃ, dʒ/ choke, joke
Without a partner: /h/ is voiceless; /m, n, ŋ, l, r, w, j/ are voiced. That makes 16 + 8 = 24.

Step 3: Place. Students say the sound and point.
both lips: /p, b, m, w/; lower lip and upper teeth: /f, v/
tongue and teeth: /θ, ð/; tongue and the ridge behind the teeth: /t, d, s, z, n, l/, a little farther back /r/
tongue and hard roof: /ʃ, ʒ, tʃ, dʒ, j/; back of the tongue and soft roof: /k, g, ŋ/; throat: /h/
Three sounds leave through the nose: /m, n, ŋ/. Hold your nose and try.

Step 4: Pairs that get exchanged. Different mother tongues bring different difficulties, and all can be trained. Say one word; students write A or B.
/p/ and /f/: pull, full; /b/ and /v/: berry, very; /t/ and /θ/: tick, thick; /d/ and /ð/: doze, those
/tʃ/ and /ʃ/: cheap, sheep; /s/ and /z/: rice, rise; /l/ and /r/: lead, read; no /h/ and /h/: eat, heat; /n/ and /ŋ/: sin, sing
End of the first period.

Step 5: Letters deceive. Students find the silent letter: comb, debt, listen, island, receipt, sign, hour, wrong, knee, calm.
One sound, many spellings: /f/ fish, rough, phone; /k/ kite, stomach, quay; /ŋ/ king, uncle, thank.
x is mostly two sounds: /ks/ in box, /gz/ in exam.

Step 6: Endings. The ending copies the voice of the sound before it.
-ed: /t/ after voiceless sounds: washed, kicked, laughed; /d/ after voiced ones: cleaned, robbed, played; /ɪd/ after t and d: wanted, folded
-s: /s/ after voiceless sounds: books, cups; /z/ after voiced ones: bags, knees; /ɪz/ after /s, z, ʃ, tʃ, dʒ/: buses, roses, dishes, watches, bridges
Examination practice. Which word has the same sound as the letters in brackets?
lau(gh): (a) ghost (b) cough (c) though (d) high. Answer: (b), /f/.
cook(ed): (a) loved (b) passed (c) ended (d) begged. Answer: (b), /t/.

Board summary:
Consonant: the air is held or narrowed by lips, teeth or tongue. 24 in English (Figure 1).
Voiceless and voiced: /p b/ /t d/ /k g/ /f v/ /θ ð/ /s z/ /ʃ ʒ/ /tʃ dʒ/
voiceless alone: /h/; voiced alone: /m n ŋ l r w j/
Through the nose: /m n ŋ/
Pairs: pull, full; berry, very; tick, thick; cheap, sheep; rice, rise; eat, heat
Silent: comb, debt, listen, island, receipt, sign, hour
-ed: /t/ washed, /d/ cleaned, /ɪd/ wanted
-s: /s/ books, /z/ bags, /ɪz/ dishes
Listen to the sound; do not trust the letters.
""","""
1. How does a consonant differ from a vowel?
2. Give the voiced partner of (a) /k/ (b) /f/ (c) /tʃ/.
3. Name the three consonants that leave through the nose.
4. Which letter is silent in (a) receipt (b) sign (c) comb?
5. How do we say the ending in (a) painted (b) helped (c) opened?
6. Which word ends in /z/: (a) cats (b) dogs (c) maps?
7. Which word has /k/: (a) chief (b) echo (c) machine?
Answers:
1. For a consonant the air is held or narrowed; for a vowel it flows out freely.
2. (a) /g/ (b) /v/ (c) /dʒ/
3. /m/, /n/ and /ŋ/
4. (a) p (b) g (c) b
5. (a) /ɪd/ (b) /t/ (c) /d/
6. (b)
7. (b)
""","""
Describe a sound like a wanted person: "Both lips, voiced, through the nose. Who is it?" (/m/) Three students invent the next descriptions. Remind the class that the ending -ed is a separate syllable only after t and d.
""","""
1. Write two words for each of these sounds, with two different spellings: /f/, /k/, /s/, /dʒ/.
2. Sort by the ending: looked, needed, called, jumped, invited, lived.
3. Put the tongue to work: write a sentence with five words that contain /θ/ or /ð/ and practise it.
4. Find the silent letter: castle, doubt, knock, wrist, autumn, honest.
Answers:
1. For example: /f/ fire, cough; /k/ cat, chorus; /s/ sun, city; /dʒ/ jam, page
2. /t/: looked, jumped; /d/: called, lived; /ɪd/: needed, invited
4. t, b, k, w, n, h
""")
K('1-03',1,7,RG);K('1-09',1,8,'Informal Letter Writing')

AD('1-10',1,9,['Semi-vowels','Consonant Clusters'],'Oral English','The semi-vowels /w/ and /j/, and consonant clusters at the beginning and at the end of words',80,"""
1. explain why /w/ and /j/ are called semi-vowels.
2. pronounce consonants followed by /w/ and by /j/ in one breath.
3. produce clusters of two and three consonants at the beginning of a word.
4. produce clusters at the end of a word without an extra vowel and without losing a sound.
5. count the consonant sounds of a cluster.
""","""Chalkboard with Figure 1 and Figure 2, word lists, a desk or drum for beating. This is a double period.""","""Students know the twenty vowels and the twenty-four consonants.""","""
Write queue, cue and Q on the board. Ask three students to read them. All three sound the same: /kjuː/. Then write "a uniform" and "an umbrella". Both words begin with the letter u. Ask, "Why a in one and an in the other?" Take guesses. A small sound that nobody writes makes the difference.
""","""
Step 1: Two semi-vowels. Say "oo" and slide quickly to "ee": you hear we. Say "ee" and slide to "oo": you hear you. /w/ and /j/ are made like the vowels /uː/ and /iː/, the air flows freely; but they are short, glide at once into the next vowel and stand at the edge of a syllable, as consonants do. Therefore they are called semi-vowels, half vowels.
They count as consonants for the article: a war, a yam, a uniform /j/, a European /j/, a one-day visit /w/; but an umbrella, an hour.

Step 2: Consonant + semi-vowel. Draw Figure 1. Both sounds are said in one breath: quick has one syllable, "kuwick" has two.
/w/: quick, choir, equal; square, squirrel; twin; dwell; sweet, persuade; thwart
/j/, though no y is written: pupil, beauty, tube, duty, queue, few, view, music, news, huge; pure, cure
No /w/ in sword, answer, two, mosquito; no /j/ in rude, chew, June.

Step 3: What is a cluster? Two or more consonant sounds in one syllable with no vowel between them. Count sounds, not letters: think begins with one sound, throw with two.
At the beginning, two sounds: plough, blue, clock, glue, flour, slow; pray, brown, try, drum, crab, grain, frog, throw; spade, stick, skill, small, snow
Three sounds, the first always /s/: splendid, sprain, strap, scrub, squash, stupid /stj/
Build backwards: rap, trap, strap. Beat once for each syllable. "Sitrap" needs two beats and is wrong.
End of the first period.

Step 4: At the end. English loves clusters at the end, and there may be up to four sounds. Draw Figure 2 and build up:
ten, tent, tents; six, sixth, sixths; mill, milk, milks; bang, bank, banks
two: help, milk, gold, lamp, hand, bank, lift, desk, box /ks/
three: next /kst/, asked /skt/, helped /lpt/, twelfth /lfθ/, plants /nts/
four: texts /ksts/, prompts /mpts/, sixths /ksθs/
Two dangers: an extra vowel ("milik", "deskoo") and a lost sound ("nex", "han"). The last sound carries the grammar: walk or walked, plant or plants?

Step 5: One word, two groups. The end of one word meets the beginning of the next. Read in groups of words, without a break: next street, cold drinks, best friend, first floor, black smoke. Then pairs read, and the partner beats the syllables: "The twelve twins asked for fresh milk and cold drinks. A strong gust swept the students' tents across the square."

Step 6: Examination practice. Which word begins with the cluster /kw/? (a) quay (b) choir (c) queue. Answer: (b). Which word ends in three consonant sounds? (a) months (b) watch (c) bridge. Answer: (a), /nθs/. In watch and bridge we hear only one consonant at the end.

Board summary:
/w/ and /j/: semi-vowels: made like /uː/ and /iː/, used like consonants.
a uniform, a European, a one-day visit; an hour, an umbrella
Consonant + /w/: quick, square, twin, sweet; + /j/: pupil, music, few, tube (Figure 1)
Cluster: consonant sounds together in one syllable, no vowel between.
Beginning: two: blue, throw, spade; three: /s/ first: splendid, sprain, strap, scrub, squash
End (Figure 2): ten, tent, tents; milk, desk, box; next, asked, helped; texts, sixths
Count sounds: watch 1, box 2, months 3.
Do not add a vowel: milk, not "milik". Do not drop the last sound: asked, not "ask".
""","""
1. Why are /w/ and /j/ called semi-vowels?
2. Put in a or an: ... university, ... honest man, ... yellow bag, ... one-way street.
3. How many consonant sounds stand at the beginning of (a) scrub (b) throw (c) chair?
4. How many stand at the end of (a) desk (b) next (c) wash?
5. Which word has no /j/: few, blue, music?
6. A student says "filim". What is wrong?
7. Write the first two consonant sounds of (a) choir (b) beauty (c) twenty.
Answers:
1. They are made like the vowels /uː/ and /iː/ but stand at the edge of a syllable and are used like consonants.
2. a university, an honest man, a yellow bag, a one-way street
3. (a) three (b) two (c) one
4. (a) two (b) three (c) one
5. blue
6. He or she puts a vowel between /l/ and /m/; film has one syllable.
7. (a) /kw/ (b) /bj/ (c) /tw/
""","""
Relay reading: each row reads one line of the word lists; as soon as an extra vowel is heard or a last sound is lost, the next row takes over. The row with the longest clean line wins. Then ask once more why it is "a uniform".
""","""
1. Find three words each for /kw/, /tw/, /mj/, /fj/.
2. Sort by the number of consonant sounds at the beginning (1, 2 or 3): stream, phone, school, spread, wrong, twelve.
3. Write the last consonant sounds of: lamps, fixed, hands, first.
4. Write four sentences for a tongue twister, each with three clusters, and practise them aloud.
Answers:
2. 1: phone, wrong; 2: school, twelve; 3: stream, spread
3. /mps/, /kst/, /ndz/, /st/
""")
K('2-07',1,10,'Reading for Summary');K('2-03',1,11,'Antonyms and Synonyms')

# ------------------------------------------------ TERM 2
N(2,1,[RG],'Vocabulary Development','Registers of three places: the clinic, the bank and the court',80,"""
1. use at least eight words each of medicine, banking and law.
2. name the parts of a cheque and follow the money in an account.
3. tell apart words that are often exchanged.
4. fill the gaps of a passage and name its register.
""","""Chalkboard with Figure 1 and Figure 2, word slips, a hat, a scarf or a pen for the role play. This is a double period.""","""Students know what a register is and have learnt the words of home and family.""","""
Say three sentences and let the class shout the place: "Take one after meals." "Sign here, please, and I will pay you." "All rise!" Clinic, bank, court. Ask, "Nobody told you the place. What did?" Then add a fourth: "The veranda leaks, and the ceiling of the parlour is wet." (A house.) Every place has its own words, and its own words give it away.
""","""
Step 1: The clinic. Draw Figure 1 and take the first column. Explain by a visit: Bala feels ill and becomes a patient. The nurse takes his temperature. He describes his symptoms, the signs of the illness: fever and a headache. The doctor examines him and makes a diagnosis: she finds out what the illness is. She writes a prescription, a note that says which medicine he needs. The pharmacist hands it out and explains the dose. He recovers.
Tell apart: an injury comes from an accident, a disease from inside or from germs; an outpatient goes home the same day, an inpatient stays in the ward.
Company: to take medicine (not drink), to have an operation, to treat a patient, to cure a disease, to dress a wound.

Step 2: The bank. To open an account is to begin one. To deposit is to pay in, to withdraw is to take out. The balance is what is left. A customer who takes out more than is there has an overdraft. A savings account earns interest; a loan costs interest. A lender may ask for collateral, something of value that he can keep if the loan is not paid back.
Calculate: balance ₦42,000, deposit ₦15,000, withdrawal ₦20,000. New balance: 42,000 + 15,000 - 20,000 = ₦37,000.
A bank lends to us; we borrow from the bank.

Step 3: The cheque. Draw Figure 2. The drawer signs and orders the bank to pay. The payee receives the money. The amount stands in words and in figures, and the two must agree. If they do not, or if there is too little money, the bank returns the cheque.
End of the first period.

Step 4: The court. A suspect is a person whom the police believe to have done wrong. When he or she is officially charged, the word is the accused. A lawyer (counsel) speaks for a client. Witnesses give evidence: they tell what they saw. A magistrate or judge hears the case and gives the verdict, guilty or not guilty. The sentence is the punishment, for example a fine (money) or prison. To sue somebody is to bring a case against him because of a wrong or a debt.
Until the verdict nobody may be called a thief.
Company: to break the law, to commit an offence, to obey the law, to take somebody to court.

Step 5: Where are we? Read with gaps; pairs fill in and name the register.
(a) "The (1) ... had lost his card, so he filled in a form to (2) ... ten thousand naira. The clerk told him that his (3) ... was only eight thousand."
(b) "The first (4) ... swore to tell the truth. She said that the (5) ... had been at her stall all day. After an hour the magistrate gave the (6) ...: not guilty."
Answers: customer, withdraw, balance (banking); witness, accused, verdict (law).

Step 6: Three scenes. Groups play one minute in one of the places with six words from the board, but do not name the place. The class names it and counts the words.

Board summary:
Three registers: Figure 1.
Medicine: patient, symptom, to examine, diagnosis, prescription, pharmacist, dose, ward, to recover
to take medicine; injury (accident), disease
Banking: account, deposit, withdraw, balance, interest, loan, overdraft, collateral, cheque
Cheque (Figure 2): drawer signs, payee receives; words and figures agree.
42,000 + 15,000 - 20,000 = 37,000 naira
The bank lends to me; I borrow from the bank.
Law: suspect, accused, lawyer, client, witness, evidence, magistrate, verdict (guilty or not), sentence (punishment), fine, to sue
to break the law, to commit an offence, to give evidence
""","""
1. Who writes a prescription and who hands out the medicine?
2. Choose: "May I (lend, borrow) your pen?"
3. Who is the payee of a cheque?
4. A balance is ₦25,500. The customer withdraws ₦8,000 and deposits ₦3,500. What is the new balance?
5. What is the difference between a verdict and a sentence?
6. Name the register: (a) ward, dose, wound (b) client, offence, evidence (c) interest, deposit, loan.
7. Correct: "I drank the medicine and the doctor cured my broken leg."
Answers:
1. The doctor writes it; the pharmacist hands out the medicine.
2. borrow
3. The person who receives the money
4. 25,500 - 8,000 + 3,500 = ₦21,000
5. The verdict says guilty or not guilty; the sentence is the punishment.
6. (a) medicine (b) law (c) banking
7. For example: I took the medicine, and the doctor treated my broken leg.
""","""
Word relay: you say a place, the first student in each row gives a word, the next one a sentence with it. Change the place without a warning. End with the question which of the three registers they expect to need first, and for what.
""","""
1. Write the noun: to prescribe, to withdraw, to recover, to accuse, to punish, to examine.
2. Write a paragraph of about 80 words on a visit to a clinic with eight words of medicine.
3. Houses have words, too. Explain: bungalow, flat, compound, veranda, tenant, rent.
4. Write four sentences about an invented case in court. Use suspect, witness, evidence and verdict in the right order.
Answers:
1. prescription, withdrawal, recovery, accusation, punishment, examination
3. A house with one floor only; a set of rooms on one floor of a larger building; the land and buildings inside one wall or fence; an open space with a roof along the side of a house; a person who pays to live in a house; the money paid for it
""")
assert 42000+15000-20000==37000 and 25500-8000+3500==21000
K('2-10',2,2,'Adjuncts (adverbs)')

AD('3-03',2,3,['Stress in Two-syllable Words','Stress in Three-syllable Words','Stress in Four-syllable Words'],'Oral English','Stress in words of two, three and four syllables',80,"""
1. divide words into syllables and find the strong one.
2. stress two-syllable words correctly, also pairs of noun and verb.
3. place the main stress in words of three and four syllables.
4. use endings as a guide to the stress.
5. find the word with a different stress pattern.
""","""Chalkboard with Figure 1 and Figure 2, stones or bottle tops (one large and three small for each pair), word list. This is a double period.""","""Students can count syllables and know the weak vowel /ə/.""","""
Give each pair one large and three small bottle tops. Say market: LARGE, small. Say hotel: small, LARGE. Say banana: small, LARGE, small. Say engineer: small, small, LARGE. In one minute the hand has understood what a page of rules explains slowly.
""","""
Step 1: What stress is. In every English word of two or more syllables one syllable is stronger: longer, louder and higher. The others are weak, and their vowel often becomes /ə/ or /ɪ/. We write the strong one in capitals.

Step 2: Two syllables. Draw Figure 1.
Most nouns and adjectives: the first: MARket, HAPpy, TAble
Many verbs: the second: beGIN, forGET, arRIVE, deCIDE, comPLETE
Words with a weak beginning a-, be-, de-, re-: aBOUT, beHIND, deLAY, reSULT
Some nouns: the second: hoTEL, poLICE, caNOE, ceMENT, giRAFFE
Pairs: the noun has the stress on the first, the verb on the second: REcord, reCORD; EXport, exPORT; PREsent, preSENT; CONduct, conDUCT.
"We must exPORT more. The EXport of cocoa has grown."
Often stressed wrongly: MONday, CHILdren, FURnish; adVICE, sucCESS, eVENT, reQUEST.

Step 3: Three syllables. Draw the upper part of Figure 2 and read it by columns.
first: CInema, HOSpital, INdustry, BEAUtiful
second: toMAto, imPORtant, deVElop, comMITtee
third: engiNEER, afterNOON, underSTAND, recomMEND
The class says each word with a clap on the strong syllable; the weak ones are quick and quiet.
End of the first period.

Step 4: Four syllables. Draw the lower part.
first: SUpermarket, CAterpillar, AGriculture
second: eCOnomy, phoTOgrapher, comMUnity, parTIcular
third: eduCAtion, poliTIcian, demoCRAtic, indePENdent

Step 5: Endings as a guide.
-ion, -ic, -ity, -ian: the syllable before: deCIsion, eLECtric, aBIlity, muSIcian
-ate, -ise, -fy, -logy, -graphy, -cracy, -nomy: the third from the end: COMplicate, ORganise, biOLogy, geOGraphy, deMOCracy
-ese, -ee, -eer: the ending itself: JapaNESE, refuGEE, volunTEER (but comMITtee)
In a family the stress can move: PHOtograph, phoTOgraphy, photoGRAphic; DEmocrat, deMOCracy, demoCRAtic. Then the vowels change, too.
Students find the stress of astronomy (aSTROnomy), simplify (SIMplify), electrician (elecTRIcian).

Step 6: Examination practice. Which word has a different stress pattern?
1. (a) begin (b) forget (c) answer (d) decide. Answer: (c), first syllable.
2. (a) hospital (b) tomato (c) industry (d) family. Answer: (b), second.
3. (a) information (b) education (c) agriculture (d) politician. Answer: (c), first.
Say all four softly, tap with a finger, choose only after the last.

Board summary:
The stressed syllable is longer, louder and higher; weak syllables are short and quiet.
Two syllables (Figure 1): most nouns and adjectives first: MARket; many verbs second: beGIN; also poLICE, hoTEL, ceMENT
Noun and verb: REcord, reCORD; EXport, exPORT
Three (Figure 2): CInema; toMAto; engiNEER
Four: SUpermarket; eCOnomy; eduCAtion
Endings: -ion, -ic, -ity, -ian: syllable before
-ate, -ise, -fy, -logy, -graphy, -cracy, -nomy: third from the end
-ese, -ee, -eer: on the ending (not comMITtee)
Families: DEmocrat, deMOCracy, demoCRAtic
""","""
1. Write the stressed syllable in capitals: arrive, garden, police.
2. Mark the stress: "They will (present) him with a (present)."
3. How many syllables has "agriculture", and which one is stressed?
4. Which word has a different stress: remember, important, understand, develop?
5. Where is the stress in words that end in -logy? Give an example.
6. Write in capitals: democracy, politician, volunteer.
7. Arrange by the stressed syllable, first, second, third: education, supermarket, community.
Answers:
1. arRIVE, GARden, poLICE
2. preSENT; PREsent
3. Four; the first
4. understand (third); the others have the stress on the second syllable
5. On the third syllable from the end, for example biOLogy
6. deMOCracy, poliTIcian, volunTEER
7. supermarket (first), community (second), education (third)
""","""
Two groups play "stress dominoes": one says a word, the other must answer with a word of the same pattern within five seconds, for example banana, committee, official. Bottle tops go to the group that answers in time.
""","""
1. Write the stressed syllable in capitals: pencil, escape, invite, giraffe, mistake, civil.
2. Sort by the stressed syllable: chemistry, recommend, commercial, secretary, mathematics, certificate, vegetable, geography.
3. Write a sentence for each: IMport and imPORT, PROtest and proTEST.
4. Write three test items with four words each and one odd word. Bring them for a quiz.
Answers:
1. PENcil, eSCAPE, inVITE, giRAFFE, miSTAKE, CIvil
2. First: CHEmistry, SECretary, VEgetable; second: comMERcial, cerTIficate, geOGraphy; third: recomMEND, matheMAtics
""")
K('2-04',2,4,'Descriptive Essay')

N(2,5,['Comprehension: Cyber Security / Online Safety'],'Reading Comprehension','A passage on online safety: "The Parcel That Never Came"',80,"""
1. follow a passage and retell it in four steps.
2. answer factual and inferential questions with evidence.
3. explain words and expressions from their context.
4. name the three tricks of a false message and find them in a new one.
5. write five rules for safe behaviour online.
""","""The passage in Step 2 on the board or on sheets, Figure 1, exercise books; no phone is needed. This is a double period.""","""Students can separate main points from details and know the words of social media and of the bank.""","""
Ask for hands: "Who has ever received a message that promised a prize, a job or a parcel?" Do not ask for details. Then ask, "Why do such senders write to thousands of people they do not know?" (One in a thousand is enough.) Write on the board: "What does the writer of such a message know about us?" The passage gives an answer.
""","""
Step 1: Before reading. Explain only parcel, generous and code (the short number that a bank sends to its customer). Give the task: "Find the moment at which the story turns."

Step 2: Reading. Students read silently, then three read aloud.
The Parcel That Never Came
(1) The message came at twenty to seven, when Zainab was peeling yams. "Dear customer, your parcel is held at our office. Pay 1,500 naira today or it will be returned. Tap here." Zainab had ordered nothing. But her uncle in Kaduna was generous, and a parcel is a pleasant thing to think about while peeling yams. She tapped.
(2) The page looked like any other: a blue van, a smiling rider, a row of boxes. It asked for her name, the number of her mother's bank card and, at last, for "the six figures we have just sent, to prove that you are not a thief". The code had arrived on her mother's phone. Zainab's thumb was already over the first box when her grandmother looked up from the beans.
(3) "And if a stranger stood at our gate," said the old woman, "and asked for the key, to prove that you are no thief, would you fetch it?" The thumb stopped.
(4) Zainab closed the page and told her mother, who called the bank. The card was blocked the same night, and nothing was lost. But Zainab lay awake for a long time. The people behind the blue van had not broken a single lock. They had only written three sentences: one to please her, one to hurry her and one to make her obey. A thief who climbs over a wall must be strong, she thought. This one needs only that I am in a hurry.

Step 3: The story in four steps. Pairs write one sentence for each paragraph and mark the turning point (the grandmother's question). Compare with the class.
End of the first period.

Step 4: Reading between the lines. Work out two answers together and show the form: answer first, then evidence.
Why did Zainab tap, although she had ordered nothing? She hoped for a present; the passage mentions her generous uncle.
What does the grandmother compare with the code? The key of the house. Whoever has it needs no force.
Then ask what "had not broken a single lock" means: they used words, not violence.

Step 5: The anatomy of a trick. Draw Figure 1. Students match the three sentences of the message with please, hurry and obey. Then they test a new one: "Congratulations! You have won a phone. Only ten are left. Send your code." (please; hurry; obey)

Step 6: Rules. Groups write five rules in the imperative. Compare: 1. Never give a code or a password to anybody. 2. Do not tap links in messages you did not expect. 3. If you are told to hurry, wait. 4. Ask the office or the bank by a number you already know. 5. Tell an adult at once if something has gone wrong; you will not be blamed.

Board summary:
"The Parcel That Never Came"
1. Zainab receives a message and taps.
2. A page asks for card number and code.
3. Grandmother compares the code with the key of the house.
4. The card is blocked; Zainab understands the trick.
A false message (Figure 1): pleases, hurries, orders.
Answers: first the answer, then the evidence.
Inference: She hoped for a present, for her uncle was generous.
Rules: Never give a code or password. Do not tap unexpected links. If hurried, wait. Ask by a known number. Tell an adult at once.
""","""
1. What was Zainab doing when the message came?
2. Name two things for which the page asked.
3. Why did the page speak of a thief, although nobody had accused Zainab?
4. Which sentence of the message was meant to hurry her?
5. What do we learn about Zainab from the words "lay awake for a long time"?
6. Give another word or expression for (a) held (b) generous (c) fetch, as they are used in the passage.
7. Does the last thought of Zainab show that she blames only the senders? Explain.
Answers:
1. She was peeling yams.
2. Any two: her name, the number of her mother's bank card, the six figures of the code
3. To make her afraid and willing to prove her honesty, so that she would give the code without thinking
4. "Pay 1,500 naira today or it will be returned."
5. She was frightened and thought hard about what had nearly happened.
6. (a) kept (b) ready to give much (c) bring
7. No. She knows that they are thieves, but she has also seen that her own hurry helped them.
""","""
Read three short messages: "The meeting begins at four." "Your account closes in ten minutes, send your code!" "Grandma asks when you come." Students stand up when they smell a trick and name it. Remind them that whoever has been cheated is not to blame and should speak at once.
""","""
1. In two sentences, one for each, state how the senders tried to win Zainab's obedience in the message and on the page.
2. Continue the story: Zainab warns her class. Write her words, about 100 of them.
3. Write a notice for the school board, "Five Rules against False Messages", in formal language.
4. Explain from the passage: (a) in a hurry (b) blocked (c) prove.
Answers:
1. For example: The message promised something pleasant and threatened to take it away. The page looked honest and frightened her with the word thief.
4. (a) with no time to think (b) shut so that it cannot be used (c) show that something is true
""",care="Some students may have been cheated or threatened online. Ask for no personal stories in class, blame nobody, and say whom a student can speak to alone. Use no real messages, numbers or codes as examples.")

N(2,6,['Digital Communication (email)','Digital Communication (social media)'],'Writing for Communication','Digital communication: the email and the public post, written on paper',80,"""
1. name the parts of an email and their use.
2. write a polite email with a clear subject line.
3. tell a private message from a public post.
4. write a post that is short, true and useful.
5. answer a rude comment without rudeness.
""","""Chalkboard with Figure 1 and Figure 2, sheets of paper cut to the size of a phone, pens; no phone or internet is needed. This is a double period.""","""Students know formal and informal registers, the words of social media and the tricks of false messages.""","""
Read the whole text of an email: "hi. pls send it. thx." Ask, "You are the librarian and have forty emails this morning. Who writes? What does he want? What do you do?" It goes to the bottom of the pile. A second one says, "Subject: Request for three past question papers in Biology." Ask which writer gets an answer today.
""","""
Step 1: Two kinds of reader. An email goes to people whom I name; it can be kept, copied and passed on. A post goes to everybody in a group or to the whole world, and I do not know who reads it. So we ask before writing: Who will read this, and who may read it later?

Step 2: The parts of an email. Draw Figure 1.
To: the address of the receiver, for example library@unitycollege.example (read: library at unity college dot example)
Cc: others who get a copy and are seen by all; Bcc: copies that the others cannot see
Subject: the point in three to seven words
Attachment: a file that is sent with it
Greeting, message, close, full name. No postal address and no date: the machine adds the date.
One wrong letter or dot in the address, and it does not arrive.

Step 3: Style. To a friend an email may be free. To a school, an office or a teacher it is formal: Dear Mrs Lawal, ... Yours sincerely, or Kind regards, then name and class. Short paragraphs, one matter in each. No CAPITALS for whole sentences, they look like shouting. Improve together:
"Subject: hello / Good day sir i want the form pls"
becomes "Subject: Request for the science club form / Dear Mr Eze, I am in SS 1 B and would like to join the science club. Could you please send me the form? Yours sincerely, Tola Bassey"
Students write an email on a sheet: to the organiser of a quiz, to ask for the date, the place and the rules. Neighbours answer it.
End of the first period.

Step 4: The public post. Draw Figure 2. A good post has a first line that says who and what, the facts (day, time, place), one thing to do, and nothing that is private. Compare a bad one: "guyssss u wont believe what happened to Kemi in class today". It hurts a person, tells nothing and stays for years.
Four tests before posting: Is it true? Is it useful or kind? Have the people in the picture agreed? Does it give away an address, a phone number or where I am now?

Step 5: Write on paper. Topics: the school farm sells vegetables on Saturday; a lost pair of glasses; the drama club looks for actors. Not more than 60 words, no real phone numbers. Hang the sheets on the wall. Students walk round and write a comment of one sentence under two of them: thanks, a question or a suggestion.

Step 6: When comments hurt. Read: "Your drama club is a joke, nobody can act." Collect answers. A wise writer waits, stays polite and answers the matter, not the person: "Thank you for coming. What should we improve?" Insults and threats get no answer: keep them as proof, block, tell an adult.

Board summary:
Email (Figure 1): To, Cc, Bcc, Subject, attachment, greeting, message, close, name
Subject: three to seven words that say the point
Formal: Dear Mrs Lawal, ... Yours sincerely, full name and class
Short paragraphs; no shouting in capitals; check the address.
Post (Figure 2): who and what, facts, one thing to do, nothing private
Four tests: true? useful or kind? permission? nothing private?
A post can be copied and stays for years.
Comments: polite, about the matter, not the person.
Insults: do not answer; keep proof, block, tell an adult.
""","""
1. What is the subject line for?
2. What is the difference between Cc and Bcc?
3. Write a subject line for an email in which you ask to borrow the school's football.
4. Name two differences between an email and a formal letter on paper.
5. Which of the four tests does this post fail? "Our class trip starts at 6 tomorrow, nobody will be at home, my address is ..."
6. Answer politely: "Your vegetables were not fresh last week."
Answers:
1. It tells the reader at once what the email is about.
2. Cc copies are seen by all receivers; Bcc copies are hidden from the others.
3. For example: Request to borrow a football on Friday
4. For example: an email has a subject line and no postal addresses; the machine adds the date; there is no signature by hand.
5. It gives private things away: the address and the fact that nobody is at home.
6. For example: We are sorry about that. This week we shall cut them on Saturday morning.
""","""
"Shouting distance": say a sentence; students point to their own chest for "only for one person" and to the window for "for everybody": a birthday wish for the class; my exam result; the date of the sports day; my sister's illness. Discuss one case on which the class does not agree.
""","""
1. Write an email to your class teacher. You were absent for two days; ask for the work you have missed. Give a subject line.
2. Write a post of not more than 50 words that asks people not to throw refuse into the gutter.
3. Rewrite politely and with a subject: "i ordered 2 books u sent 1 what kind of shop is dis".
4. Ask an adult for two rules that he or she follows in writing messages at work.
Answers:
3. For example: Subject: One book missing from my order / Dear Sir or Madam, I ordered two books on Monday, but only one has arrived. Could you please send the second one? Yours faithfully, (full name)
""")

N(2,7,['Affixation'],'Word Building','Affixation: prefixes and suffixes, and what they do to a word',40,"""
1. define affix, prefix, suffix and base.
2. take a word apart and give the meaning of its parts.
3. form new words with common prefixes and suffixes.
4. name the part of speech of a new word.
""","""Chalkboard with Figure 1, word strips that can be cut, exercise books.""","""Students know the parts of speech and have met prefixes and suffixes in the junior classes.""","""
Write "honour" in the middle of the board. Say, "This word wants a family. Add something before it or after it." In two minutes the class finds dishonour, honourable, honourably, dishonourable, honoured. Count them. Ask how many of these words they had to learn one by one.
""","""
Step 1: The parts. The base is the word that carries the main meaning. An affix is a small piece that is fixed to it and cannot stand alone: a prefix before the base, a suffix after it. Draw Figure 1 and read the rows: dis + honour + able.
Rule of thumb: a prefix changes the meaning, a suffix changes the part of speech.

Step 2: Prefixes. Students give a second example for each.
not, the opposite: untidy, dishonest, inactive, immature, irresponsible, illiterate, non-stop
again: re-: rewrite, reopen
before: fore-: foresee, forearm
self: auto-: autobiography
two: bi-: bilingual (with two languages)
together: co-: co-author
wrongly: mis-: misjudge
In- changes its last letter: immature, irresponsible, illiterate.
The hyphen stands above all after non- and ex- and before a capital letter: non-stop, ex-pupil, non-African.

Step 3: Suffixes. Say the base, students answer with the new word and its part of speech.
persons: singer, sailor, guitarist, electrician
nouns: friendship, childhood, sadness, movement
adjectives: rainy, careful, careless, musical, foolish
verbs: shorten, modernise, beautify
adverbs: quickly, angrily
Compare careful and careless. Ask, "Is unhelpful the same as helpless?" No: the first gives no help, the second cannot help himself.

Step 4: Several pieces. We build from the inside to the outside: help, helpful, unhelpful, unhelpfully. Pairs take apart: unfriendliness, disagreement, irreplaceable. (un-friend-li-ness; dis-agree-ment; ir-re-place-able)
Beware: not every beginning is a prefix. In uncle, region and mister nothing can be taken away; the rest is no base with that meaning.

Step 5: Use. Students complete with a form of the word in brackets: (a) "The (electric) repaired the lamp." (b) "It was (possible) to cross the flooded road." (c) "She treats everybody with (kind)." (electrician; impossible; kindness) Then each writes a sentence with two words of the honour family.

Board summary:
Base: carries the main meaning. Affix: prefix (before) or suffix (after).
dis + honour + able = dishonourable (Figure 1)
A prefix changes the meaning, a suffix the part of speech.
not: un-, dis-, in-, im-, ir-, il-, non-
re- again, fore- before, auto- self, bi- two, co- together, mis- wrongly
persons: -er, -or, -ist, -ian; nouns: -ship, -hood, -ness, -ment
adjectives: -y, -ful, -less, -al, -ish; verbs: -en, -ise, -ify; adverbs: -ly
Build from inside: help, helpful, unhelpful, unhelpfully.
No prefix: uncle, region.
""","""
1. What is an affix?
2. Take apart: misjudgement.
3. Give the opposite with a prefix: mature, honest, literate, tidy.
4. Form a noun from (a) friend (b) sad (c) move.
5. Name the part of speech: shorten, foolish, angrily.
6. In which word is re- a prefix: (a) reach (b) rebuild (c) red?
7. Explain the difference: a careless nurse, a careful nurse.
Answers:
1. A small piece that is fixed before or after a base and cannot stand alone
2. mis + judge + ment
3. immature, dishonest, illiterate, untidy
4. (a) friendship (b) sadness (c) movement
5. verb, adjective, adverb
6. (b)
7. The first takes no care and is dangerous; the second takes much care.
""","""
Cut a strip with "unfriendliness" into its pieces and let students put it together again, one piece at a time, naming the word and its part of speech at every step: friend, friendly, friendliness, unfriendliness.
""","""
1. Build at least five words from each base: play, use, care.
2. Explain with the help of the prefix: bilingual, foresee, reconsider, misbehave, autobiography.
3. Complete with a form of the word in brackets: (a) His (child) was happy. (b) We need to (wide) the path. (c) That was a (danger) joke.
4. Find five words with a prefix in a textbook of another subject and write what each prefix means.
Answers:
1. For example: player, playful, replay, playground (a compound), playfully; useful, useless, user, reuse, misuse; careful, careless, carefully, uncaring, carelessness
2. with two languages; see before it happens; think about again; behave badly; the story of one's own life
3. (a) childhood (b) widen (c) dangerous
""")
K('2-06',2,8,'Phrasal Verbs')

N(2,9,['Formal Letter Writing'],'Letter Writing','The formal letter: requests and applications',80,"""
1. say when a formal letter is needed.
2. set out a formal letter with its seven parts.
3. plan the body of a request and of an application.
4. write in a polite, exact and formal tone.
5. write a formal letter of about 450 words and check it.
""","""Chalkboard with Figure 1, sheets of paper, a ruler. This is a double period.""","""Students can write informal and semi-formal letters and know the marks of formal language.""","""
Hold up two envelopes. "In this one a girl asks her aunt for a bag. In that one she asks a company for work in the holidays. She is the same girl. What must change?" Collect: the greeting, the words, the ending. Then ask what the company wants to know that the aunt knows already: who she is, where she lives, what she can do.
""","""
Step 1: When and to whom? We write a formal letter to an office or to a person because of his or her office: a principal, a manager, a chairman, an editor. It asks, applies, informs or complains. The reader is busy and does not know us. So the letter is short, exact and polite.

Step 2: The seven parts. Draw Figure 1 and number them.
1. writer's address, top right; 2. date, below it
3. office and address of the receiver, on the left, a little lower
4. salutation: Dear Sir, or Dear Madam,
5. heading: the matter in a few words, in capitals or underlined
6. body in paragraphs
7. Yours faithfully, signature, full name in clear letters
Compare with the informal letter of last term: which parts are new? (3, 5 and the signature with full name.) With a name in the salutation, Dear Mrs Okon, the letter ends with Yours sincerely.

Step 3: The body of an application. Work out a plan for this notice: "The town library needs two holiday assistants from 1st August. Apply to the Librarian."
Paragraph 1: what I apply for and where I saw the notice
Paragraph 2: who I am: age, school, class
Paragraph 3: why I am the right person: one ability, one proof
Paragraph 4: when I can come; polite close
Model of paragraph 3: "For two terms I have been a library prefect. I arrange the returned books every Friday, and I have repaired more than forty torn covers. I am used to being quiet, punctual and exact."
Ask, "Which words prove something?" (two terms, every Friday, forty covers) "I am very hardworking" alone proves nothing.
End of the first period.

Step 4: The body of a request. A request answers four questions before the reader asks them: Who are you? What exactly do you want? When and for how long? What will you do in return? Example, to a factory: thirty-two students of SS 1, a visit of two hours, any Thursday in March, two teachers with them; we shall wear closed shoes and follow the rules.

Step 5: Formal sentences. Turn round together:
"I want the job." I wish to apply for the post of ...
"Can we come?" We should be grateful for permission to visit ...
"I'm good with kids." I have experience in looking after children.
"Reply quickly." I look forward to your reply.
No contractions, no slang, no greetings to the family, no begging.

Step 6: Write. Task (a): the library notice. Task (b): as secretary of the Geography Club, ask the manager of a water works for a visit. Five minutes for the plan, thirty for writing; the rest of the 450 words follows at home. Partners check the seven parts and tick every fact that proves something.

Board summary:
Formal letter: to an office; short, exact, polite.
Seven parts (Figure 1): 1. writer's address, right 2. date 3. receiver's office and address, left 4. Dear Sir, or Dear Madam, 5. heading 6. body 7. Yours faithfully, signature, full name
Dear Mrs Okon, ends with Yours sincerely.
Application: post and notice; who I am; ability with proof; when I can come; close
Request: who, what exactly, when and how long, what we do in return
I wish to apply for ...; We should be grateful for ...; I look forward to your reply.
No contractions, no slang, no family greetings.
Prove it with facts: two terms, every Friday, forty covers.
""","""
1. Name three parts of a formal letter that an informal letter does not have.
2. Which close goes with "Dear Sir," and which with "Dear Mr Obi,"?
3. Write a heading for a letter in which a club asks for the use of the school hall.
4. Make it formal: "I'd love to work for you guys."
5. Which sentence is a better proof, and why? (a) I am a reliable person. (b) I have fed the school's rabbits every morning for a year.
6. Correct: "Dear sir, ... Yours Faithfully"
Answers:
1. The receiver's office and address, the heading, and the signature with the full name
2. Yours faithfully; Yours sincerely
3. For example: REQUEST FOR THE USE OF THE SCHOOL HALL ON 12TH MAY
4. For example: I wish to apply for a post in your company.
5. (b); it gives a fact that shows reliability.
6. Dear Sir, ... Yours faithfully,
""","""
Read the first sentences of five letters. After each one the class says whether the reader already knows what the writer wants. If not, it is moved, shortened or thrown out. Repeat: point first, proof next, thanks last.
""","""
1. Write a fair copy of your letter with the correct layout.
2. Write a formal letter to the principal of your school. Ask for permission to start a chess or gardening club. Give reasons and say who will be responsible.
3. Correct five mistakes: "Dear Mr Bello, How is your family? I'm writing cos I need a job. Yours faithfully, Chioma"
Answers:
3. No question about the family; I am instead of I'm; because instead of cos; the exact post is missing; a name in the salutation goes with Yours sincerely; heading and full name are missing (any five)
""")

AD('3-04',2,10,['Register: Entrepreneurship','Capital Market'],'Vocabulary Development','Words of business: entrepreneurship and the capital market',80,"""
1. explain and use twelve words of entrepreneurship.
2. calculate revenue and profit in a simple example.
3. use the basic words of the capital market.
4. calculate a gain, a loss and a dividend.
5. tell apart share and bond, revenue and profit, invest and speculate.
""","""Chalkboard, Figure 1 and Figure 2, exercise books. This is a double period.""","""Students know the words of the bank and prices from everyday life.""","""
Tell this story: "Ebiere sees that the students of an evening school are hungry at six o'clock and that nobody sells food there. Her brother sees the same and says, 'Poor students.' Ebiere says, 'Forty plates of beans.'" Ask what the difference between the two is. He saw a problem; she saw an opportunity. For what she does next, English has a long French word.
""","""
Step 1: Words of the entrepreneur. An entrepreneur is a person who sees an opportunity, starts a business and carries the risk. Say it in parts: on-tre-pre-NEUR. Draw Figure 1 and follow Ebiere.
opportunity: a good chance to do something; enterprise: a business, and also the courage to begin
market survey: asking what people want and what they would pay
start-up capital: the money with which one begins; budget: the plan of income and spending
demand: how much people want to buy; supply: how much is offered
competitor: another seller of the same thing; customer
innovation: a new idea or a better way; risk: the danger of losing

Step 2: Does it pay? Costs are what she spends, revenue is all the money that comes in, profit is what is left.
Food ₦14,000, gas ₦2,000, transport ₦1,000: costs ₦17,000
40 plates at ₦600: revenue 40 × 600 = ₦24,000
Profit: 24,000 - 17,000 = ₦7,000
If she sells only 20 plates, the revenue is ₦12,000 and she makes a loss of ₦5,000. To break even is to have neither profit nor loss.

Step 3: Speak like an entrepreneur. Pairs present an idea for the school in four sentences with the words opportunity, customers, start-up capital and risk.
End of the first period.

Step 4: Words of the capital market. A large company needs more money than one family has. In the capital market companies and governments raise money for a long time.
share: one of the equal parts of a company's capital; shareholder: who owns shares
bond: a loan to a government or company that pays interest; debenture: such a loan to a company
stock exchange: the market where shares and bonds are bought and sold; the Nigerian Exchange has its main office in Lagos
stockbroker: a licensed person who buys and sells for others
to go public: to offer shares to everybody for the first time; listed company: one whose shares are traded there
dividend: the part of the profit that is paid on each share
portfolio: all the investments of one person
bull market: prices rise; bear market: prices fall
to invest: to put money in for a long time; to speculate: to buy quickly in the hope of a quick gain

Step 5: Follow the money. Draw Figure 2. Then calculate an invented case. Amina buys 500 shares at 12 naira each.
500 × 12 = 6,000 naira
The company pays a dividend of 80 kobo on each share: 500 × 0.80 = 400 naira.
After a year a share costs 15 naira. Gain if she sells: 500 × (15 - 12) = 1,500 naira. If the price falls to 9 naira, she loses 500 × 3 = 1,500 naira. (Fees are left out.) Nobody can promise a gain. Whoever promises to double your money in a month is a cheat.

Step 6: Words in use. Fill in: "When the cement company ___ public, my aunt bought two hundred ___ through a ___. The first ___ paid for my school books. When prices fell, she did not sell in fear." (went, shares, stockbroker, dividend)

Board summary:
Entrepreneur: sees an opportunity, starts a business, carries the risk (Figure 1).
market survey, start-up capital, budget, demand, supply, competitor, innovation, risk
Costs 17,000; revenue 40 × 600 = 24,000; profit 7,000 naira. Break even: no profit, no loss.
Capital market: raises money for a long time (Figure 2).
share: part of a company; bond, debenture: loan with interest; dividend: share of the profit
shareholder, stockbroker, listed company, portfolio
bull market: prices rise; bear market: prices fall.
500 shares at 12 naira = 6,000 naira; dividend 80 kobo each = 400 naira.
Prices can rise and fall.
""","""
1. What does an entrepreneur do?
2. What is the difference between revenue and profit?
3. Tari spends ₦9,000 on groundnuts and packets and sells 60 packets at ₦200. Find the revenue and the profit.
4. What is the difference between a share and a bond?
5. Musa buys 200 shares at 25 naira and sells them at 31 naira. What is his gain without fees?
6. Explain "a bear market" and "to break even".
7. Fill in: Before she opened her shop, she made a market ___ to learn what people wanted.
Answers:
1. He or she sees an opportunity, starts a business and carries the risk.
2. Revenue is all the money that comes in; profit is what is left after the costs.
3. Revenue 60 × 200 = ₦12,000; profit ₦3,000
4. A share makes the buyer part-owner of the company; a bond is a loan that earns interest.
5. 200 × 6 = 1,200 naira
6. A time in which prices of shares fall; to have neither profit nor loss
7. survey
""","""
"Sell it or tell it": a student draws a word from the lesson and either uses it in a sentence that sells an idea or explains it in one sentence. The class says which of the two was done.
""","""
1. Interview somebody who runs a small business. Ask about capital, competitors and risk, and write eight sentences. Do not ask for private figures.
2. A company pays a dividend of 45 kobo on each share. How much does a shareholder with 1,200 shares receive?
3. Write the noun: to invest, to compete, to demand, to supply, to innovate, to own.
4. Write a paragraph of 100 words: "A business I could start with little money". Use eight words from the lesson.
Answers:
2. 1,200 × 0.45 = 540 naira
3. investment, competition (competitor), demand, supply, innovation, owner (ownership)
""")
assert 14000+2000+1000==17000 and 40*600-17000==7000 and 20*600-17000==-5000 and 60*200-9000==3000 and 500*12==6000 and 200*6==1200 and round(1200*.45)==540
K('3-02',2,11,'Comprehension: mood, tone and purpose of the writer')
