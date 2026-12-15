import json, sys, colorsys
out = sys.argv[1]
cells = []
def add(kind, name, bg='#ffffff', ink=None, extra=None):
    cells.append(dict(id=f'{len(cells):03d}', kind=kind, name=name, bg=bg, ink=ink, extra=extra))
greys = ['#ffffff','#fdfbf7','#f8f9fa','#f2f3f5','#e9ecef','#dee2e6','#ced4da','#adb5bd','#8f959e','#6c757d','#495057','#343a40','#212529','#1d2125','#000000']
for g in greys: add('bg', 'grey bg '+g, bg=g)
for g in greys[2:]: add('ink', 'grey ink '+g, ink=g)
pairs = [('body','#f8f9fa','#1d2125'),('card','#ffffff','#1d2125'),('tertiary','#f8f9fa','#525557'),
 ('primary fill','#0f6cbf','#ffffff'),('primary subtle','#cfe2f2','#062b4c'),('success','#d7e4d6','#153114'),
 ('warning','#fcefdc','#60451f'),('danger','#f4d6d2','#51140d'),('info','#cce6ea','#00343c'),
 ('secondary subtle','#f5f6f8','#525557'),('scheduled','#edeefb','#050073'),('pending','#fcefdc','#60451f'),
 ('open','#f0fbe0','#1e4500'),('guest','#cce6ea','#00343c'),('neutral','#e9ecef','#505050'),
 ('enrolled','#070093','#ffffff'),('warm sand','#fdfbf7','#8a6420'),('navy chrome','#030050','#ffffff')]
for n,b,i in pairs: add('pair', n, bg=b, ink=i)
for n,c in [('link','#0f6cbf'),('link hover','#0c5699'),('heading navy','#070093'),('highlight','#4456ff'),('muted','#505050'),('secondary 75%','rgba(29,33,37,.75)')]:
    add('ink', 'ink '+n, ink=c)
def hx(r,g,b): return '#%02x%02x%02x'%(round(r*255),round(g*255),round(b*255))
for h in range(0,360,30):
    for lvl,(l,s) in [('tint',(0.94,0.7)),('mid',(0.5,0.7)),('deep',(0.25,0.7))]:
        add('bg', f'hue {h} {lvl}', bg=hx(*colorsys.hls_to_rgb(h/360,l,s)))
for h in range(0,360,30):
    add('ink', f'hue {h} mid ink', ink=hx(*colorsys.hls_to_rgb(h/360,0.45,0.75)))
add('border','border #dee2e6 12px', extra='border:12px solid #dee2e6')
add('border','border #0f6cbf 12px', extra='border:12px solid #0f6cbf')
add('grad','gradient white→#0f6cbf', extra='background:linear-gradient(90deg,#ffffff,#0f6cbf)')
add('grad','gradient #cfe2f2→#ffffff', extra='background:linear-gradient(90deg,#cfe2f2,#ffffff)')
add('shadow','shadow navy .1', extra='box-shadow:0 8px 24px rgba(7,0,80,.25)')
COLS=14; W=132; H=108; GAP=12
html=['<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Adaptive dark calibration</title><style>',
'body{margin:0;background:#ffffff;color:#000;font:11px/1.2 -apple-system,system-ui,sans-serif}',
f'.grid{{display:grid;grid-template-columns:repeat({COLS},{W}px);gap:{GAP}px;padding:12px 24px 24px}}',
f'.c{{width:{W}px;height:{H}px;display:flex;flex-direction:column}}',
'.sw{flex:0 0 80px;position:relative;box-sizing:border-box}',
'.g{position:absolute;left:36px;top:12px;font-size:56px;line-height:60px;font-weight:900;letter-spacing:-4px}',
'.l{flex:1;padding-top:4px;white-space:nowrap;overflow:hidden}',
'h1{font-size:16px;margin:24px 24px 0}p{margin:4px 24px}</style></head><body>',
'<div style="padding:16px 24px 0"><img id="mk" src="marker.png" width="64" height="16" alt="" style="display:block"></div><div class="grid">']
for c in cells:
    style = f'background:{c["bg"]};' + (c['extra']+';' if c['extra'] else '')
    g = f'<span class="g" style="color:{c["ink"]}">&#9608;&#9608;</span>' if c['ink'] else ''
    html.append(f'<div class="c" data-id="{c["id"]}"><div class="sw" style="{style}">{g}</div><div class="l">{c["id"]} {c["name"]}</div></div>')
html.append('</div><p style="height:400px">&nbsp;</p></body></html>')
open(out+'/index.html','w').write('\n'.join(html))
json.dump(dict(cols=COLS,w=W,h=H,gap=GAP,pad=24,cells=cells),open(out+'/cells.json','w'),indent=1)
print(len(cells),'cells')
