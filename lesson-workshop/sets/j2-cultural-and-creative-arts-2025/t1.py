from base import *
EARLY=parse('''
@topic Early Forms of Music
@subtopic Early music in Africa, Egypt, Greece, Rome and the Arab world
@minutes 40
@objectives
explain how we can know about music that nobody recorded.
describe one feature of early music in Africa, Egypt, Greece, Rome and the Arab world.
match seven early instruments with their homes.
explain with a string why a shorter string gives a higher note.
@materials A rubber band or string on a box, a ruler, a bottle with seeds, a paper tube, chalkboard, map of Africa and Europe if available.
@previous_knowledge Students know the four families of instruments and features of traditional Nigerian music.
@introduction Cover your mouth with a paper tube and blow one long, low note. "Imagine that this horn is found in the ground in two thousand years. What will the finder know about our song?" Students decide: that we blew horns, perhaps how high the note was, but not the tune. Say, "Today we are the finders."
@presentation Step 1: The detectives. Sound leaves no trace, so we search for other signs: instruments in graves, pictures on walls, carvings and castings, old books, and living tradition. Ask which sign tells us most about the tune itself. Written music does, but it is very rare before about a thousand years ago.

Step 2: Five early worlds. Draw Figure 1 and visit one after another.
Africa south of the Sahara: drums, gongs, rattles, horns and voices. Music belonged to work, worship and court and was handed down by ear. Call and response and several rhythms at once are still its strong signs.
Egypt, from about 3000 BC: wall pictures in graves show singers with harps, flutes, double pipes and clapping hands. A rattle of metal, the sistrum, was used in temples. No written tunes from the old kingdoms are known.
Greece, about 700 BC to 200 AD: singers played the lyre, strings stretched between two arms and a bar, and the aulos, a double pipe with reeds. Greek thinkers studied the numbers in music. A short song cut in a gravestone, the song of Seikilos from the 1st or 2nd century AD, is the oldest complete tune that we can still sing.
Rome: the Romans took over much from the Greeks. Loud brass instruments such as the straight tuba and the curved cornu gave signals to soldiers. A water organ played at public shows.
Arab world, from about the 7th century AD: singers were accompanied by the oud, a lute with a round back. Scholars such as al-Farabi, who died about 950, wrote large books on music. From the Arab world the lute came to Europe.

Step 3: Roads of music. Trade and travel carried instruments as well as goods. The oud became the lute of Europe. In the Sahel long trumpets and reed pipes such as kakaki and algaita have relatives in North Africa. Nobody made music alone; peoples learnt from one another, and Africa gave as well as took.

Step 4: The string test. Stretch the rubber band over the box. Pluck it, then press it in the middle and pluck one half. The half sounds higher: it is the same note one octave up. The Greeks knew this rule: half the length gives the octave, two thirds give the fifth. A string is 60 cm long. Octave: 60 ÷ 2 = 30 cm. Fifth: 60 ÷ 3 × 2 = 40 cm.

Step 5: Sort. Call out seven names: sistrum, lyre, cornu, oud, aulos, kakaki, ekwe. Students point to the part of the drawing or the map and show with the hands how it is played.

Board summary:
Sources: old instruments, pictures, carvings, books, living tradition.
Africa: voices, drums, gongs, horns; by ear; call and response; several rhythms.
Egypt: harp, flute, double pipe, sistrum (metal rattle); pictures in graves.
Greece: lyre, aulos (double pipe with reeds); numbers in music; song of Seikilos, the oldest complete tune.
Rome: tuba and cornu for signals; water organ.
Arab world: oud; books on music, e.g. by al-Farabi.
String 60 cm: octave 30 cm, fifth 40 cm.
Drawing: instruments of five early worlds (Figure 1).
@evaluation
1. Name three signs that tell us about early music.
2. From which early world do these come? (a) lyre (b) sistrum (c) oud (d) cornu
3. Why is the song of Seikilos important?
4. State two features of early African music that are still alive.
5. For what did the Romans use brass instruments?
6. A string is 90 cm long. How long is the part that gives (a) the octave (b) the fifth?
Answers:
1. Any three: old instruments, pictures, carvings, books, living tradition.
2. (a) Greece (b) Egypt (c) Arab world (d) Rome
3. It is the oldest complete tune that we can still sing.
4. Any two: call and response, several rhythms at once, handing down by ear, music as part of life.
5. To give signals to soldiers and at public shows.
6. (a) 90 ÷ 2 = 45 cm (b) 90 ÷ 3 × 2 = 60 cm
@conclusion Five rows are the five worlds. At your sign each row makes its sound: drums on the desk, a plucked harp, a soft pipe, a horn signal, the strings of the oud. Let them enter one by one until an orchestra of five thousand years is playing. Stop with one hand.
@assignment
1. Make a table: early world, instrument, how it is played, where it was used.
2. Draw one of the instruments and write to which of the four families it belongs.
3. Do the string test at home with a rubber band and a box. Write what you heard at one half and at one quarter of the length.
4. What signs of our music will people find in two thousand years? Write five sentences.
''')
assert 60/2==30 and 60/3*2==40 and 90/2==45 and 90/3*2==60
