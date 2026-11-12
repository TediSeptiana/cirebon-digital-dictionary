<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class TemaController extends Controller
{
    public function index()
    {
        $themes = DB::table('tema as t')
            ->leftJoin('kosakata as k', 'k.id_tema', '=', 't.id_tema')
            ->select('t.id_tema', 't.nama_tema', DB::raw('COUNT(k.id_kandidat) AS jumlah_kata'))
            ->groupBy('t.id_tema', 't.nama_tema')
            ->orderBy('t.nama_tema', 'asc')
            ->get();

        return view('admin.tema.index', compact('themes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_tema' => 'required|string|max:100|unique:tema,nama_tema'
        ], [
            'nama_tema.unique' => 'Gagal: Nama tema tersebut sudah ada.'
        ]);

        DB::table('tema')->insert([
            'nama_tema' => $request->nama_tema
        ]);

        return redirect()->route('admin.tema')->with('flash_success', 'Tema baru berhasil ditambahkan.');
    }

    public function update(Request $request)
    {
        $request->validate([
            'id_tema' => 'required|integer',
            'nama_tema' => 'required|string|max:100|unique:tema,nama_tema,' . $request->id_tema . ',id_tema'
        ], [
            'nama_tema.unique' => 'Gagal: Nama tema tersebut sudah ada.'
        ]);

        DB::table('tema')
            ->where('id_tema', $request->id_tema)
            ->update(['nama_tema' => $request->nama_tema]);

        return redirect()->route('admin.tema')->with('flash_success', 'Nama tema berhasil diperbarui.');
    }

    public function destroy(Request $request)
    {
        try {
            DB::table('tema')->where('id_tema', $request->id_tema)->delete();
            return redirect()->route('admin.tema')->with('flash_success', 'Tema berhasil dihapus.');
        } catch (QueryException $e) {
            // Kode error PostgreSQL untuk Foreign Key Violation adalah 23503
            if ($e->getCode() === '23503') {
                return redirect()->route('admin.tema')->with('flash_error', 'Gagal menghapus: Tema ini masih digunakan oleh beberapa kosakata. Pindahkan kosakata tersebut ke tema lain terlebih dahulu.');
            }
            throw $e;
        }
    }
}
