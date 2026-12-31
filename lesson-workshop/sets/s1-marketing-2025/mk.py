# small drawing helpers used by the four 2025 sets of this folder's author
import sys;sys.path.insert(0,'/work/ln')
from fig import Figure,Set,pol,mid
def t(F,x,y,s,a='start',b=False,z=14,**k):
    k.setdefault('halo',False);F.text(x,y,s,anchor=a,bold=b,size=z,**k)
def box(F,x,y,w,h,s,c='lblue',b=True,z=14,r=6,lh=17):
    F.rect(x,y,w,h,r=r,fill=c);n=s.split('\n')
    for j,q in enumerate(n):t(F,x+w/2,y+h/2+lh*(j-(len(n)-1)/2),q,'middle',b and j==0,z)
def tab(rows,widths=None,fills=None,first=True):
    F=Figure();F.table(rows,w=386,widths=widths,align='start',firstcol=first,fills=fills);return F
