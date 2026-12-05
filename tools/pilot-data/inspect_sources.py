"""Extract page text for inspecting document structure and PDF table layouts."""

import json
import re
import sys
from concurrent.futures import ProcessPoolExecutor
from pathlib import Path

import pymupdf


SOURCES = {
    "rpjmn": "{Digital} Ringkasan RPJMN Tahun 2025-2029 (1).pdf",
    "provinsi": "FIX_RPJMD_SUMUT_2025-2029 (2).pdf",
    "kabupaten": "RPJMD KAB NIAS BARAT TAHUN 2025-2029 FINAL (1).pdf",
    "rkpd2026": "RKPD KABUPATEN NIAS BARAT TAHUN 2026 FINAL (1).pdf",
    "rkpd2027": "RKPD KABUPATEN NIAS BARAT TAHUN 2027 FINAL 21082026 (1).pdf",
    "prkpd2026": "PRKPD26 (1).pdf",
    "bps": "BPS1225-kabupaten_nias_barat_dalam_angka_2026 (1).pdf",
}


def source_path(name, roots):
    return next(path for root in roots if (path := root / name).is_file())


def extract(task):
    key, name, dest, roots = task
    pymupdf.TOOLS.mupdf_display_errors(False)
    with pymupdf.open(source_path(name, roots)) as doc:
        with (dest / f"{key}-tables.jsonl").open("w", encoding="utf-8") as stream:
            total = 0
            for i, page in enumerate(doc, 1):
                content = page.get_text()
                if len(re.findall(r"\d", content)) < 12:
                    continue
                try:
                    tables = [
                        table.extract() for table in page.find_tables().tables
                        if table.row_count >= 3 and table.col_count >= 2
                    ]
                except (ValueError, RuntimeError) as error:
                    print(key, i, error, flush=True)
                    continue
                total += len(tables)
                if tables:
                    stream.write(json.dumps({"page": i, "tables": tables}, ensure_ascii=False) + "\n")
        print(key, len(doc), total, flush=True)


def main():
    dest, *roots = map(Path, sys.argv[1:])
    dest.mkdir(parents=True, exist_ok=True)
    jobs = [(key, name, dest, roots) for key, name in SOURCES.items()]
    with ProcessPoolExecutor(max_workers=4) as pool:
        list(pool.map(extract, jobs))


if __name__ == "__main__":
    main()
