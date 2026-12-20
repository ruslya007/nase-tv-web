"""Portable inventory and audio timing for production plans."""
from fractions import Fraction
from hashlib import sha256
from pathlib import Path, PureWindowsPath


def label(value):
    if not isinstance(value, str) or not value.strip():
        raise ValueError("Chybí neprázdný řetězec")
    return value


def inventory(root, assets):
    root = Path(root).resolve(strict=True)
    result = {}
    if not isinstance(assets, dict):
        raise ValueError("assets")
    for name, metadata in assets.items():
        path = PureWindowsPath(label(name))
        if path.anchor or ".." in path.parts or ":" in name or path.as_posix() != name:
            raise ValueError("Neplatná cesta " + name)
        file = (root / name).resolve(strict=True)
        if root not in file.parents or not file.is_file() or not isinstance(metadata, dict):
            raise ValueError(name)
        digest = sha256()
        with file.open("rb") as stream:
            for chunk in iter(lambda: stream.read(1024 * 1024), b""):
                digest.update(chunk)
        result[name] = dict(source=label(metadata.get("source")),
                            license=label(metadata.get("license")), sha256=digest.hexdigest())
    return result


def timeline(rows, fps):
    """Round absolute boundaries half up. Intervals are [start, end)."""
    if type(fps) is not int or fps <= 0 or not isinstance(rows, list) or not rows:
        raise ValueError("fps / timeline")
    output = []
    last = frame = 0
    for row in rows:
        if not isinstance(row, dict) or any(type(row.get(k)) not in (int, float)
                                            for k in ("start", "end")):
            raise ValueError("start / end")
        if row["start"] != last:
            raise ValueError("Mezera nebo překryv")
        last = row["end"]
        end = int(Fraction(str(last)) * fps + Fraction(1, 2))
        if end <= frame:
            raise ValueError("Úsek kratší než jeden snímek po převodu")
        output.append(dict(row, start=frame, end=end))
        frame = end
    return output
