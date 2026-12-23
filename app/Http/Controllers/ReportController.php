<?php

namespace App\Http\Controllers;

use App\Models\Inputaspirasi;
use App\Models\Kategori;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    public function create()
    {
        $kategori = Kategori::orderBy('IDK', 'asc')->get();
        $isStudent = Session::get('is_student', false);
        $studentNis = Session::get('user_id', '');

        return view('reports.create', compact('kategori', 'isStudent', 'studentNis'));
    }

    public function store(Request $request)
    {
        $isStudent = Session::get('is_student', false);
        $studentNis = (string) Session::get('user_id', '');

        $validator = Validator::make($request->all(), [
            'nis' => $isStudent ? 'sometimes' : 'required|string',
            'idk' => 'required|integer|exists:kategori,IDK',
            'urgensi' => 'required|in:Rendah,Sedang,Tinggi',
            'lokasi' => 'required|string|max:200',
            'ket' => 'required|string|max:200',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $nis = $isStudent ? $studentNis : trim($request->input('nis'));
        $idk = trim($request->input('idk'));
        $urgensi = trim($request->input('urgensi'));
        $lokasi = trim($request->input('lokasi'));
        $ket = trim($request->input('ket'));

        $foto = '';
        if ($request->hasFile('foto')) {
            $foto = $request->file('foto')->store('uploads/reports', 'public');
        }

        $report = Inputaspirasi::create([
            'NIS' => $nis,
            'IDK' => $idk,
            'Lokasi' => $lokasi,
            'Ket' => $ket,
            'Status' => 'Menunggu',
            'Urgensi' => $urgensi,
            'Foto' => $foto,
            'TanggalLaporan' => now(),
        ]);

        Session::flash('report_submitted', true);

        $destination = $isStudent
            ? route('my.reports')
            : ((Session::get('hak') === 'Admin') ? route('admin.reports') : route('petugas.reports'));

        return redirect()->to($destination);
    }

    public function myReports(Request $request)
    {
        if (!Session::get('is_student')) {
            return redirect()->route('home');
        }

        $studentNis = (string) Session::get('user_id', '');
        $tab = $request->input('tab', 'all');
        $validTabs = ['all', 'unread', 'menunggu', 'proses', 'selesai'];
        if (!in_array($tab, $validTabs)) {
            $tab = 'all';
        }

        $search = trim($request->input('search', ''));

        $query = Inputaspirasi::with(['kategori', 'siswa'])
            ->where('NIS', $studentNis)
            ->orderBy('IDPelaporan', 'desc');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('IDPelaporan', 'like', "%{$search}%")
                    ->orWhere('NIS', 'like', "%{$search}%")
                    ->orWhere('Lokasi', 'like', "%{$search}%")
                    ->orWhere('Ket', 'like', "%{$search}%")
                    ->orWhere('Urgensi', 'like', "%{$search}%")
                    ->orWhere('Status', 'like', "%{$search}%");
            });
        }

        $reports = $query->get();

        // Compute unread counts
        $reportCounts = ['all' => count($reports), 'unread' => 0, 'menunggu' => 0, 'proses' => 0, 'selesai' => 0];
        $filteredReports = [];
        $seenFeedback = Session::get('aspirasi_last_seen', []);

        foreach ($reports as $report) {
            $lastStaffFeedback = $report->feedback()->where('IDA', 0)->max('IDFeedback') ?? 0;
            $lastSeenFeedbackId = (int) ($seenFeedback[$report->IDPelaporan] ?? 0);
            $report->unread_count = $lastStaffFeedback > $lastSeenFeedbackId ? 1 : 0;

            if ($report->unread_count > 0) {
                $reportCounts['unread']++;
            }

            $statusKey = match ($report->Status) {
                'Menunggu' => 'menunggu',
                'Proses' => 'proses',
                'Selesai' => 'selesai',
                default => '',
            };
            if ($statusKey !== '') {
                $reportCounts[$statusKey]++;
            }

            $matchesSearch = $search === '' || stripos(
                implode(' ', [
                    (string) $report->IDPelaporan,
                    $report->kategori->Ket_Kategori ?? '',
                    $report->Lokasi,
                    $report->Ket,
                    $report->Urgensi,
                    $report->Status,
                ]),
                $search
            ) !== false;

            if ($matchesSearch && (
                $tab === 'all'
                || ($tab === 'unread' && (int) $report->unread_count > 0)
                || $tab === $statusKey
            )) {
                $filteredReports[] = $report;
            }
        }

        $submittedSuccess = Session::pull('report_submitted', false);
        $error = Session::get('error', '');

        return view('reports.my_reports', compact(
            'filteredReports',
            'reportCounts',
            'tab',
            'search',
            'submittedSuccess',
            'error',
            'studentNis'
        ));
    }

    public function listReports(Request $request)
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

        // Compute unread counts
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

        return view('reports.list', compact(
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

    public function detail($id, Request $request)
    {
        $report = Inputaspirasi::with(['siswa', 'kategori'])->find($id);

        if (!$report) {
            return redirect()->route('petugas.reports')->with('error', 'Pengaduan tidak ditemukan.');
        }

        $success = Session::get('success', '');
        $error = Session::get('error', '');

        $isPrint = $request->boolean('print');

        return view('reports.detail', compact('report', 'success', 'error', 'isPrint'));
    }

    public function updateStatus(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:Menunggu,Proses,Selesai',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $report = Inputaspirasi::find($id);
        if (!$report) {
            return back()->with('error', 'Pengaduan tidak ditemukan.');
        }

        $report->Status = $request->input('status');
        $report->save();

        return back()->with('success', 'Status laporan berhasil diperbarui!');
    }

    public function delete($id)
    {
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
}

