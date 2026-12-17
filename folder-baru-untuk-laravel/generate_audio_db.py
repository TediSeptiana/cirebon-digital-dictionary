import os
import re
import time
import psycopg2
from psycopg2.extras import RealDictCursor
from dotenv import load_dotenv
from elevenlabs import VoiceSettings
from elevenlabs.client import ElevenLabs

# ==========================================
# 1. PATH LARAVEL & AUTO-LOAD FILE .env
# ==========================================
LARAVEL_ROOT = r"C:\Users\ASUS\filevsscode\kamus-web-coba\folder-baru-untuk-laravel"
ENV_PATH = os.path.join(LARAVEL_ROOT, ".env")
load_dotenv(ENV_PATH)

# Otomatis ambil ELEVENLABS_API_KEY dari .env, atau fallback ke string manual di bawah
API_KEY = os.getenv("ELEVENLABS_API_KEY", "ganti_dengan_api_key_anda_di_sini")

# Otomatis baca konfigurasi PostgreSQL dari .env Laravel
DB_CONFIG = {
    "host": os.getenv("DB_HOST", "127.0.0.1"),
    "port": int(os.getenv("DB_PORT", 5432)),
    "dbname": os.getenv("DB_DATABASE"),
    "user": os.getenv("DB_USERNAME"),
    "password": os.getenv("DB_PASSWORD"),
}

# Sesuaikan nama tabel dan kolom di database Anda
TABLE_NAME = "kosakata"               # Nama tabel kosakata
COL_ID = "id_kandidat"                         # Primary key (atau id_kandidat)
COL_LEMA = "lema_cirebon"             # Kolom kata yang mau diucapkan
COL_AUDIO = "audio_path"              # Kolom path audio yang akan di-update

# Path penyimpanan langsung ke folder storage/app/public/audio Laravel
AUDIO_SUBDIR = "audio"
AUDIO_DIR = os.path.join(LARAVEL_ROOT, "storage", "app", "public", AUDIO_SUBDIR)

# Konfigurasi Suara ElevenLabs (sesuai screenshot)
NAMA_SUARA_CARI = "Yusan"
MODEL_ID = "eleven_v4"
LANGUAGE_CODE = "jv"
OUTPUT_FORMAT = "mp3_44100_128"

# Batas per sekali jalan (opsional, None = proses semua yang kosong)
LIMIT_PER_RUN = None

client = ElevenLabs(api_key=API_KEY)
os.makedirs(AUDIO_DIR, exist_ok=True)


def cari_voice_id(nama_target: str) -> str:
    print(f"Mencari Voice ID untuk '{nama_target}'...")
    for v in client.voices.get_all().voices:
        if nama_target.lower() in v.name.lower():
            print(f"  [KETEMU] {v.name} -> ID: {v.voice_id}")
            return v.voice_id
    raise ValueError(f"Suara '{nama_target}' tidak ditemukan di akun Anda.")


def buat_nama_file_aman(row_id, lema: str) -> str:
    lema_bersih = re.sub(r"[^a-zA-Z0-9_-]", "_", lema.strip().lower())
    return f"{row_id}_{lema_bersih}.mp3"


def generate_audio(text: str, voice_id: str, save_path: str) -> bool:
    try:
        response = client.text_to_speech.convert(
            voice_id=voice_id,
            output_format=OUTPUT_FORMAT,
            text=text,
            model_id=MODEL_ID,
            language_code=LANGUAGE_CODE,
            voice_settings=VoiceSettings(
                stability=0.5,
                similarity_boost=1.0,
                style=0.0,
                use_speaker_boost=True,
            ),
        )
        with open(save_path, "wb") as f:
            for chunk in response:
                if chunk:
                    f.write(chunk)
        return True
    except Exception as e:
        print(f"  [ERROR] Gagal generate '{text}': {e}")
        return False


def main():
    if "GANTI_DENGAN_API_KEY" in API_KEY or not API_KEY:
        print("[STOP] API Key belum diisi di .env (ELEVENLABS_API_KEY) atau di script!")
        return

    if not DB_CONFIG["dbname"] or not DB_CONFIG["user"]:
        print(f"[STOP] Gagal membaca DB_DATABASE / DB_USERNAME dari {ENV_PATH}")
        return

    voice_id = cari_voice_id(NAMA_SUARA_CARI)

    conn = psycopg2.connect(**DB_CONFIG)
    cur = conn.cursor(cursor_factory=RealDictCursor)

    # Ambil hanya baris yang audio_path-nya kosong/NULL
    query_select = f"""
        SELECT {COL_ID}, {COL_LEMA}
        FROM {TABLE_NAME}
        WHERE ({COL_AUDIO} IS NULL OR TRIM({COL_AUDIO}) = '')
          AND {COL_LEMA} IS NOT NULL
          AND TRIM({COL_LEMA}) != ''
        ORDER BY {COL_ID} ASC
    """
    if LIMIT_PER_RUN:
        query_select += f" LIMIT {int(LIMIT_PER_RUN)}"

    cur.execute(query_select)
    rows = cur.fetchall()

    total = len(rows)
    if total == 0:
        print("Semua kosakata sudah memiliki audio!")
        cur.close()
        conn.close()
        return

    print(f"Ditemukan {total} kosakata tanpa audio. Mulai generate...\n")
    berhasil = 0

    for idx, row in enumerate(rows, start=1):
        row_id = row[COL_ID]
        lema = row[COL_LEMA].strip()

        filename = buat_nama_file_aman(row_id, lema)
        save_path = os.path.join(AUDIO_DIR, filename)
        db_audio_path = f"{AUDIO_SUBDIR}/{filename}"

        print(f"[{idx}/{total}] Generating ID {row_id} -> '{lema}' ...")
        if generate_audio(lema, voice_id, save_path):
            cur.execute(
                f"UPDATE {TABLE_NAME} SET {COL_AUDIO} = %s WHERE {COL_ID} = %s",
                (db_audio_path, row_id),
            )
            conn.commit()
            berhasil += 1
            print(f"  [OK] Tersimpan & DB updated: {db_audio_path}")

        time.sleep(0.5)

    cur.close()
    conn.close()

    print("\n==========================================")
    print(f"SELESAI! Berhasil: {berhasil}/{total}")
    print(f"Folder audio: {AUDIO_DIR}")
    print("==========================================")


if __name__ == "__main__":
    main()