<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Province;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class ProvincialReportController extends Controller
{
    public function exportPDF(int $province)
    {
        $user = Auth::user();

        // Provincial administrators may export only their assigned province.
        if (!$user || $user->role !== 'provincial' || (int) $user->province_id !== $province) {
            abort(403, 'Unauthorized');
        }

        $provinceRecord = Province::find($province);
        $provinceName = $provinceRecord ? $provinceRecord->province_name : 'Unknown Province';

        // Fetch reports for this province
        $reports = Report::with(['school', 'abuseType'])
            ->where('province_id', $province)
            ->orderBy('created_at', 'desc')
            ->get();

        // Generate PDF using your view
        $pdf = Pdf::loadView('livewire.provincial_report_pdf', [
            'reports' => $reports,
            'provinceName' => $provinceName
        ])->setPaper('a4', 'landscape');

        // Download the file
        return $pdf->download('Provincial_Report_' . $provinceName . '.pdf');
    }
}
