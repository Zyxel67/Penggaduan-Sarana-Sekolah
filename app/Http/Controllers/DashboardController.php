<?php

namespace App\Http\Controllers;

use App\Models\Inputaspirasi;
use Illuminate\Support\Facades\Session;

class DashboardController extends Controller
{
    public function home()
    {
        $isStudent = Session::get('is_student', false);
        $isAdmin = !$isStudent && (Session::get('hak') ?? '') === 'Admin';
        $isPetugas = !$isStudent && (Session::get('hak') ?? '') === 'Petugas';
        $username = Session::get('username', 'Pengguna');
        $userInitial = strtoupper(substr($username, 0, 1));

        return view('home', compact('isStudent', 'isAdmin', 'isPetugas', 'username', 'userInitial'));
    }
}

