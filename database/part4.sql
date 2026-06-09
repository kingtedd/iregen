CREATE TABLE opensheet_sync_runs (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  started_at datetime NOT NULL,
  finished_at datetime DEFAULT NULL,
  base_url varchar(255) NOT NULL,
  requested_sheets_json longtext,
  success_count int unsigned NOT NULL DEFAULT 0,
  failure_count int unsigned NOT NULL DEFAULT 0,
  notes text,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY osr_started_idx (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE opensheet_sheet_registry (
  sheet_name varchar(128) NOT NULL,
  table_name varchar(128) NOT NULL,
  last_synced_at datetime DEFAULT NULL,
  last_row_count int unsigned NOT NULL DEFAULT 0,
  last_http_code int NOT NULL DEFAULT 0,
  last_error text,
  header_signature char(64) DEFAULT NULL,
  source_url varchar(255) DEFAULT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (sheet_name),
  KEY osreg_table_idx (table_name),
  KEY osreg_synced_idx (last_synced_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE opensheet_sheet_columns (
  sheet_name varchar(128) NOT NULL,
  ordinal_position int unsigned NOT NULL,
  source_column_name varchar(255) NOT NULL,
  sql_column_name varchar(128) NOT NULL,
  is_date_column tinyint(1) NOT NULL DEFAULT 0,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (sheet_name, ordinal_position),
  UNIQUE KEY uniq_sheet_source_col (sheet_name, source_column_name),
  UNIQUE KEY uniq_sheet_sql_col (sheet_name, sql_column_name),
  CONSTRAINT osc_sheet_fk FOREIGN KEY (sheet_name) REFERENCES opensheet_sheet_registry (sheet_name) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE opensheet_sheet_syncs (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  sync_run_id bigint unsigned NOT NULL,
  sheet_name varchar(128) NOT NULL,
  table_name varchar(128) NOT NULL,
  http_code int NOT NULL DEFAULT 0,
  status enum('success','error') NOT NULL,
  row_count int unsigned NOT NULL DEFAULT 0,
  error_message text,
  synced_at datetime NOT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY oss_run_sheet_idx (sync_run_id, sheet_name),
  CONSTRAINT oss_run_fk FOREIGN KEY (sync_run_id) REFERENCES opensheet_sync_runs (id) ON DELETE CASCADE,
  CONSTRAINT oss_sheet_fk FOREIGN KEY (sheet_name) REFERENCES opensheet_sheet_registry (sheet_name) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE flow_runs (
  id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  user_id bigint unsigned DEFAULT NULL,
  flow_key varchar(120) NOT NULL,
  status varchar(30) NOT NULL DEFAULT 'queued',
  input_payload json DEFAULT NULL,
  summary_payload json DEFAULT NULL,
  error_message text,
  started_at timestamp NULL DEFAULT NULL,
  finished_at timestamp NULL DEFAULT NULL,
  expires_at timestamp NULL DEFAULT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY fr_user_idx (user_id),
  KEY fr_flow_key_idx (flow_key),
  KEY fr_status_idx (status),
  KEY fr_expires_idx (expires_at),
  KEY fr_tenant_key_status_idx (tenant_id, flow_key, status),
  CONSTRAINT fr_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE flow_run_snapshots (
  id char(36) NOT NULL,
  run_id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  snapshot_key varchar(120) NOT NULL,
  item_ref varchar(191) DEFAULT NULL,
  payload longtext NOT NULL,
  row_count int unsigned NOT NULL DEFAULT 0,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY frs_run_idx (run_id),
  KEY frs_tenant_idx (tenant_id),
  KEY frs_snap_key_idx (snapshot_key),
  KEY frs_item_ref_idx (item_ref),
  KEY frs_run_snap_idx (run_id, snapshot_key),
  KEY frs_run_snap_item_idx (run_id, snapshot_key, item_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE flow_templates (
  id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  name varchar(255) NOT NULL,
  flow_key varchar(120) NOT NULL,
  template_payload json NOT NULL,
  created_by bigint unsigned DEFAULT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY ft_flow_key_idx (flow_key),
  KEY ft_tenant_name_idx (tenant_id, name),
  KEY ft_tenant_key_idx (tenant_id, flow_key),
  CONSTRAINT ft_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE data_source_variables (
  id char(36) NOT NULL,
  data_source_id char(36) NOT NULL,
  name varchar(255) NOT NULL,
  sql_query text NOT NULL,
  last_result json DEFAULT NULL,
  last_executed_at timestamp NULL DEFAULT NULL,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY dsv_ds_name_unique (data_source_id, name),
  KEY dsv_ds_idx (data_source_id),
  CONSTRAINT dsv_ds_fk FOREIGN KEY (data_source_id) REFERENCES data_sources (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE scheduled_jobs (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  tenant_id char(36) NOT NULL,
  name varchar(255) NOT NULL,
  type varchar(255) NOT NULL,
  cron_expression varchar(255) NOT NULL,
  config json NOT NULL,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  last_run_at datetime DEFAULT NULL,
  next_run_at datetime DEFAULT NULL,
  last_status varchar(255) DEFAULT NULL,
  last_error text,
  created_by_user_id bigint unsigned NOT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY sj_tenant_active_idx (tenant_id, is_active),
  KEY sj_next_run_idx (next_run_at),
  CONSTRAINT sj_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT sj_user_fk FOREIGN KEY (created_by_user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notification_templates (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  tenant_id char(36) NOT NULL,
  name varchar(255) NOT NULL,
  subject varchar(255) NOT NULL,
  body_html text NOT NULL,
  recipients json DEFAULT NULL,
  cc_recipients json DEFAULT NULL,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  created_by_user_id bigint unsigned NOT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY nt_tenant_active_idx (tenant_id, is_active),
  CONSTRAINT nt_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT nt_user_fk FOREIGN KEY (created_by_user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE global_variables (
  id char(36) NOT NULL,
  tenant_id char(36) NOT NULL,
  name varchar(255) NOT NULL,
  type varchar(255) NOT NULL DEFAULT 'string',
  value text NOT NULL,
  description text,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY gv_tenant_name_unique (tenant_id, name),
  KEY gv_tenant_idx (tenant_id),
  CONSTRAINT gv_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
