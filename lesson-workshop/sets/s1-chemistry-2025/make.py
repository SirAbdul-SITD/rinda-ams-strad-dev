import sys;sys.path[:0]=['/work/ln','/work/ln/tmp/s2-chemistry']
from y25 import Year,old
from fig import Set
from kit import *
B='s1-chemistry-';K2='s1-chemistry-2025-';Y=Year('s1-chemistry')
IN='Introductory Concepts';CI='Chemical Industry';BR='Branches of Chemistry';SE='Standard Separation Techniques';HA='Chemical Hazards';LA='Laboratory Safety Rules'
SY='Symbols, Formulae and Equations';EL='Elements, Compounds and Mixtures';PA='Particulate Nature of Matter';AT='Atomic Structure';CO='Chemical Combination';BO='Chemical Bonds'
EQ='Chemical Equilibrium';GA='Gas Laws';AB='Acids, Bases and Salts';WA='Water';CA='Carbon and its Compounds';EN='Entrepreneurship in Chemistry'
Y.official([IN,CI,BR,SE,HA,LA,SY,EL,PA,AT,CO,BO,EQ,GA,AB,WA,CA,EN])
O='By the end of the lesson, students should be able to:\n'
K=lambda o,t,w,*c:Y.keep(B+o,t,w,list(c))
def eq(a,b,d=6):assert abs(a-b)<.51*10**-d,(a,b)
# ================= TERM 1
K('1-01',1,1,IN,BR);K('1-02',1,2,LA,HA)
# W3 hazards
Y.new(1,3,[HA],{'topic':'Chemical Hazards','subtopic':'Kinds of hazard, storing chemicals, spills and safe disposal','minutes':80,
'objectives':O+"""1. group chemical hazards into physical, health and environmental hazards
2. state what a good chemical label tells
3. plan a safe store for ten chemicals and give reasons
4. describe what to do when a chemical is spilt
5. choose the right way of disposal for common chemical waste""",
'materials':'Ten small cards with names of chemicals, large paper, a plastic tray, vinegar, baking soda, dry sand, a cloth, two empty washed containers with their labels',
'previous_knowledge':'Students know the laboratory safety rules and can read hazard symbols.',
'introduction':'Tell a short story. "In a school store in Lokoja the bottles stood in the order of the alphabet: acid beside aluminium powder, kerosene beside the oxidiser for the oxygen experiment. Everything was tidy. Why did the inspector lock the room at once?" Students whisper one reason to a neighbour; keep the answers for step 3.',
'presentation':"""Step 1: Kinds of hazard. A hazard is anything that can cause harm, for example a chemical that burns the skin. Risk is how likely the harm is. Acid in a closed bottle on a low shelf is as hazardous as acid in an open cup, but the risk is much smaller. We cannot take away the hazard; we can make the risk small.
Physical hazards: flammable (kerosene, ethanol), oxidising, which makes a fire stronger (potassium nitrate), explosive, gas under pressure.
Health hazards: poisonous, corrosive (caustic soda, sulphuric acid), irritating. Chemicals enter through the nose, mouth, skin and eyes.
Environmental hazards: kills fish and plants (insecticide, engine oil).
Many substances belong to more than one group. Ask for the groups of petrol. (All three.)

Step 2: The label. It tells the name, the hazard symbol, the date of opening and what to do in an accident. A bottle without a label is never used and never smelt; the teacher puts it aside. A drink bottle must never hold a chemical: somebody will drink it.

Step 3: Storing. Groups place ten cards in a drawn store: hydrochloric acid, sulphuric acid, caustic soda, kerosene, ethanol, potassium nitrate, common salt, lead nitrate, zinc, chalk. Then draw Figure 1 on the board and compare. Rules:
Store by kind of danger, not by the alphabet.
Flammable liquids: closed metal cupboard, away from heat and from oxidisers.
Metals and harmless salts: top shelf, dry.
Acids: lowest shelf, in a tray, away from alkalis and metals.
Poisons: locked, with a list.
Heavy bottles low, nothing above eye level, room dry, airy and locked.
End of the first period.

Step 4: A spill. Practise the drill with a little vinegar on a tray:
1. Warn the others and call the teacher.
2. Move away; no flame; open the windows.
3. The teacher, with goggles and gloves, covers the spill with dry sand. Baking soda is added to a small spill of dilute acid until no more bubbles come: NaHCO₃ + HCl → NaCl + H₂O + CO₂.
4. Sweep up, wash the place with plenty of water, wash hands.
On skin or in eyes use only running water, for at least 20 minutes, never baking soda.

Step 5: Disposal. Draw Figure 2 on the board. Hold up the cards again; for each one the class follows the arrows.
Drain with plenty of water: only small amounts of harmless solutions, such as salt water, or dilute acid that has been neutralised.
Labelled waste container: lead, mercury and copper salts, oil and solvents, each kind apart, until a licensed collector takes them.
Strong marked box: broken glass.
Never pour chemicals into a gutter or stream, and never bury or burn them. The best way is to make little waste: use small amounts.

Board summary:
Hazard: anything that can cause harm. Risk: how likely the harm is.
Kinds: physical (flammable, oxidising, explosive); health (poisonous, corrosive, irritating); environmental (kills fish and plants).
Label: name, symbol, date, first aid.
Store by kind of danger: flammables away from heat and oxidisers; acids low and away from alkalis and metals; poisons locked.
Spill: warn, move away, sand, wash. Skin or eyes: running water for 20 minutes.
Disposal: harmless solutions down the drain with plenty of water; poisonous salts, oil and solvents into labelled containers; glass into a strong box.
Never: gutter, stream, burning, burying.""",
'evaluation':"""1. What is the difference between hazard and risk?
2. Name the kind of hazard: (a) ethanol catches fire (b) insecticide kills fish (c) caustic soda burns the skin.
3. Why must kerosene not stand beside potassium nitrate?
4. State three rules for storing acids.
5. A student spills dilute hydrochloric acid on the bench. Put in order: wash with water, warn the others, add baking soda.
6. How would you dispose of (a) a lead nitrate solution (b) common salt solution (c) a broken beaker?
Answers:
1. A hazard is anything that can cause harm; risk is how likely it is that this harm happens.
2. (a) Physical (b) environmental (c) health.
3. Kerosene is flammable and potassium nitrate is an oxidiser that makes a fire much stronger.
4. On the lowest shelf; in a tray; away from alkalis and metals (also: closed and labelled).
5. Warn the others, add baking soda (the teacher), wash with water.
6. (a) Into a labelled waste container (b) down the drain with plenty of water (c) into a strong marked box.""",
'conclusion':'Return to the store in Lokoja. Three students name one dangerous pair of neighbours each and say where the bottles should stand. All repeat: by danger, not by alphabet.',
'assignment':"""1. With an adult, look at the places where bleach, kerosene and insecticide are kept at home. Do not open anything. Draw the place and mark one thing to improve.
2. Make a label for a bottle of dilute sulphuric acid.
3. Group the hazards of (a) engine oil (b) a gas cylinder.
4. A neighbour burns old insecticide bottles behind the house. Write two sentences of advice to the neighbour.
Answers:
2. Name, symbol for corrosive, date, "Splash: rinse with plenty of running water, call the teacher".
3. (a) Environmental, also flammable and harmful to the skin (b) physical: flammable gas under pressure.
4. The smoke is poisonous and what is left gets into soil and water; keep the bottles closed and give them to a collector, never use them for food."""},
care='Read this first: Use only vinegar for the spill drill. A real spill of strong acid or a poison is for trained adults: get the class out first. Do not let students open or sort real chemicals.')
K('1-03',1,4,CI);K('1-04',1,5,EL)
Y.adapt(B+'1-05',1,6,[SE],{
'presentation':[('Slow cooling gives large crystals.\n','Slow cooling gives large crystals.\nFractional crystallisation separates two solids in one solution: on cooling, the solid whose solubility falls more crystallises first. In this way potassium nitrate is freed from a little common salt.\n'),
 ('crystallisation: pure crystals from a saturated solution;','crystallisation: pure crystals from a saturated solution; fractional crystallisation: two dissolved solids of different solubility;')],
'evaluation':[('6. Why is the magnet wrapped in paper?\n','6. Why is the magnet wrapped in paper?\n7. Hot water contains much potassium nitrate and a little common salt. Which method gives pure potassium nitrate?\n'),('6. So that the iron can be taken off easily with the paper.','6. So that the iron can be taken off easily with the paper.\n7. Fractional crystallisation: on cooling only the potassium nitrate crystallises.')]})
K('1-06',1,7,SE)
Y.adapt(B+'1-07',1,8,[PA],{'subtopic':'Atoms, molecules and ions; kinetic theory, changes of state and plasma',
'objectives':[('4. read and draw a heating curve.','4. read and draw a heating curve.\n5. describe plasma, the fourth state of matter.')],
'presentation':[(' Students lay O₂, H₂O and CO₂ with bottle tops.',''),(' (The times are simplified: real boiling takes much longer than melting.)',' (Times are simplified.)'),
 (' The smell of the orange spreads by diffusion.',''),(' This hidden heat is called latent heat.',' It is called latent heat.'),(' On a high mountain the air pressure is lower and water boils below 100 °C, so beans take longer to cook.',''),
 (' Students draw a triangle with solid, liquid and gas at the corners and write all six names on the arrows. Draw Figure 2 on the board to check it.',""" Students write the six names on a triangle solid, liquid, gas. Draw Figure 2 on the board to check it.

Step 6: Plasma, the fourth state. At many thousands of degrees, or when a strong current passes through a thin gas, atoms lose electrons. The mixture of positive ions and free electrons is a plasma. Draw Figure 3 on the board. Like a gas it has no fixed shape or volume, but it conducts electricity and often glows. Examples: the sun, lightning, the glowing gas in a neon tube.""")
 ,('Condensation and freezing give out heat.','Condensation and freezing give out heat.\nPlasma: very hot or electrically excited gas of positive ions and free electrons; conducts electricity; sun, lightning, glowing gas in a neon tube.')],
'evaluation':[('(c) 23 minutes?\n','(c) 23 minutes?\n7. How does a plasma differ from a gas? Give one example of a plasma.\n'),('6. (a) Solid and liquid (b) liquid (c) gas.','6. (a) Solid and liquid (b) liquid (c) gas.\n7. It contains positive ions and free electrons and conducts electricity; for example the sun or lightning.')]})
K('1-08',1,9,AT);K('1-09',1,10,AT);K('1-10',1,11,AT)
# ================= TERM 2
K('2-01',2,1,SY);K('2-02',2,2,SY);K('2-03',2,3,SY)
eq(12/4,3);eq(12/32*8,3);eq(2/16,1/8);eq(207/32,6.46875);eq(207/16,12.9375)
Y.adapt(B+'2-04',2,4,[CO],{'topic':'Chemical Combination','subtopic':'The four laws of chemical combination',
'objectives':O+"""1. state the laws of conservation of mass, constant composition, multiple proportions and reciprocal proportions.
2. describe an experiment for the conservation of mass.
3. use given masses to verify each law by calculation.
4. explain the laws with atoms.""",
'presentation':[
 (' Weigh again: the reading is nearly the same (a full balloon is lifted a little by the air). Without the balloon the mass would fall, because the gas escapes. The wood of Mama Tope became carbon dioxide and water vapour; with the gases counted, nothing is missing.',' Weigh again: the reading is nearly the same. The wood of Mama Tope became carbon dioxide and water vapour; with the gases counted, nothing is missing.'),
 ('Law: matter can neither be created nor destroyed in a chemical reaction; the total mass of the products equals the total mass of the reactants.','Law: matter can neither be created nor destroyed in a chemical reaction.'),
 (' Reason: every bit of CuO has one Cu atom (64) for one O atom (16), and 64 ÷ 80 × 100 = 80%.',''),
 ('Example 3: Carbon forms two oxides. CO: 12 g of carbon with 16 g of oxygen. CO₂: 12 g of carbon with 32 g of oxygen. For the same mass of carbon the masses of oxygen are 16 : 32 = 1 : 2.\nExample 4: Oxide X','Example 3: Oxide X'),
 ('\nShow it with seeds: one dark with one light, one dark with two light.',''),
 ('Step 4: Atoms explain all. Atoms are not made or destroyed, only rearranged: conservation of mass. Every molecule of a compound has the same formula: constant composition. Whole atoms combine, never halves: simple ratios. Students explain one law each to their neighbour with seeds. Collect the materials and wash hands.',"""Step 4: Reciprocal proportions. Law: the masses of two elements A and B that each combine with the same mass of a third element C are in the ratio in which A and B combine with each other, or in a simple multiple of it.
Example 4: Draw Figure 2 on the board. In methane 3 g of carbon hold 1 g of hydrogen; in carbon dioxide 3 g of carbon hold 8 g of oxygen. Predict the ratio of hydrogen to oxygen in water: 1 : 8. Test it: H₂O has 2 g of hydrogen with 16 g of oxygen, 2 : 16 = 1 : 8. The law holds.

Step 5: Atoms explain all. Atoms are only rearranged: conservation of mass. Every molecule of a compound has the same formula: constant composition. Whole atoms combine, never halves: simple ratios. Show it with seeds. Wash hands."""),
 ('\nReason: whole atoms are rearranged in fixed numbers.',''),
 ('CO and CO₂: 16 g and 32 g of oxygen for 12 g of carbon: 1 : 2.','CuO and Cu₂O: 4 g and 8 g of copper for 1 g of oxygen: 1 : 2.\nReciprocal proportions: the masses of A and B that combine with the same mass of C are in the ratio in which A and B combine with each other, or in a simple multiple of it. C 3 g with H 1 g or O 8 g; water H : O = 1 : 8.')],
'evaluation':"""1. State the law of conservation of mass.
2. 5.6 g of iron combine with sulphur to give 8.8 g of iron(II) sulphide. What mass of sulphur was used?
3. Two samples of a compound: A has 3.0 g of carbon in 11.0 g, B has 4.5 g of carbon in 16.5 g. Do they agree with the law of constant composition?
4. State the law of multiple proportions.
5. SO₂ has 32 g of sulphur with 32 g of oxygen, SO₃ has 32 g with 48 g. Find the simple ratio of the oxygen masses.
6. 1 g of hydrogen combines with 16 g of sulphur in H₂S and with 8 g of oxygen in H₂O. In SO₂ 16 g of sulphur combine with 16 g of oxygen. Do these masses agree with the law of reciprocal proportions?
Answers:
1. Matter can neither be created nor destroyed in a chemical reaction; the total mass stays the same.
2. 8.8 − 5.6 = 3.2 g.
3. A: 3.0 ÷ 11.0 × 100 = 27.3%; B: 4.5 ÷ 16.5 × 100 = 27.3%. Yes.
4. If two elements form more than one compound, the masses of one that combine with a fixed mass of the other are in a simple whole-number ratio.
5. 32 : 48 = 2 : 3.
6. Yes. With 1 g of hydrogen the ratio S : O is 16 : 8 = 2 : 1; in SO₂ it is 16 : 16 = 1 : 1. For the same mass of sulphur the oxygen masses are 8 g and 16 g, a simple multiple."""})
K('2-05',2,5,SY);K('2-06',2,6,BO);K('2-07',2,7,BO);K('2-08',2,8,BO);K('2-09',2,9,GA);K('2-10',2,10,GA);K('3-01',2,11,GA)
# ================= TERM 3
K('3-02',3,1,GA);K('3-03',3,2,GA)
# W3 equilibrium I : beans
def beans(a,b,r):
    L=[(a,b)]
    for _ in range(r):g,h=a//2,b//3;a,b=a-g+h,b+g-h;L.append((a,b))
    return L
assert beans(60,0,4)==[(60,0),(30,30),(25,35),(24,36),(24,36)] and beans(0,60,4)==[(0,60),(20,40),(23,37),(24,36),(24,36)]
Y.adapt('s2-chemistry-1-09',3,3,[EQ],{'topic':'Chemical Equilibrium','subtopic':"Reversible reactions, dynamic equilibrium and Le Chatelier's principle",
'objectives':O+"""1. distinguish a reversible from an irreversible reaction with examples.
2. describe dynamic equilibrium and the conditions for it.
3. state Le Chatelier's principle.
4. predict how a change of concentration, temperature or pressure shifts an equilibrium.""",
'materials':'60 beans or small stones for each group, two bowls, a closed plastic bottle of fizzy drink, squared paper',
'previous_knowledge':'Students know the kinetic theory, balanced equations and the volumes of reacting gases.',
'introduction':'Show a closed bottle of a fizzy drink. "Carbon dioxide is above the liquid and inside the liquid. I see no bubbles. Is anything moving in there?" Then open it slowly: it hisses and foams. "What did I change, so that the gas suddenly wants to leave?" Leave the question open until step 4.',
'presentation':"""Step 1: One way or two ways. A fried egg never becomes a raw egg again. Its change is irreversible. Many chemical reactions, however, can go both ways; they are reversible and are written with the sign ⇌.
When ammonium chloride is heated, it splits into two gases; in a cooler place they join again: NH₄Cl ⇌ NH₃ + HCl.
In the drink: CO₂ + H₂O ⇌ H₂CO₃.
From left to right is the forward reaction, from right to left the backward reaction.

Step 2: The bean model. Each group puts 60 beans into bowl A; bowl B is empty. In every round one half of the beans in A go to B and, at the same moment, one third of the beans in B go back to A. Broken numbers are rounded down. Groups count and write (A, B):
start 60, 0; round 1: 30, 30; round 2: 25, 35; round 3: 24, 36; round 4: 24, 36.
Draw Figure 1 on the board. Ask: "Has the movement stopped?" (No. In every round 12 beans go and 12 come back.)

Step 3: Dynamic equilibrium. A reversible reaction is in dynamic equilibrium when the forward and the backward reaction go on at the same rate, so that the amounts no longer change. Three remarks:
Both reactions continue; this is what "dynamic" means.
The amounts are constant, but they need not be equal (24 and 36).
The vessel must be closed; otherwise a gas escapes and the backward reaction cannot take place.
End of the first period.

Step 4: Le Chatelier's principle. If a condition of a system in equilibrium is changed, the equilibrium shifts in the direction that reduces the change.
Two words first: a reaction that gives out heat is exothermic; a reaction that takes in heat is endothermic. If one direction is exothermic, the other is endothermic.
Take 2SO₂ + O₂ ⇌ 2SO₃, all gases, forward direction exothermic. Draw Figure 2 on the board and give the reasons:
More oxygen: some of it is used up, shift to the right.
Higher pressure: shift to the side with fewer gas molecules; 3 on the left, 2 on the right, so to the right.
Higher temperature: shift in the endothermic direction, to the left.
A catalyst makes both directions faster by the same factor: no shift.
In the drink opening the bottle lowers the pressure, so dissolved gas leaves the liquid.

Step 5: Practise. Students point left or right, or fold their arms for "no shift":
H₂ + I₂ ⇌ 2HI, higher pressure (no shift, 2 against 2).
N₂O₄ ⇌ 2NO₂, forward endothermic: heating (right), higher pressure (left). Only described: the brown gas NO₂ is poisonous.
CaCO₃ ⇌ CaO + CO₂: carbon dioxide is let out (right).

Board summary:
Reversible reaction: can go in both directions; sign ⇌.
Dynamic equilibrium: in a closed vessel forward and backward reaction have the same rate; the amounts stay constant, but need not be equal.
Le Chatelier: if a condition of a system in equilibrium is changed, the equilibrium shifts so as to reduce the change.
Add a reactant or remove a product: to the right.
Higher temperature: endothermic direction. Lower temperature: exothermic direction.
Higher pressure: side with fewer gas molecules.
Catalyst: equilibrium is reached sooner, no shift.
2SO₂ + O₂ ⇌ 2SO₃: more SO₃ with high pressure and low temperature.""",
'evaluation':"""1. What does the sign ⇌ mean?
2. Why is the equilibrium called "dynamic"?
3. State Le Chatelier's principle.
4. CO + 2H₂ ⇌ CH₃OH, all gases, forward direction exothermic. How does the equilibrium shift when (a) the pressure rises (b) the temperature rises (c) methanol is taken away?
5. Which change does not shift any equilibrium, but helps to reach it sooner?
6. Limestone is heated in a closed vessel and in an open one. In which vessel is it broken down completely, and why?
Answers:
1. The reaction can go in both directions.
2. Both reactions go on all the time, at the same rate.
3. If a condition of a system in equilibrium is changed, the equilibrium shifts so as to reduce the change.
4. (a) To the right, 3 molecules against 1 (b) to the left (c) to the right.
5. A catalyst.
6. In the open one: carbon dioxide escapes, so the backward reaction cannot take place.""",
'conclusion':'Look at the opened bottle again. A student explains the foam with the words "pressure" and "shift". Ask what happens if the bottle is closed again. (Some gas collects above the liquid until a new equilibrium is reached.)',
'assignment':"""1. Play the bean model from the other end: A 0, B 60. Write the table until nothing changes and compare it with the lesson.
2. N₂ + O₂ ⇌ 2NO, forward endothermic. What is the effect of (a) heating (b) higher pressure?
3. Give three examples of irreversible changes in the kitchen.
4. H₂O(l) ⇌ H₂O(g) in a closed pot. How does it shift when the pot is warmed, and why?
Answers:
1. (0, 60), (20, 40), (23, 37), (24, 36), (24, 36): the same final state.
2. (a) Shift to the right (b) no shift, 2 molecules on each side.
3. For example frying an egg, burning wood, baking bread.
4. To the right: evaporation takes in heat."""},
care='Read this first: Use a bottle that was not shaken and open it slowly, away from faces. Heating ammonium chloride and the gas NO₂ are only described.')
eq(.20**2/.10,.40);eq(.75*.75/(.25*.25),9);eq(.30**2/(.20**2*.45),5.0);eq(1.0*1.0/(.5*.5),4)
Y.adapt('s2-chemistry-1-10',3,4,[EQ],{'topic':'Chemical Equilibrium','subtopic':'Equilibrium in industry: Haber process, Contact process and the equilibrium constant',
'objectives':O+"""1. explain the conditions chosen in the Haber process.
2. explain the conditions chosen in the Contact process.
3. compare yield and speed of a reaction.
4. write and calculate an equilibrium constant Kc.""",
'materials':'Empty fertiliser bag or its picture, a price board drawn on paper, calculators or tables',
'previous_knowledge':"Students know dynamic equilibrium, Le Chatelier's principle and the mole.",
'introduction':'Play a market. "Bakery A sells 90 loaves out of 100, but bakes only once a week. Bakery B sells 15 out of 100, keeps the other 85 for the next round and bakes every ten minutes. Who sells more bread in a year?" Let students vote. Tell them that a chemist who makes fertiliser has exactly this problem.',
'presentation':"""Step 1: Two questions. A factory asks: how much product is in the equilibrium (yield), and how soon do we get it (speed)? As a rule, heat makes a reaction faster. But in an exothermic reaction heat also shifts the equilibrium to the left and lowers the yield. The manager must find a middle way, a compromise.

Step 2: The Haber process for ammonia.
N₂ + 3H₂ ⇌ 2NH₃, forward direction exothermic.
Nitrogen comes from the air, hydrogen from natural gas and steam. Draw Figure 1 on the board and follow the gases with a finger.
Pressure about 200 atm: 4 molecules become 2, so high pressure shifts to the right. Still higher pressure needs costly, very strong vessels.
Temperature about 450 °C: colder gives more ammonia, but far too slowly.
Catalyst iron: makes the reaction faster, not the yield larger.
Only about 15% changes in one passage. Ammonia is cooled, becomes liquid and is taken out; the other gases go round again, like the bread of bakery B. Nigerian plants turn this ammonia into urea fertiliser.

Step 3: The Contact process for sulphuric acid. Its main step is 2SO₂ + O₂ ⇌ 2SO₃, forward direction exothermic.
Temperature about 450 °C, catalyst vanadium(V) oxide, V₂O₅.
Pressure only a little above 1 atm: the yield is already more than 95%, so strong vessels would be wasted money.
More air than needed: extra oxygen shifts to the right.
Draw Figure 2 on the board. Groups explain one line each to the class.
End of the first period.

Step 4: A number for the equilibrium. For aA + bB ⇌ cC + dD at a fixed temperature this fraction is always the same:
Kc = [C]ᶜ × [D]ᵈ ÷ ([A]ᵃ × [B]ᵇ).
Square brackets mean the number of moles in 1 dm³ at equilibrium. Products on top; the numbers in front become powers.
For the Haber process: Kc = [NH₃]² ÷ ([N₂] × [H₂]³).
Example 1: N₂O₄ ⇌ 2NO₂. [N₂O₄] = 0.10, [NO₂] = 0.20 mol/dm³.
Kc = 0.20² ÷ 0.10 = 0.04 ÷ 0.10 = 0.40 mol/dm³.
Example 2: CO + H₂O ⇌ CO₂ + H₂. 1.0 mol of CO and 1.0 mol of steam are in 1 dm³. At equilibrium there is 0.75 mol of CO₂.
Then H₂ is 0.75 too; CO and H₂O are 1.0 − 0.75 = 0.25 each.
Kc = 0.75 × 0.75 ÷ (0.25 × 0.25) = 0.5625 ÷ 0.0625 = 9.

Step 5: What Kc tells. Large Kc: mostly products. Small Kc: mostly reactants. Only the temperature changes Kc. Students answer: "Does more pressure make Kc larger?" (No, the equilibrium shifts until the fraction has its old value.)

Board summary:
Yield: how much product in the equilibrium. Speed: how soon.
Haber: N₂ + 3H₂ ⇌ 2NH₃; about 200 atm, 450 °C, iron. Ammonia is removed as a liquid; unused gases go round again.
Contact: 2SO₂ + O₂ ⇌ 2SO₃; a little above 1 atm, 450 °C, V₂O₅; extra air.
450 °C is a compromise: colder is too slow, hotter gives a small yield.
Kc = products ÷ reactants, each concentration raised to its number in the equation.
N₂O₄ ⇌ 2NO₂: Kc = 0.20² ÷ 0.10 = 0.40 mol/dm³.
Only the temperature changes Kc.""",
'evaluation':"""1. Why is a high pressure used in the Haber process?
2. Why is the Haber process not run at room temperature?
3. Name the catalyst of (a) the Haber process (b) the Contact process.
4. Why does the Contact process not need a high pressure?
5. Write Kc for 2SO₂ + O₂ ⇌ 2SO₃.
6. H₂ + I₂ ⇌ 2HI. At equilibrium [H₂] = 0.50, [I₂] = 0.50 and [HI] = 1.0 mol/dm³ in a certain vessel. Calculate Kc.
Answers:
1. 4 gas molecules become 2, so high pressure shifts the equilibrium to ammonia.
2. The reaction would be far too slow.
3. (a) Iron (b) vanadium(V) oxide.
4. Its yield is already above 95% near 1 atm; strong vessels would only cost money.
5. Kc = [SO₃]² ÷ ([SO₂]² × [O₂]).
6. 1.0² ÷ (0.50 × 0.50) = 1.0 ÷ 0.25 = 4.""",
'conclusion':'Vote again about the two bakeries, now with the words yield, speed and "go round again". Each row says one condition of the Haber process and its reason.',
'assignment':"""1. Copy Figure 1 without looking and check it.
2. Write Kc for (a) PCl₅ ⇌ PCl₃ + Cl₂ (b) CO + 2H₂ ⇌ CH₃OH.
3. 2SO₂ + O₂ ⇌ 2SO₃: at equilibrium [SO₂] = 0.20, [O₂] = 0.45, [SO₃] = 0.30 mol/dm³. Calculate Kc.
4. A new catalyst works well at 350 °C. Explain why the owner of an ammonia plant would be glad.
Answers:
2. (a) [PCl₃] × [Cl₂] ÷ [PCl₅] (b) [CH₃OH] ÷ ([CO] × [H₂]²).
3. 0.30² ÷ (0.20² × 0.45) = 0.09 ÷ 0.018 = 5.0 dm³/mol.
4. At a lower temperature the equilibrium holds more ammonia and fuel is saved, while the reaction is still fast enough."""},
care='Read this first: Both processes are explained on paper only. No gas is made and nothing is heated in this lesson.')
K('3-04',3,5,AB);K('3-05',3,6,AB);K('3-06',3,7,AB)
Y.adapt(B+'3-07',3,8,[WA],{'subtopic':'Sources and properties of water, tests, treatment for a town, and water pollution',
'objectives':O+"""1. compare natural sources of water and state properties of water.
2. describe its reactions with metals and give the equations.
3. test for water and for pure water.
4. explain each stage in the treatment of town water.
5. name causes and effects of water pollution and ways to prevent it.""",
'presentation':[
 ('Step 1: Physical properties. Pure water has no colour','Step 1: Sources and physical properties. Rain water is the purest natural water, but it takes in gases and dust; spring and well water carry dissolved salts; river water also carries mud and germs; sea water has the most salt, about 35 g in 1 kg. Pure water has no colour'),
 (' and is called the universal solvent. Rain water is the purest natural water, but it takes in gases and dust; spring and well water carry dissolved salts; river water also carries mud and germs; sea water has the most salt, about 35 g in 1 kg.','.'),
 (' That is one reason why copper is used for water pipes.',''),
 (' A clean look proves nothing: germs cannot be seen.',''),
 ("""
Then the water is stored in high tanks and flows to the houses.

Step 5: Practical and home care. Groups stir a small piece of alum in a bottle of muddy water and compare after fifteen minutes with a bottle without alum; then they filter through cloth, sand and charcoal. It becomes clear but is not yet safe to drink. At home: let it settle, filter, bring to a rolling boil for at least one minute, cool it covered, keep it in a clean closed vessel with a tap. Wash hands after the work.""",
"""
Practical: groups stir a small piece of alum in a bottle of muddy water, compare after fifteen minutes with a bottle without alum, then filter through cloth and sand. The water is clear, but not yet safe to drink. At home: let it settle, filter, boil for at least one minute, cool and keep it covered. Wash hands.

Step 5: Water pollution. Water is polluted when substances or germs in it make it harmful to people, animals or plants. Draw Figure 3 on the board. For each source ask: "What gets into the river, and whom does it hurt?"
Sewage and refuse: germs of cholera and typhoid.
Fertiliser: algae grow, die and rot; the bacteria use up the oxygen and fish suffocate.
Factories and mines: acids, lead and mercury salts, which collect in fish and in people.
Oil: covers the water, so that little oxygen gets in.
Prevention: toilets far from wells and streams, treating factory water, the right amount of fertiliser, no refuse or oil in gutters, strict laws."""),
 ('Water: neutral, freezes','Sources: rain (purest, some dust and gases), wells (salts), rivers (mud, germs), sea (about 35 g of salt in 1 kg).\nWater: neutral, freezes'),
 ('At home: settle, filter, boil, cover.','At home: settle, filter, boil, cover.\nPollution: sewage (germs), fertiliser (algae, no oxygen), factories and mines (poisonous metal salts), oil. Prevention: safe toilets, treated waste water, right doses, laws.')],
'evaluation':[('6. Why is filtered clear water not always safe to drink?\n','6. Why is filtered clear water not always safe to drink?\n7. How can too much fertiliser on a field kill fish in the river?\n'),('6. Germs are too small to be held back by the filter; it must be boiled or treated with chlorine.','6. Germs are too small to be held back by the filter; it must be boiled or treated with chlorine.\n7. Rain washes it into the river; algae grow, die and rot; bacteria use up the oxygen.')],
'assignment':[('4. Why does a clothes iron','4. Write down two sources of water pollution in your area and one remedy for each.\n5. Why does a clothes iron'),('4. Rain water has','5. Rain water has')]})
eq(12/18,2/3)
Y.adapt(B+'3-09',3,9,[CA],{'subtopic':'Allotropes of carbon, coal, coke and gasification',
'objectives':[('4. describe the kinds of coal and its destructive distillation.','4. describe the kinds of coal and its destructive distillation.\n5. explain how producer gas and water gas are made from coke.')],
'presentation':[('Test: a pencil sharpened at both ends in the bulb circuit (cells only). Groups build a layer and a tetrahedron from clay and sticks.','Test: a pencil sharpened at both ends in the bulb circuit (cells only).'),
 (' Ask why the test tube must be closed against air. (The coal would burn to carbon dioxide and ash.)',"""

Step 6: Gasification. A solid fuel is changed into gases that burn, flow through pipes and leave no ash. Draw Figure 3 on the board. Both gases are made from red-hot coke.
Producer gas: a little air is blown in: 2C + O₂ → 2CO. The nitrogen of the air stays in the mixture, so it gives little heat.
Water gas: steam is blown in: C + H₂O → CO + H₂. Both parts burn, so it gives more heat. This reaction takes in heat and cools the coke.
Carbon monoxide is very poisonous: this work belongs in a factory."""),
 (' Sugar charcoal: from sugar; the purest.',''),('That both are pure carbon is shown by burning equal masses in oxygen: both give only carbon dioxide, and the same mass of it.','Equal masses of both burn to the same mass of carbon dioxide: both are pure carbon.'),
 (' Practical: stir crushed charcoal into a coloured drink, wait, filter: the colour is paler.',' Practical: stir crushed charcoal into a coloured drink and filter: it is paler.'),('The forms are allotropes. For carbon:','For carbon:'),
 ('Coke: fuel; reduces iron ore.','Coke: fuel; reduces iron ore.\nGasification of coke: producer gas, 2C + O₂ → 2CO (with nitrogen); water gas, C + H₂O → CO + H₂ (more heat).')],
'evaluation':[('bituminous coal, lignite.\nAnswers:','bituminous coal, lignite.\n7. What is water gas? Write the equation, and say why it gives more heat than producer gas.\nAnswers:'),('6. Peat, lignite, bituminous coal, anthracite.','6. Peat, lignite, bituminous coal, anthracite.\n7. A mixture of carbon monoxide and hydrogen: C + H₂O → CO + H₂. Both parts burn, while producer gas contains much nitrogen, which does not burn.')]})
Y.adapt(B+'3-10',3,10,[CA],{'conclusion':[('Look back over the year: three students each name the topic that helped them most.','Three students each repeat one equation of the lesson from memory.')]})
# W11 business
for a in(12000+300*60,500*60):eq(a,30000)
eq(12000/(500-300),60);eq(100*200-12000,8000);eq((180+70+50),300);eq(290+54,344);eq(29*344/290,34.4);eq(9000/(650-400),36);eq(80*250-9000,11000);eq(250+90+60,400);eq(15000/(700-450),60);eq(90*250-15000,7500)
Y.new(3,11,[EN],{'topic':'Entrepreneurship in Chemistry','subtopic':'Ideas for a small chemistry business, making chalk, costs and a business plan','minutes':80,
'objectives':O+"""1. explain what an entrepreneur does
2. name five small businesses that use chemistry and the chemistry behind them
3. describe how board chalk is made and write the equation for the setting of plaster
4. calculate cost, profit and the break-even number of a product
5. write the headings of a simple business plan""",
'materials':'Plaster of Paris (P.O.P., about 10 spoons), water, a plastic cup, a stick, drinking straws or a small rubber or card mould, a little oil, newspaper, dust mask for the teacher, calculators, squared paper',
'previous_knowledge':'Students know salts, water of crystallisation, balancing of equations and chemical industries.',
'introduction':'Hold up a piece of chalk. "I pay for a box of this every month. Who in this town makes it? What would that person need: a factory, or a bucket?" Take guesses about the price of the powder in one stick. "Today we look at chemistry with the eyes of somebody who wants to earn a living."',
'presentation':"""Step 1: The entrepreneur. An entrepreneur sees a need, makes or finds a product that meets it, and takes the risk of the business. Chemistry helps to make a product that is good, safe and always the same.
Ideas, with the chemistry in them:
board chalk: plaster takes up water and sets;
soap and liquid soap: fat with alkali, or a detergent mixed with water and salt;
tie-dye cloth (adire): oxidation of the dye in air;
candles: melting and moulding of wax;
table water: filtration and killing of germs.
Groups add one local need and one product.

Step 2: Making chalk. The teacher shows it, with mask and goggles. Oil the mould lightly. Put 3 spoons of water into the cup, sprinkle in 5 spoons of plaster of Paris, stir for half a minute and pour quickly. After about 20 minutes the sticks are hard; after a day in the sun they are dry. The cup gets warm: the reaction gives out heat. Equation:
(CaSO₄)₂·H₂O + 3H₂O → 2CaSO₄·2H₂O
plaster of Paris + water → gypsum.
29 g of plaster take up only 5.4 g of water. We add more so that the mixture can be poured; the rest dries off. Quality test: write, wipe, drop from the table. Do not pour leftover plaster into the sink; it sets in the pipe.
End of the first period.

Step 3: Costs. The prices are examples; students ask for real ones later.
Fixed cost, paid once: moulds and tools ₦12,000.
Cost for each box: plaster ₦180, box ₦70, water, transport and labour ₦50; together ₦300.
Selling price ₦500, so each box brings 500 − 300 = ₦200.

Step 4: Break-even. How many boxes pay back the fixed cost? 12,000 ÷ 200 = 60 boxes. Draw Figure 1 on the board: cost = 12,000 + 300 × number, sales = 500 × number. The lines cross at 60 boxes and ₦30,000. Below 60 there is a loss, above it a profit.
For 100 boxes: profit = 100 × 200 − 12,000 = ₦8,000.
Ask: "What happens if the price of plaster rises?" (Less profit for each box, more boxes needed.)

Step 5: The plan. Draw Figure 2 on the board. Each group fills it in for its product in two minutes and reads it out. Honest rules: correct mass, clear label, protection for workers, no waste into gutters. Soap, creams, food and drinks need registration with NAFDAC before they are sold; ask the authorities first. Nobody starts with caustic soda or strong acids without training.

Board summary:
Entrepreneur: sees a need, meets it with a product and takes the risk.
Ideas: chalk, soap, tie-dye, candles, table water.
Chalk: (CaSO₄)₂·H₂O + 3H₂O → 2CaSO₄·2H₂O; heat is given out.
Profit on one box, before the fixed cost, = selling price − cost for one box = 500 − 300 = ₦200.
Break-even number = fixed cost ÷ profit on one box = 12,000 ÷ 200 = 60.
100 boxes: 100 × 200 − 12,000 = ₦8,000.
Plan: need, product, chemistry and safety, costs, customers, rules.""",
'evaluation':"""1. What does an entrepreneur do?
2. Name three small businesses that use chemistry and the chemistry behind each.
3. Write the equation for the setting of plaster of Paris.
4. A candle business has a fixed cost of ₦9,000. A packet costs ₦400 to make and is sold for ₦650. Find the break-even number.
5. What is the profit of this business when 80 packets are sold?
6. Why must soap makers know the right amount of alkali?
Answers:
1. Sees a need, meets it with a product and takes the risk of the business.
2. For example chalk (plaster takes up water), soap (fat with alkali), table water (filtration, killing germs).
3. (CaSO₄)₂·H₂O + 3H₂O → 2CaSO₄·2H₂O.
4. 9,000 ÷ (650 − 400) = 9,000 ÷ 250 = 36 packets.
5. 80 × 250 − 9,000 = 20,000 − 9,000 = ₦11,000.
6. Too much alkali attacks the skin; too little leaves fat in the soap.""",
'conclusion':'Take the first chalk stick out of the mould and write "60" on the board with it, or with bought chalk if yours is still soft. Look back over the year: three students each name the topic of this year that could help a business most, and why.',
'assignment':"""1. Ask a maker or seller of soap, candles, chalk or dyed cloth about raw materials, one difficulty and one rule of quality. Write ten lines.
2. A tie-dye group has a fixed cost of ₦15,000. One scarf costs ₦450 to make and is sold for ₦700. Calculate the break-even number and the profit for 90 scarves.
3. Write a one-page plan for your own product with the six headings.
4. Plaster of Paris is kept in an open bag in the rainy season. Why is it useless after some weeks?
Answers:
2. 15,000 ÷ (700 − 450) = 60 scarves; 90 × 250 − 15,000 = ₦7,500.
4. It takes up water from the damp air and sets to gypsum in the bag."""},
care='Read this first: Only the teacher mixes the plaster: the dust harms the lungs and it burns when it sets round a hand. Nobody puts a finger into it. Soap making with caustic soda is not tried at school or at home.')
Y.save()
exec(open('/work/ln/tmp/s1-chemistry-2025/figs.py',encoding='utf-8').read())
