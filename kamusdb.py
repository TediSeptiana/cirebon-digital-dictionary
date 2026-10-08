import psycopg2

conn = psycopg2.connect(
    host='localhost',
    port=5432,
    user='postgres',
    password='septiana08',   # ← ganti dengan yang benar
    dbname='postgres',
)

cur = conn.cursor()
cur.execute("SELECT version();")
print("✅ Berhasil connect:", cur.fetchone()[0])

cur.close()
conn.close()