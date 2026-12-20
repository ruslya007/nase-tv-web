"""Production policy, independent of renderer."""
PROFILES = {
 "news": {"factual": True, "intents": ("intro","report","explanation","emphasis","outro"), "max_shot": 12},
 "breaking": {"factual": True, "intents": ("intro","report","emphasis","outro"), "max_shot": 15},
 "weather": {"factual": True, "intents": ("intro","explanation","outro"), "max_shot": 18},
 "sport": {"factual": True, "intents": ("intro","report","explanation","outro"), "max_shot": 8},
 "economy": {"factual": True, "intents": ("intro","report","explanation","outro"), "max_shot": 15},
 "interview": {"factual": True, "intents": ("intro","dialogue","reaction","outro"), "max_shot": 25},
 "documentary": {"factual": True, "intents": ("intro","report","explanation","establishing","outro"), "max_shot": 20},
 "film": {"factual": False, "intents": ("establishing","dialogue","reaction","action"), "max_shot": 30},
 "series": {"factual": False, "intents": ("establishing","dialogue","reaction","action"), "max_shot": 30},
 "anime": {"factual": False, "intents": ("establishing","dialogue","reaction","action"), "max_shot": 20},
}
CAMERAS = {"intro":"wide","report":"front","explanation":"wall","emphasis":"front","outro":"front","dialogue":"side","reaction":"side","establishing":"wide","action":"wide"}
def plan(profile, segments):
    if not isinstance(profile,str) or profile not in PROFILES: raise ValueError("unknown profile")
    if not isinstance(segments,list) or not segments: raise ValueError("segments")
    policy=PROFILES[profile]
    result=[]; seen=set()
    for s in segments:
        if not isinstance(s,dict): raise ValueError("segment")
        key=s.get("id"); intent=s.get("intent")
        if not isinstance(key,str) or not key or key in seen: raise ValueError("segment id")
        if intent not in policy["intents"]: raise ValueError("intent")
        if not isinstance(s.get("text",""),str): raise ValueError("text")
        sources = s.get("sources", [])
        if not isinstance(sources, list) or any(not isinstance(x, str) or not x.strip() for x in sources):
            raise ValueError("sources")
        if policy["factual"] and intent in ("report","explanation","emphasis") and not s.get("sources"): raise ValueError("missing sources")
        seen.add(key)
        sources = s.get("sources", [])
        if not isinstance(sources, list) or any(not isinstance(x, str) or not x.strip() for x in sources):
            raise ValueError("sources")
        result.append({"id":key,"intent":intent,"text":s.get("text",""),"camera":CAMERAS[intent],"max_shot":policy["max_shot"],"visual_policy":"verified_archive_or_labeled_illustration" if policy["factual"] else "fiction_assets","sources":sources.copy()})
    return result

