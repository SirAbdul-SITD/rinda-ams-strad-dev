import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/s2-chemistry']
from y25 import Year,old
from fig import Set
from kit import *
B='s2-chemistry-';K2='s2-chemistry-2025-';Y=Year('s2-chemistry')
CS='Chemical Substances';PT='Periodic Table and Periodicity';MV='Mass-Volume Relationship';IT='Ionic Theory';OR='Oxidation and Reduction';WA='Water';AI='Air';HY='Hydrogen';OX='Oxygen';HL='Halogens';NI='Nitrogen';SU='Sulphur'
HC='Hydrocarbons';AL='Alkanols';EL='Electrolysis';RE='Renewable and Non-Renewable Energy';FA='Chemistry Fair and Career Day'
Y.official([CS,PT,MV,IT,OR,WA,AI,HY,OX,HL,NI,SU,HC,AL,EL,RE,FA])
O='By the end of the lesson, students should be able to:\n'
K=lambda o,t,w,*c:Y.keep(B+o,t,w,list(c))
def eq(a,b,d=6):assert abs(a-b)<=.5001*10**-d,(a,b)
# ================= TERM 1
eq(70*1.5/100,1.05);eq(120*2.5/100,3.0);eq(50*5,250);eq(250/40,6.25);eq(40*5,200);eq(200/50,4)
Y.new(1,1,[CS],{'topic':'Chemical Substances','subtopic':'Food as a chemical substance, additives, their uses and hazards','minutes':80,
'objectives':O+"""1. explain with examples that food consists of chemical substances
2. name the elements in carbohydrates, fats, proteins and salts
3. test foods for starch
4. state kinds of food additives with one use each
5. judge hazards of additives and of forbidden chemicals in food""",
'materials':'Clean empty food packets with labels, iodine tincture from the pharmacy, a dropper, small pieces of yam, bread, boiled egg white and salt on a plate, baking soda, vinegar',
'previous_knowledge':'Students know elements, compounds, covalent molecules, ions, acids and salts from SS 1.',
'introduction':'Read a list aloud: "Water, starch, sucrose, sodium chloride, citric acid, fat, protein. Would you put this into your mouth?" Most will say no. Then hold up a packet of biscuits: "You did it this morning." Ask what the word chemical means to them.',
'presentation':"""Step 1: Everything on the plate is chemical. A chemical substance has a fixed composition and its characteristic properties, whether it comes from a farm or a factory. Vitamin C from an orange and from a tablet is the same compound, C₆H₈O₆. "Natural" does not mean harmless: badly processed cassava holds poisonous cyanide.

Step 2: What food is made of. Draw Figure 1 on the board.
Carbohydrates: sugar and starch; glucose is C₆H₁₂O₆. They give energy.
Fats and oils: also C, H and O, but with less oxygen; much energy.
Proteins: contain nitrogen too, often sulphur; they build the body.
Minerals: ions such as Ca²⁺ for bones and Fe²⁺ for blood.
Vitamins in tiny amounts; and water.
In the body glucose is slowly oxidised: C₆H₁₂O₆ + 6O₂ → 6CO₂ + 6H₂O, and energy is given out.

Step 3: Practical, test for starch. Each group puts one drop of iodine tincture on yam, bread, egg white and salt. Predict first, then write a table. Blue-black shows starch: yam and bread. Egg white and salt only turn yellow-brown. The pieces go into the waste; nobody eats them. Wash hands.
End of the first period.

Step 4: Additives. An additive is a substance put into food in a small amount for a special purpose. Draw Figure 2 on the board, an invented label. Students find each kind on their own packets:
Preservatives stop germs: common salt, sugar, sodium benzoate.
Antioxidants stop fat from going rancid: vitamin C, vitamin E.
Colours; sweeteners and flavours, for example vanillin.
Emulsifiers keep oil and water mixed.
Raising agents: baking soda gives carbon dioxide in the oven: 2NaHCO₃ → Na₂CO₃ + H₂O + CO₂.
Show it cold with vinegar in a cup.

Step 5: Hazards. The amount decides. Example: a limit is 5 mg of a sweetener for each kg of body mass in a day. For a student of 50 kg: 50 × 5 = 250 mg. One bottle of drink contains 40 mg, so 250 ÷ 40 = 6.25: the seventh bottle is over the limit.
Even salt harms: too much raises the blood pressure.
Forbidden in food, but sometimes found: potassium bromate in bread, insecticide on beans, cloth dye in palm oil, and calcium carbide to ripen fruit: CaC₂ + 2H₂O → Ca(OH)₂ + C₂H₂. The carbide often contains poisonous arsenic.
Read the label: list of contents, NAFDAC number, expiry date.

Board summary:
Chemical substance: fixed composition, characteristic properties; natural or made.
Carbohydrates, fats: C, H, O. Proteins: C, H, O, N, often S. Minerals: ions, Ca²⁺, Fe²⁺.
C₆H₁₂O₆ + 6O₂ → 6CO₂ + 6H₂O: energy for the body.
Starch + iodine: blue-black.
Additive: put into food in a small amount for a purpose.
Kinds: preservative, antioxidant, colour, sweetener, flavour, emulsifier, raising agent.
2NaHCO₃ → Na₂CO₃ + H₂O + CO₂.
The amount decides whether it harms: 50 kg × 5 mg = 250 mg a day.
Forbidden: potassium bromate, insecticides, cloth dyes, calcium carbide for fruit.
Check: contents, NAFDAC number, date.""",
'evaluation':"""1. Is table salt a chemical substance? Give a reason.
2. Which element is found in every protein, but not in fats?
3. How do you test bread for starch, and what do you see?
4. Match the additive with its use: (a) sodium benzoate (b) vitamin E (c) baking soda; it gives gas, it stops germs, it stops fat from going rancid.
5. A packet holds 70 g of noodles with 1.5% salt. How much salt is in it?
6. Why must fruit not be ripened with calcium carbide?
Answers:
1. Yes: it has a fixed composition, NaCl, and characteristic properties.
2. Nitrogen.
3. Put a drop of iodine tincture on it; it turns blue-black.
4. (a) Stops germs (b) stops fat from going rancid (c) gives gas.
5. 70 × 1.5 ÷ 100 = 1.05 g.
6. It often contains poisonous arsenic, and it is forbidden.""",
'conclusion':'Read the list from the beginning of the lesson again. This time students answer with the job of each substance in the food. One student completes: "A chemical in food is harmful when ..." (it is forbidden, or the amount is too large).',
'assignment':"""1. Copy the contents from one food packet at home. Name two additives and their purposes.
2. The limit of the sweetener in step 5 is 5 mg for each kg. How many tablets of 50 mg may a person of 40 kg take in a day at most?
3. 120 g of a snack contain 2.5% salt. What mass is that? A person should not take more than about 5 g in a day. Comment.
4. Explain in three sentences why "without chemicals" on a food packet cannot be true.
Answers:
2. 40 × 5 = 200 mg; 200 ÷ 50 = 4 tablets.
3. 120 × 2.5 ÷ 100 = 3.0 g; more than half of the amount for a day in one snack.
4. Every food consists of chemical substances such as water, starch and protein; the writer means "without additives"."""},
care='Read this first: Iodine tincture stains and is poisonous; the tested food goes into the waste. Ask about food allergies before packets or eggs are handed round, and let nobody taste anything.')
Y.adapt(B+'1-01',1,2,[PT],{'materials':[('copper wire','copper wire, iron nail')],
'objectives':[('4. name typical properties of transition metals.','4. name typical properties of transition metals.\n5. place the lanthanides and actinides and name uses.')],
'presentation':[(' Tell the story briefly. In 1869',' In 1869'),(' "Periodic" means that similar properties come back after regular intervals.',''),
 ('f-block: two long rows, usually printed below the table.\n','f-block: two long rows, printed below the table to save space. The lanthanides (57 lanthanum to 71 lutetium) are soft, shiny metals, mostly with ions 3+, very alike; neodymium makes strong magnets in loudspeakers. The actinides (89 actinium to 103 lawrencium) are all radioactive; uranium is the fuel of nuclear power stations.\n'),
 (' Potassium reacts more violently than sodium, sodium more than lithium. Do not show it; describe it.',' Potassium is more violent than sodium. Only describe it.'),
 ('\nAsk: "Why are all alkali metals alike?" (Same number of outer electrons.)',''),("Example: chlorine 2, 8, 7: period 3, group 7.\n",''),
 ('d (transition metals), f.','d (transition metals), f.\nf-block: lanthanides 57 to 71 (neodymium: magnets); actinides 89 to 103, all radioactive (uranium: nuclear fuel).')],
'evaluation':[('6. Give three typical properties of transition metals.\n','6. Give three typical properties of transition metals.\n7. In which block are the lanthanides and actinides? What do all actinides have in common?\n'),('formation of complex ions, catalysts.','formation of complex ions, catalysts.\n7. In the f-block; all actinides are radioactive.')]})
Y.adapt(B+'1-02',1,3,[PT],{'subtopic':'Trends: atomic size, ionisation energy, electron affinity, electronegativity; the diagonal relationship',
'objectives':[('4. compare the size of an atom with the size of its ion.','4. compare the size of an atom with the size of its ion.\n5. explain the diagonal relationship with an example.')],
'presentation':[(' Write both on the board; every trend follows from them.',' Every trend follows from them.'),('So sodium is larger than chlorine.\n',''),(' (Noble gases: full shell.)',' (Noble gases.)'),(' (Group 1: one electron far outside.)',' (Group 1.)'),
 (', or let students plot it from these values in kJ/mol: Li 520, Be 900, B 801, C 1086, N 1402, O 1314, F 1681, Ne 2081, Na 496.','. Some values in kJ/mol: Li 520, F 1681, Ne 2081, Na 496.'),
 (' Small steps back at B and O come from the start of the p orbitals and from the first pair in a p orbital.',''),
 (' Atoms of group 7 give out much energy here.',''),
 ('\nPairs of students explain to each other: "Why is potassium more reactive than sodium?" (Larger atom, more screening, lower ionisation energy: it loses its electron more easily.)',"""

Step 6: The diagonal relationship. The first element of a main group often resembles the second element of the next group: Li and Mg, Be and Al, B and Si. Draw Figure 3 on the board. A step to the right makes the atom smaller, a step down larger; the changes nearly cancel.
Li and Mg: both form a nitride with nitrogen: 6Li + N₂ → 2Li₃N; 3Mg + N₂ → Mg₃N₂.
Be and Al: oxides amphoteric. B and Si: metalloids, acidic oxides."""),
 (' (Na and Cl), a small one a polar covalent bond (H and Cl), none a pure covalent bond (Cl and Cl).',', a small one a polar covalent bond, none a pure covalent bond.'),
 ('Oxides across period 3: basic, amphoteric, acidic.','Oxides across period 3: basic, amphoteric, acidic.\nDiagonal relationship: Li and Mg, Be and Al, B and Si are alike, because size and electronegativity are close.')],
'evaluation':[('6. What is electronegativity, and which element has the highest?\n','6. What is electronegativity, and which element has the highest?\n7. Which element of group 3 resembles beryllium? Name one common property and the reason.\n'),('attract the shared electrons in a covalent bond; fluorine.','attract the shared electrons in a covalent bond; fluorine.\n7. Aluminium: both have amphoteric oxides; their atoms have similar electronegativity and pull on electrons.')]})
K('1-03',1,4,MV);K('1-04',1,5,MV);K('2-01',1,6,MV)
eq(.56/22.4,.025);eq(1.10/.025,44);eq(.025*2,.05);eq(1.10/.05,22);eq(9/180/.25,.2);eq(342/342/.788,1.27,2);eq(1130-342,788);eq(.224/22.4,.01);eq(.32/.01,32);eq(10.1/101/.4,.25);eq(.4*.5*58.5,11.7);eq(12/60/.8,.25);eq(.28/22.4,.0125);eq(.35/.0125,28);eq(5.85/58.5/.2,.5)
Y.new(1,7,[MV],{'topic':'Mass-Volume Relationship','subtopic':'Relative density of gases (vapour density) and molality','minutes':80,
'objectives':O+"""1. define the relative density (vapour density) of a gas
2. calculate molar mass from relative density and the other way round
3. predict whether a gas rises or sinks in air
4. define molality and calculate it
5. distinguish molality from molarity""",
'materials':'Two equal thin plastic bags, a ruler as a balance, thread, baking soda, vinegar, a bottle, table salt, a kitchen balance if available, calculators',
'previous_knowledge':'Students know the mole, the molar volume 22.4 dm³ at s.t.p. and concentration in mol/dm³.',
'introduction':'Tell two short news items. "In Jos a balloon with helium flew away from a birthday party. In Warri cooking gas from a leaking cylinder collected on the kitchen floor and caught fire from a stove at the other end." Ask: "Both are gases. Why does one climb and the other creep?"',
'presentation':"""Step 1: Weigh equal volumes. Avogadro: equal volumes of gases at the same temperature and pressure contain equal numbers of molecules. So the masses of equal volumes compare the masses of the molecules.
Relative density (vapour density) = mass of a volume of the gas ÷ mass of the same volume of hydrogen, at the same temperature and pressure. It has no unit.

Step 2: The link with molar mass. One mole of hydrogen, H₂, has 2 g. So
relative density = M ÷ 2, or M = 2 × relative density.
CO₂: 44 ÷ 2 = 22. NH₃: 17 ÷ 2 = 8.5. Air: 29 ÷ 2 = 14.5 (29 is an average).
Draw Figure 1 on the board. Gases left of the air line rise, gases right of it sink. Cooking gas is a mixture of propane, C₃H₈ (44 ÷ 2 = 22), and butane, C₄H₁₀ (58 ÷ 2 = 29). It sinks and creeps along the floor.
Demonstration: hang two equal open bags on the ends of a balanced ruler. Pour carbon dioxide from the bottle with baking soda and vinegar into one bag, without the liquid. This side goes down slowly.

Step 3: Find the molar mass. Example 1: 560 cm³ of a gas at s.t.p. have a mass of 1.10 g.
n = 0.560 ÷ 22.4 = 0.025 mol. Mass of the same volume of hydrogen = 0.025 × 2 = 0.050 g.
Relative density = 1.10 ÷ 0.050 = 22; M = 2 × 22 = 44 g/mol.
Example 2: A hydrocarbon has the empirical formula CH₂ and the relative density 21. M = 42. CH₂ has 14; 42 ÷ 14 = 3. Molecular formula C₃H₆.
End of the first period.

Step 4: Molality. Molality = moles of solute ÷ mass of the solvent in kg. Unit: mol/kg.
Example 3: 9.0 g of glucose (180 g/mol) in 250 g of water.
n = 9.0 ÷ 180 = 0.050 mol. Molality = 0.050 ÷ 0.250 = 0.20 mol/kg.
Draw Figure 2 on the board. Molarity counts the volume of the whole solution; molality counts only the mass of the solvent.
Why two measures? A warm solution expands, so its molarity falls a little. Mass does not change with temperature, so molality stays the same.

Step 5: Compare them. Example 4: 1 dm³ of a sugar solution has a mass of 1130 g and contains 342 g of sugar (342 g/mol).
Molarity = 1.0 mol ÷ 1 dm³ = 1.0 mol/dm³.
Water = 1130 − 342 = 788 g = 0.788 kg. Molality = 1.0 ÷ 0.788 = 1.27 mol/kg.
In very dilute solutions in water the two numbers are almost equal. Practical: groups work out how to make a 0.50 mol/kg salt solution with 200 g of water: 0.10 mol = 5.85 g of NaCl. They weigh, dissolve and label it. Wash hands.

Board summary:
Relative density of a gas = mass of a volume of gas ÷ mass of the same volume of hydrogen (same temperature and pressure). No unit.
M = 2 × relative density. CO₂: 22; air: 14.5.
Lighter than air rises (H₂, CH₄, NH₃); denser sinks (CO₂, C₃H₈, Cl₂).
560 cm³ at s.t.p., 1.10 g: 0.025 mol, relative density 22, M = 44 g/mol.
Molality = moles of solute ÷ kg of solvent (mol/kg). Not changed by temperature.
Molarity = moles of solute ÷ dm³ of solution (mol/dm³).
9.0 g glucose in 250 g water: 0.050 ÷ 0.250 = 0.20 mol/kg.""",
'evaluation':"""1. Define the relative density of a gas.
2. Calculate the relative density of (a) SO₂ (b) CH₄. Which of them sinks in air?
3. 224 cm³ of a gas at s.t.p. have a mass of 0.32 g. Find its molar mass and relative density.
4. What is the difference between molarity and molality?
5. 10.1 g of KNO₃ (101 g/mol) are dissolved in 400 g of water. Calculate the molality.
6. Why does cooking gas from a leak collect near the floor?
Answers:
1. The mass of a volume of the gas divided by the mass of the same volume of hydrogen at the same temperature and pressure.
2. (a) 64 ÷ 2 = 32 (b) 16 ÷ 2 = 8. SO₂ sinks.
3. n = 0.224 ÷ 22.4 = 0.010 mol; M = 0.32 ÷ 0.010 = 32 g/mol; relative density 16.
4. Molarity: moles in 1 dm³ of solution; molality: moles in 1 kg of solvent.
5. 0.10 ÷ 0.400 = 0.25 mol/kg.
6. Propane (22) and butane (29) have a higher relative density than air (14.5), so the gas collects at the floor.""",
'conclusion':'Go back to Jos and Warri: two students explain the news with the numbers 2 (helium, 4 ÷ 2) and 22 and 29 (propane and butane) against 14.5. The class repeats: molarity, dm³ of solution; molality, kg of solvent.',
'assignment':"""1. Order by relative density: Cl₂, N₂, CO₂, He. Which ones rise in air?
2. A compound has the empirical formula CH and the relative density 39. Find its molecular formula.
3. What mass of NaCl is needed for a 0.40 mol/kg solution with 500 g of water?
4. 12 g of urea (60 g/mol) are dissolved in 800 g of water. Calculate the molality.
5. 280 cm³ of a gas at s.t.p. weigh 0.35 g. Is it N₂, O₂ or CO₂?
Answers:
1. He 2, N₂ 14, CO₂ 22, Cl₂ 35.5; He rises, N₂ is only a little lighter than air.
2. M = 78; 78 ÷ 13 = 6; C₆H₆.
3. 0.40 × 0.500 = 0.20 mol; 0.20 × 58.5 = 11.7 g.
4. 0.20 ÷ 0.800 = 0.25 mol/kg.
5. 0.0125 mol; 0.35 ÷ 0.0125 = 28 g/mol: N₂."""},
care='Read this first: Use only carbon dioxide from baking soda and vinegar for the bag test. Never let cooking gas or petrol vapour out to show that it sinks.')
K('2-02',1,8,MV);K('2-03',1,9,MV)
Y.adapt(B+'3-02',1,10,[OR],{'previous_knowledge':'Students know ions, valency, ionic equations and electrons in shells.'})
K('3-03',1,11,OR)
# ================= TERM 2
eq(178-298*.161,130.0,1);eq(178-1200*.161,-15.2,1);eq(-50+300*.1,-20);eq(60/.2,300)
Y.adapt(B+'1-05',2,1,[RE],{'subtopic':'Energy changes in reactions: enthalpy, measuring heat, entropy and free energy',
'objectives':O+"""1. distinguish exothermic from endothermic reactions with examples.
2. draw and read energy level diagrams.
3. calculate the heat of a reaction from a temperature change.
4. define heat of neutralisation and heat of combustion.
5. explain entropy and use ΔG = ΔH − TΔS to decide whether a change is spontaneous.""",
'previous_knowledge':'Students know the kinetic theory, simple reactions of acids, the mole and titration.',
'presentation':[(', baking soda with lime juice.\n','.\n'),(' Students show with their hands: down = exothermic, up = endothermic, while you call examples.',''),
 (' A weak acid gives a little less heat, since some energy is used to split its molecules.',''),
 ("""Step 5: Important heats. Each is the heat change for one mole.
Heat of neutralisation: one mole of water is formed from an acid and an alkali.
Heat of combustion: one mole of a substance burns completely in oxygen.
Heat of solution: one mole of a substance dissolves in much water.
Heat of formation: one mole of a compound is formed from its elements.
Example: burning 1 mol of methane gives 890 kJ. How much heat does 8 g give (CH₄ = 16)? 8 ÷ 16 = 0.5 mol; 0.5 × 890 = 445 kJ.""",
"""Step 5: Heat of combustion: one mole of a substance burns completely in oxygen. Methane (16 g/mol) gives 890 kJ/mol; 8 g give 0.5 × 890 = 445 kJ.

Step 6: Which way by itself? Entropy S measures the disorder of the particles. It grows when a solid melts, a liquid evaporates or a gas is formed. A change that goes without steady help from outside is spontaneous. Two things favour it: giving out heat and gaining disorder. The free energy change joins them: ΔG = ΔH − TΔS, T in kelvin. ΔG negative: spontaneous; zero: equilibrium; positive: not spontaneous.
CaCO₃ → CaO + CO₂: ΔH = +178 kJ/mol, ΔS = +0.161 kJ/(K mol).
At 298 K: ΔG = 178 − 48.0 = +130.0 kJ/mol. At 1200 K: 178 − 193.2 = −15.2 kJ/mol: only the hot kiln makes lime.
Draw Figure 3 on the board; groups find an example for one line."""),
 ("""Heat of combustion: one mole burns completely.
Heat of solution: one mole dissolves in much water.
Heat of formation: one mole of a compound is formed from its elements.""","""Heat of combustion: one mole burns completely.
Entropy S: disorder of the particles; it grows from solid to liquid to gas.
ΔG = ΔH − TΔS; ΔG negative: spontaneous.
Limestone: +130.0 kJ/mol at 298 K, −15.2 kJ/mol at 1200 K.""")],
'evaluation':[('6. Why is the heat of neutralisation of ethanoic acid smaller than that of hydrochloric acid?','6. A reaction has ΔH = −50 kJ and ΔS = −0.10 kJ/K. Calculate ΔG at 300 K. Is the reaction spontaneous?\n7. Does the entropy rise or fall when (a) water boils (b) rain drops freeze?'),
 ('6. Ethanoic acid is weak; part of the energy is used to split its molecules into ions.','6. ΔG = −50 − 300 × (−0.10) = −50 + 30 = −20 kJ; yes.\n7. (a) Rises (b) falls.')],
'assignment':[('Calculate the heat taken in and the heat of solution. Take','Calculate the heat taken in and ΔH for one mole. Take'),
 ('4. List three reactions at home or in the body and say whether they are exothermic or endothermic.','4. A reaction has ΔH = +60 kJ and ΔS = +0.20 kJ/K. Above which temperature is it spontaneous?'),
 ('4. For example cooking gas burning, respiration (exothermic); baking soda with lime juice, photosynthesis in leaves (endothermic).','4. ΔG = 0 at 60 ÷ 0.20 = 300 K; spontaneous above 300 K.')]})
eq(30/20,1.5);eq(5/20,.25)
Y.adapt(B+'1-08',2,2,[MV],{'subtopic':'Rate of reaction: volume and time, collision theory, factors and catalysts',
'objectives':O+"""1. define the rate of a reaction and calculate it from a table of volume and time.
2. explain with the collision theory when a collision leads to a reaction.
3. explain the effect of concentration, pressure, temperature, surface area and light on the rate.
4. sketch curves of the same reaction under different conditions.
5. explain with an energy profile how a catalyst works.""",
'materials':'Egg shell in big pieces and as powder, vinegar, water, hand-warm water, clear cups, raw potato or yam piece, hydrogen peroxide 3% from the pharmacy (teacher), clock, squared paper',
'previous_knowledge':'Students know the mole, molar volume, exothermic and endothermic reactions and the kinetic theory.',
'presentation':"""Step 1: What rate means. The rate of a reaction is the change in the amount or concentration of a reactant or product in a unit of time: rate = change ÷ time. We follow what can be seen: the volume of a gas, the loss of mass, a colour or a precipitate.
Marble with excess acid gave this gas:
Time (s): 0, 20, 40, 60, 80, 100, 120.
Volume of CO₂ (cm³): 0, 30, 48, 58, 63, 65, 65.
Students plot it. Draw Figure 1 on the board.
First 20 s: 30 ÷ 20 = 1.5 cm³/s. From 60 s to 80 s: (63 − 58) ÷ 20 = 0.25 cm³/s.
Steep means fast, flatter means slower, level means finished: the marble is used up.

Step 2: Collision theory. Particles must collide before they can react, but only effective collisions count: the particles have at least a minimum energy, the activation energy, and hit each other in the right position. The rate depends on the number of effective collisions per second. It falls with time, because fewer particles are left.

Step 3: Fair tests in groups. Each group changes one thing with egg shell and vinegar and times the strong bubbling.
A: undiluted vinegar, and with the same volume of water. B: big pieces and powder. C: cold and hand-warm vinegar.
Explanations:
Concentration (gases: pressure): more particles in the same space, more collisions.
Surface area: only particles on the surface can be hit; powder has far more surface.
Temperature: the particles collide more often, and above all many more have the activation energy. For many reactions 10 °C more make the rate about twice as large: from 30 °C to 60 °C 2 × 2 × 2 = 8 times.
Light starts some reactions, such as photosynthesis.
Wash hands.
End of the first period.

Step 4: Read the curves. Draw Figure 2 on the board. Same amounts, but warmer, finer or with a catalyst: steeper at first, finished earlier, same height. Half the marble: half the height.

Step 5: Catalysts. A catalyst changes the rate of a reaction and is chemically unchanged at the end.
Demonstration (teacher, with goggles): a small piece of raw potato in a little 3% hydrogen peroxide foams; an enzyme splits it: 2H₂O₂ → 2H₂O + O₂. Manganese(IV) oxide does the same.
Draw Figure 3 on the board. The catalyst offers a way with a lower activation energy. ΔH and the amount of product do not change.
In use: iron for ammonia, vanadium(V) oxide for sulphuric acid, nickel for margarine, enzymes in the body.
Return to Aunt Halima: cutting gives surface; potash changes the beans so that they soften; the closed pot keeps heat in; a stronger fire hardly helps once the water boils.

Board summary:
Rate = change in amount or concentration ÷ time (cm³/s, g/s).
First 20 s: 30 ÷ 20 = 1.5 cm³/s; 60 s to 80 s: 0.25 cm³/s.
Effective collision: at least the activation energy, right position.
Faster with: higher concentration or gas pressure; larger surface area; higher temperature (about twice for every 10 °C); light, in some reactions; a catalyst.
Same amounts, faster reaction: steeper curve, same final height.
Catalyst: changes the rate, is unchanged at the end; lower activation energy; same ΔH.
Examples: MnO₂ for 2H₂O₂ → 2H₂O + O₂; Fe for ammonia; V₂O₅ for sulphuric acid.""",
'evaluation':[('2. Give two reasons why a higher temperature makes a reaction faster.\n3. ','2. Use the table of step 1: calculate the average rate between 20 s and 40 s.\n3. '),
 ('2. The particles move faster and collide more often; many more of them have at least the activation energy.','2. (48 − 30) ÷ 20 = 0.9 cm³/s.')]})
K('2-04',2,3,WA)
eq(.324/162,.002);eq(.002*100,.2)
Y.adapt('s1-chemistry-3-08',2,4,[WA],{'topic':'Water','subtopic':'Hardness of water: causes, comparison with soap, removal, good and bad effects',
'objectives':O+"""1. define hard water and state what causes it.
2. distinguish temporary from permanent hardness.
3. compare the hardness of water samples with soap.
4. describe with equations how hardness is removed.
5. calculate the mass of crust that temporary hardness leaves.""",
'materials':'Bottles with rain water, water from a well or borehole, and water shaken with a spoon of gypsum; soap flakes dissolved in warm water, a dropper, equal clear bottles, washing soda, a kettle with a crust if available',
'previous_knowledge':'Students know solubility, ions, precipitation and the mole.',
'introduction':'Bring a kettle with a white crust or draw one. "Mrs Danladi fills this kettle in Gombe from a borehole. Nobody ever put a stone into it. How did half a cup of stone get inside?" Students propose; write the words water, stone, heat on the board.',
'presentation':"""Step 1: What it is. Hard water does not easily form lather with soap. It contains dissolved calcium or magnesium ions from rocks. Soap is mainly sodium stearate. The ions join with the stearate and form a grey, insoluble scum:
Ca²⁺(aq) + 2St⁻(aq) → CaSt₂(s) (St = stearate).
Lather comes only when these ions are used up. Soft water lathers at once.

Step 2: How the ions get into the water. Rain takes up carbon dioxide from air and soil. It slowly dissolves limestone:
CaCO₃ + H₂O + CO₂ → Ca(HCO₃)₂.
Gypsum, CaSO₄·2H₂O, dissolves slightly in water without help.
Temporary hardness comes from the hydrogencarbonates of calcium and magnesium and is removed by boiling. Permanent hardness comes from their sulphates and chlorides; boiling does not remove it.

Step 3: Practical. Put 25 cm³ of each water into equal bottles. Add soap solution drop by drop, close, shake for ten seconds, until the lather stays for two minutes. Count the drops. Results of one class, before and after boiling:
K rain water 2 and 2; L 15 and 3; M 11 and 11; N 18 and 11.
Draw Figure 1 on the board. Students judge first, then compare: K is soft. L has almost only temporary hardness, M only permanent. N has both: 18 − 11 = 7 drops for the temporary, 11 − 2 = 9 drops for the permanent part. Wash the bottles and hands.
End of the first period.

Step 4: Removing hardness.
Boiling (temporary only): Ca(HCO₃)₂ → CaCO₃ + H₂O + CO₂. The solid is the stone in the kettle.
Slaked lime in the exact amount (temporary only): Ca(HCO₃)₂ + Ca(OH)₂ → 2CaCO₃ + 2H₂O.
Washing soda (both): CaSO₄ + Na₂CO₃ → CaCO₃ + Na₂SO₄.
Ion exchange (both): draw Figure 2 on the board. The resin holds Ca²⁺ and gives two Na⁺ for each one. When it is used up, strong salt solution makes it ready again.
Distillation (both): works, but costs much fuel.

Step 5: How much stone? 1 dm³ of water contains 0.324 g of Ca(HCO₃)₂ (162 g/mol).
n = 0.324 ÷ 162 = 0.0020 mol. It gives 0.0020 mol of CaCO₃ = 0.0020 × 100 = 0.20 g.
A kettle that boils 5 dm³ a day collects 1 g a day, about 365 g in a year.

Step 6: Good and bad. Bad: soap is wasted, scum greys the clothes, crust in boilers wastes fuel and blocks pipes. Good: calcium for bones and teeth, a taste many people like, shells for snails. Detergents form no scum.

Board summary:
Hard water: does not lather easily with soap; contains Ca²⁺ or Mg²⁺.
Temporary: Ca(HCO₃)₂, Mg(HCO₃)₂; removed by boiling: Ca(HCO₃)₂ → CaCO₃ + H₂O + CO₂.
Permanent: sulphates and chlorides of Ca and Mg; not removed by boiling.
Both kinds: washing soda, CaSO₄ + Na₂CO₃ → CaCO₃ + Na₂SO₄; ion exchange, Ca²⁺ for 2Na⁺; distillation.
More drops of soap = harder water.
0.324 g Ca(HCO₃)₂ in 1 dm³: 0.0020 mol, crust 0.20 g.
Bad: soap, scum, crust. Good: bones, taste, shells.""",
'evaluation':"""1. Define hard water.
2. Which salts cause (a) temporary (b) permanent hardness?
3. Write the equation for the change of limestone when rain water dissolves it.
4. A sample needs 13 drops of soap before boiling and 6 after; rain water needs 2. Describe its hardness.
5. Explain how an ion exchanger softens water.
6. 1 dm³ of water contains 0.81 g of Ca(HCO₃)₂ (162 g/mol). What mass of CaCO₃ is formed on boiling?
Answers:
1. Water that does not form lather easily with soap, because it contains calcium or magnesium ions.
2. (a) Hydrogencarbonates of calcium and magnesium (b) their sulphates and chlorides.
3. CaCO₃ + H₂O + CO₂ → Ca(HCO₃)₂.
4. Both kinds: 7 drops for the temporary and 4 drops for the permanent part.
5. The resin takes Ca²⁺ and Mg²⁺ out of the water and gives Na⁺ to it; sodium ions form no scum.
6. 0.81 ÷ 162 = 0.0050 mol; 0.0050 × 100 = 0.50 g.""",
'conclusion':'Return to the kettle of Mrs Danladi. One student writes the equation for the stone, another gives her a remedy for the kettle and one for the laundry.',
'assignment':"""1. Shake equal amounts of rain water and tap or well water with equal amounts of soap at home. Describe the lather.
2. Explain why washing soda softens water with magnesium sulphate. Write the equation.
3. A dyer in Abeokuta collects rain water for washing his cloth. Give two chemical reasons.
4. Vinegar removes the crust from a kettle. Write the word equation and say why the kettle must be rinsed.
5. An exchanger takes 0.010 mol of Ca²⁺ out of the water. How many moles of Na⁺ does it give?
Answers:
2. Insoluble magnesium carbonate is formed: MgSO₄ + Na₂CO₃ → MgCO₃ + Na₂SO₄.
3. Rain water is soft: less soap is used, and no grey scum settles on the cloth.
4. Calcium carbonate + ethanoic acid → calcium ethanoate + water + carbon dioxide; so that no vinegar or salt stays in the drinking water.
5. 0.020 mol, two for each Ca²⁺."""},
care='Read this first: Boiling is done by the teacher. Washing soda irritates skin and eyes: use a spoon and rinse splashes. Nobody drinks the samples.')
eq(.81/162,.005)
Y.adapt(B+'2-05',2,5,[AI],{'materials':[('candle for the introduction (teacher)','candle, matches and a tray (teacher)')],'subtopic':'Composition of air, noble gases, liquid air, flames and air pollution',
'objectives':[('5. name air pollutants, their sources and effects.','5. describe the zones of a candle flame.\n6. name air pollutants, their sources and effects.')],
'presentation':[('A candle under a glass is a bad measurement: the air is warmed and escapes, and the flame goes out while some oxygen is still there.','A candle under a glass measures badly: warm air escapes, and the flame goes out while oxygen is still there.'),
 (' Water vapour changes from day to day: much in Calabar in the rains, little in Sokoto in the harmattan.',' Water vapour varies.'),
 ('\nNoble gases hardly react, because their outer shells are full. That is exactly why they are useful.',' Noble gases hardly react, because their outer shells are full.'),
 ("""

Step 5: Dirty air. Groups fill a table with source, effect and remedy.""","""

Step 5: A flame is burning gas. The teacher lights a candle on a tray. Draw Figure 3 on the board; find:
dark zone at the wick: wax vapour, not yet burning;
bright yellow zone: too little oxygen; glowing bits of carbon give light and soot;
outer zone, hardly seen: complete combustion, the hottest part.
With its air hole open a Bunsen flame is blue and hot; closed, it is yellow and sooty. A yellow gas stove needs cleaning.

Step 6: Dirty air. Groups fill a table with source, effect and remedy."""),
 ('Noble gases: full outer shells.','Noble gases: full outer shells.\nFlame: dark zone (unburnt vapour), yellow zone (glowing carbon, soot), outer zone (complete combustion, hottest).')],
'evaluation':[('6. Name two gases that cause acid rain and one source of them.\n','6. Name two gases that cause acid rain and one source of them.\n7. Which zone of a candle flame is the hottest, and why does the yellow zone shine?\n'),
 ('for example burning fuels with sulphur, car engines.','for example burning fuels with sulphur, car engines.\n7. The outer zone, where combustion is complete; in the yellow zone bits of carbon glow.')]},
care='Read this first: Only the teacher lights the candle, on a tray, with hair, paper and sanitiser far away and water at hand. Never carry a running generator indoors. Steel wool is sharp.')
Y.adapt(B+'2-06',2,6,[HY],{'materials':[('the cards of week 1','the element cards of last term')]})
K('2-07',2,7,OX)
Y.adapt(B+'2-08',2,8,[HL],{'subtopic':'Chlorine and its compounds; comparing the halogens; interhalogen compounds',
'objectives':[('4. describe the test for chlorides, bromides and iodides.','4. describe the test for chlorides, bromides and iodides.\n5. explain what interhalogen compounds are, with examples.')],
'presentation':[('Uses: treatment of water, bleach, PVC, insect killers, hydrochloric acid.','Uses: treatment of water, bleach, PVC, insect killers, hydrochloric acid.\nInterhalogen compounds: two different halogens join: I₂ + Cl₂ → 2ICl; Cl₂ + 3F₂ → 2ClF₃; Br₂ + 5F₂ → 2BrF₅. In the last two the larger atom stands in the middle. They are more reactive than the halogens themselves (except fluorine), because the bond between unlike atoms is polar and weaker. They serve in special factories, for example iodine monochloride to measure how unsaturated an oil is.'),
 ('Uses of chlorine: water','Interhalogen compounds: ICl, ClF₃, BrF₅; the bond is polar and reactive.\nUses of chlorine: water')],
'evaluation':[('6. Why may bleach never be mixed with an acid cleaner?\n','6. Why may bleach never be mixed with an acid cleaner?\n7. What is an interhalogen compound? Write the equation for iodine monochloride.\n'),('6. Poisonous chlorine gas is set free.','6. Poisonous chlorine gas is set free.\n7. A compound of two different halogens; I₂ + Cl₂ → 2ICl.')]})
K('2-09',2,9,NI);K('2-10',2,10,NI);K('3-01',2,11,SU)
# ================= TERM 3
K('3-04',3,1,IT);K('3-05',3,2,EL);K('3-06',3,3,EL);K('3-07',3,4,EL)
eq(.80+.76,1.56);eq(.34+2.37,2.71);eq(.34+.14,.48);eq(.34+.44,.78);eq(.80+1.66,2.46);eq(-.44-.80,-1.24);eq(1.5*4,6);eq(24/2,12)
Y.adapt('s3-chemistry-1-04',3,5,[EL],{'topic':'Electrolysis','subtopic':'Electrochemical cells: Daniell cell, dry cell and lead-acid accumulator',
'objectives':O+"""1. distinguish an electrochemical cell from an electrolytic cell.
2. describe the Daniell cell with half equations.
3. find the e.m.f. of a cell from electrode potentials.
4. explain the dry cell and the lead-acid accumulator.
5. handle used batteries safely.""",
'materials':'Fruit such as oranges or a cucumber, galvanised nail, copper wire, steel spoon, connecting wires, a small voltmeter or multimeter if available, an unopened torch battery, a drawing of a car battery',
'previous_knowledge':'Students know electrolysis, half equations, the order of discharge and redox reactions.',
'introduction':'Put a torch battery on the table. "During the last weeks electricity made reactions for us: it plated a spoon and refined copper. This small can does the opposite. What do you think is burning in there, without a flame?" Collect guesses.',
'presentation':"""Step 1: The other way round. In electrolysis current from outside forces a reaction. In an electrochemical cell a spontaneous redox reaction gives current. The trick: oxidation and reduction happen at two different places, so the electrons must travel through the wire.
Demonstration: a galvanised nail and a copper wire are pushed into an orange, not touching. The voltmeter shows about 0.9 V. At the nail: Zn → Zn²⁺ + 2e⁻. Groups try copper with the steel spoon and compare.
In both kinds of cell oxidation takes place at the anode. Here the anode is the negative pole.

Step 2: The Daniell cell. Draw Figure 1 on the board and follow the electrons from zinc to copper.
Anode (−): Zn → Zn²⁺ + 2e⁻; the zinc rod gets thinner.
Cathode (+): Cu²⁺ + 2e⁻ → Cu; the copper rod gets thicker, the blue colour fades.
Together: Zn + Cu²⁺ → Zn²⁺ + Cu.
The salt bridge or a porous pot lets ions pass, so both solutions stay neutral, but it keeps them from mixing.

Step 3: How many volts? Each metal has a standard electrode potential E°, measured against hydrogen, which is fixed at 0 V. In volts: Mg −2.37; Al −1.66; Zn −0.76; Fe −0.44; Sn −0.14; Cu +0.34; Ag +0.80. The more negative, the more easily the metal gives electrons.
e.m.f. = E°(cathode) − E°(anode).
Daniell cell: 0.34 − (−0.76) = 1.10 V.
Zinc and silver: 0.80 − (−0.76) = 1.56 V.
A positive e.m.f. means the reaction goes by itself. Can silver push iron out of its salt? −0.44 − 0.80 = −1.24 V: no.
End of the first period.

Step 4: Two cells of every day. Draw Figure 2 on the board.
Dry cell: the zinc can is the anode; a carbon rod in a black mixture of manganese(IV) oxide and carbon is the cathode; the paste contains ammonium chloride. About 1.5 V; four in a row give 6 V. It cannot be charged again: a primary cell. Manganese(IV) oxide removes the hydrogen that would stop the current.
Lead-acid accumulator: anode Pb, cathode PbO₂, electrolyte sulphuric acid; about 2 V, so a car battery of 12 V has six cells.
Use: Pb + PbO₂ + 2H₂SO₄ → 2PbSO₄ + 2H₂O. The acid gets thinner; its density tells how full the battery is. Charging turns the reaction round: a secondary cell. That is why it can store energy from solar panels.

Step 5: Used batteries. They contain acid, lead and other harmful metals. Do not open, burn or melt them. A battery that is being charged gives off hydrogen, which explodes with air: open windows, no flame. Each group writes one rule for the generator room of the school. The fruit goes into the waste. Wash hands.

Board summary:
Electrochemical cell: spontaneous redox reaction gives current. Electrolytic cell: current forces a reaction. Anode = oxidation in both.
Daniell: Zn → Zn²⁺ + 2e⁻ (anode, −); Cu²⁺ + 2e⁻ → Cu (cathode, +).
Salt bridge: ions pass, solutions do not mix.
e.m.f. = E°(cathode) − E°(anode); Daniell 0.34 − (−0.76) = 1.10 V.
Dry cell: Zn can, carbon rod with MnO₂, NH₄Cl paste; 1.5 V; primary.
Lead-acid: Pb + PbO₂ + 2H₂SO₄ → 2PbSO₄ + 2H₂O; 2 V a cell; secondary.
Never open, burn or melt batteries.""",
'evaluation':"""1. What gives the energy (a) in an electrolytic cell (b) in an electrochemical cell?
2. Write the half equation at the copper rod of the Daniell cell. What happens to the mass of the rod?
3. Calculate the e.m.f. of a cell of magnesium and copper. Which metal is the anode?
4. What would happen without a salt bridge?
5. How many dry cells of 1.5 V are needed for a radio of 6 V?
6. How can the density of the acid show that a car battery is empty?
Answers:
1. (a) A current from outside (b) a spontaneous redox reaction.
2. Cu²⁺ + 2e⁻ → Cu; it becomes larger.
3. 0.34 − (−2.37) = 2.71 V; magnesium.
4. Charge would pile up in the solutions and the current would stop.
5. 6 ÷ 1.5 = 4 cells.
6. Sulphuric acid is used up and water is formed, so the density falls.""",
'conclusion':'Hold up the torch battery again. A student corrects the question from the beginning: nothing burns, but zinc is oxidised, and the electrons travel through the wire and the lamp. The class names anode, cathode and electrolyte.',
'assignment':"""1. Draw a cell of iron and copper in their sulphate solutions, with salt bridge and direction of the electrons.
2. Calculate the e.m.f. of (a) Fe and Cu (b) Al and Ag (c) Sn and Cu.
3. Make a table to compare the dry cell and the lead-acid cell: anode, cathode, electrolyte, volts, can it be charged?
4. Write four sentences for the people in a repair workshop about old car batteries.
Answers:
1. Electrons flow from iron (anode, −) through the wire to copper (cathode, +).
2. (a) 0.34 − (−0.44) = 0.78 V (b) 0.80 − (−1.66) = 2.46 V (c) 0.34 − (−0.14) = 0.48 V.
3. Zn, C with MnO₂, NH₄Cl paste, 1.5 V, no; Pb, PbO₂, H₂SO₄, 2 V, yes."""},
care='Read this first: Never cut open a battery and never join its two poles with a bare wire: it gets hot. The Daniell cell and the car battery are shown on the board. Fruit with nails in it is not eaten.')
K('3-08',3,6,HC);K('3-09',3,7,HC)
eq(72/78*100,92.3,1);eq(84/92*100,91.3,1);eq(15.6/78,.2);eq(.6*22.4,13.44);eq(6*12+14,86);eq(72/86*100,83.7,1)
Y.adapt('s3-chemistry-1-03',3,8,[HC],{'topic':'Hydrocarbons','subtopic':'Aliphatic and aromatic hydrocarbons; benzene',
'objectives':O+"""1. distinguish aliphatic from aromatic hydrocarbons.
2. describe the structure of benzene.
3. explain why benzene prefers substitution to addition.
4. write equations for three reactions of benzene.
5. name uses and dangers of aromatic compounds.""",
'materials':'Twelve bottle tops (six for carbon, six for hydrogen) and fifteen sticks for each group, a closed packet of mothballs, three cards with the names hexane, ethene and benzene. Benzene itself is never used in school.',
'previous_knowledge':'Students know alkanes, alkenes and alkynes, homologous series, substitution, addition and the test with bromine water.',
'introduction':'Give each group its bottle tops and sticks. "A liquid from coal tar has the formula C₆H₆. Join six carbon atoms, each with four bonds, and only six hydrogen atoms. You have three minutes." Collect chains and rings; praise every model that gives four bonds to each carbon.',
'presentation':"""Step 1: Two families. Aliphatic hydrocarbons have open chains, or rings that behave like chains: alkanes, alkenes, alkynes. Aromatic hydrocarbons contain a benzene ring. Draw Figure 1 on the board. The name comes from the smell of the first ones, but many are poisonous.
Ask students to place butane, ethyne and methylbenzene.

Step 2: The puzzle of C₆H₆. Hexane is C₆H₁₄. Benzene has eight hydrogen atoms fewer, so it should add bromine like ethene. It does not: bromine water keeps its colour.
Draw Figure 2 on the board. The six carbon atoms form a flat regular hexagon, each with one hydrogen atom, angles 120°. In 1865 Kekulé drew single and double bonds in turn. But all six bonds have the same length, 0.139 nm; a single bond has 0.154 nm, a double bond 0.134 nm. The six electrons of the "double bonds" belong to the whole ring: they are delocalised. We write a circle in the hexagon.
This shared ring is very stable.
End of the first period.

Step 3: Reactions (described).
Substitution, the typical way: one H is exchanged and the ring stays whole.
C₆H₆ + Br₂ → C₆H₅Br + HBr (bromobenzene; catalyst FeBr₃)
C₆H₆ + HNO₃ → C₆H₅NO₂ + H₂O (nitrobenzene; concentrated H₂SO₄, about 55 °C)
Addition, only under strong conditions, because it destroys the ring:
C₆H₆ + 3H₂ → C₆H₁₂ (cyclohexane; nickel, heat)
Burning: 2C₆H₆ + 15O₂ → 12CO₂ + 6H₂O, with a very sooty flame. Reason: the share of carbon is 72 ÷ 78 × 100 = 92.3%, in hexane 72 ÷ 86 × 100 = 83.7%.

Step 4: Game with three cards. The teacher reads a fact; students point to hexane, ethene or benzene:
takes the colour from bromine water at once (ethene);
flat ring (benzene);
only single bonds (hexane);
adds hydrogen only with difficulty (benzene);
substitution by chlorine in sunlight (hexane).

Step 5: Uses and dangers. Sources: coal tar and petroleum. Methylbenzene, C₆H₅CH₃: solvent for paint and glue. Phenol, C₆H₅OH: disinfectants, plastics. Nitrobenzene: starting point of dyes. Naphthalene, C₁₀H₈, two joined rings: mothballs.
Benzene vapour can cause cancer of the blood. Petrol contains a little of it: do not breathe petrol vapour and do not wash hands with petrol. Sniffing glue damages the brain. Mothballs are poisonous and not for food stores.

Board summary:
Aliphatic: chains or rings without benzene ring (alkanes, alkenes, alkynes). Aromatic: with a benzene ring.
Benzene C₆H₆: flat hexagon, 120°, all bonds 0.139 nm, six delocalised electrons: very stable.
Bromine water keeps its colour.
Substitution (typical): C₆H₆ + Br₂ → C₆H₅Br + HBr; C₆H₆ + HNO₃ → C₆H₅NO₂ + H₂O.
Addition (hard): C₆H₆ + 3H₂ → C₆H₁₂.
Burns with much soot: 92.3% carbon.
Methylbenzene C₆H₅CH₃: solvent; phenol C₆H₅OH: disinfectants; naphthalene C₁₀H₈: mothballs.
Benzene vapour can cause cancer; petrol contains a little benzene.""",
'evaluation':"""1. Sort these compounds into aliphatic and aromatic: propene, naphthalene, pentane, phenol.
2. What shows that benzene has no ordinary double bonds? Give two facts.
3. What does the circle in the hexagon mean?
4. Write the equation for benzene with bromine and name the kind of reaction.
5. Why does benzene need strong conditions for addition?
6. Why should mechanics not wash their hands with petrol?
Answers:
1. Aliphatic: propene, pentane; aromatic: naphthalene, phenol.
2. All six bonds have the same length; bromine water keeps its colour.
3. Six electrons that are shared by the whole ring.
4. C₆H₆ + Br₂ → C₆H₅Br + HBr; substitution.
5. Addition destroys the stable ring of delocalised electrons.
6. Petrol contains some benzene, whose vapour can cause cancer, and it harms the skin.""",
'conclusion':'Each group changes its bottle top model into a flat ring with one hydrogen for each carbon and lays a thread as a circle inside. One student says in one sentence why this circle makes benzene different from ethene.',
'assignment':"""1. Make a table for hexane, ethene and benzene: formula, bonds, typical reaction, bromine water.
2. Calculate the percentage of carbon in methylbenzene, C₇H₈, and compare it with benzene.
3. What volume of hydrogen at s.t.p. changes 15.6 g of benzene into cyclohexane?
4. Balance the equation for the complete burning of methylbenzene.
Answers:
1. C₆H₁₄, single, substitution in light, no change; C₂H₄, one double, addition, colour goes; C₆H₆, delocalised ring, substitution with a catalyst, no change.
2. 84 ÷ 92 × 100 = 91.3%, a little less than 92.3%.
3. 15.6 ÷ 78 = 0.20 mol; H₂ 0.60 mol; 0.60 × 22.4 = 13.44 dm³.
4. C₇H₈ + 9O₂ → 7CO₂ + 4H₂O."""},
care='Read this first: Benzene is never brought to school. Keep the packet of mothballs closed. Speak calmly about sniffing glue and petrol, and help a student in private if you notice signs.')
Y.adapt(B+'3-10',3,9,[AL],{'conclusion':[('Look back at the whole year: each row names one equation it could not have written in SS 1.','Each row names one use of an alkanol and one danger.')]})
eq(890/16,55.6,1);eq(2220/44,50.5,1);eq(1370/46,29.8,1);eq(286/2,143);eq(2000/50.5,39.6,1);eq(2000/29.8,67.1,1);eq(2880/58,49.7,1);eq(726/32,22.7,1);eq(5470/114,48.0,1);eq(1500/50,30);eq(90/180*3*22.4,33.6);eq(132/2220*1000,59.5,1);eq(44/890*1000,49.4,1)
Y.new(3,10,[RE],{'topic':'Renewable and Non-Renewable Energy','subtopic':'Fuels compared by a chemist: sources, use and effects','minutes':80,
'objectives':O+"""1. distinguish renewable from non-renewable sources of energy
2. write equations for the making and burning of three fuels
3. calculate and compare the heat that 1 g of a fuel gives
4. describe how a biogas plant works
5. state effects of fuels on health and environment and ways to reduce them""",
'materials':'Pieces of charcoal and wood, an empty small gas cylinder or its picture, a plastic bottle with cow dung or kitchen waste and a balloon prepared ten days before (if possible), calculators, squared paper',
'previous_knowledge':'Students know combustion, heat of combustion in kJ/mol, hydrocarbons, fermentation and ethanol.',
'introduction':'Write three orders on the board: "Garri factory at Ijebu, fire all day. Milk room at a cattle farm near Kano, hot water every morning. Radio mast on a hill at Obudu, no road." Pairs choose a source of energy for each place and give one reason. Collect the choices without judging them.',
'presentation':"""Step 1: Two kinds. A renewable source is made again by nature as fast as it is used: sun, wind, water, plants, animal waste. A non-renewable source took millions of years and is used up: coal, petroleum, natural gas; uranium too. Wood is renewable only if new trees are planted.

Step 2: What a chemist sees. Most fuels store energy; when they burn, stronger bonds are formed and heat is given out.
Natural gas: CH₄ + 2O₂ → CO₂ + 2H₂O.
Propane, a part of cooking gas: C₃H₈ + 5O₂ → 3CO₂ + 4H₂O.
Bioethanol from cassava or sugar cane: C₂H₅OH + 3O₂ → 2CO₂ + 3H₂O.
Hydrogen: 2H₂ + O₂ → 2H₂O.

Step 3: Heat from 1 g. Heat for 1 g = heat of combustion ÷ molar mass.
Methane: 890 ÷ 16 = 55.6 kJ. Propane: 2220 ÷ 44 = 50.5 kJ. Ethanol: 1370 ÷ 46 = 29.8 kJ. Hydrogen: 286 ÷ 2 = 143 kJ.
Groups calculate one each. Draw Figure 1 on the board.
Example: A pot of beans needs 2,000 kJ. Propane: 2000 ÷ 50.5 = 39.6 g. Ethanol: 2000 ÷ 29.8 = 67.1 g.
Ask: "Hydrogen is far ahead. Why is it not in every kitchen?" (It is a gas of very low density, hard to store, explosive with air, and it must first be made with energy.)
End of the first period.

Step 4: Biogas. Draw Figure 2 on the board. Dung and plant waste are mixed with water in a closed tank. Without air, bacteria change sugar and other substances:
C₆H₁₂O₆ → 3CH₄ + 3CO₂.
Biogas has about 60% methane. It burns in a stove without smoke; the rest of the slurry is fertiliser. If a balloon has filled on the prepared bottle, show it, but do not light it.

Step 5: Effects.
Carbon monoxide from fuel that burns with too little air: 2C + O₂ → 2CO. Never burn charcoal in a closed room.
Soot: sore eyes and lungs. Sulphur in fuel gives SO₂ and acid rain.
Carbon dioxide from fossil fuels strengthens the greenhouse effect. The CO₂ of bioethanol was taken from the air by the plant before.
Renewable sources are not perfect: old panels and batteries are waste, dams cover land, fuel crops need fields.
Better: improved stoves, less waste, trees, using gas that is now flared.

Step 6: Decide. Pairs return to the three places and improve their choice with one number or equation.

Board summary:
Renewable: made again as fast as used: sun, wind, water, plants, biogas. Non-renewable: coal, petroleum, natural gas, uranium.
Heat for 1 g = heat of combustion ÷ molar mass: H₂ 143, CH₄ 55.6, C₃H₈ 50.5, C₂H₅OH 29.8 kJ.
Biogas: C₆H₁₂O₆ → 3CH₄ + 3CO₂ (bacteria, no air).
Methane: CH₄ + 2O₂ → CO₂ + 2H₂O.
Hydrogen: 2H₂ + O₂ → 2H₂O; no CO₂, but hard to store.
Effects: CO (poison), soot, SO₂ (acid rain), CO₂ (greenhouse effect).
Better: improved stoves, trees, biogas, sun.""",
'evaluation':"""1. Why is petroleum called non-renewable, although nature made it?
2. Sort: natural gas, wind, biogas, coal, water power.
3. Butane, C₄H₁₀ (58 g/mol), gives 2880 kJ/mol. How much heat does 1 g give?
4. Write the equation for the burning of propane.
5. Why does bioethanol add less carbon dioxide to the air in the long run than petrol?
6. State one advantage and one disadvantage of hydrogen as a fuel.
Answers:
1. It took millions of years to form; we use it much faster than it is made.
2. Renewable: wind, biogas, water power. Non-renewable: natural gas, coal.
3. 2880 ÷ 58 = 49.7 kJ.
4. C₃H₈ + 5O₂ → 3CO₂ + 4H₂O.
5. The plant took this carbon dioxide out of the air shortly before.
6. Advantage: only water is formed, or much heat for 1 g. Disadvantage: explosive with air, hard to store.""",
'conclusion':'Three pairs present their choices for Ijebu, Kano and Obudu, for example gas from cassava peels, biogas from dung, solar panels with a battery. The class asks each pair: "What is burnt, what is formed, what stays behind?"',
'assignment':"""1. List the fuels used in your home in one week. Mark renewable or not and name one gas that each gives off.
2. Calculate the heat from 1 g of (a) methanol, CH₃OH, 726 kJ/mol, 32 g/mol (b) octane, C₈H₁₈, 5470 kJ/mol, 114 g/mol.
3. What volume of methane at s.t.p. can 90 g of glucose (180 g/mol) give in a biogas plant at most?
4. A family wants to cook with charcoal indoors during the rains. Write three sentences of advice.
Answers:
2. (a) 726 ÷ 32 = 22.7 kJ (b) 5470 ÷ 114 = 48.0 kJ.
3. 0.50 mol of glucose gives 1.5 mol of CH₄; 1.5 × 22.4 = 33.6 dm³.
4. Cook outside or under an open roof; carbon monoxide has no smell and kills; never sleep in a room with glowing charcoal."""},
care='Read this first: Nothing is burnt in this lesson. A bottle with rotting waste gets only a balloon, never a tight lid; it can burst. The gas burns: open it outside, far from any flame. Wash hands.')
eq(900/60,15);eq(60*25-900,600);eq((400+800)/80,15);eq(80*40-1200,2000)
Y.new(3,11,[FA],{'topic':'Chemistry Fair and Career Day','subtopic':'Planning a fair with safe products, and careers in chemistry','minutes':80,
'objectives':O+"""1. plan a stand for a chemistry fair with a product, an experiment and a poster
2. make indicator paper from zobo and explain its colours
3. explain the chemistry of three products to a visitor
4. name six careers that need chemistry and the subjects for them
5. calculate the cost of one product""",
'materials':'Dried zobo flowers (hibiscus), hot water in a flask, white filter paper or coffee filter, scissors, a plate, vinegar, baking soda, wood ash in water, table salt, large paper, markers',
'previous_knowledge':'Students know acids, bases, salts, water treatment, alkanols and the other topics of this year.',
'introduction':'Play a visitor who comes to the school gate on the day of the fair: "I sell provisions, I left school long ago. Show me in one minute why your chemistry is worth my time." Two students try. The class says what was good and what was too difficult.',
'presentation':"""Step 1: What a stand needs. A product that visitors can see or take, an experiment that works every time in one minute, a poster with few words, and a speaker who can explain. Draw Figure 1 on the board. Three rules: safe, true, simple.

Step 2: Make a product: zobo paper. The teacher pours hot water on a handful of zobo flowers; after ten minutes the liquid is dark red. Groups dip strips of filter paper and lay them in the sun on a plate. Test with a drop each:
vinegar: red; salt water: no change; baking soda solution or ash water: greenish to blue-grey.
The colouring matter is an indicator: its molecules change colour when they give or take H⁺. Ask how a farmer could use it (to judge a soil solution).
Cost: flowers ₦300, paper ₦600 for 60 strips: 900 ÷ 60 = ₦15 a strip. Sold at ₦25: 60 × 25 − 900 = ₦600 for the school.

Step 3: More safe ideas. Each group chooses one and writes the chemistry on a card:
Clear water in ten minutes: alum makes mud stick together.
Starch glue: cassava starch swells in hot water.
Crystal garden: alum or salt crystallises from a saturated solution.
Battery from fruit: Zn → Zn²⁺ + 2e⁻ gives the electrons.
Hard or soft: soap drops in rain and well water.
Not allowed: open fire, strong acids or alkalis, home-made fuel, "volcanoes" with oxidisers, food for tasting.
End of the first period.

Step 4: Career corner. Draw Figure 2 on the board. Do not only name doctor and engineer. Students act a job without naming it; the others guess:
pharmacist, water chemist, food technologist, soil scientist, forensic chemist, laboratory technologist, textile dyer, petroleum engineer, teacher.
Ways to them: university, polytechnic, college of education or training in a workshop. Most need good results in Chemistry, Mathematics, English and one or two of Physics and Biology. Invite two women and two men from the area who work with chemistry; prepare three questions for them.

Step 5: Plan and rehearse. Each group fills in: title, product, experiment, poster, speaker, materials and cost, safety, cleaning up. Then one minute of rehearsal in front of another group, which gives one praise and one tip. The teacher checks every experiment before the fair. A fire bucket and water stand ready. Collect the materials and wash hands.

Board summary:
Stand: product, one-minute experiment, poster, speaker. Safe, true, simple.
Zobo paper: natural indicator; acid red, neutral unchanged, alkaline greenish to blue-grey.
Cost of one = total cost ÷ number: 900 ÷ 60 = ₦15; profit 60 × 25 − 900 = ₦600.
Ideas: alum water, starch glue, crystals, fruit battery, soap test.
Not allowed: open fire, strong acids, oxidisers, tasting.
Careers: pharmacist, water chemist, food technologist, soil scientist, forensic chemist, laboratory technologist, petroleum engineer, teacher.
Subjects: Chemistry, Mathematics, English, Physics or Biology.""",
'evaluation':"""1. Name the four parts of a good stand.
2. What colour does zobo paper show with (a) lime juice (b) ash water? Why?
3. Explain to a visitor in two sentences why alum clears muddy water.
4. Name four careers that need chemistry and one task of each.
5. A group makes 80 cups of glue. Starch costs ₦400, cups ₦800. What does one cup cost, and what is the profit if all are sold at ₦40?
6. Give two experiments that are not allowed at the fair and the reason.
Answers:
1. Product, one-minute experiment, poster, speaker.
2. (a) Red, it is acidic (b) greenish to blue-grey, it is alkaline; the colouring matter is an indicator.
3. Mud particles are too small to sink. Alum makes them stick together to larger flocs, which sink.
4. For example pharmacist (mixes and checks medicines), water chemist (tests water), food technologist (keeps food safe), forensic chemist (tests traces for the police).
5. 1,200 ÷ 80 = ₦15; 80 × 40 − 1,200 = ₦2,000.
6. For example open fire (burns, fire in the hall); strong acid (burns skin and eyes).""",
'conclusion':'The visitor from the gate comes back; a new pair convinces this visitor in one minute with a strip of zobo paper. Then look back at the whole year: each row names one equation it could not have written in SS 1 and one career that uses it.',
'assignment':"""1. Finish the plan of your stand on one page, with a list of materials and costs.
2. Test five liquids at home with zobo paper, for example lime juice, soap water, rain water. Write a table. Do not test cleaners or bleach.
3. Ask an adult who works with chemistry three questions about the job and write down the answers.
4. Write a poster text of at most 30 words for "Hard or soft water?".
Answers:
2. Lime juice red (acid), soap water greenish (alkaline), rain water nearly unchanged."""},
care='Read this first: The teacher pours the hot water. Zobo stains clothes; the liquid of this experiment is not drunk. Ash water irritates the eyes. Check every stand yourself before visitors come.')
Y.care[K2+'2-08']='Read this first: Chlorine is never made in class. Keep the bleach bottle closed and never mix bleach with acid or toilet cleaner. Anyone who breathes in such a gas must go into fresh air at once and get medical help.'
Y.save()
exec(open('/work/ln/tmp/s2-chemistry-2025/figs.py',encoding='utf-8').read())
