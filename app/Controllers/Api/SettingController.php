<?php

namespace App\Controllers\Api;

use App\Models\SystemSettingModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class SettingController extends ApiBaseController
{
    private SystemSettingModel $settings;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->settings = new SystemSettingModel();
    }

    /**
     * GET /api/v1/settings/smtp
     * Return current SMTP configuration for the authenticated tenant.
     */
    public function smtpIndex()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (int) $context['tenant']['id'];
        $smtp = $this->settings->getGroup($tenantId, 'smtp');

        // Mask password for security
        $masked = $smtp;
        if (! empty($masked['smtp_pass'])) {
            $masked['smtp_pass'] = str_repeat('•', min(8, strlen($masked['smtp_pass'])));
        }

        return $this->response->setJSON([
            'data' => array_merge($this->smtpDefaults(), $masked),
        ]);
    }

    /**
     * PUT /api/v1/settings/smtp
     * Save SMTP configuration for the authenticated tenant.
     */
    public function smtpUpdate()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $input = $this->readInput();
        $tenantId = (int) $context['tenant']['id'];

        $validation = Services::validation();
        $validation->setRules([
            'smtp_host' => 'permit_empty|max_length[255]',
            'smtp_port' => 'permit_empty|integer|greater_than[0]|less_than[65536]',
            'smtp_user' => 'permit_empty|max_length[255]',
            'smtp_pass' => 'permit_empty|max_length[255]',
            'smtp_crypto' => 'permit_empty|in_list[tls,ssl,]',
            'from_email' => 'permit_empty|valid_email',
            'from_name' => 'permit_empty|max_length[255]',
            'protocol' => 'permit_empty|in_list[mail,smtp,sendmail]',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $allowedKeys = ['smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_crypto', 'from_email', 'from_name', 'protocol'];
        $current = $this->settings->getGroup($tenantId, 'smtp');

        $toSave = [];
        foreach ($allowedKeys as $key) {
            if (array_key_exists($key, $input)) {
                // If password is masked (all •), keep the existing one
                if ($key === 'smtp_pass' && $input[$key] !== '' && preg_match('/^•+$/', $input[$key])) {
                    $toSave[$key] = $current[$key] ?? '';
                } else {
                    $toSave[$key] = $this->toNullableString($input[$key] ?? null) ?? '';
                }
            } else {
                $toSave[$key] = $current[$key] ?? $this->smtpDefaults()[$key] ?? '';
            }
        }

        $this->settings->setGroup($tenantId, 'smtp', $toSave);

        return $this->response->setJSON([
            'message' => 'SMTP settings saved successfully.',
        ]);
    }

    /**
     * POST /api/v1/settings/smtp/test
     * Send a test email to verify SMTP configuration.
     */
    public function smtpTest()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $input = $this->readInput();
        $tenantId = (int) $context['tenant']['id'];

        $validation = Services::validation();
        $validation->setRules([
            'test_email' => 'required|valid_email',
        ]);

        if (! $validation->run($input)) {
            return $this->validationErrorResponse($validation->getErrors());
        }

        $smtp = $this->settings->getGroup($tenantId, 'smtp');
        $smtp = array_merge($this->smtpDefaults(), $smtp);

        if (empty($smtp['smtp_host'])) {
            return $this->response->setStatusCode(400)->setJSON([
                'message' => 'SMTP host is not configured. Please save SMTP settings first.',
            ]);
        }

        try {
            $email = service('email');
            $email->initialize([
                'protocol' => $smtp['protocol'] ?? 'smtp',
                'SMTPHost' => $smtp['smtp_host'],
                'SMTPPort' => (int) ($smtp['smtp_port'] ?: 587),
                'SMTPUser' => $smtp['smtp_user'] ?? '',
                'SMTPPass' => $smtp['smtp_pass'] ?? '',
                'SMTPCrypto' => $smtp['smtp_crypto'] ?? 'tls',
                'fromEmail' => $smtp['from_email'] ?? '',
                'fromName' => $smtp['from_name'] ?? '',
                'mailType' => 'html',
            ]);

            $testEmail = (string) $input['test_email'];
            $email->setTo($testEmail);
            $email->setSubject('iRegen SMTP Test');
            $email->setMessage('<h2>SMTP Test Successful</h2><p>This is a test email from iRegen V3 to verify your SMTP configuration.</p><p>Sent at: ' . date('Y-m-d H:i:s') . '</p>');

            if (! $email->send()) {
                $debugInfo = $email->printDebugger(['headers']);
                return $this->response->setStatusCode(500)->setJSON([
                    'message' => 'Failed to send test email.',
                    'error' => trim((string) $debugInfo),
                ]);
            }

            return $this->response->setJSON([
                'message' => 'Test email sent successfully to ' . $testEmail,
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'message' => 'Failed to send test email.',
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Default SMTP settings.
     */
    private function smtpDefaults(): array
    {
        return [
            'protocol' => 'smtp',
            'smtp_host' => '',
            'smtp_port' => '587',
            'smtp_user' => '',
            'smtp_pass' => '',
            'smtp_crypto' => 'tls',
            'from_email' => '',
            'from_name' => 'iRegen V3',
        ];
    }
}
