<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContohController extends Controller
{
    public function index($id)
    {
        // Cari kosakata berdasarkan ID
        $kata = DB::table('kosakata')->where('id_kandidat', $id)->first();

        if (!$kata) {
            return redirect()->route('admin.kosakata')->with('flash_error', 'Kosakata tidak ditemukan.');
        }

        $contohs = DB::table('contoh')
            ->where('id_kandidat', $id)
            ->orderBy('id_contoh', 'asc')
            ->get();

        return view('admin.contoh.index', compact('kata', 'contohs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_kandidat' => 'required|string',
            'contoh_cirebon' => 'required|string',
            'terjemahan_contoh' => 'nullable|string',
            'status_contoh' => 'nullable|string'
        ]);

        DB::table('contoh')->insert([
            'id_kandidat' => $request->id_kandidat,
            'contoh_cirebon' => $request->contoh_cirebon,
            'terjemahan_contoh' => $request->terjemahan_contoh,
            'status_contoh' => $request->status_contoh
        ]);

        return redirect()->route('admin.contoh', $request->id_kandidat)->with('flash_success', 'Contoh kalimat berhasil ditambahkan.');
    }

    public function update(Request $request)
    {
        $request->validate([
            'id_kandidat' => 'required|string',
            'id_contoh' => 'required|integer',
            'contoh_cirebon' => 'required|string',
            'terjemahan_contoh' => 'nullable|string',
            'status_contoh' => 'nullable|string'
        ]);

        DB::table('contoh')
            ->where('id_contoh', $request->id_contoh)
            ->where('id_kandidat', $request->id_kandidat)
            ->update([
                'contoh_cirebon' => $request->contoh_cirebon,
                'terjemahan_contoh' => $request->terjemahan_contoh,
                'status_contoh' => $request->status_contoh
            ]);

        return redirect()->route('admin.contoh', $request->id_kandidat)->with('flash_success', 'Contoh kalimat berhasil diperbarui.');
    }

    public function destroy(Request $request)
    {
        DB::table('contoh')
            ->where('id_contoh', $request->id_contoh)
            ->where('id_kandidat', $request->id_kandidat)
            ->delete();

        return redirect()->route('admin.contoh', $request->id_kandidat)->with('flash_success', 'Contoh kalimat berhasil dihapus.');
    }
}
