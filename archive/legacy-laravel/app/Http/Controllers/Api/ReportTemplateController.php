<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReportJob;
use App\Models\ReportTemplate;
use App\Services\PdfReportService;
use Illuminate\Http\Request;

class ReportTemplateController extends Controller
{
    public function __construct(private PdfReportService $pdfService) {}

    // POST /report-templates/{id}/preview — generate PDF and stream inline
    public function preview(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $user     = $request->attributes->get('auth_user');
        $template = ReportTemplate::where('tenant_id', $tenantId)->findOrFail($id);

        $job = new ReportJob([
            'id'                 => \Illuminate\Support\Str::uuid()->toString(),
            'tenant_id'          => $tenantId,
            'report_template_id' => $template->id,
            'name'               => 'Preview',
            'status'             => 'pending',
            'parameters'         => $request->input('parameters', []),
            'created_by'         => $user->id,
        ]);
        $job->save();

        try {
            $path     = $this->pdfService->generate($template, $job, $request->input('parameters', []));
            $contents = \Illuminate\Support\Facades\Storage::get($path);
            \Illuminate\Support\Facades\Storage::delete($path);
            $job->forceDelete();
            return response($contents, 200)->header('Content-Type', 'application/pdf');
        } catch (\Throwable $e) {
            $job->forceDelete();
            return response()->json(['message' => 'Preview failed: ' . $e->getMessage()], 500);
        }
    }

    // GET /report-templates
    public function index(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $query = ReportTemplate::where('tenant_id', $tenantId)->latest();

        if ($s = $request->query('search')) {
            $query->where('name', 'like', "%$s%");
        }

        return response()->json($query->paginate(20));
    }

    // POST /report-templates
    public function store(Request $request)
    {
        $tenantId = $request->input('_tenant_id');
        $user     = $request->attributes->get('auth_user');

        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'page_size'   => 'nullable|string|in:A4,A3,Letter,Legal',
            'orientation' => 'nullable|string|in:portrait,landscape',
            'is_active'   => 'boolean',
        ]);

        $template = ReportTemplate::create([
            'tenant_id'      => $tenantId,
            'name'           => $request->input('name'),
            'description'    => $request->input('description'),
            'page_size'      => $request->input('page_size', 'A4'),
            'orientation'    => $request->input('orientation', 'portrait'),
            'cover_page'     => $request->input('cover_page', []),
            'header_config'  => $request->input('header_config', []),
            'footer_config'  => $request->input('footer_config', []),
            'content_blocks' => $request->input('content_blocks', []),
            'include_toc'    => $request->boolean('include_toc', false),
            'is_active'      => $request->boolean('is_active', true),
            'created_by'     => $user->id,
        ]);

        return response()->json($template, 201);
    }

    // GET /report-templates/{id}
    public function show(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        return response()->json(
            ReportTemplate::where('tenant_id', $tenantId)->findOrFail($id)
        );
    }

    // PUT /report-templates/{id}
    public function update(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        $template = ReportTemplate::where('tenant_id', $tenantId)->findOrFail($id);

        $request->validate([
            'name'        => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'page_size'   => 'nullable|string|in:A4,A3,Letter,Legal',
            'orientation' => 'nullable|string|in:portrait,landscape',
            'is_active'   => 'boolean',
        ]);

        $template->update([
            'name'           => $request->input('name', $template->name),
            'description'    => $request->input('description', $template->description),
            'page_size'      => $request->input('page_size', $template->page_size),
            'orientation'    => $request->input('orientation', $template->orientation),
            'cover_page'     => $request->input('cover_page', $template->cover_page),
            'header_config'  => $request->input('header_config', $template->header_config),
            'footer_config'  => $request->input('footer_config', $template->footer_config),
            'content_blocks' => $request->input('content_blocks', $template->content_blocks),
            'include_toc'    => $request->boolean('include_toc', $template->include_toc),
            'is_active'      => $request->boolean('is_active', $template->is_active),
        ]);

        return response()->json($template->fresh());
    }

    // DELETE /report-templates/{id}
    public function destroy(Request $request, string $id)
    {
        $tenantId = $request->input('_tenant_id');
        ReportTemplate::where('tenant_id', $tenantId)->findOrFail($id)->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
