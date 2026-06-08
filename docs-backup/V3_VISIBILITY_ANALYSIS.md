# Zabbix PDF Report - V3 Development Visibility

**Tanggal**: 12 Mei 2026  
**Status**: Analysis & Planning Phase  
**Version**: 1.0

---

## 🎯 Ringkasan Eksekutif

Aplikasi **Zabbix Dynamic PDF Report** v1/v2 adalah sistem reporting berbasis PHP yang mengintegrasikan multiple data sources (Zabbix, Wazuh, Elasticsearch, Fortigate, OpenSheet) untuk menghasilkan PDF reports otomatis.

**V3** akan mentransformasi aplikasi menjadi platform reporting yang **multi-tenant**, **modular**, dan **API-driven** dengan UI modern, management system yang robust, dan kapabilitas advanced untuk data manipulation & analysis.

### Perbandingan Cepat:

| Aspek | V1/V2 | V3 |
|-------|--------|-----|
| **Tenancy** | Single | Multi-tenant |
| **Architecture** | Monolithic PHP | Modular + API-first |
| **UI** | Legacy HTML forms | Modern dashboard |
| **User Management** | Basic session | Advanced RBAC |
| **Data Management** | Fetch-only | Fetch + Transform + Analyze |
| **Customization** | Manual config | GUI builder |
| **Scalability** | Limited | Enterprise-grade |

---

## 📊 Analisis Aplikasi Saat Ini (V1/V2)

### Arsitektur Saat Ini

```
┌─────────────────────────────────────────────────────────────┐
│                 PRESENTATION LAYER                          │
│  ├─ index.php (Login)                                       │
│  ├─ chooser.php (Report Selection)                          │
│  ├─ createpdf.php (PDF Generation Main)                     │
│  └─ logout.php                                              │
└────────────────┬────────────────────────────────────────────┘
                 │
┌─────────────────┴────────────────────────────────────────────┐
│           BUSINESS LOGIC LAYER                               │
│  ├─ inc/pdf.functions.php (PDF rendering)                  │
│  ├─ inc/createpdf.functions.php (Data preparation)         │
│  ├─ inc/ZabbixAPI.class.php (Zabbix integration)           │
│  └─ inc/class.pdf.php, class.ezpdf.php (PDF libs)         │
└────────────────┬────────────────────────────────────────────┘
                 │
┌─────────────────┴────────────────────────────────────────────┐
│            BRIDGE LAYER (NEW)                                │
│  ├─ build/bridge/config.php (Service registry)              │
│  ├─ build/bridge/runtime.php (Service orchestration)        │
│  ├─ build/bridge/report_context.php (Period resolver)      │
│  └─ build/bridge/sources/ (Vendor queries)                  │
│      ├─ searchpool.php (Zabbix/API queries)                │
│      ├─ searchpool2.php (Elasticsearch/Wazuh queries)      │
│      ├─ selectpool.php (Data selection)                    │
│      └─ iaaspool.php (IaaS pool queries)                   │
└────────────────┬────────────────────────────────────────────┘
                 │
┌─────────────────┴────────────────────────────────────────────┐
│            DATA SOURCES                                       │
│  ├─ Zabbix Server (API + Direct DB)                        │
│  ├─ Elasticsearch (Wazuh logs)                              │
│  ├─ Wazuh Manager (API port 55000)                         │
│  ├─ Fortigate (API)                                         │
│  ├─ OpenSheet (DB)                                         │
│  └─ IaaS Pool (Virtual machine data)                       │
└─────────────────────────────────────────────────────────────┘
```

### Komponen Utama

#### 1. **Authentication & Sessions**
- Login via Zabbix credentials atau hardcoded (`config.inc.php`)
- PHP native sessions
- Basic localhost allowlist

#### 2. **Report Generation**
- Monolithic `createpdf.php` dengan 2600+ lines
- Hard-coded report templates
- PDF library: EZPDF (legacy, custom patched)

#### 3. **Data Integration (Bridge Layer)**
- Modular vendor data fetchers (`build/bridge/sources/`)
- Service registry di `build/bridge/config.php`
- Smart date range handling dengan splitting untuk Elasticsearch
- Fallback mechanisms untuk unreachable endpoints

#### 4. **Data Sources**
- **Zabbix**: Hosts, items, graphs, triggers, trends
- **Wazuh**: SCA summary, authentication events, FIM data
- **Elasticsearch**: Aggregated log events (9 monitored systems)
- **Fortigate**: Firewall logs & policies
- **OpenSheet**: Database mirror (business data)
- **IaaS Pool**: Virtual machine inventory

### Fitur yang Ada

✅ **PDF Generation**
- Multiple report types (host, group, custom)
- Time period selection (hour, day, week, month, year, custom range)
- Graph embedding dari Zabbix
- Trigger data dengan acknowledgements
- Item statistics & trends

✅ **Data Integration**
- Multi-source data aggregation
- Elasticsearch with intelligent date range splitting (30-90 days)
- Wazuh SCA data aggregation
- Fallback data untuk unavailable endpoints

✅ **Advanced Features**
- PNG alpha-channel flattening untuk logo rendering
- Cross-platform temp file handling
- Automatic graph filtering
- Multi-host selection
- Custom date ranges

### Teknologi Stack V1/V2

- **Language**: PHP 5.6 - 8.2
- **PDF Generation**: EZPDF (custom-patched)
- **API Clients**: 
  - Custom Zabbix API class
  - cURL untuk REST endpoints
- **Frontend**: HTML5 + jQuery + jQuery UI
- **Database**: MySQL (indirect via APIs)
- **Server**: Apache/PHP-FPM

### Pain Points & Limitations

| Issue | Impact | Priority |
|-------|--------|----------|
| **Monolithic codebase** | Hard to maintain, test, extend | 🔴 High |
| **Single-tenant only** | No multi-customer support | 🔴 High |
| **Manual user management** | Scalability issues | 🔴 High |
| **Hard-coded templates** | Limited customization | 🔴 High |
| **Legacy PDF library** | PNG alpha-channel fixes needed | 🟠 Medium |
| **No API layer** | Can't reuse logic from external apps | 🟠 Medium |
| **Limited data transformation** | Can't manipulate/analyze data in UI | 🟠 Medium |
| **Session-based auth** | No token/API key support | 🟠 Medium |
| **No scheduling system** | Manual report generation only | 🟠 Medium |
| **Limited error handling** | Poor visibility into failures | 🟡 Low |

---

## 🏗️ Requirement Analysis V3

### Requirement dari Dokumentasi

Aplikasi V3 harus berbasis PHP dengan requirements:

#### **1. Multi Tenancy** 🔐
- **Login**: Sistem login dengan tenant isolation
- **CRUD User**: Manajemen user per-tenant
- **CRUD Profile**: Manajemen profile & role per-tenant
- **Logout**: Fungsi logout standar

#### **2. Menu Management** 📋
- **CRUD Menu List**: Kelola menu items
- **CRUD Module**: Kelola module registration
- *Visibility**: Dynamic menu berdasarkan role & permission

#### **3. Database Management** 💾
- **CRUD DB via Backend PHP**: Interface untuk manipulasi database
- *Target*: Tidak perlu manual SQL

#### **4. API Management** 🔌
- **CRUD API Key/Username**: Manajemen credentials untuk external APIs
- **CRUD API Data**: Manajemen definition API endpoints
  - URL
  - Token
  - Key
  - Parameters
- *Use case*: Manage multiple data sources

#### **5. Module Management** 🧩
**Sub-modul 5a: API Manipulation**
```
Workflow:
1. CREATE name untuk module data baru
2. CHOOSE API yang mau di-manipulasi
3. TEST API dan lihat visual datanya
4. SELECT data yang ingin ditampilkan (show/hide)
5. OUTPUT: JSON baru dengan hasil manipulasi
```

**Sub-modul 5b: Data Analysis**
```
Workflow:
1. CREATE nama untuk analysis
2. CHOOSE data source (DB, API, atau Manipulated data)
3. FILTER dengan perhitungan (=, >, <, =>, <=)
4. OUTPUT: JSON baru dengan hasil analisa
```

**Sub-modul 5c: Table View**
```
Workflow:
1. CREATE nama table
2. SELECT data untuk dipakai (DB, API, Manipulated, atau Analysis)
3. OUTPUT: Tabel baru di GUI
```

#### **6. Report Management (Custom PDF)** 📄
- **CRUD Report**: Manajemen report templates
- **Set Cover**: Customize cover page
- **Set Header**: Customize page header
- **Set Footer**: Customize page footer
- **Set Multi Content**: Compose multiple content blocks
- **Set Table Property**: Customize table appearance
- **Generate PDF with Auto List of Contents**: PDF dengan TOC otomatis

#### **7. Setting Module** ⚙️
**Sub-modul 7a: Email Gateway**
- Configuration untuk SMTP/email provider

**Sub-modul 7b: Notification**
- **CRUD Notification**: Manajemen template notification
- **Set Sent To**: Recipient management
- **Set CC**: Carbon copy recipients
- **Set Subject Title**: Email subject template
- **Set Content**: HTML email body template
- **Cronjob**: Scheduler untuk pengiriman

#### **8. Subscription** 📮
*Detail belum diberikan dalam dokumentasi - perlu dikonfirmasi*

---

## 🎬 High-Level Architecture V3

### Proposisi Teknis

```
┌──────────────────────────────────────────────────────────────┐
│                    MODERN WEB STACK                          │
│  ┌──────────────────────────────────────────────────────────┐│
│  │ Frontend: Vue.js 3 / React SPA + Bootstrap/Tailwind     ││
│  │ Fitur: Responsive, Dark mode, Real-time updates         ││
│  └──────────────────┬───────────────────────────────────────┘│
└─────────────────────┼──────────────────────────────────────────┘
                      │ REST API / GraphQL
┌─────────────────────┴──────────────────────────────────────────┐
│              API LAYER (Middleware)                            │
│  ├─ Laravel 10 / Slim 4 Framework                            │
│  ├─ Route: /api/v1/auth, /api/v1/tenant, /api/v1/report...  │
│  ├─ Middleware: JWT Auth, Tenant isolation, RBAC             │
│  └─ Rate limiting, Request validation, Error handling       │
└─────────────────────┬──────────────────────────────────────────┘
                      │
┌─────────────────────┴──────────────────────────────────────────┐
│        SERVICE/BUSINESS LOGIC LAYER                           │
│  ├─ TenantService: Multi-tenant context management           │
│  ├─ AuthService: JWT, user session, role permission         │
│  ├─ UserService: CRUD user, profile management              │
│  ├─ MenuService: Dynamic menu building                      │
│  ├─ ModuleService: Module registration & lifecycle           │
│  ├─ DataSourceService: API key/credential management        │
│  ├─ DataManipulationService: Transform API responses        │
│  ├─ DataAnalysisService: Filter & aggregate data            │
│  ├─ ReportService: Template management & PDF generation     │
│  ├─ NotificationService: Email dispatch & scheduling         │
│  └─ SubscriptionService: Subscription management            │
└─────────────────────┬──────────────────────────────────────────┘
                      │
┌─────────────────────┴──────────────────────────────────────────┐
│            DATA/PERSISTENCE LAYER                             │
│  ├─ ORM: Eloquent (Laravel) / Doctrine (Symfony)             │
│  ├─ Database: PostgreSQL 14+ / MySQL 8.0+                    │
│  ├─ Cache: Redis untuk session & computed data               │
│  ├─ Queue: Redis Queue / Beanstalk untuk async jobs         │
│  └─ File Storage: S3-compatible / Local filesystem           │
└─────────────────────┬──────────────────────────────────────────┘
                      │
┌─────────────────────┴──────────────────────────────────────────┐
│            EXTERNAL DATA SOURCES                              │
│  ├─ Zabbix (existing integration)                            │
│  ├─ Wazuh/Elasticsearch (existing integration)               │
│  ├─ Fortigate (existing integration)                         │
│  ├─ OpenSheet (existing integration)                         │
│  ├─ Custom APIs (via API Management module)                  │
│  └─ Databases (via DB Management module)                     │
└──────────────────────────────────────────────────────────────┘
```

### Database Schema Overview

```
Tenants
├─ Users (multi-tenant)
├─ Roles & Permissions
├─ MenuItems
├─ Modules
├─ DataSources (API credentials)
├─ APIDefinitions
├─ DataManipulations
├─ DataAnalyses
├─ TableViews
├─ ReportTemplates
├─ NotificationTemplates
├─ Notifications (history)
├─ ScheduledJobs (Cron)
└─ Subscriptions
```

---

## 📈 Development Roadmap

### Phase 1: Foundation (Weeks 1-4)

**Milestone 1.1: Project Setup & Infrastructure**
- [ ] Initialize Laravel/Slim project structure
- [ ] Setup database schema (Tenants, Users, Roles, Permissions)
- [ ] Configure Docker Compose (App, DB, Redis, Mailhog)
- [ ] Setup CI/CD pipeline (GitHub Actions / GitLab CI)
- [ ] Configure logging & monitoring

**Milestone 1.2: Authentication & Multi-tenancy**
- [ ] Implement JWT authentication
- [ ] Implement tenant middleware & context
- [ ] Build tenant management (create/read/update)
- [ ] Implement user CRUD with tenant isolation
- [ ] User role & permission system
- [ ] Profile management

**Dependencies**: None  
**Risk**: Database schema design complexity  
**Effort**: 2 developers, 4 weeks

---

### Phase 2: Menu & Module System (Weeks 5-7)

**Milestone 2.1: Menu Management**
- [ ] Menu item CRUD
- [ ] Dynamic menu builder
- [ ] Role-based menu visibility
- [ ] Menu persistence & caching

**Milestone 2.2: Module Registration**
- [ ] Module discovery & registration
- [ ] Module lifecycle management (enable/disable)
- [ ] Module dependency resolution
- [ ] Module configuration UI

**Dependencies**: Phase 1  
**Risk**: Module dependency complexity  
**Effort**: 1-2 developers, 3 weeks

---

### Phase 3: Data Management (Weeks 8-12)

**Milestone 3.1: Database Management**
- [ ] Database connection management
- [ ] CRUD query builder
- [ ] Query testing & validation
- [ ] Data preview UI

**Milestone 3.2: API Management**
- [ ] API key/credential encryption
- [ ] API definition CRUD (URL, parameters, auth)
- [ ] API testing interface
- [ ] Response schema validation

**Dependencies**: Phase 1  
**Risk**: API security & credential management  
**Effort**: 2 developers, 5 weeks

---

### Phase 4: Data Transformation & Analysis (Weeks 13-18)

**Milestone 4.1: Data Manipulation Module**
- [ ] API response data picker
- [ ] Data filtering & mapping UI
- [ ] JSON transformation
- [ ] Data preview

**Milestone 4.2: Data Analysis Module**
- [ ] Data source selector (DB/API/Manipulated)
- [ ] Advanced filtering (=, >, <, >=, <=, regex)
- [ ] Aggregation functions
- [ ] Analysis result viewer

**Milestone 4.3: Table View Generator**
- [ ] Table builder UI
- [ ] Data binding
- [ ] Table styling & customization
- [ ] Export to CSV/Excel

**Dependencies**: Phase 3  
**Risk**: Complex data transformation logic  
**Effort**: 2 developers, 6 weeks

---

### Phase 5: Report Generation (Weeks 19-25)

**Milestone 5.1: Report Template System**
- [ ] Template CRUD
- [ ] Cover/Header/Footer customization
- [ ] Content block builder
- [ ] Template preview

**Milestone 5.2: PDF Generation Engine**
- [ ] Integrate modern PDF library (mPDF / Dompdf / TCPDF)
- [ ] Table rendering
- [ ] Multi-page handling
- [ ] Auto-generated Table of Contents

**Milestone 5.3: Report Integration**
- [ ] Data binding to templates
- [ ] Dynamic report generation
- [ ] Report versioning & archive
- [ ] Report preview

**Dependencies**: Phase 4  
**Risk**: PDF generation complexity with custom layouts  
**Effort**: 2 developers, 7 weeks

---

### Phase 6: Notification & Scheduling (Weeks 26-30)

**Milestone 6.1: Email Gateway Configuration**
- [ ] SMTP configuration management
- [ ] Email provider integration (SendGrid, Mailgun, etc.)
- [ ] Configuration UI

**Milestone 6.2: Notification System**
- [ ] Notification template CRUD
- [ ] Recipient/CC management
- [ ] HTML editor untuk content
- [ ] Test email sending

**Milestone 6.3: Scheduling (Cron)**
- [ ] Cron job UI
- [ ] Job scheduling
- [ ] Execution history
- [ ] Error handling & retry logic

**Dependencies**: Phase 5  
**Risk**: Cron job reliability & timezone handling  
**Effort**: 2 developers, 5 weeks

---

### Phase 7: Legacy Integration & Migration (Weeks 31-35)

**Milestone 7.1: Zabbix Integration Bridge**
- [ ] Migrate existing Zabbix data fetchers
- [ ] Adapt bridge layer untuk v3 architecture
- [ ] Data source configuration

**Milestone 7.2: Wazuh/Elasticsearch Integration**
- [ ] Migrate Wazuh data fetchers
- [ ] Elasticsearch aggregation queries
- [ ] Date range handling

**Milestone 7.3: Fortigate & OpenSheet Integration**
- [ ] Migrate Fortigate data fetchers
- [ ] OpenSheet integration
- [ ] Database connectivity management

**Dependencies**: Phase 3 (API Management)  
**Risk**: Backward compatibility dengan existing data sources  
**Effort**: 2 developers, 5 weeks

---

### Phase 8: Frontend UI & UX (Weeks 36-42)

**Milestone 8.1: Dashboard**
- [ ] Dashboard layout
- [ ] Widget system
- [ ] Real-time data updates

**Milestone 8.2: Admin Panel**
- [ ] User management UI
- [ ] Tenant management UI
- [ ] Configuration panels

**Milestone 8.3: Report Builder**
- [ ] Visual report builder
- [ ] Module configuration interface
- [ ] Template customization

**Dependencies**: All previous phases  
**Risk**: UI/UX consistency & performance  
**Effort**: 2-3 developers (frontend-focused), 7 weeks

---

### Phase 9: Testing, Documentation & Deployment (Weeks 43-45)

**Milestone 9.1: Testing**
- [ ] Unit tests
- [ ] Integration tests
- [ ] E2E tests
- [ ] Performance testing

**Milestone 9.2: Documentation**
- [ ] API documentation (Swagger/OpenAPI)
- [ ] User manual
- [ ] Developer guide
- [ ] Deployment guide

**Milestone 9.3: Deployment**
- [ ] Production environment setup
- [ ] Data migration dari v2
- [ ] Deployment automation
- [ ] Monitoring & alerting

**Dependencies**: All phases  
**Risk**: Data loss during migration  
**Effort**: 3 developers, 3 weeks

---

## 📊 Resource & Timeline Estimate

### Team Composition
- **Backend Lead**: 1 developer (PHP/Laravel)
- **Frontend Lead**: 1 developer (Vue.js/React)
- **Database/DevOps**: 1 developer (PostgreSQL/Docker)
- **QA Engineer**: 1 tester
- **Product Manager**: 1 manager

**Total**: 5 people, 45 weeks (~10 months)

### Timeline Visualization

```
Phase 1: Foundation ████████ (4 weeks)
Phase 2: Menu & Module ██████ (3 weeks)
Phase 3: Data Management ██████████ (5 weeks)
Phase 4: Transformation ████████████ (6 weeks)
Phase 5: Report Generation ██████████████ (7 weeks)
Phase 6: Notification ██████████ (5 weeks)
Phase 7: Legacy Integration ██████████ (5 weeks)
Phase 8: Frontend UI ██████████████ (7 weeks)
Phase 9: Testing & Deploy ██████ (3 weeks)
                           ├─┤
                         Start   45 weeks later
```

---

## 🛠️ Teknologi Stack Recommendation V3

### Backend

| Component | Recommendation | Rationale |
|-----------|---|---|
| Framework | **Laravel 10** | Ecosystem lengkap (Queue, Notification, Auth), ORM powerful, excellent docs |
| Alternative | Symfony 6.x | Lebih modular, cocok untuk Enterprise |
| Language | **PHP 8.2+** | Typed properties, Union types, Modern syntax |
| Database | **PostgreSQL 14+** | JSONB support, better for complex queries, scaling |
| Cache | **Redis 7.x** | Session store, cache, queue backend |
| Queue | **Laravel Queue + Redis** | Async job processing, scheduling |

### Frontend

| Component | Recommendation | Rationale |
|-----------|---|---|
| Framework | **Vue.js 3** | Gentle learning curve, excellent DX, fast development |
| Alternative | React 18 | Lebih popular, larger ecosystem |
| UI Library | **Vue Bootstrap** | Component library modern, customizable |
| State Management | **Pinia** | Modern state management untuk Vue 3 |
| API Client | **Axios + VueQuery** | Data fetching dengan caching & invalidation |
| Build Tool | **Vite** | Lightning fast development server |

### DevOps & Deployment

| Component | Recommendation | Rationale |
|-----------|---|---|
| Containerization | **Docker** | Consistency across environments |
| Orchestration | **Docker Compose** (dev), **Kubernetes** (production) | Scaling & management |
| CI/CD | **GitHub Actions** | Free, integrated dengan GitHub |
| Reverse Proxy | **Nginx** | High performance, load balancing |
| Monitoring | **Prometheus + Grafana** | Open source, comprehensive metrics |

### PDF Generation (Modern)

| Component | Recommendation | Rationale |
|-----------|---|---|
| Primary | **mPDF** | HMTL→PDF, CSS support, good for complex layouts |
| Alternative | **Dompdf** | Lightweight, good CSS support |
| Template Engine | **Blade** (Laravel) | Powerful templating, logic in templates |

---

## 🚀 Quick Start untuk Development

### Local Development Setup

```bash
# Clone repository
git clone <repo-url> zabbix-pdf-report-v3
cd zabbix-pdf-report-v3

# Setup environment
cp .env.example .env
docker-compose up -d

# Install dependencies
docker-compose exec app composer install
docker-compose exec app php artisan migrate:fresh --seed
docker-compose exec frontend npm install

# Run servers
docker-compose exec app php artisan serve
docker-compose exec frontend npm run dev

# Access
- App: http://localhost:8000
- Frontend: http://localhost:5173
- API: http://localhost:8000/api/v1
```

---

## ⚠️ Risks & Mitigation

| Risk | Impact | Mitigation |
|------|--------|-----------|
| **Scope creep dari v2 requirements** | Schedule delay | Regular requirement reviews, strict change control |
| **Data migration complexity** | Data loss | Detailed migration planning, backup strategy |
| **API rate limiting dari Zabbix/Wazuh** | Performance issue | Caching strategy, batch processing |
| **Team ramp-up time** | Delayed start | Pre-training sessions, clear documentation |
| **Testing coverage** | Production bugs | TDD approach, 80%+ coverage target |
| **Infrastructure cost** | Budget overrun | Right-sizing resources, autoscaling |

---

## 📋 Success Criteria

✅ **Functional**
- [ ] All 8 modules fully implemented & tested
- [ ] Multi-tenant isolation verified
- [ ] All data sources integrated
- [ ] PDF generation working with custom templates
- [ ] Email notifications scheduled & delivered

✅ **Performance**
- [ ] API response time < 500ms (95th percentile)
- [ ] Report generation < 30 seconds for 100-page PDF
- [ ] Support 1000+ concurrent users

✅ **Security**
- [ ] JWT authentication implemented
- [ ] All data encrypted in transit (HTTPS)
- [ ] Credentials encrypted at rest
- [ ] OWASP Top 10 vulnerabilities addressed
- [ ] Penetration testing completed

✅ **Quality**
- [ ] Test coverage > 80%
- [ ] Zero P1 bugs at release
- [ ] Code review checklist enforced
- [ ] Documentation complete

---

## 📞 Next Steps

1. **Requirement Confirmation**: Review & finalize requirements dengan stakeholder
2. **Technology Selection**: Finalize tech stack dengan team
3. **Architecture Design**: Detailed architecture design & database schema
4. **Development Environment**: Setup local dev environment template
5. **Sprint Planning**: Create detailed sprint backlog untuk Phase 1
6. **Team Onboarding**: Train team pada technology stack & architecture

---

**Document Owner**: Development Team  
**Last Updated**: 12 Mei 2026  
**Next Review**: Setelah Phase 1 completion
