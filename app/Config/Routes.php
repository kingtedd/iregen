<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'SpaController::index');

// Health check (no auth, no version prefix)
$routes->get('api/health', static function () {
	$db = \Config\Database::connect();
	try {
		$db->query('SELECT 1');
		return service('response')->setJSON([
			'status'  => 'ok',
			'db'      => 'connected',
			'message' => 'iRegen API & database are running',
		]);
	} catch (\Throwable $e) {
		return service('response')->setStatusCode(503)->setJSON([
			'status'  => 'error',
			'db'      => 'disconnected',
			'message' => $e->getMessage(),
		]);
	}
});

$routes->group('api/v1', static function ($routes) {
	$routes->get('health', static function () {
		$db = \Config\Database::connect();
		try {
			$db->query('SELECT 1');
			return service('response')->setJSON([
				'status'  => 'ok',
				'db'      => 'connected',
				'message' => 'iRegen CI4 API & DB running',
			]);
		} catch (\Throwable $e) {
			return service('response')->setStatusCode(503)->setJSON([
				'status'  => 'error',
				'db'      => 'disconnected',
				'message' => $e->getMessage(),
			]);
		}
	});

	$routes->post('auth/login', 'Api\\AuthController::login');
	$routes->post('auth/register', 'Api\\AuthController::register');
	$routes->post('auth/forgot-password', 'Api\\AuthController::forgotPassword');
	$routes->post('auth/reset-password', 'Api\\AuthController::resetPassword');
	$routes->post('auth/google', 'Api\\AuthController::googleLogin');

	$routes->group('', ['filter' => 'jwtauth'], static function ($routes) {
		$routes->get('auth/me', 'Api\\AuthController::me');
		$routes->post('auth/refresh', 'Api\\AuthController::refresh');
		$routes->post('auth/logout', 'Api\\AuthController::logout');

		$routes->put('me/profile', 'Api\\AuthController::updateProfile');

		$routes->get('dashboard/summary', 'Api\\DashboardController::summary');

		$routes->get('users', 'Api\\UserController::index');
		$routes->post('users', 'Api\\UserController::store');
		$routes->get('users/(:num)', 'Api\\UserController::show/$1');
		$routes->put('users/(:num)', 'Api\\UserController::update/$1');
		$routes->patch('users/(:num)', 'Api\\UserController::update/$1');
		$routes->delete('users/(:num)', 'Api\\UserController::destroy/$1');

		$routes->post('menus/reorder', 'Api\\MenuItemController::reorder');
		$routes->get('menus', 'Api\\MenuItemController::index');
		$routes->post('menus', 'Api\\MenuItemController::store');
		$routes->get('menus/(:segment)', 'Api\\MenuItemController::show/$1');
		$routes->put('menus/(:segment)', 'Api\\MenuItemController::update/$1');
		$routes->patch('menus/(:segment)', 'Api\\MenuItemController::update/$1');
		$routes->delete('menus/(:segment)', 'Api\\MenuItemController::destroy/$1');

		$routes->post('menu-items/reorder', 'Api\\MenuItemController::reorder');
		$routes->get('menu-items', 'Api\\MenuItemController::index');
		$routes->post('menu-items', 'Api\\MenuItemController::store');
		$routes->get('menu-items/(:segment)', 'Api\\MenuItemController::show/$1');
		$routes->put('menu-items/(:segment)', 'Api\\MenuItemController::update/$1');
		$routes->patch('menu-items/(:segment)', 'Api\\MenuItemController::update/$1');
		$routes->delete('menu-items/(:segment)', 'Api\\MenuItemController::destroy/$1');

		$routes->patch('modules/(:segment)/toggle', 'Api\\ModuleController::toggle/$1');
		$routes->get('modules', 'Api\\ModuleController::index');
		$routes->post('modules', 'Api\\ModuleController::store');
		$routes->get('modules/(:segment)', 'Api\\ModuleController::show/$1');
		$routes->put('modules/(:segment)', 'Api\\ModuleController::update/$1');
		$routes->patch('modules/(:segment)', 'Api\\ModuleController::update/$1');
		$routes->delete('modules/(:segment)', 'Api\\ModuleController::destroy/$1');

		$routes->get('roles', 'Api\\RoleController::index');
		$routes->post('roles', 'Api\\RoleController::store');
		$routes->get('roles/(:segment)', 'Api\\RoleController::show/$1');
		$routes->put('roles/(:segment)', 'Api\\RoleController::update/$1');
		$routes->patch('roles/(:segment)', 'Api\\RoleController::update/$1');
		$routes->delete('roles/(:segment)', 'Api\\RoleController::destroy/$1');

		$routes->get('permissions', 'Api\\PermissionController::index');
		$routes->get('permissions/(:segment)', 'Api\\PermissionController::show/$1');

		$routes->get('tenants', 'Api\\TenantController::index');
		$routes->post('tenants', 'Api\\TenantController::store');
		$routes->get('tenants/(:segment)', 'Api\\TenantController::show/$1');
		$routes->put('tenants/(:segment)', 'Api\\TenantController::update/$1');
		$routes->patch('tenants/(:segment)', 'Api\\TenantController::update/$1');
		$routes->delete('tenants/(:segment)', 'Api\\TenantController::destroy/$1');

		$routes->post('data-sources/(:segment)/test', 'Api\\DataSourceController::test/$1');
		$routes->post('data-sources/(:segment)/query', 'Api\\DataSourceController::query/$1');
		$routes->get('data-sources/(:segment)/variables', 'Api\\DataSourceController::variablesIndex/$1');
		$routes->post('data-sources/(:segment)/variables', 'Api\\DataSourceController::variablesStore/$1');
		$routes->put('data-sources/(:segment)/variables/(:segment)', 'Api\\DataSourceController::variablesUpdate/$1/$2');
		$routes->patch('data-sources/(:segment)/variables/(:segment)', 'Api\\DataSourceController::variablesUpdate/$1/$2');
		$routes->delete('data-sources/(:segment)/variables/(:segment)', 'Api\\DataSourceController::variablesDestroy/$1/$2');
		$routes->post('data-sources/(:segment)/variables/(:segment)/execute', 'Api\\DataSourceController::variablesExecute/$1/$2');
		$routes->get('data-sources', 'Api\\DataSourceController::index');
		$routes->post('data-sources', 'Api\\DataSourceController::store');
		$routes->get('data-sources/(:segment)', 'Api\\DataSourceController::show/$1');
		$routes->put('data-sources/(:segment)', 'Api\\DataSourceController::update/$1');
		$routes->patch('data-sources/(:segment)', 'Api\\DataSourceController::update/$1');
		$routes->delete('data-sources/(:segment)', 'Api\\DataSourceController::destroy/$1');

		$routes->get('global-variables', 'Api\\GlobalVariableController::index');
		$routes->post('global-variables', 'Api\\GlobalVariableController::store');
		$routes->get('global-variables/(:segment)', 'Api\\GlobalVariableController::show/$1');
		$routes->put('global-variables/(:segment)', 'Api\\GlobalVariableController::update/$1');
		$routes->patch('global-variables/(:segment)', 'Api\\GlobalVariableController::update/$1');
		$routes->delete('global-variables/(:segment)', 'Api\\GlobalVariableController::destroy/$1');

		$routes->post('api-definitions/(:segment)/test', 'Api\\ApiDefinitionController::test/$1');
		$routes->post('api-definitions/(:segment)/execute', 'Api\\ApiDefinitionController::execute/$1');
		$routes->post('api-definitions/(:segment)/detect-variables', 'Api\\ApiDefinitionController::detectVariables/$1');
		$routes->post('api-definitions/(:segment)/test-request', 'Api\\ApiDefinitionController::testRequest/$1');
		$routes->get('api-definitions', 'Api\\ApiDefinitionController::index');
		$routes->post('api-definitions', 'Api\\ApiDefinitionController::store');
		$routes->get('api-definitions/(:segment)', 'Api\\ApiDefinitionController::show/$1');
		$routes->put('api-definitions/(:segment)', 'Api\\ApiDefinitionController::update/$1');
		$routes->patch('api-definitions/(:segment)', 'Api\\ApiDefinitionController::update/$1');
		$routes->delete('api-definitions/(:segment)', 'Api\\ApiDefinitionController::destroy/$1');

		$routes->post('data-manipulations/(:segment)/preview', 'Api\\DataManipulationController::preview/$1');
		$routes->get('data-manipulations', 'Api\\DataManipulationController::index');
		$routes->post('data-manipulations', 'Api\\DataManipulationController::store');
		$routes->get('data-manipulations/(:segment)', 'Api\\DataManipulationController::show/$1');
		$routes->put('data-manipulations/(:segment)', 'Api\\DataManipulationController::update/$1');
		$routes->patch('data-manipulations/(:segment)', 'Api\\DataManipulationController::update/$1');
		$routes->delete('data-manipulations/(:segment)', 'Api\\DataManipulationController::destroy/$1');

		$routes->post('data-analyses/(:segment)/run', 'Api\\DataAnalysisController::run/$1');
		$routes->get('data-analyses', 'Api\\DataAnalysisController::index');
		$routes->post('data-analyses', 'Api\\DataAnalysisController::store');
		$routes->get('data-analyses/(:segment)', 'Api\\DataAnalysisController::show/$1');
		$routes->put('data-analyses/(:segment)', 'Api\\DataAnalysisController::update/$1');
		$routes->patch('data-analyses/(:segment)', 'Api\\DataAnalysisController::update/$1');
		$routes->delete('data-analyses/(:segment)', 'Api\\DataAnalysisController::destroy/$1');

		$routes->post('table-views/(:segment)/data', 'Api\\TableViewController::data/$1');
		$routes->get('table-views', 'Api\\TableViewController::index');
		$routes->post('table-views', 'Api\\TableViewController::store');
		$routes->get('table-views/(:segment)', 'Api\\TableViewController::show/$1');
		$routes->put('table-views/(:segment)', 'Api\\TableViewController::update/$1');
		$routes->patch('table-views/(:segment)', 'Api\\TableViewController::update/$1');
		$routes->delete('table-views/(:segment)', 'Api\\TableViewController::destroy/$1');

		$routes->post('report-templates/(:segment)/preview', 'Api\\ReportTemplateController::preview/$1');
		$routes->get('report-templates', 'Api\\ReportTemplateController::index');
		$routes->post('report-templates', 'Api\\ReportTemplateController::store');
		$routes->get('report-templates/(:segment)', 'Api\\ReportTemplateController::show/$1');
		$routes->put('report-templates/(:segment)', 'Api\\ReportTemplateController::update/$1');
		$routes->patch('report-templates/(:segment)', 'Api\\ReportTemplateController::update/$1');
		$routes->delete('report-templates/(:segment)', 'Api\\ReportTemplateController::destroy/$1');

		$routes->get('report-jobs/(:segment)/download', 'Api\\ReportJobController::download/$1');
		$routes->get('report-jobs', 'Api\\ReportJobController::index');
		$routes->post('report-jobs', 'Api\\ReportJobController::store');
		$routes->get('report-jobs/(:segment)', 'Api\\ReportJobController::show/$1');
		$routes->delete('report-jobs/(:segment)', 'Api\\ReportJobController::destroy/$1');

		$routes->post('notifications/mark-all-as-read', 'Api\\NotificationController::markAllAsRead');
		$routes->get('notifications/unread-count', 'Api\\NotificationController::unreadCount');
		$routes->post('notifications/(:segment)/mark-as-read', 'Api\\NotificationController::markAsRead/$1');
		$routes->get('notifications', 'Api\\NotificationController::index');
		$routes->post('notifications', 'Api\\NotificationController::store');
		$routes->get('notifications/(:segment)', 'Api\\NotificationController::show/$1');
		$routes->delete('notifications/(:segment)', 'Api\\NotificationController::destroy/$1');

		$routes->post('flows/orchestrations/run', 'Api\\FlowController::runOrchestration');
		$routes->post('flows/orchestrations/test-step', 'Api\\FlowController::testStep');
		$routes->post('flows/zabbix-host-item-graph/run', 'Api\\FlowController::runZabbixHostItemGraph');
		$routes->get('flows/templates', 'Api\\FlowController::listTemplates');
		$routes->post('flows/templates', 'Api\\FlowController::storeTemplate');
		$routes->get('flows/templates/(:segment)', 'Api\\FlowController::showTemplate/$1');
		$routes->put('flows/templates/(:segment)', 'Api\\FlowController::updateTemplate/$1');
		$routes->patch('flows/templates/(:segment)', 'Api\\FlowController::updateTemplate/$1');
		$routes->delete('flows/templates/(:segment)', 'Api\\FlowController::destroyTemplate/$1');
		$routes->get('flows/runs/(:segment)', 'Api\\FlowController::showRun/$1');
		$routes->get('flows/runs/(:segment)/temp', 'Api\\FlowController::getRunTemp/$1');
		$routes->delete('flows/runs/(:segment)', 'Api\\FlowController::destroyRun/$1');

		// OpenSheet integration
		$routes->get('opensheet/registry', 'Api\\OpensheetController::index');
		$routes->post('opensheet/sync', 'Api\\OpensheetController::sync');
		$routes->get('opensheet/sync-runs', 'Api\\OpensheetController::syncRuns');
		$routes->get('opensheet/sync-runs/(:num)', 'Api\\OpensheetController::showSyncRun/$1');
		$routes->post('opensheet/registry/(:segment)/test', 'Api\\OpensheetController::test/$1');
		$routes->get('opensheet/registry/(:segment)', 'Api\\OpensheetController::show/$1');

		// Legacy integrations (Wazuh, Fortigate, Elasticsearch)
		$routes->get('integrations/status', 'Api\\LegacyIntegrationController::status');
		$routes->post('integrations/wazuh/fetch', 'Api\\LegacyIntegrationController::wazuhFetch');
		$routes->post('integrations/fortigate/fetch', 'Api\\LegacyIntegrationController::fortigateFetch');
		$routes->post('integrations/elasticsearch/query', 'Api\\LegacyIntegrationController::elasticsearchQuery');
		$routes->post('integrations/(:segment)/test', 'Api\\LegacyIntegrationController::test/$1');

		// Scheduled Jobs
		$routes->get('scheduled-jobs', 'Api\\ScheduledJobController::index');
		$routes->post('scheduled-jobs', 'Api\\ScheduledJobController::store');
		$routes->get('scheduled-jobs/(:segment)', 'Api\\ScheduledJobController::show/$1');
		$routes->put('scheduled-jobs/(:segment)', 'Api\\ScheduledJobController::update/$1');
		$routes->patch('scheduled-jobs/(:segment)', 'Api\\ScheduledJobController::update/$1');
		$routes->delete('scheduled-jobs/(:segment)', 'Api\\ScheduledJobController::destroy/$1');
		$routes->patch('scheduled-jobs/(:segment)/toggle', 'Api\\ScheduledJobController::toggle/$1');
		$routes->post('scheduled-jobs/(:segment)/run', 'Api\\ScheduledJobController::runNow/$1');

		// Notification Templates
		$routes->get('notification-templates', 'Api\\NotificationTemplateController::index');
		$routes->post('notification-templates', 'Api\\NotificationTemplateController::store');
		$routes->get('notification-templates/(:segment)', 'Api\\NotificationTemplateController::show/$1');
		$routes->put('notification-templates/(:segment)', 'Api\\NotificationTemplateController::update/$1');
		$routes->patch('notification-templates/(:segment)', 'Api\\NotificationTemplateController::update/$1');
		$routes->delete('notification-templates/(:segment)', 'Api\\NotificationTemplateController::destroy/$1');
		$routes->post('notification-templates/(:segment)/test', 'Api\\NotificationTemplateController::test/$1');

		// VPN Connections (Xray-core)
		$routes->get('vpn-connections/active', 'Api\\VpnConnectionController::active');
		$routes->get('vpn-connections', 'Api\\VpnConnectionController::index');
		$routes->post('vpn-connections', 'Api\\VpnConnectionController::create');
		$routes->get('vpn-connections/(:segment)', 'Api\\VpnConnectionController::show/$1');
		$routes->put('vpn-connections/(:segment)', 'Api\\VpnConnectionController::update/$1');
		$routes->patch('vpn-connections/(:segment)', 'Api\\VpnConnectionController::update/$1');
		$routes->delete('vpn-connections/(:segment)', 'Api\\VpnConnectionController::delete/$1');
		$routes->post('vpn-connections/(:segment)/start', 'Api\\VpnConnectionController::start/$1');
		$routes->post('vpn-connections/(:segment)/stop', 'Api\\VpnConnectionController::stop/$1');
		$routes->get('vpn-connections/(:segment)/status', 'Api\\VpnConnectionController::status/$1');
		$routes->post('vpn-connections/(:segment)/test', 'Api\\VpnConnectionController::test/$1');

		// System Settings (SMTP, etc.)
		$routes->get('settings/smtp', 'Api\\SettingController::smtpIndex');
		$routes->put('settings/smtp', 'Api\\SettingController::smtpUpdate');
		$routes->post('settings/smtp/test', 'Api\\SettingController::smtpTest');
	});
});

$routes->get('login', 'SpaController::index');
$routes->get('(:segment)', 'SpaController::index');
$routes->get('(:segment)/(:any)', 'SpaController::index');
