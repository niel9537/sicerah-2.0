from PIL import Image, ImageDraw, ImageFont
from pathlib import Path
import html

OUT = Path(__file__).parent
W,H=2520,2670
im=Image.new('RGB',(W,H),'#f3f6fb'); d=ImageDraw.Draw(im)
svg=[f'<svg xmlns="http://www.w3.org/2000/svg" width="{W}" height="{H}" viewBox="0 0 {W} {H}"><rect width="100%" height="100%" fill="#f3f6fb"/>']
labels=[]
def font(n,b=False): return ImageFont.truetype('C:/Windows/Fonts/'+('arialbd.ttf' if b else 'arial.ttf'),n)
def rect(box,fill,outline=None):
 d.rounded_rectangle(box,12,fill,outline,width=2)
 x,y,x2,y2=box;svg.append(f'<rect x="{x}" y="{y}" width="{x2-x}" height="{y2-y}" rx="12" fill="{fill}" stroke="{outline or fill}" stroke-width="2"/>')
def text(x,y,s,n=24,c='#24344c',b=False):
 d.text((x,y),s,font=font(n,b),fill=c)
 svg.append(f'<text x="{x}" y="{y+n*.92}" font-family="Arial,sans-serif" font-size="{n}" fill="{c}" font-weight="{700 if b else 400}">{html.escape(s)}</text>')
def line(points,dashed=False):
 c='#74859a' if dashed else '#35628d'
 if dashed:
  for (x,y),(a,b) in zip(points,points[1:]):
   length=((a-x)**2+(b-y)**2)**.5
   for k in range(0,int(length),18):
    t=k/length;u=min(k+10,length)/length
    d.line((x+(a-x)*t,y+(b-y)*t,x+(a-x)*u,y+(b-y)*u),fill=c,width=3)
 else:d.line(points,fill=c,width=3)
 svg.append('<polyline points="'+' '.join(f'{x},{y}' for x,y in points)+f'" fill="none" stroke="{c}" stroke-width="3"'+(' stroke-dasharray="10 8"' if dashed else '')+'/>')
 # Direction from referenced parent to child; cardinality labels mark endpoints.
 for p,q,s in [(points[0],points[1],'1'),(points[-1],points[-2],'N')]:
  x,y=p;a,b=q
  xx=x+10 if a>x else x-33 if a<x else x+8
  yy=y+8 if b>y else y-34 if b<y else y-30
  labels.append((xx,yy,s))
def box(x,y,name,rows,color='#174c78',w=400):
 h=60+len(rows)*34+14
 rect((x,y,x+w,y+h),'#ffffff','#ccd7e4');rect((x,y,x+w,y+52),color)
 text(x+18,y+10,name,26,'#ffffff',True)
 for i,s in enumerate(rows):text(x+18,y+65+i*34,s,23)
 return (x,y,w,h)
def panel(y,h,title,sub):
 rect((40,y,W-40,y+h),'#ffffff','#dce4ef');text(70,y+24,title,31,b=True);text(70,y+67,sub,23,c='#5f7087')

text(65,35,'SICERAH  |  ENTITY RELATIONSHIP DIAGRAM',46,b=True)
text(65,100,'ERD inti perencanaan, monitoring, indikator, dan pengguna',28,c='#5f7087')
panel(160,1350,'01  Perencanaan dan evaluasi','Arah garis: tabel induk (1) ke tabel anak (N). Atribut ditampilkan secara ringkas.')
# Place connectors behind table cards.
line([(510,390),(650,390)])
line([(1050,390),(1200,390)])
line([(1600,390),(1750,390)])
line([(2150,390),(2320,390),(2320,710),(2150,710)])
line([(1750,710),(1600,710)])
line([(1200,710),(1000,710),(1000,1030),(920,1030)])
line([(1200,750),(1090,750),(1090,1275),(920,1275)])
line([(1400,820),(1400,985)])
line([(1800,1090),(1600,1090)])
line([(850,565),(850,510)])
line([(2000,555),(2000,510)])
line([(1050,640),(1100,640),(1100,550),(1700,550),(1700,450),(1750,450)])
box(110,310,'sasaran_rpjmd',['PK  id','kode, nama','periode_awal, periode_akhir'])
box(650,310,'tujuan_pd',['PK  id','FK  opd_id','FK  sasaran_rpjmd_id','kode, nama'])
box(1200,310,'sasaran_pd',['PK  id','FK  tujuan_pd_id','kode, nama'])
box(1750,310,'program',['PK  id','FK  opd_id, urusan_id','FK  sasaran_pd_id','kode, nama'])
box(650,565,'opd',['PK  id','kode, nama'],color='#47708f')
box(1800,555,'urusan',['PK  id','kode, nama'],color='#47708f')
box(1750,710,'kegiatan',['PK  id','FK  program_id','kode, nama'])
box(1200,670,'subkegiatan',['PK  id','FK  kegiatan_id','kode, nama','indikator, satuan'])
box(520,950,'target_tahunan',['PK  id','FK  subkegiatan_id','tahun, target_kinerja','pagu_renstra, pagu_renja','pagu_perubahan'],color='#087e8b')
box(520,1220,'realisasi_triwulanan',['PK  id','FK  subkegiatan_id','tahun, triwulan','realisasi_kinerja / anggaran','status, input_by, verified_by'],color='#087e8b')
box(1200,985,'evaluasi_renja',['PK  id','FK  subkegiatan_id, periode_id','target_fisik / keuangan','realisasi_fisik / keuangan','status, created_by, verified_by'],color='#087e8b')
box(1800,1000,'periode',['PK  id','tahun, triwulan','nama, status'],color='#47708f')
text(1200,1330,'UK target: subkegiatan_id + tahun',22)
text(1200,1367,'UK realisasi: subkegiatan_id + tahun + triwulan',22)
text(1200,1404,'UK periode: tahun + triwulan',22)

panel(1540,590,'02  Indikator kinerja','Referensi OPD, urusan, dan sasaran RPJMD memakai tabel yang sama dengan bagian 01.')
line([(510,1790),(770,1790)],True)
line([(1170,1790),(1390,1790)])
line([(1170,1840),(1280,1840),(1280,1995),(1390,1995)])
line([(970,2010),(970,1950)])
box(110,1700,'Referensi indikator',['opd.id','urusan.id','sasaran_rpjmd.id'],color='#47708f')
box(770,1680,'indikator',['PK  id','REF opd_id, urusan_id','REF sasaran_rpjmd_id','FK  updated_by','jenis, nama, satuan'],color='#6955a2')
box(1390,1680,'indikator_target',['PK  id','FK  indikator_id','tahun, target'],color='#6955a2')
box(1390,1900,'indikator_realisasi',['PK  id','FK  indikator_id','tahun, triwulan','realisasi, status'],color='#6955a2')
box(770,2010,'users (referensi)',['PK  id'],color='#47708f')
text(1870,1710,'UK target:',23,b=True);text(1870,1745,'indikator_id + tahun',22)
text(1870,1810,'UK realisasi:',23,b=True);text(1870,1845,'indikator_id + tahun',22);text(1870,1880,'+ triwulan',22)

panel(2160,340,'03  Pengguna, audit, dan laporan','Garis putus-putus menunjukkan relasi model aplikasi tanpa constraint FK di SQL.')
line([(490,2360),(670,2360)])
line([(1070,2360),(1250,2360)],True)
line([(490,2410),(560,2410),(560,2470),(1820,2470),(1820,2390)],True)
box(110,2280,'opd (referensi)',['PK  id'],w=380,color='#47708f')
box(670,2280,'users',['PK  id','FK  opd_id','nama, email, role'],color='#ad7136')
box(1250,2280,'audit_log',['PK  id','REF user_id','tabel, data_id, aksi'],color='#ad7136')
box(1820,2280,'lkpj',['PK  id','REF opd_id, urusan_id','tahun, target, realisasi'],color='#ad7136')
text(65,2530,'PK = primary key     FK = foreign key di database     REF = relasi aplikasi     UK = unique key',24,b=True)
text(65,2575,'1:N = satu induk memiliki nol atau banyak anak; FK nullable memungkinkan anak tanpa induk.',23)
text(65,2612,'Sumber: SQL bappeli4_sicerah123.sql, migration, dan model proyek. Modul GIS, PROSN, publikasi, dan tabel teknis di luar cakupan.',21,c='#5f7087')
for xx,yy,s in labels:
 rect((xx-2,yy-1,xx+26,yy+27),'#f3f6fb');text(xx,yy,s,21,b=True)
im.save(OUT/'erd-sicerah.png')
svg.append('</svg>');(OUT/'erd-sicerah.svg').write_text('\n'.join(svg),encoding='utf-8')
print(OUT/'erd-sicerah.png')
