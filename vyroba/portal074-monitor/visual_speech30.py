"""Exact spoken-script contract shared by planner and TTS (no voice-model import)."""
import math
import re

def sentences(text):
    """Match hlasy_moderatorek.sentences exactly."""
    return [s.strip() for s in re.findall(r"[^.!?…]+[.!?…]*", text) if s.strip()]

def spoken_text(article):
    """Match hlas27.text_zpravy / hlasy_moderatorek.spoken_text."""
    override=article.get("spoken_text")
    if override is not None:
        if not isinstance(override,str) or not override.strip():
            raise ValueError("Invalid spoken_text")
        return override.strip()
    voiceover=article.get("voiceover")
    if voiceover:
        return voiceover.strip()
    body=article["text"].strip()
    title=article["title"].strip()
    if article.get("demo") or body.startswith(title):
        return body
    headline=re.sub(r"[.!?:]$", "", title)
    return (headline+". "+body).strip()

def boundaries(cuts, spoken, duration):
    """TTS strih.json contains one start per spoken sentence (including initial silence).
    The storyboard requires [0, second-sentence start, ..., WAV duration].
    Also accept already normalized N+1 boundaries; reject mismatches instead of guessing.
    """
    if cuts is None:
        return None
    n=len(sentences(spoken))
    t=[float(x) for x in cuts]
    if not math.isfinite(duration) or duration<=0 or not t or any(not math.isfinite(x) for x in t):
        raise ValueError("Invalid TTS timing")
    if len(t)==n:
        if not (0<=t[0]<duration) or any(not (0<=x<y<duration) for x,y in zip(t,t[1:])):
            raise ValueError("Invalid sentence starts in strih.json")
        return [0.0]+t[1:]+[float(duration)]
    if len(t)==n+1:
        if abs(t[0])>1e-6 or abs(t[-1]-duration)>1e-5 or any(y<=x for x,y in zip(t,t[1:])):
            raise ValueError("Invalid storyboard boundaries")
        return t
    raise ValueError("Sentence count differs from TTS starts: spoken sentences=%d, cuts=%d. Supply the actual spoken_text used for WAV."%(n,len(t)))
