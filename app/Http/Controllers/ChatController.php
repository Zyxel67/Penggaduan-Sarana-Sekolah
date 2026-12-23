<?php

namespace App\Http\Controllers;

use App\Models\Aspirasi;
use App\Models\Inputaspirasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ChatController extends Controller
{
    public function index(Request $request, $id)
    {
        $isStudent = Session::get('is_student', false);
        $senderId = $isStudent ? 1 : 0;

        if (!$isStudent) {
            $this->syncStaffFeedbackReads();
        }

        $returnUrl = $isStudent
            ? route('my.reports')
            : ((Session::get('hak') === 'Admin') ? route('admin.reports') : route('petugas.reports'));

        $reportId = (int) $id;
        if ($reportId < 1) {
            return redirect()->to($returnUrl);
        }

        $error = '';
        $sentSuccess = Session::pull('feedback_sent', false);
        $report = Inputaspirasi::with(['siswa'])->find($reportId);

        if ($report && $isStudent && (string) $report->NIS !== (string) Session::get('user_id')) {
            abort(404, 'Laporan tidak ditemukan.');
        } elseif (!$report) {
            abort(404, 'Laporan tidak ditemukan.');
        }

        if ($report && $request->isMethod('post')) {
            $validator = Validator::make($request->all(), [
                'message' => 'nullable|string|max:50',
                'image' => 'nullable|image|mimes:jpeg,png,gif,webp|max:5120',
            ]);

            if ($validator->fails()) {
                $error = $validator->errors()->first();
            } else {
                $message = trim($request->input('message', ''));
                $hasImage = $request->hasFile('image');
                $storedImagePath = '';

                if ($message === '' && !$hasImage) {
                    $error = 'Tulis tanggapan atau pilih gambar untuk dikirim.';
                }

                if ($error === '' && $hasImage) {
                    $storedImagePath = $request->file('image')->store('uploads/chat', 'public');
                }

                if ($error === '') {
                    Aspirasi::create([
                        'IDPelaporan' => $reportId,
                        'IDA' => $senderId,
                        'Feedback' => $message,
                        'Foto' => $storedImagePath,
                    ]);

                    Session::flash('feedback_sent', true);

                    return redirect()->route('chat.report', ['id' => $reportId]);
                }
            }
        }

        $messages = [];
        if ($report) {
            $messages = $report->feedback()->get()->map(function ($msg) use ($report) {
                $msg->PengirimRole = (int) $msg->IDA === 1 ? 'Siswa' : 'Admin/Petugas';
                $msg->NamaPengirim = (int) $msg->IDA === 1
                    ? ($report->Nama ?? 'Siswa')
                    : 'Admin/Petugas';
                $msg->Pesan = $msg->Feedback;

                return $msg;
            })->all();
        }

        $latestMessage = $messages ? end($messages) : null;
        $needsStaffReply = !$isStudent && $latestMessage && $latestMessage->PengirimRole === 'Siswa';

        if ($report) {
            $lastSeenFeedbackId = 0;
            $lastStudentFeedbackId = 0;
            foreach ($messages as $chatMessage) {
                $lastSeenFeedbackId = max($lastSeenFeedbackId, (int) $chatMessage->IDFeedback);
                if ((int) $chatMessage->IDA === 1) {
                    $lastStudentFeedbackId = max($lastStudentFeedbackId, (int) $chatMessage->IDFeedback);
                }
            }

            if ($isStudent) {
                $seenFeedback = Session::get('aspirasi_last_seen', []);
                if (!is_array($seenFeedback)) {
                    $seenFeedback = [];
                }
                $seenFeedback[$reportId] = $lastSeenFeedbackId;
                Session::put('aspirasi_last_seen', $seenFeedback);
            } elseif ($lastStudentFeedbackId > 0) {
                Inputaspirasi::where('IDPelaporan', $reportId)
                    ->update([
                        'LastStaffReadFeedbackId' => max((int) $report->LastStaffReadFeedbackId, $lastStudentFeedbackId),
                    ]);
            }
        }

        $isPrint = $request->boolean('print');

        return view('chat.index', compact(
            'report',
            'messages',
            'error',
            'sentSuccess',
            'returnUrl',
            'needsStaffReply',
            'reportId',
            'isPrint'
        ));
    }

    public function attachment($id)
    {
        $feedbackId = (int) $id;
        if ($feedbackId < 1) {
            abort(404);
        }

        $attachment = Aspirasi::where('IDFeedback', $feedbackId)
            ->join('inputaspirasi', 'inputaspirasi.IDPelaporan', '=', 'aspirasi.IDPelaporan')
            ->select('aspirasi.Foto', 'inputaspirasi.NIS')
            ->first();

        if (!$attachment || empty($attachment->Foto)) {
            abort(404);
        }

        if (Session::get('is_student') && (string) $attachment->NIS !== (string) Session::get('user_id')) {
            abort(404);
        }

        $path = storage_path('app/public/' . $attachment->Foto);
        if (!file_exists($path)) {
            abort(404);
        }

        $mime = mime_content_type($path);
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($mime, $allowed, true)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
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

