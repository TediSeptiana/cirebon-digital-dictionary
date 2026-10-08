"""
Validasi staging_kamus_raw:
- Perbaiki relation ',' jadi NULL
- Tandai rejected / manual_review / duplicate / accepted
- Update status import_batches
"""
import os
import sys
import psycopg2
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


def validasi(batch_id):
    conn = connect()
    cur = conn.cursor()

    # === 1. Reset semua ke pending dulu (idempotent) ===
    cur.execute("""
        UPDATE kamus.staging_kamus_raw
        SET parse_status = 'pending', validation_error = NULL
        WHERE import_batch_id = %s
    """, (batch_id,))
    print("[1] Reset semua ke pending")

    # === 2. Perbaiki relation ',' jadi NULL ===
    cur.execute("""
        UPDATE kamus.staging_kamus_raw
        SET relation = NULL
        WHERE import_batch_id = %s AND relation = ','
    """, (batch_id,))
    print(f"[2] Perbaiki relation ',' jadi NULL: {cur.rowcount} baris")

    # === 3. Tandai rejected: headword kosong ===
    cur.execute("""
        UPDATE kamus.staging_kamus_raw
        SET parse_status = 'rejected',
            validation_error = 'headword kosong'
        WHERE import_batch_id = %s
          AND (headword IS NULL OR btrim(headword) = '')
    """, (batch_id,))
    print(f"[3] Rejected (headword kosong): {cur.rowcount}")

    # === 4. Tandai rejected: baris header yang lolos ===
    cur.execute("""
        UPDATE kamus.staging_kamus_raw
        SET parse_status = 'rejected',
            validation_error = 'baris header'
        WHERE import_batch_id = %s
          AND headword = 'headword' AND form = 'form'
    """, (batch_id,))
    print(f"[4] Rejected (baris header): {cur.rowcount}")

    # === 5. Tandai manual_review: form kosong ===
    cur.execute("""
        UPDATE kamus.staging_kamus_raw
        SET parse_status = 'manual_review',
            validation_error = 'form kosong, mungkin = headword'
        WHERE import_batch_id = %s
          AND parse_status = 'pending'
          AND (form IS NULL OR btrim(form) = '')
    """, (batch_id,))
    print(f"[5] Manual review (form kosong): {cur.rowcount}")

    # === 6. Tandai duplicate: headword+form sama, ambil pertama ===
    cur.execute("""
        WITH ranked AS (
            SELECT id,
                   ROW_NUMBER() OVER (
                       PARTITION BY btrim(headword), btrim(form)
                       ORDER BY source_row_number
                   ) AS rn
            FROM kamus.staging_kamus_raw
            WHERE import_batch_id = %s
              AND parse_status = 'pending'
        )
        UPDATE kamus.staging_kamus_raw s
        SET parse_status = 'duplicate',
            validation_error = 'duplikat dengan baris lain'
        FROM ranked r
        WHERE s.id = r.id AND r.rn > 1
    """, (batch_id,))
    print(f"[6] Duplicate: {cur.rowcount}")

    # === 7. Sisanya accepted ===
    cur.execute("""
        UPDATE kamus.staging_kamus_raw
        SET parse_status = 'accepted'
        WHERE import_batch_id = %s AND parse_status = 'pending'
    """, (batch_id,))
    print(f"[7] Accepted: {cur.rowcount}")

    # === 8. Update import_batches ===
    cur.execute("""
        UPDATE kamus.import_batches
        SET status = CASE
                WHEN EXISTS (
                    SELECT 1 FROM kamus.staging_kamus_raw
                    WHERE import_batch_id = %s
                      AND parse_status IN ('rejected','duplicate','manual_review')
                ) THEN 'completed_with_errors'
                ELSE 'completed'
            END,
            total_rows = (
                SELECT COUNT(*) FROM kamus.staging_kamus_raw
                WHERE import_batch_id = %s
            ),
            accepted_rows = (
                SELECT COUNT(*) FROM kamus.staging_kamus_raw
                WHERE import_batch_id = %s AND parse_status = 'accepted'
            ),
            rejected_rows = (
                SELECT COUNT(*) FROM kamus.staging_kamus_raw
                WHERE import_batch_id = %s
                  AND parse_status IN ('rejected','duplicate','manual_review')
            ),
            completed_at = now()
        WHERE id = %s
    """, (batch_id, batch_id, batch_id, batch_id, batch_id))
    print(f"[8] Update import_batches")

    conn.commit()

    # === Laporan ===
    print("\n=== Distribusi parse_status ===")
    cur.execute("""
        SELECT parse_status, COUNT(*)
        FROM kamus.staging_kamus_raw
        WHERE import_batch_id = %s
        GROUP BY parse_status
        ORDER BY COUNT(*) DESC
    """, (batch_id,))
    for status, count in cur.fetchall():
        print(f"  {status:20s} : {count}")

    print("\n=== 10 contoh manual_review ===")
    cur.execute("""
        SELECT source_row_number, headword, form, meaning
        FROM kamus.staging_kamus_raw
        WHERE import_batch_id = %s AND parse_status = 'manual_review'
        ORDER BY source_row_number
        LIMIT 10
    """, (batch_id,))
    for row in cur.fetchall():
        print(f"  row {row[0]:5d} | {row[1]:20s} | form={row[2]} | {row[3]}")

    cur.close()
    conn.close()


def main():
    batch_id = int(sys.argv[1]) if len(sys.argv) > 1 else 1
    print(f"Validasi batch {batch_id}...\n")
    validasi(batch_id)
    print("\n=== Validasi selesai! ===")


if __name__ == '__main__':
    main()