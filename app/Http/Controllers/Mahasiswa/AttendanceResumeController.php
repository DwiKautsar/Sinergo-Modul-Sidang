<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\MahasiswaPortalRepository;
use App\Support\FilenameSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttendanceResumeController extends Controller
{
    public function store(Request $request, MahasiswaPortalRepository $repository): RedirectResponse
    {
        $validated = $request->validate([
            'defense_session_id' => ['nullable', 'integer', 'min:0'],
            'defense_label' => ['required', 'string', 'max:255'],
            'resume_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'defense_label.required' => 'Identitas sidang yang dihadiri wajib diisi.',
            'resume_file.required' => 'Berkas scan resume wajib diunggah.',
            'resume_file.mimes' => 'Format berkas harus PDF, JPG, atau PNG.',
            'resume_file.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $sessionId = (int) ($validated['defense_session_id'] ?? 0);
        $defenseLabel = trim((string) $validated['defense_label']);

        if ($sessionId > 0) {
            $session = DashboardController::findSessionById($sessionId, $request);

            if ($session === null) {
                throw ValidationException::withMessages([
                    'defense_session_id' => 'Sesi sidang yang dipilih tidak ditemukan.',
                ]);
            }

            if (! empty($session['resumeDeadlinePassed'])) {
                throw ValidationException::withMessages([
                    'defense_session_id' => 'Batas unggah resume 2×24 jam untuk sidang ini telah terlewat.',
                ]);
            }

            $defenseLabel = $session['studentName'].' - '.$session['thesisTitle'];
        } elseif (mb_strlen($defenseLabel) < 10) {
            throw ValidationException::withMessages([
                'defense_label' => 'Identitas sidang yang dihadiri minimal 10 karakter (misal: Nama Penyaji - Judul Skripsi).',
            ]);
        }

        $file = $request->file('resume_file');
        $extension = $file->extension() ?: 'pdf';
        $storedName = Str::uuid()->toString().'.'.$extension;
        $storedPath = Storage::disk('local')->putFileAs('resumes', $file, $storedName);
        $fileHash = hash_file('sha256', $file->getRealPath());

        $sizeBytes = (int) $file->getSize();
        $sizeLabel = $sizeBytes >= 1048576
            ? number_format($sizeBytes / 1048576, 2).' MB'
            : number_format(max(1, (int) round($sizeBytes / 1024))).' KB';

        $repository->saveAttendanceResume($request, [
            'id' => (string) Str::uuid(),
            'defenseSessionId' => $sessionId,
            'defenseLabel' => $defenseLabel,
            'fileName' => FilenameSanitizer::sanitize($file->getClientOriginalName(), 'resume.pdf'),
            'fileSizeLabel' => $sizeLabel,
            'storedPath' => $storedPath,
            'fileHash' => $fileHash,
            'uploadedAt' => now()->format('d M Y, H:i').' WIB',
            'status' => 'approved',
            'reviewerNote' => null,
        ]);

        return back()->with(
            'success',
            'Berkas scan resume berhasil diunggah dan langsung tercatat sah.'
        );
    }

    public function downloadTemplate(): Response
    {
        $rtfContent = <<<'RTF'
{\rtf1\ansi\deff0
{\fonttbl{\f0 Times New Roman;}}
\fs24
\qc\b FORM RESUME KEHADIRAN SIDANG AKHIR TUGAS AKHIR\b0\par
\qc Program Studi Rekayasa Perangkat Lunak - UPI Kampus Cibiru\par
\par
\ql\b Identitas Penonton (Mahasiswa)\b0\par
Nama Mahasiswa : ..............................................................\par
NIM            : ..............................................................\par
Angkatan       : ..............................................................\par
\par
\b Identitas Sidang yang Dihadiri\b0\par
Nama Penyaji   : ..............................................................\par
NIM Penyaji    : ..............................................................\par
Tanggal / Jam  : ..............................................................\par
Judul Skripsi  : ..............................................................\par
...............................................................................\par
\par
\b Ringkasan Materi & Catatan Diskusi Sidang (Tulis Tangan)\b0\par
...............................................................................\par
...............................................................................\par
...............................................................................\par
...............................................................................\par
...............................................................................\par
\par
Mengetahui,\par
Ketua Program Studi Rekayasa Perangkat Lunak\par
\par
\par
( .................................................. )\par
}
RTF;

        return response($rtfContent, 200, [
            'Content-Type' => 'application/rtf',
            'Content-Disposition' => 'attachment; filename="Template-Resume-Kehadiran-Sidang-RPL.rtf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
