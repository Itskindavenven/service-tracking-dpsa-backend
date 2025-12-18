# Stress Testing Documentation

## Overview
This document outlines how to perform stress testing on the DPSA Backend using **k6**. The tests simulate various levels of concurrent users (VUs) to evaluate system performance and stability.

## Prerequisites
1.  **k6 Installed**: [Installation Guide](https://k6.io/docs/get-started/installation/)
    -   Windows: `winget install k6` or download binary.
2.  **Server Running**: Ensure your API is accessible at `http://localhost:8081`.
3.  **Database Seeded**: Ensure a user exists (`marketing@example.com` / `password`).

## Test Scenarios
The test script `k6/load_test.js` covers:
1.  **Authentication**: Login to retrieve a token.
2.  **Read Operations**: Fetching the Project List (Cached).

## Execution Commands
Run the following commands in your terminal (PowerShell/CMD) from the project root.

### Tier 1: Low Load
For basic sanity checking and development testing.

**100 Users**
```bash
k6 run -e VUS=100 -e DURATION=30s k6/load_test.js
```

**500 Users**
```bash
k6 run -e VUS=500 -e DURATION=1m k6/load_test.js
```

### Tier 2: Medium Load
Simulates active production usage.

**1,000 Users**
```bash
k6 run -e VUS=1000 -e DURATION=1m k6/load_test.js
```

**2,000 Users**
```bash
k6 run -e VUS=2000 -e DURATION=2m k6/load_test.js
```

**5,000 Users**
```bash
k6 run -e VUS=5000 -e DURATION=2m k6/load_test.js
```

### Tier 3: High Load
Stress testing infrastructure limits (CPU/RAM/Network).

**10,000 Users**
```bash
k6 run -e VUS=10000 -e DURATION=3m k6/load_test.js
```

**100,000 Users**
> **Warning**: Requires high-performance local machine or distributed testing. May hit OS file descriptor limits.
```bash
k6 run -e VUS=100000 -e DURATION=5m k6/load_test.js
```

### Tier 4: Extreme Load (Theoretical)
**1,000,000 Users**
> **CRITICAL WARNING**: It is **not possible** to simulate 1 million concurrent users from a single standard machine due to TCP port exhaustion (~65k limit) and hardware constraints. This command is provided for reference but requires a **distributed K6 cluster** (e.g., Kubernetes or k6 Cloud).
```bash
k6 run -e VUS=1000000 -e DURATION=10m k6/load_test.js
```

## Interpreting Results
- **http_req_duration**: Aim for p(95) < 500ms.
- **errors**: Should be < 1%. High errors at high load indicate bottlenecks (DB connections, PHP workers, or TCP ports).
