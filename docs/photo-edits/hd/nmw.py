"""Replace the 'NATURAL MINERAL WATER' row (with its gold bars) on the Pure White 330ml
photo with the row from the 750ml photo, so both photos use the same lettering."""
import numpy as np, cv2
from PIL import Image
S=2.5
A=np.asarray(Image.open('work/white_single_ml.png').convert('RGB')).astype(float)   # 750ml (source of the row)
B=np.asarray(Image.open('work/white330b_ml.png').convert('RGB')).astype(float)      # 330ml (target)
def box(b): return [int(round(v*S)) for v in b]
def matte(P):
    bg=cv2.medianBlur(P.astype(np.uint8),31).astype(float)   # local label white, follows its shading
    bg=np.maximum(bg,np.percentile(P.reshape(-1,3),60,axis=0))
    a=np.clip((bg[...,2]-P[...,2])/(bg[...,2]-40),0,1)     # blue channel: green ink and gold are both low in blue
    a=np.clip((a-0.10)/0.90,0,1)
    return a,bg
def extents(a):
    cols=np.where((a>0.35).sum(0)>=2)[0]; rows=np.where((a>0.35).sum(1)>=2)[0]
    return cols.min(),cols.max(),rows.min(),rows.max()
# (row box in the 750 photo, row box in the 330 photo), source-photo coordinates
pairs=[((157,718,463,740),(172,839,580,864),1.0),
       ((593,786,770,800),(702,959,979,979),0.9)]
for ab,bb,k in pairs:
    ax0,ay0,ax1,ay1=box(ab); bx0,by0,bx1,by1=box(bb)
    PA=A[ay0:ay1,ax0:ax1]; aa,bga=matte(PA)
    PB=B[by0:by1,bx0:bx1]; ab_,bgb=matte(PB)
    ex=extents(aa); eb=extents(ab_)
    s=k*(eb[1]-eb[0])/(ex[1]-ex[0]); print('scale',round(s,3),'750 row',ex,'330 row',eb)
    # remove the 330 row: smooth fill over its marks
    m=(cv2.dilate((ab_>0.04).astype(np.uint8),np.ones((7,7),np.uint8))*255); m[:3,:]=0; m[-3:,:]=0; m[:,:3]=0; m[:,-3:]=0
    full=np.zeros(B.shape[:2],np.uint8); full[by0:by1,bx0:bx1]=m
    B=cv2.inpaint(B.astype(np.uint8),full,11,cv2.INPAINT_TELEA).astype(float)
    # foreground colour of the 750 row, un-mixed from its background
    a3=aa[...,None]; F=np.where(a3>0.02,(PA-(1-a3)*bga)/np.maximum(a3,0.02),0).clip(0,255)
    crop=lambda X:X[max(0,ex[2]-4):ex[3]+5, max(0,ex[0]-4):ex[1]+5]
    Fc,ac=crop(F),crop(aa)
    nw,nh=int(round(Fc.shape[1]*s)),int(round(Fc.shape[0]*s))
    Fc=cv2.resize(Fc,(nw,nh),interpolation=cv2.INTER_CUBIC).clip(0,255); ac=cv2.resize(ac,(nw,nh),interpolation=cv2.INTER_CUBIC).clip(0,1)
    cx=bx0+(eb[0]+eb[1])/2; cy=by0+(eb[2]+eb[3])/2
    x0=int(round(cx-nw/2)); y0=int(round(cy-nh/2))
    R=B[y0:y0+nh,x0:x0+nw]; a3=ac[...,None]
    B[y0:y0+nh,x0:x0+nw]=a3*Fc+(1-a3)*R
Image.fromarray(B.clip(0,255).astype(np.uint8)).save('work/white330c_final.png')
