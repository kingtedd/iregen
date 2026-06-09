<?php

namespace App\Controllers\Api;

use App\Models\RoleModel;
use App\Models\UserProfileModel;
use App\Models\PasswordResetModel;
use App\Models\SystemSettingModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class AuthController extends ApiBaseController
{
    protected UserProfileModel $profiles;
    protected RoleModel $roles;
    protected PasswordResetModel $passwordResets;
    protected SystemSettingModel $settings;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->profiles = new UserProfileModel();
        $this->roles = new RoleModel();
        $this->passwordResets = new PasswordResetModel();
        $this->settings = new SystemSettingModel();
    }

    public function login()
    {
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'email' => 'required|valid_email',
            'password' => 'required|min_length[6]',
            'tenant' => 'required',
        ]);

        if (! $validation->run($input)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $validation->getErrors(),
            ]);
        }

        $tenantValue = trim((string) $input['tenant']);

        $tenant = $this->tenants
            ->groupStart()
            ->where('slug', $tenantValue)
            ->orWhere('domain', $tenantValue)
            ->groupEnd()
            ->where('is_active', 1)
            ->first();

        if ($tenant === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Tenant not found or inactive.',
            ]);
        }

        $user = $this->users
            ->where('email', (string) $input['email'])
            ->where('tenant_id', (string) $tenant['id'])
            ->where('is_active', 1)
            ->first();

        if ($user === null || ! password_verify((string) $input['password'], (string) $user['password'])) {
            return $this->response->setStatusCode(401)->setJSON([
                'message' => 'Invalid credentials.',
            ]);
        }

        $profile = $this->profiles->where('user_id', (int) $user['id'])->first();
        $role = $this->resolveRole($profile);
        $token = $this->jwt->issueToken($user);

        return $this->response->setJSON([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->jwt->getTtlSeconds(),
            'user' => $this->buildUserPayload($user, $tenant, $profile, $role),
        ]);
    }

    public function me()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $user = $context['user'];
        $tenant = $context['tenant'];
        $profile = $this->profiles->where('user_id', (int) $user['id'])->first();
        $role = $this->resolveRole($profile);

        return $this->response->setJSON(
            $this->buildUserPayload($user, $tenant, $profile, $role)
        );
    }

    public function refresh()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $user = $context['user'];
        $newToken = $this->jwt->issueToken($user);

        return $this->response->setJSON([
            'access_token' => $newToken,
            'token_type' => 'bearer',
            'expires_in' => $this->jwt->getTtlSeconds(),
        ]);
    }

    public function logout()
    {
        return $this->response->setJSON([
            'message' => 'Logged out successfully.',
        ]);
    }

    public function updateProfile()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'full_name' => 'permit_empty|max_length[255]',
            'phone' => 'permit_empty|max_length[20]',
            'department' => 'permit_empty|max_length[100]',
        ]);

        if (! $validation->run($input)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $validation->getErrors(),
            ]);
        }

        $userId = (int) $context['user']['id'];
        $profile = $this->profiles->where('user_id', $userId)->first();

        $payload = [
            'full_name' => $this->toNullableString($input['full_name'] ?? null),
            'phone' => $this->toNullableString($input['phone'] ?? null),
            'department' => $this->toNullableString($input['department'] ?? null),
        ];

        if ($profile === null) {
            $this->profiles->insert(array_merge([
                'id' => \App\Libraries\Uuid::v4(),
                'user_id' => $userId,
            ], $payload));
        } else {
            $this->profiles->update($profile['id'], $payload);
        }

        return $this->response->setJSON([
            'message' => 'Profile updated successfully.',
        ]);
    }

    public function register()
    {
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'name' => 'required|min_length[3]|max_length[255]',
            'email' => 'required|valid_email|is_unique[users.email]',
            'password' => 'required|min_length[6]',
            'tenant' => 'required',
        ]);

        if (! $validation->run($input)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $validation->getErrors(),
            ]);
        }

        $tenantValue = trim((string) $input['tenant']);

        $tenant = $this->tenants
            ->groupStart()
            ->where('slug', $tenantValue)
            ->orWhere('domain', $tenantValue)
            ->groupEnd()
            ->where('is_active', 1)
            ->first();

        if ($tenant === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Tenant not found or inactive.',
            ]);
        }

        $userId = $this->users->insert([
            'tenant_id' => $tenant['id'],
            'name' => (string) $input['name'],
            'email' => (string) $input['email'],
            'password' => password_hash((string) $input['password'], PASSWORD_BCRYPT),
            'is_active' => 1,
        ]);

        if ($userId === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'message' => 'Failed to create user.',
            ]);
        }

        $user = $this->users->find($userId);
        $profile = $this->profiles->where('user_id', (int) $user['id'])->first();
        $role = $this->resolveRole($profile);
        $token = $this->jwt->issueToken($user);

        return $this->response->setStatusCode(201)->setJSON([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->jwt->getTtlSeconds(),
            'user' => $this->buildUserPayload($user, $tenant, $profile, $role),
        ]);
    }

    public function forgotPassword()
    {
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'email' => 'required|valid_email',
        ]);

        if (! $validation->run($input)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $validation->getErrors(),
            ]);
        }

        $email = (string) $input['email'];
        $user = $this->users->where('email', $email)->first();

        if ($user === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'User not found.',
            ]);
        }

        $token = bin2hex(random_bytes(32));
        
        $this->passwordResets->where('email', $email)->delete();
        $this->passwordResets->insert([
            'email' => $email,
            'token' => $token,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Try to send email using SMTP settings from database
        $tenantId = (int) ($user['tenant_id'] ?? 0);
        $smtp = $this->settings->getGroup($tenantId ?: null, 'smtp');

        if (! empty($smtp['smtp_host']) && ! empty($smtp['from_email'])) {
            try {
                $emailService = service('email');
                $emailService->initialize([
                    'protocol' => $smtp['protocol'] ?? 'smtp',
                    'SMTPHost' => $smtp['smtp_host'],
                    'SMTPPort' => (int) ($smtp['smtp_port'] ?: 587),
                    'SMTPUser' => $smtp['smtp_user'] ?? '',
                    'SMTPPass' => $smtp['smtp_pass'] ?? '',
                    'SMTPCrypto' => $smtp['smtp_crypto'] ?? 'tls',
                    'fromEmail' => $smtp['from_email'],
                    'fromName' => $smtp['from_name'] ?? 'iRegen V3',
                    'mailType' => 'html',
                ]);

                $resetUrl = $this->buildResetUrl($token, $email);
                $emailService->setTo($email);
                $emailService->setSubject('Password Reset Request - iRegen V3');
                $emailService->setMessage($this->buildResetEmailHtml($user['name'] ?? $email, $resetUrl));

                if (! $emailService->send()) {
                    log_message('error', 'Failed to send password reset email: ' . $emailService->printDebugger(['headers']));
                    // Still return success to prevent email enumeration, but log the error
                }
            } catch (\Throwable $e) {
                log_message('error', 'Exception sending password reset email: ' . $e->getMessage());
            }
        } else {
            log_message('warning', 'SMTP not configured for tenant ' . $tenantId . '. Password reset token generated but email not sent.');
        }

        // Always return success message to prevent email enumeration
        // In development, include token for testing; remove in production
        $response = [
            'message' => 'If an account with that email exists, a password reset link has been sent.',
        ];

        // Only include token in development/testing environments
        if (ENVIRONMENT !== 'production') {
            $response['token'] = $token;
        }

        return $this->response->setJSON($response);
    }

    public function resetPassword()
    {
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'token' => 'required',
            'email' => 'required|valid_email',
            'password' => 'required|min_length[6]',
        ]);

        if (! $validation->run($input)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $validation->getErrors(),
            ]);
        }

        $email = (string) $input['email'];
        $token = (string) $input['token'];
        $password = (string) $input['password'];

        $resetRecord = $this->passwordResets
            ->where('email', $email)
            ->where('token', $token)
            ->first();

        if ($resetRecord === null) {
            return $this->response->setStatusCode(400)->setJSON([
                'message' => 'Invalid or expired reset token.',
            ]);
        }

        // Check if token is expired (1 hour)
        $createdAt = strtotime($resetRecord['created_at']);
        if (time() - $createdAt > 3600) {
            $this->passwordResets->where('email', $email)->delete();
            return $this->response->setStatusCode(400)->setJSON([
                'message' => 'Reset token has expired.',
            ]);
        }

        $user = $this->users->where('email', $email)->first();
        if ($user === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'User not found.',
            ]);
        }

        $this->users->update($user['id'], [
            'password' => password_hash($password, PASSWORD_BCRYPT),
        ]);

        $this->passwordResets->where('email', $email)->delete();

        return $this->response->setJSON([
            'message' => 'Password reset successfully.',
        ]);
    }

    public function googleLogin()
    {
        $input = $this->readInput();

        $validation = Services::validation();
        $validation->setRules([
            'google_id' => 'required',
            'email' => 'required|valid_email',
            'name' => 'required',
            'tenant' => 'required',
        ]);

        if (! $validation->run($input)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $validation->getErrors(),
            ]);
        }

        $googleId = (string) $input['google_id'];
        $email = (string) $input['email'];
        $name = (string) $input['name'];
        $tenantValue = trim((string) $input['tenant']);

        $tenant = $this->tenants
            ->groupStart()
            ->where('slug', $tenantValue)
            ->orWhere('domain', $tenantValue)
            ->groupEnd()
            ->where('is_active', 1)
            ->first();

        if ($tenant === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'message' => 'Tenant not found or inactive.',
            ]);
        }

        // Check if user exists with this Google ID
        $user = $this->users
            ->where('google_id', $googleId)
            ->where('tenant_id', $tenant['id'])
            ->first();

        // If not found, check if user exists with this email
        if ($user === null) {
            $user = $this->users
                ->where('email', $email)
                ->where('tenant_id', $tenant['id'])
                ->first();

            if ($user !== null) {
                // Link Google account to existing user
                $this->users->update($user['id'], [
                    'google_id' => $googleId,
                ]);
                $user = $this->users->find($user['id']);
            } else {
                // Create new user
                $userId = $this->users->insert([
                    'tenant_id' => $tenant['id'],
                    'name' => $name,
                    'email' => $email,
                    'google_id' => $googleId,
                    'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
                    'is_active' => 1,
                ]);

                if ($userId === false) {
                    return $this->response->setStatusCode(500)->setJSON([
                        'message' => 'Failed to create user.',
                    ]);
                }

                $user = $this->users->find($userId);
            }
        }

        $profile = $this->profiles->where('user_id', (int) $user['id'])->first();
        $role = $this->resolveRole($profile);
        $token = $this->jwt->issueToken($user);

        return $this->response->setJSON([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $this->jwt->getTtlSeconds(),
            'user' => $this->buildUserPayload($user, $tenant, $profile, $role),
        ]);
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $tenant
     * @param array<string, mixed>|null $profile
     * @param array<string, mixed>|null $role
     * @return array<string, mixed>
     */
    private function buildUserPayload(array $user, array $tenant, ?array $profile, ?array $role): array
    {
        return [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'tenant_id' => (string) $user['tenant_id'],
            'is_active' => (bool) $user['is_active'],
            'profile' => $profile,
            'tenant' => [
                'id' => (string) $tenant['id'],
                'name' => (string) $tenant['name'],
                'slug' => (string) $tenant['slug'],
            ],
            'role' => $role,
        ];
    }

    /**
     * @param array<string, mixed>|null $profile
     * @return array<string, mixed>|null
     */
    private function resolveRole(?array $profile): ?array
    {
        if (! is_array($profile)) {
            return null;
        }

        $roleId = $this->toNullableString($profile['role_id'] ?? null);
        if ($roleId === null) {
            return null;
        }

        $role = $this->roles->find($roleId);
        if (! is_array($role)) {
            return null;
        }

        return [
            'id' => (string) $role['id'],
            'name' => (string) $role['name'],
            'description' => $role['description'] ?? null,
            'is_system' => (bool) ($role['is_system'] ?? false),
        ];
    }

    private function buildResetUrl(string $token, string $email): string
    {
        $frontendUrl = getenv('spa.devServerUrl') ?: 'http://127.0.0.1:5173';
        return rtrim($frontendUrl, '/') . '/reset-password?token=' . urlencode($token) . '&email=' . urlencode($email);
    }

    private function buildResetEmailHtml(string $userName, string $resetUrl): string
    {
        return '<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif; background: #f4f4f5; padding: 40px 0;">
<div style="max-width: 560px; margin: 0 auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,0.08);">
    <div style="background: linear-gradient(135deg, #0d2335, #0f3a50); padding: 32px 40px;">
        <h1 style="color: #fff; margin: 0; font-size: 22px;">iRegen V3</h1>
        <p style="color: rgba(255,255,255,0.7); margin: 4px 0 0; font-size: 13px;">Password Reset Request</p>
    </div>
    <div style="padding: 32px 40px;">
        <p style="color: #374151; font-size: 15px;">Hello <strong>' . htmlspecialchars($userName) . '</strong>,</p>
        <p style="color: #6b7280; font-size: 14px; line-height: 1.6;">We received a request to reset your password. Click the button below to set a new password. This link will expire in <strong>1 hour</strong>.</p>
        <div style="text-align: center; margin: 28px 0;">
            <a href="' . htmlspecialchars($resetUrl) . '" style="display: inline-block; background: #2563eb; color: #fff; text-decoration: none; padding: 12px 32px; border-radius: 8px; font-size: 14px; font-weight: 600;">Reset Password</a>
        </div>
        <p style="color: #9ca3af; font-size: 12px; line-height: 1.5;">If you didn\'t request this, you can safely ignore this email. Your password will not be changed.</p>
        <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 24px 0;">
        <p style="color: #9ca3af; font-size: 11px;">This is an automated message from iRegen V3.</p>
    </div>
</div>
</body>
</html>';
    }
}
