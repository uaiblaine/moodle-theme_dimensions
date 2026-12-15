import struct, json, sys
P=sys.argv[1]
b=open(P+'/adm.bmp','rb').read()
off=struct.unpack_from('<I',b,10)[0]; W,H=struct.unpack_from('<ii',b,18); bpp=struct.unpack_from('<H',b,28)[0]
td=H<0; H=abs(H); bpr=((W*bpp+31)//32)*4; B=bpp//8
def px(x,y):
    yy=y if td else H-1-y; o=off+yy*bpr+x*B; return (b[o+2],b[o+1],b[o])
def avg(x,y,r=3):
    s=[0,0,0];n=0
    for dy in range(-r,r+1):
        for dx in range(-r,r+1):
            p=px(x+dx,y+dy); s=[s[i]+p[i] for i in range(3)]; n+=1
    return '#%02x%02x%02x'%tuple(round(v/n) for v in s)
mx=my=None
for y in range(H):
    for x in range(W//3):
        r,g,bb=px(x,y)
        if r>240 and g<20 and bb>240: mx,my=x,y;break
    if mx is not None: break
S=2; ox,oy=mx-24*S,my-16*S
cfg=json.load(open(P+'/calib/v2.json'))
last=None
for c in cfg['cells']:
    gx,gy=ox+c['gx']*S,oy+c['gy']*S
    if c['ground']!=last:
        last=c['ground']; print(f"== {last:15} ground {avg(gx+8*S,gy+cfg['GH']//2*S)}  outside-below {avg(gx+100*S,gy+(cfg['GH']+6)*S,2)}")
    fx,fy=gx+(c['fx']+6)*S,gy+(c['fy']+6)*S
    tx,ty=gx+(c['fx']+44)*S,gy+(c['fy']+28)*S
    print(f"   fill {c['fill']} -> {avg(fx,fy)}   text {c['text']} -> {avg(tx,ty)}")
