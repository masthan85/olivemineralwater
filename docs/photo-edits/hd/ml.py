"""Add a size line such as '750ml' to a finished label photo.
usage: python3 ml.py in.png out.png TEXT  xc,yc,cap  [xc,yc,cap ...]   (source-photo coordinates; S=2.5)"""
import sys, numpy as np
from PIL import Image, ImageDraw, ImageFont
FONT='/usr/share/texmf/fonts/opentype/public/tex-gyre/texgyrepagella-regular.otf'
S=2.5; SS=4
src,dst,text=sys.argv[1:4]
img=Image.open(src).convert('RGBA')
a=np.asarray(img.convert('RGB')).astype(int)
for spec in sys.argv[4:]:
    xc,yc,cap=[float(v) for v in spec.split(',')]
    xc,yc,cap=xc*S,yc*S,cap*S
    # ink: darkest green in the label text just above (the NATURAL MINERAL WATER line)
    if 'INK' in __import__('os').environ: ink=tuple(int(v) for v in __import__('os').environ['INK'].split(','))
    else:
     box=a[int(yc-cap*3.2):int(yc-cap*1.2), int(xc-cap*6):int(xc+cap*6)].reshape(-1,3)
     dark=box[box.sum(1).argsort()[:max(20,len(box)//200)]]
     ink=tuple(int(v) for v in np.median(dark,0))
    f=ImageFont.truetype(FONT,100); hb=f.getbbox('H'); size=100*cap/(hb[3]-hb[1])
    f=ImageFont.truetype(FONT,int(round(size*SS)))
    W=int(f.getlength(text))+40; H=int(size*SS*2)
    m=Image.new('L',(W,H),0); d=ImageDraw.Draw(m)
    d.text((W/2,H/2),text,font=f,fill=255,anchor='mm',stroke_width=max(1,int(size*SS*0.012)),stroke_fill=255)
    m=m.resize((W//SS,H//SS),Image.LANCZOS)
    spr=Image.new('RGBA',m.size,ink+(0,)); spr.putalpha(m)
    img.alpha_composite(spr,(int(round(xc-m.width/2)),int(round(yc-m.height/2))))
    print(text,'ink',ink,'size',round(size,1))
img.convert('RGB').save(dst)
