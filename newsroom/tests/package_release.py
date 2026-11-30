#!/usr/bin/env python3
"""Deterministic, allowlisted, standalone WordPress plugin release candidate."""
import argparse
import hashlib
import json
import re
import subprocess
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
SOURCE = ROOT / "newsroom" / "v1"
FILES = (
    "archive.php", "conversion.php", "editorial.php", "feed-fetch.php",
    "fv-newsroom.php", "handoff.php", "live.js", "live.php", "media.php",
    "news.css", "operations.php", "pacing.php", "portal.php", "promote.php", "public-guard.php",
    "review.php", "rotation.php", "seo.php", "sources.php",
)
def sha(data):
    return hashlib.sha256(data).hexdigest()

def main():
    p = argparse.ArgumentParser()
    p.add_argument("--out", required=True, type=Path)
    p.add_argument("--extract-to", type=Path)
    args = p.parse_args()
    out = args.out
    out.mkdir(parents=True,exist_ok=True)
    head = subprocess.check_output(["git","rev-parse","HEAD"],cwd=ROOT,text=True).strip()
    sources = {}
    for name in FILES:
        path = SOURCE / name
        if not path.is_file() or path.is_symlink():
            raise RuntimeError("Missing or nonregular runtime file: " + name)
        data = path.read_bytes()
        tracked = subprocess.check_output(["git","show",head+":newsroom/v1/"+name],cwd=ROOT)
        if data != tracked:
            raise RuntimeError("Runtime file differs from checked-out commit: "+name)
        sources[name] = data
    header = sources["fv-newsroom.php"].decode("utf-8")
    version = re.search(r"(?m)^\s*\*\s*Version:\s*([0-9]+\.[0-9]+\.[0-9]+)\s*$",header)
    if not version:
        raise RuntimeError("Plugin version missing")
    filename = "fv-newsroom-"+version.group(1)+".zip"
    archive = out / filename
    with zipfile.ZipFile(archive,"w",compression=zipfile.ZIP_DEFLATED,compresslevel=9) as z:
        for name in sorted(FILES):
            info = zipfile.ZipInfo("fv-newsroom/"+name,date_time=(1980,1,1,0,0,0))
            info.create_system=3
            info.external_attr=0o100644<<16
            info.compress_type=zipfile.ZIP_DEFLATED
            z.writestr(info,sources[name],compress_type=zipfile.ZIP_DEFLATED,compresslevel=9)
    manifest = {
        "schema":"fv-newsroom-release/1",
        "commit":head,"version":version.group(1),"archive":filename,
        "archive_sha256":sha(archive.read_bytes()),"runtime_files":{
            "fv-newsroom/"+name:sha(sources[name]) for name in sorted(FILES)
        },
        "status":"candidate_not_authorized_for_production",
    }
    with zipfile.ZipFile(archive) as z:
        if set(z.namelist()) != set(manifest["runtime_files"]) or len(z.namelist()) != len(FILES):
            raise RuntimeError("Archive allowlist mismatch")
        for name,digest in manifest["runtime_files"].items():
            if sha(z.read(name))!=digest:
                raise RuntimeError("Archive integrity mismatch")
        if args.extract_to:
            target=args.extract_to
            target.mkdir(parents=True,exist_ok=True)
            for name in manifest["runtime_files"]:
                destination=target / name
                destination.parent.mkdir(parents=True,exist_ok=True)
                destination.write_bytes(z.read(name))
    (out/"release-manifest.json").write_text(json.dumps(manifest,indent=2,sort_keys=True)+"\n",encoding="utf-8")
    print("RELEASE_PACKAGE "+json.dumps({"commit":head,"version":version.group(1),"files":len(FILES),"archive_sha256":manifest["archive_sha256"],"bytes":archive.stat().st_size}))
if __name__=="__main__":
    main()
