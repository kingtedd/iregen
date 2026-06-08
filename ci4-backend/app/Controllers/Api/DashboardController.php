<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class DashboardController extends ApiBaseController
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    public function summary()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $userId = (int) $context['user']['id'];
        $db = db_connect();

        // Count users
        $usersCount = $db->table('users')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->countAllResults();

        // Count roles
        $rolesCount = $db->table('roles')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->countAllResults();

        // Count data sources
        $dataSourcesCount = $db->table('data_sources')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->countAllResults();

        // Count API definitions
        $apiDefsCount = $db->table('api_definitions')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->countAllResults();

        // Count data manipulations
        $manipulationsCount = $db->table('data_manipulations')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->countAllResults();

        // Count data analyses
        $analysesCount = $db->table('data_analyses')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->countAllResults();

        // Count table views
        $tableViewsCount = $db->table('table_views')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->countAllResults();

        // Count report templates
        $reportTemplatesCount = $db->table('report_templates')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->countAllResults();

        // Count report jobs
        $reportJobsCount = $db->table('report_jobs')
            ->where('tenant_id', $tenantId)
            ->countAllResults();

        // Count notifications (unread)
        $unreadNotifications = $db->table('notifications')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('read_at', null)
            ->countAllResults();

        // Count flow templates
        $flowTemplatesCount = $db->table('flow_templates')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->countAllResults();

        // Count flow runs (last 30 days)
        $flowRunsCount = $db->table('flow_runs')
            ->where('tenant_id', $tenantId)
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-30 days')))
            ->countAllResults();

        // Recent report jobs (last 5)
        $recentJobs = $db->table('report_jobs')
            ->where('tenant_id', $tenantId)
            ->orderBy('created_at', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // Recent notifications (last 5)
        $recentNotifications = $db->table('notifications')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // Data sources by type
        $dataSourcesByType = $db->table('data_sources')
            ->select('type, COUNT(*) as count')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->groupBy('type')
            ->get()
            ->getResultArray();

        // Report jobs by status (last 30 days)
        $reportJobsByStatus = $db->table('report_jobs')
            ->select('status, COUNT(*) as count')
            ->where('tenant_id', $tenantId)
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-30 days')))
            ->groupBy('status')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'counts' => [
                'users' => $usersCount,
                'roles' => $rolesCount,
                'data_sources' => $dataSourcesCount,
                'api_definitions' => $apiDefsCount,
                'data_manipulations' => $manipulationsCount,
                'data_analyses' => $analysesCount,
                'table_views' => $tableViewsCount,
                'report_templates' => $reportTemplatesCount,
                'report_jobs' => $reportJobsCount,
                'flow_templates' => $flowTemplatesCount,
                'flow_runs_30d' => $flowRunsCount,
                'unread_notifications' => $unreadNotifications,
            ],
            'recent_jobs' => $recentJobs,
            'recent_notifications' => $recentNotifications,
            'data_sources_by_type' => $dataSourcesByType,
            'report_jobs_by_status' => $reportJobsByStatus,
        ]);
    }
}
