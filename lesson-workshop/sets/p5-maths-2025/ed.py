def rep(f,L):
    t=open(f).read()
    for a,b in L:
        assert t.count(a)==1,(t.count(a),a);t=t.replace(a,b)
    open(f,'w').write(t)
