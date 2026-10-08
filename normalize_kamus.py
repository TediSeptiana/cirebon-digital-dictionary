"""
Normalisasi staging_kamus_raw ke tabel produksi:
lemmas, lexical_entries, senses, examples, entry_derivations

Aturan:
- parse_status IN ('accepted', 'manual_review') → diproses
- parse_status 'duplicate' → di-skip
- Form kosong → pakai headword
- Placeholder -- dan == DIPERTAHANKAN
"""
import os
import sys
import psycopg2
from psycopg2.extras import execute_values
from dotenv import load_dotenv

load_dotenv()

DB_HOST = os.getenv('DB_HOST', 'localhost')
DB_PORT = os.getenv('DB_PORT', '5432')
DB_USER = os.getenv('DB_USER', 'postgres')
DB_PASSWORD = os.getenv('DB_PASSWORD')
DB_NAME = os.getenv('DB_NAME', 'kamus_db')


def connect():
    return psycopg2.connect(
        host=DB_HOST, port=DB_PORT,
        user=DB_USER, password=DB_PASSWORD, dbname=DB_NAME,
    )


def normalize(batch_id):
    conn = connect()
    cur = conn.cursor()

    # === 1. Insert lemmas ===
    cur.execute("""
        INSERT INTO kamus.lemmas (headword)
        SELECT DISTINCT btrim(headword)
        FROM kamus.staging_kamus_raw
        WHERE import_batch_id = %s
          AND parse_status IN ('accepted', 'manual_review')
          AND headword IS NOT NULL
          AND btrim(headword) <> ''
        ON CONFLICT (headword) WHERE deleted_at IS NULL DO NOTHING
    """, (batch_id,))
    print(f"[1] lemmas: +{cur.rowcount} baru")

    # === 2. Insert lexical_entries ===
    # Form kosong → pakai headword
    cur.execute("""
        INSERT INTO kamus.lexical_entries (lemma_id, form, relation_type)
        SELECT
            l.id,
            COALESCE(NULLIF(btrim(s.form), ''), btrim(s.headword)),
            CASE
                WHEN s.relation = 'derived' THEN 'derived'
                ELSE 'base'
            END
        FROM kamus.staging_kamus_raw s
        JOIN kamus.lemmas l
          ON l.headword = btrim(s.headword)
         AND l.deleted_at IS NULL
        WHERE s.import_batch_id = %s
          AND s.parse_status IN ('accepted', 'manual_review')
        ON CONFLICT (lemma_id, form, relation_type)
            WHERE deleted_at IS NULL
        DO NOTHING
    """, (batch_id,))
    print(f"[2] lexical_entries: +{cur.rowcount} baru")

    # === 3. Insert senses ===
    cur.execute("""
        INSERT INTO kamus.senses (lexical_entry_id, sense_no, meaning)
        SELECT
            le.id,
            1,
            NULLIF(btrim(s.meaning), '')
        FROM kamus.staging_kamus_raw s
        JOIN kamus.lemmas l
          ON l.headword = btrim(s.headword)
         AND l.deleted_at IS NULL
        JOIN kamus.lexical_entries le
          ON le.lemma_id = l.id
         AND le.form = COALESCE(NULLIF(btrim(s.form), ''), btrim(s.headword))
         AND le.deleted_at IS NULL
        WHERE s.import_batch_id = %s
          AND s.parse_status IN ('accepted', 'manual_review')
        ON CONFLICT (lexical_entry_id, sense_no)
            WHERE deleted_at IS NULL
        DO NOTHING
    """, (batch_id,))
    print(f"[3] senses: +{cur.rowcount} baru")

    # === 4. Insert examples (hanya kalau ada isi) ===
    cur.execute("""
        INSERT INTO kamus.examples (sense_id, example_cirebon, example_indonesia)
        SELECT
            se.id,
            NULLIF(btrim(s.example_cirebon), ''),
            NULLIF(btrim(s.example_indonesia), '')
        FROM kamus.staging_kamus_raw s
        JOIN kamus.lemmas l
          ON l.headword = btrim(s.headword)
         AND l.deleted_at IS NULL
        JOIN kamus.lexical_entries le
          ON le.lemma_id = l.id
         AND le.form = COALESCE(NULLIF(btrim(s.form), ''), btrim(s.headword))
         AND le.deleted_at IS NULL
        JOIN kamus.senses se
          ON se.lexical_entry_id = le.id
         AND se.sense_no = 1
         AND se.deleted_at IS NULL
        WHERE s.import_batch_id = %s
          AND s.parse_status IN ('accepted', 'manual_review')
          AND (
                NULLIF(btrim(s.example_cirebon), '') IS NOT NULL
             OR NULLIF(btrim(s.example_indonesia), '') IS NOT NULL
          )
    """, (batch_id,))
    print(f"[4] examples: +{cur.rowcount} baru")

    # === 5. Insert entry_derivations ===
    # Hanya untuk baris relation = 'derived'
    cur.execute("""
        INSERT INTO kamus.entry_derivations (source_entry_id, derived_entry_id)
        SELECT
            base_entry.id,
            derived_entry.id
        FROM kamus.staging_kamus_raw s
        JOIN kamus.lemmas l
          ON l.headword = btrim(s.headword)
         AND l.deleted_at IS NULL
        JOIN kamus.lexical_entries derived_entry
          ON derived_entry.lemma_id = l.id
         AND derived_entry.form = btrim(s.form)
         AND derived_entry.relation_type = 'derived'
         AND derived_entry.deleted_at IS NULL
        JOIN kamus.lexical_entries base_entry
          ON base_entry.lemma_id = l.id
         AND base_entry.relation_type = 'base'
         AND base_entry.deleted_at IS NULL
        WHERE s.import_batch_id = %s
          AND s.parse_status IN ('accepted', 'manual_review')
          AND s.relation = 'derived'
        ON CONFLICT (source_entry_id, derived_entry_id) DO NOTHING
    """, (batch_id,))
    print(f"[5] entry_derivations: +{cur.rowcount} baru")

    conn.commit()

    # === Laporan ===
    print("\n=== Ringkasan tabel produksi ===")
    for tabel in ['lemmas', 'lexical_entries', 'senses', 'examples', 'entry_derivations']:
        cur.execute(f"SELECT COUNT(*) FROM kamus.{tabel}")
        print(f"  {tabel:20s} : {cur.fetchone()[0]}")

    cur.close()
    conn.close()


def main():
    batch_id = int(sys.argv[1]) if len(sys.argv) > 1 else 1
    print(f"Normalisasi batch {batch_id}...\n")
    normalize(batch_id)
    print("\n=== Normalisasi selesai! ===")


if __name__ == '__main__':
    main()