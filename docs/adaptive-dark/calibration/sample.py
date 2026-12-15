import struct, json, sys
P=sys.argv[1]
b=open(P+'/adm.bmp','rb').read()
off=struct.unpack_from('<I',b,10)[0]; W,H=struct.unpack_from('<ii',b,18); bpp=struct.unpack_from('<H',b,28)[0]
topdown = H<0; H=abs(H); bpr=((W*bpp+31)//32)*4; B=bpp//8
def px(x,y):
    yy = y if topdown else H-1-y
    o=off+yy*bpr+x*B
    return (b[o+2],b[o+1],b[o])
def avg(x,y,r=3):
    s=[0,0,0];n=0
    for dy in range(-r,r+1):
        for dx in range(-r,r+1):
            p=px(x+dx,y+dy); s=[s[i]+p[i] for i in range(3)]; n+=1
    return tuple(round(v/n) for v in s)
# find marker: first magenta-ish pixel scanning rows
mx=my=None
for y in range(0,H,1):
    for x in range(0,W//3,1):
        r,g,bb=px(x,y)
        if r>240 and g<20 and bb>240: mx,my=x,y; break
    if mx is not None: break
print('marker at',mx,my,'bpp',bpp,'size',W,H)
S=2
ox,oy = mx-24*S, my-16*S
for i,(name) in enumerate(['magenta','grey128','#0f6cbf','#ffd400']):
    print(' marker',name,avg(mx+(i*16+8)*S,my+8*S,4))
cfg=json.load(open(P+'/calib/cells.json'))
res=[]
for c in cfg['cells']:
    i=int(c['id']); col=i%cfg['cols']; row=i//cfg['cols']
    x0=ox+(24+col*(cfg['w']+cfg['gap']))*S; y0=oy+(44+row*(cfg['h']+cfg['gap']))*S
    r=dict(c); r['bg_out']='#%02x%02x%02x'%avg(x0+6*S,y0+6*S)
    if c['ink']: r['ink_out']='#%02x%02x%02x'%avg(x0+56*S,y0+42*S)
    if c['kind']=='border': r['border_out']=r['bg_out']; r['bg_out']='#%02x%02x%02x'%avg(x0+66*S,y0+40*S)
    if c['kind']=='grad': r['grad_out']=['#%02x%02x%02x'%avg(x0+int(f*131)*S,y0+40*S,2) for f in (0.03,0.25,0.5,0.75,0.97)]
    res.append(r)
json.dump(res,open(P+'/measured.json','w'),indent=1)
for r in res:
    print(r['id'],r['name'][:26].ljust(26),r['bg'],'->',r['bg_out'],('| ink '+str(r['ink'])+' -> '+r['ink_out']) if r.get('ink') else '',r.get('border_out',''),r.get('grad_out',''))
