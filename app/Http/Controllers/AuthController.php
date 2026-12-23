<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $username = trim($request->input('username'));
        $password = $request->input('password');

        // Check admin table first
        $admin = Admin::where('Username', $username)->first();
        $ok = false;
        $isStudent = false;
        $siswa = null;

        if ($admin) {
            if (Hash::check($password, $admin->Password) || $password === $admin->Password) {
                $ok = true;
            }
        }

        if (!$ok) {
            $siswa = Siswa::where('NIS', $username)->first();
            if ($siswa) {
                if (Hash::check($password, $siswa->Password) || $password === $siswa->Password) {
                    $ok = true;
                    $isStudent = true;
                }
            }
        }

        if (!$ok) {
            Session::flash('error', 'Username atau password salah!');
            return back()->withInput();
        }

        Session::regenerate();
        Session::put('user_id', $isStudent ? $siswa->NIS : $admin->IDA);
        Session::put('username', $isStudent ? $siswa->Nama : $admin->Username);
        Session::put('hak', $isStudent ? 'Siswa' : $admin->Hak);
        Session::put('is_student', $isStudent);
        Session::put('is_petugas', !$isStudent && $admin->Hak === 'Petugas');
        Session::forget('login_attempts');
        Session::forget('login_locked_until');

        // Migrate plaintext password to hash
        if (!$isStudent && !Hash::check($password, $admin->Password ?? '') && $password === ($admin->Password ?? '')) {
            $admin->Password = Hash::make($password);
            $admin->save();
        }

        $destination = $isStudent
            ? route('home')
            : (Session::get('is_petugas') ? route('petugas.reports') : route('admin.dashboard'));

        return redirect()->to($destination);
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nis' => 'required|digits_between:1,999999999|unique:siswa,NIS',
            'nama' => 'required|string|max:255',
            'kelas' => 'required|string|max:255',
            'telepon' => 'required|digits_between:1,999999999',
            'password' => 'required|string|min:6',
            'tgl_lahir' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $passwordHash = Hash::make($request->input('password'));

        Siswa::create([
            'NIS' => $request->input('nis'),
            'Nama' => $request->input('nama'),
            'Telepon' => $request->input('telepon'),
            'TglLahir' => $request->input('tgl_lahir'),
            'Kelas' => $request->input('kelas'),
            'Password' => $passwordHash,
        ]);

        Session::flash('success', 'Registrasi berhasil! Silakan login untuk mengajukan pengaduan.');

        return redirect()->route('login');
    }

    public function logout(Request $request)
    {
        Session::flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
