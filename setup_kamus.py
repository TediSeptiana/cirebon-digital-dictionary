"""
Setup otomatis database kamus:
1. Cek PostgreSQL jalan
2. Buat database kamus_db kalau belum ada
3. Jalankan schema.sql kalau tabel belum ada
"""
import os
import sys
import psycopg2
from psycopg2.extensions import ISOLATION_LEVEL_AUTOCOMMIT
from dotenv import load_dotenv

load_dotenv()

DB_HOST = os.getenv('DB_HOST', 'localhost')
DB_PORT = os.getenv('DB_PORT', '5432')
DB_USER = os.getenv('DB_USER', 'postgres')
DB_PASSWORD = os.getenv('DB_PASSWORD')
DB_NAME = os.getenv('DB_NAME', 'kamus_db')
SCHEMA_FILE = 'schema.sql'


def cek_postgres_jalan():
    try:
        conn = psycopg2.connect(
            host=DB_HOST, port=DB_PORT,
            user=DB_USER, password=DB_PASSWORD,
            dbname='postgres', connect_timeout=3,
        )
        conn.close()
        print(f"[OK] PostgreSQL jalan di {DB_HOST}:{DB_PORT}")
        return True
    except Exception as e:
        print(f"[X] PostgreSQL tidak bisa diakses: {e}")
        return False


def buat_database():
    conn = psycopg2.connect(
        host=DB_HOST, port=DB_PORT,
        user=DB_USER, password=DB_PASSWORD, dbname='postgres',
    )
    conn.set_isolation_level(ISOLATION_LEVEL_AUTOCOMMIT)
    cur = conn.cursor()
    cur.execute("SELECT 1 FROM pg_database WHERE datname = %s", (DB_NAME,))
    if cur.fetchone():
        print(f"[INFO] Database '{DB_NAME}' sudah ada")
    else:
        cur.execute(f'CREATE DATABASE "{DB_NAME}"')
        print(f"[OK] Database '{DB_NAME}' dibuat")
    cur.close()
    conn.close()


def jalankan_schema():
    conn = psycopg2.connect(
        host=DB_HOST, port=DB_PORT,
        user=DB_USER, password=DB_PASSWORD, dbname=DB_NAME,
    )
    cur = conn.cursor()
    cur.execute("""
        SELECT EXISTS (
            SELECT 1 FROM information_schema.tables
            WHERE table_schema = 'kamus' AND table_name = 'lemmas'
        )
    """)
    if cur.fetchone()[0]:
        print("[INFO] Schema sudah ada, skip")
    else:
        if not os.path.exists(SCHEMA_FILE):
            print(f"[X] File '{SCHEMA_FILE}' tidak ditemukan")
            sys.exit(1)
        with open(SCHEMA_FILE, encoding='utf-8') as f:
            sql = f.read()
        cur.execute(sql)
        conn.commit()
        print("[OK] Schema berhasil dijalankan")
    cur.close()
    conn.close()


def main():
    if not DB_PASSWORD:
        print("[X] DB_PASSWORD belum di-set di .env")
        sys.exit(1)
    if not cek_postgres_jalan():
        sys.exit(1)
    buat_database()
    jalankan_schema()
    print("\n=== Setup selesai! ===")
    print("Lanjut: python import_kamus.py kamus.csv")


if __name__ == '__main__':
    main()