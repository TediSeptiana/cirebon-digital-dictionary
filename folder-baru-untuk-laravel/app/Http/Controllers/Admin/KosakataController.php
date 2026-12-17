<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KosakataController extends Controller
{
    private const TINGKAT_TUTUR = [
        'Bagongan' => 'Bagongan (Basa Padinan / Ngoko)',
        'Bebasan' => 'Bebasan (Basa Krama / Alus)',
    ];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $themes = DB::table('tema')->orderBy('nama_tema')->get();

        $query = DB::table('kosakata as k')
            ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
            ->select(
                'k.id_kandidat',
                'k.konsep_indonesia',
                'k.lema_cirebon',
                'k.makna',
                'k.kelas_kata',
                'k.tingkat_tutur',
                DB::raw("COALESCE(t.nama_tema, 'Tanpa tema') AS nama_tema")
            );

        if ($q !== '') {
            $like = "%{$q}%";
            $query->where(function ($sub) use ($like) {
                $sub->whereLike('k.id_kandidat', $like)
                    ->orWhereLike('k.konsep_indonesia', $like)
                    ->orWhereLike('k.lema_cirebon', $like)
                    ->orWhereLike('k.makna', $like);
            });
        }

        $words = $query->orderBy('k.id_kandidat')->paginate(20)->withQueryString();

        return view('admin.kosakata.index', [
            'words' => $words,
            'themes' => $themes,
            'q' => $q,
            'speechLevels' => self::TINGKAT_TUTUR,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_kandidat' => 'required|string',
            'id_tema' => 'required|integer',
            'konsep_indonesia' => 'required|string',
            'lema_cirebon' => 'required|string',
            'kelas_kata' => 'required|string|max:50',
            'tingkat_tutur' => 'nullable|in:Bagongan,Bebasan',
            'makna' => 'nullable|string',
        ], [
            'kelas_kata.required' => 'Kelas kata wajib diisi.',
            'kelas_kata.max' => 'Kelas kata maksimal 50 karakter.',
            'tingkat_tutur.in' => 'Pilih tingkat tutur Bagongan atau Bebasan.',
        ]);

        try {
            DB::table('kosakata')->insert($validated);

            return redirect()->route('admin.kosakata')->with('flash', 'Kosakata baru berhasil ditambahkan.');
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') { // Kode error PostgreSQL untuk Unique Violation
                return back()->with('flash_error', 'Gagal: ID Kandidat "'.$request->id_kandidat.'" sudah digunakan.');
            }
            throw $e;
        }
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'id_kandidat' => 'required|string',
            'konsep_indonesia' => 'required|string',
            'lema_cirebon' => 'required|string',
            'kelas_kata' => 'required|string|max:50',
            'tingkat_tutur' => 'nullable|in:Bagongan,Bebasan',
            'makna' => 'nullable|string',
        ], [
            'kelas_kata.required' => 'Kelas kata wajib diisi.',
            'kelas_kata.max' => 'Kelas kata maksimal 50 karakter.',
            'tingkat_tutur.in' => 'Pilih tingkat tutur Bagongan atau Bebasan.',
        ]);

        $updated = DB::table('kosakata')
            ->where('id_kandidat', $request->id_kandidat)
            ->update([
                'konsep_indonesia' => $validated['konsep_indonesia'],
                'lema_cirebon' => $validated['lema_cirebon'],
                'kelas_kata' => $validated['kelas_kata'],
                'tingkat_tutur' => $validated['tingkat_tutur'],
                'makna' => $validated['makna'],
            ]);

        $msg = $updated > 0 ? 'Kosakata berhasil diperbarui.' : 'Tidak ada perubahan pada kosakata.';

        return redirect()->route('admin.kosakata')->with('flash', $msg);
    }

    public function detail(string $id)
    {
        $word = DB::table('kosakata as k')
            ->leftJoin('tema as t', 't.id_tema', '=', 'k.id_tema')
            ->where('k.id_kandidat', $id)
            ->select(
                'k.*',
                't.nama_tema'
            )
            ->first();

        if (! $word) {
            return redirect()->route('admin.kosakata')
                ->with('flash_error', 'Kosakata tidak ditemukan.');
        }

        $word->audio_url = $word->audio_path
            ? Storage::disk('public')->url($word->audio_path)
            : null;

        $themes = DB::table('tema')->orderBy('nama_tema')->get();
        $examples = DB::table('contoh')
            ->where('id_kandidat', $id)
            ->orderBy('id_contoh')
            ->get();

        return view('admin.kosakata.detail', [
            'word' => $word,
            'themes' => $themes,
            'examples' => $examples,
            'speechLevels' => self::TINGKAT_TUTUR,
        ]);
    }

    public function updateDetail(Request $request)
    {
        $validated = $request->validate([
            'id_kandidat' => 'required|string',
            'id_tema' => 'required|integer',
            'konsep_indonesia' => 'required|string',
            'lema_cirebon' => 'required|string',
            'kelas_kata' => 'required|string|max:50',
            'tingkat_tutur' => 'nullable|in:Bagongan,Bebasan',
            'makna' => 'nullable|string',
            'headword_asal' => 'nullable|string',
            'relation' => 'nullable|string',
            'catatan' => 'nullable|string',
        ], [
            'kelas_kata.required' => 'Kelas kata wajib diisi.',
            'kelas_kata.max' => 'Kelas kata maksimal 50 karakter.',
            'tingkat_tutur.in' => 'Pilih tingkat tutur Bagongan atau Bebasan.',
        ]);

        $updated = DB::table('kosakata')
            ->where('id_kandidat', $validated['id_kandidat'])
            ->update([
                'id_tema' => $validated['id_tema'],
                'konsep_indonesia' => $validated['konsep_indonesia'],
                'lema_cirebon' => $validated['lema_cirebon'],
                'kelas_kata' => $validated['kelas_kata'],
                'tingkat_tutur' => $validated['tingkat_tutur'],
                'makna' => $validated['makna'],
                'headword_asal' => $validated['headword_asal'],
                'relation' => $validated['relation'],
                'catatan' => $validated['catatan'],
            ]);

        $message = $updated > 0
            ? 'Detail kosakata berhasil diperbarui.'
            : 'Tidak ada perubahan pada detail kosakata.';

        return redirect()
            ->route('admin.kosakata.detail', $validated['id_kandidat'])
            ->with('flash', $message);
    }

    public function storeAudio(Request $request, string $id)
    {
        $word = DB::table('kosakata')
            ->where('id_kandidat', $id)
            ->first(['audio_path']);

        if (! $word) {
            return redirect()->route('admin.kosakata')
                ->with('flash_error', 'Kosakata tidak ditemukan.');
        }

        $validated = $request->validate([
            'audio' => [
                'required',
                'file',
                'mimes:mp3,wav,ogg,m4a,webm',
                'extensions:mp3,wav,ogg,m4a,webm',
                'max:10240',
            ],
        ], [
            'audio.required' => 'Pilih file audio terlebih dahulu.',
            'audio.file' => 'File yang diunggah bukan file yang valid.',
            'audio.mimes' => 'Format audio harus MP3, WAV, OGG, M4A, atau WEBM.',
            'audio.extensions' => 'Format audio harus MP3, WAV, OGG, M4A, atau WEBM.',
            'audio.max' => 'Ukuran audio maksimal 10 MB.',
        ]);

        $audioPath = $validated['audio']->store('audio', 'public');

        if ($audioPath === false) {
            return back()
                ->withErrors(['audio' => 'Audio gagal disimpan. Silakan coba kembali.'])
                ->withInput();
        }

        DB::table('kosakata')
            ->where('id_kandidat', $id)
            ->update(['audio_path' => $audioPath]);

        if ($word->audio_path) {
            Storage::disk('public')->delete($word->audio_path);
        }

        return redirect()
            ->route('admin.kosakata.detail', $id)
            ->with('flash', 'Audio pengucapan berhasil disimpan.');
    }

    public function destroy(Request $request)
    {
        $id = $request->id_kandidat;

        if ($id) {
            // Gunakan Transaction karena kita menghapus data kosakata dan data terkait
            DB::transaction(function () use ($id) {
                DB::table('contoh')->where('id_kandidat', $id)->delete();
                DB::table('kosakata')->where('id_kandidat', $id)->delete();
            });

            return redirect()->route('admin.kosakata')->with('flash', 'Kosakata beserta data terkait berhasil dihapus.');
        }

        return redirect()->route('admin.kosakata')->with('flash_error', 'Gagal menghapus data.');
    }
}
