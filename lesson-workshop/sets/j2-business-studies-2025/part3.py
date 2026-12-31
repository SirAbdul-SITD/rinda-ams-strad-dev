# term 3 of j2-business-studies-2025
from part2 import *
Y.keep(Q+'3-01',3,1,[LED]);Y.keep(Q+'3-02',3,2,[LED]);Y.keep(Q+'3-03',3,3,[CASH])
Y.new(3,4,[CASH,LED],N('Cash Book','Bank reconciliation and adjustments',80,
G("explain why cash book and bank statement can show different balances.","find four reasons for a difference.","adjust the cash book for things the bank did first.","prepare a simple bank reconciliation statement.","write the double entry for each adjustment."),
'Chalkboard, rulers, two large sheets: bank column of a cash book and an invented bank statement.',
'Students can balance a cash book with cash and bank columns and post entries to the ledger.',
"""Two friends share a calendar. One writes the birthday party on the day it is planned, the other when the invitation arrives by post. Ask, "On some days their calendars differ. Has one of them lied?" (No; one knew earlier.) "Sunrise Stores and its bank are such friends. On 30 June the shop says ₦164,000, the bank says ₦178,700. Who is wrong?" """,
"""Step 1: Two books, one account. The shop writes its cash book; the bank writes a list of the same account and sends it to the customer: the bank statement. Bank reconciliation means comparing the two and explaining the difference. It finds mistakes and stealing early.
Why do they differ? Write four reasons in two groups.
The shop knew first: 1. unpresented cheque: we paid with a cheque, but the supplier has not yet taken it to the bank; 2. uncredited lodgement: money we paid in, which the bank has not yet written down.
The bank knew first: 3. bank charges: the bank took a fee; 4. direct transfer: a customer paid straight into our account.
A fifth reason is a plain mistake on either side.

Step 2: Compare. Hang up the sheets. Tick every amount that stands in both. What remains without a tick at Sunrise Stores on 30 June:
In the cash book only: cheque to Idris ₦18,500; cash paid in on 30 June ₦9,000.
In the statement only: bank charges ₦800; transfer from Hauwa ₦6,000.
Students say for each one which reason it is.
End of the first period.

Step 3: Adjust the cash book. To adjust means to bring up to date. We write into the cash book what the bank knew first, because it is true.
164,000 + 6,000 - 800 = ₦169,200.
Double entry: transfer: Dr bank ₦6,000, Cr Hauwa ₦6,000. Charges: Dr bank charges ₦800, Cr bank ₦800. Now Hauwa's account and the expenses in the ledger are right too. Ask, "What would happen if we forgot it?" (We would ask Hauwa for money she has already paid.)

Step 4: The reconciliation statement. What the shop knew first is not written again in the cash book; the bank will soon follow. It goes into a statement. Draw Figure 1.
Balance of the bank statement ₦178,700
Add uncredited lodgement ₦9,000: 187,700
Less unpresented cheque ₦18,500: ₦169,200
Both sides now say ₦169,200. Reconciled.

Step 5: Other adjustments. If an amount was written wrongly, it is corrected by a new entry, never by erasing. On 12 June rent of ₦5,400 paid by cheque was entered in another shop's cash book as ₦4,500. The difference, 5,400 - 4,500 = ₦900, is added: Dr rent ₦900, Cr bank ₦900. The narration tells why.

Step 6: Alone. Lake Stores: cash book ₦92,000; statement ₦98,300; cheque of ₦7,000 not presented; bank charges ₦700. (Cash book 92,000 - 700 = 91,300. Statement 98,300 - 7,000 = 91,300.)

Board summary:
Bank statement: the bank's list of our account.
Bank reconciliation: comparing cash book and bank statement and explaining the difference.
Shop knew first: unpresented cheque, uncredited lodgement. They go into the reconciliation statement.
Bank knew first: bank charges, direct transfer. They are entered in the cash book (adjustment).
Cash book: 164,000 + 6,000 - 800 = ₦169,200.
Statement: 178,700 + 9,000 - 18,500 = ₦169,200 (Figure 1).
Entries: transfer: Dr bank, Cr customer. Charges: Dr bank charges, Cr bank.
A mistake is corrected by a new entry, never by erasing.""",
"""1. What is a bank statement?
2. What does bank reconciliation mean?
3. What is an unpresented cheque?
4. Which of these must be entered in the cash book: bank charges, unpresented cheque, direct transfer?
5. Cash book ₦56,000; bank charges ₦500; lodgement of ₦12,000 not yet credited; statement ₦43,500. Show that the two agree.
6. Give the double entry for bank charges of ₦500.
7. Why should another person than the cashier do the reconciliation?
Answers:
1. The bank's list of what happened in the account of a customer.
2. Comparing the cash book with the bank statement and explaining the difference.
3. A cheque we have written that the receiver has not yet taken to the bank.
4. Bank charges and direct transfer.
5. Cash book 56,000 - 500 = ₦55,500; statement 43,500 + 12,000 = ₦55,500.
6. Dr bank charges ₦500, Cr bank ₦500.
7. A dishonest cashier could hide stealing; two people check each other.""",
'Two students play the shop and the bank. Call out the four reasons in mixed order. Whoever knew first stands up; the other sits down and says, "I shall write it now." ',
"""1. Cash book ₦120,000. In the statement only: transfer from Joy ₦15,000, bank charges ₦1,200. In the cash book only: cheque to Nkem ₦22,000. The statement shows ₦155,800. Adjust the cash book and prepare the reconciliation statement.
2. Write the two double entries for the adjustments of number 1.
3. Explain to a shopkeeper in three sentences why she should compare her book with the bank every month.
Answers:
1. Cash book: 120,000 + 15,000 - 1,200 = ₦133,800. Statement: 155,800 - 22,000 = ₦133,800.
2. Dr bank ₦15,000, Cr Joy ₦15,000. Dr bank charges ₦1,200, Cr bank ₦1,200."""))
Y.keep(Q+'3-04',3,5,[PETTY])

Y.new(3,6,[PTAX],N('Principles of Taxation','What makes a tax good and fair',40,
G("state four purposes of taxation.","explain six principles of a good tax.","distinguish between proportional, progressive and regressive taxes.","calculate a tax with steps.","judge an invented tax by the principles."),
'Chalkboard, three bags of different size filled with paper, invented tax law on a sheet (Step 5).',
'Students know from JSS 1 what a tax is, direct and indirect taxes, and the duties of a taxpayer.',
"""Let a tall student and a small student each carry the same heavy bag round the room. Ask the class, "Same load for both. Is that fair?" Then give the small one a lighter bag. "Now they do not carry the same. Is that fair?" Do not decide. Say, "Every law on taxes must answer this question." """,
"""Step 1: Why taxes? Four purposes: 1. to pay for public services; 2. to help people with little, so that the gap between rich and poor does not grow too wide; 3. to protect young industries, for example by a duty on imports; 4. to make harmful things dearer, such as tobacco.

Step 2: Principles. More than 200 years ago the thinker Adam Smith named four rules for a good tax; later thinkers added others. Draw Figure 1.
1. Equity (fairness): people pay according to their ability.
2. Certainty: everybody can know how much, when and where to pay.
3. Convenience: it is asked at a time and in a way that suits the payer, such as after harvest or with the salary.
4. Economy: collecting costs little compared with what comes in.
5. Simplicity: ordinary people understand it.
6. Flexibility: it can be changed when the times change.
Example for economy: a levy brings ₦400,000, but the collectors cost ₦300,000. Only ₦100,000 is left. A bad tax.

Step 3: Three ways to share the load. All rates are invented.
Proportional: everybody pays the same rate. At 10%, ₦50,000 gives ₦5,000 and ₦500,000 gives ₦50,000.
Progressive: the rate rises with income.
Regressive: it takes a bigger share from the poor. A levy of ₦5,000 for everybody is 10% of ₦50,000, but only 1% of ₦500,000.

Step 4: A tax with steps. In an invented land the first ₦100,000 is free, the next ₦200,000 is taxed at 10%, everything above at 20%. Mrs Sani earns ₦450,000.
First 100,000: ₦0.
Next 200,000 × 10 ÷ 100 = ₦20,000.
Rest: 450,000 - 300,000 = 150,000; 150,000 × 20 ÷ 100 = ₦30,000.
Tax = 20,000 + 30,000 = ₦50,000. Left: ₦400,000.
Clear up a common mistake: the higher rate is only for the part above the step, not for all the money. So nobody becomes poorer by earning a little more. In Nigeria too the tax on personal income rises in steps; the true steps stand in the law.

Step 5: Be the judge. "Law of Dreamland: Each trader pays what the collector thinks right, in cash, at midnight, in the capital." Groups find the broken principles. (Equity, certainty, convenience; without a receipt, much gets lost.) Then each group writes a better law in two sentences.

Board summary:
Purposes: public services, help for people with little, protection of young industries, making harmful things dearer.
Principles of a good tax (Figure 1): 1. equity 2. certainty 3. convenience 4. economy 5. simplicity 6. flexibility.
Proportional: same rate for all. Progressive: rate rises with income. Regressive: takes a bigger share from the poor.
Tax with steps (invented): 450,000: first 100,000 free; 200,000 at 10% = 20,000; 150,000 at 20% = 30,000; tax ₦50,000.
The higher rate is only for the part above the step.""",
"""1. State three purposes of taxation.
2. Which principle is broken? (a) Nobody knows the date of payment. (b) Collecting costs more than half of the tax. (c) The poor pay more than the rich.
3. What is a progressive tax?
4. Why is a levy of the same amount for everybody regressive?
5. Use the steps of the invented land for an income of ₦280,000.
6. A worker says, "I refuse more pay, for the higher rate would eat it all." What is his mistake?
Answers:
1. Any three: public services, help for people with little, protection of industries, making harmful things dearer.
2. (a) Certainty (b) economy (c) equity.
3. A tax whose rate rises with income.
4. It takes a bigger share of a small income than of a big one.
5. First 100,000 free; 180,000 × 10 ÷ 100 = ₦18,000.
6. The higher rate is only for the part above the step; he keeps the greater part of the extra pay.""",
'Give the two students the bags once more. The class now decides the loads with the words equity and ability to pay. Then everybody writes in one sentence which principle he or she finds most important.',
"""1. Copy the table of principles and add an example of your own to each.
2. Use the steps of the invented land for incomes of ₦90,000 and ₦700,000. Which per cent of the income is the tax each time?
3. A town needs ₦600,000 for a bridge and has 300 families. Suggest a fair way to collect the money and explain it.
Answers:
2. ₦90,000: no tax, 0%. ₦700,000: 20,000 + 400,000 × 20 ÷ 100 = 20,000 + 80,000 = ₦100,000; about 14.3%.
3. Example: not simply ₦2,000 from each; families with more income pay more, those with very little give work or nothing; date and account are made known."""),
care='All rates here are invented. New tax laws have been in force in Nigeria since January 2026; ask the tax office before you speak of real rates or limits. Do not ask what anybody earns.')

Y.new(3,7,[EVA],N('Tax Evasion and Avoidance','Breaking the law, using the law, and what it costs us all',40,
G("define tax evasion and tax avoidance.","sort cases into evasion, avoidance and honest payment.","explain four causes and four effects of evasion.","calculate what a community loses.","suggest ways to reduce evasion."),
'Chalkboard, eight case slips, 25 stones as "school money".',
'Students know the principles of a good tax and, from JSS 1, voluntary tax compliance.',
"""Tell of two bakers in one street. "Baker One writes all sales in the book, asks the tax office which costs she may take off, and pays what remains. Baker Two has two books: a true one under the bed and a thin one for the tax office." Ask, "Both pay less tax than they first feared. Is it the same thing?" """,
"""Step 1: Two words. Tax evasion is breaking the law in order not to pay tax or to pay less. It is a crime. Tax avoidance is arranging one's affairs within the law so that less tax has to be paid, for example by using reliefs that the law offers. It is lawful. But if somebody builds a false arrangement only to escape tax, the tax office may refuse it. Baker Two evades. Baker One uses what the law allows. Draw Figure 1.

Step 2: Sort eight cases. A slip is read; the class shows a fist for evasion, an open hand for avoidance or honest use of the law.
Hiding a second shop (fist). Keeping papers and taking off real business costs (hand). Writing a private wedding as a business cost (fist). Paying into a pension that the law frees from tax (hand). Offering an officer a gift to look away (fist, and also bribery). Smuggling rice past the customs post (fist). Selling without a receipt so that nobody can count (fist). Asking an expert which relief fits (hand).

Step 3: Why do people evade? They do not know the law; they think the tax is too high or unfair; they see roads that are not mended; few are caught; some are greedy. Understanding a cause is not excusing it.

Step 4: What does it cost? A town has 250 traders. Each hides ₦4,000 of tax a year: 250 × 4,000 = ₦1,000,000. A borehole costs ₦200,000 (invented price). 1,000,000 ÷ 200,000 = 5 boreholes a year are lost. Take 5 of the 25 stones away from the "school money" for every fault named.
Effects: less money for schools, clinics and roads; the honest must carry more; honest shops lose to dishonest ones that sell cheaper; the government borrows more; people lose respect for the law. The evader risks a fine, interest, prison, a closed shop and a bad name.

Step 5: What helps? By government: simple laws, fair rates, honest officers, open accounts, checks, computers that compare records, punishment for all alike. By citizens: register, keep true books, ask for receipts, report bribery, ask how tax money was used. Pairs choose the two best ideas and give a reason.

Step 6: What would you do? A customer says, "Give me 500 off and write no receipt." Two students act the answer. (Example: "A discount I can give you. The receipt I write all the same; it also protects you.")

Board summary:
Tax evasion: breaking the law in order not to pay tax or to pay less. It is a crime.
Tax avoidance: arranging one's affairs within the law so that less tax has to be paid, e.g. by using reliefs (Figure 1).
Causes: ignorance, tax felt as unfair, bad use of tax money, weak checks, greed.
Effects: fewer public services, burden on the honest, unfair competition, more public debt; for the evader fines, prison, a bad name.
Example: 250 × 4,000 = ₦1,000,000 = 5 boreholes at ₦200,000.
Cures: simple and fair laws, honest officers, open accounts, checks, true books, receipts.""",
"""1. What is tax evasion?
2. How does tax avoidance differ from it?
3. Evasion or avoidance? (a) keeping two books (b) using a relief that the law offers (c) smuggling
4. State three causes and three effects of evasion.
5. 180 shops each hide ₦7,500 of tax. How much is lost? How many school desks at ₦27,000 could be bought?
6. A shopkeeper says, "I evade because the road is bad." What do you answer?
Answers:
1. Breaking the law in order not to pay tax or to pay less.
2. It stays within the law.
3. (a) Evasion (b) avoidance (c) evasion.
4. Any three of each from the board summary.
5. 180 × 7,500 = ₦1,350,000; 1,350,000 ÷ 27,000 = 50 desks.
6. Example: without tax the road will never be mended; pay, ask for the accounts and complain together.""",
'Baker Two comes to the front and tells the class why he hides his true book. Three students answer him: a pupil of the public school, a nurse, and Baker One.',
"""1. Write a dialogue of eight lines between Baker One and Baker Two.
2. A firm made a profit of ₦2,400,000 and reports only ₦1,500,000. At an invented rate of 20%, how much tax does it hide?
3. Make a poster with a picture and one sentence: what one honest payment can build.
Answers:
2. Hidden profit 2,400,000 - 1,500,000 = 900,000; 900,000 × 20 ÷ 100 = ₦180,000."""),
care='Speak only of the invented cases. Nobody tells what parents, neighbours or a named office do about tax, and no trade or people is called dishonest.')

Y.new(3,8,[CSR],N('Corporate Social Responsibility','What a business owes to people and nature',40,
G("define corporate social responsibility.","describe the duties of a business towards four groups.","give reasons why responsibility also helps the business.","divide a budget for social projects.","tell real responsibility from mere show."),
'Chalkboard, four signs: WORKERS, CUSTOMERS, COMMUNITY, NATURE; a picture or drawing of a factory by a river.',
'Students know how consumer, market and society depend on one another and why taxes must be paid.',
"""Read two letters to a factory. "Thank you for the new football pitch!" writes the school. "Since you came, the fish in our stream are dead," write the fishermen. Ask, "Can one factory receive both letters in the same week? Which letter should the manager answer first?" """,
"""Step 1: Meaning. Corporate social responsibility (CSR) means that a business cares for the effects of its work on people and nature and gives something back to society, more than the law demands. "Corporate" means "of a company". The order is important: first do no harm and obey the law, then give presents. A pitch does not wash a dead stream clean.

Step 2: Four groups. Draw Figure 1. Put the signs in four corners. Students walk to the corner to which a sentence belongs and stay to add one of their own.
Workers: safe machines, fair pay on time, training, no harassment.
Customers: safe goods, true information, help after the sale.
Community: jobs for people of the area, a scholarship, a clinic day.
Nature: clean water leaves the plant, less waste, trees.

Step 3: Why should a business do it? For the good of people, because it lives from their roads, workers and water. And it gains: customers trust it, good workers stay, there is peace with the neighbours, less waste saves money, and there are fewer fines.

Step 4: Plan with money. A cement block maker in Gboko made a profit of ₦4,800,000. The owners give 5% for CSR.
4,800,000 × 5 ÷ 100 = ₦240,000.
Before they decide, they ask the community. Wishes: masks and ear protection for workers, a wall against dust, books. The plan: half for the wall against dust, a third for safety of workers, the rest for books.
Wall: 240,000 ÷ 2 = ₦120,000. Safety: 240,000 ÷ 3 = ₦80,000. Books: 240,000 - 120,000 - 80,000 = ₦40,000.
Ask, "Why does the wall come first?" (The dust comes from the firm itself.)

Step 5: Real or show? Judge and give reasons. (a) A firm gives ten schoolbags worth ₦50,000 and spends ₦900,000 on advertising the gift. (Mostly show.) (b) A bakery quietly gives bread that was not sold, still fresh, to a children's home every evening. (Real.) (c) A mine builds a clinic but pays its workers three months late. (The first duty is missing.) Questions for the test: Does it touch the harm the firm itself does? Did it ask the people? Does it last? Is the truth told about it?

Step 6: Small businesses too. A hairdresser sweeps up and does not wash dye into the well; a mechanic collects old oil and sells it to a collector. Pairs find one act for a food seller that costs almost nothing.

Board summary:
Corporate social responsibility (CSR): a business cares for the effects of its work on people and nature and gives something back, more than the law demands.
First do no harm and obey the law, then give.
Duties to (Figure 1): workers, customers, community, nature.
Gains for the business: trust, good workers, peace with neighbours, less waste, fewer fines.
Example: 5% of ₦4,800,000 = ₦240,000: wall ₦120,000, safety ₦80,000, books ₦40,000.
Test: Does it touch the firm's own harm? Were people asked? Does it last? Is it true?""",
"""1. What does CSR mean?
2. Name the four groups and one duty towards each.
3. State three ways in which CSR helps the business itself.
4. A firm with a profit of ₦3,600,000 gives 4% for social projects: a quarter for trees, the rest for a borehole. Find both amounts.
5. A factory gives a town a clock and lets its waste water run into the river. Is it responsible? Explain.
6. Suggest one act of responsibility for a small shop.
Answers:
1. A business cares for the effects of its work on people and nature and gives something back, more than the law demands.
2. Example: workers: safe machines; customers: safe goods; community: jobs; nature: clean water.
3. Any three: trust, good workers stay, peace with neighbours, less waste, fewer fines.
4. 3,600,000 × 4 ÷ 100 = ₦144,000; trees ₦36,000; borehole ₦108,000.
5. No. It must first stop the harm it does itself.
6. Example: it keeps the gutter clean, or takes back empty bottles.""",
'The manager of the factory answers the two letters from the beginning. Four students write one sentence each on the board, and the class puts them in the right order: harm first, thanks second.',
"""1. Choose a business in your area. Write one good thing it does for society and one polite suggestion, without a bad word about persons.
2. A company gives ₦150,000: 40% for a clinic day, 35% for books, the rest for a clean-up day. Find the three amounts.
3. "The only duty of a business is to make profit." Write four sentences for or against.
Answers:
2. 150,000 × 40 ÷ 100 = ₦60,000; 35% = ₦52,500; rest ₦37,500."""))

Y.new(3,9,[GREEN],N('Green Marketing','Selling what harms nature less, and telling the truth about it',40,
G("define green marketing.","apply the four Ps to a green product.","explain reduce, reuse and recycle with business examples.","work out whether a refill pays.","recognise false green claims."),
'Chalkboard, a used bottle, a paper bag, a leaf plate or basket, an invented label (Step 5).',
'Students know the marketing mix, the promotional mix and social responsibility.',
"""Put a plastic bag, a basket and a leaf wrap on the table. "All three carried my shopping home. Where will each be in ten years?" The leaf has become soil, the basket may still carry, the bag lies in the gutter. Ask, "Which one would you buy if the seller told you this? Which one if he only told you the price?" """,
"""Step 1: Meaning. Green marketing is developing, pricing, bringing and promoting goods in a way that satisfies customers and harms nature as little as possible. It is marketing with one more question: "And what does it do to soil, water, air and the people after us?"

Step 2: The green four Ps. Draw Figure 1. Use Mama Ebi's soap in Yenagoa, made from palm kernel oil.
Product: made from things that grow again, no poison, lasts long.
Price: a fair price; sometimes higher, because clean work costs more. Tell the buyer why.
Place: short ways, full lorries, a shop where empty bottles can be brought back.
Promotion: true facts, little printed paper.

Step 3: Three words. Reduce: use less from the beginning (thinner packing, no bag for one biro). Reuse: use again (refill the bottle, make an apron from a flour sack). Recycle: make new material from old (melted aluminium pots, paper pulp). The order matters: what we do not make, we need not throw away. Groups name one example of each from a market.

Step 4: Does refilling pay? Liquid soap in a new bottle costs ₦900; a refill into your own bottle costs ₦650. A family uses one bottle a month.
Saved on each refill = 900 - 650 = ₦250.
In one year: first bottle new, then 11 refills: 11 × 250 = ₦2,750 saved, and 11 bottles less in the gutter.
For the seller: a bottle costs her ₦180. For 40 families with 11 refills she saves 40 × 11 × 180 = ₦79,200 in buying bottles. Ask, "Who wins?" (Buyer, seller and river.)

Step 5: Beware of greenwashing. This means making goods look greener than they are. Read the invented label: "100% natural! Eco-friendly! Green choice!" with a leaf on it. Ask four questions: What exactly is green about it? Who has checked it? Do they tell only the good half? Is a law simply obeyed and sold as a gift? "Natural" alone proves nothing: poison from a plant is natural too. Better: "Bottle made from 60% old plastic. Bring it back and get ₦50."

Step 6: Hard sides. Green goods can cost more, some buyers do not care, new machines are dear, and good facts are hard to get. Pairs find one answer to one of them, for example: show the buyer how long the thing lasts. A basket for ₦2,400 that lasts 24 months costs ₦100 a month.

Board summary:
Green marketing: developing, pricing, bringing and promoting goods in a way that satisfies customers and harms nature as little as possible.
Green four Ps: Figure 1.
Reduce (use less), reuse (use again), recycle (make new material from old), in this order.
Refill: 900 - 650 = ₦250 saved; 11 refills = ₦2,750 a year.
Greenwashing: making goods look greener than they are. Ask: What exactly? Who checked it? Is half of it hidden? Is it only the law?
Hard sides: price, habits, new machines, few facts.""",
"""1. What is green marketing?
2. Give a green example for each of the four Ps.
3. Reduce, reuse or recycle? (a) A jam glass becomes a cup. (b) A shop uses one box and not three. (c) Old paper becomes egg trays.
4. What is greenwashing?
5. Improve this claim: "Our green soap saves the earth!"
6. A rechargeable torch battery costs ₦3,600 and replaces 30 batteries of ₦200. How much is saved?
Answers:
1. Developing, pricing, bringing and promoting goods in a way that satisfies customers and harms nature as little as possible.
2. Example: product: no poison; price: fair and explained; place: bottles are taken back; promotion: true facts.
3. (a) Reuse (b) reduce (c) recycle.
4. Making goods look greener than they are.
5. Example: "Made from palm kernel oil, without dye. Refill for ₦650."
6. 30 × 200 - 3,600 = 6,000 - 3,600 = ₦2,400.""",
'Hold up the basket. Each row finds one true sentence with which it could be sold, and the next row tests the sentence with one of the four questions. A sentence that passes goes on the board.',
"""1. Find a label or advert with a green claim. Write it down and test it with the four questions.
2. A canteen gives 120 drinks a day in throw-away cups of ₦15. How much do the cups cost in 20 school days? It buys 150 strong cups at ₦140. After how many days is this paid?
3. Design a green packing for roasted groundnuts. Draw it and explain two choices.
Answers:
2. 120 × 15 = ₦1,800 a day; 20 days ₦36,000. Strong cups 150 × 140 = ₦21,000; 21,000 ÷ 1,800 = 11.7, so after 12 days (washing not counted)."""))

Y.new(3,10,[PLAN],N('Business Plan','Thinking on paper before spending money',80,
G("define business plan and state four reasons for writing one.","name the seven parts of a simple plan.","work out capital, cost, price and the break-even point.","write a one-page plan in a group.","present the plan and answer questions."),
'Chalkboard, large paper, rulers, a price list from the market collected by the students.',
'Students know from JSS 1 how to generate and select business ideas, and from this year promotion, cash book and data.',
"""Say, "Three students want to go from here to Jos. One runs off at once. One asks for the way. One writes: road, bus, fare, food, what to do if the bus breaks down." Ask, "Who starts first? Who is most sure to arrive?" Then say, "Opening a business without a plan is running off at once, with borrowed shoes." """,
"""Step 1: Meaning. A business plan is a written description of a business that one wants to start or enlarge: what, for whom, how, with whom, and with how much money. Reasons: 1. it makes us think of everything; 2. mistakes on paper cost nothing; 3. it helps to win a lender or partner; 4. later we can compare: did it go as planned?

Step 2: Seven parts. Draw Figure 1. Use the plan of Terfa and Simbi in Makurdi.
1. Name and idea: Bright Shoe Care; cleaning and small repairs of shoes.
2. Customers: 45 people were asked at the motor park; 27 would come, that is 27 ÷ 45 × 100 = 60%.
3. Rivals: one shoe shiner who does not repair.
4. Marketing: ₦250 a pair; a stand near the ticket window; every tenth pair free.
5. People and work: Terfa repairs, Simbi cleans and keeps the book.
6. Money: next step.
7. Risks and answers: rain (umbrella), theft (box with a lock), illness (each can do both jobs).

Step 3: What do you need? Capital is the money and things to begin with.
Box and stools ₦14,000, brushes and tools ₦9,500, umbrella ₦6,500, first polish and thread ₦6,000. Total = ₦36,000. They have ₦21,000 of savings. Missing = 36,000 - 21,000 = ₦15,000. A cooperative may lend it if the plan is good.
End of the first period.

Step 4: Does it pay? Material for one pair ₦70. From ₦250 there remain 250 - 70 = ₦180. Fixed cost for the place in one month: ₦18,000.
Break-even point: the number at which there is neither profit nor loss = 18,000 ÷ 180 = 100 pairs a month.
They expect 12 pairs on each of 24 days: 288 pairs, but every tenth is free. To be careful they plan with 240 paid pairs.
Left after costs = 240 × 180 - 18,000 = 43,200 - 18,000 = ₦25,200 in one month. From this they must also pay themselves and pay back the ₦15,000. Ask, "What was left out?" (The material for the free pairs: with 240 paid pairs come about 27 free ones, 27 × 70 = ₦1,890.)

Step 5: Write. Groups of five choose one idea and fill a page with the seven parts, with rough prices from the list. Go round and ask, "Who told you this number?" Sales low, costs high: this is the rule of careful planners.

Step 6: Present. Each group has two minutes; the class is the lender and asks: Who will buy? What if only half come? When do we get our money back? Points: clear idea 5, true numbers 10, good answers 5.

Board summary:
Business plan: a written description of a business one wants to start or enlarge: what, for whom, how, with whom, with how much money.
Reasons: makes us think, mistakes on paper cost nothing, wins lenders, allows comparing.
Parts (Figure 1): 1. name and idea 2. customers 3. rivals 4. marketing 5. people and work 6. money 7. risks and answers.
Capital needed - own savings = money to find: 36,000 - 21,000 = ₦15,000.
Break-even point = fixed cost ÷ (price - material for one) = 18,000 ÷ 180 = 100 pairs.
Plan sales low and costs high.""",
"""1. What is a business plan?
2. State three reasons for writing one.
3. List the seven parts.
4. Capital needed ₦52,000; own savings ₦33,500. How much must be found?
5. Fixed cost ₦12,000 a month, price ₦400, material for one ₦250. Find the break-even point.
6. The business of question 5 sells 130 pieces a month. How much is left after costs?
7. Give one risk of a vegetable stand and an answer to it.
Answers:
1. A written description of a business one wants to start or enlarge: what, for whom, how, with whom, with how much money.
2. Any three from the board summary.
3. Name and idea, customers, rivals, marketing, people and work, money, risks and answers.
4. 52,000 - 33,500 = ₦18,500.
5. 12,000 ÷ 150 = 80 pieces.
6. 130 × 150 - 12,000 = 19,500 - 12,000 = ₦7,500.
7. Example: vegetables spoil; buy less and more often, sell what is left cheaper in the evening.""",
'The class gives its points and names the plan to which it would lend. Each group writes the hardest question it heard under its plan. To close the year, everybody says which lesson of this year helped the plan most.',
"""1. Improve your group's plan with the hardest question and show it to an adult who has a business.
2. Bright Shoe Care raises the price to ₦270. Find the new break-even point.
3. If only 80 pairs come in a month at ₦250, what is the loss?
4. Write the part "risks and answers" for a school garden that sells spinach.
Answers:
2. 270 - 70 = 200; 18,000 ÷ 200 = 90 pairs.
3. 80 × 180 = 14,400; 18,000 - 14,400 = ₦3,600 loss.
4. Example: dry weeks (water in the morning), goats (fence), holidays (a list of who waters)."""))
assert 164000+6000-800==178700+9000-18500==169200 and 92000-700==98300-7000 and 56000-500==43500+12000 and 120000+15000-1200==155800-22000==133800
assert 200000*.1+150000*.2==50000 and 180000*10/100==18000 and 20000+400000*20/100==100000 and round(100000/700000*100,1)==14.3
assert 250*4000/200000==5 and 180*7500==1350000 and 1350000/27000==50 and 900000*20/100==180000
assert 4800000*5/100==240000 and 3600000*4/100==144000 and 144000/4==36000 and 150000*35/100==52500 and 150000-60000-52500==37500
assert 11*250==2750 and 40*11*180==79200 and 120*15*20==36000 and round(21000/1800,1)==11.7 and 30*200-3600==2400
assert 14000+9500+6500+6000==36000 and 27/45==.6 and 18000/180==100 and 12*24==288 and 240*180-18000==25200 and 12000/150==80 and 130*150-12000==7500 and 18000/200==90 and 18000-80*180==3600
