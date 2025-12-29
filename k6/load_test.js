import http from 'k6/http';
import { check, sleep } from 'k6';
import { Rate } from 'k6/metrics';

// Custom Metrics
export let errorRate = new Rate('errors');

// Configuration
// Default to 100 users if not set
let targetVUs = __ENV.VUS ? parseInt(__ENV.VUS) : 100;
let durationStr = __ENV.DURATION ? __ENV.DURATION : '1m';

export let options = {
    stages: [
        { duration: '30s', target: Math.ceil(targetVUs * 0.5) }, // Ramp-up to 50%
        { duration: durationStr, target: targetVUs },            // Stay at target
        { duration: '30s', target: 0 },                          // Ramp-down
    ],
    thresholds: {
        'errors': ['rate<0.01'], // Error rate should be less than 1%
        'http_req_duration': ['p(95)<500'], // 95% of requests should be below 500ms
    },
};

const BASE_URL = 'http://localhost:8081/api';

// Simulated User Data (you might need to seed the DB or use a known user)
const USER_CREDENTIALS = {
    email: 'marketing@example.com', // Change this to a valid user in your DB
    password: 'password',
};

export default function () {
    // 1. LOGIN
    let loginRes = http.post(`${BASE_URL}/login`, USER_CREDENTIALS);

    let success = check(loginRes, {
        'login status is 200': (r) => r.status === 200,
        'has token': (r) => r.json('data.access_token') !== undefined,
    });

    if (!success) {
        errorRate.add(1);
        console.error('Login failed:', loginRes.status, loginRes.body);
        sleep(1);
        return; // Exit if login failed
    }

    let token = loginRes.json('data.access_token');
    let params = {
        headers: {
            'Authorization': `Bearer ${token}`,
            'Accept': 'application/json',
        },
    };

    // 2. GET PROJECTS (Read Heavy - Should fall back to Redis Cache)
    let projectsRes = http.get(`${BASE_URL}/projects`, params);
    check(projectsRes, {
        'projects status is 200': (r) => r.status === 200,
    });

    // 3. GET DASHBOARD METRICS (If exists, or re-use projects for load)
    // Just sleeping to simulate think time
    sleep(1);
}
