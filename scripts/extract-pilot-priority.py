"""Extract program nomenclature from the priority tables; no numeric facts imported."""
import json, hashlib, re
from pathlib import Path
import pymupdf

source=Path(r'C:/Users/Niel/Downloads/RPJMD KAB NIAS BARAT TAHUN 2025-2029 FINAL (1).pdf')
doc=pymupdf.open(source)
records=[]
for index in range(441,468):
    page=doc[index]
    for block in page.get_text('blocks'):
        x0,y0,x1,y1,text,*_=block
        # Nomenclature column in the landscape priority tables, not the PHTC column.
        if 320<x0<340 and y0>170 and re.match(r'^Program\s',text):
            name=' '.join(text.split())
            if 'Nomenklatur' in name: continue
            records.append({'name':name,'match_key':re.sub('[^a-z0-9]','',name.lower()),'pdf_page':index+1})
output=Path(__file__).resolve().parents[1]/'resources/data/pilot-priority-references.json'
output.write_text(json.dumps({'source':source.name,'sha256':hashlib.sha256(source.read_bytes()).hexdigest(),'method':'Exact normalized nomenclature from RPJMD priority table column; unmatched names remain unclassified','programs':records},ensure_ascii=False,indent=2),encoding='utf-8')
print('Priority nomenclature references:',len(records))
