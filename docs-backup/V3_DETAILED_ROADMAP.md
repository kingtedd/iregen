# V3 Development Roadmap & Milestones

## 📅 Project Schedule (45 Weeks)

### Overview Timeline

```
    WEEK  1-4: Phase 1 - Foundation
              Infrastructure, Auth, Multi-tenancy
    
    WEEK  5-7: Phase 2 - Menu & Module System
              Dynamic menus, module registration
    
    WEEK  8-12: Phase 3 - Data Management
               DB & API credential management
    
    WEEK 13-18: Phase 4 - Data Transformation & Analysis
               API manipulation, data filtering, table builder
    
    WEEK 19-25: Phase 5 - Report Generation
               PDF engine, templates, report builder
    
    WEEK 26-30: Phase 6 - Notification & Scheduling
               Email templates, cron jobs
    
    WEEK 31-35: Phase 7 - Legacy Integration
               Zabbix, Wazuh, Fortigate, OpenSheet
    
    WEEK 36-42: Phase 8 - Frontend UI & UX
               Dashboard, admin panel, report builder UI
    
    WEEK 43-45: Phase 9 - Testing & Deployment
               QA, documentation, production deployment
```

---

## 🎯 Phase 1: Foundation (Weeks 1-4)

### 1.1 Project Setup & Infrastructure

**Goals**
- Initialize Laravel project dengan best practices
- Setup database infrastructure
- Configure Docker development environment
- Establish CI/CD pipeline

**Deliverables**
- [ ] Laravel 10 project scaffold
- [ ] Docker Compose dengan services (App, DB, Redis, Mailhog)
- [ ] Database connection configured
- [ ] GitHub Actions workflow untuk CI
- [ ] README dengan setup instructions

**User Stories**
```
AS a developer
I WANT TO initialize the project with Docker
SO THAT I can develop locally without system-wide dependencies
```

**Tasks**
1. Create Laravel project: `laravel new zabbix-pdf-report-v3`
2. Create `docker-compose.yml` with:
   - PHP 8.2 + Laravel
   - PostgreSQL 14
   - Redis 7
   - Mailhog (for testing emails)
   - Nginx reverse proxy
3. Setup `.env.example` dengan sensible defaults
4. Create GitHub Actions workflow:
   - Run tests on every push
   - Build & publish Docker image
5. Document in README

**Acceptance Criteria**
- [ ] Developer can run `docker-compose up` dan aplikasi berjalan
- [ ] Database auto-migrates on start
- [ ] Tests run dengan `docker-compose exec app php artisan test`

**Owner**: Backend Lead  
**Effort**: 4 days

---

### 1.2 Database Schema Design

**Goals**
- Design comprehensive database schema untuk semua fitur
- Implement multi-tenancy model
- Setup migrations & seeders

**Key Tables**

```
tenants
├─ id (UUID)
├─ name
├─ slug
├─ domain (for subdomain routing)
├─ is_active
└─ created_at

users
├─ id (UUID)
├─ tenant_id (foreign key)
├─ email (unique per tenant)
├─ password_hash
├─ email_verified_at
├─ is_active
└─ timestamps

roles
├─ id (UUID)
├─ tenant_id
├─ name
├─ description
└─ is_system (untuk built-in roles)

permissions
├─ id (UUID)
├─ name
├─ description
└─ resource (untuk grouping)

role_has_permissions
├─ role_id
├─ permission_id
└─ (junction table)

user_profiles
├─ id
├─ user_id
├─ full_name
├─ phone
├─ department
└─ avatar_url

menu_items
├─ id (UUID)
├─ tenant_id
├─ parent_id (nullable, untuk hierarchical menus)
├─ name
├─ route/url
├─ icon
├─ order
├─ is_visible
└─ required_permission_id

modules
├─ id (UUID)
├─ tenant_id
├─ name
├─ slug
├─ description
├─ is_enabled
├─ version
└─ config (JSON)

data_sources (untuk store API credentials)
├─ id (UUID)
├─ tenant_id
├─ name
├─ type (enum: 'api', 'database')
├─ config (JSON - encrypted)
├─ is_active
└─ last_tested_at

api_definitions
├─ id (UUID)
├─ tenant_id
├─ data_source_id
├─ endpoint
├─ method (GET, POST, etc)
├─ parameters (JSON schema)
├─ headers (JSON)
├─ is_active
└─ created_by_user_id

data_manipulations
├─ id (UUID)
├─ tenant_id
├─ name
├─ description
├─ api_definition_id
├─ transformation_rules (JSON)
├─ created_by_user_id
└─ timestamps

data_analyses
├─ id (UUID)
├─ tenant_id
├─ name
├─ description
├─ source_type (enum: 'database', 'api', 'manipulation', 'analysis')
├─ source_id
├─ filters (JSON with =, >, <, etc)
├─ aggregations (JSON)
├─ created_by_user_id
└─ timestamps

table_views
├─ id (UUID)
├─ tenant_id
├─ name
├─ source_type (enum: 'database', 'api', 'manipulation', 'analysis')
├─ source_id
├─ columns (JSON - column config)
├─ styling (JSON - table styles)
├─ created_by_user_id
└─ timestamps

report_templates
├─ id (UUID)
├─ tenant_id
├─ name
├─ description
├─ cover_page (JSON - template config)
├─ header_template (JSON)
├─ footer_template (JSON)
├─ content_blocks (JSON array)
├─ table_of_contents (boolean)
├─ created_by_user_id
└─ timestamps

notification_templates
├─ id (UUID)
├─ tenant_id
├─ name
├─ subject
├─ body_html
├─ recipients (JSON)
├─ cc_recipients (JSON, nullable)
├─ is_active
├─ created_by_user_id
└─ timestamps

scheduled_jobs
├─ id (UUID)
├─ tenant_id
├─ name
├─ type (enum: 'report_generation', 'notification')
├─ cron_expression
├─ config (JSON)
├─ is_active
├─ last_run_at
├─ next_run_at
└─ created_by_user_id

subscriptions
├─ id (UUID)
├─ tenant_id
├─ name
├─ plan (enum: 'basic', 'pro', 'enterprise')
├─ status
├─ started_at
├─ expires_at
└─ config (JSON - feature flags)
```

**Deliverables**
- [ ] Larvel migrations untuk semua tables
- [ ] Model classes dengan relationships
- [ ] Database seeder dengan sample data
- [ ] ERD documentation

**Acceptance Criteria**
- [ ] `php artisan migrate` berjalan tanpa error
- [ ] Semua foreign keys & constraints bekerja
- [ ] Sample data dapat di-seed dengan `php artisan db:seed`

**Owner**: Database Lead  
**Effort**: 5 days

---

### 1.3 Authentication & JWT

**Goals**
- Implement JWT-based authentication
- Setup user login/logout endpoints
- Implement middleware untuk protecting routes

**Deliverables**
- [ ] User registration endpoint
- [ ] User login endpoint dengan JWT token
- [ ] Token refresh endpoint
- [ ] User logout endpoint
- [ ] Auth middleware untuk checking JWT
- [ ] Tests untuk semua endpoints

**API Endpoints**
```
POST /api/v1/auth/register
  Body: { email, password, name, tenant_id }
  Response: { token, user }

POST /api/v1/auth/login
  Body: { email, password }
  Response: { token, user, refresh_token }

POST /api/v1/auth/refresh
  Body: { refresh_token }
  Response: { token }

POST /api/v1/auth/logout
  Headers: { Authorization: Bearer <token> }
  Response: { message: "Logged out" }

GET /api/v1/me
  Headers: { Authorization: Bearer <token> }
  Response: { user }
```

**Acceptance Criteria**
- [ ] User dapat login & mendapatkan JWT token
- [ ] Token dapat di-refresh
- [ ] Protected endpoints reject request tanpa token
- [ ] Token expiry berfungsi dengan baik

**Owner**: Backend Lead  
**Effort**: 3 days

---

### 1.4 Multi-Tenancy Middleware

**Goals**
- Implement tenant isolation di database queries
- Setup middleware untuk resolving tenant context
- Implement scoped model queries

**Deliverables**
- [ ] TenantMiddleware untuk parsing tenant dari request
- [ ] Global query scoping untuk tenant_id
- [ ] Tenant context service
- [ ] Tests untuk tenant isolation

**Implementation Details**
```php
// Middleware resolves tenant dari:
// 1. Subdomain (tenant1.app.com)
// 2. Header (X-Tenant-ID)
// 3. URL path (/api/v1/tenant/{id}/...)

// Global scope pada models:
protected static function booted()
{
    static::addGlobalScope(new TenantScope);
}
```

**Acceptance Criteria**
- [ ] Tenant 1's data tidak bisa diakses oleh Tenant 2
- [ ] Queries otomatis ter-scoped ke current tenant
- [ ] Tenant dapat di-set via multiple methods

**Owner**: Backend Lead  
**Effort**: 3 days

---

### 1.5 User Management

**Goals**
- Implement CRUD untuk user per-tenant
- Implement role & permission system

**API Endpoints**
```
POST /api/v1/users
  Body: { email, name, role_id, is_active }

GET /api/v1/users
  Query: { page, per_page, search }

GET /api/v1/users/{id}

PUT /api/v1/users/{id}
  Body: { email, name, role_id, is_active }

DELETE /api/v1/users/{id}

POST /api/v1/users/{id}/change-password
  Body: { current_password, new_password }
```

**Deliverables**
- [ ] User CRUD endpoints
- [ ] Role assignment
- [ ] Permission checking
- [ ] Tests

**Acceptance Criteria**
- [ ] Tenant admin dapat create/read/update/delete users
- [ ] Users per-tenant ter-isolasi
- [ ] Roles dapat di-assign

**Owner**: Backend Lead  
**Effort**: 4 days

---

### 1.6 Profile Management

**Goals**
- Implement user profile CRUD
- Allow users to update their own profile

**API Endpoints**
```
GET /api/v1/me/profile
PUT /api/v1/me/profile
  Body: { full_name, phone, department, avatar_url }
```

**Deliverables**
- [ ] Profile endpoints
- [ ] Profile model & migration
- [ ] Tests

**Acceptance Criteria**
- [ ] User dapat view & edit profil mereka
- [ ] Avatar upload support

**Owner**: Backend Lead  
**Effort**: 2 days

---

## 📋 Phase 1 Summary

| Milestone | Duration | Owner | Status |
|-----------|----------|-------|--------|
| 1.1 Project Setup | 4 days | Backend Lead | 📋 Planned |
| 1.2 Database Schema | 5 days | DB Lead | 📋 Planned |
| 1.3 Authentication | 3 days | Backend Lead | 📋 Planned |
| 1.4 Multi-tenancy | 3 days | Backend Lead | 📋 Planned |
| 1.5 User Management | 4 days | Backend Lead | 📋 Planned |
| 1.6 Profile Management | 2 days | Backend Lead | 📋 Planned |
| **Total Phase 1** | **21 days (~4 weeks)** | **2 Backend** | |

---

## 🔄 Phase 2: Menu & Module System (Weeks 5-7)

### 2.1 Dynamic Menu Builder

**Goals**
- Create dynamic menu system
- Implement role-based visibility
- API untuk menu management

**API Endpoints**
```
GET /api/v1/menus
  Query: { include_hidden: false }

POST /api/v1/menus
  Body: { name, route, icon, parent_id, required_permission_id }

PUT /api/v1/menus/{id}

DELETE /api/v1/menus/{id}

GET /api/v1/menus/tree
  Returns: hierarchical menu tree dengan role-based filtering
```

**Deliverables**
- [ ] Menu model & migrations
- [ ] CRUD endpoints
- [ ] Menu tree building logic
- [ ] Role-based filtering
- [ ] Tests

**Acceptance Criteria**
- [ ] Menu items ter-organize secara hierarchical
- [ ] Role-based visibility works
- [ ] Menu caching untuk performance

**Owner**: Backend Lead  
**Effort**: 3 days

---

### 2.2 Module Registration System

**Goals**
- Implement module discovery & registration
- Module lifecycle management (enable/disable)
- Module configuration

**Deliverables**
- [ ] Module model & migrations
- [ ] Module service untuk discovery
- [ ] CRUD endpoints
- [ ] Module enable/disable logic
- [ ] Tests

**Implementation Details**
```
Modules directory structure:
modules/
├─ ReportGeneration/
│  ├─ Module.php
│  ├─ ServiceProvider.php
│  ├─ routes.php
│  └─ config.php
├─ DataManipulation/
└─ Notification/
```

**Acceptance Criteria**
- [ ] Modules dapat di-enable/disable
- [ ] Module dependencies resolved
- [ ] Module configuration saved & loaded

**Owner**: Backend Lead  
**Effort**: 4 days

---

## 📋 Phase 2 Summary

| Milestone | Duration | Owner | Status |
|-----------|----------|-------|--------|
| 2.1 Menu Builder | 3 days | Backend Lead | 📋 Planned |
| 2.2 Module System | 4 days | Backend Lead | 📋 Planned |
| **Total Phase 2** | **7 days (~1 week)** | **1 Backend** | |

---

## 💾 Phase 3: Data Management (Weeks 8-12)

### 3.1 Database Management Module

**Goals**
- Allow users to connect & query databases
- Safe credential management
- Query builder interface

**API Endpoints**
```
POST /api/v1/data-sources
  Body: { name, type: 'database', config: {...} }

GET /api/v1/data-sources
GET /api/v1/data-sources/{id}

POST /api/v1/data-sources/{id}/test
  Response: { connected: true/false, message }

POST /api/v1/data-sources/{id}/query
  Body: { sql: "SELECT * FROM users" }
  Response: { rows: [...], columns: [...] }
```

**Deliverables**
- [ ] Data source model & migrations
- [ ] Database connection manager
- [ ] Query executor dengan safety checks
- [ ] Credential encryption
- [ ] Tests

**Security Considerations**
- [ ] Encrypt credentials dengan Laravel encryption
- [ ] Validate SQL queries (basic injection prevention)
- [ ] Audit query execution

**Acceptance Criteria**
- [ ] User dapat connect ke database
- [ ] Query results returned securely
- [ ] Credentials encrypted at rest

**Owner**: Backend Lead  
**Effort**: 5 days

---

### 3.2 API Management Module

**Goals**
- Manage API credentials & endpoints
- Support multiple auth methods
- Test API calls

**API Endpoints**
```
POST /api/v1/api-definitions
  Body: { 
    name, 
    data_source_id (or create new),
    endpoint,
    method,
    parameters: {...},
    auth: { type: 'bearer', 'api_key', 'basic' },
    headers: {...}
  }

GET /api/v1/api-definitions
GET /api/v1/api-definitions/{id}

POST /api/v1/api-definitions/{id}/test
  Body: { parameters: {...} }
  Response: { status_code, response_body, execution_time }

POST /api/v1/api-definitions/{id}/execute
  Body: { parameters: {...} }
  Response: { data, error }
```

**Deliverables**
- [ ] API definition model
- [ ] API client wrapper (secure HTTP requests)
- [ ] Parameter validation
- [ ] Response parsing
- [ ] Tests

**Supported Auth Methods**
- [ ] Bearer token
- [ ] API Key (Header or Query param)
- [ ] Basic Auth
- [ ] OAuth 2.0 (future)

**Acceptance Criteria**
- [ ] API call dapat di-test sebelum dipakai
- [ ] Response data dapat di-preview
- [ ] Auth methods bekerja

**Owner**: Backend Lead  
**Effort**: 5 days

---

## 📋 Phase 3 Summary

| Milestone | Duration | Owner | Status |
|-----------|----------|-------|--------|
| 3.1 Database Mgmt | 5 days | Backend Lead | 📋 Planned |
| 3.2 API Mgmt | 5 days | Backend Lead | 📋 Planned |
| **Total Phase 3** | **10 days (~2 weeks)** | **1 Backend** | |

---

## 🔄 Phases 4-9: Detailed Breakdown

[Phases 4-9 detailed milestones akan ditambahkan di documento terpisah]

---

## 📊 Resource Allocation

### Team Structure
```
Backend (50%)              Frontend (30%)         DevOps (20%)
├─ Backend Lead           ├─ Vue.js Lead         ├─ Infra Engineer
├─ API Developer          ├─ UI/UX Developer     └─ QA Engineer
└─ Database Developer     └─ Component Library
```

### Capacity Planning
- **Each developer**: 40 hours/week
- **Buffer**: 10% untuk meetings & administration
- **Sprint length**: 1 week (5 days)
- **Sprints total**: 9 sprints (45 weeks)

---

## ✅ Progress Tracking

### How to Track Progress

1. **Weekly Sprint Reviews**
   - Monday: Sprint planning
   - Friday: Sprint review & retrospective

2. **Daily Standup** (15 mins)
   - What was done yesterday
   - What will be done today
   - Blockers

3. **Milestone Completion**
   - All acceptance criteria met
   - Code reviewed & tested
   - Documented

4. **Burndown Chart**
   - Track story points completion
   - Identify delays early

---

## 📞 Getting Started

1. Create project repository
2. Setup team in project management tool
3. Schedule Phase 1 kickoff meeting
4. Begin infrastructure setup

---

**Document Owner**: Project Manager  
**Created**: 12 Mei 2026  
**Next Update**: After Phase 1 completion
