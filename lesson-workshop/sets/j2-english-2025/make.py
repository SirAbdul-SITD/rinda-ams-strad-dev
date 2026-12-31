import sys;sys.path.insert(0,'/work/ln')
from y25 import Year
from fig import *
Y=Year('j2-english');K='j2-english-';J='j1-english-'
DB='Debate';OC='Oral Comprehension';OS='Oral Summary';FL='Reading with Fluency';WP="Reading for the Writer's Purpose";MW='Meanings of Words in Contexts';CR='Critical Reading';RS='Reading for Summary'
NP='Nouns, Pronouns, Verbs and Adjectives';AC='Adverbs, Conjunctions, Prepositions and Interjections';DI='Direct and Indirect Speech';SF='Sentence types by function';ST='Structural types of sentences';TE='Tenses'
EA='Expository and Argumentative Composition';LE='Letters';PL='Class-appropriate plays';SK='Skit-making';WD='Writing dialogues'
Y.official([DB,OC,OS,FL,WP,MW,CR,RS,NP,AC,DI,SF,ST,TE,EA,LE,PL,SK,WD])
for t,w,o,c in((1,1,K+'1-01',[NP]),(1,3,J+'2-09',[TE]),(1,4,K+'1-04',[EA]),(1,5,K+'1-06',[NP]),(1,6,K+'1-07',[MW]),(1,7,J+'3-01',[TE]),(1,8,K+'1-09',[LE]),(1,10,K+'2-02',[EA]),(1,11,K+'3-06',[OC,OS]),
 (2,1,K+'2-09',[FL]),(2,2,J+'3-08',[SF]),(2,4,K+'2-04',[CR]),(2,5,J+'3-06',[NP]),(2,6,K+'2-05',[TE]),(2,8,K+'3-02',[EA]),(2,10,K+'2-08',[TE]),(2,11,K+'2-07',[LE]),
 (3,1,K+'3-04',[RS]),(3,3,K+'3-05',[DI]),(3,5,K+'3-07',[DI]),(3,6,J+'3-09',[PL]),(3,7,K+'3-09',[RS])):Y.keep(o,t,w,c)
Y.adapt(K+'1-03',1,2,[WP],{'previous_knowledge':[(' and can name the mood of a passage.',' of a passage and can answer literal and inferential questions.')]})
Y.new(1,9,[SF],{'topic':'Sentence Types by Function','subtopic':'Declarative, interrogative, imperative and exclamatory sentences','minutes':40,
'objectives':"""By the end of the lesson, students should be able to:
1. name the four types of sentences by function and say what each one does
2. identify the type of a given sentence by its order and its mark
3. change a sentence from one type to another
4. write a short text that uses all four types""",
'materials':'Chalkboard, Figure 1, four large cards with the words DECLARATIVE, INTERROGATIVE, IMPERATIVE, EXCLAMATORY, sentence slips.',
'previous_knowledge':'Students know the subject and the verb of a sentence, the simple tenses and the marks full stop, question mark and exclamation mark.',
'introduction':"""Say these four sentences about the same thing, with the right voice each time: "The door is open." "Is the door open?" "Open the door." "How wide that door is!" After each one ask, "What do I want from you now?" (that you know something; that you answer; that you act; that you share my feeling) Write the four on the board. Four sentences about one door do four different jobs.""",
'presentation':"""Step 1: The job decides. We can sort sentences by what they do. This is their function. Draw Figure 1 and go through the four rows.

Step 2: Declarative sentences. They state something, true or false, positive or negative. Order: subject before verb. Mark: full stop. "The harmattan has begun." "Our lorry did not come." Most sentences that we write are declarative.

Step 3: Interrogative sentences. They ask. A helping verb comes before the subject, or a question word stands first. Mark: question mark. "Has the harmattan begun?" "Why did our lorry not come?" When "who" or "what" is itself the subject, the order stays the same: "Who broke the lamp?"

Step 4: Imperative sentences. They give an order, a request, advice, an invitation or an instruction. The plain verb comes first, and the subject "you" is understood, not written. "Boil the water." "Please sit down." "Never swim alone." "Come in and eat with us." Negative: Do not (Don't). Mark: full stop, or an exclamation mark if it is shouted: "Run!" Ask, "Who must act in Boil the water?" (you)

Step 5: Exclamatory sentences. They express a strong feeling. They begin with what or how, but they do not ask anything. Mark: exclamation mark.
What + noun: "What a heavy load she carries!"
How + adjective or adverb: "How fast the river flows!"
Look at the order: the subject stands before the verb. Compare "How deep is the well?" (a question; it wants an answer) with "How deep the well is!" (a feeling). A declarative sentence can also be said with feeling, "She has won!", but its form is still declarative. In formal writing use this mark rarely, and never two or three together.

Step 6: Change the job. Do these with the class:
"You are late." to interrogative: "Are you late?"
"You must close the gate." to imperative: "Close the gate."
"The baby is very small." to exclamatory: "How small the baby is!" or "What a small baby it is!"
Then hang the four cards in the corners. A student reads a slip with the right voice; the class points to the corner. Slips: "Wash your hands." "What time is it?" "What a noise they make!" "Goats eat paper." "Who sells kerosene here?" "Do not touch the wire."

Board summary:
Types of sentences by function:
1. Declarative: states something. The harmattan has begun.
2. Interrogative: asks something. Has the harmattan begun?
3. Imperative: tells or asks somebody to act. Boil the water. The subject "you" is understood.
4. Exclamatory: expresses strong feeling. How fast the river flows! What a heavy load she carries!
Order: question: helping verb before the subject. Exclamation: what or how, then subject before verb.
How deep is the well? (question) How deep the well is! (exclamation)
Marks: full stop; question mark; full stop or exclamation mark; exclamation mark.""",
'evaluation':"""1. Name the four types of sentences by function.
2. What does an imperative sentence do? What is its understood subject?
3. Name the type: (a) Where do these oranges come from? (b) Hold the ladder. (c) Cocoa grows in Ondo State. (d) What a clever answer that was!
4. Change to an interrogative sentence: "The nurse has arrived."
5. Change to an exclamatory sentence with "how": "The soup is hot."
6. Put the right mark at the end: (a) How sweet this mango is (b) How sweet is this mango
Answers:
1. Declarative, interrogative, imperative and exclamatory.
2. It gives an order, a request, advice, an invitation or an instruction. Its subject is "you".
3. (a) interrogative (b) imperative (c) declarative (d) exclamatory
4. Has the nurse arrived?
5. How hot the soup is!
6. (a) exclamation mark (b) question mark""",
'conclusion':'Point to an object, for example the window, and let four students make one sentence of each type about it. The class names the type and shows the mark with a finger in the air. Repeat with two other objects.',
'assignment':"""1. Write four sentences about your school bag, one of each type, and name the type.
2. Change as told: (a) "You should drink clean water." (imperative) (b) "The road is very rough." (exclamatory with what) (c) "They sold the cow." (interrogative) (d) "Is the shop closed?" (declarative)
3. Write the talk of a driver and a passenger in eight lines. Use all four types at least once.
Answers:
2. (a) Drink clean water. (b) What a rough road it is! (c) Did they sell the cow? (d) The shop is closed."""})
Y.adapt(K+'2-01',2,3,[AC],{'topic':'Parts of Speech: Adverbs, Conjunctions, Prepositions and Interjections','subtopic':'Comparing adverbs, linking ideas, fixed prepositions and interjections',
'objectives':"""By the end of the lesson, students should be able to:
1. form the comparative and superlative of adverbs
2. join sentences with conjunctions of purpose, contrast and condition
3. use the right preposition after common verbs and adjectives
4. choose and punctuate interjections and say where they do not belong""",
'introduction':[('Practice makes better','Practice makes perfect')],
'previous_knowledge':'Students know the kinds of adverbs, simple conjunctions, prepositions of place and time, and what an interjection is.',
'presentation':[('Short adverbs take -er and -est: fast, faster, fastest; hard, harder, hardest; early, earlier, earliest; soon, sooner, soonest. Adverbs in -ly take more and most: neatly, more neatly, most neatly; carefully, more carefully, most carefully. Irregular: well, better, best; badly, worse, worst; far, farther, farthest; little, less, least.','Short adverbs take -er and -est: fast, faster, fastest; early, earlier, earliest. Adverbs in -ly take more and most: neatly, more neatly, most neatly. Irregular: well, better, best; badly, worse, worst; far, farther, farthest.'),
('Step 2: Adjective or adverb? Ask what the word describes. If it is a noun, use an adjective; if it is an action, use an adverb. "She is a careful driver. She drives carefully." "The team played well", not "played good". Let students choose: "He answered (polite, politely)." (politely) "The answer was (polite, politely)." (polite)\n\nStep 3: Conjunctions','Remember: an adverb describes an action: "The team played well", not "played good".\n\nStep 2: Conjunctions'),
('Step 4: Words and their prepositions.','Step 3: Words and their prepositions.'),
('Step 5: Practice. Students write one sentence that contains a comparative adverb, a conjunction and a preposition from the list, for example: "Halima waited for the bus more patiently than her brother, although it was late." Hear five sentences and correct them together.',
'''Step 4: Interjections in use. An interjection shows a feeling or a reaction and is not part of the sentence grammar. Some show strong feeling: Help! Bravo! Good heavens! Some only keep a talk going: well, oh, ah, hm. The same small word changes with the voice: say "Oh" as if you were glad, then disappointed, then as if you had just understood.
Marks: a strong one takes an exclamation mark: "Bravo! You did it." A mild one takes a comma: "Well, let us begin." In the middle of a sentence it stands between commas: "The bill was, alas, too high."
Place: use them in dialogues, plays and friendly letters. Leave them out of formal letters, reports and summaries. Let students act: your team scores (Hurray!), you see a snake (Help!), you hear sad news (Oh no!).

Step 5: Practice. Students write one sentence that contains a comparative adverb, a conjunction and a preposition from the list, for example: "Halima waited for the bus more patiently than her brother, although it was late." Then they put a fitting interjection before it. Hear five sentences and correct them together.'''),
('well, better, best; badly, worse, worst; far, farther, farthest\nAdjective for a noun: a careful driver. Adverb for an action: drives carefully.','well, better, best; badly, worse, worst; far, farther, farthest'),
('good at, interested in, different from, married to.','good at, interested in, different from, married to.\nInterjections: strong: Bravo! You did it. Mild: Well, let us begin. Not in formal writing.')],
'evaluation':[('3. Choose: The nurse spoke (gentle, gently) to the (gentle, gently) old man.\n4. Join','3. Join'),('5. Rewrite','4. Rewrite'),('6. Fill the gaps: (a) We depend ____ rain. (b) She is afraid ____ snakes. (c) This cap belongs ____ Musa.','5. Fill the gaps: (a) We depend ____ rain. (b) She is afraid ____ snakes. (c) This cap belongs ____ Musa.\n6. Punctuate: (a) bravo you have saved the child (b) well we must go now\n7. Why does "Wow!" not belong in a letter to the Principal?'),
('3. gently, gentle\n4. He','3. He'),('5. Unless you','4. Unless you'),('6. (a) on (b) of (c) to','5. (a) on (b) of (c) to\n6. (a) Bravo! You have saved the child. (b) Well, we must go now.\n7. A letter to the Principal is formal, and interjections belong to talk and friendly writing.')],
'conclusion':[('Call out a word from Step 4 and','Call out a word from Step 3 and')],
'assignment':[('(d) Who will look ____ the baby?','(d) Who will look ____ the baby?\n4. Write four lines of talk between two friends at a match. Use three different interjections with the right marks.')]})
Y.adapt(K+'2-03',2,7,[FL],{'previous_knowledge':'Students can pronounce the vowel and consonant sounds, know the stress of compound nouns and can read in groups of words.'})
Y.new(2,9,[DB],{'topic':'Debate: Meaning, Procedure and Elements','subtopic':'Who does what, in which order, and how a debate is judged','minutes':80,
'objectives':"""By the end of the lesson, students should be able to:
1. define debate, motion, proposer and opposer
2. describe the seating and the duties of each person in a debate
3. follow the order of speaking and the rules of time
4. speak for two minutes in a debate and award marks fairly""",
'materials':'A small table and chairs or benches placed as in Figure 1, a watch, a bell or a spoon and a glass, a mark sheet drawn on the board. This is a double period.',
'previous_knowledge':'Students have written an argumentative composition with points, reasons, examples and a rebuttal, and can use stress and tune in speech.',
'introduction':"""Whisper to two students to quarrel about the best seat in the class. They shout together for twenty seconds. Ring the bell. Ask, "Who won?" (Nobody knows; nobody could hear.) "What would you change so that we could judge?" Write the answers: one speaks at a time, equal time, somebody in charge, somebody who decides. Say, "You have just invented the debate." """.strip(),
'presentation':"""Step 1: Meaning. A debate is a formal contest of arguments between two sides on one statement, the motion. A motion is a clear statement that sensible people can support or oppose. The proposers (the affirmative side) support it, the opposers (the negative side) speak against it. Which of these is a good motion? "Football" (No, it is only a topic.) "Is day school good?" (No, it is a question.) "Day school is better than boarding school." (Yes.)

Step 2: The people and their places. Set up the room as in Figure 1.
Chairperson: opens, introduces speakers, keeps order, closes.
Timekeeper: rings once when one minute is left, twice when time is up.
Judges (three or five): give marks and do not speak during the debate.
Main speaker and second speaker on each side.
Audience: listens and claps politely, also for the other side.

Step 3: The order. Write it on the board.
1. The chairperson reads the motion.
2. Main speaker, proposing. 3. Main speaker, opposing.
4. Second speaker, proposing. 5. Second speaker, opposing.
6. Short pause; then one speaker of each side answers the other side, the opposing side first. No new points here.
7. The judges announce marks and winner.
Opening of a speech: "Mr Chairman (or Madam Chairperson), panel of judges, accurate timekeeper, my worthy opponents, fellow students, good day. I am Hadiza Bello, and I am here to support the motion that ..."
Closing: "With these points I hope I have convinced you that ... Thank you."

Step 4: The elements of a strong speech. Matter: what you say, true points with reasons and examples. Manner: how you say it, loud and clear, with eye contact and without reading every word. Method: the order, opening, two or three points, conclusion, within the time.
End of the first period.

Step 5: Prepare. Two teams collect points on the motion for eight minutes and write key words on a small paper. For day school: help at home, parents see the child every day, lower cost. For boarding school: fixed hours for study, no long journey, learning to live with others. Each team also guesses the best point of the other side and plans an answer. The rest of the class draws the mark sheet: matter 10, manner 5, method 5, rebuttal 5, total 25.

Step 6: Hold the debate. Main speakers have two minutes, all others one. The audience marks as well as the judges. Add up. Example: matter 7, manner 4, method 3, rebuttal 4 makes 18 out of 25. The chief judge gives the result, praises one thing on each side and gives one piece of advice. The teams shake hands.

Board summary:
Debate: a formal contest of arguments between two sides on a motion.
Motion: a statement that can be supported or opposed.
Proposers support it; opposers speak against it.
People: chairperson, timekeeper, judges, speakers, audience (Figure 1).
Order: motion, main speakers, second speakers, answers to the other side, result.
Elements: matter (points, reasons, examples), manner (voice, eye contact, respect), method (order and time).
Mark sheet: matter 10, manner 5, method 5, rebuttal 5, total 25.
Opening: Mr Chairman, panel of judges, accurate timekeeper, fellow students, ...""",
'evaluation':"""1. What is a debate?
2. Why is "The harmattan" not a motion?
3. State one duty each of the chairperson and the timekeeper.
4. Who speaks directly after the main speaker of the proposing side?
5. Explain matter, manner and method.
6. A speaker has matter 8, manner 3, method 4 and rebuttal 2. What is the total out of 25?
7. May a speaker bring a new point in the last answer to the other side?
Answers:
1. A formal contest of arguments between two sides on a motion.
2. It is only a topic; it says nothing that can be supported or opposed.
3. The chairperson opens, introduces speakers, keeps order and closes. The timekeeper rings the bell for the time.
4. The main speaker of the opposing side.
5. Matter is what is said, manner is how it is said, method is the order and the use of the time.
6. 17
7. No.""",
'conclusion':'Ask one student from the losing side to name the best point of the winners. Remind the class that speakers may be given the side they do not agree with. Whoever can defend it has learnt to see with the eyes of another person.',
'assignment':"""1. Write the opening paragraph and the closing sentence of a speech for or against this motion: "Motorcycles should not be allowed in the centre of towns."
2. Write two points with reasons and examples for the side you chose, and one point of the other side with your answer to it.
3. Turn these topics into motions: (a) pocket money (b) school uniform.
Answers:
3. Examples: (a) Parents should not give pocket money to students. (b) Every school should have a uniform."""})
Y.new(3,2,[ST],{'topic':'Structural Types of Sentences','subtopic':'Simple, compound and complex sentences','minutes':40,
'objectives':"""By the end of the lesson, students should be able to:
1. tell a main clause from a subordinate clause
2. describe simple, compound and complex sentences
3. identify the type of a sentence by counting its clauses
4. join short sentences into compound and complex sentences""",
'materials':'Chalkboard, Figure 1, paper strips with the clauses used in Step 5.',
'previous_knowledge':'Students know subjects, verbs and conjunctions such as and, but, because, although and when, and the four types of sentences by function.',
'introduction':"""Read this in a tired voice: "I woke up. It was dark. The cock crowed. I got up. I was sleepy. I washed. I felt better." Ask, "What is wrong with my story? Every sentence is correct!" (It jumps like a goat.) Then read: "When the cock crowed, it was still dark. I got up although I was sleepy, and after I had washed I felt better." Ask which one is pleasanter to hear, and why.""",
'presentation':"""Step 1: Two kinds of clauses. A clause is a group of words with a subject and a verb. A main clause makes complete sense alone: "the farmer sold his goats". A subordinate clause has a subject and a verb too, but it leaves us waiting: "because the rains had failed". Say the second one, stop, and let the class ask, "So what happened?" Words that begin a subordinate clause: because, although, when, while, if, unless, until, before, after, who, which, that.

Step 2: Simple sentence: one main clause. "The farmer sold his goats." It can be long and still be simple: "Early in the morning the old farmer from Zuru sold his five fat goats at the market." Count the verbs that go with a subject: only one, sold. Two subjects or two verbs with the same subject do not change this: "Ada and Obi danced." "Ada sang and danced."

Step 3: Compound sentence: two or more main clauses, joined by and, but, or, so or yet. Each part could stand alone.
"The farmer sold his goats, but he kept the sheep."
"Hurry up, or we shall miss the boat."
Test: put a full stop in place of the link. If both parts are complete, the sentence is compound.

Step 4: Complex sentence: one main clause and one or more subordinate clauses.
"The farmer sold his goats because the rains had failed."
"The woman who bought them lives in Yelwa." Here the subordinate clause stands in the middle.
When the subordinate clause comes first, put a comma after it: "Because the rains had failed, the farmer sold his goats." Draw Figure 1 and let students point to the clauses.
Take care: a subordinate clause alone is not a sentence. "When we got home." is a mistake in writing.

Step 5: Join the strips. Pairs join these in two ways, first as a compound, then as a complex sentence.
"The bridge was broken." "We crossed in a canoe." (The bridge was broken, so we crossed in a canoe. / We crossed in a canoe because the bridge was broken.)
"Zainab was ill." "She came to school." (Zainab was ill, but she came to school. / Although Zainab was ill, she came to school.)

Step 6: Which type? Students show one finger for simple, two for compound, three for complex: "The lamp fell and broke." (1) "The lamp fell, and the room became dark." (2) "The lamp fell when the cat jumped." (3) "I know the man who repairs lamps." (3) End with advice: good writers mix all three. A short simple sentence after a long one is strong.

Board summary:
Clause: a group of words with a subject and a verb.
Main clause: makes sense alone. Subordinate clause: cannot stand alone.
1. Simple sentence: one main clause. The farmer sold his goats.
2. Compound sentence: two or more main clauses joined by and, but, or, so, yet. The farmer sold his goats, but he kept the sheep.
3. Complex sentence: a main clause and one or more subordinate clauses. The farmer sold his goats because the rains had failed.
Comma when the subordinate clause comes first: Because the rains had failed, the farmer sold his goats.
Mix the three types in your writing.""",
'evaluation':"""1. What is the difference between a main clause and a subordinate clause?
2. Define a compound sentence.
3. Name the type: (a) My uncle and his sons built a boat. (b) We waited until the rain stopped. (c) The bell rang, so we went in.
4. Underline the subordinate clause: "If you heat ice, it melts."
5. Join to make a complex sentence with "although": "The road was bad. The driver did not complain."
6. What is wrong with this? "Because she was late."
Answers:
1. A main clause makes sense alone; a subordinate clause does not.
2. A sentence with two or more main clauses joined by a word such as and, but, or, so.
3. (a) simple (b) complex (c) compound
4. If you heat ice
5. Although the road was bad, the driver did not complain. (Or: The driver did not complain although the road was bad.)
6. It is only a subordinate clause. A main clause is missing, for example: She ran because she was late.""",
'conclusion':'Go back to the story with the jumping sentences. Let the class improve it once more in their own way and name the type of each new sentence. Ask them to look at their last composition and count: are all their sentences of one type?',
'assignment':"""1. Name the type of each sentence: (a) The boy who lost his cap is crying. (b) Kano is a very old city in the north of Nigeria. (c) You can stay here or you can come with us. (d) After the match the players drank zobo and rested.
2. Join as told: (a) The hen saw the hawk. It called its chicks. (when) (b) Musa likes yam. His brother prefers rice. (but) (c) That is the girl. She won the prize. (who)
3. Write a paragraph of eight sentences on "A power cut in the evening". Use all three types and write S, Cd or Cx over each sentence.
Answers:
1. (a) complex (b) simple (c) compound (d) simple
2. (a) When the hen saw the hawk, it called its chicks. (b) Musa likes yam, but his brother prefers rice. (c) That is the girl who won the prize."""})
Y.new(3,4,[OS],{'topic':'Oral Summary','subtopic':'Listening to a talk and giving it back in one minute','minutes':40,
'objectives':"""By the end of the lesson, students should be able to:
1. explain what an oral summary is and when it is needed
2. pick out the main points of a talk with five questions
3. use signal words and reporting verbs in a spoken summary
4. summarise a heard talk aloud in about one minute""",
'materials':'The talk below for the teacher to read (students must not see it), Figure 1 on the board, a watch.',
'previous_knowledge':'Students can take notes from a talk, know the steps of a written summary and can change statements into indirect speech.',
'introduction':"""Say, "Your friend was absent yesterday. She meets you at the gate and the bell will ring in one minute. She asks: What did we do in English?" Let two students try. The class listens with two questions: Did she get everything important? Did she get anything she did not need? Point out that we give such summaries every day: after a meeting, a sermon, a match or a visit to the doctor.""",
'presentation':"""Step 1: What it is. In an oral summary we tell the main points of something we have heard or read, aloud, shortly and in our own words. The listener cannot turn back the page, so we need a clear order and short sentences. We do not read from a paper; we look at the listener.

Step 2: Five questions. Draw the hand of Figure 1. Each finger is a question. A talk may not answer all five, but we ask them all.

Step 3: Listen. Read the talk once with pencils down and a second time while students write key words, not more than fifteen.
"Good morning. I am Mrs Ekaette Udo, and I want to tell you how our village got a library. Fifteen years ago the children of Ikot Obong had nothing to read after school. Most of them, I must say, were very good at climbing my mango tree. One day I put twelve old books into a fish basket and hung it on a branch. I wrote on a piece of carton: Take one, bring it back. My husband laughed and said that the goats would read them first. But the books came back, and strangers added new ones. When the basket was full, the carpenter made a shelf. Then the church lent us a room. Today we have more than four hundred books, and three girls who learnt to love reading there have become teachers. So I say to you: do not wait until you have a building. Begin with a basket."

Step 4: Choose. Ask the five questions and let students answer from their notes.
Who? Mrs Udo. What? She started a village library. Where and when? In Ikot Obong, fifteen years ago. Why? The children had nothing to read. Result? From twelve books in a basket to a room with over four hundred; three girls are teachers now. Her message: begin with little.
What do we drop? The mango climbers, the husband's joke, the words on the carton.

Step 5: Speak. Give the language:
Opening: "The speaker, ..., told us how ..."
Middle: first, then, after that, in the end. "She explained that ..." "She said that ..."
Closing: "Her main message was that ..."
Model: "The speaker, Mrs Udo, told us how her village got a library. She said that the children had nothing to read, so fifteen years ago she hung a basket with twelve old books in a tree. People returned them and added more. Now there is a room with over four hundred books. Her main message was that we should begin with what we have." It is less than half as long as the talk.

Step 6: Practise. In pairs, each student summarises the talk in his or her own words in one minute. The partner holds up a finger for each of the five questions that is answered. Then two students speak before the class. Check: all points, good order, own words, no jokes or small details, eyes on the listeners.

Board summary:
Oral summary: telling the main points of a talk or text aloud, shortly and in our own words.
Five questions (Figure 1): Who? What? Where and when? Why? What was the result?
Steps: listen, write key words, choose the main points, put them in order, speak.
Opening: The speaker told us how ...
Middle: first, then, in the end; she explained that ...
Closing: Her main message was that ...
Leave out jokes, examples and small details.
Look at the listeners, speak clearly, do not read. About one minute.""",
'evaluation':"""1. What is an oral summary?
2. Why must a spoken summary have short sentences and a clear order?
3. Name the five questions that help us to find the main points.
4. Why did Mrs Udo hang a basket in the tree?
5. Which of these must be left out: (a) the number of books today (b) the husband's joke about the goats?
6. Finish the closing sentence: "Her main message was that ..."
7. Change into a sentence for a summary: "I want to tell you how our village got a library," said Mrs Udo.
Answers:
1. Telling the main points of something heard or read aloud, shortly and in our own words.
2. The listener cannot go back and read it again.
3. Who? What? Where and when? Why? What was the result?
4. She wanted to give the children books to read after school.
5. (b)
6. Example: ... we should begin with what we have and not wait for a building.
7. Example: Mrs Udo told us how her village had got a library.""",
'conclusion':'Return to the friend at the gate. One student summarises this lesson for her in one minute while the class counts the fingers. Ask everybody to use the skill at home today: "Tell your family in one minute what Mrs Udo did."',
'assignment':"""1. Listen to a sermon, a talk, a radio programme or a story of an older person. Write not more than fifteen key words. Practise a summary of one minute and be ready to give it in class.
2. Write the opening and the closing sentence of a summary of a talk by a nurse on clean hands.
3. Say which of these belong in a summary of a talk about a flood: (a) The river rose in one night. (b) The speaker wore a green cap. (c) Forty houses were damaged. (d) My uncle also has a boat. (e) People should not build close to the river.
Answers:
2. Example: The speaker, a nurse, told us why clean hands are important. Her main message was that we should wash our hands with soap before we eat and after we use the toilet.
3. (a), (c) and (e)"""})
Y.new(3,8,[WD],{'topic':'Writing Dialogues','subtopic':'Two people, two voices, one problem','minutes':40,
'objectives':"""By the end of the lesson, students should be able to:
1. explain what a written dialogue is
2. set out a dialogue as in a play
3. make two characters sound different
4. write a dialogue of twelve lines with a problem and an end""",
'materials':'Figure 1 on the board, the model dialogue below on the board or on cardboard.',
'previous_knowledge':'Students know dialogue, stage directions and conflict from the lesson on drama, and interjections and question tags.',
'introduction':"""Let two students talk in front of the class for half a minute about yesterday evening. Write down exactly what they say, with every "erm" and "you know". Read it out. After the laughter ask, "Would you pay to watch this on a stage?" Real talk wanders. A written dialogue only looks like real talk; every line has work to do.""",
'presentation':"""Step 1: What it is. A dialogue is a conversation between two or more people, written down word for word. We use it in plays, skits, stories and in the examination. A good dialogue does three things: it shows what the people are like, it shows a problem, and it moves towards an end.

Step 2: The layout. Draw Figure 1. Write a title and a line that tells the place. Put the speaker's name at the left with a colon. Begin a new line for every speaker. Do not use quotation marks. Put actions and feelings in brackets, in few words and in the present tense: (shaking his head).

Step 3: Read the model with two voices.
"The Late Shoes
(A shoemaker's shed. ALIYU is polishing a sandal. MRS OBI enters.)
MRS OBI: Good afternoon, Aliyu. I have come for my brown shoes.
ALIYU: Ah! Welcome, Madam. Sit down, please. How is the family?
MRS OBI: The family is fine. The shoes, Aliyu?
ALIYU: The shoes are ... almost ready, Madam.
MRS OBI: You said that on Monday. Today is Thursday, isn't it?
ALIYU: (looking at the floor) I ran out of glue, Madam. I should have sent you a message.
MRS OBI: Yes, you should. My sister's wedding is tomorrow, and I have no other shoes.
ALIYU: Then I will work tonight and bring them to your house by seven o'clock.
MRS OBI: And if you don't come?
ALIYU: Then you may dance in mine, Madam!
MRS OBI: (laughing) Seven o'clock, Aliyu. Not one minute later."

Step 4: What makes it work? Ask and collect.
Who wants what? (She wants her shoes; he wants to hide that they are not ready.)
How do we know that he is ashamed? (He greets too long, he stops in the line, he looks at the floor.)
How do they speak? (She: short and direct. He: polite and soft.) If we cover the names, can we still tell who speaks?
What turns the talk? (He tells the truth and makes a plan.)
Which small words make it sound natural? (Ah, isn't it, don't, And if ...?)

Step 5: Repair a dead dialogue. Write: "A: Hello. B: Hello. A: How are you? B: I am fine. A: I am also fine. B: Goodbye." Ask what is wrong. (No names, no problem, both sound the same.) Give B a secret: he has lost A's football. The class rewrites it in six lines on the board.

Step 6: Write. In pairs, students choose a situation: a daughter wants to join the football team and her father worries about her school work; a passenger has given too much money and the conductor has no change; a new student has taken another student's seat. First they answer: Who wants what? How does it end? Then each writes one speaker's lines, passing the paper to and fro, twelve lines in all.

Board summary:
Dialogue: a conversation written down word for word.
Layout (Figure 1): title; place in brackets; name and colon; a new line for each speaker; actions in brackets; no quotation marks.
Before writing ask: Who are they? Who wants what? What is the problem? How does it end?
Make the voices different: one short and direct, one polite and soft.
Make it natural: short forms, questions, tags, interjections.
Every line must show a character or move the problem on. Leave out empty greetings.""",
'evaluation':"""1. What is a dialogue?
2. What do we write in brackets?
3. How does the reader know who is speaking?
4. What is the problem in "The Late Shoes"?
5. Give one thing in the dialogue that shows that Aliyu is ashamed.
6. Set out as a dialogue: Kemi asks the driver if this bus goes to Ilorin. The driver answers that it does and tells her to hurry.
Answers:
1. A conversation between two or more people, written down word for word.
2. The place, actions and feelings.
3. The speaker's name stands at the left with a colon, and each speaker has a new line.
4. The shoes are not ready although Mrs Obi needs them for a wedding the next day.
5. Any one: he looks at the floor; he asks about the family first; he does not finish his sentence.
6. Example: KEMI: Does this bus go to Ilorin? DRIVER: Yes, it does. Hurry up! (each speaker on a new line)""",
'conclusion':'Two pairs read their dialogues with feeling, without saying the names of the speakers. The class guesses who is who, what each one wants and where the talk turns. Praise lines that show a character in few words.',
'assignment':"""1. Write a clean copy of your dialogue with title, place and stage directions.
2. Write a dialogue of twelve lines between a mother and a son who has given away his lunch every day for a week. Decide first why he did it.
3. Rewrite as natural talk: (a) "I do not know where the key is." (b) "You are going to the farm. Is that not so?"
Answers:
3. Examples: (a) "Hm, I don't know where the key is." (b) "You're going to the farm, aren't you?" """.strip()})
Y.adapt(K+'3-10',3,9,[PL],{'previous_knowledge':'Students know dialogue, stage directions, act, scene, costume, props, tragedy and comedy from the first lesson on drama this term and have written a dialogue.',
'conclusion':[('Finish the year of literature by naming one short story, one poem and one play scene that students liked, and why.','Finish by asking which of the scenes read in class this term students liked best, and why.')]})
Y.new(3,10,[SK],{'topic':'Skit-making','subtopic':'A short play against cultism, bullying or cheating, or for respect and service','minutes':80,
'objectives':"""By the end of the lesson, students should be able to:
1. explain what a skit is and how it differs from a full play
2. plan a skit with a message, characters, a problem and a turning point
3. write and rehearse a skit of about three minutes in a group
4. perform it and judge the skits of others fairly""",
'materials':'Figure 1 on the board, simple props from the classroom (a chair, a book, a cap, a piece of paper), chalk for the stage. No sticks, knives or toy weapons. This is a double period.',
'previous_knowledge':'Students can write a dialogue, know the stage and its parts and have acted a scene.',
'introduction':"""Tell the class, "I could talk for forty minutes about cheating in examinations, and you would sleep. Or two of you could show it to us in three minutes." Ask, "Which one would you still remember next month? Why?" Collect: we see faces, we laugh, we ask ourselves what we would do. Tell them that today they are writers, actors and judges of their own small plays.""",
'presentation':"""Step 1: What a skit is. A skit is a very short play with one place, two to five characters, one problem and one clear message. It lasts two to five minutes and is often funny, even when the matter is serious. A full play has acts and many events.

Step 2: Choose the message. Let the class say what each subject means.
Cultism: secret groups that force and harm their members and others.
Bullying: hurting or frightening somebody weaker again and again.
Examination malpractice: cheating before, during or after an examination.
Respect: treating every person with care, whether old or young, rich or poor.
Community service: work done for all without pay.
Write the message as one sentence: "A person who refuses to cheat keeps his honour."

Step 3: The plan. Draw Figure 1 with four boxes and fill it in for the model: the start (two friends before a test), the problem (one has a paper with answers), the turning point (the other refuses and offers help), the end (what follows).

Step 4: Read the model.
"The Small Paper
(Outside a classroom. EFE is walking up and down. SADIQ runs in, holding a small folded paper.)
SADIQ: Good news! All the answers. Only you and I will know.
EFE: (without taking it) And my mark, will it know that it is not mine?
SADIQ: Ah, don't preach. Do you want to fail?
EFE: I am afraid of failing. (He sighs.) But I am more afraid of that paper.
SADIQ: Then I will use it alone.
EFE: Sadiq, which part don't you understand?
SADIQ: (softly) All of it. The fractions.
EFE: We have twenty minutes. Sit down. A half is ... (He draws on the ground.)
(The bell rings. SADIQ tears the paper and drops it into the bin.)
SADIQ: If I get four out of ten, will you laugh?
EFE: Yes. And tomorrow we shall make it six."
Ask, "Where is the turning point?" (when Efe asks which part he does not understand) "Is the message spoken like a sermon?" (No, we see it.)
End of the first period.

Step 5: Write and rehearse. Groups of five choose a subject and share the work: two or three actors, a writer, a director. Ten minutes to plan and write ten to fourteen lines, eight minutes to rehearse. Rules for all groups: no real names and nobody the class can recognise; no hitting, only signs of it; nothing that makes a bully or a secret group look strong or exciting; no secret signs or songs; the person who is hurt gets help from an adult in the end.

Step 6: Perform and judge. Each group has three minutes. The class judges four things, five marks each: message clear, dialogue natural, voices heard, stage well used; total 20. After every skit ask, "What would you have done? Whom could the person have told?" Name the people in your school: class teacher, counsellor, principal, a parent.

Board summary:
Skit: a very short play with one place, few characters, one problem and one message (two to five minutes).
Plan (Figure 1): start, problem, turning point, end.
Write the message in one sentence, but show it; do not preach.
Rules: no real names, no real hitting, nothing that praises wrong, help comes in the end.
Work in the group: writer, director, actors.
Marks: message 5, dialogue 5, voices 5, stage 5, total 20.
If somebody bullies you or asks you to join a secret group, refuse, go away and tell an adult you trust at once.""",
'evaluation':"""1. What is a skit?
2. Give two differences between a skit and a full play.
3. Name the four parts of the plan of a skit.
4. What is the message of "The Small Paper"?
5. Why should a skit against bullying not use the name of a real student?
6. What should a student do who is asked to join a secret group?
Answers:
1. A very short play with few characters, one problem and one clear message.
2. Any two: a skit is shorter; it has one place; it has few characters; it has one problem and no acts.
3. Start, problem, turning point, end.
4. Example: It is better to learn and get an honest mark than to cheat.
5. It would shame or hurt that person and would be bullying itself.
6. Refuse, go away and tell a parent, a teacher or another trusted adult at once.""",
'conclusion':'Announce the marks and let every group hear one thing that was strong. Choose with the class one skit to be shown on the assembly ground. Close the year of English by asking each student for one thing he or she can now do better than in the first week: read, write, speak or listen.',
'assignment':"""1. Write a clean copy of your skit with title, place, names and stage directions.
2. Plan a second skit on respect or community service. Fill in the four boxes and write the message in one sentence.
3. Write a paragraph of eight sentences: "What a good friend does when somebody is bullied"."""},
care='Read this first: a student in the class may be a victim, or may have been asked to join a cult group. Never ask who it is. Allow no violence, signs or songs of such groups. If a student comes to you afterwards, listen, promise no secrecy and go to the counsellor or principal the same day.')
Y.save()
S=Set('j2-english-2025');I='j2-english-2025-'
F=Figure()
F.table([['Type','What it does','Example'],['Declarative','states','The door is open.'],['Interrogative','asks','Is the door open?'],['Imperative','orders, requests, advises','Open the door.'],['Exclamatory','shows strong feeling','How wide that door is!']],align='start',widths=[2.3,2.7,4.1],w=390,x=5)
S.add(I+'1-09',1,F,'Four types of sentences by function','A table with four rows. Declarative states: The door is open. Interrogative asks: Is the door open? Imperative orders, requests or advises: Open the door. Exclamatory shows strong feeling: How wide that door is!')
F=Figure()
def seat(x,y,t,w=92,h=34,f='lblue'):F.rect(x-w/2,y-h/2,w,h,r=5,fill=f);F.text(x,y,t,size=13.5,halo=False)
seat(200,26,'Chairperson',110);seat(320,26,'Timekeeper',100,34,'lgrey')
seat(66,92,'main speaker\nopposing',108,42,'lred') if 0 else None
F.text(66,66,'PROPOSING',bold=True);F.text(334,66,'OPPOSING',bold=True)
seat(66,98,'main speaker',108);seat(66,142,'second speaker',116);seat(334,98,'main speaker',108,34,'lgreen');seat(334,142,'second speaker',116,34,'lgreen')
F.circle(200,112,17,fill='white');F.text(200,142,'person who\nis speaking'.replace('\n',' '),size=13) if 0 else F.text(200,144,'the speaker',size=13.5)
F.arrow(200,162,200,186);
for i in range(3):F.circle(140+i*60,206,12,fill='mgrey')
F.text(200,230,'judges')
for r in range(2):
    for i in range(11):F.circle(40+i*32,258+r*24,8,fill='white')
F.text(200,304,'audience')
S.add(I+'2-09',1,F,'The seating in a debate','A room seen from above. The chairperson sits in front with the timekeeper beside. The proposing side is on the left, the opposing side on the right, the speaker stands in the middle and faces the judges and the audience.')
F=Figure()
def cl(x,y,w,t,sub=False):F.rect(x,y,w,30,r=4,fill='lgreen' if sub else 'lblue',dash=sub);F.text(x+w/2,y+15,t,size=14,halo=False)
F.text(10,14,'SIMPLE: one main clause',anchor='start',bold=True);cl(10,26,184,'The farmer sold his goats.')
F.text(10,82,'COMPOUND: two main clauses',anchor='start',bold=True);cl(10,94,168,'The farmer sold his goats,');F.text(198,109,'but',bold=True);cl(218,94,140,'he kept the sheep.')
F.text(10,150,'COMPLEX: main clause + subordinate clause',anchor='start',bold=True);cl(10,162,164,'The farmer sold his goats');cl(182,162,206,'because the rains had failed.',True)
F.rect(10,210,24,16,fill='lblue');F.text(42,218,'main clause',anchor='start');F.rect(160,210,24,16,fill='lgreen',dash=True);F.text(192,218,'subordinate clause',anchor='start')
S.add(I+'3-02',1,F,'Three structures of sentences','Clauses in boxes. Simple: one main clause. Compound: two main clauses joined by but. Complex: a main clause and, in a broken frame, a subordinate clause that begins with because.')
F=Figure()
# hand seen from the back: palm and five fingers
F.path('M150 250 C132 214 128 186 134 160 L104 122 C94 106 112 92 124 106 L150 136 L148 62 C148 44 172 44 173 62 L177 126 L183 46 C184 28 208 28 208 46 L207 126 L219 56 C222 40 244 43 242 60 L233 134 L252 92 C260 77 280 86 274 102 L250 168 C246 204 240 226 236 250 Z',fill='lred')
for t,px,py,tx,ty in(('Who?',108,104,46,84),('What?',160,56,92,26),('Where and\nwhen?',196,40,206,4),('Why?',232,52,300,26),('What was\nthe result?',268,94,346,84)):
    F.line(px,py,tx+(22 if tx<px-20 else (-26 if tx>px+20 else 0)),ty+(4 if tx!=206 else 14),w=1.3);F.text(tx,ty,t,bold=True)
F.text(192,200,'main\nmessage',halo=False)
S.add(I+'3-04',1,F,'Five fingers, five questions','A hand. The five fingers ask: Who? What? Where and when? Why? What was the result? In the palm stands the main message.')
F=Figure()
F.rect(50,8,340,262,fill='white')
F.text(214,28,'The Late Shoes',bold=True,size=16);F.text(66,54,"(A shoemaker's shed. ALIYU is polishing",anchor='start');F.text(66,72,'a sandal. MRS OBI enters.)',anchor='start')
for y,n,a in((102,'MRS OBI:',('The shoes, Aliyu?',)),(132,'ALIYU:',('The shoes are ... almost ready,','Madam.')),(180,'MRS OBI:',('You said that on Monday.',)),(210,'ALIYU:',('(looking at the floor) I ran out','of glue, Madam.'))):
    F.text(66,y,n,anchor='start',bold=True)
    for k,q in enumerate(a):F.text(142,y+k*18,q,anchor='start')
for n,y in((1,28),(2,62),(3,102),(4,132),(5,210)):F.circle(26,y,12,fill='lblue');F.text(26,y,str(n),bold=True,halo=False);F.line(38,y,50,y,w=1.4)
F.text(200,290,'1 title   2 place   3 name and colon',size=13.5);F.text(200,310,'4 new speaker, new line   5 action in brackets',size=13.5)
S.add(I+'3-08',1,F,'The page of a dialogue','A page with the title The Late Shoes, the place in brackets, names with a colon at the left and a new line for each speaker. Numbers 1 to 5 mark title, place, name and colon, new line and action in brackets.')
F=Figure()
for k,(t,q,e) in enumerate((('1 START','Who? Where?','two friends\nbefore a test'),('2 PROBLEM','What goes wrong?','a paper with\nthe answers'),('3 TURNING POINT','What changes?','he refuses and\noffers to help'),('4 END','What follows?','the paper goes\ninto the bin'))):
    x=10+(k%2)*204;y=10+(k//2)*132;F.rect(x,y,176,108,r=6,fill='lblue' if k!=2 else 'lred');F.text(x+88,y+18,t,bold=True,halo=False);F.text(x+88,y+40,q,halo=False);F.line(x+16,y+54,x+160,y+54,w=1.2);F.text(x+88,y+80,e,halo=False)
F.arrow(188,64,212,64);F.arrow(212,122,188,140);F.arrow(188,196,212,196)
S.add(I+'3-10',1,F,'The plan of a skit in four boxes','Four boxes joined by arrows: start, who and where; problem, what goes wrong; turning point, what changes; end, what follows. Each has a line from the model The Small Paper.')
S.save()
assert 7+4+3+4==18 and 8+3+4+2==17 and 10+5+5+5==25
