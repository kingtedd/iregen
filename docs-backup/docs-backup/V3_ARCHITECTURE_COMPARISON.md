# V3 Architecture & Technical Comparison

## 📐 High-Level Architecture Diagram

### V1/V2 Architecture (Current)

```
┌─────────────────────────────────────────────────┐
│         PRESENTATION LAYER (PHP)                │
│  ┌──────────────────────────────────────────┐   │
│  │ index.php (Login)                        │   │
│  │ chooser.php (Report Selection)           │   │
│  │ createpdf.php (PDF Generation - 2600 L)  │   │
│  │ logout.php                               │   │
│  └──────────────────────────────────────────┘   │
└────────────────┬────────────────────────────────┘
                 │
┌────────────────┴────────────────────────────────┐
│      BUSINESS LOGIC (Functions & Classes)       │
│  ┌──────────────────────────────────────────┐   │
│  │ inc/pdf.functions.php                    │   │
│  │ inc/createpdf.functions.php              │   │
│  │ inc/ZabbixAPI.class.php                  │   │
│  │ inc/class.pdf.php (PDF rendering)        │   │
│  │ inc/class.ezpdf.php (EZPDF library)      │   │
│  └──────────────────────────────────────────┘   │
└────────────────┬────────────────────────────────┘
                 │
┌────────────────┴────────────────────────────────┐
│       DATA INTEGRATION BRIDGE LAYER              │
│  ┌──────────────────────────────────────────┐   │
│  │ build/bridge.php (Single endpoint)       │   │
│  │ build/bridge/config.php (Registry)       │   │
│  │ build/bridge/runtime.php (Orchestrator)  │   │
│  │ build/bridge/report_context.php (Dates)  │   │
│  └──────────────────────────────────────────┘   │
│  ┌──────────────────────────────────────────┐   │
│  │ build/bridge/sources/                    │   │
│  │  ├─ searchpool.php (Zabbix queries)      │   │
│  │  ├─ searchpool2.php (Elastic queries)    │   │
│  │  ├─ selectpool.php (Selection)           │   │
│  │  └─ iaaspool.php (IaaS queries)          │   │
│  └──────────────────────────────────────────┘   │
└────────────────┬────────────────────────────────┘
                 │
┌────────────────┴────────────────────────────────┐
│          EXTERNAL DATA SOURCES                  │
│  ├─ Zabbix API (https://10.25.19.8)            │
│  ├─ Elasticsearch (9200)                        │
│  ├─ Wazuh Manager (55000)                       │
│  ├─ Fortigate Firewall                          │
│  ├─ OpenSheet Database                          │
│  └─ IaaS Pool Virtual Machines                  │
└─────────────────────────────────────────────────┘

Characteristics:
- Single-tenant
- Monolithic codebase
- Session-based auth
- Tight coupling to Zabbix
- Manual configuration
- Limited customization
```

### V3 Proposed Architecture (Modern)

```
┌─────────────────────────────────────────────────────────────┐
│              PRESENTATION LAYER (SPA)                       │
│  ┌───────────────────────────────────────────────────────┐  │
│  │  Vue.js 3 / React 18 Single Page Application          │  │
│  │  ├─ Dashboard (Real-time widgets)                     │  │
│  │  ├─ User Management UI                               │  │
│  │  ├─ Menu Builder                                      │  │
│  │  ├─ Data Source Management                           │  │
│  │  ├─ Report Builder                                    │  │
│  │  ├─ Notification Templates                            │  │
│  │  └─ Scheduling Interface                              │  │
│  └───────────────────────────────────────────────────────┘  │
│         (Via REST API / WebSocket for real-time)             │
└─────────────────────┬──────────────────────────────────────┘
                      │
┌─────────────────────┴──────────────────────────────────────┐
│              API GATEWAY LAYER                             │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ Nginx/HAProxy - Load Balancing, Rate Limiting        │  │
│  │ Request/Response logging                             │  │
│  │ SSL/TLS termination                                  │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────┬──────────────────────────────────────┘
                      │
┌─────────────────────┴──────────────────────────────────────┐
│         REST API LAYER (Laravel Framework)                 │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ /api/v1/auth/*                                        │  │
│  │ /api/v1/tenants/*                                     │  │
│  │ /api/v1/users/*                                       │  │
│  │ /api/v1/roles/*                                       │  │
│  │ /api/v1/menus/*                                       │  │
│  │ /api/v1/modules/*                                     │  │
│  │ /api/v1/data-sources/*                               │  │
│  │ /api/v1/api-definitions/*                            │  │
│  │ /api/v1/manipulations/*                              │  │
│  │ /api/v1/analyses/*                                    │  │
│  │ /api/v1/table-views/*                                │  │
│  │ /api/v1/reports/*                                     │  │
│  │ /api/v1/notifications/*                              │  │
│  │ /api/v1/scheduled-jobs/*                             │  │
│  │ /api/v1/subscriptions/*                              │  │
│  └───────────────────────────────────────────────────────┘  │
│                                                               │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ Middleware Stack:                                     │  │
│  │ - JWT Authentication                                 │  │
│  │ - Tenant Isolation                                    │  │
│  │ - Role-Based Access Control (RBAC)                   │  │
│  │ - Request Validation                                 │  │
│  │ - CORS                                                │  │
│  │ - Rate Limiting                                       │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────┬──────────────────────────────────────┘
                      │
┌─────────────────────┴──────────────────────────────────────┐
│       BUSINESS LOGIC / SERVICE LAYER                       │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ Services (Domain Logic):                              │  │
│  │ - TenantService                                       │  │
│  │ - AuthService                                         │  │
│  │ - UserService                                         │  │
│  │ - MenuService                                         │  │
│  │ - ModuleService                                       │  │
│  │ - DataSourceService                                   │  │
│  │ - APIExecutionService                                │  │
│  │ - DataManipulationService                            │  │
│  │ - DataAnalysisService                                │  │
│  │ - ReportService                                       │  │
│  │ - PDFGeneratorService                                │  │
│  │ - NotificationService                                │  │
│  │ - SchedulerService                                    │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────┬──────────────────────────────────────┘
                      │
┌─────────────────────┴──────────────────────────────────────┐
│   DATA PERSISTENCE & INTEGRATION LAYER                     │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ ORM Models (Eloquent):                                │  │
│  │ - User, Tenant, Role, Permission                     │  │
│  │ - DataSource, APIDefinition, APIResponse             │  │
│  │ - DataManipulation, DataAnalysis, TableView          │  │
│  │ - ReportTemplate, NotificationTemplate               │  │
│  │ - ScheduledJob, Subscription                         │  │
│  └───────────────────────────────────────────────────────┘  │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ Cache Layer (Redis):                                  │  │
│  │ - Session cache                                       │  │
│  │ - API response cache                                  │  │
│  │ - Query result cache                                  │  │
│  └───────────────────────────────────────────────────────┘  │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ Queue System (Redis Queue):                           │  │
│  │ - PDF generation jobs                                │  │
│  │ - Email notification jobs                            │  │
│  │ - Scheduled report generation                        │  │
│  │ - Data sync jobs                                      │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────┬──────────────────────────────────────┘
                      │
┌─────────────────────┴──────────────────────────────────────┐
│        DATA SOURCES & INTEGRATIONS                         │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ Primary Database:                                      │  │
│  │ - PostgreSQL 14+ (Multi-tenant data)                 │  │
│  │                                                        │  │
│  │ Monitoring Sources:                                    │  │
│  │ - Zabbix API (10.25.19.8)                            │  │
│  │ - Elasticsearch (9200) - Wazuh logs                  │  │
│  │ - Wazuh Manager API (55000)                          │  │
│  │ - Fortigate Firewall API                             │  │
│  │ - OpenSheet Database                                  │  │
│  │ - IaaS Pool (VMs, containers)                        │  │
│  │                                                        │  │
│  │ External Services:                                     │  │
│  │ - SMTP Server (Email delivery)                        │  │
│  │ - AWS S3 / MinIO (Report storage)                    │  │
│  │ - Custom APIs (via API Management)                   │  │
│  │ - Custom Databases (via DB Management)               │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘

Characteristics:
- Multi-tenant (data isolation)
- Microservice-ready architecture
- REST API-first design
- JWT/Token-based auth
- Async processing with queues
- Horizontally scalable
- Modern technology stack
- Highly modular & extensible
```

---

## 🔄 Module Communication Flow

### V1/V2 Direct Call Model

```
createpdf.php
    │
    ├─→ include pdf.functions.php
    ├─→ include createpdf.functions.php
    ├─→ call ZabbixAPI::getHosts()
    ├─→ call build/bridge.php?service=elastic.login.fortigate
    └─→ render PDF via EZPDF
```

### V3 Service-Oriented Model

```
Frontend (Vue.js)
    │
    ├─→ API Request: POST /api/v1/reports/{id}/generate
    │
    └─→ API Layer (Laravel Router)
            │
            ├─→ AuthMiddleware (Verify JWT)
            ├─→ TenantMiddleware (Resolve tenant context)
            ├─→ ReportController
            │
            └─→ ReportService::generateReport()
                    │
                    ├─→ ReportTemplateService::loadTemplate()
                    ├─→ DataManipulationService::executeManipulation()
                    ├─→ DataAnalysisService::executeAnalysis()
                    ├─→ APIExecutionService::callExternalAPI()
                    ├─→ PDFGeneratorService::generatePDF()
                    │
                    └─→ Store in S3 bucket
                            │
                            └─→ Return URL to frontend
                    
            (Async via Queue)
            └─→ SendReportNotificationJob
                    │
                    └─→ NotificationService::sendEmail()
```

---

## 🏗️ Database Schema Comparison

### V1/V2
```
Single Database:
├─ Zabbix (remote API)
├─ Elasticsearch (remote API)
├─ Wazuh (remote API)
└─ Fortigate (remote API)

Local Storage:
├─ config.inc.php (hardcoded)
├─ /tmp/ (session files)
├─ /tmp/ (generated PDFs)
└─ /reports/ (archived PDFs)
```

### V3
```
Multi-Database (Per Tenant):
└─ PostgreSQL/MySQL Database
    ├─ tenants (Tenant records)
    ├─ users (User accounts per-tenant)
    ├─ roles (Role definitions)
    ├─ permissions (Permission definitions)
    ├─ data_sources (API/DB credentials)
    ├─ api_definitions (API endpoint configs)
    ├─ data_manipulations (Transform rules)
    ├─ data_analyses (Analysis queries)
    ├─ table_views (Table definitions)
    ├─ report_templates (Report layouts)
    ├─ notification_templates (Email templates)
    ├─ scheduled_jobs (Cron jobs)
    └─ subscriptions (Tenant plans)

Cache Layer:
└─ Redis
    ├─ Session store
    ├─ API response cache
    └─ Query result cache

File Storage:
└─ S3-Compatible
    ├─ Generated PDFs
    ├─ User avatars
    └─ Report templates
```

---

## 🔐 Security Architecture

### V1/V2 Security

```
Entry Point:
  index.php → session_start() → Zabbix auth

Authentication:
  - PHP native sessions
  - Credentials in config.inc.php
  - Allow localhost bypass

Data Protection:
  - HTTP/HTTPS (depends on Zabbix)
  - No credential encryption (plaintext in config)
  - SQL queries passed as strings

Access Control:
  - Single user role
  - No role-based access
```

### V3 Security

```
Entry Point:
  API → POST /api/v1/auth/login → JWT token

Authentication:
  - JWT tokens (RS256 signature)
  - Token expiry (15-60 minutes)
  - Refresh token rotation
  - Multi-tenant isolation

Data Protection:
  - HTTPS/TLS 1.2+ enforcement
  - Secrets encrypted with Laravel encryption
  - Parameterized queries (ORM)
  - API credentials encrypted at rest

Access Control:
  - Role-Based Access Control (RBAC)
  - Granular permissions
  - Resource-level authorization
  - Audit logging for sensitive operations

Additional Measures:
  - CORS with origin whitelist
  - CSRF token for form submissions
  - Rate limiting per user
  - DDoS protection (WAF)
  - SQL injection prevention (ORM)
  - XSS protection (SPA framework)
```

---

## 📊 Feature Comparison Matrix

| Feature | V1/V2 | V3 | Notes |
|---------|--------|-----|-------|
| **Authentication** | Session | JWT | Better for API & modern UX |
| **Multi-tenancy** | ❌ | ✅ | V3 core feature |
| **User Management** | Basic | Advanced | RBAC, profiles, invitations |
| **API Layer** | Partial | ✅ Full | All logic exposed via API |
| **Data Manipulation** | Manual | GUI | Transform API responses visually |
| **Data Analysis** | Reports only | Advanced | Filtering, aggregation, analysis |
| **Report Templates** | Hard-coded | GUI | Drag-drop builder |
| **PDF Generation** | EZPDF | mPDF | Better CSS support |
| **Scheduling** | Manual | Cron GUI | Schedule reports & notifications |
| **Email Notifications** | ❌ | ✅ | Template-based, scheduled |
| **Async Processing** | Synchronous | Queue-based | Better performance |
| **Scalability** | Single server | Horizontal | Load balancing ready |
| **Frontend** | Legacy HTML | Modern SPA | Vue.js 3, real-time |
| **Error Handling** | Basic | Comprehensive | Detailed logs, retry logic |
| **Testing** | Manual | Automated | Unit, integration, E2E |
| **Documentation** | Minimal | Complete | API docs, user guide |
| **Developer Experience** | Monolithic | Modular | Easier to extend |

---

## 🔌 Integration Points with Existing Systems

### Zabbix Integration

**V1/V2:**
```
createpdf.php
  ├─ Direct ZabbixAPI::login()
  ├─ Direct ZabbixAPI::getHosts()
  └─ Render graphs via chart.php
```

**V3:**
```
DataSourceService::registerZabbixSource()
  ├─ Store credentials encrypted
  ├─ Build API queries via
  └─ Cache responses in Redis
```

### Elasticsearch/Wazuh Integration

**V1/V2:**
```
build/bridge/sources/searchpool2.php
  ├─ Direct HTTP calls to Elasticsearch
  ├─ Date range splitting logic
  └─ Fallback data for failures
```

**V3:**
```
APIExecutionService::callElasticsearchAPI()
  ├─ Query template system
  ├─ Enhanced date range splitting
  ├─ Circuit breaker pattern
  └─ Exponential backoff retry
```

---

## 💻 Development & Deployment Comparison

### V1/V2 Deployment

```
Server:
└─ Apache/PHP-FPM
    ├─ PHP 5.6-8.2
    ├─ MySQL/MariaDB (for Zabbix)
    ├─ File system storage
    └─ Cron jobs (if scheduling needed)

Update Process:
1. FTP/SSH upload new files
2. Manual permission fixes (fixrights.sh)
3. No database migrations
4. No automated testing
```

### V3 Deployment

```
Infrastructure (Docker):
└─ Multiple Containers
    ├─ PHP 8.2 + Laravel
    ├─ PostgreSQL 14+
    ├─ Redis 7
    ├─ Nginx reverse proxy
    ├─ Supervisord (queue workers)
    └─ Cron scheduler

Deployment Process:
1. CI/CD Pipeline (GitHub Actions)
2. Automated tests
3. Database migrations
4. Blue-green deployment
5. Health checks
6. Rollback if needed

Scaling:
├─ Horizontal pod autoscaling
├─ Load balancing
├─ Database replication
└─ Redis cluster
```

---

## 📈 Performance Characteristics

### V1/V2

```
Report Generation Time:
- Simple 10-page report: 5-10 seconds
- Complex 50-page report: 30-60 seconds
- 90-day Elasticsearch query: 20-30 seconds

Memory Usage:
- Per request: 50-100 MB
- EZPDF processing: 100+ MB for large PDFs

Limitations:
- Synchronous only
- Single-threaded
- No caching of API calls
- Slow Elasticsearch queries without optimization
```

### V3 Expected

```
Report Generation Time:
- Simple 10-page report: 2-5 seconds (queued)
- Complex 50-page report: 15-30 seconds (queued)
- 90-day Elasticsearch query: 5-10 seconds (with caching)

Memory Usage:
- Per request: 20-40 MB (leaner API)
- Async jobs: 50-100 MB each

Improvements:
- Async queue processing
- Caching at multiple layers
- Optimized queries
- Parallelized data fetching
- Connection pooling
```

---

## 🎯 Migration Strategy

### Data Migration Path

```
V1/V2 Migration:
1. Export all Zabbix report configurations
2. Analyze which data sources are used per report
3. Create V3 tenant structure
4. Migrate users to V3 with new roles
5. Recreate data sources in V3
6. Migrate report templates programmatically
7. Test data parity between v1 & v3
```

### Parallel Running

```
Timeline:
- Week 1-2: V3 setup & pilot tenant
- Week 3-4: V2 and V3 running side-by-side
- Week 5+: Gradual tenant migration
- Week 10+: Decommission V2 (keep for reference)
```

---

## 📋 Conclusion: Why Migrate to V3?

### Benefits

✅ **Scalability**
- From single server to enterprise infrastructure
- Handle 10x more users/tenants

✅ **Maintainability**
- From monolithic to modular
- Easier to debug & extend
- Team can work in parallel

✅ **User Experience**
- From legacy HTML to modern SPA
- Real-time updates
- Responsive design

✅ **Developer Experience**
- Modern framework (Laravel 10)
- Type-safe PHP 8.2
- Comprehensive testing
- Clear separation of concerns

✅ **Business Value**
- Multi-tenant monetization
- Recurring revenue (subscriptions)
- Faster feature development
- Higher reliability (99.9% uptime target)

### Risks Mitigated

⚠️ **Technical Debt**: Fresh architecture addresses V1/V2 limitations
⚠️ **Security**: Modern security practices built-in
⚠️ **Performance**: Expected 2-3x faster
⚠️ **Flexibility**: Easy to add new data sources & features

---

**Document Version**: 1.0  
**Created**: 12 Mei 2026  
**Next Review**: After Architecture Design Review Meeting
