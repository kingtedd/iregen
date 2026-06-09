<?php

namespace App\Controllers\Api;

use App\Libraries\Uuid;
use App\Models\ReportJobModel;
use App\Models\ReportTemplateModel;
use App\Services\PdfReportService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class ReportJobController extends ApiBaseController
{
    private ReportJobModel $jobs;
    private ReportTemplateModel $templates;
    private PdfReportService $pdfService;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->jobs = new ReportJobModel();
        $this->templates = new ReportTemplateModel();
        $this->pdfService = new PdfReportService();
    }

    public function index()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = max(1, min(200, (int) ($this->request->getGet('per_page') ?? 20)));
        $offset = ($page - 1) * $perPage;

        $builder = db_connect()->table('report_jobs j')
            ->select('j.*, t.id as template_ref_id, t.name as template_ref_name')
            ->join('report_templates t', 't.id = j.report_template_id', 'left')
            ->where('j.tenant_id', $tenantId);

        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->orderBy('j.created_at', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = [];
        foreach ($rows as $row) {
            $item = $this->jobs->normalizeRow($row);
            if ($item === null) {
                continue;
            }

            $item['report_template'] = $this->templateRef($row);
            unset($item['template_ref_id'], $item['template_ref_name']);

            $items[] = $item;
        }

        return $this->paginatedResponse($items, $total, $page, $perPage);
    }

    public function store()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $userId = (int) $context['user']['id'];
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'report_template_id' => 'required|max_length[36]',
            'name' => 'permit_empty|max_length[255]',
            'parameters' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        if (isset($input['parameters']) && $input['parameters'] !== null && ! is_array($input['parameters'])) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => [
                    'parameters' => ['parameters must be an array.'],
                ],
            ]);
        }

        $templateId = (string) $input['report_template_id'];

        $template = $this->templates
            ->where('tenant_id', $tenantId)
            ->where('id', $templateId)
            ->where('deleted_at', null)
            ->first();

        if ($template === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Report template not found.',
            ]);
        }

        $template = $this->templates->normalizeRow($template);

        $parameters = is_array($input['parameters'] ?? null) ? $input['parameters'] : [];
        $jobId = Uuid::v4();
        $name = $this->toNullableString($input['name'] ?? null)
            ?? ((string) ($template['name'] ?? 'Report') . ' - ' . date('Y-m-d H:i'));

        $this->jobs->insert([
            'id' => $jobId,
            'tenant_id' => $tenantId,
            'report_template_id' => $templateId,
            'name' => $name,
            'status' => 'pending',
            'parameters' => $this->jobs->encodeParameters($parameters),
            'created_by' => $userId,
        ]);

        $job = $this->jobs->find($jobId);

        try {
            $this->pdfService->generate($template, is_array($job) ? $job : [], $parameters);
        } catch (\Throwable $exception) {
            return $this->response->setStatusCode(500)->setJSON([
                'message' => 'Generation failed: ' . $exception->getMessage(),
            ]);
        }

        return $this->show($jobId, 201);
    }

    public function show(string $id, int $statusCode = 200)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $row = db_connect()->table('report_jobs j')
            ->select('j.*, t.id as template_ref_id, t.name as template_ref_name')
            ->join('report_templates t', 't.id = j.report_template_id', 'left')
            ->where('j.tenant_id', $tenantId)
            ->where('j.id', $id)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Report job not found.',
            ]);
        }

        $item = $this->jobs->normalizeRow($row);
        $item['report_template'] = $this->templateRef($row);
        unset($item['template_ref_id'], $item['template_ref_name']);

        return $this->response->setStatusCode($statusCode)->setJSON($item);
    }

    public function download(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $job = $this->jobs
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        if ($job === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Report job not found.',
            ]);
        }

        $job = $this->jobs->normalizeRow($job);

        if (($job['status'] ?? '') !== 'completed' || $this->toNullableString($job['file_path'] ?? null) === null) {
            return $this->response->setStatusCode(422)->setJSON([
                'message' => 'Report not ready.',
            ]);
        }

        $absolutePath = WRITEPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $job['file_path']);
        if (! is_file($absolutePath)) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'File not found.',
            ]);
        }

        $filename = $this->slugify((string) ($job['name'] ?? 'report')) . '.pdf';

        return $this->response
            ->download($absolutePath, null)
            ->setFileName($filename)
            ->setContentType('application/pdf');
    }

    public function destroy(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $job = $this->jobs
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        if ($job === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Report job not found.',
            ]);
        }

        $job = $this->jobs->normalizeRow($job);

        $filePath = $this->toNullableString($job['file_path'] ?? null);
        if ($filePath !== null) {
            $absolutePath = WRITEPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $filePath);
            if (is_file($absolutePath)) {
                @unlink($absolutePath);
            }
        }

        $this->jobs->delete($id);

        return $this->response->setJSON([
            'message' => 'Deleted',
        ]);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>|null
     */
    private function templateRef(array $row): ?array
    {
        if (($row['template_ref_id'] ?? null) === null) {
            return null;
        }

        return [
            'id' => (string) $row['template_ref_id'],
            'name' => (string) $row['template_ref_name'],
        ];
    }

    private function slugify(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');

        return $slug !== '' ? $slug : 'report';
    }
}
