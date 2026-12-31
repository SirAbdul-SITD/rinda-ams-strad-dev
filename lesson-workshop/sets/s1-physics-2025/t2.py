# term 3
Y.adapt('s1-physics-3-01',3,1,['Electric Charge'],{'subtopic':'Charging by friction, contact and induction; the electroscope and the electrophorus',
'objectives':[('the use of an electroscope.','the use of an electroscope and of an electrophorus.')],
'materials':[('thin aluminium foil from a sweet wrapper.','thin aluminium foil from a sweet wrapper, a flat plastic plate, a metal lid with a dry plastic cup taped on it as a handle.')],
'presentation':[('If the electroscope is already negative and the leaves open more, the body near the cap is negative too.','''If the electroscope is already negative and the leaves open more, the body near the cap is negative too.

Step 6: The electrophorus. This tool uses induction again and again. Draw Figure 3 on the board. Rub a plastic plate with wool: it becomes negative. Put the metal lid on it by its plastic handle. The two touch only at a few points, so almost no charge passes; the lid is charged by induction, positive below and negative above. Touch the lid for a moment: electrons go to earth. Lift it by the handle: it is positive and gives a tiny spark to a finger or lifts bits of paper. Then start again without rubbing. Where does the energy come from? (From the hand, which does work when it pulls the lid away from the plate.)'''),
('Electroscope: cap, rod, two leaves in a jar; the leaves open when it is charged.','Electroscope: cap, rod, two leaves in a jar; the leaves open when it is charged.\nElectrophorus: rubbed plastic plate and metal lid with an insulating handle; put on, touch, lift; the lid gets the opposite charge many times.')],
'evaluation':[('6. Why do experiments with static charge often fail in the rainy season?','6. Why do experiments with static charge often fail in the rainy season?\n7. The plate of an electrophorus is negative. Which charge has the lid after it was touched and lifted?'),('6. Damp air and wet surfaces conduct, so the charge leaks away.','6. Damp air and wet surfaces conduct, so the charge leaks away.\n7. Positive, because electrons left it through the finger.')]})
G=6.7e-11;assert abs(G*50*50/.25-6.7e-7)<1e-15
Y.new(3,2,['Description and Property of Fields','Gravitational Field'],dict(topic='Fields and the Gravitational Field',subtopic='Meaning, kinds and properties of fields; law of gravitation and field strength',minutes=80,
objectives=B+'''1. explain what a field is and name three kinds of force fields.
2. state four properties of field lines and field strength.
3. state the law of universal gravitation and use it with ratios.
4. calculate weight on different planets from the gravitational field strength.''',
materials='A magnet, a paper clip on a thread, a rubbed ruler and bits of paper, a stone, a 0.5 kg mass (or a half-litre bottle of water), a spring balance, a torch.',
previous_knowledge='Students know that charges push and pull without touching, know W = mg, and can use powers of ten.',
introduction='''Tie a paper clip to the table with a thread and hold a magnet above it, so that the clip stands in the air without touching. Pass a sheet of paper through the gap. "Nothing is between them, and still the clip is held. How does it know that the magnet is there?"''',
presentation='''Step 1: What a field is. A field is a region in which something has a value at every point. In a force field a suitable body feels a force at every point, without being touched. The magnet makes a field in the room round it, and the clip feels the field at its own place. Draw Figure 1 on the board. Show each kind: the stone falls, the ruler lifts paper, the magnet holds the clip.
A field can also be a scalar field. Think of the temperature in this classroom: every point has a number, but no direction. Force fields are vector fields: every point has a size and a direction.

Step 2: Properties of force fields.
1. They act through empty space and through many materials.
2. Field strength is the force on one unit of mass or of charge. It tells how strong the field is.
3. Lines show the direction of the force. They never cross, for a body cannot be pushed two ways at once.
4. Close lines mean a strong field. Parallel lines at equal distances mean a uniform field.
5. The field gets weaker farther from its source.
Students walk through an imagined field: at the "magnet" the arrows of their arms are long, at the back of the room short.

Step 3: How it gets weaker. Shine a torch on the wall from 1 m and from 2 m: the patch is twice as wide and twice as high, so the same light covers 4 times the area. Draw Figure 2 on the board. At 3 m it covers 9 times the area. The fields of a mass and of a small charge behave in the same way: twice the distance, one quarter; three times the distance, one ninth. This is an inverse square law.
End of the first period.

Step 4: Gravitation. Every body attracts every other body. The force is proportional to the product of the masses and inversely proportional to the square of the distance r between their centres:
F = G × m₁ × m₂ ÷ r², G = 6.7 × 10⁻¹¹ N m²/kg².
Example 1: Two sacks of rice of 50 kg have their centres 0.5 m apart. F = 6.7 × 10⁻¹¹ × 50 × 50 ÷ 0.25 = 6.7 × 10⁻⁷ N. Far too small to feel. The earth has so much mass that its pull is large.
Example 2: Two stones attract each other with 36 units at 1 m. At 2 m: 36 ÷ 4 = 9 units. At 3 m: 36 ÷ 9 = 4 units.
Gravity only attracts; it never pushes.

Step 5: Field strength g. It is the force on each kilogram: g = F ÷ m, in N/kg, the same number as in m/s².
Values: moon 1.6; Mars 3.7; earth 10; Jupiter about 25 N/kg.
Example 3: A tool box of 6 kg. Earth: 6 × 10 = 60 N. Moon: 6 × 1.6 = 9.6 N. Mars: 6 × 3.7 = 22.2 N. Jupiter: 6 × 25 = 150 N. The mass is 6 kg everywhere.
Near the ground the field of the earth is almost uniform. Four times as far from the centre it is only 10 ÷ 16 = 0.625 N/kg.

Step 6: Measure g. Hang 0.5 kg on the spring balance. It shows about 5 N, so g = 5 ÷ 0.5 = 10 N/kg.

Board summary:
Field: region in which a quantity has a value at every point. Force field: a body feels a force without touch.
Kinds: gravitational (acts on mass), electric (on charge), magnetic (on magnets and currents).
Vector field: size and direction. Scalar field: size only, for example temperature.
Lines: direction of the force; never cross; close = strong; parallel and equally spaced = uniform.
Inverse square: twice the distance, 1/4; three times, 1/9.
Gravitation: F = G m₁m₂ ÷ r²; always attraction.
Field strength g = F ÷ m (N/kg). Earth 10, moon 1.6, Mars 3.7, Jupiter about 25.
Tool box of 6 kg: 60 N on earth, 9.6 N on the moon.''',
evaluation='''1. What is a force field? Name three kinds and what each acts on.
2. Why can two field lines never cross?
3. What do lines that are parallel and equally spaced tell us?
4. The force between two bodies is 80 units. What is it when the distance is made (a) twice (b) four times as large?
5. State the law of universal gravitation.
6. A stone has a mass of 4 kg. Find its weight on earth, on the moon (1.6 N/kg) and on Mars (3.7 N/kg).
Answers:
1. A region in which a body feels a force without being touched: gravitational (mass), electric (charge), magnetic (magnets and currents).
2. At the crossing the force would have two directions at once.
3. The field is uniform: the same size and direction everywhere.
4. (a) 80 ÷ 4 = 20 units (b) 80 ÷ 16 = 5 units.
5. Every two bodies attract each other with a force proportional to the product of their masses and inversely proportional to the square of the distance between their centres.
6. 40 N; 6.4 N; 14.8 N.''',
conclusion='Lift the paper clip into the air again. A student explains it with the word "field" and says why the clip falls when the magnet is raised a little more. All show with their arms the lines of the field of the earth: from everywhere towards the centre.',
assignment='''1. Make a table with the three force fields: source, acts on, attracts or repels, one use.
2. Two students of 60 kg sit with their centres 1 m apart. Calculate the force of gravity between them.
3. A robot weighs 185 N on Mars (3.7 N/kg). Find its mass and its weight on earth.
4. A lamp gives 72 units of light at 1 m. How many units at 3 m and at 6 m, if the light spreads as in Figure 2?
Answers:
1. Gravitational: mass, mass, attracts only. Electric: charge, charge, both. Magnetic: magnet or current, magnet or current, both.
2. F = 6.7 × 10⁻¹¹ × 60 × 60 ÷ 1² = 2.412 × 10⁻⁷ N.
3. m = 185 ÷ 3.7 = 50 kg; 50 × 10 = 500 N.
4. 72 ÷ 9 = 8 units; 72 ÷ 36 = 2 units.'''))
assert abs(G*3600-2.412e-7)<1e-12 and abs(185/3.7-50)<1e-9 and abs(6*3.7-22.2)<1e-9 and abs(4*3.7-14.8)<1e-9
Y.keep('s1-physics-3-02',3,3,['Electric Field']);Y.keep('s1-physics-3-03',3,4,['Electric Field','Physics and Chemistry']);Y.keep('s1-physics-3-04',3,5,['Electric Field']);Y.keep('s1-physics-3-05',3,6,['Electric Field'])
Y.new(3,7,['Magnetic Field'],dict(topic='Magnetic Field',subtopic='Field of a bar magnet, of the earth and of an electric current; the electromagnet',minutes=80,
objectives=B+'''1. plot and describe the field of a bar magnet.
2. make a magnet and explain how magnetism is lost.
3. describe the magnetic field of the earth and the use of a compass.
4. describe the field of a current and build an electromagnet.''',
materials='A bar magnet or a magnet from an old loudspeaker, a small compass or a magnetised needle on a leaf in water, a steel needle, an iron nail, about 2 m of thin insulated wire, two dry cells, paper clips, paper.',
previous_knowledge='Students know the poles of a magnet from the junior classes, field lines, and simple circuits with cells and a switch.',
introduction='''Tell the riddle: "You are on Lake Chad in thick harmattan haze. No sun, no star, no shore, no signal on the phone. In your pocket are a sewing needle and a magnet. How do you find north?" Collect ideas. At the end of the lesson the class should be able to come home.''',
presentation='''Step 1: Plot a field. A magnetic field is the space round a magnet or a current in which a magnetic force acts. Lay a bar magnet on paper. Put the compass near the north pole and mark a dot at each end of its needle. Move the compass so that its tail stands on the last dot, mark again, and so on until the south pole. Join the dots. Draw Figure 1 on the board. Outside the magnet the lines run from north to south, inside they run back, so each line is closed. They are closest at the poles: there the force is greatest. Like poles repel, unlike poles attract. Magnetic field strength is measured in tesla (T).

Step 2: Make and lose. Stroke the needle thirty times with the same pole, always in one direction, lifting the magnet high on the way back. Now the needle picks up a pin. Inside iron and steel there are tiny magnetic regions; stroking lines them up. Heating, dropping and hammering mix them again. Steel keeps its magnetism (permanent magnet, compass needle); soft iron loses it at once.
Magnetic materials: iron, steel, nickel, cobalt. Copper, aluminium, wood and plastic are not.

Step 3: The earth. Lay the needle on a small dry leaf in a bowl of water. It turns and rests in the north-south direction. The earth itself has a magnetic field. The end that points north is called the north pole of the needle. The direction differs by a small angle from true north; a map tells how much. Keep iron, phones and other magnets away while you read a compass.
End of the first period.

Step 4: A current has a field. Hold a straight wire above the compass, along the needle, and touch it to one cell for a second: the needle turns aside. Turn the cell round: it turns to the other side. No iron is near; the moving charge makes the field. Draw Figure 2 on the board. Round a straight wire the lines are circles. Right-hand grip rule: the thumb shows the current, the bent fingers show the field.

Step 5: The electromagnet. Wind the wire round the nail and close the circuit for a few seconds. Draw Figure 3 on the board. The fields of all turns add up, and the iron core makes them many times stronger. Count the paper clips. One class found with one cell:
20 turns: 4 clips; 40 turns: 8 clips; 60 turns: 11 clips.
Ask for the pattern (more turns, stronger magnet) and why the numbers are not exact (the clips are whole; the longer wire has a little more resistance). More current also makes it stronger. Open the circuit: the clips fall. This is its great advantage: it can be switched.
Uses: crane for scrap iron, electric bell, relay, loudspeaker, door lock.

Board summary:
Magnetic field: space in which a magnetic force acts; unit tesla (T).
Lines: outside from N to S, closed, never cross, close at the poles.
Magnetising: stroke in one direction, or put into a coil with d.c. Losing: heat, blows.
Steel: permanent magnet. Soft iron: temporary magnet.
The earth has a magnetic field; a free needle points north-south.
A current makes a magnetic field. Straight wire: circles. Right hand: thumb current, fingers field.
Electromagnet: coil with iron core; stronger with more turns, more current.
Uses: crane, bell, relay, loudspeaker.''',
evaluation='''1. State three properties of the field lines of a bar magnet.
2. Describe how to magnetise a needle.
3. Why is a compass needle made of steel and the core of an electromagnet of soft iron?
4. A current flows upwards in a wire. Which way do the fingers of the right hand point, seen from above?
5. Give two ways to make an electromagnet stronger.
6. What advantage has an electromagnet over a permanent magnet on a scrap crane?
Answers:
1. Any three: outside they run from N to S; they are closed; they never cross; they are closest at the poles.
2. Stroke it many times with one pole, always in the same direction.
3. Steel keeps its magnetism; soft iron loses it as soon as the current stops, so the magnet can be switched off.
4. Anticlockwise.
5. More turns, more current (or an iron core instead of none).
6. It lets the iron fall when the current is switched off.''',
conclusion='Solve the riddle of Lake Chad: stroke the needle, lay it on a leaf in a cup of water, and read north and south. "But which of the two ends is north?" (Test it beforehand at home, where you know the direction, and mark the end.)',
assignment='''1. Make a needle compass at home and draw how it lies compared with the front wall of your house.
2. An iron bar and a magnet look alike. Find out, with the two bars only, which is the magnet.
3. Draw the lines between two north poles that face each other.
4. The table of an electromagnet shows 10 turns: 3 clips; 20 turns: 6; 30 turns: 9. How many clips do you expect with 50 turns? Why may the real number be smaller?
Answers:
2. Touch the middle of one bar with the end of the other. Only the end of the magnet pulls the middle of the iron bar; the middle of the magnet hardly pulls.
3. The lines bend away from each other; in the middle there is a point without a field.
4. About 15; the longer wire has more resistance, so the current is smaller, and the iron core has a limit.'''),
care='Read this first: Use one or two dry cells only and close the circuit for a few seconds; the wire gets hot. Small strong magnets are dangerous if swallowed: count them. Keep magnets from phones, bank cards and heart pacemakers. Collect the needles.')
assert abs(.4*3*.1-.12)<1e-9 and abs(300*.0004/.06-2)<1e-9 and abs(.5*2*.2-.2)<1e-9 and abs(250*.0006/.05-3)<1e-9 and abs(.3*2*.25-.15)<1e-9
Y.new(3,8,['Electromagnetic Field'],dict(topic='Electromagnetic Field',subtopic='Force on a current in a magnetic field; induction and the laws of Faraday and Lenz',minutes=80,
objectives=B+'''1. describe the force on a current in a magnetic field and find its direction.
2. explain in simple steps how an electric motor turns.
3. describe how a moving magnet induces a voltage in a coil.
4. state and use the laws of Faraday and Lenz.''',
materials='A small loudspeaker from a broken radio, one dry cell, two short wires, a strong magnet, a strip of thin foil, a coil of many turns with a sensitive meter or an LED if the school has them, a toy motor.',
previous_knowledge='Students know the field of a magnet and of a current, the right-hand grip rule and series circuits.',
introduction='''Touch the two contacts of a small loose loudspeaker with one dry cell for a moment: click! A finger laid on the cone feels it jump out. Turn the cell round: the cone jumps in. "Inside are only a coil and a magnet. Who moves the paper?"''',
presentation='''Step 1: Force on a current. The loudspeaker coil carries a current in the field of a magnet. A current has its own field; the two fields act on each other and the wire is pushed. Show it with a strip of foil that hangs loosely beside a magnet: touch its ends to the cell for one second and it jumps. Draw Figure 1 on the board.
The force is at right angles to the current and to the field. Fleming's left-hand rule: hold thumb, first finger and second finger at right angles to each other. First finger: field, from N to S. Second finger: current, from plus to minus. Thumb: motion.
For a wire at right angles to the field:
F = B × I × L (B in tesla, I in amperes, L in metres).
Example 1: B = 0.4 T, I = 3 A, L = 0.1 m: F = 0.4 × 3 × 0.1 = 0.12 N.
If the wire lies along the field, the force is zero.

Step 2: The motor. Bend the wire to a loop between two poles. On one side the current goes away from us, on the other it comes back. So one side is pushed up, the other down, and the loop turns. After half a turn a split ring changes the connections, so that the push stays in the same turning direction. A fan, a blender and an electric keke all work like this: electrical energy becomes kinetic energy.
End of the first period.

Step 3: Now backwards. If current and field give motion, can motion and field give a current? Move a magnet into a coil that is joined to a meter. Draw Figure 2 on the board and fill in the results with the class:
Magnet moves in: needle to the right.
Magnet rests inside: zero, however strong it is.
Magnet moves out: needle to the left.
Moves faster: larger swing.
This is electromagnetic induction: a change of the magnetic field through a coil makes a voltage in it. If the circuit is closed, a current flows.

Step 4: The laws. The amount of field through the coil is called magnetic flux, measured in webers (Wb).
Faraday's law: the induced voltage is proportional to the rate of change of the flux through the coil and to the number of turns.
E = N × change of flux ÷ time.
Example 2: A coil of 300 turns. The flux through it changes by 0.0004 Wb in 0.06 s. E = 300 × 0.0004 ÷ 0.06 = 2 V.
Lenz's law: the induced current always acts against the change that makes it. Push a north pole in, and the coil pushes back. The hand must do work, and this work becomes electrical energy. If the coil helped us instead, we would get energy from nothing, and that is impossible.

Step 5: Use. Generator: a coil turns in a field and gives a voltage that changes direction, an alternating voltage. Also: bicycle dynamo, microphone, transformer, wireless charger. Students compare: motor, electrical energy in, motion out; generator, motion in, electrical energy out. The same toy motor can do both: turned by hand, it moves the needle of a sensitive meter.

Board summary:
A current in a magnetic field feels a force at right angles to both.
F = B × I × L for a wire at right angles to the field. 0.4 T, 3 A, 0.1 m: 0.12 N.
Left hand: first finger field, second finger current, thumb motion.
Motor: electrical energy to kinetic energy; the split ring keeps the turning direction.
Induction: a change of flux through a coil makes a voltage.
Faraday: E = N × change of flux ÷ time. 300 × 0.0004 ÷ 0.06 = 2 V.
More voltage: faster motion, more turns, stronger magnet.
Lenz: the induced current acts against the change that makes it.
Generator: kinetic energy to electrical energy.''',
evaluation='''1. What do the three fingers show in the left-hand rule?
2. A wire of 0.25 m carries 2 A at right angles to a field of 0.3 T. Find the force.
3. What happens to the force when the direction of the current is reversed?
4. A strong magnet lies still in a coil. What voltage is induced, and why?
5. The flux through a coil of 250 turns changes by 0.0006 Wb in 0.05 s. Calculate the voltage.
6. State Lenz's law and say why it fits the conservation of energy.
Answers:
1. First finger: field; second finger: current; thumb: motion.
2. F = 0.3 × 2 × 0.25 = 0.15 N.
3. It points the opposite way.
4. None, because the flux does not change.
5. E = 250 × 0.0006 ÷ 0.05 = 3 V.
6. The induced current acts against the change that makes it. So work must be done to get electrical energy; none comes from nothing.''',
conclusion='Let the loudspeaker click again; a student explains it with coil, field and force. Then ask, "What would the same loudspeaker do if we spoke into it?" (The moving coil would give a small changing voltage: it would be a microphone.)',
assignment='''1. Find the force on a wire of 0.2 m that carries 2 A at right angles to a field of 0.5 T.
2. List six machines with a motor and two with a generator.
3. A bicycle dynamo gives more light when you ride faster. Explain with Faraday's law.
4. Copy and complete: moves in slowly, small swing to the right; moves in fast, ...; rests, ...; moves out fast, ...
Answers:
1. 0.5 × 2 × 0.2 = 0.2 N.
3. The magnet turns faster, the flux through the coil changes in less time, so the voltage is larger.
4. Large swing to the right; zero; large swing to the left.'''),
care='Read this first: Use one dry cell only, never the mains or a car battery, and close the circuit for a second; foil and wire get hot. Take loudspeakers and motors only from devices that are not joined to the mains. Count strong magnets.')
import math as _m
ang=[round(_m.degrees(_m.atan(m/200*_m.tan(_m.radians(40))))) for m in(50,100,150,200)];assert ang==[12,23,32,40]
assert abs(200*_m.tan(_m.radians(28))/_m.tan(_m.radians(40))-125)<3
Y.new(3,9,['Construction of Simple Measuring Instruments'],dict(topic='Construction of Simple Measuring Instruments',subtopic='A continuity tester and a simple current detector with its own scale',minutes=80,
objectives=B+'''1. build a continuity tester and use it on wires and materials.
2. explain how a coil and a compass needle show a current.
3. calibrate a simple meter with known currents.
4. judge a home-made instrument by its zero, its range and its sensitivity.''',
materials='For each group two 1.5 V cells, a torch bulb or an LED with a 100 Ω resistor, wires with bare ends, tape, a match box, about 3 m of thin insulated wire, a small compass or magnetised needle, card, things to test (key, coin, pencil sharpened at both ends, plastic pen, dead cable). For the teacher one ammeter and a variable resistor.',
previous_knowledge='Students can build a series circuit, know conductors and insulators, and have seen a current turn a compass needle.',
introduction='''Hold up a cable that looks perfect but is broken inside (prepare one that is joined to nothing). "The shop asks ₦2,500 for a new one. Is the cable guilty, or the socket? Your eyes cannot see it. In fifteen minutes you will hold a tool that can, and it costs almost nothing."''',
presentation='''Step 1: What an instrument needs. Every measuring instrument has three parts: something that reacts (a spring, a coil), something that shows it (a pointer, a lamp) and a scale that gives a number with a unit. Without a scale it is only a detector: it says yes or no.

Step 2: The continuity tester. Draw Figure 1 on the board. Two cells, a bulb and two free wires, the probes. Continuity means that there is an unbroken path for the current. First touch the probes together: the bulb must light, otherwise the tester itself is faulty. Then test the things on the table and fill in a table with the columns thing, my guess, result. Key, coin and pencil lead: the bulb lights (dimly with the lead, which has some resistance). Pen and wood: no light. Test the dead cable, one core after the other. Only parts that are joined to nothing may be tested.
End of the first period.

Step 3: The current detector. Wind 40 turns of thin insulated wire round the tray of a match box and leave two long ends. Put the compass inside, so that the needle lies along the wire. Draw Figure 2 on the board. Turn the box until the needle points to 0 on a card with degrees. A current in the coil makes a field across the needle, and the needle turns; the greater the current, the larger the angle. Turn the cell round and it goes to the other side. More turns make the instrument more sensitive: a smaller current gives the same angle.

Step 4: Calibration. To calibrate means to compare an instrument with a trusted one and to mark its scale. The teacher joins detector, ammeter, variable resistor and cell in series, so that the same current passes through both. One class wrote:
Current (mA): 0, 50, 100, 150, 200. Angle (°): 0, 12, 23, 32, 40.
Draw Figure 3 on the board. The graph is a curve: the first 50 mA turn the needle by 12°, the last 50 mA by only 8°. So the marks on the card do not stand at equal distances. Now an unknown current turns the needle by 28°. Go from 28° across to the curve and down: about 125 mA.

Step 5: Judge it. Ask four questions. Is the zero right? What is the greatest value it can show (range)? What is the smallest change it can show (sensitivity)? Do three readings of the same thing agree? A magnet or iron nearby spoils this detector, so it stays away from the loudspeaker of last week. Groups write their name, the unit mA and the date on the card. That is what a factory does too.

Board summary:
Instrument = part that reacts + pointer or lamp + scale with a unit. Without a scale: detector.
Continuity tester: cells, bulb, two probes in series. Light = unbroken path. First touch the probes together.
Test only parts that are joined to nothing.
Current detector: coil round a compass needle; larger current, larger angle; more turns, more sensitive.
Calibrate: compare with a trusted instrument and mark the scale.
Current (mA): 0, 50, 100, 150, 200. Angle: 0°, 12°, 23°, 32°, 40°.
28° on the curve: about 125 mA.
Check: zero, range, sensitivity, repeated readings.''',
evaluation='''1. Name the three parts that every measuring instrument needs.
2. Why must the probes of a continuity tester first touch each other?
3. The tester lights with a coin and stays dark with a pen. What do you conclude?
4. What does it mean to calibrate an instrument?
5. Read from the graph the angle for 75 mA (about) and the current for 32°.
6. How can the current detector be made more sensitive?
Answers:
1. A part that reacts, a pointer or other display, a scale with a unit.
2. To make sure that the tester itself works.
3. The coin conducts; the pen is an insulator.
4. To compare it with a trusted instrument and to mark its scale.
5. About 17° to 18°; 150 mA.
6. Wind more turns of wire on it.''',
conclusion='The group with the broken cable shows which core is open and the class decides: repair or buy? Lay all detectors side by side in the same circuit and compare the readings; talk about why they differ (turns, position of the needle, reading from the side).',
assignment='''1. Make a measuring cylinder: paste a paper strip on a straight clear bottle, pour in water 50 cm³ at a time with a medicine cup or syringe without needle, and mark each level. Measure the volume of a stone with it.
2. A rubber band is 10.0 cm long. With loads of 1 N, 2 N and 3 N it measures 11.5 cm, 13.0 cm and 14.5 cm. What load gives 13.75 cm?
3. Draw the circuit of the continuity tester with symbols.
4. Two students read the same needle, one from above and one from the side. Who is right, and what is the name of the error?
Answers:
2. It grows 1.5 cm for each newton. (13.75 − 10.0) ÷ 1.5 = 2.5 N.
3. Two cells, bulb, gap between two probes, all in series.
4. The one who looks straight from above; the error of the other is called parallax.'''),
care='Read this first: Test only things that are joined to nothing, never a wall socket, an appliance or a phone. Two dry cells are enough. Open the circuit when nobody reads, for the thin wire gets warm. The LED needs its resistor.')
assert abs((13.75-10)/1.5-2.5)<1e-9 and 11.8<_m.degrees(_m.atan(75/200*_m.tan(_m.radians(40))))<18
I_=[.10,.20,.31,.40,.50];V_=[1.2,2.5,3.6,4.9,6.0];R_=[round(v/i,1) for v,i in zip(V_,I_)];assert R_==[12.0,12.5,11.6,12.2,12.0],R_
Rm=sum(v/i for v,i in zip(V_,I_))/5;assert round(Rm,1)==12.1;assert round(3.6/.13,1)==27.7
Y.new(3,10,['Software and Data Analysis'],dict(topic='Software and Data Analysis',subtopic='Kinds of software for physics; a spreadsheet, a graph and errors in data',minutes=80,
objectives=B+'''1. name kinds of software that help in physics.
2. enter measurements in a spreadsheet and write formulas for a new column and a mean.
3. draw a graph of the data and read its slope.
4. find a wrong value in a table and decide what to do with it.''',
materials='A computer or phone with a spreadsheet if there is one; otherwise a large paper grid with columns A to C, squared paper, ruler, calculators.',
previous_knowledge='Students can use R = V ÷ I, can plot a graph of V against I and find its slope.',
introduction='''Write five divisions on the board, such as 4.9 ÷ 0.40. Half the class calculates by hand, the other half plays "computer": each student does only one division, all at once, and calls the result. Compare the times. "A computer is this second team, only faster. But who tells it what to divide?"''',
presentation='''Step 1: Software for physics. Software means the programs that tell a computer what to do. In physics we meet:
spreadsheets, which calculate tables and draw graphs;
programs that read sensors and store the values every second;
simulations, which show experiments that are too dangerous, too slow or too costly;
word processors for the report, and drawing programs for circuits.
The computer never replaces the experiment. It works on numbers that somebody has measured with care.

Step 2: The data. Groups measured a resistor, five times, with the current in amperes and the p.d. in volts. Draw Figure 1 on the board as a paper spreadsheet. Column A holds I, column B holds V. The first row holds names and units. Every number has its own cell, without a unit, or the program takes it for a word.

Step 3: Formulas. In cell C2 we write =B2/A2. The program divides what stands in B2 by what stands in A2: 1.2 ÷ 0.10 = 12.0. Copy the formula down and the row numbers change by themselves: C3 holds =B3/A3. The results, rounded to one place: 12.0, 12.5, 11.6, 12.2, 12.0 ohms.
In C7 we write =AVERAGE(C2:C6). The mean is 12.1 Ω.
If a number in column A or B is corrected, all results change at once. That is the power of a formula. Students without a computer are the cells: each holds a card with a formula and answers when a new value is called.
End of the first period.

Step 4: The graph. Mark columns A and B and choose a chart with single points (scatter chart). Put I across and V upwards, write names and units on the axes. Draw Figure 2 on the board. The points lie close to one straight line through the origin. For the slope take two points far apart on the line: (0, 0) and (0.50, 6.0): 6.0 ÷ 0.50 = 12 Ω. Slope and mean agree. The small distances of the points from the line are random errors.

Step 5: A value that does not fit. Suppose somebody typed 0.13 in place of 0.31 in row 4. Then the resistance in this row is 3.6 ÷ 0.13 = 27.7 Ω, and the point lies far from the line. What now? First compare with the notebook: a typing error is corrected. If the notebook also says 0.13, measure again. A value is never simply rubbed out because we do not like it; it is marked and the reason written beside it. Data that somebody has invented are worse than no data.

Step 6: Report. A good report gives question, method, table, graph, result with unit, and one sentence on the errors: "The resistor has about 12 Ω; single readings differ by up to 0.5 Ω."

Board summary:
Software: programs that tell the computer what to do.
For physics: spreadsheet, sensor program, simulation, word processor.
Spreadsheet: columns A, B, C; rows 1, 2, 3; one number in each cell; units in the first row.
Formula starts with =. C2: =B2/A2. Mean: =AVERAGE(C2:C6).
Results: 12.0, 12.5, 11.6, 12.2, 12.0 Ω; mean 12.1 Ω.
Graph: scatter chart; I across, V upwards; slope = 6.0 ÷ 0.50 = 12 Ω.
Strange value: check the notebook, measure again, mark it; never rub it out or invent data.''',
evaluation='''1. Name three kinds of software used in physics and the task of each.
2. Which formula in C5 gives V ÷ I, if I is in column A and V in column B?
3. Why are the units written in the first row and not beside each number?
4. What does =AVERAGE(B2:B6) do?
5. A line passes through (0, 0) and (0.40 A, 3.2 V). Find the resistance.
6. One point lies far from the line. State the first two things you do.
Answers:
1. For example: spreadsheet, calculates and draws graphs; simulation, shows experiments that are hard to do; sensor program, stores readings.
2. =B5/A5
3. With a unit in the cell the program takes the entry for a word and cannot calculate.
4. It gives the mean of the five numbers in cells B2 to B6.
5. 3.2 ÷ 0.40 = 8 Ω.
6. Compare it with the notebook; if it is written so there, measure again.''',
conclusion='Repeat the race of the beginning: change one value of V and let the "cells" call the new results. A student finishes the sentence: "The computer calculates, but we must ..." (measure honestly, write the right formula, judge the result).',
assignment='''1. The data of a second resistor: I = 0.10, 0.20, 0.30, 0.40 A; V = 0.8, 1.7, 2.4, 3.2 V. Calculate R for each row and the mean.
2. Draw the graph of these values and find the slope.
3. Write the formula for the weight in C2, if the mass in kg stands in B2 (g = 10 m/s²).
4. Time how long a ball rolls down a board from three heights, three times each. Set the data out as a spreadsheet page on paper with a column for the mean.
Answers:
1. 8.0, 8.5, 8.0, 8.0 Ω; mean 8.1 Ω.
2. About 8 Ω.
3. =B2*10'''),
care='Read this first: Only you measure with real cells and a resistor of about 12 Ω, if you want fresh data; 6 V are enough and the resistor gets warm. Without a computer the lesson works fully on paper.')
assert abs(1.7/.2-8.5)<1e-9 and round((8+8.5+8+8)/4,1)==8.1
vd=lambda r:5*10000/(10000+r);assert vd(2500)==4 and vd(40000)==1 and vd(10000)==2.5
d1,d2=_m.hypot(62-45,6-2),_m.hypot(70-62,7-6);assert round(d1,1)==17.5 and round(d2,1)==8.1
Y.new(3,11,['Sensors and Detectors','Introduction to Artificial Intelligence'],dict(topic='Sensors, Detectors and Artificial Intelligence',subtopic='How sensors turn physics into numbers and how a program learns from these numbers',minutes=80,
objectives=B+'''1. define sensor and detector and give examples with the physical quantity of each.
2. calculate the output of a light sensor in a voltage divider and a distance from an echo.
3. explain how a detector decides with a threshold.
4. describe in simple words how artificial intelligence learns from sensor data, and state its limits.''',
materials='A phone with an automatic screen light or a torch, a thermometer, a magnet, chalk, a tape, paper strips; a light-dependent resistor and a meter if the school has them.',
previous_knowledge='Students know resistors in series, heat, sound, and how data are put into a table and a graph.',
introduction='''Cover the light sensor of a phone with a finger, if its screen light is set to automatic: the screen gets darker. (Without a phone: a student with closed eyes says when the hand of a classmate comes near his cheek.) "The phone has no eyes. What has it noticed, and what did it do with it?"''',
presentation='''Step 1: Sensor and detector. A sensor changes a physical quantity into an electrical signal that can be measured. Students find the quantity: thermistor (temperature), light-dependent resistor or LDR (light), microphone (sound), pressure sensor (pressure in a tyre), coil (moving magnet), acceleration sensor (turning phone).
A detector says only whether something is there: smoke detector, metal detector, detector for nuclear radiation. Often a detector is a sensor plus a limit, called the threshold. Our own skin, ears and eyes are sensors too, but they cannot give a number with a unit.

Step 2: From light to voltage. An LDR has a high resistance in the dark and a low one in light. Draw Figure 1 on the board. LDR and a fixed resistor of 10,000 Ω stand in series on 5 V. The voltage across the fixed resistor is the output:
V = 5 × 10,000 ÷ (10,000 + R), R = resistance of the LDR.
Light, R = 2,500 Ω: V = 5 × 10,000 ÷ 12,500 = 4 V.
Dark, R = 40,000 Ω: V = 5 × 10,000 ÷ 50,000 = 1 V.
Threshold 2.5 V: below it a small computer switches the yard lamp on. Ask what happens if a moth sits on the LDR.

Step 3: Distance from an echo. A sensor at the back of a car sends a short sound that we cannot hear and measures the time until the echo returns. The sound goes there and back, so distance = speed × time ÷ 2.
Speed 340 m/s, time 0.006 s: 340 × 0.006 ÷ 2 = 1.02 m. Students find the distance for 0.003 s (0.51 m).
End of the first period.

Step 4: When one threshold is not enough. A water pump of a town is watched by two sensors, temperature and vibration. A mechanic has marked old readings: healthy or worn. Draw Figure 2 on the board. The healthy pumps lie in one group, near 45 °C and 2 mm/s, the worn ones in another, near 70 °C and 7 mm/s. A new pump shows 62 °C and 6 mm/s. Which group is nearer? From the middle of the healthy group it is 62 − 45 = 17 °C and 6 − 2 = 4 mm/s away, from the middle of the worn group only 70 − 62 = 8 °C and 7 − 6 = 1 mm/s. Answer: probably worn, so a mechanic must look at it.

Step 5: Artificial intelligence. We have just done what a simple AI program does. Artificial intelligence (AI) means programs that do tasks for which people need intelligence, such as recognising, sorting and predicting. In machine learning nobody writes the rule "worn above 58 °C". The program gets many examples with the right answer, the training data, and finds the groups or the rule itself. The chain is: physical quantity, sensor, number, program, decision.
AI in physics: finding a crack in a photo of a bridge, forecasting rain from many weather stations, choosing the rare events in a detector.

Step 6: Limits. The program knows only what the examples show. If all examples come from the cool season, it may call every pump "worn" in the hot months. A dirty sensor gives false numbers, and AI makes a false decision from them very quickly. So a person checks, the sensor is calibrated, and nobody records other people without asking them. Groups design a sensor system for a problem of the school: quantity, sensor, threshold, action, what can go wrong.

Board summary:
Sensor: changes a physical quantity into an electrical signal. Detector: says whether something is there.
Thermistor: temperature. LDR: light. Microphone: sound.
Voltage divider: V = 5 × 10,000 ÷ (10,000 + R). Light: 4 V. Dark: 1 V.
Threshold: the limit at which the system acts.
Echo: distance = speed × time ÷ 2. 340 × 0.006 ÷ 2 = 1.02 m.
AI: programs that recognise, sort or predict. Machine learning: the program finds the rule from training data.
Chain: quantity, sensor, number, program, decision.
Limits: poor or one-sided examples, dirty sensors; a person must check.''',
evaluation='''1. What is a sensor? Name three with the quantity that each measures.
2. How does a detector differ from a measuring instrument?
3. In the light circuit of the lesson the LDR has 10,000 Ω. Find the output voltage.
4. An echo returns after 0.01 s. How far away is the wall (340 m/s)?
5. What are training data?
6. Give two reasons why an AI program can be wrong.
Answers:
1. A part that changes a physical quantity into an electrical signal: thermistor, temperature; LDR, light; microphone, sound.
2. A detector only says yes or no; an instrument gives a number with a unit.
3. 5 × 10,000 ÷ 20,000 = 2.5 V.
4. 340 × 0.01 ÷ 2 = 1.7 m.
5. Many examples with the right answer, from which the program finds its rule.
6. For example: the examples were too few or one-sided; the sensor is dirty or not calibrated.''',
conclusion='Two groups present their system in one minute each; the class names one weak point. Then look back at the year: draw one line on the board from "ruler" in the first term to "sensor" today, and let students call the instruments that stand between them.',
assignment='''1. Find five sensors or detectors at home, in a phone, a car or a shop, and name the physical quantity of each.
2. A tank alarm: the echo of the sensor at the top returns after 0.012 s when the tank is empty and after 0.002 s when it is full. Find both distances to the water or floor (340 m/s).
3. A thermistor has 4,000 Ω at 30 °C and 1,000 Ω at 65 °C. It is in series with 1,000 Ω on 5 V. Find the voltage across the 1,000 Ω resistor at both temperatures.
4. "The computer said so, so it is true." Write five sentences against this, with an example.
Answers:
2. 340 × 0.012 ÷ 2 = 2.04 m; 340 × 0.002 ÷ 2 = 0.34 m.
3. 5 × 1,000 ÷ 5,000 = 1 V; 5 × 1,000 ÷ 2,000 = 2.5 V.'''))
