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

class ReportTemplateController extends ApiBaseController
{
    private ReportTemplateModel $templates;
    private ReportJobModel $jobs;
    private PdfReportService $pdfService;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->templates = new ReportTemplateModel();
        $this->jobs = new ReportJobModel();
        $this->pdfService = new PdfReportService();
    }

    public function preview(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $userId = (int) $context['user']['id'];

        $template = $this->templates
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($template === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Report template not found.',
            ]);
        }

        $template = $this->templates->normalizeRow($template);
        $input = $this->readInput();
        $parameters = is_array($input['parameters'] ?? null) ? $input['parameters'] : [];

        $jobId = Uuid::v4();

        $this->jobs->insert([
            'id' => $jobId,
            'tenant_id' => $tenantId,
            'report_template_id' => $id,
            'name' => 'Preview',
            'status' => 'pending',
            'parameters' => $this->jobs->encodeParameters($parameters),
            'created_by' => $userId,
        ]);

        $job = $this->jobs->find($jobId);

        try {
            $relativePath = $this->pdfService->generate($template, is_array($job) ? $job : [], $parameters);
            $absolutePath = WRITEPATH . $relativePath;

            if (! is_file($absolutePath)) {
                throw new \RuntimeException('Preview file was not generated.');
            }

            $contents = file_get_contents($absolutePath);
            @unlink($absolutePath);
            $this->jobs->delete($jobId);

            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', 'application/pdf')
                ->setBody(is_string($contents) ? $contents : '');
        } catch (\Throwable $exception) {
            $this->jobs->delete($jobId);

            return $this->response->setStatusCode(500)->setJSON([
                'message' => 'Preview failed: ' . $exception->getMessage(),
            ]);
        }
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
        $search = trim((string) ($this->request->getGet('search') ?? ''));

        $builder = db_connect()->table('report_templates')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null);

        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('description', $search)
                ->groupEnd();
        }

        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->orderBy('created_at', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = $this->templates->normalizeRows($rows);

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
            'name' => 'required|max_length[255]',
            'description' => 'permit_empty',
            'page_size' => 'permit_empty|in_list[A4,A3,Letter,Legal]',
            'orientation' => 'permit_empty|in_list[portrait,landscape]',
            'include_toc' => 'permit_empty',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        foreach (['cover_page', 'header_config', 'footer_config', 'content_blocks', 'reportbro_template'] as $jsonField) {
            if (array_key_exists($jsonField, $input) && $input[$jsonField] !== null && ! is_array($input[$jsonField])) {
                return $this->response->setStatusCode(422)->setJSON([
                    'errors' => [
                        $jsonField => [$jsonField . ' must be an object or array.'],
                    ],
                ]);
            }
        }

        $id = Uuid::v4();

        $this->templates->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'name' => (string) $input['name'],
            'description' => $this->toNullableString($input['description'] ?? null),
            'page_size' => (string) ($input['page_size'] ?? 'A4'),
            'orientation' => (string) ($input['orientation'] ?? 'portrait'),
            'cover_page' => $this->templates->encodeJsonValue($input['cover_page'] ?? []),
            'header_config' => $this->templates->encodeJsonValue($input['header_config'] ?? []),
            'footer_config' => $this->templates->encodeJsonValue($input['footer_config'] ?? []),
            'content_blocks' => $this->templates->encodeJsonValue($input['content_blocks'] ?? []),
            'reportbro_template' => $this->templates->encodeJsonValue($input['reportbro_template'] ?? null),
            'include_toc' => $this->toBool($input['include_toc'] ?? false, false) ? 1 : 0,
            'is_active' => $this->toBool($input['is_active'] ?? true, true) ? 1 : 0,
            'created_by' => $userId,
        ]);

        return $this->show($id);
    }

    public function show(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $template = $this->templates
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($template === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Report template not found.',
            ]);
        }

        return $this->response->setJSON($this->templates->normalizeRow($template));
    }

    public function update(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $existing = $this->templates
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Report template not found.',
            ]);
        }

        $existing = $this->templates->normalizeRow($existing);
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'permit_empty|max_length[255]',
            'description' => 'permit_empty',
            'page_size' => 'permit_empty|in_list[A4,A3,Letter,Legal]',
            'orientation' => 'permit_empty|in_list[portrait,landscape]',
            'include_toc' => 'permit_empty',
            'is_active' => 'permit_empty',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $updateData = [];

        if (array_key_exists('name', $input) && trim((string) $input['name']) !== '') {
            $updateData['name'] = (string) $input['name'];
        }

        if (array_key_exists('description', $input)) {
            $updateData['description'] = $this->toNullableString($input['description']);
        }

        if (array_key_exists('page_size', $input)) {
            $updateData['page_size'] = (string) $input['page_size'];
        }

        if (array_key_exists('orientation', $input)) {
            $updateData['orientation'] = (string) $input['orientation'];
        }

        if (array_key_exists('include_toc', $input)) {
            $updateData['include_toc'] = $this->toBool($input['include_toc'], (bool) ($existing['include_toc'] ?? false)) ? 1 : 0;
        }

        if (array_key_exists('is_active', $input)) {
            $updateData['is_active'] = $this->toBool($input['is_active'], (bool) ($existing['is_active'] ?? true)) ? 1 : 0;
        }

        foreach (['cover_page', 'header_config', 'footer_config', 'content_blocks', 'reportbro_template'] as $jsonField) {
            if (array_key_exists($jsonField, $input)) {
                if ($input[$jsonField] !== null && ! is_array($input[$jsonField])) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'errors' => [
                            $jsonField => [$jsonField . ' must be an object or array.'],
                        ],
                    ]);
                }

                $updateData[$jsonField] = $this->templates->encodeJsonValue($input[$jsonField] ?? []);
            }
        }

        if ($updateData !== []) {
            $this->templates->update($id, $updateData);
        }

        return $this->show($id);
    }

    public function destroy(string $id)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];

        $template = $this->templates
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->first();

        if ($template === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Report template not found.',
            ]);
        }

        $this->templates->delete($id);

        return $this->response->setJSON([
            'message' => 'Deleted',
        ]);
    }
}
