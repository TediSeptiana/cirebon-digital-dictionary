<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm()
    {
        return view('admin.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:80',
        ]);

        $user = AdminUser::where('username', $request->username)->first();

        if (!$user) {
            return back()->withErrors(['username' => 'Username tidak ditemukan.']);
        }

        // Generate token reset
        $token = Str::random(64);
        
        // Hapus token lama jika ada
        DB::table('password_reset_tokens')->where('email', $request->username)->delete();

        // Simpan token baru (menggunakan kolom 'email' untuk menyimpan username)
        DB::table('password_reset_tokens')->insert([
            'email' => $request->username,
            'token' => Hash::make($token),
            'created_at' => now(),
        ]);

        // Tampilkan token di halaman (untuk keperluan internal/demo)
        // Dalam produksi, token seharusnya dikirim via email
        return view('admin.reset-token-display', [
            'token' => $token,
            'username' => $request->username,
        ]);
    }

    public function showResetForm(Request $request, $token = null)
    {
        return view('admin.reset-password', [
            'token' => $token,
            'username' => $request->username ?? '',
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:80',
            'token' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $resetRecord = DB::table('password_reset_tokens')
            ->where('email', $request->username)
            ->first();

        if (!$resetRecord) {
            return back()->withErrors(['username' => 'Token reset tidak valid atau sudah kedaluwarsa.']);
        }

        // Verifikasi token
        if (!Hash::check($request->token, $resetRecord->token)) {
            return back()->withErrors(['token' => 'Token reset tidak valid.']);
        }

        // Cek apakah token sudah kedaluwarsa (1 jam)
        $createdAt = \Carbon\Carbon::parse($resetRecord->created_at);
        if ($createdAt->addHour()->isPast()) {
            DB::table('password_reset_tokens')->where('email', $request->username)->delete();
            return back()->withErrors(['token' => 'Token reset sudah kedaluwarsa.']);
        }

        // Update password
        $user = AdminUser::where('username', $request->username)->first();
        if (!$user) {
            return back()->withErrors(['username' => 'User tidak ditemukan.']);
        }

        $user->password_hash = Hash::make($request->password);
        $user->save();

        // Hapus token setelah berhasil reset
        DB::table('password_reset_tokens')->where('email', $request->username)->delete();

        return redirect()->route('admin.login')->with('success', 'Password berhasil direset. Silakan login dengan password baru.');
    }
}
