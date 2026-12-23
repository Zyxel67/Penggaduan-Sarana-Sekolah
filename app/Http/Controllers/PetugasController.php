<?php

namespace App\Http\Controllers;

use App\Models\Inputaspirasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class PetugasController extends Controller
{
    public function reports(Request $request)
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

        return view('petugas.reports', compact(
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

        return view('petugas.detail', compact('report', 'success', 'error', 'isPrint'));
    }
}

