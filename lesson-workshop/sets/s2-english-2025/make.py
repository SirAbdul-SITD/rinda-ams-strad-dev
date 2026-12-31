"""s2-english-2025; can run again and again"""
from base import *
import t1,t2,t3a,t3b
assert 12*5000==60000 and 50000*10//100==5000 and 80000*9//100==7200 and 300*(18-14)==1200 and 11+5+2==18 and 30-19-8==3
Y.official(['Registers','Register of the Capital Market','Lexical Relations: Hypernyms, Hyponyms, Homonyms, Homophones','Idiomatic Expressions','Phrasal Verbs','Listening for Main Ideas in Persuasive Speeches and Debates','Stress Placement','Stress Placement in Multisyllabic Words','Paraphrasing Main Ideas in Passages','Reading: Poetry','Reading: Drama Excerpts','Critical and Analytical Reading: News Articles','Reading for Denotative and Connotative Meanings','Figures of Speech','Relative and Demonstrative Pronouns','Dynamic Verbs, Stative Verbs and Present Progressive Tense','Ordering of Adjectives in Complex Noun Phrase','Inflectional and Derivational Prefixes','Structure of a Noun Phrase','Functions of Noun Phrases','Subject-Verb Agreement (Concord)','Forms and Functions of Tense','Sentence Types According to Structure','Tense Sequence','Formal Letter Writing','Descriptive Essay Writing','Minutes Writing','Speech Writing'])
Y.save()
import json
for n in json.load(open('/work/ln/out/s2-english-2025.json'))['notes']:
    p=n['presentation'];a,b=p.split('Board summary:');w=len(p.split());bw=len(b.split());s=p.count('\nStep ')+1
    if 'same' not in n:print(n['id'][-4:],n['minutes'],'pres',w,'board',bw,'steps',s,'' if w<=600 and 80<=bw<=200 and s<=6 else '<<<')
import figs
