import sys;sys.path.insert(0,'/work/ln')
from fractions import Fraction as Q
from y25 import Year
Y=Year('p5-maths')
B='By the end of the lesson, pupils should be able to:\n'
Y.official(['Whole numbers 1','Whole numbers 2','Fractions','Addition and subtraction','Multiplication','Division','Mathematical symbols','Open sentences','Circles and their parts','Length 1','Length 2','Weight','Time and speed','Temperature','Structure of the earth','Volume','Plane shapes','Area of a triangle','Capacity','Money','Basic statistics'])

Y.adapt('p5-maths-1-01',1,1,['Whole numbers 1','Whole numbers 2'],{'previous_knowledge':'Pupils have met numbers up to one million in Primary 4 and can compare and order smaller numbers.','introduction':[('Today we learn to read every number on the way to it.','Today we make sure that we can read every number on the way to it.')]})

assert 6*9==50+4==54 and 7*8==56 and 9*12==108 and 1000//8==125 and 15*4==60==120//2 and 13*7==91 and 180/2==90 and 25*8==200 and 14*14==196
assert Q(3,4)>Q(2,3) and Q(4,5)>Q(3,4) and Q(5,8)<Q(2,3)
Y.new(1,2,['Mathematical symbols'],{'topic':'Mathematical symbols','subtopic':'Equal, not equal, smaller, greater, plus or minus','minutes':40,
'objectives':B+'''1. read and write the signs =, ≠, <, > and ±
2. compare the values of two expressions and put the right sign between them
3. find the lowest and the highest value that ± allows''',
'materials':'Five large cards with the signs =, ≠, <, > and ±, small cards with expressions, a ruler, chalkboard.',
'previous_knowledge':'Pupils know the four operations and can compare numbers up to one million.',
'introduction':'''Write on the board: "I went to the shop and bought bread." Then write: 5 + 3 = 8. Ask, "How many words has the first sentence? How many signs has the second one?" Say, "A sum is a sentence too. The signs are its words. If I put in the wrong sign, my sentence tells a lie." Write 5 + 3 = 9 and let the class protest.''',
'presentation':'''Step 1: Two kinds of signs. The signs +, −, × and ÷ tell us to do something. The signs =, ≠, < and > tell us how the left side and the right side compare. A group of numbers and signs such as 6 × 9 is called an expression. We work out its value first.
Step 2: Equal or not equal. Draw Figure 1. When both pans carry the same value, the balance is level.
6 × 9 = 54 and 50 + 4 = 54, so 6 × 9 = 50 + 4
7 × 8 = 56, so 7 × 8 ≠ 54
The sign ≠ is read "is not equal to". It is the equal sign crossed out.
Look at this chain: 5 + 3 = 8 × 2 = 16. Ask, "Is it true?" No, because 5 + 3 is not equal to 16. The sign = does not mean "now comes the answer". Write it in two lines: 5 + 3 = 8, then 8 × 2 = 16.
Step 3: Smaller or greater. If two values are not equal, one of them is greater. The open side of the sign looks at the greater value.
9 × 12 and 1,000 ÷ 8: the values are 108 and 125, so 9 × 12 < 1,000 ÷ 8
3/4 and 2/3: 9/12 and 8/12, so 3/4 > 2/3
0.6 and 0.58: 0.60 and 0.58, so 0.6 > 0.58
Pupils put in the sign: 15 × 4 and 120 ÷ 2 (both 60, =); 13 × 7 and 180 ÷ 2 (91 > 90); 4/5 and 3/4 (16/20 > 15/20).
Step 4: Plus or minus. A machine fills bags of salt. On the bag we read 500 g ± 10 g. The sign ± is read "plus or minus". It tells how much more or less is allowed. Draw Figure 2.
Lowest: 500 − 10 = 490 g
Highest: 500 + 10 = 510 g
A bag of 493 g is good. A bag of 487 g is too light: 487 < 490. Ask about 510 g (just good) and 512 g (too heavy).
Step 5: Living signs. Two pupils hold cards with expressions, a third one chooses the sign and stands between them. The class checks: 25 × 8 and 200 (=), 14 × 14 and 200 (196 < 200), 5/8 and 2/3 (15/24 < 16/24).
Step 6: Fill the gap. Which whole numbers make 40 − n > 35 true? Try 0, 1, 2 and so on: 0, 1, 2, 3 and 4. With 5 we get 35, and 35 > 35 is false.
Board summary:
= is equal to: 6 × 9 = 50 + 4
≠ is not equal to: 7 × 8 ≠ 54
< is less than: 9 × 12 < 1,000 ÷ 8 (108 and 125)
> is greater than: 3/4 > 2/3 (9/12 and 8/12)
± plus or minus: how much more or less is allowed
500 g ± 10 g: from 490 g to 510 g
1. Work out the left side.
2. Work out the right side.
3. Compare and write the sign. The open side looks at the greater value.
The sign = stands only between equal values.
Wrong: 5 + 3 = 8 × 2 = 16
Right: 5 + 3 = 8; 8 × 2 = 16''',
'evaluation':'''1. How do we read the sign ≠?
2. Put in =, < or >: 12 × 5 ____ 240 ÷ 4.
3. Put in =, < or >: 7 × 11 ____ 9 × 9.
4. Put in < or >: 5/6 ____ 3/4.
5. True or false: 0.7 ≠ 0.70.
6. A string must be 80 cm ± 2 cm long. What are the shortest and the longest length?
7. Is a string of 77.5 cm good? Write your answer with a sign.
Answers:
1. Is not equal to
2. 60 = 60
3. 77 < 81
4. 10/12 > 9/12, so 5/6 > 3/4
5. False, 0.7 = 0.70
6. 78 cm and 82 cm
7. No, 77.5 < 78''',
'conclusion':'Hold up the five cards one after the other. For each card two pupils say a true sentence, for example "Nine times nine is not equal to eighty". Ask, "Which sign belongs to the salt bag?" (±)',
'assignment':'''1. Put in =, < or >: (a) 16 × 6 ____ 100 (b) 144 ÷ 12 ____ 3 × 4 (c) 2/5 ____ 1/2 (d) 1.05 ____ 1.5
2. Correct the chain: 20 − 4 = 16 ÷ 2 = 8.
3. A tailor cuts pieces of 1.5 m ± 0.02 m. Which of these pieces are good: 1.49 m, 1.53 m, 1.52 m, 1.47 m?
4. Which whole numbers make 6 × n < 30 true?
Answers:
1. (a) 96 < 100 (b) 12 = 12 (c) 4/10 < 5/10 (d) 1.05 < 1.50
2. 20 − 4 = 16; 16 ÷ 2 = 8
3. From 1.48 m to 1.52 m, so 1.49 m and 1.52 m
4. 0, 1, 2, 3 and 4'''})
assert 12*5==240//4 and 77<81 and Q(5,6)>Q(3,4) and 96<100

PR=[n for n in range(2,101) if all(n%d for d in range(2,n))];assert len(PR)==25
from math import gcd
assert gcd(24,60)==12 and gcd(36,84)==12 and [p for p in PR if 60<p<90]==[61,67,71,73,79,83,89] and 87==3*29 and 91==7*13 and 63==7*9 and 57==3*19
Y.adapt('p5-maths-1-02',1,3,['Whole numbers 1'],{
'objectives':[('list the prime numbers up to 50','list the prime numbers up to 100')],
'materials':[('A chart of the numbers 1 to 50','A chart of the numbers 1 to 100')],
'presentation':[
('Every pair takes the chart 1 to 50.','Every pair takes the chart 1 to 100.'),
('Compare with Figure 1. The primes up to 50 are 2, 3, 5, 7, 11, 13, 17, 19, 23, 29, 31, 37, 41, 43 and 47: fifteen numbers.','Ask, "Why can we stop after 7?" The next prime is 11, and 11 × 11 = 121 is not on the chart; smaller multiples of 11 are crossed out already. Compare with Figure 1. There are twenty-five primes up to 100: fifteen up to 50, and then 53, 59, 61, 67, 71, 73, 79, 83, 89 and 97.'),
('Primes up to 50: 2, 3, 5, 7, 11, 13, 17, 19, 23, 29, 31, 37, 41, 43, 47','Primes up to 100: 2, 3, 5, 7, 11, 13, 17, 19, 23, 29, 31, 37, 41, 43, 47, 53, 59, 61, 67, 71, 73, 79, 83, 89, 97')],
'evaluation':[('Which of these are prime: 15, 19, 21, 37, 49?','Which of these are prime: 59, 63, 71, 87, 91?'),('2. 19 and 37','2. 59 and 71 (63 = 7 × 9, 87 = 3 × 29, 91 = 7 × 13)')],
'conclusion':'Call a number up to 100. Pupils stand up if it is prime and stay seated if it is not: 11, 27, 57, 61, 83, 1, 2. Talk about 57: it looks prime, but it is 3 × 19.',
'assignment':[('Write all prime numbers between 20 and 40.','Write all prime numbers between 60 and 90.'),('2. 23, 29, 31, 37','2. 61, 67, 71, 73, 79, 83, 89')]})

Y.keep('p5-maths-1-03',1,4,['Addition and subtraction'])
Y.keep('p5-maths-1-05',1,5,['Multiplication'])
Y.keep('p5-maths-1-06',1,6,['Multiplication'])
Y.keep('p5-maths-1-07',1,7,['Division'])
Y.keep('p5-maths-1-08',1,8,['Addition and subtraction','Fractions'])
Y.keep('p5-maths-1-09',1,9,['Multiplication','Fractions'])
Y.keep('p5-maths-1-10',1,10,['Addition and subtraction'])

Y.new(1,11,['Whole numbers 2'],{'topic':'Whole numbers and decimals','subtopic':'Millions and decimals in words and in figures','minutes':40,
'objectives':B+'''1. read and write whole numbers up to tens of millions in words and figures
2. read and write decimals with up to three places in words and figures
3. change a short form such as 3.4 million into full figures''',
'materials':'Digit cards 0 to 9, three cards with the words million, thousand and point, a newspaper if there is one, chalkboard.',
'previous_knowledge':'Pupils can read numbers up to one million and know tenths, hundredths and thousandths.',
'introduction':'''Write 27405316 without commas. Ask, "Who can read it in one breath?" Nobody can. Now put in the commas slowly: 27,405,316. Say, "The commas are like steps in a staircase. With them even a very long number is easy." Ask where people meet such numbers. (people in a country, money for a road, votes)''',
'presentation':'''Step 1: The third group. Ten hundred thousands make 1 million. After 999,999 comes 1,000,000. The million is the first place of a new group. Draw Figure 1 and write 27,405,316 in it. Read each group as a number of its own and then say the name of the group.
27 million, 405 thousand, 316
In words: twenty-seven million, four hundred and five thousand, three hundred and sixteen
The digit 2 is worth 20,000,000 and the digit 7 is worth 7,000,000.
Step 2: Reading practice. Pupils read and say the value of the first digit.
6,080,200: six million, eighty thousand, two hundred
50,000,009: fifty million and nine
Step 3: From words to figures. "Eight million, forty-two thousand and seventy-five." Write the groups from left to right. Each group after the first one has three digits: 8, then 042, then 075. The number is 8,042,075. Ask, "What would 8,42,75 be?" No number at all. Zeros keep the places.
Pupils do "thirteen million and six thousand". (13,006,000)
Step 4: Decimals in words. The part before the point is read as a whole number. After the point we say digit by digit.
36.205: thirty-six point two zero five
0.09: zero point zero nine
Not "thirty-six point two hundred and five". But we may name the last place: 0.205 is 205 thousandths, and 0.09 is 9 hundredths.
Money is read in its own way: ₦1,250.75 is one thousand, two hundred and fifty naira, seventy-five kobo.
From words to figures: "four hundred and seven point zero one eight" is 407.018. "Six and thirty-one thousandths" is 6.031, because the last digit must stand in the third place.
Step 5: The short form. A newspaper writes "3.4 million people". Draw Figure 2. Between 3 million and 4 million there are ten steps. One step is 1,000,000 ÷ 10 = 100,000. So
3.4 million = 3.4 × 1,000,000 = 3,400,000
0.75 million = 750,000
12,600,000 = 12.6 million
Step 6: Number builders. Eight pupils hold digit cards and two hold commas. The class calls a number in words, and the pupils place themselves. Then one pupil with the card "point" joins, and the class calls a decimal.
Board summary:
Three groups: millions, thousands, ones
27,405,316 = twenty-seven million, four hundred and five thousand, three hundred and sixteen
Every group after the first has three digits:
eight million, forty-two thousand and seventy-five = 8,042,075
Decimals: whole number, point, then digit by digit
36.205 = thirty-six point two zero five
0.205 = 205 thousandths
6.031 = six and thirty-one thousandths
₦1,250.75 = one thousand, two hundred and fifty naira, seventy-five kobo
Short form: 3.4 million = 3,400,000
0.75 million = 750,000''',
'evaluation':'''1. Write in words: 14,320,008.
2. Write in figures: sixty million, five hundred and one thousand, two hundred.
3. What is the value of 9 in 39,150,000?
4. Write in words: 50.017.
5. Write in figures: nine and four hundredths.
6. Write 5.8 million in full figures.
7. Which is greater: 2.5 million or 2,050,000?
Answers:
1. Fourteen million, three hundred and twenty thousand and eight
2. 60,501,200
3. 9,000,000
4. Fifty point zero one seven
5. 9.04
6. 5,800,000
7. 2.5 million = 2,500,000 is greater''',
'conclusion':'Read this news aloud and let pupils write only the numbers in full figures: "A town planted 1.2 million trees. Three hundred and five thousand of them have died." (1,200,000 and 305,000) Ask which two mistakes happen most often. (missing zeros; reading decimals like whole numbers)',
'assignment':'''1. Write in words: 7,200,450; 0.608.
2. Write in figures: twenty million, three thousand and fifteen; eighty-one point three zero two.
3. Write as a short form with the word million: 4,700,000; 900,000.
4. Use the digits 1, 0, 4, 6, 8, 3 and 5 once each. Write the greatest and the smallest number with seven digits.
Answers:
1. Seven million, two hundred thousand, four hundred and fifty; zero point six zero eight
2. 20,003,015; 81.302
3. 4.7 million; 0.9 million
4. 8,654,310 and 1,034,568'''})

# ---------- TERM 2
Y.keep('p5-maths-2-01',2,1,['Multiplication','Division'])
Y.keep('p5-maths-2-02',2,2,['Fractions'])
Y.keep('p5-maths-2-03',2,3,['Fractions'])
Y.keep('p5-maths-2-04',2,4,['Open sentences'])
Y.keep('p5-maths-2-06',2,5,['Money'])

b=[52000,52000+16500]; b+=[b[1]-9000]; b+=[b[2]-50]; b+=[b[3]-7450];assert b==[52000,68500,59500,59450,52000]
assert 2*2350+3*850+1200==8450 and 10*1000+7*500+11*200==15700
Y.new(2,6,['Money'],{'topic':'Money','subtopic':'Paying through the bank and by card','minutes':40,
'objectives':B+'''1. name four ways to pay and say when each one is useful
2. add up the money on a pay-in slip
3. work out the balance of an account after money has come in and gone out
4. state three rules that keep a card safe''',
'materials':'Play money cut from paper, a card cut from cardboard, Figure 1 and Figure 2 on the board, an old shop receipt if there is one.',
'previous_knowledge':'Pupils can calculate with naira and have learnt how a bank pays or takes interest.',
'introduction':'''Say, "Mr Ibe wants to buy a fridge for ₦240,000 in another town. He puts 240 notes of ₦1,000 into a bag and enters a bus." Ask, "What can go wrong?" (The bag gets lost, thieves come, he counts wrongly.) "How could he pay without carrying the notes?" Collect ideas: bank, phone, card.''',
'presentation':'''Step 1: Four ways to pay.
Cash: notes and coins from hand to hand. Good for small things in the market.
Deposit at the bank: we fill in a pay-in slip, and the cashier adds the money to an account.
Transfer: money goes from one account to another by phone or at the bank. No notes move.
Card: the shop has a small machine, the POS terminal. The money goes from the buyer's account to the seller's account.
Step 2: The pay-in slip. On the slip we count the notes of each kind. Mrs Etim pays in 10 notes of ₦1,000, 7 notes of ₦500 and 11 notes of ₦200.
10 × ₦1,000 = ₦10,000
7 × ₦500 = ₦3,500
11 × ₦200 = ₦2,200
Total = ₦15,700
Pupils do 6 notes of ₦500 and 9 notes of ₦100. (₦3,000 + ₦900 = ₦3,900)
Step 3: The record of an account. Draw Figure 1. Money that comes in is added. Money that goes out is subtracted. The number at the end of each line is the balance, the money that is there now. Cover the last column and let pupils find it line by line.
₦52,000 + ₦16,500 = ₦68,500
₦68,500 − ₦9,000 = ₦59,500
₦59,500 − ₦50 = ₦59,450
₦59,450 − ₦7,450 = ₦52,000
The bank may take a small charge for a transfer. The numbers here are made up; real charges differ and change.
Step 4: Paying by card. Draw Figure 2. The seller types the amount, the buyer checks it, puts in the card and types the secret number, the PIN. A receipt comes out. Pupils check the sum: 2 × ₦2,350 + 3 × ₦850 + ₦1,200 = ₦4,700 + ₦2,550 + ₦1,200 = ₦8,450. Ask, "Can she pay if her balance is ₦8,000?" No. ₦8,450 − ₦8,000 = ₦450 is missing.
Step 5: Safe with card and phone. Say the rules and let pupils give a reason for each.
1. Never tell the PIN to anybody and cover the keys while typing.
2. Look at the amount before you type the PIN, and keep the receipt.
3. Check the name and the account number before a transfer. Money sent to a wrong account is hard to get back.
Children use a card only together with a parent.
Step 6: Play shop. Groups have a seller, a buyer and a "bank" that keeps the record. The buyer starts with ₦20,000 and pays three times. All three compare the balance at the end.
Board summary:
Ways to pay: cash, deposit at the bank, transfer, card (POS)
Pay-in slip: number of notes × value, then add
10 × ₦1,000 + 7 × ₦500 + 11 × ₦200 = ₦15,700
Balance: the money that is in the account now
Money in: add. Money out and charges: subtract.
₦52,000 + ₦16,500 = ₦68,500
₦68,500 − ₦9,000 = ₦59,500
₦59,500 − ₦50 = ₦59,450
₦59,450 − ₦7,450 = ₦52,000
Before you pay by card: check the amount.
PIN: a secret number. Tell it to nobody.
Keep the receipt.''',
'evaluation':'''1. What does "balance" mean?
2. Find the total: 8 notes of ₦1,000, 5 notes of ₦500 and 12 notes of ₦100.
3. A balance is ₦34,200. Then ₦12,800 is paid in. What is the new balance?
4. From ₦47,000 a transfer of ₦15,000 is made. The charge is ₦25. What is left?
5. Bags cost ₦3,750 each. Uche buys 4 by card and has ₦16,000 in the account. How much is left?
6. Give two rules that keep a card safe.
Answers:
1. The money that is in the account now
2. ₦8,000 + ₦2,500 + ₦1,200 = ₦11,700
3. ₦47,000
4. ₦47,000 − ₦15,000 − ₦25 = ₦31,975
5. 4 × ₦3,750 = ₦15,000; ₦16,000 − ₦15,000 = ₦1,000
6. For example: tell nobody the PIN; check the amount before typing it''',
'conclusion':'Go back to Mr Ibe. Which way of paying would the class advise, and what must he check? (a transfer or a card; amount, name and account number) Collect the play money and tear up the play card.',
'assignment':'''1. Find the total of 14 notes of ₦500, 9 notes of ₦200 and 6 notes of ₦50.
2. Start with ₦25,000. Paid in: ₦8,400. Paid by card: ₦13,650. Transfer: ₦5,000 with a charge of ₦10. Write the balance after each line.
3. A receipt shows 3 tins at ₦1,150 and 2 loaves at ₦900. The machine shows ₦5,520. Is it right?
4. Ask an adult at home which way of paying he or she uses most, and why. Do not ask for any numbers.
Answers:
1. ₦7,000 + ₦1,800 + ₦300 = ₦9,100
2. ₦33,400; ₦19,750; ₦14,750; ₦14,740
3. ₦3,450 + ₦1,800 = ₦5,250. The machine shows ₦270 too much.'''},
care='Read this first: Use only play money and invented numbers. Do not ask about accounts, cards or money at home, and let nobody bring a real card. If a pupil knows the PIN of an adult, it stays unsaid.')
assert 8000+2500+1200==11700 and 34200+12800==47000 and 47000-15025==31975 and 25000+8400==33400 and 33400-13650==19750 and 19750-5010==14740 and 5520-3*1150-1800==270

D,P,C,F_=1400,1900,130,250
assert 5*D==7000 and 25*D==35000 and 12*P==22800 and 60*C==7800 and 8*F_==2000 and 56000/D==40 and 28500/P==15 and 9100/C==70 and 18*D==25200
Y.new(2,7,['Money'],{'topic':'Money','subtopic':'Foreign money: from one currency to another','minutes':40,
'objectives':B+'''1. name the currency of Nigeria and of at least five other countries
2. change foreign money into naira when the rate is given
3. change naira into foreign money when the rate is given''',
'materials':'Cards with names of countries and of currencies, play money, chalkboard.',
'previous_knowledge':'Pupils can multiply and divide by two-digit numbers and can calculate with prices in naira.',
'introduction':'''Tell this story: "Aminata from Dakar visits her cousin in Lagos. She wants to pay for groundnuts and gives the woman a note of 1,000 francs. The woman turns it round and round and says, 'My daughter, this is not money.' Aminata says, 'But it is!'" Ask, "Who is right?" (Both. It is money, but not here.)''',
'presentation':'''Step 1: Each country has its money. The money that a country uses is its currency. Match the cards with the class.
Nigeria: naira (₦); Ghana: cedi; Benin, Niger, Senegal and Cameroon: CFA franc; Egypt: pound; Britain: pound (£); United States: dollar; Germany and France: euro (€); India: rupee; China: yuan
Ask, "Which two countries use the name pound?" (Britain and Egypt) They are not the same money.
Step 2: The exchange rate. It tells how many naira we pay for one unit of foreign money. It changes, often from day to day. For our sums we invent these rates:
1 dollar = ₦1,400
£1 = ₦1,900
1 cedi = ₦130
100 CFA francs = ₦250
Tell pupils that a real rate must be asked at a bank on the day.
Step 3: Foreign money into naira. Draw Figure 1, a line with two scales. Above are dollars, below are naira. Each step to the right adds 1 dollar and ₦1,400. Pupils read off: 3 dollars are ₦4,200, 5 dollars are ₦7,000. For 25 dollars the line is too short, so we multiply.
25 × ₦1,400 = ₦35,000
£12 = 12 × ₦1,900 = ₦22,800
60 cedis = 60 × ₦130 = ₦7,800
Step 4: A rate for 100. CFA francs are counted in hundreds. Aminata has 800 francs left. 800 ÷ 100 = 8, so 8 × ₦250 = ₦2,000. Ask, "And her note of 1,000 francs?" 10 × ₦250 = ₦2,500.
Step 5: Naira into foreign money. Now go from the lower scale to the upper one. How many times is ₦1,400 contained in ₦56,000?
₦56,000 ÷ ₦1,400 = 560 ÷ 14 = 40 dollars
₦28,500 ÷ ₦1,900 = 285 ÷ 19 = £15
₦9,100 ÷ ₦130 = 910 ÷ 13 = 70 cedis
Check by multiplying: 40 × ₦1,400 = ₦56,000.
Before you calculate, ask: "Do I expect a bigger or a smaller number?" One dollar is worth many naira, so the number of naira is bigger.
Step 6: The changing office. Put two tables together. A pupil is the officer, others come with play money and a wish: "18 dollars into naira, please." (₦25,200) "₦3,900 into cedis, please." (30 cedis) The class says "multiply" or "divide" before the officer begins.
Board summary:
Currency: the money that a country uses
Nigeria: naira; Ghana: cedi; Niger: CFA franc; Britain: pound; United States: dollar; Germany: euro
Exchange rate: how many naira we pay for one unit of foreign money. It changes.
Our invented rates: 1 dollar = ₦1,400; £1 = ₦1,900; 1 cedi = ₦130; 100 CFA francs = ₦250
Foreign money into naira: multiply by the rate.
25 dollars = 25 × ₦1,400 = ₦35,000
800 CFA francs = 8 × ₦250 = ₦2,000
Naira into foreign money: divide by the rate.
₦56,000 ÷ ₦1,400 = 40 dollars
Check with the opposite operation.''',
'evaluation':'''Use the invented rates on the board.
1. What is a currency?
2. Which currency is used in Ghana, and which one in Niger?
3. Change 15 dollars to naira.
4. Change 600 CFA francs to naira.
5. Change ₦19,000 to pounds.
6. Change ₦6,500 to cedis.
7. Do we multiply or divide when we change euros into naira?
Answers:
1. The money that a country uses
2. Cedi; CFA franc
3. ₦21,000
4. 6 × ₦250 = ₦1,500
5. £10
6. 6,500 ÷ 130 = 50 cedis
7. Multiply''',
'conclusion':'Play "Big or small". Name a change, for example "₦14,000 into dollars". Pupils stretch up if the new number is bigger and bend down if it is smaller. (Down: 10 dollars.) End with Aminata: how much are her 1,000 francs worth in our sums? (₦2,500)',
'assignment':'''Use the rates of the lesson.
1. Change 32 dollars to naira.
2. Change ₦41,800 to pounds.
3. Change 1,400 CFA francs to naira.
4. A ball costs 6 dollars in one shop and ₦9,000 in another. Which is cheaper, and by how much in naira?
5. On another day 1 dollar costs ₦1,450. How many naira more are 20 dollars worth then?
Answers:
1. ₦44,800
2. 418 ÷ 19 = £22
3. 14 × ₦250 = ₦3,500
4. 6 × ₦1,400 = ₦8,400, so the first ball is ₦600 cheaper
5. 20 × ₦50 = ₦1,000'''})
assert 15*D==21000 and 19000/P==10 and 6500/C==50 and 32*D==44800 and 41800/P==22 and 9000-6*D==600 and 3900/C==30

Y.keep('p5-maths-3-08',2,8,['Basic statistics'])
Y.keep('p5-maths-3-09',2,9,['Basic statistics'])
Y.keep('p5-maths-3-10',2,10,['Basic statistics'])
Y.keep('p5-maths-3-04',2,11,['Plane shapes'])

# ---------- TERM 3
Y.keep('p5-maths-3-05',3,1,['Circles and their parts'])
assert Q(22,7)*49==154 and Q(22,7)*77==242 and Q(22,7)*28==88 and Q(22,7)*21==66 and 132/Q(22,7)==42 and Q(22,7)*140/2==220 and round(3.14*20,2)==62.8 and Q(22,7)*35==110 and Q(22,7)*56==176 and Q(22,7)*42/2==66
Y.new(3,2,['Length 1'],{'topic':'Length','subtopic':'Perimeter of regular shapes and of circles','minutes':40,
'objectives':B+'''1. find the perimeter of a regular shape by multiplying
2. find one side when the perimeter is known
3. calculate the circumference of a circle from its diameter or radius
4. find the perimeter of a half circle''',
'materials':'Six sticks of equal length, string, a round plate or lid, compasses or string and chalk, chalkboard.',
'previous_knowledge':'Pupils know that perimeter is the distance round a shape, and they know the parts of a circle.',
'introduction':'''Lay a triangle with three equal sticks, then a square with four. Ask, "An ant walks once round each shape. Round which shape is the way longer?" (the square) Give a pupil six sticks: "Make a shape with six equal sides." Ask, "How can I know the whole way when I measure only one stick?"''',
'presentation':'''Step 1: Regular shapes. A shape with straight sides is regular when all its sides are equal and all its angles are equal. Draw Figure 1 and count the sides: equilateral triangle 3, square 4, regular pentagon 5, regular hexagon 6. The small strokes say that the sides are equal.
Step 2: Multiply in place of adding. For the pentagon in the figure we could add 6 + 6 + 6 + 6 + 6. It is quicker to multiply.
perimeter = number of sides × length of one side
Pentagon: P = 5 × 6 = 30 cm
Triangle: P = 3 × 6 = 18 cm
Hexagon with a side of 8.5 cm: P = 6 × 8.5 = 51 cm
Step 3: Backwards. A regular pentagon has a perimeter of 45 cm. How long is one side? 45 ÷ 5 = 9 cm. Pupils do: a square with 34 m. (34 ÷ 4 = 8.5 m)
Step 4: From the hexagon to the circle. Draw Figure 2. The circle has a radius of 14 cm. The hexagon in it has six sides of 14 cm, so P = 6 × 14 = 84 cm. That is 3 times the diameter: 3 × 28 = 84. Ask, "Is the way along the circle longer or shorter?" Longer, because the circle goes round outside. So the circumference is a little more than 3 times the diameter. We use the number π (say "pie"), which is about 22/7 or 3.14.
circumference = π × diameter, C = π × d
C = 22/7 × 28 = 22 × 4 = 88 cm
Step 5: Three examples.
A drum has a diameter of 49 cm: C = 22/7 × 49 = 22 × 7 = 154 cm
A radius of 10.5 cm: first d = 2 × 10.5 = 21 cm, then C = 22/7 × 21 = 66 cm
A diameter of 20 cm with π = 3.14: C = 3.14 × 20 = 62.8 cm
Take 22/7 when the diameter can be divided by 7. Warn pupils: look whether the radius or the diameter is given.
Step 6: Half a circle. A window has the form of a half circle with a straight side of 140 cm. Draw Figure 3. How long is the frame all round?
Curved part: half of 22/7 × 140 = half of 440 = 220 cm
Straight part: 140 cm
P = 220 + 140 = 360 cm
Many pupils forget the straight part. Walk round the shape with the finger.
Board summary:
Regular shape: all sides equal and all angles equal
Perimeter = number of sides × length of one side
Pentagon, side 6 cm: P = 5 × 6 = 30 cm
One side = perimeter ÷ number of sides: 45 ÷ 5 = 9 cm
Circumference: the perimeter of a circle
C = π × d, π is about 22/7 or 3.14
d = 28 cm: C = 22/7 × 28 = 88 cm
r = 10.5 cm: d = 21 cm, C = 66 cm
Half circle: half of the circumference + the diameter
d = 140 cm: P = 220 + 140 = 360 cm''',
'evaluation':'''1. When is a shape with straight sides regular?
2. Find the perimeter of a regular hexagon with a side of 7 cm.
3. A regular pentagon has a perimeter of 60 cm. How long is one side?
4. Find the circumference of a circle with a diameter of 77 cm. Use 22/7.
5. Find the circumference of a circle with a radius of 5 cm. Use 3.14.
6. Find the perimeter of a half circle with a diameter of 42 cm. Use 22/7.
Answers:
1. When all its sides are equal and all its angles are equal
2. 42 cm
3. 12 cm
4. 22/7 × 77 = 242 cm
5. d = 10 cm; 3.14 × 10 = 31.4 cm
6. Half of 132 = 66 cm; 66 + 42 = 108 cm''',
'conclusion':'Lay the string round the plate and mark the end. Pupils first calculate, then measure. How near are they? Ask, "Why is the string never exactly right?" (The string stretches, and π is only about 22/7.)',
'assignment':'''1. Find the perimeter of an equilateral triangle with a side of 12.5 cm.
2. A regular hexagon has a perimeter of 75 m. Find one side.
3. Find the circumference of a round table with a diameter of 56 cm. Use 22/7.
4. A round well has a circumference of 132 cm. Find its diameter. (Divide by 22/7: multiply by 7 and divide by 22.)
5. A goat is tied to a pole with a rope of 17.5 m. How far does it walk when it goes once round with the rope tight?
Answers:
1. 37.5 cm
2. 12.5 m
3. 22/7 × 56 = 176 cm
4. 132 × 7 ÷ 22 = 42 cm
5. d = 35 m; 22/7 × 35 = 110 m'''})

Y.keep('p5-maths-2-07',3,3,['Length 2'])
Y.keep('p5-maths-2-08',3,4,['Area of a triangle'])
Y.keep('p5-maths-2-09',3,5,['Volume'])
Y.keep('p5-maths-2-10',3,6,['Capacity'])
Y.keep('p5-maths-3-01',3,7,['Weight'])
Y.keep('p5-maths-3-02',3,8,['Time and speed'])

assert 90/3==30 and 135/3==45 and 45*2==90 and 5*1.5==7.5 and 160/40==4 and 12/.25==48 and 150/2.5==60 and 60*3.5==210
Y.new(3,9,['Time and speed'],{'topic':'Time and speed','subtopic':'How far in one hour? Speed, distance and time','minutes':40,
'objectives':B+'''1. explain what a speed such as 30 km/h means
2. find the speed from distance and time
3. find the distance and the time when the speed is known
4. work out how long a journey takes from two clock times''',
'materials':'A path of 30 m marked in the yard, a watch that shows seconds, chalkboard.',
'previous_knowledge':'Pupils can read the 24-hour clock, find how long a journey lasts and multiply and divide decimals.',
'introduction':'''Ask, "Which is faster, a tortoise or a snail? A horse or a goat? A keke or a bicycle?" Then make it hard: "Bus A drove 90 km in 3 hours. Bus B drove 80 km in 2 hours. Bus A went further. Was it faster?" Let pupils vote and keep the result on the board.''',
'presentation':'''Step 1: What speed is. To compare fairly we ask how far each one goes in the same time, for example in one hour.
Bus A: 90 km in 3 hours. In 1 hour 90 ÷ 3 = 30 km.
Bus B: 80 km in 2 hours. In 1 hour 80 ÷ 2 = 40 km.
Bus B was faster. We write 40 km/h and read "forty kilometres per hour". Per hour means in every hour.
speed = distance ÷ time
A bus stops and starts, so this is its average speed for the whole way.
Step 2: Find the speed. A car travels 135 km in 3 hours: 135 ÷ 3 = 45 km/h. A girl runs 30 m in 6 seconds: 30 ÷ 6 = 5 m in each second, 5 m/s. The unit tells what was divided by what.
Step 3: Find the distance. Draw Figure 1. A keke goes 30 km/h. After 1 hour it has gone 30 km, after 2 hours 60 km. After half an hour it has gone only half of 30 km, 15 km. How far does it go in 2 1/2 hours?
distance = speed × time = 30 × 2.5 = 75 km
A walker goes 5 km/h. In 1 1/2 hours: 5 × 1.5 = 7.5 km.
Step 4: Find the time. A trader must travel 160 km. Her lorry goes 40 km/h. How many times does 40 fit into 160?
time = distance ÷ speed = 160 ÷ 40 = 4 hours
Step 5: With the clock. A family leaves Bauchi at 07:15 and arrives after 150 km at 09:45. From 07:15 to 09:15 is 2 hours, to 09:45 another 30 minutes: 2 h 30 min = 2.5 h.
150 ÷ 2.5 = 1,500 ÷ 25 = 60 km/h
Warn pupils: 2 h 30 min is not 2.3 h, because an hour has 60 minutes and not 100.
And for less than an hour: a boat goes 12 km in 15 minutes. An hour has four times 15 minutes. 4 × 12 = 48 km/h.
Step 6: Measure. In the yard two pupils walk 30 m, two run it. Others count the seconds. The class works out metres per second. (30 m in 25 s is 1.2 m/s.) Nobody runs against a wall. Say why speed matters on the road: a fast car needs a much longer way to stop, so drivers keep to the speed limit.
Board summary:
Speed tells how far something goes in one hour (km/h) or one second (m/s).
speed = distance ÷ time: 90 km in 3 h, 90 ÷ 3 = 30 km/h
distance = speed × time: 30 km/h for 2.5 h, 30 × 2.5 = 75 km
time = distance ÷ speed: 160 km at 40 km/h, 160 ÷ 40 = 4 h
30 minutes = 0.5 h; 15 minutes = 0.25 h
2 h 30 min = 2.5 h, not 2.3 h
07:15 to 09:45 is 2 h 30 min
150 km in 2.5 h: 150 ÷ 2.5 = 60 km/h''',
'evaluation':'''1. What does 50 km/h mean?
2. A lorry goes 220 km in 4 hours. Find its speed.
3. A cyclist goes 14 km/h for 3 hours. How far does he go?
4. How long does a canoe need for 24 km at 6 km/h?
5. A taxi leaves at 10:20 and arrives at 11:50 after 75 km. Find its speed.
6. A horse runs 200 m in 16 s. Find its speed in m/s.
Answers:
1. In one hour it goes 50 km
2. 55 km/h
3. 42 km
4. 4 hours
5. 1 h 30 min = 1.5 h; 75 ÷ 1.5 = 50 km/h
6. 12.5 m/s''',
'conclusion':'Go back to the vote: which bus was faster, and why? Then cover one word in "speed = distance ÷ time" and let pupils say how to find the others: 60 km/h and 2 h (120 km), 100 km at 50 km/h (2 h).',
'assignment':'''1. A train goes 280 km in 4 hours. Find its speed.
2. A motorcycle goes 36 km/h. How far does it go in 30 minutes, and how far in 2 1/2 hours?
3. A bus leaves Jos at 13:40 and arrives at 17:10. It goes 60 km/h. How far is it?
4. Which is faster: 100 m in 20 s or 60 m in 15 s?
Answers:
1. 70 km/h
2. 18 km; 90 km
3. 3 h 30 min = 3.5 h; 60 × 3.5 = 210 km
4. 100 m in 20 s: 5 m/s; the other is 4 m/s'''})
assert 220/4==55 and 75/1.5==50 and 200/16==12.5 and 30/25==1.2 and 36*2.5==90

Y.keep('p5-maths-3-03',3,10,['Temperature'])
V=lambda r,p=Q(22,7):Q(4,3)*p*Q(r)**3
assert V(21)==38808 and round(float(V(6,Q(314,100))),2)==904.32 and round(float(V(3,Q(314,100))),2)==113.04
Y.adapt('p5-maths-3-07',3,11,['Structure of the earth'],{
'subtopic':'The earth as a ball; its lines, its layers and the volume of a ball',
'objectives':[('3. name the layers of the earth and calculate with its measures','3. name the layers of the earth and calculate with its measures\n4. find the volume of a ball with a formula')],
'previous_knowledge':'Pupils know the sphere as a solid, the parts of a circle and the volume of a cuboid.',
'presentation':[
('Step 5: Land and water. About 7/10 of the surface is covered by water. How much is land? 1 − 7/10 = 3/10, or 30%. Pupils shade a strip of 10 parts, 7 as water and 3 as land. Pairs then ask each other three questions about the ball.',
'''Water covers about 7/10 of the surface. Land: 1 − 7/10 = 3/10, or 30%.
Step 5: The volume of a ball. How much space does a ball take up? Draw Figure 3. Put a ball into a tin that is exactly as wide and as high as the ball. The ball takes up 2/3 of the space, and 1/3 stays empty. From this comes a formula with the radius r and π, which we use without proof:
V = 4/3 × π × r × r × r
A big ball has a radius of 21 cm. Use 22/7.
V = 4/3 × 22/7 × 21 × 21 × 21
Cancel: 21 ÷ 3 = 7 and 21 ÷ 7 = 3.
V = 4 × 22 × 7 × 3 × 21 = 38,808 cm³
That is nearly 39 litres. The earth is a ball too, so the same formula tells its volume; with r = 6,400 km the number is so big that we leave it to a calculator.'''),
('Water covers about 7/10 of the surface, land about 3/10.','Water covers about 7/10 of the surface, land about 3/10.\nVolume of a ball: V = 4/3 × π × r × r × r\nr = 21 cm: V = 4/3 × 22/7 × 21 × 21 × 21 = 38,808 cm³')],
'evaluation':[('How many days does it need for 40,000 km?\n','How many days does it need for 40,000 km?\n7. Find the volume of a ball with a radius of 6 cm. Use 3.14.\n'),('6. 40,000 ÷ 500 = 80 days','6. 40,000 ÷ 500 = 80 days\n7. 4/3 × 3.14 × 6 × 6 × 6 = 4 × 3.14 × 72 = 904.32 cm³')],
'assignment':[('Find its diameter.','Find its diameter. Then find the volume of a smaller ball with a radius of 3 cm. Use 3.14.'),('3. 22 cm','3. 22 cm; 4/3 × 3.14 × 3 × 3 × 3 = 4 × 3.14 × 9 = 113.04 cm³')]})
Y.save()
exec(open('/work/ln/tmp/p5-maths-2025/figs.py').read())
