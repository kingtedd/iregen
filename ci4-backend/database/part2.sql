CREATE TABLE user_profiles (
  id char(36) NOT NULL,
  user_id bigint unsigned NOT NULL,
  full_name varchar(255) DEFAULT NULL,
  phone varchar(255) DEFAULT NULL,
  department varchar(255) DEFAULT NULL,
  avatar_url varchar(255) DEFAULT NULL,
  bio text,
  role_id char(36) DEFAULT NULL,
  created_at timestamp NULL DEFAULT NULL,
  updated_at timestamp NULL DEFAULT NULL,
  deleted_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY user_profiles_user_id_unique (user_id),
  CONSTRAINT up_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT up_role_fk FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  KEY menu_items_tenant_id_index (tenant_id),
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
  KEY modules_tenant_id_index (tenant_id),
  CONSTRAINT modules_tenant_fk FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
