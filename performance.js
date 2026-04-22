import http from 'k6/http';
import { check } from 'k6';

export default function () {
  let res = http.get('http://localhost/baby_health/baby_health_tracker/login.php');
  check(res, { 'status was 200': (r) => r.status == 200 });
}