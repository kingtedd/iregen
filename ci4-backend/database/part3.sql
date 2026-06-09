DROP TABLE IF EXISTS menu_items;
DROP TABLE IF EXISTS modules;
DROP TABLE IF EXISTS data_sources;
DROP TABLE IF EXISTS api_definitions;
DROP TABLE IF EXISTS data_manipulations;
DROP TABLE IF EXISTS data_analyses;
DROP TABLE IF EXISTS table_views;
DROP TABLE IF EXISTS report_templates;
DROP TABLE IF EXISTS report_jobs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS opensheet_sheet_syncs;
DROP TABLE IF EXISTS opensheet_sheet_columns;
DROP TABLE IF EXISTS opensheet_sheet_registry;
DROP TABLE IF EXISTS opensheet_sync_runs;
DROP TABLE IF EXISTS flow_run_snapshots;
DROP TABLE IF EXISTS flow_runs;
DROP TABLE IF EXISTS flow_templates;
DROP TABLE IF EXISTS data_source_variables;
DROP TABLE IF EXISTS scheduled_jobs;
DROP TABLE IF EXISTS notification_templates;
DROP TABLE IF EXISTS global_variables;

CREATE TABLE menu_items (
  id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  parent_id char(36) DEFAULT NULL,
  permission_id char(36) DEFAULT NULL,
  name varchar(255) NOT NULL,
  route varchar(255) DEFAULT NULL,
  url varchar(255) DEFAULT NULL,
  icon varchar(255) DEFAULT NULL,
  `order` int NOT NULL DEFAULT 0,
  is_visible tinyint(1) NOT NULL DEFAULT 1,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY mi_tenant_idx (tenant_id),
  CONSTRAINT mi_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT mi_parent_fk FOREIGN KEY (parent_id) REFERENCES menu_items (id) ON DELETE CASCADE,
  CONSTRAINT mi_perm_fk FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE modules (
  id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  name varchar(255) NOT NULL,
  slug varchar(255) NOT NULL,
  description text,
  version varchar(255) NOT NULL DEFAULT '1.0.0',
  is_active tinyint(1) NOT NULL DEFAULT 1,
  config json DEFAULT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY modules_name_unique (name),
  UNIQUE KEY modules_slug_unique (slug),
  KEY modules_tenant_idx (tenant_id),
  CONSTRAINT modules_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE data_sources (
  id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  name varchar(255) NOT NULL,
  type enum('database','api') NOT NULL,
  config text NOT NULL,
  sql_query text,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  last_tested_at timestamp NULL DEFAULT NULL,
  last_test_ok tinyint(1) DEFAULT NULL,
  last_test_message varchar(255) DEFAULT NULL,
  created_by bigint unsigned DEFAULT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY ds_tenant_name_unique (tenant_id, name),
  KEY ds_tenant_idx (tenant_id),
  CONSTRAINT ds_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE api_definitions (
  id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  data_source_id char(36) DEFAULT NULL,
  name varchar(255) NOT NULL,
  endpoint varchar(255) NOT NULL,
  request_template json DEFAULT NULL,
  variables json DEFAULT NULL,
  description text,
  method enum('GET','POST','PUT','PATCH','DELETE') NOT NULL DEFAULT 'GET',
  parameters json DEFAULT NULL,
  headers json DEFAULT NULL,
  auth_type enum('none','bearer','api_key','basic') NOT NULL DEFAULT 'none',
  auth_config text,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  created_by bigint unsigned DEFAULT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY ad_tenant_idx (tenant_id),
  KEY ad_ds_idx (data_source_id),
  CONSTRAINT ad_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT ad_ds_fk FOREIGN KEY (data_source_id) REFERENCES data_sources (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE data_manipulations (
  id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  name varchar(255) NOT NULL,
  description text,
  api_definition_id char(36) DEFAULT NULL,
  transformation_rules json DEFAULT NULL,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  created_by bigint unsigned DEFAULT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  CONSTRAINT dm_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT dm_api_fk FOREIGN KEY (api_definition_id) REFERENCES api_definitions (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE data_analyses (
  id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  name varchar(255) NOT NULL,
  description text,
  source_type enum('database','api','manipulation','analysis') NOT NULL,
  source_id char(36) NOT NULL,
  filters json DEFAULT NULL,
  aggregations json DEFAULT NULL,
  group_by json DEFAULT NULL,
  order_by json DEFAULT NULL,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  created_by bigint unsigned DEFAULT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  CONSTRAINT da_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE table_views (
  id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  name varchar(255) NOT NULL,
  description text,
  source_type enum('database','api','manipulation','analysis') NOT NULL,
  source_id char(36) NOT NULL,
  columns json DEFAULT NULL,
  styling json DEFAULT NULL,
  default_filters json DEFAULT NULL,
  created_by bigint unsigned DEFAULT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  CONSTRAINT tv_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE report_templates (
  id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  name varchar(255) NOT NULL,
  description text,
  page_size varchar(255) DEFAULT 'A4',
  orientation varchar(255) DEFAULT 'portrait',
  cover_page json DEFAULT NULL,
  header_config json DEFAULT NULL,
  footer_config json DEFAULT NULL,
  content_blocks json DEFAULT NULL,
  include_toc tinyint(1) NOT NULL DEFAULT 0,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  created_by bigint unsigned DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  CONSTRAINT rt_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE report_jobs (
  id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  report_template_id char(36) DEFAULT NULL,
  name varchar(255) NOT NULL,
  status enum('pending','processing','completed','failed') NOT NULL DEFAULT 'pending',
  file_path varchar(255) DEFAULT NULL,
  error_message text,
  parameters json DEFAULT NULL,
  created_by bigint unsigned DEFAULT NULL,
  started_at timestamp NULL DEFAULT NULL,
  completed_at timestamp NULL DEFAULT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  CONSTRAINT rj_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT rj_template_fk FOREIGN KEY (report_template_id) REFERENCES report_templates (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
  id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  user_id bigint unsigned NOT NULL,
  type enum('email','in_app','both') NOT NULL DEFAULT 'in_app',
  title varchar(255) NOT NULL,
  message text NOT NULL,
  data json DEFAULT NULL,
  sent_at timestamp NULL DEFAULT NULL,
  read_at timestamp NULL DEFAULT NULL,
  error_message varchar(255) DEFAULT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY notif_tenant_idx (tenant_id),
  KEY notif_user_idx (user_id),
  CONSTRAINT notif_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT notif_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
