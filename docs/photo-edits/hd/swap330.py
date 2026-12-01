import numpy as np, cv2
from PIL import Image
from lama import inpaint
A=np.asarray(Image.open('work/sapphire750_final.png').convert('RGB')).copy()
B=np.asarray(Image.open('work/sapphire330_final.png').convert('RGB'))
LA=cv2.cvtColor(A,cv2.COLOR_RGB2GRAY).astype(float); LB=cv2.cvtColor(B,cv2.COLOR_RGB2GRAY).astype(float)
def yr(L,x0,x1,y0,y1,t=150):
    ys=np.where((L[y0:y1,x0:x1]>t).any(1))[0]; return ys.min()+y0, ys.max()+y0
a0=yr(LA,404,428,1820,1930); b0=yr(LB,424,449,1760,1890)
s=(a0[1]-a0[0])/(b0[1]-b0[0])
# "330ml" from the 330 photo, as an alpha key over its navy background
bx0,bx1=352,518; by0,by1=b0[0]-10,b0[1]+10
crop=LB[by0:by1,bx0:bx1]; ccol=B[by0:by1,bx0:bx1].astype(float)
bg=np.percentile(crop,60)
alpha=np.clip((crop-bg-25)/(np.percentile(crop,99.5)-bg-25),0,1)
h,w=alpha.shape; nw,nh=int(round(w*s)),int(round(h*s))
alpha=cv2.resize(alpha,(nw,nh),interpolation=cv2.INTER_CUBIC).clip(0,1)
ccol=cv2.resize(ccol,(nw,nh),interpolation=cv2.INTER_CUBIC)
# text colour: the 750 photo's own lettering (cream), so it matches "NATURAL MINERAL WATER"
reg=A[a0[0]:a0[1],404:428].reshape(-1,3).astype(float); lum=reg.sum(1)
ink=np.median(reg[lum>np.percentile(lum,90)],0); print('ink',ink)
shade=1.0
# remove "750ml" (LaMa, on the label crop)
m=np.zeros(LA.shape,np.uint8); x0,x1,y0,y1=342,492,a0[0]-8,a0[1]+8
m[y0:y1,x0:x1]=((LA[y0:y1,x0:x1]>90)*255).astype(np.uint8)
m=cv2.dilate(m,np.ones((9,9),np.uint8))
A=inpaint(A,m,box=(220,1700,720,2050))
# place, centred on the old word, "0" height and top aligned
xc=(349+484)/2; xl=int(round(xc-nw/2)); ytop=int(round(a0[0]-10*s))
R=A[ytop:ytop+nh,xl:xl+nw].astype(float); a=alpha[...,None]
A[ytop:ytop+nh,xl:xl+nw]=(R*(1-a)+(ink*shade)*a).clip(0,255).astype(np.uint8)
Image.fromarray(A).save('work/sapphire330b_final.png')
Image.fromarray(A[1780:1960,250:700]).resize((900,360),Image.LANCZOS).save('sw.png')
