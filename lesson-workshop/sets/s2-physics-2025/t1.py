Y.new(1,1,['Laboratory Use and Management'],dict(topic='Laboratory Use and Management',subtopic='Protective wear, a risk form with numbers and the emergency drill',minutes=80,
objectives=B+'''1. choose the right protective wear for an experiment.
2. fill in a risk form with a score for chance and harm.
3. state which means puts out which kind of fire.
4. carry out an emergency drill and calculate the time to leave the room.''',
materials='Goggles or old spectacles, gloves, a coat or an old long shirt, closed shoes, a cloth, a clock with seconds, paper, a list of the experiments of the term.',
previous_knowledge='Students know the words hazard and risk and simple first help from SS 1.',
introduction='''One student comes in dressed "wrongly": slippers, a loose scarf, long sleeves (cotton, clean). Say: "Today this scientist will heat water and hang masses on a spring. What will go wrong first?" The class dresses the student again, piece by piece, and gives a reason for each piece.''',
presentation='''Step 1: Protective wear. Clothes are the last wall between a hazard and the skin; they do not replace careful work. Draw Figure 1 on the board and let students name the danger that each piece stops.
Goggles: splashes, broken wire, flying pieces.
Coat or long cotton shirt: hot water, sparks. Nylon melts on the skin, so cotton is better.
Closed shoes: falling masses, broken glass, spilled hot water.
Heat-proof gloves: hot vessels. Never wear loose gloves near turning machines.
Hair, scarf and hijab: tied back or tucked in, so that nothing hangs over a flame or into a machine.
Goggles that several students wear are wiped with a clean wet cloth each time.

Step 2: The risk form. SS 2 students plan their own experiments, so they also judge the risk with numbers. Chance: 1 unlikely, 2 possible, 3 likely. Harm: 1 small (plaster), 2 clinic, 3 lasting damage or death.
Score = chance × harm.
1 or 2: go on with care. 3 or 4: change something first. 6 or 9: do not do it.
Example 1: A 1 kg mass hangs on a spring over the edge of a bench, feet below. Chance 2, harm 2, score 4. Change: a box with cloth under the mass, feet away. Now chance 1, harm 2, score 2.
Example 2: Boiling water is carried through the class. Chance 3, harm 2, score 6: not allowed. Change: water of about 50 °C, carried by the teacher along a free way. Chance 1, harm 1, score 1.
Draw Figure 2 on the board.
End of the first period.

Step 3: Fires. A fire needs fuel, oxygen and heat. Take one away and it ends.
Paper, wood, cloth: water or sand.
Burning oil, petrol: sand, a lid, foam; never water.
Electrical equipment: switch off, then carbon dioxide or dry powder; never water.
Only trained adults use an extinguisher. Students warn and leave.

Step 4: The time to leave. In a room of 42 students each door lets one person pass in about 1.5 s.
One door: 42 × 1.5 = 63 s. Two doors: 21 students for each door, 21 × 1.5 = 31.5 s.
Ask what makes the time longer. (Bags in the way, a locked door, running and falling.) So both doors stay unlocked while people work in the room.

Step 5: The drill. Give tasks: one calls "Out!", one presses the main switch, one carries the class list, two help a classmate who walks slowly. Nobody runs, nobody turns back. At the meeting place the list is read. Take the time, repeat the drill once and compare with the calculation.

Step 6: Plan. Groups choose one experiment of this term (pendulum, method of mixtures, clay pot cooler) and fill in the form: hazard, chance, harm, score, change, new score, protective wear. The forms are put on the wall and used in that week.

Board summary:
Protective wear: goggles, cotton coat, closed shoes, heat-proof gloves; hair and scarf tied back.
Risk score = chance (1 to 3) × harm (1 to 3).
1, 2: go on with care. 3, 4: change something first. 6, 9: do not do it.
Mass over the feet: 2 × 2 = 4; with a box below: 1 × 2 = 2.
Fire needs fuel, oxygen and heat.
Wood, paper: water or sand. Oil: sand, lid, foam, never water. Electrical: switch off, carbon dioxide or dry powder, never water.
Time to leave: 42 students, two doors: 21 × 1.5 = 31.5 s.
Drill: call, switch off, leave calmly, meet, count.''',
evaluation='''1. Name four pieces of protective wear and the danger that each one stops.
2. Why is cotton better than nylon near a flame?
3. An experiment has chance 3 and harm 1. Find the score and say what must be done.
4. Which means may be used on a burning radio, and what comes first?
5. A hall with 300 people has 4 doors; one person passes a door in 1.5 s. How long does it take at least until all are out?
6. Why must no student go back for a bag?
Answers:
1. For example: goggles, splashes; closed shoes, falling masses; gloves, hot vessels; coat, hot water.
2. Nylon melts and sticks to the skin; cotton does not melt.
3. 3 × 1 = 3: change something first.
4. Switch off the current; then carbon dioxide or dry powder, used by a trained adult; no water.
5. 300 ÷ 4 = 75 people for each door; 75 × 1.5 = 112.5 s, almost 2 minutes.
6. It costs time, blocks the way of others and brings the student back into danger.''',
conclusion='The student from the beginning now names each piece and the danger that it stops. The class compares the measured time of the drill with 31.5 s and decides on one thing that the room needs before the next lesson.',
assignment='''1. Fill in a risk form for cooking rice at home. Give chance, harm and score, and one change.
2. A class of 54 leaves through one door, one person in 1.5 s. How long does it take? How long with two doors?
3. Look at the fire extinguishers of your school, church, mosque or a filling station. What stands on the label, and until which date are they checked?
4. A friend says, "I am careful, so I need no goggles." Write an answer of four sentences.
Answers:
2. 54 × 1.5 = 81 s; 27 × 1.5 = 40.5 s.
4. For example: my neighbour can also make a mistake; a wire or a glass can break without warning; an eye does not grow again; goggles cost a few seconds.'''),
care='Read this first: Tell the head and neighbouring classes before the drill, so that nobody is frightened. Do not light a fire to show it, and do not empty an extinguisher in the room. Nobody is laughed at for clothes.')
from math import hypot
assert hypot(5,12)==13 and hypot(8,6)==10
Y.adapt('s2-physics-1-01',1,2,['Position and Cartesian Coordinate System','Scalars and Vectors'],{'topic':'Position and Vectors','subtopic':'Cartesian coordinates, resultant, parallelogram law and components',
'objectives':B+'''1. give the position of a point with Cartesian coordinates and find its distance from the origin.
2. find a displacement from the coordinates of two points.
3. find the resultant of two forces by a scale drawing and by calculation.
4. resolve a force into two components at right angles and add several forces.''',
'previous_knowledge':'Students can tell scalars from vectors, know displacement and Pythagoras\' theorem and use sine, cosine and tangent.',
'presentation':'''Step 1: Position. Draw Figure 1 on the board. Two number lines cross at right angles in the origin O: the x-axis and the y-axis. A point has two coordinates, first x, then y. The road junction of a town is O, one unit is 1 km, x points east and y north. The clinic P lies at (5, 12).
Distance from O: r = √(x² + y²) = √(25 + 144) = √169 = 13 km. Direction: tan θ = 12 ÷ 5 = 2.4, θ = 67.4° north of east. The arrow from O to P is the position vector of P.
Displacement from A (1, 2) to B (9, 8): change in x = 9 − 1 = 8; change in y = 8 − 2 = 6; distance = √(64 + 36) = 10 km. A negative x means west, a negative y south.

Step 2: Parallelogram law. The resultant is the one vector that has the same effect as two or more vectors together. If two vectors are drawn from one point as the sides of a parallelogram, the diagonal from that point is the resultant. Draw Figure 2 on the board. Forces of 5 N and 3 N act at 60°. With 1 cm for 1 N students draw OA = 5 cm and OB = 3 cm, complete the parallelogram and measure OC = 7 cm, about 22° from OA. By calculation:
R² = P² + Q² + 2PQ cos θ = 25 + 9 + 2 × 5 × 3 × cos 60° = 49, so R = √49 = 7 N.
At 90° the last part is zero and Pythagoras' theorem remains. Ask: "Can 5 N and 3 N give 9 N?" (No. At most 8 N, at least 2 N.)
End of the first period.

Step 3: Resolution. The opposite task is to split one vector into two parts at right angles, its components. Draw Figure 3 on the board. A boy pulls a cart with F = 50 N at 30° to the ground.
Horizontal: F cos θ = 50 × cos 30° = 43.3 N. This part moves the cart.
Vertical: F sin θ = 50 × sin 30° = 25 N. This part only lifts.
The components are the x- and the y-coordinate of the arrow.

Step 4: Several forces. Resolve each force along x and y, add the parts, then join the two sums. Example: 20 N to the east and 10 N at 30° north of east.
East: 20 + 10 × cos 30° = 28.7 N. North: 10 × sin 30° = 5 N.
R = √(28.7² + 5²) = 29.1 N. Direction: tan θ = 5 ÷ 28.7 = 0.174, so θ = 9.9° north of east.
Pairs repeat it with 10 N at 60° in place of 30° (25 N, 8.7 N; R = 26.5 N at 19° north of east).

Step 5: Back to the rope. Two pulls of 100 N at 120° to each other: R² = 10,000 + 10,000 − 10,000 = 10,000, so R = 100 N. Two students then do the work of one!

Board summary:
Position of a point: coordinates (x, y), measured from the origin O.
Distance from O: r = √(x² + y²); tan θ = y/x. P (5, 12): r = 13.
Displacement from A to B: (change in x, change in y). (1, 2) to (9, 8): 8 and 6, distance 10.
Resultant: the one vector with the same effect as all the others together.
Parallelogram law: the diagonal from the common point is the resultant.
R² = P² + Q² + 2PQ cos θ. 5 N and 3 N at 60°: R = 7 N.
Components: Fx = F cos θ, Fy = F sin θ. 50 N at 30°: 43.3 N and 25 N.
Several forces: add all x-parts, add all y-parts;
R = √(X² + Y²) and tan θ = Y/X.''',
'evaluation':'''1. A school stands at (−6, 8) on a map with 1 unit = 1 km. How far is it from the origin, and on which side?
2. Find the size of the displacement from (2, 1) to (7, 13).
3. Between which two values must the resultant of 12 N and 5 N lie?
4. Two forces of 12 N and 5 N act at right angles. Find the size of the resultant and its angle to the 12 N force.
5. Two forces of 8 N each act at 60° to each other. Calculate the resultant.
6. A lawn mower is pushed with 80 N at 40° to the ground. Find the horizontal and vertical components.
Answers:
1. √(36 + 64) = 10 km, to the north-west (west and north).
2. Changes 5 and 12: √(25 + 144) = 13 units.
3. Between 7 N (opposite) and 17 N (same direction).
4. R = √(144 + 25) = 13 N; tan θ = 5 ÷ 12 = 0.417, θ = 22.6°.
5. R² = 64 + 64 + 2 × 8 × 8 × cos 60° = 192; R = 13.9 N.
6. Horizontal 80 × cos 40° = 61.3 N; vertical 80 × sin 40° = 51.4 N.''',
'assignment':[('4. Why is it harder to pull a boat along a canal when the rope makes a large angle with the bank?','4. Why is it harder to pull a boat along a canal when the rope makes a large angle with the bank?\n5. Draw a map of your own street on squared paper with your house as origin. Give the coordinates of four places and the straight distance to one of them.')]},care='Read this first: The rope is pulled slowly and steadily, not with a jerk, and nobody winds it round the hand. Keep feet away from the desk.')
sp=[2,3,4,5,6];assert [s/.1 for s in sp]==[20,30,40,50,60] and .5*6*12+10*12+.5*4*12==180
Y.new(1,3,['Speed, Velocity and Acceleration I','Speed, Velocity and Acceleration II'],dict(topic='Speed, Velocity and Acceleration',subtopic='Average and instantaneous values, ticker tape and motion graphs',minutes=80,
objectives=B+'''1. calculate average speed and average velocity and tell them from the instantaneous value.
2. read speed and acceleration from a ticker tape.
3. draw displacement-time and velocity-time graphs from data.
4. find acceleration from the slope and distance from the area of a velocity-time graph.''',
materials='Paper strips 40 cm long, ruler, scissors, glue, squared paper, a tape, a clock with seconds, a ball, a board as a gentle slope; a ticker-timer if the school has one.',
previous_knowledge='Students know displacement, speed, velocity and acceleration from SS 1 and can give a position with coordinates.',
introduction='''Give each pair a paper strip on which you have marked dots at 0, 2, 5, 9, 14 and 20 cm. "This is the diary of a trolley. Nobody saw it move. The dots were made in equal times. What can you tell me about its trip?" (It went faster and faster, evenly.) The strip is evidence, like footprints in sand.''',
presentation='''Step 1: Average values. Speed = distance ÷ time; velocity = displacement ÷ time.
Example 1: Danladi runs 120 m east in 20 s, turns and walks 30 m west in 10 s.
Average speed = (120 + 30) ÷ 30 = 5 m/s. Displacement = 120 − 30 = 90 m east; average velocity = 90 ÷ 30 = 3 m/s east.
The instantaneous speed is the speed at one moment, as the speedometer shows it. On a curved displacement-time graph it is the slope of the tangent at this moment.

Step 2: The ticker-timer. A small hammer strikes a carbon disc 50 times in one second and leaves dots on a paper tape that the trolley pulls. From one dot to the next is 1/50 = 0.02 s; five spaces are 5 × 0.02 = 0.1 s. Dots far apart: fast. Equal spaces: constant velocity. Spaces that grow evenly: constant acceleration.

Step 3: Read the tape. The strip in your hand has a mark after every 0.1 s. Lengths of the pieces: 2, 3, 4, 5, 6 cm. Velocity = length ÷ 0.1 s:
20, 30, 40, 50, 60 cm/s.
Cut the strip at the marks and paste the pieces side by side: they form a graph like stairs. Draw Figure 1 on the board.
From the middle of the first piece to the middle of the last pass 4 × 0.1 = 0.4 s.
a = (60 − 20) ÷ 0.4 = 100 cm/s² = 1 m/s².
End of the first period.

Step 4: The velocity-time graph. A keke starts from rest, reaches 12 m/s after 6 s, keeps this velocity for 10 s and stops in another 4 s.
Time (s): 0, 6, 16, 20. Velocity (m/s): 0, 12, 12, 0.
Students plot it. Draw Figure 2 on the board.
Slope of the first part: 12 ÷ 6 = 2 m/s². Middle: 0. Last part: −12 ÷ 4 = −3 m/s².
Area: ½ × 6 × 12 + 10 × 12 + ½ × 4 × 12 = 36 + 120 + 24 = 180 m.
Average velocity = 180 ÷ 20 = 9 m/s.

Step 5: Two graphs, one trip. Under the velocity graph sketch the displacement graph of the keke: it bends upwards for 6 s (up to 36 m), climbs straight for 10 s (up to 156 m), bends over and ends level at 180 m. Slope of the lower graph = height of the upper one. Area of the upper graph = height of the lower one. Students read: "After 6 s the lower slope is 12 m/s."

Step 6: Do it. Roll a ball down a gentle board and mark its place after each second, called by a partner. Measure the pieces, find the velocities and the acceleration. The pieces are never quite even; ask for reasons (reaction time, bumps, reading errors).

Board summary:
Average speed = total distance ÷ total time. Average velocity = displacement ÷ total time.
Instantaneous velocity: slope of the tangent of the displacement-time graph.
Ticker-timer: 50 dots per second; one space 0.02 s, five spaces 0.1 s.
Tape 2, 3, 4, 5, 6 cm: 20 to 60 cm/s in 0.4 s; a = 100 cm/s² = 1 m/s².
Velocity-time graph: slope = acceleration, area = displacement.
Keke: 2 m/s², 0, −3 m/s²; distance 36 + 120 + 24 = 180 m; average 9 m/s.
Displacement-time graph: slope = velocity; bends upwards when the body speeds up.''',
evaluation='''1. A cyclist rides 600 m north in 100 s and 200 m back in 60 s. Find the average speed and the average velocity.
2. What do equal spaces on a ticker tape tell us?
3. Ten spaces on a tape measure 14 cm (50 dots per second). Find the average velocity.
4. Pieces of tape for 0.1 s each measure 3, 5, 7 and 9 cm. Find the acceleration in m/s².
5. A bus speeds up evenly from 0 to 15 m/s in 10 s and keeps this for 20 s. Find the acceleration and the total distance.
6. What do slope and area mean on a velocity-time graph?
Answers:
1. 800 ÷ 160 = 5 m/s; displacement 400 m, 400 ÷ 160 = 2.5 m/s north.
2. The velocity is constant.
3. Time 10 × 0.02 = 0.2 s; 14 ÷ 0.2 = 70 cm/s = 0.7 m/s.
4. 30, 50, 70, 90 cm/s; (90 − 30) ÷ 0.3 = 200 cm/s² = 2 m/s².
5. 15 ÷ 10 = 1.5 m/s²; ½ × 10 × 15 + 20 × 15 = 75 + 300 = 375 m.
6. Slope: acceleration. Area: displacement (distance).''',
conclusion='Pairs draw a new tape of five pieces for a secret trip (steady, braking, or starting and then steady) and swap it with neighbours, who read the diary aloud. Correct the wording: "slowing down evenly", not "the speed is falling a lot".',
assignment='''1. A tape shows for each 0.1 s: 6, 5, 4, 3, 2 cm. Describe the motion and find the acceleration.
2. A train passes a post at 20 m/s and brakes evenly to rest in 50 s. Draw the velocity-time graph and find the acceleration and the distance.
3. A lift goes up: 0 to 2 m/s in 2 s, 2 m/s for 6 s, to rest in 1 s. How high does it rise?
4. Watch a bus or keke between two stops. Describe the trip in words and sketch the velocity-time graph.
Answers:
1. It slows down evenly: (20 − 60) ÷ 0.4 = −100 cm/s² = −1 m/s².
2. a = −20 ÷ 50 = −0.4 m/s²; distance ½ × 50 × 20 = 500 m.
3. ½ × 2 × 2 + 6 × 2 + ½ × 1 × 2 = 2 + 12 + 1 = 15 m.'''),
care='Read this first: Only you join a ticker-timer to its low-voltage supply; students handle the paper. The lesson works fully with paper strips. Roll balls away from the road and pick them up at once.')
from math import sqrt
assert 4*5+.5*3*25==57.5 and 15*15/(2*25)==4.5 and 30*30/9==100 and .5*10*2.5**2==31.25 and 18*18/20==16.2 and round(sqrt(18**2-200),1)==11.1
assert .5*2.5*144==180 and (28**2-12**2)/(2*160)==2 and round(sqrt(2*.15/10),2)==.17 and round(sqrt(.05),2)==.22 and 22**2/8==60.5 and 6*10+.5*10*100==560
Y.adapt('s1-physics-1-08',1,4,['Equation of Uniformly Accelerated Motion'],{'topic':'Equations of Uniformly Accelerated Motion','subtopic':'Deriving and using the three equations; free fall and vertical throw',
'objectives':B+'''1. derive the three equations of motion from a velocity-time graph.
2. choose the right equation and solve problems step by step.
3. solve problems on falling and thrown bodies.
4. measure a reaction time with a falling ruler.''',
'materials':'A ruler of 30 cm, squared paper, a tape, chalk, a coin and a light ball.',
'previous_knowledge':'Students can find acceleration from the slope and displacement from the area of a velocity-time graph.',
'introduction':'''Hold a ruler upright by its top end. A student holds thumb and finger open at the 0 mark, without touching. Let go without a word; the student closes the fingers. The ruler has fallen perhaps 20 cm. "This number tells us how quick you are, in seconds. No watch can measure it so easily. By the end of the lesson you can calculate it."''',
'presentation':'''Step 1: From graph to equations. Draw Figure 1 on the board: a body starts with velocity u and has v after the time t, with constant acceleration a.
Slope: a = (v − u) ÷ t, so v = u + at (1).
Area: a rectangle ut and a triangle ½ × t × (v − u). As v − u = at, the area is s = ut + ½at² (2).
From (1) t = (v − u) ÷ a. Put it into s = ½(u + v)t: s = (v + u)(v − u) ÷ 2a, so v² = u² + 2as (3).
The equations hold only for constant acceleration along a straight line. Choose a positive direction first and keep it.

Step 2: How to solve. Write u, v, a, s, t in a column, fill in what is given, mark the unknown. Take the equation that holds only this one unknown.
Example 1: Zainab cycles at 4 m/s and accelerates at 3 m/s² for 5 s.
v = 4 + 3 × 5 = 19 m/s. s = 4 × 5 + ½ × 3 × 25 = 20 + 37.5 = 57.5 m.
Example 2: A keke at 15 m/s stops within 25 m. 0 = 15² + 2 × a × 25, so a = −225 ÷ 50 = −4.5 m/s².
With the same brakes from 30 m/s: s = 30² ÷ (2 × 4.5) = 100 m. Double speed, four times the way to stop.
End of the first period.

Step 3: Falling. Without air resistance every body falls with a = g = 10 m/s². From rest:
v = gt, s = ½gt², v² = 2gs.
Draw Figure 2 on the board and let the class fill in the rows. Then:
Example 3: A nut drops from a bridge crane and lands after 2.5 s. s = ½ × 10 × 2.5² = 31.25 m; v = 10 × 2.5 = 25 m/s.
Back to the ruler: s = 0.20 m, t = √(2s/g) = √(0.40 ÷ 10) = 0.2 s. At 90 km/h (25 m/s) a car goes 5 m in this time before the driver even touches the brake.

Step 4: Thrown upwards. Take up as positive; then a = −10 m/s² on the whole way, up, at the top and down.
Example 4: A ball leaves the hand at 18 m/s. At the top v = 0: 0 = 18² − 20s, s = 324 ÷ 20 = 16.2 m; time 18 ÷ 10 = 1.8 s. It is back in the hand after 3.6 s with 18 m/s downwards.
How fast is it at 10 m? v² = 324 − 2 × 10 × 10 = 124; v = 11.1 m/s, once upwards and once downwards.
Correct the usual mistake: at the top the velocity is zero, but the acceleration is not.

Step 5: Practical. Each student has three tries with the ruler, takes the mean and finds the time from s = ½gt²: 15 cm gives 0.17 s, 25 cm gives 0.22 s. Then the catcher recites the months aloud at the same time. The fall gets longer: a driver with a phone reacts late.

Board summary:
For constant acceleration:
v = u + at
s = ut + ½at²
v² = u² + 2as
s = ½(u + v)t
Method: list u, v, a, s, t; choose a positive direction; take the equation with one unknown.
Braking from 15 m/s in 25 m: a = −225 ÷ 50 = −4.5 m/s².
Fall from rest: v = gt, s = ½gt², v² = 2gs; 2.5 s: 31.25 m, 25 m/s.
Thrown up at 18 m/s: height 16.2 m, time up 1.8 s, time up = time down.
At the top v = 0, but a = g downwards.
Reaction time: t = √(2s/g); 20 cm: 0.2 s.''',
'evaluation':'''1. Which equation do you use when the time is neither given nor asked?
2. A motorcycle starts from rest with 2.5 m/s². Find its velocity and distance after 12 s.
3. A car speeds up from 12 m/s to 28 m/s over 160 m. Find the acceleration.
4. A coconut falls from 7.2 m. Find the time and the velocity at the ground.
5. A stone is thrown up at 14 m/s. How high does it go, and when is it back?
6. What is the acceleration of a ball at the top of its path?
Answers:
1. v² = u² + 2as.
2. v = 2.5 × 12 = 30 m/s; s = ½ × 2.5 × 144 = 180 m.
3. 784 = 144 + 320a; a = 640 ÷ 320 = 2 m/s².
4. t² = 14.4 ÷ 10 = 1.44, t = 1.2 s; v = 12 m/s.
5. 196 ÷ 20 = 9.8 m; 2 × 14 ÷ 10 = 2.8 s.
6. 10 m/s² downwards.''',
'conclusion':'Write the best and the slowest reaction time of the class without names on the board and let the students find how far a bus at 20 m/s goes in each. One sentence for the exercise book: "Two seconds of distance is not politeness, it is physics."',
'assignment':'''1. A lorry at 22 m/s brakes at 4 m/s². Find the braking distance.
2. A parcel is pushed out of a balloon at rest with 6 m/s downwards and falls for 10 s. How far does it fall? (no air resistance)
3. Make a table of velocity and distance of a falling body after 0.5, 1.0, 1.5 and 2.0 s.
4. Test the reaction time of three people at home with a ruler, five tries each. Who is quickest? Does tiredness matter?
Answers:
1. s = 484 ÷ 8 = 60.5 m.
2. s = 6 × 10 + ½ × 10 × 100 = 560 m.
3. Velocity: 5, 10, 15, 20 m/s. Distance: 1.25, 5, 11.25, 20 m.'''},care='Read this first: Let only rulers and light things fall, from table height. Nobody climbs, leans out of a window or throws anything upwards near other people.')
assert 14.4==2*7.2 and 1.2**2==1.44
for i,w,c in(('1-02',5,['Projectile Motion']),('1-03',6,['Laws of Motion']),('1-04',7,['Laws of Motion'])):Y.keep('s2-physics-'+i,1,w,c)
from math import pi
assert round(2*pi*3,2)==18.85 and round(18.85*.2,2)==3.77 and 900*15**2/75==2700
Y.adapt('s2-physics-1-06',1,8,['Simple Harmonic Motion'],{'topic':'Circular and Simple Harmonic Motion','subtopic':'Angular speed and force to the centre; pendulum, spring and measuring g',
'objectives':B+'''1. use period, frequency and angular speed for motion in a circle and find the force to the centre.
2. define simple harmonic motion and its terms.
3. calculate the period of a pendulum and of a mass on a spring.
4. find g from an experiment with a simple pendulum.''',
'materials':'Thread of 1 m, a small heavy stone or metal bob, a support, a metre rule, a watch or phone with a stop clock, squared paper, a bicycle wheel if there is one.',
'previous_knowledge':'Students know Newton\'s laws, one oscillation of a pendulum, potential and kinetic energy.',
'presentation':'''Step 1: Round in a circle. Time for one turn: period T. Turns per second: frequency f = 1/T. Angle turned per second: angular speed ω = 2π/T = 2πf, in rad/s. A point at the radius r has the speed v = ωr.
Example 1: A wheel turns 3 times a second. ω = 2π × 3 = 18.85 rad/s; a point 0.2 m from the axle moves at 18.85 × 0.2 = 3.77 m/s.
The direction of the velocity changes all the time, so there is an acceleration to the centre, a = v²/r, and a force F = mv²/r: the pull of a string, gravity, or friction. A car of 900 kg in a bend of 75 m at 15 m/s needs 900 × 15² ÷ 75 = 2,700 N. Without this force it goes straight on, along the tangent.

Step 2: To and fro. In simple harmonic motion (s.h.m.) the acceleration of a body is always directed to a fixed point and is proportional to its distance from this point: a = −ω²x. The minus sign means "back towards the middle". Examples: a pendulum with a small swing, a mass on a spring. Look at a turning wheel from its edge: a mark on it goes to and fro in s.h.m.
Amplitude A: greatest displacement from the rest position. T, f and ω mean the same as in the circle.
Speed at distance x: v = ω√(A² − x²); greatest in the middle, v = ωA, and zero at the ends. The acceleration is zero in the middle and greatest at the ends. Draw Figure 1 on the board: the energy goes from potential to kinetic and back; in air the swing slowly dies down, it is damped.
End of the first period.

Step 3: Two formulas.
Pendulum: T = 2π√(l/g). Mass and (small) amplitude do not matter.
Spring: T = 2π√(m/k), k = force constant in N/m.
Example 2: l = 0.9 m, g = 10 m/s²: T = 2π × √0.09 = 2π × 0.3 = 1.88 s.
Example 3: m = 0.4 kg, k = 40 N/m: T = 2π × √0.01 = 0.63 s.

Step 4: Measuring g. Groups hang a bob, measure l from the support to the middle of the bob, pull it aside by less than 10° and time 20 oscillations. If there is no time or watch, use these results:
l (m): 0.20, 0.40, 0.60, 0.80, 1.00.
Time for 20 (s): 18.0, 25.4, 31.1, 35.9, 40.1.
Students add T = time ÷ 20 and T². For 1.00 m: T = 40.1 ÷ 20 = 2.005 s, T² = 4.02 s².

Step 5: The graph. T² = (4π²/g) × l, so T² against l is a straight line through the origin with the slope 4π²/g. Draw Figure 2 on the board.
Slope = 4.02 s² per m. g = 4π² ÷ slope = 39.48 ÷ 4.02 = 9.8 m/s².
Ask why we time 20 oscillations, not one. (The error of pressing the clock is shared by 20.)

Board summary:
Circle: ω = 2π/T = 2πf (rad/s), v = ωr; a = v²/r and F = mv²/r, towards the centre.
Simple harmonic motion: the acceleration is directed to a fixed point and proportional to the distance from it: a = −ω²x.
v = ω√(A² − x²); greatest speed ωA in the middle; greatest acceleration ω²A at the ends.
Pendulum: T = 2π√(l/g). Spring: T = 2π√(m/k).
Example: l = 0.9 m: T = 2π × 0.3 = 1.88 s.
Energy: ends all potential, middle all kinetic, sum constant.
Experiment: time 20 small oscillations for several lengths; plot T² against l; g = 4π²/slope = 39.48/4.02 = 9.8 m/s².''',
'evaluation':[('Answers:\n1.','7. A stone of 0.5 kg moves in a circle of radius 2 m at 6 m/s. Find the force to the centre.\nAnswers:\n1.'),('measure to the middle of the bob; no wind.','measure to the middle of the bob; no wind.\n7. F = 0.5 × 6² ÷ 2 = 9 N.')]},care='Read this first: Tie the bob firmly, clear the space round it and keep faces out of its way. Do not whirl stones or metal on a string.')
Y.keep('s2-physics-1-07',1,9,['Equilibrium of Forces I']);Y.keep('s2-physics-1-08',1,10,['Equilibrium of Forces II']);Y.keep('s2-physics-1-09',1,11,['Equilibrium of Forces II','Applications of Equilibrium in Everyday Life'])
