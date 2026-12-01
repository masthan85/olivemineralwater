"""Put the 750ml photo's big Pure White label on the 330ml photo, in place of its own."""
import numpy as np, cv2
from PIL import Image
A=np.asarray(Image.open('out2/olive-pure-white-750ml-hd3.jpg').convert('RGB')).astype(np.float32)   # source label
B=np.asarray(Image.open('out2/olive-pure-white-330ml-hd4.jpg').convert('RGB')).astype(np.float32)   # target photo
# outline of the 750ml label (outer edge of its gold border), traced at quarter size
q=[(68,440),(80,457),(100,473),(140,490),(186,500),(240,495),(280,478),(300,457),(303,440),
   (303,122),(300,112),(280,90),(240,70),(186,60),(140,67),(100,85),(80,103),(70,118),(68,122)]
poly=np.array([(x*4,y*4) for x,y in q],np.float32)
m=np.zeros(A.shape[:2],np.uint8); cv2.fillPoly(m,[poly.astype(np.int32)],255)
m=cv2.dilate(m,np.ones((9,9),np.uint8))
# map the 750 label's border box (outer edges) onto the 330 label's
sx=(1194-287)/(1209-277); sy=(1988-248)/(1992-243)
M=np.float32([[sx,0,287-277*sx],[0,sy,248-243*sy]])
H,W=B.shape[:2]
Aw=cv2.warpAffine(A,M,(W,H),flags=cv2.INTER_CUBIC,borderMode=cv2.BORDER_REFLECT)
mw=cv2.warpAffine(m,M,(W,H),flags=cv2.INTER_LINEAR)
a=cv2.GaussianBlur(mw.astype(np.float32)/255,(0,0),2.0)[...,None]
O=Aw*a+B*(1-a)
Image.fromarray(O.clip(0,255).astype(np.uint8)).save('work/white330d.png')
print('scale',sx,sy)
