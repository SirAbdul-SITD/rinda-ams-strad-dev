# makes out/s2-economics-2025.json: kept, adapted (here and t1..t3.txt) and new lessons, then figs.py
import sys,json;sys.path[:0]=['/work/ln','/work/ln/tmp/s2-economics-2025']
from y25 import Year
from lib25 import load
B='s2-economics';H=f'/work/ln/tmp/{B}-2025/'
Y=Year(B);Y.official([o['topic'] for o in json.load(open(f'/work/newcur/cmp/{B}.json'))['official']])
k=lambda o,t,w,*c:Y.keep('s2-economics-'+o,t,w,list(c))
a=lambda o,t,w,c,ch:Y.adapt('s2-economics-'+o,t,w,c,ch)
CB,DS,MS,CR,FI='Consumer Behavior','Demand and Supply','Market Structure','Theory of Cost and Revenue','Financial Institutions'
k('1-01',1,1,'Basic Economic Tools');k('1-02',1,2,'Basic Economic Tools');k('1-04',1,3,'Economic Systems')
a('1-05',1,5,[CB],{'previous_knowledge':[('They calculated marginal product in SS 1.','They can read a table and plot a graph.')]});k('1-06',1,6,CB);k('1-07',1,7,DS);k('1-08',1,8,DS)
a('1-10',1,9,[DS],{
'subtopic':'Equilibrium and its change; maximum price, minimum price and tax',
'objectives':[('1. distinguish between a price fixed by the market and a price fixed by law.','1. find an equilibrium with equations before and after a change of demand.')],
'previous_knowledge':[('Students can find equilibrium price and quantity from a schedule and a graph. They know elasticity.','From SS 1 students can find equilibrium price and quantity from a schedule, a graph and simple equations. They know elasticity.')],
'presentation':[('Equilibrium: ₦300 and 30 bags. The interplay of demand and supply fixed it. Now somebody else steps in.','Equilibrium: ₦300 and 30 bags. With equations: Qd = 60 - P/10, Qs = P/10; 60 = 2P/10, so P = 300 and Q = 30.\nA feast is near and demand rises by 20 bags at every price: Qd = 80 - P/10. Now 80 = 2P/10, so P = ₦400 and Q = 40. Price and quantity both rise. Now somebody else steps in.'),
 ('For: protects poor consumers from very high prices, protects producers or workers from very low ones, checks monopolies, holds back a sudden rise in time of war or disaster. Against: shortages or surpluses, black markets, cost of inspectors and stores, less reason to produce. Better ways are often to raise supply (roads, seeds, credit) or to help poor families directly.','For: protects the weak, checks monopolies. Against: shortages or surpluses, black markets, cost, less reason to produce. Often it is better to raise supply or to help poor families directly.'),
 ('Board summary:\n','Board summary:\nEquilibrium: Qd = Qs. 60 - P/10 = P/10 gives ₦300 and 30 bags. Demand up by 20: ₦400 and 40 bags.\n'),
 ('Example: equilibrium ₦300, 30 bags. At','At')],
'evaluation':[('1. Define maximum price.\n','1. Qd = 100 - P, Qs = P. Find the equilibrium. Then demand rises to Qd = 140 - P. Find the new one.\n'),('1. The highest price at which a good may be sold by law.\n','1. P = 50, Q = 50; then 140 = 2P, P = 70, Q = 70.\n')]})
k('2-01',1,11,CR);k('2-02',2,1,CR);k('2-03',2,2,CR)
a('2-04',2,3,[MS],{
'subtopic':'Kinds of market; perfect competition: conditions, price taker and profit',
'objectives':[('4. draw the market and the firm side by side.','4. draw the market and the firm side by side and calculate the profit of the firm.')],
'previous_knowledge':[('marginal revenue.','marginal revenue, average cost and the rule MR = MC.')],
'presentation':[('Step 6: Change the market. More people want maize: market demand shifts to the right, the price rises to, say, ₦45,000, and the line of the farm moves up. The farm did nothing. It can only decide how many bags to grow at that price. This will be the work of the next lesson.',
'Step 6: How much, and with what profit? The farm grows more as long as the next bag costs less than the price. It stops where P = MC. Say this is at 5 bags; average total cost is ₦34,000:\nProfit = (40,000 - 34,000) × 5 = ₦30,000.\nCost already contains normal profit, the least that keeps the owner in this business. What is above it, here ₦30,000, is supernormal profit. If the average cost were ₦43,000, there would be a loss of ₦3,000 a bag; it stops at once only if the price does not even cover average variable cost.\nEntry is free. Supernormal profit draws new farmers, supply shifts to the right and the price falls until only normal profit is left.'),
 ('For the firm: price = AR = MR, a horizontal line.','For the firm: price = AR = MR, a horizontal line. Best output: P = MC.\nProfit = (price - average total cost) × quantity. Normal profit: just enough to keep the owner; it is part of cost. Supernormal profit: more than normal.\nLong run: free entry leaves only normal profit.')],
'evaluation':[('5. Name the market structure: (i) one company supplies water to the town; (ii) four phone networks; (iii) 60 hair salons with different styles.','5. Price is ₦25,000 a bag, average total cost ₦22,000 and output 8 bags. Calculate the supernormal profit.'),('5. (i) monopoly, (ii) oligopoly, (iii) monopolistic competition.','5. (25,000 - 22,000) × 8 = ₦24,000.'),('6. Why do economists study perfect competition although it is rare?','6. Why does supernormal profit disappear in the long run?'),('6. It is a standard with which real markets can be compared.','6. New firms may enter freely; supply rises and the price falls.')]})
k('2-06',2,4,MS);k('2-07',2,5,MS);k('2-09',2,6,'Industry');k('3-01',2,7,'National Income')
a('3-02',2,8,['National Income'],{
'subtopic':'The circular flow, the three ways of measuring national income and their problems',
'objectives':[('4. name leakages from and injections into the circular flow.','4. name leakages and injections.\n5. state four problems of measuring national income and tell real from nominal growth.')],
'presentation':[('In real life the three results differ a little because records are not complete, and the statisticians compare them. In Nigeria the National Bureau of Statistics does this work.','In Nigeria the National Bureau of Statistics does this work.'),
 ('Step 6: Leakages and injections. The simple circle has holes and springs. Leakages take money out: saving, taxes, imports. Injections bring money in: investment, government spending, exports. If injections are larger than leakages, the stream grows; if smaller, it shrinks. When both are equal, national income is in equilibrium.',
 'Step 6: Holes in the stream, holes in the record. Leakages take money out of the circle: saving, taxes, imports. Injections bring money in: investment, government spending, exports. If injections are larger, the stream grows; if smaller, it shrinks.\nMeasuring is hard. Many traders keep no records. Families eat what they grow. Housework is not paid and not counted. Some people hide income. Double counting threatens.\nPrices deceive too. Output of the country above rises from 700 to 770, that is 10%. But prices also rose by 10%: 770 ÷ 1.1 = 700. Nominal income grew, real income did not.'),
 ('Leakages: saving, taxes, imports. Injections: investment, government spending, exports.','Leakages: saving, taxes, imports. Injections: investment, government spending, exports.\nProblems: no records, own consumption, unpaid work, hidden income, double counting.\nReal income = nominal income ÷ price level: 770 ÷ 1.1 = 700.')],
'evaluation':[('6. Name three leakages.','6. Nominal income rises from ₦400 billion to ₦480 billion while prices rise by 20%. What happens to real income?'),('6. Saving, taxes, imports.','6. 480 ÷ 1.2 = ₦400 billion: it does not change.')]})
a('3-06',2,9,['Budget and National Income','Government Policy'],{
'topic':'Budget and National Income',
'subtopic':'Public revenue and expenditure, the budget and fiscal policy',
'objectives':[('1. distinguish between recurrent and capital expenditure.','1. name sources of public revenue and distinguish between recurrent and capital expenditure.')],
'previous_knowledge':[('Students know the sources of government revenue, the circular flow and the multiplier.','Students know national income, the circular flow, leakages and injections, and the effect of a tax on a price.')],
'presentation':[('Step 1: Public expenditure is the spending of government.','Step 1: Money in and money out. Public revenue comes from oil income, direct taxes (on incomes and profits), indirect taxes (on goods, such as value added tax and customs duties), fees, fines and loans. In a progressive tax people with higher incomes pay a larger share of them.\nPublic expenditure is the spending of government.'),
 (' Public spending tends to grow because population grows, towns grow, prices rise, and people expect more services.',''),
 ('The multiplier makes the effect larger.','Whoever receives this money spends a part of it again, so income rises by more than the first sum: the multiplier.'),
 ('Board summary:\n','Board summary:\nRevenue: oil income, direct taxes (income, profit), indirect taxes (goods), fees, fines, loans.\n'),
 ('Fiscal policy: use of government revenue and expenditure to influence the economy.','Fiscal policy: use of government revenue and expenditure to influence the economy. Multiplier: income rises by more than the first spending.')],
'evaluation':[('3. Define fiscal policy.','3. Define fiscal policy, and give one example each of a direct and an indirect tax.'),('3. The use of government revenue and expenditure to influence the economy.','3. The use of government revenue and expenditure to influence the economy. Direct: income tax. Indirect: value added tax.')]})
a('3-07',2,11,[FI],{
'subtopic':'Kinds of financial institutions; commercial banks and the creation of credit',
'objectives':[('1. describe the three kinds of bank account and the ways of lending.','1. name the main kinds of financial institutions and describe bank accounts and lending.')],
'previous_knowledge':[('Students know the meaning and types of financial institutions from SS 1 and the idea of the multiplier.','Students know why savings should reach producers, and the idea of the multiplier.')],
'presentation':[('Step 1: Accounts and loans.\n','Step 1: Institutions, accounts and loans. Financial institutions collect money from savers and lead it to those who can use it. Banks: central bank, commercial, merchant, development and microfinance banks. Others: insurance companies, pension funds, cooperative thrift societies, the stock exchange. Today we look at commercial banks.\n'),
 (' Merchant banks serve large firms. Insurance companies and pension funds do not create credit in this way, but they collect savings and lend them for long periods.',' Merchant banks serve large firms. Insurance companies and pension funds collect savings but do not create credit in this way.'),
 ('Board summary:\n','Board summary:\nFinancial institutions: banks (central, commercial, merchant, development, microfinance) and others (insurance, pension funds, cooperatives, stock exchange).\n')]})
k('3-08',3,1,FI,'Government Policy')
a('3-09',3,2,['Money'],{
'subtopic':'Earning money honestly; demand for and supply of money; the value of money',
'objectives':[('1. explain the three motives for holding money.','1. tell lawful from unlawful ways of getting money and explain the three motives for holding it.')],
'presentation':[('Step 1: Demand for money means','Step 1: Getting and holding money. Lawful ways to earn it: wages, trade, rent, interest, profit from an honest business. Unlawful ways, such as fraud, theft and bribery, only take from others; nothing is produced, and prison may follow.\nDemand for money means'),
 (' If a loaf rises from ₦500 to ₦1,000, ₦1,000 buys one loaf in place of two.',''),
 (' It is also called liquidity preference. The class has named the three motives of J. M. Keynes.',' This is liquidity preference. The class has named the three motives of J. M. Keynes.'),
 ('Step 6: Criticism. V and T are not always constant; idle workers and factories may answer to more money with more goods; prices may also rise because of costs; the theory says nothing about the rate of interest.','Step 6: Criticism. V and T are not always constant; prices may also rise because of costs.'),
 (' Broad money adds savings and fixed deposits.\nIt depends on: the central bank (issue of notes, bank rate, cash ratio), credit created by the banks, public habits (cash or bank), government borrowing, and money that comes in from foreign trade.',' Broad money adds savings and fixed deposits.\nIt depends on the central bank, credit created by the banks, public habits, government borrowing, and money from foreign trade.'),
 ('Board summary:\n','Board summary:\nLawful income: wages, rent, interest, honest profit. Fraud, theft and bribery produce nothing.\n')]})
k('3-10',3,3,'Inflation & Deflation')
for f in('t1.txt','t2.txt','t3.txt'):load(Y,H+f)
sys.path.insert(0,'/work/ln/tmp');from edrev import review;review(Y,H+'review.txt')   # corrections of the editor
Y.save()
import figs
