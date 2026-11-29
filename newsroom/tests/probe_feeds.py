#!/usr/bin/env python3
"""Read-only feed diagnostics. No article text, images, credentials or WP writes."""
import concurrent.futures as cf
import argparse
import time
import datetime as dt
import email.utils
import json
import subprocess
import urllib.error
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
MAX_BYTES = 2_000_000
ALLOWED = ("nasa.gov", "noaa.gov", "mit.edu", "usgs.gov", "ntsb.gov", "nsf.gov", "loc.gov")

def valid_url(url, domains=ALLOWED):
    try:
        p = urllib.parse.urlsplit(url)
        host = (p.hostname or "").lower()
        return p.scheme == "https" and not p.username and not p.password and p.port in (None,443) and any(host == d or host.endswith("." + d) for d in domains)
    except ValueError:
        return False

class SafeRedirect(urllib.request.HTTPRedirectHandler):
    max_redirections = 2
    max_repeats = 1
    def __init__(self, domain):
        self.domain = domain
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        if not valid_url(newurl, (self.domain,)):
            raise ValueError("redirect outside publisher HTTPS boundary")
        return super().redirect_request(req, fp, code, msg, headers, newurl)

def local(tag):
    return tag.rsplit("}", 1)[-1].lower()

def parse_time(s):
    if not s:
        return None
    try:
        parsed = email.utils.parsedate_to_datetime(s)
    except (TypeError, ValueError, OverflowError):
        try:
            parsed = dt.datetime.fromisoformat(s.replace("Z", "+00:00"))
        except ValueError:
            return None
    if parsed.tzinfo is None:
        return None
    return parsed.astimezone(dt.timezone.utc)

def inspect(raw, domain, now):
    if b"<!DOCTYPE" in raw.upper() or b"<!ENTITY" in raw.upper():
        raise ValueError("DTD/entity declarations refused")
    root = ET.fromstring(raw)
    if local(root.tag) not in ("rss","feed","rdf"):
        raise ValueError("response is not RSS or Atom")
    entries = [e for e in root.iter() if local(e.tag) in ("item","entry")][:20]
    dated = recent = approved_links = 0
    for e in entries:
        date = None
        link = ""
        for child in e:
            tag = local(child.tag)
            if tag in ("pubdate","published","date","updated") and date is None:
                date = parse_time(child.text)
            if tag == "link" and child.get("rel","alternate") == "alternate":
                link = child.get("href") or (child.text or "").strip()
        if date:
            dated += 1
        if valid_url(link,(domain,)):
            approved_links += 1
            if date and now-dt.timedelta(days=7) <= date <= now+dt.timedelta(minutes=5):
                recent += 1
    return {"parsed":True,"sampled":len(entries),"dated":dated,"source_domain_links":approved_links,"recent_candidates":recent}

def probe(pair, capture_dir=None):
    key, src = pair
    record = {"id":key,"checked_utc":dt.datetime.now(dt.timezone.utc).isoformat()}
    try:
        url = src["url"]
        if not valid_url(url,(src["domain"],)) or src["domain"] not in ALLOWED:
            raise ValueError("source not allowed")
        opener = urllib.request.build_opener(urllib.request.ProxyHandler({}), SafeRedirect(src["domain"]))
        req = urllib.request.Request(url,headers={"User-Agent":"FV-Newsroom-Feed-Health/1.0","Accept":"application/rss+xml, application/atom+xml, application/xml, text/xml"})
        with opener.open(req,timeout=12) as response:
            record["http_status"] = response.status
            if not valid_url(response.geturl(),(src["domain"],)):
                raise ValueError("final URL outside configured source domain")
            raw = response.read(MAX_BYTES+1)
        if len(raw) > MAX_BYTES:
            raise ValueError("response exceeded size budget")
        record.update(inspect(raw,src["domain"],dt.datetime.now(dt.timezone.utc)))
        if capture_dir is not None:
            if not key.replace("-","").isalnum():
                raise ValueError("invalid source ID")
            (capture_dir / (key+".xml")).write_bytes(raw)
    except urllib.error.HTTPError as ex:
        record.update(http_status=ex.code,parsed=False,error="HTTPError")
    except Exception as ex:
        record.update(parsed=False,error=type(ex).__name__)
    return record

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--capture-dir', type=Path, default=None)
    opts = parser.parse_args()
    if opts.capture_dir is not None:
        opts.capture_dir.mkdir(mode=0o700, parents=True, exist_ok=True)
    # Read the actual committed registry, not a duplicated list of endpoint strings.
    registry = json.loads(subprocess.check_output(["php","-r","define('ABSPATH',1); require 'newsroom/v1/sources.php'; echo json_encode(fvn_source_registry());"],cwd=ROOT,text=True))
    # Probe each publisher serially. Stop its entire group at the first rate limit
    # or service-unavailable response rather than immediately trying sibling URLs.
    groups = {}
    for key, source in registry.items():
        if key in ("nasa-photojournal", "nasa-earth-photos"):
            continue
        groups.setdefault(source["domain"], []).append((key,source))
    def group_probe(group):
        results = []
        halted = False
        for pair in group:
            if halted:
                results.append({"id":pair[0],"parsed":False,"skipped":"publisher cooldown"})
                continue
            if results:
                time.sleep(5 if pair[1]["domain"]=="loc.gov" else 2)
            result = probe(pair,opts.capture_dir)
            results.append(result)
            halted = result.get("http_status") in (429,503)
        return results
    with cf.ThreadPoolExecutor(max_workers=4) as pool:
        rows = [row for group in pool.map(group_probe,groups.values()) for row in group]
    for key in ("nasa-photojournal","nasa-earth-photos"):
        if key in registry:
            rows.append({"id":key,"parsed":False,"skipped":"quarantine"})
    for row in rows:
        print("FEED_HEALTH "+json.dumps(row,sort_keys=True),flush=True)
    print("FEED_SUMMARY "+json.dumps({"configured":len(rows),"tested":sum("skipped" not in r for r in rows),"skipped":sum("skipped" in r for r in rows),"parsed":sum(r["parsed"] for r in rows),"recent_candidates":sum(r.get("recent_candidates",0) for r in rows)}))
    # External health is informational; an outage must not masquerade as a test failure
    # or release approval. Runtime WordPress parsing and usage terms remain separate.
if __name__ == "__main__":
    main()
