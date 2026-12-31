import sys;sys.path.insert(0,'/work/ln')
from y25 import Year
from fig import *
Y=Year('j1-english');K='j1-english-'
OC='Oral Comprehension';CV='Conversation on Various Issues';SS='Speech Sounds';FL='Reading short passages with fluency';RM='Reading passages for meaning'
LQ='Literal, inferential and critical questions';RS='Reading for Summary';NV='Nouns, Verbs and Adjectives';AC='Adverbs, Conjunctions, Prepositions and Interjections'
SV='Subject-Verb Agreement';PS='Prefixes, Suffixes and Compounds';LE='Informal and Formal Letters';CW='Creative Writing';IL='Introduction to Literature';FO='Folktales';ML='Myths and Legends';PF='Prose Fiction'
Y.official([OC,CV,SS,FL,RM,LQ,RS,NV,AC,SV,PS,LE,CW,IL,FO,ML,PF])
# ---- term 1
for w,o,c in((1,'1-01',NV),(2,'1-02',SS),(3,'1-03',RM),(4,'1-04',IL),(5,'1-05',NV),(6,'1-06',SS),(7,'1-07',FO),(8,'1-08',NV)):Y.keep(K+o,1,w,[c])
Y.keep(K+'1-09',1,9,[RM,LQ]);Y.keep(K+'1-10',1,11,[CW])
Y.new(1,10,[FL],{'topic':'Reading Short Passages with Fluency','subtopic':'Right words, right speed and a living voice','minutes':40,
'objectives':"""By the end of the lesson, students should be able to:
1. name the three parts of fluent reading
2. divide a sentence into groups of words and pause at the right places
3. read a short passage aloud with few mistakes and with expression
4. calculate the number of correct words a reader reads in one minute""",
'materials':'The passage of 100 words below on the board or on a cardboard sheet, a watch or clock with a second hand, Figure 1 on the board.',
'previous_knowledge':'Students can find the main idea and exact facts in a passage and can pronounce the vowels and most consonants.',
'introduction':"""Read this sentence twice. The first time read like a machine, with the same force on every word and a stop after each: "Help. My. Brother. Is. In. The. Well." The second time read as a frightened person would. Ask, "Which reader made you want to run for a rope? The words were the same. What was different?" Collect the answers: speed, pauses, feeling.""",
'presentation':"""Step 1: What fluency is. A fluent reader reads as if he or she were talking to us. Three things work together:
Accuracy: the words are read correctly; none is guessed, left out or added.
Speed: not a race and not a crawl, but the pace of good talk.
Expression: the voice rises, falls, pauses and shows feeling. The teacher's word for this is prosody.
Ask, "If a student reads very fast but nobody understands, is that fluent?" (No.)

Step 2: Read in groups of words. Words that belong together are read in one breath. Draw Figure 1. One stroke is a short pause, two strokes a full stop. Read it with the class, moving a ruler from group to group. Then read it wrongly: "The boat with / the red sail came / slowly to the." Ask what makes it hard to follow. (The pauses cut the groups.)

Step 3: Listen to the punctuation. Comma: a short pause. Full stop: the voice falls and rests. Question mark after a yes/no question: the voice rises. Exclamation mark: strong feeling. Quotation marks: become the person who speaks.

Step 4: The model. Read the passage aloud. Students follow with their eyes and mark the pauses.
"Every evening Nneka closed the shop with her grandfather. That night the lamp went out, and something moved behind the sacks of rice. 'Who is there?' whispered Grandfather. Nobody answered. Nneka took the broom in both hands. Her heart was beating like a drum. Slowly, very slowly, she pulled the first sack aside. Two green eyes shone in the dark. 'Meow,' said a small voice. Grandfather laughed until he had to sit down. 'So this is our thief!' he said. 'Give her some fish, my daughter. From today she will guard the rice.' And every night since then, she has."
Ask, "Where did I slow down? Where did my voice become soft? Why?"

Step 5: Read three times in pairs. First for the words: the partner notes words that were wrong. Second for the pauses. Third for the feeling. Words such as whispered, guard and thief are practised alone before the next reading.

Step 6: One-minute test. The passage has 100 words. One student reads while the partner counts mistakes and you call the seconds. Correct words in a minute = words read correctly ÷ seconds × 60. Bashir read all 100 words in 60 seconds with 4 mistakes: 96 ÷ 60 × 60 = 96. Efe needed 50 seconds and made 10 mistakes: 90 ÷ 50 × 60 = 108. Efe is faster, but ask, "Who read with more care?" (Bashir.) Each student writes the result with the date and competes only with himself or herself. Never let the class laugh at a slow reader.

Board summary:
Fluent reading sounds like good talk. It has three parts:
1. Accuracy: read the right words.
2. Speed: neither a race nor a crawl.
3. Expression (prosody): pauses, tune and feeling.
Read in groups of words that belong together (Figure 1).
Comma: short pause. Full stop: the voice falls and rests. Yes/no question: the voice rises. Exclamation mark: strong feeling.
Practise by reading the same passage three times: for the words, for the pauses, for the feeling.
Correct words in a minute = words read correctly ÷ seconds × 60""",
'evaluation':"""1. Name the three parts of fluent reading.
2. What should the voice do at a comma and at a full stop?
3. Copy and mark the groups: "After the heavy rain the children ran to the river."
4. Why should the reader whisper the words "Who is there?" in the passage?
5. Ladi read 80 words correctly in 60 seconds. Musa read 90 words correctly in 75 seconds. Who read more correct words in a minute?
6. Read the first five sentences of the passage aloud with the right pauses and feeling.
Answers:
1. Accuracy, speed and expression.
2. At a comma it pauses for a short time; at a full stop it falls and rests.
3. Example: After the heavy rain / the children / ran to the river.
4. The passage says that Grandfather whispered; he is afraid.
5. Ladi: 80 ÷ 60 × 60 = 80. Musa: 90 ÷ 75 × 60 = 72. Ladi read more.
6. Listen for a short pause at each comma, a rise on the question and a soft, careful voice.""",
'conclusion':'Let two pairs perform the passage, one student as the storyteller and one as Grandfather. The class names one thing that was good and one thing to practise. Tell the students that ten minutes of reading aloud every day will help them more than one hour once a month.',
'assignment':"""1. Read the passage, or a page you like, aloud at home three times. Ask somebody to listen and to tell you one thing that became better.
2. Copy these and mark the groups with strokes: (a) "The women of our street cook for the old people every Friday." (b) "When the bell rang, the tired players sat down under the trees."
3. Hauwa read 120 words in 90 seconds and made 6 mistakes. How many correct words did she read in a minute?
Answers:
2. Examples: (a) The women of our street / cook for the old people / every Friday. (b) When the bell rang, / the tired players / sat down / under the trees.
3. 114 ÷ 90 × 60 = 76"""})
# ---- term 2
Y.new(2,1,[SV],{'topic':'Subject and Verb Agreement','subtopic':'Finding the true subject and choosing the right verb','minutes':40,
'objectives':"""By the end of the lesson, students should be able to:
1. state the basic rule of agreement
2. find the true subject when other words stand between it and the verb
3. use the right verb after each, everybody and nobody, and after two subjects
4. correct errors of agreement in a paragraph""",
'materials':'Chalkboard, Figure 1, eight cards with subjects (My brother, The twins, Everybody, A bunch of keys, The news, Bread and tea, Neither Ali nor his sisters, Mathematics).',
'previous_knowledge':'Students know main and auxiliary verbs and have used verbs with and without -s in the simple present.',
'introduction':"""Write on the board: "The students in this class is clever." Do not say anything. If somebody protests, ask, "What is wrong? But class is one, so why not is?" Let them argue for a minute. Then ask, "Who is clever, the class or the students?" Point out that the verb must listen to one word only, and that today they will learn to find it.""",
'presentation':"""Step 1: The basic rule. The verb agrees with its subject in number. In the simple present the verb for one person or thing takes -s, the verb for many does not. Say it as a pair: the noun has the s or the verb has it, not both.
"The hen lays eggs." "The hens lay eggs."
Be: I am; he, she, it is; we, you, they are. In the past: was for one, were for many (and always "you were").
Have: he, she, it has; all others have. Do: he, she, it does; all others do.
"I" and "you" take the verb without -s: "I like soup. You like soup."

Step 2: Find the true subject. Draw Figure 1. Groups of words that begin with of, in, on, with or near often stand between the subject and the verb. Put them in brackets and read the sentence without them.
"The leader (of the dancers) wears a red cap."
"The windows (of the old house) are broken."
"My aunt, (together with her children), is coming."
Ask each time, "Who or what?"

Step 3: Words that mean one. Each, every, everyone, everybody, somebody, nobody and nothing take the verb for one: "Everybody knows the song." "Each of the drivers has a licence." Uncountable nouns do the same: "The furniture is new." So do some nouns that end in -s: "The news is good." "Mathematics is my best subject." But scissors, trousers and glasses take the verb for many: "My trousers are torn."

Step 4: Two subjects.
Joined by and: usually many. "Sule and Ene sell oranges."
One thing made of two: one. "Bread and tea is my breakfast."
Joined by or, either...or, neither...nor: look at the nearer subject. "Neither the teacher nor the students are late." "Neither the students nor the teacher is late."

Step 5: Card game. A student draws a card, reads the subject and points to a classmate, who completes the sentence in the simple present. The class shows one finger for a verb for one, two fingers for a verb for many. (My brother: one. The twins: many. Everybody, A bunch of keys, The news, Bread and tea, Mathematics: one. Neither Ali nor his sisters: many.)

Step 6: Be the editor. In pairs, students correct this paragraph:
"My uncle keep goats. Every morning he and my cousin opens the pen. One of the goats are very clever. She push the door with her horns. Nobody know how she learnt it."
(keeps; open; is; pushes; knows)

Board summary:
The verb agrees with its subject.
One: The hen lays eggs. Many: The hens lay eggs.
Find the true subject: put the words between it and the verb in brackets. The leader (of the dancers) wears a cap.
Verb for one: each, every, everybody, somebody, nobody; furniture, news, Mathematics.
Verb for many: scissors, trousers, glasses.
A and B: many. Sule and Ene sell oranges.
One thing made of two: one. Bread and tea is my breakfast.
Or, neither...nor: agree with the nearer subject. Neither the students nor the teacher is late.""",
'evaluation':"""1. State the basic rule of agreement.
2. Write the true subject only: "The colour of the walls is blue."
3. Choose the right verb: "Each of the boys (carry, carries) a chair."
4. Choose the right verb: "The boys and their coach (is, are) in the bus."
5. Choose the right verb: "Neither the cook nor the waiters (has, have) eaten."
6. Correct: "The trousers on the line is dry."
7. Correct: "She don't like pepper."
Answers:
1. The verb must agree with its subject in number.
2. colour (or: the colour)
3. carries
4. are
5. have
6. The trousers on the line are dry.
7. She does not (doesn't) like pepper.""",
'conclusion':'Return to the first sentence on the board. One student puts "in this class" in brackets, another corrects the verb: "The students in this class are clever." Let the class say the advice together: first find the subject, then choose the verb.',
'assignment':"""1. Choose the right verb: (a) The keys of the car (is, are) lost. (b) Nobody (want, wants) the last seat. (c) My scissors (is, are) blunt. (d) Amina or her sisters (cook, cooks) on Sunday. (e) The advice of our parents (help, helps) us.
2. Write six sentences in the simple present with these subjects: everybody, the players of our team, the news, rice and beans, my friend and I, one of the lorries.
3. Rewrite with "My sister" in place of "My sisters": "My sisters go to the farm early. They have a wheelbarrow and they carry cassava home. They do not complain."
Answers:
1. (a) are (b) wants (c) are (d) cook (e) helps
2. Check: everybody, the news, one of the lorries: verb for one; the players, my friend and I: verb for many; rice and beans: one if it is one dish, many if two foods are meant.
3. My sister goes to the farm early. She has a wheelbarrow and she carries cassava home. She does not complain."""})
for w,o,c in((2,'2-01',AC),(3,'2-02',RM),(4,'2-03',ML),(5,'2-04',SS),(6,'2-05',CW),(10,'2-07',OC)):Y.keep(K+o,2,w,[c])
Y.adapt(K+'2-06',2,7,[AC],{'topic':'Conjunctions, Prepositions and Interjections','subtopic':'Joining words, words that show relationship and words of sudden feeling',
'objectives':"""By the end of the lesson, students should be able to:
1. define a conjunction, a preposition and an interjection
2. join sentences with suitable conjunctions
3. use prepositions of place, time and movement correctly
4. use interjections with the right punctuation""",
'presentation':[('Correlative conjunctions work in pairs: either...or, neither...nor, both...and, not only...but also. "Neither Ada nor Tayo was late."','Correlative conjunctions work in pairs: either...or, neither...nor, both...and. "Neither Ada nor Tayo was late."'),
('Step 5: Common mistakes. Correct these with the class. "She entered into the room" becomes "She entered the room." "We discussed about the match" becomes "We discussed the match." "He is good in Mathematics" becomes "He is good at Mathematics." "I am going to home" becomes "I am going home." "Congratulations for your success" becomes "Congratulations on your success."',
'''Common mistakes: "She entered into the room" becomes "She entered the room." "We discussed about the match" becomes "We discussed the match." "He is good in Mathematics" becomes "He is good at Mathematics."

Step 5: Interjections. Drop a book with a loud noise and collect what the class calls out. An interjection is a word or short sound that shows a sudden feeling. It stands outside the grammar of the sentence: take it away and the sentence is still complete.
Joy: Hurray! Surprise: Oh! Wow! Pain: Ouch! Sorrow: Alas! Relief: Phew! Calling: Hey!
Strong feeling: put an exclamation mark after it and begin the next word with a capital letter: "Ouch! That pot is hot." Mild feeling: use a comma: "Oh, I see." Our own languages have such words too, for example "Chai!" and "Ah-ah!". Interjections suit talk, stories and plays, not formal letters. Students say one of them with face and voice; the class names the feeling.'''),
('Place: in Calabar, on the wall, at the gate.\nSay: entered the room, discussed the match, good at Mathematics.','Place: in Calabar, on the wall, at the gate.\nAn interjection shows a sudden feeling: Hurray! Ouch! Wow! Alas!\nStrong: Ouch! That pot is hot. Mild: Oh, I see.')],
'evaluation':"""1. What is a conjunction?
2. Join with a conjunction: "I like tea. I do not like coffee."
3. Fill the gaps with in, on or at: "The meeting is ____ Tuesday ____ 4 o'clock."
4. Pick out the preposition: "The cat hid behind the drum."
5. Correct the sentence: "Although it rained, but we played the match."
6. What is an interjection? Give one that shows pain.
7. Punctuate: hurray we have won the cup
Answers:
1. A word that joins words, groups of words or sentences.
2. I like tea but I do not like coffee.
3. on, at
4. behind
5. Although it rained, we played the match. (Or: It rained but we played the match.)
6. A word or short sound that shows a sudden feeling: Ouch!
7. Hurray! We have won the cup. (Also accept an exclamation mark at the end.)""",
'conclusion':[('add conjunction and preposition, and let the class give one example of each.','add conjunction, preposition and interjection, and let the class give one example of each. Together with the pronoun, that makes all eight parts of speech.')],
'assignment':[('3. Write five sentences that tell where things are in your classroom. Underline each preposition.','3. Write five sentences that tell where things are in your classroom. Underline each preposition.\n4. Add a fitting interjection and punctuate: (a) ____ I have found my ring (b) ____ my finger is bleeding (c) ____ the exam is over'),
('(c) at (d) on','(c) at (d) on\n4. Examples: (a) Hurray! I have found my ring. (b) Ouch! My finger is bleeding. (c) Phew! The exam is over.')]})
Y.new(2,8,[CV],{'topic':'Conversation on Various Issues: Money and Safety','subtopic':'Taking turns, giving reasons and using the right register','minutes':40,
'objectives':"""By the end of the lesson, students should be able to:
1. state five rules of a good conversation
2. use polite phrases to begin, agree, disagree and end
3. explain register and give words that belong to the economy and to security
4. hold a conversation of ten turns on one of the two subjects""",
'materials':'Chalkboard, Figure 1, slips with the words market, price, profit, customer, savings, patrol, report, stranger, emergency, watchman.',
'previous_knowledge':'Students can use conjunctions such as because, although and so, and can form questions in everyday talk.',
'introduction':"""Ask two students to come out. Tell the first softly, "Talk about your new shoes and do not stop." Tell the second, "Talk about your sick goat and do not stop." Let both speak at the same time for half a minute. Ask the class, "Was that a conversation?" (No, two speeches.) "What was missing?" (Nobody listened, nobody asked, nobody waited.)""",
'presentation':"""Step 1: What a conversation is. A conversation is talk between two or more people who listen and answer one another. Build the rules with the class: greet; take turns; look at the speaker; ask questions; stay on the subject; disagree with the point, not with the person; end politely.

Step 2: Useful phrases. Draw Figure 1. Say each phrase; the class repeats it with a friendly voice.
Begin: "What do you think about ...?"
Agree: "You are right, because ..."
Disagree: "I see your point, but ..."
Ask for more: "What do you mean by that?"
End: "It was good to talk with you."

Step 3: Register. The special words that belong to one subject or place are its register. A doctor's words are not a trader's words. Hand out the slips; the holders stand on two sides.
The economy (how people earn, spend and save): market, price, profit, customer, savings. Add: buyer, income, cost, loan.
Security (how people are kept safe): patrol, report, stranger, emergency, watchman. Add: guard, alarm, police, witness.
Register also means the right style for the listener. To a friend: "Things are too dear these days, o!" To the Principal: "Prices have gone up, Sir."

Step 4: Read a model. Two students read it aloud.
"TERNA: Tomatoes cost twice as much as at harvest time. What do you think is the reason?
BINTA: Few farmers have tomatoes now, and the customers are many, so the price rises.
TERNA: I see your point, but some traders hide their goods and wait for a better price.
BINTA: That happens. What could families do?
TERNA: They could dry tomatoes when they are cheap. My aunt does it and makes a small profit.
BINTA: You are right, because dried tomatoes keep for months. I shall tell my mother."
Ask, "Which phrases from the board did they use? Which words belong to the economy? Who gave a reason? Who asked a question?"

Step 5: Talk in pairs. Half of the class takes "Why are prices high, and how can a family save?" The other half takes "How can we keep our street and our school safe?" Each pair makes at least ten turns and uses three phrases and four words of the register. Walk round and listen. On security, let students speak about rules and good habits: lock doors, tell an adult where you go, report a strange bag or a fight to a teacher, do not follow strangers. Nobody has to tell a private or painful story, and no group of people is to be blamed.

Step 6: Listen and praise. Two pairs talk before the class. Listeners note one good question, one good reason and one polite phrase.

Board summary:
Conversation: talk between people who listen and answer one another.
Rules: greet, take turns, look at the speaker, ask questions, stay on the subject, be polite, end well.
Phrases: What do you think about ...? You are right, because ... I see your point, but ... What do you mean by that?
Register: the special words of a subject, and the right style for the listener.
Economy: market, price, profit, customer, income, savings, loan.
Security: patrol, report, stranger, emergency, guard, alarm, witness.
A good speaker gives reasons and also asks.""",
'evaluation':"""1. What is a conversation?
2. State three rules of a good conversation.
3. Which phrase would you use to disagree politely?
4. What is meant by register?
5. Put these words under Economy or Security: loan, alarm, customer, witness, profit, patrol.
6. In the model, why are tomatoes dear, according to Binta?
7. Change this into a style that fits a talk with the Principal: "Hey, this place is not safe, o!"
Answers:
1. Talk between two or more people who listen and answer one another.
2. Any three: greet, take turns, look at the speaker, ask questions, stay on the subject, be polite, end well.
3. I see your point, but ...
4. The special words of a subject or place, and the style that fits the listener.
5. Economy: loan, customer, profit. Security: alarm, witness, patrol.
6. Few farmers have tomatoes, and many customers want them.
7. Example: Good morning, Sir. I am worried about safety in this place.""",
'conclusion':'Call the first two students out again. This time they talk about the shoes and the goat by turns and ask each other questions. Let the class count the questions. Say that a person who asks one good question is often remembered longer than a person who talks for an hour.',
'assignment':"""1. Write a conversation of ten lines between a buyer and a seller of yams. Use four words of the register of the economy and two polite phrases.
2. Write five safety rules for your street or compound. Begin each with a verb.
3. Write six words each for the register of (a) the hospital (b) football.
Answers:
3. Examples: (a) nurse, ward, patient, injection, drug, bandage (b) goal, pass, referee, penalty, kick, defender"""},
care='Read this first: some students or their families may have suffered robbery, kidnapping or hunger. Keep the talk to rules and good habits, force nobody to tell a story and let no tribe, religion or group be blamed. Speak alone with a student who seems troubled.')
Y.new(2,9,[LQ],{'topic':'Literal, Inferential and Critical Questions','subtopic':'On the lines, between the lines and beyond the lines','minutes':40,
'objectives':"""By the end of the lesson, students should be able to:
1. describe the three kinds of comprehension questions
2. tell of which kind a given question is
3. support an inference with words from the passage
4. answer a critical question with an opinion and a reason""",
'materials':'The passage below on the board or on a cardboard sheet, Figure 1.',
'previous_knowledge':'Students can find exact facts in a passage and answer in full sentences.',
'introduction':"""Walk in, put a wet umbrella (or a wet cloth) on a pile of old exercise books, wipe your face and say nothing. Ask three questions: "What did I put on the books?" "What is the weather like outside?" "Was it wise of me to put a wet thing on the books?" Point out that the eyes answered the first, the brain answered the second and their own judgement answered the third.""",
'presentation':"""Step 1: Three kinds of questions. Draw Figure 1.
Literal: the answer stands on the lines. We can point to it. "What was the name of the boy?"
Inferential: the answer stands between the lines. The writer gives clues and we work it out. "How did the boy feel?"
Critical: the answer lies beyond the lines. We judge with a reason. "Was the boy right?"

Step 2: Read the passage. Students read silently, then one reads aloud.
"Danladi counted the money for the third time. Six hundred naira was missing. He looked at the empty groundnut tray, then at the road to his mother's house, and his feet did not move.
All afternoon he had sold near the motor park. But at four o'clock the big boys had called him to watch their card game, and he had put the tray down behind him. He had stayed until the sun was red.
At last he walked home. His mother was blowing the fire. She looked at his face and put down the fan. 'Eat first,' she said. 'Then you will tell me everything.'"

Step 3: On the lines. "How much money was missing?" (Six hundred naira was missing.) "Where had he sold his groundnuts?" (He had sold them near the motor park.) Let students put a finger on the words.

Step 4: Between the lines. "Did Danladi want to go home? How do you know?" (No. His feet did not move.) "What probably happened to the money?" (Somebody may have taken it, or taken groundnuts without paying, while he watched the game.) "Did his mother know that something was wrong?" (Yes. She looked at his face and put down the fan.)
Give the pattern: "I think ..., because the passage says ..." An inference without a clue from the passage is only a guess.

Step 5: Beyond the lines. "Was it wrong of Danladi to watch the game?" "Did his mother act wisely when she said 'Eat first'?" Here two students may give different answers, and both can be good if the reason is good. Model: "In my opinion his mother acted wisely, because a frightened and hungry child cannot explain well." An answer such as "Yes" or "I like her" gets no marks, because the reason is missing.

Step 6: Name the kind. Read these; students show one, two or three fingers for literal, inferential or critical: "What was his mother doing when he came?" (1) "Why did he count the money three times?" (2: he hoped that he had made a mistake.) "Should children sell at motor parks?" (3) "At what time did the big boys call him?" (1) Then each pair writes one question of each kind and asks another pair.

Board summary:
Literal question: the answer is on the lines. Find it and point to it.
Inferential question: the answer is between the lines. Use clues: I think ..., because the passage says ...
Critical question: the answer is beyond the lines. Give your opinion and a reason: In my opinion ..., because ...
Examples from the passage:
Literal: How much money was missing? Six hundred naira.
Inferential: Did Danladi want to go home? No, because his feet did not move.
Critical: Did his mother act wisely? Give an opinion with a reason.
A guess without a clue is not an inference. An opinion without a reason gets no marks.""",
'evaluation':"""1. Name the three kinds of comprehension questions.
2. Which kind asks for your opinion with a reason?
3. What did Danladi do with the tray while he watched the game?
4. Did he stay for a short or a long time? Give a clue from the passage.
5. What kind of person is his mother? Give a clue.
6. What should Danladi do now? Give a reason.
7. Of which kind are questions 3, 4 and 6?
Answers:
1. Literal, inferential and critical.
2. The critical question.
3. He put it down behind him.
4. A long time: he was called at four o'clock and stayed until the sun was red.
5. Kind and patient (or: careful): she lets him eat before he explains.
6. Example: He should tell his mother the truth, because she can only help him if she knows what happened.
7. Question 3 is literal, 4 is inferential, 6 is critical.""",
'conclusion':'Go back to the three questions about the umbrella and let the class name their kinds. Then let them repeat the three answers a teacher wants to see: "The passage says ...", "I think ..., because the passage says ...", "In my opinion ..., because ..."',
'assignment':"""1. Write what Danladi told his mother that evening. Use six to eight sentences that fit the passage.
2. Read a short story or a page of a storybook. Write two literal, two inferential and one critical question on it, with the answers.
3. What can you infer? (a) "Bose came out of the hall, threw her paper into the air and danced." (b) "The dog lay beside the empty chair and would not eat."
Answers:
3. Examples: (a) She has passed or finished an examination and is happy. (b) The owner of the chair is away or dead, and the dog misses him or her."""})
Y.adapt(K+'2-10',2,11,[LE],{'previous_knowledge':[('Students can plan and write paragraphs and use the present tenses.','Students can plan and write narrative and descriptive paragraphs.')]})
# ---- term 3
Y.keep(K+'2-08',3,1,[PF]);Y.keep(K+'3-04',3,2,[SS,PS]);Y.keep(K+'3-02',3,3,[CW]);Y.keep(K+'3-10',3,10,[LE])
Y.new(3,4,[RS],{'topic':'Reading for Summary','subtopic':'Finding the main points and saying them in few words','minutes':40,
'objectives':"""By the end of the lesson, students should be able to:
1. explain what a summary is
2. cross out examples, repetition and small details in a passage
3. write the main point of each paragraph in one sentence
4. join the points into a summary of not more than 30 words""",
'materials':'The passage below on the board or on a cardboard sheet, Figure 1, chalk.',
'previous_knowledge':'Students can find the main idea and the supporting ideas of a paragraph and can make notes in key words.',
'introduction':"""Ask a student who saw a match or a film to tell the class about it. After twenty seconds call, "Stop! The bus is leaving. Tell me in one sentence!" Do it with a second student. Ask the class what was thrown away and what was kept. Tell them that a summary is a story told while the bus is leaving.""",
'presentation':"""Step 1: What a summary is. A summary gives the main points of a text in a few words, mostly our own. It is much shorter than the text and adds nothing new, not even our opinion.

Step 2: Read the passage twice. The first time ask only, "What is it about?" (how people keep food from going bad)
"(1) Food does not stay fresh for long, and in warm places it goes bad even faster. Fish caught in the morning may smell by night. So people have always looked for ways to keep it.
(2) Drying is perhaps the oldest way. Pepper, okra, meat and fish are cut and spread in the sun or over a fire. When the water has gone out of the food, it can stay good for months. My grandmother has a big basket of dry okra and is very proud of it.
(3) Salt and smoke help as well. Fishermen along our rivers rub salt into the fish or hang it in thick smoke. Both slow down the spoiling and give a taste that many people love."

Step 3: Use the sieve. Draw Figure 1. Go through the passage line by line and ask, "Is this a main point, an example or a small detail?" Students cross out in the passage on the board:
examples: fish caught in the morning; pepper, okra, meat;
details: the big basket of the grandmother;
extra words: "perhaps", "very proud".
What falls through the sieve is the summary. Give one more tool: one general word can stand for a list. Pepper, okra, meat and fish = foods.

Step 4: One sentence for each paragraph. Ask the question, then write the class's best sentence.
(1) What is the problem? Fresh food soon goes bad.
(2) What does drying do? Drying takes out the water, so food lasts for months.
(3) What else helps? Salt and smoke also slow down spoiling.

Step 5: Join and count. Write the summary together: "Fresh food soon goes bad. People dry it to take out the water, or use salt and smoke, so that it lasts much longer." Count the words with the class: 24. Check with three questions: Is every main point there? Is there an example too many? Are the words mostly our own?

Step 6: Try it alone. Students close their books and shorten this in one sentence of not more than twelve words: "Tunde sweeps the yard, Kemi fetches the water, little Dele picks up the paper, and even Grandfather, who is over seventy, waters the flowers." (Example: Everybody in the family helps with the work at home. 10 words)

Board summary:
Summary: the main points of a text in a few words, mostly our own.
Steps:
1. Read twice. What is it about?
2. Sieve: cross out examples, details, repetition and extra words (Figure 1).
3. Write one sentence for each main point.
4. Join the sentences and count the words.
5. Check: all points, no examples, no opinion of my own.
Use one general word for a list: pepper, okra, meat, fish = foods.
Summary of the passage: Fresh food soon goes bad. People dry it to take out the water, or use salt and smoke, so that it lasts much longer. (24 words)""",
'evaluation':"""1. What is a summary?
2. Name two things that must be left out of a summary.
3. Why does the basket of the grandmother not appear in our summary?
4. Give one general word for: bus, lorry, car, motorcycle.
5. Is this a main point or an example? "Drying makes food last longer."
6. Shorten to not more than seven words: "The boy, who was only nine years old, was not afraid of the big dog at all."
Answers:
1. The main points of a text in a few words, mostly our own.
2. Any two: examples, small details, repetition, extra words, our own opinion.
3. It is a small detail and not a main point.
4. vehicles
5. A main point.
6. Example: The boy did not fear the dog. (7 words)""",
'conclusion':'Let one student give the summary of today\'s lesson in one sentence while the class counts the words. Accept the shortest one that has everything: read, sieve, write, count. Say that this skill also makes good notes for the examination in every subject.',
'assignment':"""1. Choose one page of your Basic Science or Social Studies note. Write its main points in three sentences.
2. Give one general word for: (a) goat, sheep, cow, camel (b) uncle, cousin, niece, aunt (c) hammer, saw, plane, chisel.
3. Summarise in one sentence of not more than ten words: "On Monday it rained. On Tuesday it rained again. On Wednesday the sky was black and the rain did not stop until night."
Answers:
2. (a) animals or livestock (b) relatives (c) tools
3. Example: It rained for three days, from Monday to Wednesday. (9 words)"""})
Y.new(3,5,[PS],{'topic':'Word Building: Prefixes, Suffixes and Compounds','subtopic':'Making new words and working out their meaning','minutes':40,
'objectives':"""By the end of the lesson, students should be able to:
1. define root, prefix and suffix
2. form opposites and new meanings with six prefixes
3. change the class of a word with a suffix and spell it correctly
4. make compound words and form their plurals""",
'materials':'Word cards (un, re, dis, mis, im, pre, ful, less, er, ness, ly, play, paint, pay, honest, lucky, patient, use), Figure 1 on the board.',
'previous_knowledge':'Students know nouns, verbs, adjectives and adverbs, and can stress a compound word on its first part.',
'introduction':"""Write the word "play" and give the class one minute to find as many words as they can that have "play" inside. Write them up: player, plays, playful, replay, playground, playtime. Ask, "Did you learn six new words or one word and six tricks?" Today they learn the tricks, so that one word becomes a family.""",
'presentation':"""Step 1: The parts of a word. Draw Figure 1. The root is the part that carries the main meaning: play. A prefix is joined to the front of the root: replay. A suffix is joined to the end: player. A prefix usually changes the meaning; a suffix usually changes the job of the word.

Step 2: Six prefixes. Write each with its meaning; students add one more word.
un- (not): unlucky, untidy
dis- (not, the opposite): dishonest, disobey
im- (not, before p or m): impossible, impatient
re- (again): repaint, reopen
mis- (wrongly): misbehave, misread
pre- (before): prepay, preheat
The spelling of the root does not change: mis + spell = misspell, dis + appear = disappear.
Warning: not every beginning is a prefix. Ask, "Is the un in uncle a prefix?" (No. Take it away and cle has no meaning.)

Step 3: Suffixes at work. Let students name the class of each new word.
-er, -or (a person who does it): paint, painter; sail, sailor: nouns
-ness, -ment: lazy, laziness; pay, payment: nouns
-ful (full of), -less (without): hope, hopeful, hopeless: adjectives
-ly (in this way): honest, honestly: adverb
Spelling: consonant + y becomes i: lucky, luckily; lazy, laziness. A silent e is dropped before a vowel: use, user; but kept before a consonant: use, useful, useless. Note that -ful has one l.

Step 4: Compounds. A compound joins two whole words: rain + bow = rainbow. The last word usually tells what the thing is, the first tells which kind. Compare: a flower garden is a garden; a garden flower is a flower.
Plural: the last part takes the -s: toothbrushes, bus stops, classmates. But when the main word comes first, it takes the -s: mothers-in-law, passers-by.

Step 5: Word factory. Groups get the cards. In five minutes they build words, write them down and say root, prefix, suffix. (Examples: unlucky, luckily, dishonest, dishonestly, honestly, impatient, repaint, painter, prepay, repay, replay, player, playful, misuse, useful, useless, user, reuse.) A word counts only if the group can use it in a sentence.

Step 6: Open a long word. Read "The untidiness of the room surprised us." Take it apart: un + tidy + ness, with y changed to i. Meaning: the state of not being tidy. Do the same with "carelessly" (care + less + ly: without care).

Board summary:
Root: the main part of a word: play.
Prefix: joined to the front; changes the meaning.
un-, dis-, im- (not): unlucky, dishonest, impossible
re- (again): repaint; mis- (wrongly): misread; pre- (before): prepay
Suffix: joined to the end; changes the job of the word.
Nouns: painter, laziness, payment. Adjectives: hopeful, hopeless. Adverbs: honestly.
Spelling: lucky, luckily; use, user, useful.
Compound: two whole words joined: rainbow, bus stop. Plural: bus stops, but mothers-in-law.
A long word is easy if you open it: un + tidy + ness.""",
'evaluation':"""1. What is a prefix?
2. Give the opposite with a prefix: (a) tidy (b) obey (c) patient.
3. Form a noun from (a) sail (b) lazy (c) pay.
4. Write correctly: (a) lucky + ly (b) use + ful (c) mis + spell.
5. What does "reopen" mean?
6. Name the root, the prefix and the suffix in "unhelpful".
7. Give the plural of (a) bus stop (b) mother-in-law.
Answers:
1. A part joined to the front of a root; it usually changes the meaning.
2. (a) untidy (b) disobey (c) impatient
3. (a) sailor (b) laziness (c) payment
4. (a) luckily (b) useful (c) misspell
5. to open again
6. Root: help; prefix: un-; suffix: -ful.
7. (a) bus stops (b) mothers-in-law""",
'conclusion':'Return to the word "play". Let the class name the root, one prefix, one suffix and one compound in the list on the board. Advise them to open every long word they meet before they run for a dictionary.',
'assignment':"""1. Build as many words as you can from each root: act, help, colour. Aim at five for each.
2. Fill the gap with a word made from the word in brackets: (a) The ____ (drive) was tired. (b) She answered ____ (polite). (c) His ____ (sad) lasted a week. (d) It is ____ (possible) to be in two places at once.
3. Explain the difference: (a) a racehorse and a horse race (b) hopeful and hopeless.
Answers:
1. Examples: actor, action, react, active, acting; helper, helpful, helpless, unhelpful, helping; colourful, colourless, discolour, coloured, watercolour
2. (a) driver (b) politely (c) sadness (d) impossible
3. (a) A racehorse is a horse that runs in races; a horse race is a race in which horses run. (b) Hopeful means full of hope; hopeless means without hope."""})
Y.adapt('j2-english-1-05',3,6,[PF],{'previous_knowledge':'Students know fiction and non-fiction, and the words plot, setting, theme, conflict and point of view from the lesson on prose this term.',
'presentation':[('A novelette is longer than a short story but much shorter than a novel.','A novelette is longer than a short story but much shorter than a novel; many people use the word for a short novella.')]})
Y.adapt(K+'3-05',3,7,[IL,CW],{'previous_knowledge':"Students know the three genres of literature and can recognise similes and metaphors.",
'presentation':[('What is the mood of the poem? (quiet, a little sad, yet hopeful)','What is the mood of the poem, that is, the feeling it gives us? (quiet, a little sad, yet hopeful)')]})
Y.new(3,8,[CV],{'topic':'Conversation on Various Issues: Children out of School and Climate Change','subtopic':'A group talk with a leader, facts, solutions and a report','minutes':40,
'objectives':"""By the end of the lesson, students should be able to:
1. name the roles in a group talk
2. use words of the register of education and of climate
3. give a cause, an effect and a solution in full sentences
4. report the result of a group talk to the class""",
'materials':'Chalkboard, Figure 1, a stick or a piece of chalk for each group as the "talking stick".',
'previous_knowledge':'Students know the rules of a conversation, polite phrases and the meaning of register.',
'introduction':"""Write on the board: "A boy of ten sells sachet water at the junction at ten o'clock on a school morning." Give the class one minute of silence to think. Then ask for questions only, no answers: Where are his parents? Does he want to learn? Who buys the water? Does the school know him? Show them that a good talk begins with good questions.""",
'presentation':"""Step 1: From two speakers to a group. In a group talk everybody needs a role.
Leader: opens the talk, gives turns, keeps to the subject.
Timekeeper: says when half of the time is over.
Secretary: writes the main points in key words.
Reporter: tells the class the result.
Only the person with the talking stick speaks. Then it goes on, so that quiet students are heard too.

Step 2: Three questions make a path. Draw Figure 1. Why does it happen? (cause) What does it lead to? (effect) What can be done? (solution) Practise the language:
Cause: "One reason is that ..." "This happens because ..."
Effect: "As a result, ..." "This leads to ..."
Solution: "We could ..." "The government should ..." "I suggest that ..."

Step 3: Words for the two subjects. Say them, explain them, let students use them.
Education: enrol (put on the list of a school), drop out (leave before the end), attendance, literacy (being able to read and write), school fees, learn a trade.
Climate: climate (the usual weather of a place over many years), drought (a long time without rain), flood, erosion (soil carried away by water or wind), desert, plant trees, fuel.
Remind the class that weather is what we have today, climate is what we expect over many years.

Step 4: A model for each subject.
"One reason why some children are not in school is that the family has no money for books and uniform. As a result, they cannot read a letter or a label. Our school could collect used books and invite them."
"In some places the rain now comes late or too heavily. This leads to poor harvests and floods. We could plant trees and keep the gutters open, so that the water can run away."
Students find cause, effect and solution in each.

Step 5: Group talk. Groups of six choose one subject and share the roles. They talk for eight minutes and answer the three questions. They need two causes, two effects and two solutions, one for the government and one for students. Go round and listen for full sentences. Speak of the children who are out of school with respect. They are not lazy or stupid; most of them had no choice. A student who knows the matter from home need not say so.

Step 6: Report. Reporters have one minute each. Pattern: "Our group talked about ... We found two causes: ... We suggest ..." The class asks one polite question.

Board summary:
Roles in a group talk: leader, timekeeper, secretary, reporter.
Path of the talk (Figure 1): cause, effect, solution.
Cause: One reason is that ... Effect: As a result, ... Solution: We could ... I suggest that ...
Education: enrol, drop out, attendance, literacy, school fees.
Climate: drought, flood, erosion, desert, plant trees.
Weather: what we have today. Climate: the usual weather over many years.
Report: Our group talked about ... We found ... We suggest ...
One person speaks at a time. We respect the people we talk about.""",
'evaluation':"""1. Name the four roles in a group talk and say what one of them does.
2. What are the three questions on the path of a talk?
3. What does "drop out" mean?
4. What is the difference between weather and climate?
5. Cause, effect or solution? (a) The gutters are blocked with refuse. (b) We should clear them every week. (c) The street is under water.
6. Give one solution for children who are out of school. Begin with "I suggest that".
Answers:
1. Leader (opens the talk and gives turns), timekeeper (watches the time), secretary (writes the points), reporter (tells the class the result).
2. Why does it happen? What does it lead to? What can be done?
3. To leave school before the end.
4. Weather is what we have today; climate is the usual weather of a place over many years.
5. (a) cause (b) solution (c) effect
6. Example: I suggest that evening classes should be opened for children who work in the day.""",
'conclusion':'Let the class choose one solution that they can carry out themselves this term, such as collecting used books or planting and watering two trees. Write it on the board with a day and a name. Point out that a talk is worth most when somebody does something after it.',
'assignment':"""1. Write a talk of ten lines between two friends about one of the two subjects. It must contain a cause, an effect and a solution.
2. Ask an older person how the rains or the harmattan were when he or she was young. Write five sentences on what you were told.
3. Complete: (a) The well dried up. As a result, ____. (b) She left school because ____. (c) The hill has lost its soil. We could ____.
Answers:
3. Examples: (a) the women walked to the river (b) her parents could not pay the fees (c) plant grass and trees on it"""},
care='Read this first: a student in the class, or a brother or sister at home, may have been out of school, and some may have lost a home or farm to flood. Let nobody be pointed at or laughed at. If you learn that a child is kept from school, tell the head teacher or guidance counsellor.')
Y.new(3,9,[CW],{'topic':'Creative Writing: Elements, Forms and Techniques','subtopic':'From an idea to a short piece of one\'s own','minutes':80,
'objectives':"""By the end of the lesson, students should be able to:
1. explain what creative writing is and name its main forms
2. name the elements of a story
3. use four techniques: showing, the five senses, comparison and dialogue
4. plan, write and improve a short piece""",
'materials':'Figure 1 on the board, any small object with a past (an old key, a single shoe, a coin), exercise books. This is a double period.',
'previous_knowledge':'Students have written narratives and descriptions, know plot, setting, character and theme, and can use similes and metaphors.',
'introduction':"""Hold up the old object. Say, "This key opened a door for forty years. Then somebody threw it into the river." Ask, "Whose door was it? Why into the river? Who found it?" Take five wild answers without judging any. Tell the class that each of them has just begun a story, and that a writer is a person who does not stop at that point.""",
'presentation':"""Step 1: What it is. A report on the key says: "Iron, seven centimetres long, rusty." That is information. Creative writing uses the imagination and carefully chosen words to make the reader see and feel. Forms: short story, poem, play or skit, song, diary of an invented person. Ask, "Which form would you choose for the key, and why?"

Step 2: The elements. Draw Figure 1. A story needs a character who wants something, a setting, a conflict that stands in the way, a plot from beginning to end, a theme and a point of view. Fill it in together: character: Baba Ladan, an old boatman; he wants to forget his empty house; conflict: his daughter returns and the door is locked; setting: a river town in the harmattan.

Step 3: Four techniques.
Show, do not tell. Telling: "He was sad." Showing: "He cooked for two and ate alone."
Use the senses. "The key was cold and smelt of rust."
Compare. "The river lay like a sheet of zinc."
Let people speak. "'Whose house is this?' she asked. 'Mine,' he said, 'until you left.'"
Practise the first one: students turn these into showing: "She was angry." (She put the plate down so hard that it broke.) "The room was poor." (One mat lay on the floor, and rain dripped into a tin.)

Step 4: A good first sentence makes a question in the reader's head. Compare: "My name is Joy and I am in JSS 1" and "The day the river gave back our key, my father stopped talking." Ask which one they would go on reading. Each student writes one first sentence. Hear ten of them.
End of the first period.

Step 5: Plan and write. Each student chooses an object and a form and fills in the plan of Figure 1 in key words (five minutes). Then they write without stopping for fifteen minutes: a story of about 150 words, a poem of eight lines or a scene of ten lines. Spelling can wait. Walk round and ask only, "What does your character want?"

Step 6: Improve. Writers rewrite; that is no shame. Partners exchange and mark three things: a star at the best line, a question mark where something is not clear, a T at a place that tells and could show. Then each writer changes at least three things: replaces one weak word, cuts one sentence, turns one T into showing. Last come spelling and full stops.

Board summary:
Creative writing uses imagination and chosen words to make the reader see and feel.
Forms: story, poem, play or skit, song, invented diary.
Elements (Figure 1): character, setting, conflict, plot, theme, point of view.
Techniques:
1. Show, do not tell: He cooked for two and ate alone.
2. Use the five senses.
3. Compare: simile and metaphor.
4. Let people speak: dialogue.
Start with a sentence that makes the reader ask a question.
Steps: idea, plan, first writing, improving, correcting.
Write your own work. Never copy somebody else's story and put your name on it.""",
'evaluation':"""1. What is creative writing?
2. Name three forms of creative writing.
3. Name four elements of a story.
4. Which sentence shows and which one tells? (a) The boy was afraid. (b) The boy held his breath and pulled the cloth over his head.
5. Turn into showing: "The trader was happy."
6. Name the technique: "The old lorry coughed up the hill like a sick man."
7. What do we do in the step called improving?
Answers:
1. Writing that uses imagination and chosen words to make the reader see and feel.
2. Any three: short story, poem, play or skit, song, invented diary.
3. Any four: character, setting, conflict, plot, theme, point of view.
4. (a) tells (b) shows
5. Example: The trader counted the notes twice and began to sing.
6. Comparison (a simile).
7. We change weak words, cut what is not needed, turn telling into showing and make unclear places clear.""",
'conclusion':'Four students who wish to do so read their pieces from the front. After each one the class is silent for a moment, then names one line that it will remember. Collect the pieces for a class book on a string.',
'assignment':"""1. Write a clean copy of your piece with your improvements. Underline one place where you show and do not tell.
2. Write three first sentences for three different stories about one object in your home.
3. Rewrite so that it shows: (a) It was very hot. (b) My grandmother was tired. (c) The school was old.
Answers:
3. Examples: (a) The tar stuck to our sandals. (b) Grandmother fell asleep with the spoon in her hand. (c) The desks were full of names that our fathers had cut into them."""})
Y.save()
# ---- figures
S=Set('j1-english-2025');I='j1-english-2025-'
F=Figure()
def groups(F,y,parts,ends):
    for k,(row,e) in enumerate(zip(parts,ends)):
        x=14
        for j,g in enumerate(row):
            w=textwidth(g,16)+14;F.rect(x,y+k*56,w,30,r=6,fill='lblue');F.text(x+w/2,y+15+k*56,g,size=16,halo=False);x+=w+9
            if j<len(row)-1 or e==1:F.line(x-1,y+36+k*56,x+7,y-6+k*56,w=2.6)
            else:
                F.line(x-1,y+36+k*56,x+7,y-6+k*56,w=2.6);F.line(x+7,y+36+k*56,x+15,y-6+k*56,w=2.6)
            x+=16
groups(F,14,[['The boat','with the red sail'],['came slowly','to the river bank.']],[1,2])
F.line(24,154,32,122,w=2.6);F.text(44,138,'short pause',anchor='start');F.line(176,154,184,122,w=2.6);F.line(184,154,192,122,w=2.6);F.text(204,138,'full stop: rest',anchor='start')
S.add(I+'1-10',1,F,'Groups of words and pauses','The sentence The boat with the red sail came slowly to the river bank in four boxes. One stroke after a group means a short pause; two strokes at the end mean a full stop.')
F=Figure()
x=12
for t,f in(('The leader','lblue'),('(of the dancers)','lgrey'),('wears','lblue'),('a red cap.','none')):
    w=textwidth(t,16)+14;F.rect(x,70,w,32,r=5,fill=f,dash=(t[0]=='('),stroke='ink' if f!='none' else 'white');F.text(x+w/2,86,t,size=16,halo=False);
    if t=='The leader':a=x+w/2
    if t=='wears':b=x+w/2
    if t[0]=='(':c=x+w/2
    x+=w+6
F.curvearrow([(a,66),((a+b)/2,30),(b,66)]);F.text((a+b)/2,10,'one leader: wears',bold=True)
F.text(a,122,'true subject');F.text(b,122,'verb');F.text(c,142,'cover this part')
S.add(I+'2-01',1,F,'Which word does the verb listen to?','The sentence The leader (of the dancers) wears a red cap. An arrow goes from the true subject, The leader, over the words in brackets to the verb wears.')
F=Figure()
F.table([['You want to ...','You can say ...'],['begin','What do you think about ...?'],['agree','You are right, because ...'],['disagree','I see your point, but ...'],['ask for more','What do you mean by that?'],['end','It was good to talk with you.']],align='start',widths=[2,4])
S.add(I+'2-08',1,F,'Phrases that keep a conversation going','A table with two columns. For begin, agree, disagree, ask for more and end it gives one phrase each, for example I see your point, but.')
F=Figure()
for k,(a,b,c,f) in enumerate((('LITERAL','on the lines','The passage says ...','lblue'),('INFERENTIAL','between the lines','I think ..., because the passage says ...','lgreen'),('CRITICAL','beyond the lines','In my opinion ..., because ...','lred'))):
    y=10+k*84;F.rect(10,y,380,70,r=8,fill=f);F.text(22,y+20,a,anchor='start',bold=True,size=16,halo=False);F.text(378,y+20,b,anchor='end',size=15,halo=False);F.text(22,y+48,c,anchor='start',size=15,halo=False)
S.add(I+'2-09',1,F,'Three kinds of questions','Three boxes. Literal: on the lines, the passage says. Inferential: between the lines, I think, because the passage says. Critical: beyond the lines, in my opinion, because.')
F=Figure()
F.text(200,14,'the whole passage',bold=True)
for px,py,t in((78,38,'main points'),(200,38,'examples'),(318,38,'details')):F.text(px,py,t)
for px in(78,200,318):F.arrow(px,50,px if px==200 else (118 if px<200 else 282),74)
F.ellipse(200,92,130,18,fill='lgrey');F.path('M70 92 C80 150 320 150 330 92')
for i in range(-5,6):F.line(200+i*22,92-16*sqrt(max(0,1-(i*22/130)**2)),200+i*20,92+42*sqrt(max(0,1-(i*20/132)**2))-2,w=1,stroke='grey')
F.line(330,92,386,84,w=6);F.line(262,120,286,150,w=1.4);F.text(300,166,'examples, details and\nextra words stay behind')
F.arrow(150,142,150,196);F.rect(50,200,200,34,r=6,fill='lblue');F.text(150,217,'summary: main points',halo=False)
S.add(I+'3-04',1,F,'The sieve of the summary','A sieve. Main points, examples and details go in at the top. Examples, details and extra words stay in the sieve; only the main points fall through into the summary.')
F=Figure()
F.rect(150,96,100,40,r=8,fill='mblue');F.text(200,116,'play',size=20,bold=True,halo=False)
for t,s,px,py,bx in(('replay','prefix re- (again)',90,30,130),('player','suffix -er (a person)',310,30,130),('playful','suffix -ful (full of)',90,202,130),('playground','compound: play + ground',306,202,136)):
    F.line(200,116 if False else (96 if py<100 else 136),px,py+(26 if py<100 else -28));F.rect(px-bx/2,py-22 if py<100 else py-28,bx,30,r=6,fill='lgreen');F.text(px,py-7 if py<100 else py-13,t,size=17,bold=True,halo=False);F.text(px,py+18 if py<100 else py+14,s,size=13.5)
S.add(I+'3-05',1,F,'The family of the word play','The root play in the middle with four lines to replay (prefix re-, again), player (suffix -er, a person), playful (suffix -ful, full of) and playground (compound of play and ground).')
F=Figure()
F.flow(['CAUSE: Why does it happen?','EFFECT: What does it lead to?','SOLUTION: What can be done?'],w=300)
S.add(I+'3-08',1,F,'The path of a group talk','Three boxes under one another joined by arrows: cause, why does it happen; effect, what does it lead to; solution, what can be done.')
F=Figure()
F.ellipse(200,120,62,28,fill='mblue');F.text(200,120,'STORY',bold=True,size=18,halo=False)
for t,q,px,py in(('character','Who? What does he want?',92,30),('setting','Where and when?',318,30),('conflict','What stands in the way?',84,120),('plot','What happens, step by step?',314,206),('point of view','Who tells it? I or he/she?',92,206),('theme','What is it really about?',324,120)):pass
P=[('character','Who? Wants what?',74,26),('setting','Where? When?',326,26),('conflict','What is in the way?',74,214),('plot','What happens?',326,214),('theme','What is it about?',200,26),('point of view','Who tells it?',200,214)]
for t,q,px,py in P:
    up=py<100
    if px==200:F.line(200,92 if up else 148,200,py+20 if up else py-20)
    else:F.line(200+(-44 if px<200 else 44),100 if up else 140,px,py+20 if up else py-20)
for t,q,px,py in P:
    F.rect(px-60,py-20,120,40,r=6,fill='lgreen' if px!=200 else 'lblue');F.text(px,py-8,t,bold=True,halo=False);F.text(px,py+9,q,size=13,halo=False)
S.add(I+'3-09',1,F,'The elements of a story','The word story in the middle with six boxes round it: character, theme and setting above; conflict, point of view and plot below. Each box has a short question.')
# checks of numbers used in the text
_p=[n for n in Y.n.values() if n['topic'].startswith('Reading Short')][0]['presentation'];assert len(_p[_p.index('"Every evening')+1:_p.index('she has."')+8].split())==100
for t,n in(("Fresh food soon goes bad. People dry it to take out the water, or use salt and smoke, so that it lasts much longer.",24),("Everybody in the family helps with the work at home.",10),("The boy did not fear the dog.",7),("It rained for three days, from Monday to Wednesday.",9)):assert len(t.split())==n,(t,len(t.split()))
assert (96/60*60,90/50*60,90/75*60,114/90*60)==(96,108,72,76)
S.save()
