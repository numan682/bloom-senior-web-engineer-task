"""Survey follow-up for Bloom Home Services.

Reads survey_responses.csv and writes:
  output/summary.csv              NPS, CSAT and response count per support partner, plus overall
  output/tickets.csv              responses that need a follow-up ticket, with the reason
  output/sms_list.csv             clients who should get an SMS reminder
  output/data_quality_report.csv  every row dropped, changed or excluded, and why

Runs in dry-run mode by default: it prints the SMS it would send and sends nothing.

Usage:
  python3 survey_followup.py [--input survey_responses.csv] [--out output] [--today 2026-12-01] [--send]
"""

import argparse
import csv
import re
import sys
from collections import defaultdict
from datetime import date, datetime
from pathlib import Path

DATE_FORMATS = ("%Y-%m-%d", "%d/%m/%Y", "%Y/%m/%d")
YES = {"y", "yes", "true", "1"}
NO = {"n", "no", "false", "0", ""}
SMS_COOLDOWN_DAYS = 7
MIN_DAYS_SINCE_SURVEY = 3


class Report:
    """Collects the data quality issues as we go."""

    def __init__(self):
        self.rows = []

    def add(self, response_id, client_id, action, field, detail):
        self.rows.append(
            {
                "response_id": response_id,
                "client_id": client_id,
                "action": action,
                "field": field,
                "detail": detail,
            }
        )


def parse_date(value):
    value = (value or "").strip()
    if not value:
        return None
    for fmt in DATE_FORMATS:
        try:
            return datetime.strptime(value, fmt).date()
        except ValueError:
            pass
    raise ValueError(f"unrecognised date '{value}'")


def parse_score(value, low, high):
    """Returns an int score, None if blank, or raises ValueError if it isn't a valid score."""
    value = (value or "").strip()
    if value == "" or value.upper() == "N/A":
        return None
    number = float(value)
    if not number.is_integer() or not low <= number <= high:
        raise ValueError(f"'{value}' is not a whole number from {low} to {high}")
    return int(number)


def parse_flag(value):
    value = (value or "").strip().lower()
    if value in YES:
        return True
    if value in NO:
        return False
    raise ValueError(f"unrecognised yes/no value '{value}'")


def normalise_mobile(value):
    """Returns an Australian mobile in +614XXXXXXXX format, or None."""
    digits = re.sub(r"\D", "", value or "")
    if len(digits) == 11 and digits.startswith("61"):
        digits = "0" + digits[2:]
    elif len(digits) == 9 and digits.startswith("4"):
        digits = "0" + digits
    if re.fullmatch(r"04\d{8}", digits):
        return "+61" + digits[1:]
    return None


def clean_name(value):
    """'  PRIYA NAIR ' and 'ben archer' become 'Priya Nair' and 'Ben Archer'."""
    return " ".join(value.split()).title()


def load(path, report):
    """Reads the CSV, cleans each row and returns the clean rows. Bad rows are reported, not silently dropped."""
    rows = []
    seen = {}
    total = 0
    with open(path, newline="", encoding="utf-8-sig") as f:
        for line_no, raw in enumerate(csv.DictReader(f), start=2):
            total += 1
            rid = (raw.get("response_id") or "").strip()
            cid = (raw.get("client_id") or "").strip()

            # Exact duplicate rows (same response exported twice).
            key = tuple(raw.values())
            if rid in seen:
                if seen[rid] == key:
                    report.add(rid, cid, "dropped", "response_id", f"exact duplicate of an earlier row (CSV line {line_no})")
                else:
                    report.add(rid, cid, "dropped", "response_id", f"response_id used twice with different data (CSV line {line_no}); kept the first")
                continue
            seen[rid] = key

            row = {"response_id": rid, "client_id": cid, "line": line_no}
            row["client_name"] = " ".join(raw["client_name"].split())

            for field in ("support_partner", "region"):
                cleaned = clean_name(raw[field])
                if cleaned != raw[field]:
                    report.add(rid, cid, "changed", field, f"'{raw[field]}' -> '{cleaned}'")
                row[field] = cleaned

            try:
                row["nps"] = parse_score(raw["nps_score"], 0, 10)
                if raw["nps_score"].strip().upper() == "N/A":
                    report.add(rid, cid, "changed", "nps_score", "'N/A' treated as no NPS answer")
            except ValueError as e:
                report.add(rid, cid, "excluded", "nps_score", f"{e}; NPS left out of the calculations for this response")
                row["nps"] = None

            try:
                row["csat"] = parse_score(raw["csat_score"], 1, 5)
                if row["csat"] is not None and raw["csat_score"].strip() != str(row["csat"]):
                    report.add(rid, cid, "changed", "csat_score", f"'{raw['csat_score']}' -> {row['csat']}")
            except ValueError as e:
                report.add(rid, cid, "excluded", "csat_score", f"{e}; CSAT left out for this response")
                row["csat"] = None

            try:
                row["completed"] = parse_flag(raw["survey_completed"])
            except ValueError as e:
                report.add(rid, cid, "excluded", "survey_completed", str(e))
                row["completed"] = False
            if not row["completed"] and (row["nps"] is not None or row["csat"] is not None):
                report.add(rid, cid, "changed", "survey_completed", "marked N but has scores; treated as completed")
                row["completed"] = True
            for field, label in (("nps", "nps_score"), ("csat", "csat_score")):
                if row["completed"] and row[field] is None and raw[label].strip() == "":
                    report.add(rid, cid, "excluded", label, "completed survey with this score blank; left out of that score only")

            try:
                row["opt_out"] = parse_flag(raw["sms_opt_out"])
                if raw["sms_opt_out"].strip() not in ("Y", "N", ""):
                    report.add(rid, cid, "changed", "sms_opt_out", f"'{raw['sms_opt_out']}' -> {'Y' if row['opt_out'] else 'N'}")
            except ValueError as e:
                report.add(rid, cid, "changed", "sms_opt_out", f"{e}; treated as opted out to be safe")
                row["opt_out"] = True

            try:
                row["sent_date"] = parse_date(raw["survey_sent_date"])
                if raw["survey_sent_date"].strip() and not re.fullmatch(r"\d{4}-\d{2}-\d{2}", raw["survey_sent_date"].strip()):
                    report.add(rid, cid, "changed", "survey_sent_date", f"'{raw['survey_sent_date']}' -> {row['sent_date']}")
            except ValueError as e:
                report.add(rid, cid, "excluded", "survey_sent_date", f"{e}; row can't be ordered or get an SMS")
                row["sent_date"] = None

            try:
                row["last_sms"] = parse_date(raw["last_sms_sent_date"])
            except ValueError as e:
                report.add(rid, cid, "excluded", "last_sms_sent_date", f"{e}; row won't get an SMS")
                row["last_sms"] = "invalid"

            row["mobile_raw"] = (raw["mobile"] or "").strip()
            row["mobile"] = normalise_mobile(row["mobile_raw"])
            row["comment"] = (raw.get("comment") or "").strip()
            rows.append(row)
    return rows, total


def latest_per_client(rows, report):
    """Keeps one row per client: the latest survey_sent_date, then the highest response_id."""
    by_client = defaultdict(list)
    for row in rows:
        by_client[row["client_id"]].append(row)

    latest = []
    for cid, group in by_client.items():
        group.sort(key=lambda r: (r["sent_date"] or date.min, r["response_id"]))
        keep = group[-1]
        for older in group[:-1]:
            report.add(older["response_id"], cid, "dropped", "client_id", f"older response; client counted once using {keep['response_id']}")
        latest.append(keep)
    return sorted(latest, key=lambda r: r["response_id"])


def nps(scores):
    if not scores:
        return ""
    promoters = sum(1 for s in scores if s >= 9)
    detractors = sum(1 for s in scores if s <= 6)
    return round(100 * (promoters - detractors) / len(scores), 1)


def csat_pct(scores):
    if not scores:
        return ""
    return round(100 * sum(1 for s in scores if s >= 4) / len(scores), 1)


def build_summary(clients):
    completed = [r for r in clients if r["completed"]]
    groups = defaultdict(list)
    for row in completed:
        groups[row["support_partner"]].append(row)

    out = []
    for name in sorted(groups) + ["Overall"]:
        group = completed if name == "Overall" else groups[name]
        nps_scores = [r["nps"] for r in group if r["nps"] is not None]
        csat_scores = [r["csat"] for r in group if r["csat"] is not None]
        out.append(
            {
                "support_partner": name,
                "responses": len(group),
                "nps_responses": len(nps_scores),
                "nps": nps(nps_scores),
                "csat_responses": len(csat_scores),
                "csat_pct_4_5": csat_pct(csat_scores),
            }
        )
    return out


def build_tickets(clients):
    tickets = []
    for row in clients:
        if not row["completed"]:
            continue
        reasons = []
        if row["nps"] is not None and row["nps"] <= 6:
            reasons.append(f"NPS {row['nps']} (detractor)")
        if row["csat"] is not None and row["csat"] <= 2:
            reasons.append(f"CSAT {row['csat']}")
        if reasons:
            tickets.append(
                {
                    "response_id": row["response_id"],
                    "client_id": row["client_id"],
                    "client_name": row["client_name"],
                    "support_partner": row["support_partner"],
                    "nps": "" if row["nps"] is None else row["nps"],
                    "csat": "" if row["csat"] is None else row["csat"],
                    "reason": "; ".join(reasons),
                    "comment": row["comment"],
                }
            )
    return tickets


def build_sms_list(clients, today, report):
    sms = []
    for row in clients:
        rid, cid = row["response_id"], row["client_id"]
        if row["completed"]:
            continue
        if row["opt_out"]:
            report.add(rid, cid, "excluded", "sms", "opted out of SMS")
            continue
        if row["mobile"] is None:
            report.add(rid, cid, "excluded", "sms", f"no valid Australian mobile ('{row['mobile_raw']}')")
            continue
        if row["last_sms"] == "invalid":
            continue
        if row["last_sms"] and (today - row["last_sms"]).days <= SMS_COOLDOWN_DAYS:
            report.add(rid, cid, "excluded", "sms", f"SMS already sent on {row['last_sms']} (within {SMS_COOLDOWN_DAYS} days)")
            continue
        if row["sent_date"] is None:
            continue
        if (today - row["sent_date"]).days < MIN_DAYS_SINCE_SURVEY:
            report.add(rid, cid, "excluded", "sms", f"survey only sent on {row['sent_date']} (less than {MIN_DAYS_SINCE_SURVEY} days ago)")
            continue
        sms.append({"client_id": cid, "client_name": row["client_name"], "mobile": row["mobile"]})

    # Several clients share a mobile number. Kept, because they are different clients, but flagged.
    by_mobile = defaultdict(list)
    for item in sms:
        by_mobile[item["mobile"]].append(item["client_id"])
    for mobile, ids in by_mobile.items():
        if len(ids) > 1:
            for cid in ids:
                report.add("", cid, "flagged", "mobile", f"{mobile} is shared by clients {', '.join(ids)}; check before sending")
    return sms


def write_csv(path, rows, fields):
    with open(path, "w", newline="", encoding="utf-8") as f:
        writer = csv.DictWriter(f, fieldnames=fields)
        writer.writeheader()
        writer.writerows(rows)


def send_sms(mobile, message):
    raise NotImplementedError("No SMS provider is connected. Add one here, with its API key read from an environment variable.")


def main(argv=None):
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("--input", default=Path(__file__).with_name("survey_responses.csv"), type=Path)
    parser.add_argument("--out", default=Path(__file__).with_name("output"), type=Path)
    parser.add_argument("--today", default="2026-12-01", help="date to treat as today (YYYY-MM-DD)")
    parser.add_argument("--send", action="store_true", help="actually send SMS (no provider connected, so this stops with an error)")
    args = parser.parse_args(argv)

    today = datetime.strptime(args.today, "%Y-%m-%d").date()
    report = Report()

    rows, total = load(args.input, report)
    clients = latest_per_client(rows, report)
    summary = build_summary(clients)
    tickets = build_tickets(clients)
    sms = build_sms_list(clients, today, report)

    args.out.mkdir(parents=True, exist_ok=True)
    write_csv(args.out / "summary.csv", summary, list(summary[0].keys()))
    write_csv(args.out / "tickets.csv", tickets, ["response_id", "client_id", "client_name", "support_partner", "nps", "csat", "reason", "comment"])
    write_csv(args.out / "sms_list.csv", sms, ["client_id", "client_name", "mobile"])
    write_csv(args.out / "data_quality_report.csv", report.rows, ["response_id", "client_id", "action", "field", "detail"])

    print(f"Today: {today}   Rows read: {total}   Clients: {len(clients)}")
    print()
    print("Summary")
    for s in summary:
        print(f"  {s['support_partner']:<12} responses={s['responses']:<3} NPS={s['nps']:<6} CSAT(4-5)={s['csat_pct_4_5']}%")
    print()
    print(f"Tickets: {len(tickets)}")
    print()
    print("Data quality")
    counts = defaultdict(int)
    for r in report.rows:
        counts[r["action"]] += 1
    for action in ("dropped", "changed", "excluded", "flagged"):
        print(f"  {action:<9} {counts[action]}")
    for r in report.rows:
        print(f"  {r['action']:<9} {r['response_id']:<6} {r['client_id']:<6} {r['field']:<18} {r['detail']}")
    print()

    message = "Hi {name}, Bloom Home Services here. We'd love your feedback - it takes 2 minutes. Reply STOP to opt out."
    if not args.send:
        print(f"DRY RUN: would send {len(sms)} SMS. Nothing was sent.")
        for item in sms:
            print(f"  -> {item['mobile']}  {item['client_name']}: " + message.format(name=item["client_name"].split()[0]))
        return 0

    for item in sms:
        send_sms(item["mobile"], message.format(name=item["client_name"].split()[0]))
    return 0


if __name__ == "__main__":
    sys.exit(main())
