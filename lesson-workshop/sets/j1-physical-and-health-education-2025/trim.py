import sys
def trim(p,l):
    t=open(p).read()
    for a,b in l:
        assert t.count(a)==1,(t.count(a),a);t=t.replace(a,b)
    open(p,'w').write(t)
