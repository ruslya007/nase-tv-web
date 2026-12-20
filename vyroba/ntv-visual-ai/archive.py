"""Local content-addressed archive. Import never grants editorial approval.

Claude 0.4.10: atomic import (temp file + os.replace), streamed hashing, metadata conflicts
are reported instead of silently dropped, and an explicit editorial approval/rejection with
an append-only audit log. Nothing here confirms rights automatically.
"""
import datetime as dt
import hashlib
import json
import os
import sqlite3
from pathlib import Path

MEDIA = (".png", ".jpg", ".jpeg", ".webp", ".mp4")
MAX_BYTES = 512 * 1024 * 1024


def _sha256(path):
    h = hashlib.sha256()
    with open(path, "rb") as f:
        for block in iter(lambda: f.read(1 << 20), b""):
            h.update(block)
    return h.hexdigest()


def _now():
    return dt.datetime.now(dt.timezone.utc).isoformat(timespec="seconds")


class Archive:
    def __init__(self, root):
        self.root = Path(root).resolve()
        self.root.mkdir(parents=True, exist_ok=True)
        self.db = sqlite3.connect(self.root / "catalog.sqlite3")
        self.db.execute("CREATE TABLE IF NOT EXISTS assets (id TEXT PRIMARY KEY, file TEXT NOT NULL, metadata TEXT NOT NULL)")
        # append-only: kód nikdy neprovádí UPDATE ani DELETE nad audit
        self.db.execute("CREATE TABLE IF NOT EXISTS audit (n INTEGER PRIMARY KEY AUTOINCREMENT, ts TEXT NOT NULL, id TEXT NOT NULL, action TEXT NOT NULL, reviewer TEXT, detail TEXT NOT NULL)")
        # 0.4.13: použití obrázků ve zprávách (proti opakování stejného obrázku napříč zprávami)
        self.db.execute("CREATE TABLE IF NOT EXISTS uses (id TEXT NOT NULL, item TEXT NOT NULL, ts REAL NOT NULL, PRIMARY KEY (id, item))")
        self.db.execute("CREATE TRIGGER IF NOT EXISTS audit_no_update BEFORE UPDATE ON audit BEGIN SELECT RAISE(ABORT,'audit is append-only'); END")
        self.db.execute("CREATE TRIGGER IF NOT EXISTS audit_no_delete BEFORE DELETE ON audit BEGIN SELECT RAISE(ABORT,'audit is append-only'); END")
        self.db.commit()
        self.last_conflict = None

    def close(self):
        self.db.close()

    def _log(self, digest, action, reviewer, detail):
        self.db.execute("INSERT INTO audit (ts,id,action,reviewer,detail) VALUES (?,?,?,?,?)",
                        (_now(), digest, action, reviewer, json.dumps(detail, ensure_ascii=False)))

    def ingest(self, source, metadata):
        source = Path(source)
        ext = source.suffix.lower()
        if ext not in MEDIA:
            raise ValueError("Unsupported media")
        if source.is_symlink() or not source.is_file():
            raise ValueError("Not a regular file")
        size = source.stat().st_size
        if size == 0:
            raise ValueError("Empty media")
        if size > MAX_BYTES:
            raise ValueError("Media too large")
        digest = _sha256(source)
        rel = "objects/" + digest + ext
        dest = self.root / rel
        dest.parent.mkdir(exist_ok=True)
        if dest.exists():
            if _sha256(dest) != digest:
                raise ValueError("Archive corruption")
        else:
            tmp = dest.with_name(dest.name + ".part%d" % os.getpid())
            try:
                with open(source, "rb") as src, open(tmp, "xb") as out:
                    for block in iter(lambda: src.read(1 << 20), b""):
                        out.write(block)
                    out.flush()
                    os.fsync(out.fileno())
                if _sha256(tmp) != digest:
                    raise ValueError("Source changed during import")
                os.replace(tmp, dest)
            finally:
                if tmp.exists():
                    tmp.unlink()
        meta = dict(metadata)
        meta.update(rights_verified=False, review_required=True)
        self.last_conflict = None
        with self.db:
            row = self.db.execute("SELECT metadata FROM assets WHERE id=?", (digest,)).fetchone()
            if row is None:
                self.db.execute("INSERT INTO assets VALUES (?,?,?)", (digest, rel, json.dumps(meta, ensure_ascii=False)))
                self._log(digest, "import", None, {"category": meta.get("category"), "kind": meta.get("kind")})
            else:
                old = json.loads(row[0])
                keys = ("category", "topic", "kind", "positive", "seed", "checkpoint")
                diff = {k: [old.get(k), meta.get(k)] for k in keys if old.get(k) != meta.get(k)}
                if diff:
                    # stejné bajty, jiná metadata: ponechat původní, nahlásit a zapsat do auditu
                    self.last_conflict = diff
                    self._log(digest, "import-conflict", None, diff)
        return digest

    def get(self, digest):
        row = self.db.execute("SELECT id,file,metadata FROM assets WHERE id=?", (digest,)).fetchone()
        if row is None:
            raise KeyError(digest)
        return dict(json.loads(row[2]), id=row[0], file=row[1])

    def _store(self, digest, meta):
        self.db.execute("UPDATE assets SET metadata=? WHERE id=?", (json.dumps(meta, ensure_ascii=False), digest))

    def approve(self, digest, reviewer, license, rights_confirmed, credit=None, note="", allow_rejected=False):
        """Editorial approval. Requires a named reviewer, a license text and an explicit rights confirmation."""
        if rights_confirmed is not True:
            raise ValueError("Rights must be confirmed explicitly by the reviewer")
        if not (isinstance(reviewer, str) and reviewer.strip()):
            raise ValueError("Reviewer name required")
        if not (isinstance(license, str) and license.strip()):
            raise ValueError("License text required")
        meta = self.get(digest)
        meta.pop("id"), meta.pop("file")
        if meta.get("rejected") and not allow_rejected:
            raise ValueError("Asset was rejected; import a new version instead")
        meta.pop("rejected", None)
        generated = bool(meta.get("checkpoint") or meta.get("seed") is not None)
        if generated and "AI" not in str(meta.get("kind", "")):
            raise ValueError("Generated asset must keep the ILUSTRACE AI label")
        if meta.get("broadcast_ok") is False:
            # 0.4.11: např. FLUX.1 dev (nekomerční licence) – jen pro test, do vysílání nelze schválit
            raise ValueError("Model license does not allow broadcast use: " + str(meta.get("model_license")))
        meta.update(rights_verified=True, review_required=False, license=license.strip(),
                    reviewed_by=reviewer.strip(), reviewed_at=_now())
        if credit:
            meta["credit"] = credit.strip()
        if not str(meta.get("credit", "")).strip():
            raise ValueError("Credit required")
        with self.db:
            self._store(digest, meta)
            self._log(digest, "approve", reviewer.strip(), {"license": meta["license"], "credit": meta["credit"], "note": note})
        return meta

    def reject(self, digest, reviewer, reason):
        if not (isinstance(reviewer, str) and reviewer.strip()) or not (isinstance(reason, str) and reason.strip()):
            raise ValueError("Reviewer and reason required")
        meta = self.get(digest)
        meta.pop("id"), meta.pop("file")
        meta.update(rights_verified=False, review_required=True, rejected=True,
                    reviewed_by=reviewer.strip(), reviewed_at=_now())
        with self.db:
            self._store(digest, meta)
            self._log(digest, "reject", reviewer.strip(), {"reason": reason})
        return meta

    def audit(self, digest=None):
        q = "SELECT ts,id,action,reviewer,detail FROM audit" + (" WHERE id=?" if digest else "") + " ORDER BY n"
        return [dict(ts=r[0], id=r[1], action=r[2], reviewer=r[3], detail=json.loads(r[4]))
                for r in self.db.execute(q, (digest,) if digest else ())]

    def record_use(self, digest, item):
        """Zapíše použití obrázku ve zprávě (stejná zpráva se počítá jednou)."""
        import time
        with self.db:
            self.db.execute("INSERT OR IGNORE INTO uses VALUES (?,?,?)", (digest, str(item), time.time()))

    def uses(self, digest, days=30, exclude_item=None):
        import time
        q = "SELECT COUNT(*) FROM uses WHERE id=? AND ts>=?" + (" AND item<>?" if exclude_item else "")
        args = (digest, time.time() - days * 86400) + ((str(exclude_item),) if exclude_item else ())
        return self.db.execute(q, args).fetchone()[0]

    def search(self, category=None, topic=None, pending=None):
        rows = []
        for digest, file, raw in self.db.execute("SELECT id,file,metadata FROM assets ORDER BY id"):
            m = json.loads(raw)
            if category is not None and m.get("category") != category:
                continue
            if topic is not None and m.get("topic") != topic:
                continue
            if pending is True and (not m.get("review_required") or m.get("rejected")):
                continue
            rows.append(dict(m, id=digest, file=file))
        return rows
