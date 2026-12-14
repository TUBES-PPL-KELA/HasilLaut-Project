<?php

namespace App\Http\Controllers;

use App\Exports\HubReportExport;
use App\Services\AdminDashboardService;
use App\Services\AdminReportExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class AdminDashboardController extends Controller
{
    public function __construct(
        private AdminDashboardService $dashboardService,
        private AdminReportExportService $reportExportService
    ) {}

    public function index()
    {
        $dashboardData = $this->dashboardService->getDashboardData();

        return view('admin.dashboard', $dashboardData);
    }

    /**
     * Ekspor Laporan Analitik & Operasional Hub (PDF DomPDF / Excel Maatwebsite).
     */
    public function export(Request $request)
    {
        $adminName = Auth::user()->name ?? 'Admin Hub';
        $reportData = $this->reportExportService->buildReportData($request, $adminName);
        $timestamp = now()->format('Ymd-His');

        if ($request->input('format', 'pdf') === 'excel') {
            return Excel::download(
                new HubReportExport($reportData),
                "Laporan-Hub-Pangandaran-{$timestamp}.xlsx"
            );
        }

        $pdf = Pdf::loadView('admin.dashboard-export-pdf', $reportData)
            ->setPaper('a4', 'portrait');

        return $pdf->download("Laporan-Hub-Pangandaran-{$timestamp}.pdf");
    }
}