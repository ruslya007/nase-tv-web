"""Offline Czech topic routing and editorial prompts."""
import json
import re
import unicodedata
from pathlib import Path

def tokens(text):
    text=unicodedata.normalize("NFKD",text.lower())
    return set(re.findall(r"[a-z0-9]+","".join(c for c in text if not unicodedata.combining(c))))

def prompt(category,title,sentence,profiles=None):
    cfg=profiles or json.loads(Path(__file__).with_name("profiles.json").read_text(encoding="utf-8"))
    if category in cfg.get("blocked",{}):
        # 0.4.10: rubrika bez generování (počasí) – zůstává studio nebo vlastní datová grafika
        return {"category":category,"topic":None,"blocked":True,"reason":cfg["blocked"][category],
                "kind":"ILUSTRACE AI","review_required":True,"source_sentence":sentence}
    category=category if category in cfg["profiles"] else "domaci"
    profile=cfg["profiles"][category]
    words=tokens(title+" "+sentence)
    matches=[t for t in cfg["topics"] if t["profile"]==category and any(tokens(k)<=words for k in t["keywords"])]
    topic=matches[0] if matches else None
    subject=topic["subject"] if topic else profile["subject"]
    return {"category":category,"topic":topic["id"] if topic else None,
            "positive":subject+", "+profile["style"]+", "+cfg["default_style"]+", fictional generic scene, no identifiable real people",
            "negative":"text, watermark, logo, identifiable public figure, fabricated chart, distorted anatomy",
            "kind":"ILUSTRACE AI","review_required":True,
            "specificity":"topic" if topic else "rubric",
            "source_sentence":sentence}

if __name__=="__main__":
    import argparse
    p=argparse.ArgumentParser()
    p.add_argument("category");p.add_argument("title");p.add_argument("sentence")
    a=p.parse_args()
    print(json.dumps(prompt(a.category,a.title,a.sentence),ensure_ascii=False,indent=2))
