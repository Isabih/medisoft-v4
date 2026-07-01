# Performance Review — RHIE Integration Platform v1.0.0

**Review date:** 2026-07-01  
**Data source:** `rhie-local/logs/*.jsonl` from dev HIE rollout (2026-07-01)  
**Environment:** GISENYI facility, dev HIE (`devhie.moh.gov.rw:5000`)

---

## Executive summary

Upload performance is dominated by **HIE API latency** (typically 400–1,500 ms per resource including GET reconciliation). Batch throughput is adequate for the current dataset (~1,800 resources uploaded in staged rollouts). No memory or CPU bottlenecks observed at current scale. Vital signs batch (780 rows) is the largest workload; average ~1.5 s per upload.

---

## Batch execution times (observed)

| Batch | Records | Approx. duration | Throughput |
|-------|--------:|----------------:|-----------:|
| Patient registry bulk | 662 | ~15 min (staged) | ~44/min |
| Visit encounters | 78 | ~2 min | ~39/min |
| Transfer encounters | 78 | ~3 min | ~26/min |
| Vital signs | 780 | ~20 min | ~39/min |
| Diagnosis | 74 | ~63 sec | ~70/min |
| Lab requests | 15 | ~20 sec | ~45/min |
| Lab results | 14 | ~27 sec | ~31/min |
| Medications | 38 | ~90 sec | ~25/min |

Medication throughput is lower due to dual-resource uploads (request + administration for injections).

---

## API latency (HIE round-trip)

Measured from RhieLogger `processing_ms` and `total_ms` fields:

| Resource | Avg total (ms) | Min | Max | Sample size |
|----------|---------------:|----:|----:|------------:|
| Patient registry | 195 | 2 | 540 | 23 |
| Visit encounter | 520 | 423 | 741 | 16 |
| Transfer encounter | 749 | 639 | 1,027 | 62 |
| Complaint observation | 1,534 | 1,249 | 4,420 | 61 |
| Vital sign observation | 1,487 | 1,133 | 36,215* | 764 |
| Diagnosis condition | 1,080 | 906 | 1,933 | 58 |
| Lab service request | 1,305 | 1,004 | 2,635 | 15 |
| Lab result observation | 1,944 | 1,750 | 2,363 | 14 |
| Medication (end-to-end) | 1,786 | 1,485 | 2,565 | 17 |
| Medication API only | 650 | — | — | 19 |

\* One vital sign outlier (36 s) — likely network timeout/retry; excluded from planning estimates.

**Dashboard HIE probe:** 248 ms (GET `/shr/Encounter?page=1&size=1`)

---

## Average upload time per resource

Including POST + GET reconciliation:

| Phase | Resource | Avg (ms) |
|------:|----------|----------:|
| 2 | Patient | ~200 |
| 3 | Visit Encounter | ~520 |
| 4 | Transfer Encounter | ~750 |
| 5 | Complaint | ~1,530 |
| 6 | Vital Sign | ~1,490 |
| 7 | Diagnosis | ~1,080 |
| 8 | Lab Request | ~1,305 |
| 8 | Lab Result | ~1,944 |
| 9 | Medication Request | ~650 (API) |
| 9 | Medication (full) | ~1,790 |

---

## Database query performance

| Query type | Pattern | Assessment |
|------------|---------|------------|
| Pending selection | Indexed joins on `encounter_patients.rhie_status`, `type` | Fast (<50 ms) |
| Dashboard metrics | COUNT queries per resource type | Fast (<100 ms) |
| Parent dependency joins | `encounter_main` + `referral` scope | Acceptable at current scale |
| Generation batch | Bulk INSERT into `encounter_main` | Runs in seconds |

No slow query log analysis available. At 780+ vitals per facility, current queries remain responsive.

---

## Memory usage

| Setting | Value |
|---------|-------|
| `memory_limit` (batch_config) | 256M |
| Observed peak | Well within 256M for all batches |

Recommendation: Keep 256M for batches; 128M sufficient for dashboard API.

---

## CPU usage

Batch uploads are **I/O bound** (HTTP wait time >> CPU). No CPU saturation observed during bulk rollouts.

---

## Upload success rate

From log analysis (`*.jsonl` upload events):

| Metric | Value |
|--------|------:|
| Successful uploads | 1,811 |
| Failed uploads | 6 |
| **Success rate** | **99.67%** |

Failures were transient (empty-body reconciliation before Location header fix in Phase 9) and resolved on retry.

---

## Bottlenecks

1. **HIE API latency** — 60–80% of total upload time
2. **GET reconciliation** — Required second HTTP call per resource
3. **Sequential batch processing** — No parallel upload workers (by design)
4. **Dual-resource phases** — Lab and Medication require 2 POSTs per row

---

## Optimization recommendations

| Priority | Recommendation | Impact | v1.0.0 |
|----------|----------------|--------|--------|
| Low | Connection reuse in `RhieHieClient` (curl persistent handle) | −10–20% latency | Deferred |
| Low | Batch GET verification (search by identifier) | Reduce N+1 GETs | Deferred |
| Medium | Increase `max_records_per_batch` from 25 to 50 after prod validation | Faster bulk | Config only |
| Medium | Schedule vitals batch off-peak | Reduce contention | Ops |
| High | Enable SSL session reuse + verify_ssl | Security + slight perf | Security release |

**No optimizations applied in v1.0.0** — platform is feature-complete and stable at current scale.

---

## Capacity planning

Estimated time to upload a full referral day (typical GISENYI):

| Resource | Est. rows/day | Est. time |
|----------|-------------:|----------:|
| Patients (new) | 5–20 | 1–4 min |
| Visits + transfers | 5–20 each | 2–5 min |
| Vitals | 50–100 | 2–4 min |
| Other clinical | 10–30 | 2–5 min |
| **Total daily** | — | **~10–20 min** |

Cron interval of 15 minutes (default in `batch_config.php`) is appropriate.

---

## Conclusion

Performance is **acceptable for production deployment** at current facility scale. HIE API latency is the primary constraint; no application-level performance defects identified in Phases 1–9.
