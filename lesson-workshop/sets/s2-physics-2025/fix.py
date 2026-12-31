# second reading: repairs on the finished lessons, run by make.py before Y.save(). R(note, field, (old, new), ...): each old text must stand there exactly once
def R(i,k,*l):
    n=Y.n[K+i]
    for a,b in l:
        if n[k].count(a)!=1:raise ValueError(f'{i} {k}: {n[k].count(a)} times: {a[:60]}')
        n[k]=n[k].replace(a,b)
R('1-01','materials',('experiments of the term','experiments of the year'))
R('1-01','presentation',('Groups choose one experiment of this term (','Groups choose one experiment of this year ('),('put on the wall and used in that week','kept on the wall and used when the experiment comes'))
R('1-01','assignment',('What stands on the label, and until which date are they checked?','What does the label say, and when must they be checked again?'))
R('1-02','presentation',('\nPairs repeat it with 10 N at 60° in place of 30° (25 N, 8.7 N; R = 26.5 N at 19° north of east).',''),('\nThe components are the x- and the y-coordinate of the arrow.',''),(' (1, 2) to (9, 8): 8 and 6, distance 10.',''),(' 5 N and 3 N at 60°: R = 7 N.',''),(' 50 N at 30°: 43.3 N and 25 N.',''),('Two students then do the work of one!','Two students then pull no harder than one!'))
R('1-02','evaluation',('A school stands at (−6, 8)','A school stands at (−9, 12)'),('√(36 + 64) = 10 km, to the north-west','√(81 + 144) = 15 km, to the north-west'))
R('1-04','presentation',('Double speed, four times the way to stop.','Twice the speed needs four times the distance to stop.'),('\nHow fast is it at 10 m? v² = 324 − 2 × 10 × 10 = 124; v = 11.1 m/s, once upwards and once downwards.',''),('\nBraking from 15 m/s in 25 m: a = −225 ÷ 50 = −4.5 m/s².',''),('Thrown up at 18 m/s: height 16.2 m, time up 1.8 s, time up = time down.','Thrown up: time up = time down.'))
R('1-08','presentation',('\nAsk why we time 20 oscillations, not one. (The error of pressing the clock is shared by 20.)',''),('\nExample: l = 0.9 m: T = 2π × 0.3 = 1.88 s.',''))
R('2-01','presentation',(', its density about 800 kg/m³',''),('\nStone: 8.4 N in air, 5.4 N in water: U = 3.0 N; V = 0.0003 m³; relative density 2.8.',''),('\nCanoe and people 300 kg: 0.3 m³ of water displaced.',''))
R('2-02','presentation',(' It needs neither time nor acceleration.',''),('\nBackwards: brakes and tyres must do the same work to bring it back to 10 m/s.',''),('Hang equal masses on a rubber band or spring one after the other','Hang equal masses one after the other on a spring (a rubber band follows the rule only roughly)'),('\nCould it climb a hill of 21 m? (No, it lacks 1,000 J.)',''),
  ('\nCar 1,200 kg, 10 to 20 m/s in 90 m: 180,000 J, 2,000 N.',''),('\nPump: 15 × 10 × 12 = 1,800 W; at 60%: 3,000 W.',''),('\nBus on a slope: (4,000 + 2,000) N × 10 m/s = 60 kW.',''))
R('2-07','presentation',(' Ask: "At which temperature does water boil where the pressure is only 47.4 kPa?" (80 °C.)',''),(' A refrigerator does not make cold; it carries heat outside.',''),('\nDew, mist, clouds: vapour cooled below the dew point. Harmattan air: low humidity.',''),(' 30 °C, dew point 20 °C: 55%.',''),('only at the surface, quietly, and','only at the surface, and'))
R('2-11','presentation',(' Speed, frequency and wavelength stay as they were.',''))
R('3-01','presentation',('\nf = 10, u = 30: v = 15 cm, m = 0.5. f = 10, u = 5: v = −10 cm, m = 2. f = −10, u = 15: v = −6 cm.',''))
R('3-02','presentation',(' The ray leaves parallel to the ray that came in, but moved to the side.',''),(', even round bends;',';'))
# 3-04: other numbers than the mirrors of 3-01
assert abs(1/(-1/12-1/36)+9)<1e-9 and 9/36==.25 and abs(1/(1/16-1/24)-48)<1e-9
R('3-04','presentation',('diverging lens f = −10 cm, u = 15 cm: 1/v = −1/10 − 1/15 = −5/30; v = −6 cm; m = 6 ÷ 15 = 0.4.','diverging lens f = −12 cm, u = 36 cm: 1/v = −1/12 − 1/36 = −4/36; v = −9 cm; m = 9 ÷ 36 = 0.25.'),
  ('\nf = 10, u = 30: v = 15 cm, m = 0.5, real, inverted.',''),('\nf = 10, u = 6: v = −15 cm, m = 2.5, virtual, upright.',''),('\nf = −10, u = 15: v = −6 cm, m = 0.4, virtual, upright.','\nDiverging lens: always virtual, upright, smaller.'))
R('3-04','evaluation',('An object is 20 cm from a converging lens of f = 15 cm.','An object is 24 cm from a converging lens of f = 16 cm.'),('1/v = 1/15 − 1/20 = 1/60; v = 60 cm; m = 3.','1/v = 1/16 − 1/24 = 1/48; v = 48 cm; m = 48 ÷ 24 = 2.'))
R('3-09','materials',('a string for the clothes line','a string as a clothes line'))
R('3-09','presentation',(' The same idea as with an echo of sound, only about a million times faster.',''))
R('3-10','materials',('about 15 small paper balls','two small paper balls for each student'))
R('3-10','presentation',(' Then they exchange sides.',''),('\nHeat makes steam; turbine; generator.',''),('\n1,000 MW for a day: about 3.2 kg of uranium-235 or 8,600 tonnes of coal.',''))
R('3-11','presentation',(' Every file gets a name that tells its content and date, such as pendulum results 12 May, and a second copy in another place.',''),(' We use programs with a proper licence or free ones; copies from strangers may carry harmful programs.',''),(' That takes one second on a computer.',''),(' Without a reason the value would stay in the table and the fall would be repeated.',''),(' Good for dangerous, fast, slow or costly things.',''))
R('1-04','presentation',('fill in the rows. Then:','fill in the rows.'),('before the driver even touches','before the driver touches'),('Then the catcher recites the months aloud at the same time.','Then repeat while the catcher recites the months aloud.'))
R('2-01','presentation',('The difference is the upthrust U. It acts upwards.','The difference, acting upwards, is the upthrust U.'),('Test it: draw Figure 1','Draw Figure 1'),('; it tests milk and battery acid',''),('pressing the bottle drives','pressing drives'),('\nLaw of flotation: a floating body displaces its own weight of fluid: U = W.','\nRelative density = weight in air ÷ upthrust in water.\nLaw of flotation: a floating body displaces its own weight of fluid: U = W.'))
R('3-02','presentation',('When light passes from one material into another at an angle, it changes direction, because it changes its speed:','Light that passes at an angle from one material into another changes direction, because its speed changes:'))
# 2-10 has the station of 100 MHz already
R('3-09','presentation',('A radio station sends at 100 MHz = 10⁸ Hz. λ = 3 × 10⁸ ÷ 10⁸ = 3 m.','A short-wave station sends at 6 MHz = 6 × 10⁶ Hz. λ = 3 × 10⁸ ÷ (6 × 10⁶) = 50 m.'),('\n100 MHz: 3 m. 2.4 GHz','\n6 MHz: 50 m. 2.4 GHz'))
R('2-02','assignment',('the first hill is raised to 25 m','the first hill is raised to 30 m'),('3. v² = 2 × 10 × 20 = 400; v = 20 m/s.','3. v² = 2 × 10 × 25 = 500; v = 22.4 m/s.'))
# official topics by their subtopics
for i,c in {'1-10':['Equilibrium of Forces I','Applications of Equilibrium in Everyday Life'],'2-01':['Equilibrium of Forces II','Applications of Equilibrium in Everyday Life'],'2-03':['Mechanical Energy I'],'2-06':['Heat Energy Measurements I'],'3-02':['Light Waves I','Concept and Properties of Light II'],
  '3-03':['Light Waves II'],'3-04':['Light Waves II','Concept and Properties of Light I'],'3-07':['Sound Waves','Application of Sound Waves']}.items():Y.n[K+i]['covers']=c
