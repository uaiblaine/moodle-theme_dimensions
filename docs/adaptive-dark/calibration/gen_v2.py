import json
grounds=[('page','background:#ffffff'),('card-border','background:#ffffff;border:1px solid #dee2e6'),
 ('card-shadow-sm','background:#ffffff;box-shadow:0 1px 2px rgba(0,0,0,.075)'),
 ('card-shadow-md','background:#ffffff;box-shadow:0 .5rem 1rem rgba(0,0,0,.15)'),
 ('card-shadow-lg','background:#ffffff;box-shadow:0 1rem 3rem rgba(0,0,0,.175)'),
 ('tertiary','background:#f8f9fa'),('track','background:#e9ecef')]
fills=[('#0f6cbf','#fff'),('#070093','#fff'),('#4456ff','#fff'),('#198754','#fff'),('#ffc107','#000'),('#dc3545','#fff'),('#6c757d','#fff'),('#1d2125','#fff'),('#cfe2f2','#062b4c')]
FW,FH,FG=88,56,12; PADX,PADY=20,16; GH=FH+2*PADY; GW=len(fills)*(FW+FG)-FG+2*PADX; GAPY=28
h=['<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Adaptive dark calibration v2</title><style>body{margin:0;background:#fff;font:11px -apple-system,sans-serif}',
f'.gr{{position:absolute;left:24px;width:{GW}px;height:{GH}px;box-sizing:border-box;border-radius:8px}}',
f'.f{{position:absolute;top:{PADY}px;width:{FW}px;height:{FH}px;border-radius:6px}}',
'.g{position:absolute;left:28px;top:10px;font-size:32px;line-height:36px;font-weight:900}.lb{position:absolute;left:24px;font-size:11px}</style></head><body>',
'<img src="marker.png" width="64" height="16" alt="" style="position:absolute;left:24px;top:16px">']
cells=[]
for gi,(gn,gs) in enumerate(grounds):
    y=48+gi*(GH+GAPY)
    h.append(f'<div class="lb" style="top:{y-14}px">{gn}</div><div class="gr" style="top:{y}px;{gs}">')
    for fi,(fc,tc) in enumerate(fills):
        x=PADX+fi*(FW+FG)
        h.append(f'<div class="f" style="left:{x}px;background:{fc}"><span class="g" style="color:{tc}">&#9608;</span></div>')
        cells.append(dict(ground=gn,fill=fc,text=tc,gx=24,gy=y,fx=x,fy=PADY))
    h.append('</div>')
h.append('</body></html>')
open('/private/tmp/claude-501/s/798750548907/scratchpad/calib/v2.html','w').write('\n'.join(h))
json.dump(dict(cells=cells,FW=FW,FH=FH,PADX=PADX,PADY=PADY,GH=GH),open('/private/tmp/claude-501/s/798750548907/scratchpad/calib/v2.json','w'))
