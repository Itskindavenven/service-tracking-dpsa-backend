import http from 'k6/http';
import { check, sleep, group } from 'k6';

export const options = {
  scenarios: {
    read_heavy: {
      executor: 'ramping-vus',
      startVUs: 0,
      stages: [
        { duration: '30s', target: 20 }, // Warm up
        { duration: '1m', target: 50 },  // High load
        { duration: '30s', target: 0 },  // Cool down
      ],
    },
    write_heavy: {
      executor: 'constant-vus',
      vus: 10,
      duration: '2m',
    },
  },
  thresholds: {
    http_req_duration: ['p(95)<500'], // 95% of requests must complete below 500ms
    http_req_failed: ['rate<0.01'],   // <1% errors
  },
};

const BASE_URL = 'http://localhost:8000/api';

// Helper to get token (simplistic: getting a hardcoded one or login flow)
// Ideally, we'd log in once per VU setup, but for simplicity we'll simulate login inside the function or use a predefined token.
function login(role) {
  const payload = JSON.stringify({
    email: role === 'marketing' ? 'marketing@example.com' : 'studio@example.com',
    password: 'password', // Ensure this user exists in your seeder
  });

  const params = {
    headers: { 'Content-Type': 'application/json' },
  };

  const res = http.post(`${BASE_URL}/login`, payload, params);
  
  check(res, {
    'login successful': (r) => r.status === 200,
  });

  if (res.status === 200) {
    return res.json('token');
  }
  return null;
}

export default function () {
  // Scenario 1: Read Heavy (Dashboard & Lists)
  group('Read Operations', function () {
    const token = login('marketing');
    if (!token) return;

    const params = {
      headers: {
        'Authorization': `Bearer ${token}`,
        'Content-Type': 'application/json',
      },
    };

    // Dashboard
    const resDashboard = http.get(`${BASE_URL}/dashboard/projects-overview`, params);
    check(resDashboard, { 'dashboard loaded': (r) => r.status === 200 });

    sleep(1);

    // Project List
    const resProjects = http.get(`${BASE_URL}/projects`, params);
    check(resProjects, { 'projects listed': (r) => r.status === 200 });
  });

  sleep(2);

  // Scenario 2: Write Heavy (Create Project & Items)
  group('Write Operations', function () {
    const token = login('marketing'); // Assuming marketing creates projects
    if (!token) return;

    const params = {
      headers: {
        'Authorization': `Bearer ${token}`,
        'Content-Type': 'application/json',
      },
    };

    // Create Project
    const projectPayload = JSON.stringify({
      name: `Load Test Project ${__VU}-${Date.now()}`,
      client_id: 1, // Ensure client ID 1 exists
      description: 'Load testing project creation',
      due_date: '2025-12-31'
    });

    const resCreate = http.post(`${BASE_URL}/projects`, projectPayload, params);
    const success = check(resCreate, { 'project created': (r) => r.status === 201 });

    if (success) {
      const projectId = resCreate.json('data.id');
      
      // Bulk Add Items
      const itemsPayload = JSON.stringify({
        items: Array(10).fill({
            name: 'Bulk Item',
            description: 'Load test bulk item',
            quantity: 5
        })
      });
      
      const resBulk = http.post(`${BASE_URL}/projects/${projectId}/items/bulk`, itemsPayload, params);
      check(resBulk, { 'bulk items added': (r) => r.status === 201 });
    }
  });
}
