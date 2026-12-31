# Ready-made lesson notes: how each file looks
File: /work/ln/out/<level>-<subject>.json, level p1..p6, j1..j3, s1..s3; subject a short slug (maths, english, basic-science).
{"level":"JSS 1","subject":"Mathematics","names":["Mathematics","General Mathematics","Maths"],"notes":[ ... ]}
names = what Nigerian schools call this subject (used to match a school's own subject).
One note = one week: at least weeks 1 to 10 of terms 1, 2 and 3 (30 notes; week 11 is for revision and may be left out). Order: how Nigerian schemes of work usually go, easy to hard.
{"id":"j1-maths-1-01" (level-subject-term-week),"term":1,"week":1,"topic":"...","subtopic":"...","minutes":40,
 "covers":["curriculum items this note covers, words of nerdc-curriculum.json; empty list if none"],
 "objectives":"By the end of the lesson, students should be able to:\n1. ...","materials":"...","previous_knowledge":"...","introduction":"...",
 "presentation":"Step 1: Title. ...\nStep 2: ...\n...\nBoard summary:\n...","evaluation":"1. ...\n...\nAnswers:\n1. ...","conclusion":"...","assignment":"1. ..."}
All values are plain text with \n for new lines: no Markdown, HTML, LaTeX, long dashes. Maths in plain signs: x², √, ×, ÷, ≤, 3/4, 2⁵, H₂O. Tables as short lines.
Rules
- A teacher who never saw the topic can teach from it as it stands. Presentation 280 to 600 words: real content (definitions, facts, worked examples with every line of working, what the teacher says and asks, what pupils do), not "the teacher explains the topic". Board summary = what pupils copy into their notebooks (80 to 200 words).
- Objectives can be measured (state, calculate, draw), match the presentation and the evaluation. Evaluation 5 to 7 questions with answers. Assignment 3 to 5 tasks that need no internet, with "Answers:" for the teacher where there is one right answer.
- Correct for the class level in Nigeria; language for the age (Primary 1 very simple, pupils; secondary: students). Nigerian names, places, foods, naira, mixed regions and religions. Cheap materials a school without power or a lab has; safety where there is an experiment.
- Original words of your own: copy nothing from textbooks, websites or examination papers; name no book, page number, company or living person. No poems or passages of others: write your own short passage. No facts you are unsure of; no figures that go out of date (or say "about" and the year).
- Two neighbouring notes do not repeat each other. Introductions differ (question, story, object, quick quiz, game).

# Diagrams (from now on part of every set)
Where a good teacher would draw on the board, the note has a figure: shapes, graphs, number lines, charts, circuits, cells, organs, apparatus, tools, cycles, food webs, flow charts, layouts, tables. Maths, science, technology, geography, art: about 12 to 25 figures per set of 30 notes; other subjects 4 to 12. No decoration: a figure teaches something the words cannot. At most 3 per note. The topic decides, not an even spread: geometry, statistics, cells, organs and apparatus 2 or 3 in a note, numbers and algebra 0 or 1. The numbers are a guide: more is right in geometry, biology and economics when every figure is used in the text. Where the text says "draw" and the teacher needs a pattern, there must be a figure. Never a likeness of a real person.
In the note: "figures":[{"n":1,"title":"Factors of 24 and 36","alt":"one or two sentences that say what is seen"}] and the text of presentation (or evaluation, assignment) names it: "Draw Figure 1 on the board." The page shows a figure right after the paragraph that first names it.
The drawings: /work/ln/out/<level>-<subject>.figures.json = {"<note id>-<n>":"<svg ...>...</svg>"}. Made with the helpers in /work/ln/fig.py (read its top; `python3 fig.py ready` and `find <word>` show what is already drawn), looked at as picture before it counts.
Each svg: viewBox, no width/height, readable at 340 px wide on a phone and on black and white paper; dark lines on nothing (the page puts it on white); at most 3 calm colours, never colour alone; labels in the svg, at least 13 units high for a 400 wide viewBox; a teacher can copy it with chalk. No script, link, image, style from outside, foreignObject. Right proportions: angles, scales, plotted points and values are computed, not guessed. Usually under 12 KB.
Other rules learnt from the first set
- Objectives start with a small letter. Say "human beings", not "man". A practical with soil, animals or chemicals ends with washing hands. Never burn plastics or chemicals. Notes of 80 minutes say in the presentation where to stop after the first 40 ("End of the first period.").
- Presentation short enough to finish: 4 to 6 steps. Wait with rare or doubtful facts; dates only when sure.
- covers: exactly the words of the curriculum file, so that links work. "names" also has the short forms schools write ("Maths", "Math", "Agric Science", "P.H.E.").
- Sensitive or risky notes (reproduction, puberty, HIV, drugs, abuse, cultism, self-harm, first aid, fire, chemicals, tools) get a sentence for the teacher in /work/ln/care-<group>.json, {"note id":"Read this first: ..."}; landing puts it into the note.

- Signs in formulas: no underscore for a small letter and no ^ where a Unicode sign exists (x², aⁿ, ᵃ ᵇ ᶜ ᵈ, v₁ v₂, xₙ). Number two quantities 1 and 2 when the small letter has no sign. Only broken powers are written x^(1/2). (superscript letters)
