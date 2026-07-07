# Performance Testing Strategy

## Plugin Self-Overhead

SpeedLens AI must remain lightweight. These are the benchmarks we target:

| Metric | Target | Maximum |
|--------|--------|---------|
| PHP execution overhead (per request) | < 5ms | 15ms |
| Memory overhead | < 2 MB | 5 MB |
| DB queries added by SpeedLens itself | 0 | 2 |
| Frontend JS (admin bundle gzipped) | < 200 KB | 400 KB |
| RUM collector (gzipped) | < 15 KB | 25 KB |

## Measuring Self-Overhead

To measure SpeedLens AI's own overhead, compare two configurations:

```bash
# 1. Benchmark with SpeedLens AI active
curl -w "@curl-format.txt" -o /dev/null -s "http://yoursite.local/"

# 2. Benchmark with SpeedLens AI deactivated
# Deactivate via WP-CLI
wp plugin deactivate speedlens-ai
curl -w "@curl-format.txt" -o /dev/null -s "http://yoursite.local/"
```

`curl-format.txt`:
```
  time_namelookup:  %{time_namelookup}s\n
  time_connect:  %{time_connect}s\n
  time_appconnect:  %{time_appconnect}s\n
  time_pretransfer:  %{time_pretransfer}s\n
  time_redirect:  %{time_redirect}s\n
  time_starttransfer:  %{time_starttransfer}s\n
  ----------\n
  time_total:  %{time_total}s\n
```

## Load Testing

For load testing SpeedLens AI REST endpoints under production-like conditions:

```bash
# Install k6
# https://k6.io/docs/get-started/installation/

# Run the API load test
k6 run tests/load/api-load-test.js
```

```javascript
// tests/load/api-load-test.js
import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE_URL = 'http://yoursite.local/wp-json/speedlens-ai/v1';
const NONCE    = __ENV.WP_NONCE;

export const options = {
  vus: 10,
  duration: '30s',
};

export default function() {
  const res = http.get(`${BASE_URL}/plugins/profiles`, {
    headers: { 'X-WP-Nonce': NONCE },
  });

  check(res, {
    'status 200':         r => r.status === 200,
    'response < 500ms':   r => r.timings.duration < 500,
  });

  sleep(1);
}
```

## Telemetry Sampling

For production sites with high traffic, enable sampling to reduce overhead:

In **Settings → General → RUM Sample Rate**, set to 10-25% to collect Web Vitals from a fraction of visitors while still getting statistically significant data.

For server-side profiling, set **Sampling Rate** to a lower value (e.g., 0.1 = 10%) to reduce the number of requests that trigger full telemetry collection.

## Profiling SpeedLens AI Itself

To profile SpeedLens AI using Query Monitor:

1. Install Query Monitor alongside SpeedLens AI
2. Both plugins will instrument the same WordPress hooks
3. Compare Query Monitor's report against SpeedLens AI's own profiler output to validate accuracy
