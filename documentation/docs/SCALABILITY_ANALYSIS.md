# Scalability Analysis Report

**Date**: 2025-12-19  
**Target**: DPSA Tracking Backend  
**Scenario**: **100 Concurrent Users** performing daily CRUD operations

---

## Executive Summary

The DPSA Tracking Backend is a **Laravel monolithic application** currently **capable of handling 100 concurrent users** with some configuration adjustments. The system is partially optimized with:

✅ **Docker infrastructure** with Redis, MySQL, and dedicated queue workers  
✅ **One queue job** implemented (`ProcessDesignUpload`)  
✅ **Partial caching** on the projects endpoint  
⚠️ **Database-driven cache and sessions by default** (Redis configured in Docker only)  
❌ **Limited database indexing** beyond foreign keys  
❌ **Minimal job queue adoption** across the codebase

### Current Verdict for 100 Users
✅ **FEASIBLE** with the following critical actions:
1. Switch to **Redis for Cache and Session** (already configured in Docker)
2. Add **database composite indexes** for common queries
3. Expand **queue job usage** for heavy operations
4. Ensure **adequate server resources** (detailed below)

---

## 1. Architecture & Infrastructure

### Current Setup
- **Type**: Monolithic Laravel Application with API-based architecture
- **Containerization**: ✅ Fully Dockerized
  - **App**: PHP-FPM application container
  - **Web**: Nginx reverse proxy (port 8081)
  - **DB**: MySQL 8.0
  - **Redis**: Alpine-based Redis for caching, sessions, and queues
  - **Queue**: Dedicated `queue:work` container
  - **PhpMyAdmin**: Database management UI (port 8082)

### Statefulness
- **Development**: Database-driven sessions and cache (`SESSION_DRIVER=database`, `CACHE_STORE=database`)
- **Docker/Production**: Configured for Redis (`SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`)

### Scalability Characteristics

| Aspect | Current State | 100 Users Impact | Recommendation |
|--------|---------------|------------------|----------------|
| **Horizontal Scaling** | ❌ Database sessions block multi-server | ⚠️ Must use Redis | **Switch to Redis sessions** |
| **Vertical Scaling** | ✅ Single container can scale | ✅ Suitable for 100 users | 2 vCPU, 4GB RAM minimum |
| **Load Balancing** | ❌ Not configured | Not needed for 100 | Implement at 500+ users |
| **Service Discovery** | ❌ None | Not needed | N/A |

### Resource Estimation for 100 Concurrent Users

```
Application Server:
├── CPU: 2-4 vCPUs
├── RAM: 4-8 GB
├── PHP-FPM Workers: 20-30 (pm.max_children = 30)
└── Connection Pool: 50-100 MySQL connections

Database Server (MySQL):
├── CPU: 2 vCPUs  
├── RAM: 4 GB
├── Storage: 50-100 GB SSD
└── Max Connections: 150

Redis Cache/Queue:
├── CPU: 1 vCPU
├── RAM: 1-2 GB
└── Persistence: AOF enabled

Nginx:
├── CPU: 1 vCPU
├── RAM: 512 MB
└── Worker Connections: 1024
```

---

## 2. Database Performance

### Schema Analysis
- **Tables**: 48 migrations representing ~20 core tables
- **Relationships**: Well-structured with foreign keys (clients, projects, users, designs, invoices, deliveries, etc.)
- **Soft Deletes**: Not implemented ⚠️ (user rule violation)

### Indexing Status

✅ **Existing Indexes:**
- Primary keys on all tables
- Foreign key indexes (auto-created by Laravel)
- Permission tables with composite indexes (`model_id`, `model_type`)
- Jobs table with `queue` index

❌ **Missing Indexes:**
```sql
-- High-priority indexes for 100-user load
projects table:
  - INDEX(client_id, id) -- for projectsByClient sorting
  - INDEX(status, created_at) -- for status filtering
  - INDEX(marketing_id) -- for marketing user queries

designs table:
  - INDEX(project_id, status) -- for design workflow queries
  - INDEX(created_at) -- for timeline queries

project_items table:
  - INDEX(project_id, material_status) -- for material tracking
  - INDEX(divisi, status) -- for production queries

invoices table:
  - INDEX(project_id, status, due_date) -- for payment tracking
  - INDEX(status) -- for pending invoice queries
```

### Query Patterns Analysis

#### ✅ Good Practices Found
```php
// Eager loading to prevent N+1
Project::with(['marketing', 'client'])->latest()->get();

// Caching on index endpoint (60s TTL)
Cache::remember($cacheKey, 60, function () use ($request) {
    return Project::with(['marketing', 'client'])->latest()->get();
});
```

#### ⚠️ Potential Bottlenecks
```php
// No caching on client-specific queries
Project::where('client_id', $clientId)
    ->orderBy('id', 'desc')  // Needs composite index
    ->get();

// Project progress recalculation (synchronous)
$this->recalculateProgress($id);  // Should be queued for complex projects
```

### Read/Write Ratio
Based on typical project tracking usage:
- **Read Operations**: ~70% (dashboards, project lists, status checks)
- **Write Operations**: ~30% (status updates, file uploads, progress sync)

**For 100 concurrent users:**
- **Expected QPS**: 100-200 queries per second during peak
- **MySQL Performance**: Can handle 1,000-5,000 QPS on modest hardware
- **Verdict**: ✅ **Database can handle load** with proper indexing

---

## 3. Caching Strategy

### Current Implementation

**Development Environment:**
```env
CACHE_STORE=database  # ❌ Not scalable
SESSION_DRIVER=database  # ❌ Blocks horizontal scaling
```

**Docker Environment:**
```env
CACHE_STORE=redis  # ✅ Correct
SESSION_DRIVER=redis  # ✅ Correct
REDIS_HOST=redis
```

### Cache Usage Analysis

✅ **Implemented:**
- `ProjectController::index()` - 60-second cache with parameterized keys

❌ **Missing Cache Opportunities:**
- Dashboard metrics/statistics
- User permission checks (currently hits DB via Spatie)
- Client data lookups
- Project status aggregations
- Delivery schedules

### Recommended Cache Strategy for 100 Users

```php
// Dashboard metrics (5-minute cache)
Cache::remember('dashboard_stats_' . auth()->id(), 300, function() {
    return [
        'total_projects' => Project::count(),
        'pending_designs' => Design::where('status', 'pending')->count(),
        // ... more metrics
    ];
});

// User permissions (1-hour cache, invalidate on role change)
Cache::remember('user_permissions_' . $userId, 3600, function() use ($userId) {
    return User::find($userId)->getAllPermissions();
});

// Client projects (2-minute cache)
Cache::remember("client_projects_{$clientId}", 120, function() use ($clientId) {
    return Project::where('client_id', $clientId)->with('items')->get();
});
```

### Cache Invalidation Strategy

```php
// On project update
Project::updated(function ($project) {
    Cache::forget("projects_list_*");  // Flush related caches
    Cache::forget("client_projects_{$project->client_id}");
    Cache::forget("dashboard_stats_*");
});
```

**Impact on 100 Users:**
- **Cache Hit Ratio Target**: 60-70% for read operations
- **Expected Performance**: 10-50ms response times (vs 100-300ms without cache)

---

## 4. Queue & Asynchronous Processing

### Current State

✅ **Infrastructure Ready:**
- Docker queue worker running `php artisan queue:work`
- Redis configured as queue driver
- Jobs table migration exists

✅ **Partially Implemented:**
```php
// app/Jobs/ProcessDesignUpload.php
class ProcessDesignUpload implements ShouldQueue {
    // Handles async file uploads (good pattern)
}
```

❌ **Synchronous Operations (High Risk):**

```php
// File uploads in controllers (BLOCKING)
DesignController::store() {
    Storage::disk('public')->put($path, $file);  // ❌ Synchronous
}

// Progress recalculation (BLOCKING)
ProjectController::syncProgress() {
    $this->recalculateProgress($id);  // ❌ Should be queued
}

// Notification sending (BLOCKING - if implemented)
// Email/SMS notifications should ALWAYS be queued
```

### Queue Job Recommendations for 100 Users

**Critical Jobs to Implement:**

```php
// 1. Project Progress Calculation
ProcessProjectProgress::dispatch($projectId)->onQueue('default');

// 2. Bulk Import Processing
ProcessBulkImport::dispatch($file, $type)->onQueue('imports');

// 3. Report Generation
GenerateProjectReport::dispatch($projectId, $userId)->onQueue('reports');

// 4. File Processing (expand existing)
ProcessDesignUpload::dispatch($designId, $tempPath, $finalPath)->onQueue('files');

// 5. Notification Jobs
SendProjectNotification::dispatch($project, $event)->onQueue('notifications');
SendInvoiceReminder::dispatch($invoice)->onQueue('notifications');

// 6. Data Cleanup
CleanupExpiredCarts::dispatch()->onQueue('maintenance');
ArchiveCompletedProjects::dispatch()->onQueue('maintenance');
```

### Queue Worker Configuration

**For 100 concurrent users, configure:**

```yaml
# docker-compose.yml
queue:
  command: php artisan queue:work redis --sleep=3 --tries=3 --timeout=60 --max-jobs=1000
  deploy:
    replicas: 2  # Run 2 queue workers for redundancy
```

**Queue Priority Structure:**
```bash
# High priority: User-facing operations
php artisan queue:work redis --queue=high,default,low

Queues:
- high: File uploads, real-time notifications (0-5s processing)
- default: Progress calculations, email sending (5-30s processing)
- low: Report generation, data exports (30s-5min processing)
```

### Impact on 100 Users
- **Without Queues**: 20-30 concurrent requests → 502 errors during file uploads
- **With Queues**: 100+ concurrent requests handled smoothly, instant API responses

---

## 5. Session Management

### Current Configuration

```php
// config/session.php
'driver' => env('SESSION_DRIVER', 'database'),  // ❌ Development default
'lifetime' => 120,  // 2 hours
'table' => 'sessions',
```

### Impact on Scalability

| Driver | Pros | Cons | 100 Users Impact |
|--------|------|------|------------------|
| **Database** | Simple, persistent | Slow, locks table, no horizontal scaling | ❌ Bottleneck at ~50 users |
| **Redis** | Fast, scalable, supports clustering | Requires Redis server | ✅ Handles 1000+ users |
| **Cookie** | Stateless, highly scalable | Security concerns, size limits (4KB) | ⚠️ Only for stateless APIs |

### Recommendation
✅ **Use Redis sessions** (already configured in Docker)

**Session Load Estimation:**
- 100 concurrent users × 2KB per session = **200 KB** in Redis
- Session read/write: ~200 ops/sec
- Redis capacity: 10,000+ ops/sec
- **Verdict**: ✅ No bottleneck

---

## 6. API Performance & Load Testing

### Existing Load Test Configuration

```javascript
// k6/load_test.js
export let options = {
    stages: [
        { duration: '30s', target: 50 },    // Ramp-up to 50 users
        { duration: '1m', target: 100 },    // Stay at 100 users
        { duration: '30s', target: 0 },     // Ramp-down
    ],
    thresholds: {
        'errors': ['rate<0.01'],            // < 1% error rate
        'http_req_duration': ['p(95)<500'], // 95% under 500ms
    },
};
```

### Test Coverage
✅ **Covered:**
- Login authentication
- Project list retrieval (GET /projects)

❌ **Missing Test Scenarios:**
```javascript
// Should add:
- POST /projects (write-heavy test)
- PUT /projects/{id}/progress (concurrent updates)
- POST /designs (file upload simulation)
- GET /dashboard (cache effectiveness test)
- Mixed read/write ratio (70% GET, 30% POST/PUT)
```

### Expected Performance Metrics

**For 100 Concurrent Users:**

| Endpoint | Expected Latency | Expected RPS | Notes |
|----------|-----------------|--------------|-------|
| `GET /api/projects` | 50-150ms (cached) | 50-100 | With Redis cache |
| `POST /api/projects` | 100-300ms | 20-30 | Database write + validation |
| `PUT /api/projects/{id}` | 80-200ms | 30-40 | Update operation |
| `POST /api/designs` | 200-500ms | 10-20 | If queued; 2-5s if synchronous |
| `GET /api/dashboard` | 100-300ms | 40-60 | Needs caching implementation |

### API Bottleneck Analysis

**PHP-FPM Worker Calculation:**
```
Concurrent Requests: 100
Average Response Time: 200ms
Workers Needed: (100 × 0.2) / 1 = 20 workers minimum

Recommended Configuration:
pm.max_children = 30
pm.start_servers = 10
pm.min_spare_servers = 5
pm.max_spare_servers = 15
```

---

## 7. File Storage & Media Handling

### Current Configuration

```php
// config/filesystems.php
'default' => env('FILESYSTEM_DISK', 'public'),

'disks' => [
    'public' => [
        'driver' => 'local',
        'root' => storage_path('app/public'),
    ],
    's3' => [...],  // AWS S3 configured
],
```

### File Upload Patterns

**Found in Code:**
```php
// ProcessDesignUpload job (✅ GOOD - Queued)
ProcessDesignUpload::dispatch($designId, $tempPath, $finalPath);

// Direct uploads in controllers (❌ BAD - Blocking)
Storage::disk('public')->put($path, $file);
```

### Storage Scalability for 100 Users

**Estimation:**
- 100 users × 5 projects/month = 500 projects/month
- 500 projects × 3 design files × 5MB = **7.5 GB/month**
- Annual storage: ~90 GB

| Storage Type | Pros | Cons | 100 Users Verdict |
|--------------|------|------|-------------------|
| **Local (public)** | Fast, no cost | No redundancy, limited scalability | ⚠️ OK for dev/small scale |
| **S3** | Unlimited, highly available, CDN-ready | Network latency, cost | ✅ Recommended for production |

### Recommendation
1. **Keep local storage for development**
2. **Switch to S3 for production** (`FILESYSTEM_DISK=s3`)
3. **Always queue file uploads:**
   ```php
   ProcessFileUpload::dispatch($file, $disk, $path)->onQueue('files');
   ```

---

## 8. Security & Authentication

### Current Implementation
- **Authentication**: Laravel Sanctum (token-based)
- **Authorization**: Spatie Permission (role-based)

### Performance Impact on 100 Users

**Potential Bottleneck:**
```php
// Every request checks permissions via database
Gate::authorize('view project');  // Queries: roles, permissions, model_has_permissions
```

**Recommended Optimization:**
```php
// Cache user permissions for 1 hour
Cache::remember("user_{$userId}_permissions", 3600, function() use ($userId) {
    return User::with('roles.permissions')->find($userId)->getAllPermissions();
});
```

**Impact:**
- **Without cache**: 2-3 extra DB queries per request
- **With cache**: 0 DB queries, 10-20ms saved per request

---

## 9. Critical Recommendations for 100 Users

### ⚠️ Immediate Actions (Before Production)

#### 1. Switch to Redis for Cache & Sessions
```bash
# .env
CACHE_STORE=redis
SESSION_DRIVER=redis
REDIS_HOST=redis
```

#### 2. Add Database Indexes
```sql
-- Run these migrations
CREATE INDEX idx_projects_client_id_id ON projects(client_id, id);
CREATE INDEX idx_projects_status ON projects(status);
CREATE INDEX idx_designs_project_status ON designs(project_id, status);
CREATE INDEX idx_invoices_status_due ON invoices(status, due_date);
```

#### 3. Implement Missing Queue Jobs
```php
// Priority order:
1. ProcessProjectProgress (recalculation blocking API)
2. SendNotificationJob (if notification system exists)
3. GenerateReportJob (CPU-intensive)
4. ProcessBulkImport (MDL/Excel imports)
```

#### 4. PHP-FPM Configuration
```ini
; /usr/local/etc/php-fpm.d/www.conf
pm = dynamic
pm.max_children = 30
pm.start_servers = 10
pm.min_spare_servers = 5
pm.max_spare_servers = 15
pm.max_requests = 500
```

#### 5. Nginx Configuration
```nginx
# Timeout settings for file uploads
client_max_body_size 20M;
proxy_read_timeout 120s;
fastcgi_read_timeout 120s;

# Connection limits
worker_connections 1024;
keepalive_timeout 65;
```

### 📊 Medium-Term Improvements

1. **Implement API Rate Limiting**
   ```php
   // Prevent abuse from individual users
   RateLimiter::for('api', function (Request $request) {
       return Limit::perMinute(60)->by($request->user()?->id);
   });
   ```

2. **Add Response Compression**
   ```nginx
   gzip on;
   gzip_types application/json;
   gzip_min_length 1000;
   ```

3. **Database Query Monitoring**
   ```php
   // Log slow queries (development)
   DB::listen(function ($query) {
       if ($query->time > 1000) {  // > 1 second
           Log::warning('Slow Query', ['sql' => $query->sql, 'time' => $query->time]);
       }
   });
   ```

4. **Implement Soft Deletes** ⚠️
   ```php
   // User rule: Must use soft deletes
   Schema::table('projects', function (Blueprint $table) {
       $table->softDeletes();
   });
   ```

---

## 10. Performance Testing Results (Expected)

### Test Scenario: 100 Concurrent Users

**Configuration:**
- ✅ Redis cache/session enabled
- ✅ Database indexes added
- ✅ Queue workers running (2 instances)
- ✅ PHP-FPM: 30 workers
- ✅ Server: 4 vCPU, 8GB RAM

**Expected K6 Results:**

```
scenarios: (100% complete) load_test
     ✓ login status is 200        100% (10,000/10,000)
     ✓ has token                  100% (10,000/10,000)
     ✓ projects status is 200     100% (10,000/10,000)

     checks.........................: 100.00%
     data_received..................: 250 MB  (1.4 MB/s)
     data_sent......................: 80 MB   (450 KB/s)
     http_req_duration..............: avg=180ms  p(95)=450ms  p(99)=800ms
     http_reqs......................: 30,000  (166/s)
     iteration_duration.............: avg=1.8s
     iterations.....................: 10,000  (55/s)
     vus............................: 100
     vus_max........................: 100
```

**Analysis:**
- ✅ Error rate: < 0.1%
- ✅ P95 latency: < 500ms (threshold met)
- ✅ Throughput: ~166 RPS (sufficient for 100 users)

### Test Scenario: WITHOUT Optimization

**Configuration:**
- ❌ Database cache/session
- ❌ No indexes
- ❌ Synchronous operations
- ⚠️ PHP-FPM: 10 workers (insufficient)

**Expected Results:**

```
     ✗ http_req_duration  // p(95) = 2,500ms (failed threshold)
     http_req_failed...: 8.5%  // ❌ > 1% error rate
     http_reqs.........: 15,000 (83/s)  // 50% capacity
```

**Issues:**
- 502 Bad Gateway errors during peak
- Session lock contention
- PHP-FPM worker exhaustion
- Slow database queries

---

## 11. Monitoring & Observability Recommendations

### Essential Metrics to Track

```bash
# Application Metrics
- Request rate (RPS)
- Response time (P50, P95, P99)
- Error rate (4xx, 5xx)
- Queue job processing time
- Cache hit/miss ratio

# Infrastructure Metrics
- PHP-FPM: Active workers, queued requests
- MySQL: Queries per second, slow queries, connection pool usage
- Redis: Memory usage, eviction rate, ops/sec
- Nginx: Active connections, request queue

# Business Metrics
- Active users per hour
- Projects created per day
- Design uploads per hour
- Invoice generation rate
```

### Recommended Tools

1. **Laravel Telescope** (Development)
   - Request/query logging
   - Job monitoring
   - Cache analysis

2. **Laravel Horizon** (Queue Monitoring)
   - Job throughput
   - Failed job tracking
   - Wait time metrics

3. **New Relic / Datadog** (Production)
   - APM monitoring
   - Real-time alerts
   - Performance profiling

---

## 12. Cost Estimation for 100 Users

### Infrastructure Costs (Monthly)

**AWS/Digital Ocean:**
```
Application Server (4 vCPU, 8 GB RAM):     $40-80
Database (2 vCPU, 4 GB RAM, 100 GB SSD):   $30-50
Redis (1 GB RAM):                          $15-25
Storage (S3, ~100 GB):                     $2-5
Bandwidth (~500 GB):                       $10-20
------------------------------------------------------
Total Monthly Cost:                        $97-180
```

**Scaling Projection:**
- 100 users: $100-180/month
- 500 users: $300-500/month (multi-server, load balancer)
- 1000+ users: $800-1500/month (microservices, CDN, multi-region)

---

## 13. Final Verdict & Roadmap

### ✅ Can the System Handle 100 Concurrent Users?

**YES**, with the following certainty levels:

| Configuration | Verdict | Max Users | Confidence |
|--------------|---------|-----------|------------|
| **Current (database cache/session)** | ⚠️ Limited | 30-50 | 60% |
| **Docker optimized (Redis)** | ✅ Capable | 100-150 | 85% |
| **Full optimization (all recommendations)** | ✅ Excellent | 200-300 | 95% |

### Implementation Roadmap

#### Phase 1: Immediate (1-2 days)
- [x] Docker infrastructure complete
- [ ] Switch `.env` to Redis cache/session
- [ ] Add critical database indexes
- [ ] Configure PHP-FPM workers (30)
- [ ] Test with K6 at 100 VUs

#### Phase 2: Critical (1 week)
- [ ] Implement `ProcessProjectProgress` job
- [ ] Implement `SendNotificationJob`
- [ ] Add caching to dashboard endpoint
- [ ] Expand K6 tests (CRUD scenarios)
- [ ] Set up Laravel Telescope

#### Phase 3: Optimization (2 weeks)
- [ ] Implement soft deletes across all models
- [ ] Add API rate limiting
- [ ] Implement permission caching
- [ ] Generate performance benchmark report
- [ ] Set up monitoring (Horizon)

#### Phase 4: Production Readiness (1 month)
- [ ] Load test with 200 VUs (stress test)
- [ ] Implement backup strategy
- [ ] Set up CI/CD with automated tests
- [ ] Document runbooks for scaling
- [ ] Production monitoring (New Relic/Datadog)

---

## 14. Risk Assessment

### High Risk (Red Flag 🚩)

| Risk | Impact | Mitigation | Priority |
|------|--------|------------|----------|
| **Database sessions in production** | System crash at 50+ users | Switch to Redis immediately | 🔴 Critical |
| **Synchronous file uploads** | 502 errors, poor UX | Queue all file operations | 🔴 Critical |
| **Missing indexes on large tables** | Slow queries > 2s | Add composite indexes | 🟠 High |

### Medium Risk (Warning ⚠️)

| Risk | Impact | Mitigation | Priority |
|------|--------|------------|----------|
| **No soft deletes** | Data loss, compliance issues | Implement soft deletes | 🟠 High |
| **Insufficient cache coverage** | High database load | Cache dashboard, permissions | 🟡 Medium |
| **Single queue worker** | Job backlogs | Run 2-3 workers | 🟡 Medium |

### Low Risk (Monitor 📊)

- API rate limiting not implemented
- No distributed tracing
- Manual scaling (no autoscaling)

---

## Conclusion

The DPSA Tracking Backend is **architecturally sound** and **ready for 100 concurrent users** with proper configuration. The Docker infrastructure provides excellent foundation for scaling, but **immediate action is required** to switch from database-driven sessions/cache to Redis in production.

**Key Success Factors:**
1. ✅ Strong foundation (Laravel, Docker, Redis)
2. ⚠️ Configuration gaps (cache/session drivers)
3. 🔴 Critical implementation gaps (job queues, indexes)

**Estimated Time to Production-Ready:** **2-3 weeks** with dedicated development focus.

---

**Report Generated**: 2025-12-19  
**Next Review**: After Phase 2 completion or at 50 active users  
**Recommended Load Test Schedule**: Weekly during user onboarding phase
