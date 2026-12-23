<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Inputaspirasi;
use App\Models\Kategori;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    public function dashboard()
    {
        $totalLaporan = Inputaspirasi::count();
        $menunggu = Inputaspirasi::where('Status', 'Menunggu')->count();
        $proses = Inputaspirasi::where('Status', 'Proses')->count();
        $selesai = Inputaspirasi::where('Status', 'Selesai')->count();

        $this->syncStaffFeedbackReads();

        $unreadChatCount = 0;
        $reports = Inputaspirasi::with(['siswa', 'kategori'])
            ->orderBy('IDPelaporan', 'desc')
            ->limit(10)
            ->get();

        $unreadChatReportIds = [];
        foreach ($reports as $report) {
            $lastStudentFeedback = $report->feedback()->where('IDA', 1)->max('IDFeedback') ?? 0;
            $lastStaffFeedback = $report->feedback()->where('IDA', 0)->max('IDFeedback') ?? 0;
            if ($lastStudentFeedback > max((int) $report->LastStaffReadFeedbackId, $lastStaffFeedback)) {
                $unreadChatReportIds[(int) $report->IDPelaporan] = true;
                $unreadChatCount++;
            }
        }

        return view('admin.dashboard', compact(
            'totalLaporan',
            'menunggu',
            'proses',
            'selesai',
            'unreadChatCount',
            'unreadChatReportIds',
            'reports'
        ));
    }

    public function manageReports(Request $request)
    {
        $search = trim($request->input('search', ''));
        $tab = $request->input('tab', 'all');
        $validTabs = ['all', 'unread', 'menunggu', 'proses', 'selesai'];
        if (!in_array($tab, $validTabs)) {
            $tab = 'all';
        }

        $validStatuses = ['Menunggu', 'Proses', 'Selesai'];
        $statusFilter = match ($tab) {
            'menunggu' => 'Menunggu',
            'proses' => 'Proses',
            'selesai' => 'Selesai',
            default => '',
        };

        $query = Inputaspirasi::with(['siswa', 'kategori'])
            ->orderBy('IDPelaporan', 'desc');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('IDPelaporan', 'like', "%{$search}%")
                    ->orWhere('NIS', 'like', "%{$search}%")
                    ->orWhereHas('siswa', function ($q) use ($search) {
                        $q->where('Nama', 'like', "%{$search}%")
                            ->orWhere('Kelas', 'like', "%{$search}%");
                    })
                    ->orWhereHas('kategori', function ($q) use ($search) {
                        $q->where('Ket_Kategori', 'like', "%{$search}%");
                    })
                    ->orWhere('Lokasi', 'like', "%{$search}%");
            });
        }

        if ($statusFilter !== '') {
            $query->where('Status', $statusFilter);
        }

        $reports = $query->get();

        $totalLaporan = Inputaspirasi::count();
        $menunggu = Inputaspirasi::where('Status', 'Menunggu')->count();
        $proses = Inputaspirasi::where('Status', 'Proses')->count();
        $selesai = Inputaspirasi::where('Status', 'Selesai')->count();

        $unreadCount = 0;
        $filteredRows = [];
        $seenFeedback = Session::get('aspirasi_last_seen', []);

        foreach ($reports as $report) {
            $lastStudentFeedback = $report->feedback()->where('IDA', 1)->max('IDFeedback') ?? 0;
            $lastStaffFeedback = $report->feedback()->where('IDA', 0)->max('IDFeedback') ?? 0;
            $lastStaffReadFeedbackId = (int) $report->LastStaffReadFeedbackId;

            $isUnread = $lastStudentFeedback > max($lastStaffReadFeedbackId, $lastStaffFeedback);

            if ($tab === 'unread') {
                if ($isUnread) {
                    $filteredRows[] = $report;
                }
            } else {
                $filteredRows[] = $report;
            }

            if ($isUnread) {
                $unreadCount++;
            }
        }

        $success = Session::pull('success', '');
        $error = Session::get('error', '');

        return view('admin.reports', compact(
            'filteredRows',
            'totalLaporan',
            'menunggu',
            'proses',
            'selesai',
            'unreadCount',
            'tab',
            'search',
            'success',
            'error'
        ));
    }

    public function deleteReport(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:inputaspirasi,IDPelaporan',
        ]);

        if ($validator->fails()) {
            return back()->with('error', 'ID laporan tidak valid.');
        }

        $report = Inputaspirasi::find($id);
        if (!$report) {
            return back()->with('error', 'Pengaduan tidak ditemukan.');
        }

        if (!empty($report->Foto) && file_exists(storage_path('app/public/' . $report->Foto))) {
            unlink(storage_path('app/public/' . $report->Foto));
        }

        $report->delete();

        return redirect()->route('admin.reports')->with('success', 'Laporan berhasil dihapus!');
    }

    public function manageKategori(Request $request)
    {
        $success = '';
        $error = '';

        if ($request->isMethod('post')) {
            $action = $request->input('action');

            if ($action === 'add') {
                $validator = Validator::make($request->all(), [
                    'ket' => 'required|string|max:255',
                ]);

                if ($validator->fails()) {
                    return back()->withErrors($validator)->withInput();
                }

                Kategori::create(['Ket_Kategori' => trim($request->input('ket'))]);
                $success = 'Kategori berhasil ditambahkan!';
            } elseif ($action === 'edit') {
                $validator = Validator::make($request->all(), [
                    'idk' => 'required|integer|exists:kategori,IDK',
                    'ket' => 'required|string|max:255',
                ]);

                if ($validator->fails()) {
                    return back()->withErrors($validator)->withInput();
                }

                $kategori = Kategori::find($request->input('idk'));
                $kategori->Ket_Kategori = trim($request->input('ket'));
                $kategori->save();
                $success = 'Kategori berhasil diperbarui!';
            } elseif ($action === 'delete') {
                $validator = Validator::make($request->all(), [
                    'idk' => 'required|integer|exists:kategori,IDK',
                ]);

                if ($validator->fails()) {
                    return back()->with('error', 'ID kategori tidak valid.');
                }

                $kategori = Kategori::find($request->input('idk'));
                $kategori->delete();
                $success = 'Kategori berhasil dihapus!';

                return redirect()->route('admin.kategori')->with('success', $success);
            }
        }

        $kategori = Kategori::orderBy('IDK', 'asc')->get();
        $editData = null;

        if ($request->has('edit')) {
            $editData = Kategori::find((int) $request->input('edit'));
        }

        return view('admin.kategori', compact('kategori', 'success', 'error', 'editData'));
    }

    public function manageSiswa(Request $request)
    {
        $isAdmin = Session::get('hak') === 'Admin';
        $success = '';
        $error = '';

        if ($request->isMethod('post')) {
            $action = $request->input('action');

            if ($action === 'add') {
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

                Siswa::create([
                    'NIS' => $request->input('nis'),
                    'Nama' => $request->input('nama'),
                    'Kelas' => $request->input('kelas'),
                    'Telepon' => $request->input('telepon'),
                    'TglLahir' => $request->input('tgl_lahir'),
                    'Password' => Hash::make($request->input('password')),
                ]);

                $success = 'Siswa berhasil ditambahkan!';
            } elseif ($action === 'edit') {
                if (!$isAdmin) {
                    abort(403, 'Petugas hanya diizinkan menambahkan data siswa.');
                }

                $validator = Validator::make($request->all(), [
                    'nis' => 'required|digits_between:1,999999999',
                    'nama' => 'required|string|max:255',
                    'kelas' => 'required|string|max:255',
                    'telepon' => 'required|digits_between:1,999999999',
                    'password' => 'nullable|string|min:6',
                    'tgl_lahir' => 'nullable|date',
                ]);

                if ($validator->fails()) {
                    return back()->withErrors($validator)->withInput();
                }

                $nis = $request->input('nis');
                $siswa = Siswa::find($nis);
                if (!$siswa) {
                    return back()->with('error', 'Siswa tidak ditemukan.');
                }

                $siswa->Nama = $request->input('nama');
                $siswa->Kelas = $request->input('kelas');
                $siswa->Telepon = $request->input('telepon');
                $siswa->TglLahir = $request->input('tgl_lahir');
                if ($request->input('password') !== '') {
                    $siswa->Password = Hash::make($request->input('password'));
                }
                $siswa->save();

                $success = 'Data siswa berhasil diperbarui!';
            } elseif ($action === 'delete') {
                if (!$isAdmin) {
                    abort(403, 'Petugas tidak diizinkan menghapus data siswa.');
                }

                $validator = Validator::make($request->all(), [
                    'nis' => 'required|digits_between:1,999999999',
                ]);

                if ($validator->fails()) {
                    return back()->with('error', 'NIS siswa tidak valid.');
                }

                $siswa = Siswa::find($request->input('nis'));
                if ($siswa) {
                    $siswa->delete();
                }

                return redirect()->route('admin.siswa')->with('success', 'Siswa berhasil dihapus!');
            }
        }

        $siswa = Siswa::orderBy('NIS', 'asc')->get();
        $editData = null;

        if ($isAdmin && $request->has('edit')) {
            $editData = Siswa::find($request->input('edit'));
        }

        return view('admin.siswa', compact(
            'siswa',
            'success',
            'error',
            'editData',
            'isAdmin'
        ));
    }

    public function manageAdmin(Request $request)
    {
        $success = '';
        $error = '';

        if ($request->isMethod('post')) {
            $action = $request->input('action');

            if ($action === 'add') {
                $validator = Validator::make($request->all(), [
                    'username' => 'required|string|max:255|unique:admin,Username',
                    'password' => 'required|string|min:6',
                    'telp' => 'required|string|max:255',
                    'email' => 'required|email|max:100|unique:admin,Email',
                    'hak' => 'required|in:Admin,Petugas',
                ]);

                if ($validator->fails()) {
                    return back()->withErrors($validator)->withInput();
                }

                Admin::create([
                    'Username' => $request->input('username'),
                    'Password' => Hash::make($request->input('password')),
                    'Telp' => $request->input('telp'),
                    'Email' => $request->input('email'),
                    'Hak' => $request->input('hak'),
                ]);

                $success = 'Admin berhasil ditambahkan!';
            } elseif ($action === 'edit') {
                $validator = Validator::make($request->all(), [
                    'ida' => 'required|integer|exists:admin,IDA',
                    'username' => 'required|string|max:255',
                    'telp' => 'required|string|max:255',
                    'email' => 'required|email|max:100',
                    'hak' => 'required|in:Admin,Petugas',
                    'password' => 'nullable|string|min:6',
                ]);

                if ($validator->fails()) {
                    return back()->withErrors($validator)->withInput();
                }

                $admin = Admin::find($request->input('ida'));
                $admin->Username = $request->input('username');
                $admin->Telp = $request->input('telp');
                $admin->Email = $request->input('email');
                $admin->Hak = $request->input('hak');
                if ($request->input('password') !== '') {
                    $admin->Password = Hash::make($request->input('password'));
                }
                $admin->save();

                $success = 'Admin berhasil diperbarui!';
            } elseif ($action === 'delete') {
                $validator = Validator::make($request->all(), [
                    'ida' => 'required|integer|exists:admin,IDA',
                ]);

                if ($validator->fails()) {
                    return back()->with('error', 'ID admin tidak valid.');
                }

                $ida = (int) $request->input('ida');
                if ($ida === Session::get('user_id')) {
                    return back()->with('error', 'Tidak dapat menghapus akun Anda sendiri!');
                }

                $admin = Admin::find($ida);
                if ($admin) {
                    $admin->delete();
                }

                return redirect()->route('admin.admin')->with('success', 'Admin berhasil dihapus!');
            }
        }

        $admins = Admin::orderBy('IDA', 'asc')->get();
        $editData = null;

        if ($request->has('edit')) {
            $editData = Admin::find((int) $request->input('edit'));
        }

        return view('admin.admin', compact('admins', 'success', 'error', 'editData'));
    }

    public function statusSummary()
    {
        $statusCounts = [
            'Menunggu' => 0,
            'Proses' => 0,
            'Selesai' => 0,
            'Belum ditentukan' => 0,
        ];

        $results = Inputaspirasi::selectRaw('Status, COUNT(*) as Total')
            ->groupBy('Status')
            ->get();

        foreach ($results as $row) {
            $status = $row->Status === '' ? 'Belum ditentukan' : $row->Status;
            if (array_key_exists($status, $statusCounts)) {
                $statusCounts[$status] = (int) $row->Total;
            }
        }

        return view('admin.status', compact('statusCounts'));
    }

    private function syncStaffFeedbackReads()
    {
        if (empty(Session::get('user_id')) || Session::get('is_student')) {
            return;
        }

        $seenFeedback = Session::get('aspirasi_last_seen', []);
        if (!is_array($seenFeedback) || empty($seenFeedback)) {
            return;
        }

        foreach ($seenFeedback as $reportId => $feedbackId) {
            if (!is_scalar($reportId) || !ctype_digit((string) $reportId)
                || !is_scalar($feedbackId) || !ctype_digit((string) $feedbackId)
                || (int) $reportId < 1 || (int) $feedbackId < 1) {
                continue;
            }

            Inputaspirasi::where('IDPelaporan', (int) $reportId)
                ->update([
                    'LastStaffReadFeedbackId' => \Illuminate\Support\Facades\DB::raw(
                        'GREATEST(LastStaffReadFeedbackId, ' . (int) $feedbackId . ')'
                    ),
                ]);
        }
    }
}

