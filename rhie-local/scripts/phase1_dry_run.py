#!/usr/bin/env python3
"""
Phase 1 dry-run simulator — no database connection required.

Parses a MySQL dump and estimates rows that generate_encounters_batch.php
would produce after reset (referred patients, date >= cutover).

Usage:
  python3 rhie-local/scripts/phase1_dry_run.py db/gisenyi_198.sql
"""

from __future__ import annotations

import common.net
import common.clients
import common.http_session
import common.transport
import common.session
import re
import sys
from collections import defaultdict
from datetime import date, datetime
from typing import Any

CUTOVER = date(2026, 6, 28)
VITAL_IDS = {1, 2, 3, 8, 9, 11, 12, 20, 27, 28, 29, 30}
NCD_VITAL_IDS = {1, 2, 3, 5, 11, 12, 13, 15, 17, 20, 21}


def parse_date(val: str) -> date | None:
    val = val.strip().strip("'")
    if not val or val.upper() == "NULL":
        return None
    return datetime.strptime(val[:10], "%Y-%m-%d").date()


def parse_int(val: str) -> int | None:
    val = val.strip().strip("'")
    if not val or val.upper() == "NULL":
        return None
    return int(val)


def split_sql_row(row: str) -> list[str]:
    parts: list[str] = []
    cur: list[str] = []
    in_str = False
    escape = False
    for ch in row:
        if escape:
            cur.append(ch)
            escape = False
            continue
        if ch == "\\":
            cur.append(ch)
            escape = True
            continue
        if ch == "'":
            in_str = not in_str
            cur.append(ch)
            continue
        if ch == "," and not in_str:
            parts.append("".join(cur).strip())
            cur = []
            continue
        cur.append(ch)
    parts.append("".join(cur).strip())
    return parts


def load_insert_rows(path: str, table: str) -> list[list[str]]:
    pattern = re.compile(
        rf"INSERT INTO `{re.escape(table)}` \(([^)]+)\) VALUES\s*(.+?);",
        re.S | re.I,
    )
    rows: list[list[str]] = []
    with open(path, "r", encoding="utf-8", errors="replace") as fh:
        content = fh.read()
    for match in pattern.finditer(content):
        values_blob = match.group(2)
        row_chunks = re.findall(r"\(([^)]*(?:\([^)]*\)[^)]*)*)\)", values_blob)
        for chunk in row_chunks:
            rows.append(split_sql_row(chunk))
    return rows


def iter_mysql_rows(values_blob: str):
    """Yield row value strings from a MySQL VALUES clause."""
    i = 0
    n = len(values_blob)
    while i < n:
        while i < n and values_blob[i] not in "(":
            i += 1
        if i >= n:
            break
        i += 1  # skip '('
        depth = 1
        start = i
        in_str = False
        escape = False
        while i < n and depth > 0:
            ch = values_blob[i]
            if escape:
                escape = False
            elif ch == "\\":
                escape = True
            elif ch == "'":
                in_str = not in_str
            elif not in_str:
                if ch == "(":
                    depth += 1
                elif ch == ")":
                    depth -= 1
            i += 1
        if depth == 0:
            yield values_blob[start : i - 1]


def load_table(path: str, table: str, columns: list[str]) -> list[dict[str, Any]]:
    pattern = re.compile(
        rf"INSERT INTO `{re.escape(table)}` \(([^)]+)\) VALUES\s*(.+?);",
        re.S | re.I,
    )
    records: list[dict[str, Any]] = []
    with open(path, "r", encoding="utf-8", errors="replace") as fh:
        content = fh.read()
    for match in pattern.finditer(content):
        cols = [c.strip().strip("`") for c in match.group(1).split(",")]
        col_index = {name: idx for idx, name in enumerate(cols)}
        values_blob = match.group(2)
        for chunk in iter_mysql_rows(values_blob):
            vals = split_sql_row(chunk)
            rec = {}
            for col in columns:
                if col in col_index and col_index[col] < len(vals):
                    rec[col] = vals[col_index[col]]
            if rec:
                records.append(rec)
    return records


def upid_ok(upid: str) -> bool:
    upid = upid.strip().strip("'")
    return bool(upid) and not upid.startswith("UP")


def main() -> int:
    if len(sys.argv) < 2:
        print("Usage: phase1_dry_run.py <dump.sql>", file=sys.stderr)
        return 1

    dump = sys.argv[1]
    print(f"Phase 1 dry-run — cutover {CUTOVER}, dump: {dump}\n")

    referrals = load_table(
        dump,
        "referral",
        ["id", "client_id", "referral_date", "referral_reason_id", "deleted", "rhie_status"],
    )
    referred = {
        parse_int(r["client_id"])
        for r in referrals
        if parse_int(r.get("deleted", "0")) == 0 and parse_int(r["client_id"]) is not None
    }

    upid_rows = load_table(dump, "upid_patients", ["patient_id", "client_id", "upid"])
    upid_by_patient: dict[int, str] = {}
    for row in upid_rows:
        pid = parse_int(row["patient_id"])
        upid = row.get("upid", "").strip().strip("'")
        if pid is not None and upid_ok(upid):
            upid_by_patient[pid] = upid

    clientts = load_table(
        dump, "clientts", ["client_id", "date", "time", "rhie_status", "deleted"]
    )
    visits = []
    visit_keys = set()
    for row in clientts:
        cid = parse_int(row["client_id"])
        d = parse_date(row["date"])
        if cid is None or d is None or d < CUTOVER:
            continue
        if parse_int(row.get("deleted", "0")) != 0:
            continue
        if cid not in referred or cid not in upid_by_patient:
            continue
        key = (cid, d)
        if key not in visit_keys:
            visit_keys.add(key)
            visits.append(key)

    e_transfer = len(visits)  # one E_TRANSFER per visit group after visit gen marks rhie_status=1

    vital_sign = load_table(
        dump,
        "vital_sign",
        ["vital_sign_id", "patient_id", "vital_id", "date", "rhie_status"],
    )

    complaints = []
    complaint_seen = set()
    vitals_for_enc = []
    for row in vital_sign:
        pid = parse_int(row["patient_id"])
        vid = parse_int(row["vital_id"])
        vsid = parse_int(row["vital_sign_id"])
        d = parse_date(row["date"])
        if pid is None or d is None or d < CUTOVER or pid not in referred:
            continue
        if pid not in upid_by_patient:
            continue
        if vid == 9:
            upid = upid_by_patient[pid]
            if upid not in complaint_seen:
                complaint_seen.add(upid)
                complaints.append((pid, d, vsid))
        if vid in VITAL_IDS and vid != 9:
            vitals_for_enc.append((pid, d, vsid))

    vital_main_keys = {(pid, d) for pid, d, _ in vitals_for_enc}
    vital_enc_rows = len(vitals_for_enc)

    diag_client = load_table(
        dump,
        "diag_client",
        ["id", "client_id", "diag_id", "date", "rhie_status", "deleted", "reference_reason"],
    )
    diags = load_table(dump, "diags", ["id", "english"])
    diag_len: dict[int, int] = {}
    for drow in diags:
        did = parse_int(drow["id"])
        eng = drow.get("english", "").strip().strip("'")
        if did is not None:
            diag_len[did] = len(eng or "")

    diag_by_client: dict[int, tuple[date, int]] = {}
    for row in diag_client:
        cid = parse_int(row["client_id"])
        d = parse_date(row["date"])
        sid = parse_int(row["id"])
        did = parse_int(row["diag_id"])
        if cid is None or d is None or d < CUTOVER or cid not in referred:
            continue
        if parse_int(row.get("deleted", "0")) != 0:
            continue
        ref = row.get("reference_reason", "NULL").strip().strip("'")
        if ref.upper() != "NULL" and ref != "":
            continue
        if cid not in upid_by_patient:
            continue
        length = diag_len.get(did or -1, 0)
        prev = diag_by_client.get(cid)
        if prev is None or length > prev[0]:
            diag_by_client[cid] = (length, sid, d)

    diagnostic_rows = len(diag_by_client)
    consultation_main = diagnostic_rows

    orders = load_table(
        dump,
        "orders",
        ["order_id", "client_id", "date", "type", "rhie_status", "deleted"],
    )
    lab_requests = []
    medicines = []
    for row in orders:
        cid = parse_int(row["client_id"])
        oid = parse_int(row["order_id"])
        d = parse_date(row["date"])
        otype = row.get("type", "").strip().strip("'")
        if cid is None or d is None or d < CUTOVER or cid not in referred:
            continue
        if parse_int(row.get("deleted", "0")) != 0:
            continue
        if cid not in upid_by_patient:
            continue
        if otype == "laboratoire":
            lab_requests.append((cid, d, oid))
        elif otype == "med":
            medicines.append((cid, d, oid))

    lab_results = load_table(
        dump, "lab_results", ["test_id", "client_id", "date", "rhie_status", "deleted"]
    )
    labs = []
    for row in lab_results:
        cid = parse_int(row["client_id"])
        tid = parse_int(row["test_id"])
        d = parse_date(row["date"])
        if cid is None or d is None or d < CUTOVER or cid not in referred:
            continue
        if parse_int(row.get("deleted", "0")) != 0:
            continue
        if cid not in upid_by_patient:
            continue
        labs.append((cid, d, tid))

    referral_enc = []
    for row in referrals:
        cid = parse_int(row["client_id"])
        rid = parse_int(row["id"])
        d = parse_date(row["referral_date"])
        reason = row.get("referral_reason_id", "NULL")
        if cid is None or rid is None or d is None or d < CUTOVER:
            continue
        if parse_int(row.get("deleted", "0")) != 0:
            continue
        if cid not in referred or cid not in upid_by_patient:
            continue
        if reason.strip().strip("'").upper() == "NULL" or reason.strip().strip("'") == "":
            continue
        referral_enc.append((cid, d, rid))

    encounter_main = {
        "VISIT_ENCOUNTER": len(visits),
        "E_TRANSFER": e_transfer,
        "encounter_vital": len(vital_main_keys),
        "consultation": consultation_main,
    }
    encounter_main_total = sum(encounter_main.values())

    encounter_patients = {
        "complaint": len(complaints),
        "vital_sign": vital_enc_rows,
        "diagnostic": diagnostic_rows,
        "lab_request": len(lab_requests),
        "lab": len(labs),
        "MEDICINE_ENCOUNTER": len(medicines),
        "referral": len(referral_enc),
    }
    encounter_patients_total = sum(encounter_patients.values())

    upload_estimate = {
        "Patient (Client Registry)": len(
            {cid for cid in referred if cid in upid_by_patient}
        ),
        "Visit Encounter": len(visits),
        "Transfer Encounter (E_TRANSFER)": e_transfer,
        "Complaint Observation": len(complaints),
        "Vital Sign Observation": vital_enc_rows,
        "Condition (Diagnostic)": diagnostic_rows,
        "Lab Request (ServiceRequest)": len(lab_requests),
        "Lab Result Observation": len(labs),
        "MedicationRequest": len(medicines),
        "Referral Encounter": len(referral_enc),
    }
    upload_total = sum(upload_estimate.values())

    print("=== EXPECTED encounter_main (after regeneration) ===")
    for k, v in encounter_main.items():
        print(f"  {k}: {v}")
    print(f"  TOTAL: {encounter_main_total}\n")

    print("=== EXPECTED encounter_patients (after regeneration) ===")
    for k, v in encounter_patients.items():
        print(f"  {k}: {v}")
    print(f"  TOTAL: {encounter_patients_total}\n")

    print("=== ESTIMATED HIE RESOURCES TO UPLOAD (post-regeneration, all phases) ===")
    for k, v in upload_estimate.items():
        print(f"  {k}: {v}")
    print(f"  TOTAL (includes registry + all resource types): {upload_total}\n")

    print("=== SCOPE ===")
    print(f"  Referred clients in dump: {len(referred)}")
    print(f"  Referred clients with eligible UPID: {len([c for c in referred if c in upid_by_patient])}")
    print(f"  Visits >= {CUTOVER} (referred): {len(visits)}")

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
