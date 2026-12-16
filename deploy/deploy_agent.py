#!/usr/bin/env python3
"""AngkasaBooth Deploy Agent (Python stdlib saja).

Menerima request dari Bot Telegram (GAS) lewat nginx, lalu menjalankan deploy.sh
secara asinkron. Kontrak API mengikuti PRD bagian 9.

  POST /deploy-hook                  -> mulai deploy (202/401/409/422/429)
  GET  /deploy-hook/status/<job_id>  -> status job ("latest" = job terakhir)
"""
import hmac
import json
import os
import re
import signal
import subprocess
import sys
import threading
import time
import uuid
from collections import OrderedDict
from datetime import datetime, timezone
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

TOKEN = os.environ.get("DEPLOY_TOKEN", "")
HOST = os.environ.get("AGENT_HOST", "127.0.0.1")
PORT = int(os.environ.get("AGENT_PORT", "9100"))
STATE_DIR = os.environ.get("STATE_DIR", "/var/lib/angkasabooth-deploy")
DEPLOY_SCRIPT = os.environ.get("DEPLOY_SCRIPT", "/opt/angkasabooth-deploy/deploy.sh")
GLOBAL_LOG = os.environ.get("DEPLOY_LOG", "/var/log/angkasabooth-deploy.log")
TIMEOUT = int(os.environ.get("DEPLOY_TIMEOUT", "900"))            # 15 menit (FR-11)
RATE_LIMIT = int(os.environ.get("RATE_LIMIT_SECONDS", "120"))     # 1 deploy / 2 menit / chat
ALLOWED = {c.strip() for c in os.environ.get("ALLOWED_CHAT_IDS", "").split(",") if c.strip()}

ENVIRONMENTS = {"staging", "production"}
MAX_HISTORY = 20
MAX_BODY = 4096
LOG_DIR = os.path.join(STATE_DIR, "logs")
JOBS_FILE = os.path.join(STATE_DIR, "jobs.json")

lock = threading.Lock()
jobs = OrderedDict()          # job_id -> dict
request_index = {}            # request_id -> job_id (idempoten bila bot retry)
last_request = {}             # chat_id -> epoch deploy terakhir yang diterima
current_job_id = None


def now_iso():
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def log(msg):
    sys.stderr.write("[agent] %s\n" % msg)
    sys.stderr.flush()


def scrub(text):
    return text.replace(TOKEN, "***") if TOKEN else text


def save_jobs():
    """Dipanggil saat memegang lock."""
    tmp = JOBS_FILE + ".tmp"
    with open(tmp, "w") as f:
        json.dump(list(jobs.values()), f)
    os.replace(tmp, JOBS_FILE)


def load_jobs():
    if not os.path.exists(JOBS_FILE):
        return
    try:
        with open(JOBS_FILE) as f:
            data = json.load(f)
    except Exception as exc:  # file rusak jangan menjatuhkan agent
        log("jobs.json tidak terbaca: %s" % exc)
        return
    for job in data:
        if job.get("status") in ("queued", "running"):
            job["status"] = "unknown"          # agent restart saat job berjalan
            job["finished_at"] = job.get("finished_at") or now_iso()
        jobs[job["job_id"]] = job
        if job.get("request_id"):
            request_index[job["request_id"]] = job["job_id"]
    with lock:
        save_jobs()


def trim_history():
    """Dipanggil saat memegang lock."""
    while len(jobs) > MAX_HISTORY:
        old_id = next(iter(jobs))
        if old_id == current_job_id:
            break
        old = jobs.pop(old_id)
        request_index.pop(old.get("request_id"), None)
        try:
            os.remove(os.path.join(LOG_DIR, old_id + ".log"))
        except OSError:
            pass


def log_tail(job_id, lines=3):
    path = os.path.join(LOG_DIR, job_id + ".log")
    try:
        with open(path, "rb") as f:
            f.seek(0, os.SEEK_END)
            size = f.tell()
            f.seek(max(0, size - 4096))
            text = f.read().decode("utf-8", errors="replace")
    except OSError:
        return ""
    rows = [r[:300] for r in text.splitlines() if r.strip()][-lines:]
    return scrub("\n".join(rows))


def public_view(job):
    return {
        "job_id": job["job_id"],
        "environment": job["environment"],
        "status": job["status"],
        "started_at": job.get("started_at"),
        "finished_at": job.get("finished_at"),
        "exit_code": job.get("exit_code"),
        "commit": job.get("commit"),
        "branch": job.get("branch"),
        "log_tail": log_tail(job["job_id"]),
    }


def run_job(job_id):
    global current_job_id
    with lock:
        job = jobs[job_id]
        job["status"] = "running"
        job["started_at"] = now_iso()
        save_jobs()

    log_path = os.path.join(LOG_DIR, job_id + ".log")
    exit_code = 1
    try:
        with open(log_path, "wb") as lf:
            proc = subprocess.Popen(
                [DEPLOY_SCRIPT, job["environment"]],
                stdout=lf,
                stderr=subprocess.STDOUT,
                stdin=subprocess.DEVNULL,
                start_new_session=True,
            )
            try:
                exit_code = proc.wait(timeout=TIMEOUT)
            except subprocess.TimeoutExpired:
                os.killpg(proc.pid, signal.SIGKILL)
                proc.wait()
                exit_code = 124
                lf.write(("\n[agent] timeout setelah %d detik, proses dihentikan\n" % TIMEOUT).encode())
    except Exception as exc:
        exit_code = 1
        with open(log_path, "ab") as lf:
            lf.write(("\n[agent] gagal menjalankan deploy.sh: %s\n" % exc).encode())

    try:
        with open(log_path, "rb") as f:
            full = f.read().decode("utf-8", errors="replace")
    except OSError:
        full = ""
    commit = re.search(r"^COMMIT=([0-9a-f]{7,40})$", full, re.M)
    branch = re.search(r"^BRANCH=([\w./-]+)$", full, re.M)

    with lock:
        job["exit_code"] = exit_code
        job["status"] = "success" if exit_code == 0 else "failed"
        job["finished_at"] = now_iso()
        if commit:
            job["commit"] = commit.group(1)
        if branch:
            job["branch"] = branch.group(1)
        current_job_id = None
        save_jobs()

    try:
        with open(GLOBAL_LOG, "a") as g:
            g.write("=== %s job=%s env=%s by=%s chat=%s status=%s exit=%s commit=%s ===\n%s\n"
                    % (job["finished_at"], job_id, job["environment"], job["requested_by"],
                       job["chat_id"], job["status"], exit_code, job.get("commit", "-"), scrub(full)))
    except OSError as exc:
        log("tidak bisa menulis %s: %s" % (GLOBAL_LOG, exc))


class Handler(BaseHTTPRequestHandler):
    server_version = "AngkasaDeploy"

    def log_message(self, fmt, *args):
        sys.stderr.write("[http] %s %s\n" % (self.client_address[0], fmt % args))

    def _send(self, code, body):
        data = json.dumps(body).encode()
        self.send_response(code)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()
        self.wfile.write(data)

    def _authed(self):
        got = self.headers.get("X-Deploy-Token", "")
        return hmac.compare_digest(got.encode(), TOKEN.encode())

    def do_POST(self):
        global current_job_id
        path = self.path.split("?")[0].rstrip("/")
        if path != "/deploy-hook":
            return self._send(404, {"error": "not_found"})
        if not self._authed():
            return self._send(401, {"error": "unauthorized"})

        try:
            length = int(self.headers.get("Content-Length") or 0)
        except ValueError:
            length = 0
        if length <= 0 or length > MAX_BODY:
            return self._send(422, {"error": "invalid_body"})
        try:
            data = json.loads(self.rfile.read(length))
            if not isinstance(data, dict):
                raise ValueError
        except ValueError:
            return self._send(422, {"error": "invalid_body"})

        env = data.get("environment")
        if env not in ENVIRONMENTS:
            return self._send(422, {"error": "invalid_environment"})

        chat_id = str(data.get("chat_id", ""))
        requested_by = str(data.get("requested_by", ""))
        request_id = str(data.get("request_id", ""))[:64]
        if not re.fullmatch(r"-?\d{1,20}", chat_id) or chat_id not in ALLOWED:
            return self._send(401, {"error": "unauthorized"})
        if not re.fullmatch(r"\d{1,20}", requested_by):
            requested_by = "unknown"

        with lock:
            existing = request_index.get(request_id) if request_id else None
            if existing and existing in jobs:
                return self._send(202, {"job_id": existing, "status": jobs[existing]["status"]})
            if current_job_id:
                return self._send(409, {"error": "busy", "job_id": current_job_id})
            wait = RATE_LIMIT - (time.time() - last_request.get(chat_id, 0))
            if wait > 0:
                return self._send(429, {"error": "rate_limited", "retry_after": int(wait) + 1})

            job_id = "%s-%s" % (datetime.now(timezone.utc).strftime("%Y%m%d-%H%M%S"), uuid.uuid4().hex[:6])
            jobs[job_id] = {
                "job_id": job_id,
                "environment": env,
                "status": "queued",
                "requested_by": requested_by,
                "chat_id": chat_id,
                "request_id": request_id,
                "created_at": now_iso(),
                "started_at": None,
                "finished_at": None,
                "exit_code": None,
            }
            if request_id:
                request_index[request_id] = job_id
            last_request[chat_id] = time.time()
            current_job_id = job_id
            trim_history()
            save_jobs()

        threading.Thread(target=run_job, args=(job_id,), daemon=True).start()
        log("job %s (%s) diterima dari chat %s" % (job_id, env, chat_id))
        return self._send(202, {"job_id": job_id, "status": "queued"})

    def do_GET(self):
        path = self.path.split("?")[0].rstrip("/")
        m = re.fullmatch(r"/deploy-hook/status/([A-Za-z0-9_-]{1,64})", path)
        if not m:
            return self._send(404, {"error": "not_found"})
        if not self._authed():
            return self._send(401, {"error": "unauthorized"})
        job_id = m.group(1)
        with lock:
            if job_id == "latest":
                job = dict(next(reversed(jobs.values()))) if jobs else None
            else:
                job = dict(jobs[job_id]) if job_id in jobs else None
        if not job:
            return self._send(404, {"error": "not_found"})
        return self._send(200, public_view(job))


def main():
    if len(TOKEN) < 32:
        sys.exit("DEPLOY_TOKEN wajib diisi dan minimal 32 karakter")
    if not ALLOWED:
        sys.exit("ALLOWED_CHAT_IDS wajib diisi")
    os.makedirs(LOG_DIR, exist_ok=True)
    load_jobs()
    log("listen di %s:%d, allowlist %d chat" % (HOST, PORT, len(ALLOWED)))
    ThreadingHTTPServer((HOST, PORT), Handler).serve_forever()


if __name__ == "__main__":
    main()
