"""Local content-addressed archive. Import never grants editorial approval."""
import hashlib
import json
import sqlite3
from pathlib import Path

class Archive:
    def __init__(self,root):
        self.root=Path(root).resolve()
        self.root.mkdir(parents=True,exist_ok=True)
        self.db=sqlite3.connect(self.root/"catalog.sqlite3")
        self.db.execute("CREATE TABLE IF NOT EXISTS assets (id TEXT PRIMARY KEY, file TEXT NOT NULL, metadata TEXT NOT NULL)")
    def close(self):
        self.db.close()
    def ingest(self,source,metadata):
        source=Path(source)
        ext=source.suffix.lower()
        if ext not in (".png",".jpg",".jpeg",".webp",".mp4"):
            raise ValueError("Unsupported media")
        data=source.read_bytes()
        if not data:raise ValueError("Empty media")
        digest=hashlib.sha256(data).hexdigest()
        rel="objects/"+digest+ext
        dest=self.root/rel
        dest.parent.mkdir(exist_ok=True)
        try:
            with dest.open("xb") as f:f.write(data)
        except FileExistsError:
            if hashlib.sha256(dest.read_bytes()).hexdigest()!=digest:raise ValueError("Archive corruption")
        meta=dict(metadata)
        meta.update(rights_verified=False,review_required=True)
        with self.db:
            self.db.execute("INSERT OR IGNORE INTO assets VALUES (?,?,?)",(digest,rel,json.dumps(meta,ensure_ascii=False)))
        return digest
    def search(self,category=None,topic=None):
        rows=[]
        for digest,file,raw in self.db.execute("SELECT id,file,metadata FROM assets ORDER BY id"):
            m=json.loads(raw)
            if category is not None and m.get("category")!=category:continue
            if topic is not None and m.get("topic")!=topic:continue
            rows.append(dict(m,id=digest,file=file))
        return rows
