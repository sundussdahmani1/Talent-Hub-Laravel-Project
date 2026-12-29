// Test de charge k6 : candidatures sur un site carrière.
// k6 run -e BASE_URL=http://localhost:8080 -e SLUG=atlas-digital -e OFFER=developpeur-laravel tests/load/apply.js
// Objectif du cahier : pointes de 3 000 candidatures par minute (50 par seconde).
import http from 'k6/http';
import { check } from 'k6';

export const options = {
  scenarios: {
    pointe: { executor: 'constant-arrival-rate', rate: 50, timeUnit: '1s', duration: '2m', preAllocatedVUs: 100, maxVUs: 300 },
  },
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<1500'],
    dropped_iterations: ['count<1'],
  },
};

export default function () {
  const runId = __ENV.RUN_ID || 'local';
  const base = `${__ENV.BASE_URL}/c/${__ENV.SLUG}/offres/${__ENV.OFFER}`;
  const page = http.get(base);
  const token = (page.body.match(/name="_token" value="([^"]+)"/) || [])[1];
  const n = `${runId}-${__VU}-${__ITER}`;
  const res = http.post(`${base}/postuler`, {
    _token: token, name: `Candidat ${n}`, email: `charge.${n}@test.local`, city: 'Casablanca',
    skills: 'PHP, Laravel, MySQL', years_experience: '3', consent: '1',
  });
  check(res, { 'candidature acceptée': (r) => r.status === 200 || r.status === 302 });
}
