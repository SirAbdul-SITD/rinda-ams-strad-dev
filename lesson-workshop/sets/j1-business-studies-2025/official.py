import json
O=[o['topic'] for o in json.load(open('/work/newcur/cmp/j1-business-studies.json'))['official']]
(INTRO,DIGB,COMM,MONEY,CASHL,DCUR,SAVE,PLAN,CRED,INFC,PROD,INS1,INS2,ETH,ATT,HON,CHEM,MKT,MIX,OFF,STAFF,EQU,BK,SRC,JOUR,DE,DIGF,HTAX,TAX,VOL,ENT,IDEA,FORMS)=O
