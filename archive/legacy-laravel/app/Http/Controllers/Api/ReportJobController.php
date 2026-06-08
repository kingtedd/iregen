<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReportJob;
use App\Models\ReportTemplate;
use App\Services\PdfReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportJobController extends Controller
{
    public function __construct(private PdfReportService $pdfService) {}

    // GET /report-jobs
    public function index(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        return response()->json(
            ReportJob::where('tenant_id', $tenantId)
                ->with('reportTemplate:id,name')
                ->latest()
                ->paginate(20)
        );
    }

    // POST /report-jobs  — create job + generate PDF synchronously
    public function store(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $user     = $request->attributes->get('auth_user');

        $validated = $request->validate([
            'report_template_id' => 'required|uuid|exists:report_templates,id',
            'name'               => 'nullable|string|max:255',
            'parameters'         => 'nullable|array',
        ]);

        $template = ReportTemplate::where('tenant_id', $tenantId)
            ->findOrFail($validated['report_template_id']);

        $job = ReportJob::create([
            'tenant_id'          => $tenantId,
            'report_template_id' => $template->id,
            'name'               => $validated['name'] ?? $template->name . ' — ' . now()->format('Y-m-d H:i'),
            'status'             => 'pending',
            'parameters'         => $validated['parameters'] ?? [],
            'created_by'         => $user->id,
        ]);

        // Generate synchronously (for small reports)
        $this->pdfService->generate($template, $job, $validated['parameters'] ?? []);

        return response()->json($job->fresh()->load('reportTemplate:id,name'), 201);
    }

    // GET /report-jobs/{id}
    public function show(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        return response()->json(
            ReportJob::where('tenant_id', $tenantId)->with('reportTemplate:id,name')->findOrFail($id)
        );
    }

    // GET /report-jobs/{id}/download  — stream PDF file
    public function download(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $job = ReportJob::where('tenant_id', $tenantId)->findOrFail($id);

        if ($job->status !== 'completed' || !$job->file_path) {
            return response()->json(['message' => 'Report not ready'], 422);
        }

        if (!Storage::exists($job->file_path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        $filename = str($job->name)->slug() . '.pdf';
        return Storage::download($job->file_path, $filename, ['Content-Type' => 'application/pdf']);
    }

    // DELETE /report-jobs/{id}
    public function destroy(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $job = ReportJob::where('tenant_id', $tenantId)->findOrFail($id);

        if ($job->file_path && Storage::exists($job->file_path)) {
            Storage::delete($job->file_path);
        }
        $job->delete();

        return response()->json(['message' => 'Deleted']);
    }
}

