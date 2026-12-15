import json, math, sys, colorsys
P=sys.argv[1]
def h2r(h): h=h.lstrip('#'); return [int(h[i:i+2],16)/255 for i in (0,2,4)]
def lin(c): return c/12.92 if c<=0.04045 else ((c+0.055)/1.055)**2.4
def lum(h): r,g,b=[lin(x) for x in h2r(h)]; return 0.2126*r+0.7152*g+0.0722*b
def cr(a,b): la,lb=sorted([lum(a),lum(b)]); return (lb+0.05)/(la+0.05)
def oklab(h):
    r,g,b=[lin(x) for x in h2r(h)]
    l=0.4122214708*r+0.5363325363*g+0.0514459929*b; m=0.2119034982*r+0.6806995451*g+0.1073969566*b; s=0.0883024619*r+0.2817188376*g+0.6299787005*b
    l,m,s=[math.copysign(abs(v)**(1/3),v) for v in (l,m,s)]
    L=0.2104542553*l+0.7936177850*m-0.0040720468*s; A=1.9779984951*l-2.4285922050*m+0.4505937099*s; B=0.0259040371*l+0.7827717662*m-0.8086757660*s
    return L, math.hypot(A,B), (math.degrees(math.atan2(B,A))%360)
# Apple's public apple-invert-lightness (StyleAppleInvertLightnessFunction.cpp)
def apple(h):
    r,g,b=h2r(h)
    hh,l,s=colorsys.rgb_to_hls(r,g,b); r,g,b=colorsys.hls_to_rgb((hh+0.5)%1,l,s)
    M=[(-0.770,0.059,-0.089,1.0),(0.030,-0.741,-0.089,1.0),(0.030,0.059,-0.890,1.0)]
    o=[max(0,min(1,m[0]*r+m[1]*g+m[2]*b+m[3])) for m in M]
    return '#%02x%02x%02x'%tuple(round(v*255) for v in o)
d=json.load(open(P+'/measured.json'))
print('== Backgrounds that were adapted (OKLab L in -> out; chroma in -> out; hue in -> out; apple-2018 prediction)')
for r in d:
    if r['kind'] in ('bg','pair') and r['bg']!=r['bg_out'] and r['bg_out']!='#1f1f1f' or r['id'] in ('000',):
        Li,Ci,Hi=oklab(r['bg']); Lo,Co,Ho=oklab(r['bg_out'])
        print(f" {r['id']} {r['name'][:18]:18} {r['bg']}->{r['bg_out']}  L {Li:.3f}->{Lo:.3f} (1-Lin={1-Li:.3f})  C {Ci:.3f}->{Co:.3f}  h {Hi:5.1f}->{Ho:5.1f}  apple:{apple(r['bg'])}")
print('== Inks (on the adapted ground): L in->out, contrast on ground, apple prediction')
for r in d:
    if r.get('ink') and not r['ink'].startswith('rgba'):
        Li,Ci,Hi=oklab(r['ink']); Lo,Co,Ho=oklab(r['ink_out'])
        print(f" {r['id']} {r['name'][:18]:18} {r['ink']}->{r['ink_out']} on {r['bg_out']}  L {Li:.3f}->{Lo:.3f}  C {Ci:.3f}->{Co:.3f} h {Hi:5.1f}->{Ho:5.1f}  cr {cr(r['ink_out'],r['bg_out']):.2f} (was {cr(r['ink'],r['bg']):.2f})  apple:{apple(r['ink'])}")
