<?php

namespace App\Modules\Student\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use App\Modules\Certificate\Services\CertificateService;

class CertificateController extends Controller
{
    private CertificateService $certificateService;

    public function __construct(CertificateService $certificateService)
    {
        $this->certificateService = $certificateService;
    }

    public function download(Request $request, $courseId)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $result = $this->certificateService->processDownloadRequest($user, $courseId);

        if ($result['status'] !== 200) {
            return response()->json($result['data'], $result['status']);
        }

        $pdf = Pdf::loadView('certificates.default', $result['pdf_data']);
        $pdf->setPaper('a4', 'landscape');
        
        return $pdf->download($result['filename']);
    }

    public function initiateRetry(Request $request, $courseId)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $result = $this->certificateService->processRetryRequest($user, $courseId);

        return response()->json($result['data'], $result['status']);
    }
}