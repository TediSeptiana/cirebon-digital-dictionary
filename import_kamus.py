"""
Import CSV kamus ke tabel staging_kamus_raw.
Placeholder -- dan == DIPERTAHANKAN utuh.
"""
import csv
import sys
import os
import hashlib
import psycopg2
from psycopg2.extras import execute_values
from dotenv import load_dotenv

load_dotenv()

DB_HOST = os.getenv('DB_HOST', 'localhost')
DB_PORT = os.getenv('DB_PORT', '5432')
DB_USER = os.getenv('DB_USER', 'postgres')
DB_PASSWORD = os.getenv('DB_PASSWORD')
DB_NAME = os.getenv('DB_NAME', 'kamus_db')

HEADER = ['headword', 'form', 'meaning',
          'example_cirebon', 'example_indonesia', 'relation']


def baca_csv(path):
    """Baca CSV, skip header ganda dan baris kosong.
    Placeholder -- dan == DIPERTAHANKAN utuh."""
    rows = []
    with open(path, encoding='utf-8') as f:
        for i, row in enumerate(csv.reader(f), start=1):
            if not row or all(c.strip() == '' for c in row):
                continue
            if [c.strip().lower() for c in row] == HEADER:
                continue
            while len(row) < 6:
                row.append(None)
            cleaned = [(c.strip() if c and c.strip() else None) for c in row[:6]]
            rows.append((i, cleaned))
    return rows


def main():
    if len(sys.argv) < 2:
        print("Pakai: python import_kamus.py <file.csv>")
        sys.exit(1)

    csv_path = sys.argv[1]
    if not os.path.exists(csv_path):
        print(f"[X] File tidak ditemukan: {csv_path}")
        sys.exit(1)

    with open(csv_path, 'rb') as f:
        source_hash = hashlib.sha256(f.read()).hexdigest()

    rows = baca_csv(csv_path)
    print(f"[OK] {len(rows)} baris dibaca dari {csv_path}")

    conn = psycopg2.connect(
        host=DB_HOST, port=DB_PORT,
        user=DB_USER, password=DB_PASSWORD, dbname=DB_NAME,
    )
    cur = conn.cursor()

    cur.execute("""
        INSERT INTO kamus.import_batches
            (source_filename, source_hash, total_rows, status)
        VALUES (%s, %s, %s, 'processing')
        RETURNING id
    """, (os.path.basename(csv_path), source_hash, len(rows)))
    batch_id = cur.fetchone()[0]
    print(f"[OK] Batch ID: {batch_id}")

    values = [(batch_id, rownum, *fields) for rownum, fields in rows]
    execute_values(cur, """
        INSERT INTO kamus.staging_kamus_raw
            (import_batch_id, source_row_number,
             headword, form, meaning,
             example_cirebon, example_indonesia, relation)
        VALUES %s
    """, values)

    conn.commit()
    print(f"[OK] {len(values)} baris masuk ke staging_kamus_raw")

    # Update status batch
    cur.execute("""
        UPDATE kamus.import_batches
        SET status = 'completed', completed_at = now()
        WHERE id = %s
    """, (batch_id,))
    conn.commit()

    cur.close()
    conn.close()

    print("\n=== Import staging selesai! ===")
    print("Cek data: psql -h localhost -U postgres -d kamus_db")
    print("  SELECT headword, form, example_cirebon FROM kamus.staging_kamus_raw LIMIT 5;")


if __name__ == '__main__':
    main()