"""Run from vyroba with portal074-monitor on PYTHONPATH."""
from copy import deepcopy

import production230
from production.manifest import inventory, label, timeline
from production.profiles import plan


def compile_preview(scene, profile, segments, audio, fps, root, assets, cast, previous=None):
    """Explicit scene cameras override profile suggestions. No render or publication."""
    scene = deepcopy(production230.validate(scene))
    expected = profile if profile in ("documentary", "series", "film", "anime") else "news"
    planned = plan(profile, segments)
    if scene["format"] != expected:
        raise ValueError("Nesoulad profilu a formátu")
    files = inventory(root, assets)
    if not isinstance(cast, dict) or set(cast) != set(scene.get("actors", {})):
        raise ValueError("Obsazení")
    identities = {}
    for key, actor in scene.get("actors", {}).items():
        if not isinstance(actor, dict) or not isinstance(cast[key], dict):
            raise ValueError("Postava")
        portrait = label(actor.get("portrait"))
        identity = dict(voice=label(cast[key].get("voice")), portrait=files.get(portrait, {}).get("sha256"))
        if not identity["portrait"] or (previous is not None and key in previous and previous[key] != identity):
            raise ValueError("Kontinuita " + label(key))
        identities[key] = identity
    shots = timeline(scene.pop("shots"), fps)
    for shot in shots:
        wall = shot.get("wall")
        if wall is not None:
            if not isinstance(wall, dict):
                raise ValueError("wall")
            if wall.get("asset") is not None and label(wall["asset"]) not in files:
                raise ValueError("Chybí grafika stěny")
    cues = timeline(audio, fps)
    if [c.get("id") for c in cues] != [s["id"] for s in planned] or cues[-1]["end"] != shots[-1]["end"]:
        raise ValueError("Nesoulad zvuku a scény")
    for cue in cues:
        if label(cue.get("speaker")) not in identities or label(cue.get("asset")) not in files:
            raise ValueError("Zvuk nebo mluvčí")
    scene.pop("duration")
    return deepcopy(dict(schema=1, target="preview3d", fps=fps, frames=shots[-1]["end"],
                         profile=profile, segments=planned, audio=cues, shots=shots,
                         scene_metadata=scene, cast=identities, assets=files))
