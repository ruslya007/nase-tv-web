"""Synchronize one animated portrait (with audio) to a production230 scene."""
import argparse
import json
import os
from fractions import Fraction
from pathlib import Path
import subprocess
import sys
import tempfile

from PIL import Image
from editor237 import production230, timeline
for _p in (sys.stdout, sys.stderr):   # Windows konzole cp1250/cp1252: čeština nesmí shodit výrobu
    if hasattr(_p, "reconfigure"): _p.reconfigure(encoding="utf-8", errors="replace")


def probe(path):
    data = subprocess.check_output(["ffprobe", "-v", "error", "-show_streams",
                                    "-of", "json", str(path.resolve())])
    streams = json.loads(data)["streams"]
    video, = [s for s in streams if s["codec_type"] == "video"]
    audio, = [s for s in streams if s["codec_type"] == "audio"]
    return video, audio


def verify(path, fps, frames):
    video, audio = probe(path)
    if (Fraction(video["avg_frame_rate"]) != fps or Fraction(video["r_frame_rate"]) != fps
            or int(video.get("nb_frames", 0)) != frames):
        raise ValueError("Počet snímků nebo FPS nesouhlasí se scénou")
    for stream in (video, audio):
        if abs(Fraction(stream["start_time"])) > Fraction(1, 2*fps):
            raise ValueError("Posunutý začátek stopy")
        if abs(Fraction(stream["duration"]) - Fraction(frames, fps)) > Fraction(1, fps):
            raise ValueError("Délka stopy se liší o více než snímek")
    return video["width"], video["height"]


def prepare(scene, root, speaker, fps):
    production230.validate(scene)
    shots = timeline(scene["shots"], fps)
    if not 1 <= fps <= 120:
        raise ValueError("FPS")
    if speaker not in scene.get("actors", {}):
        raise ValueError("Neznámý mluvčí")
    counts = [sum(a["id"] == speaker for a in s.get("actors", [])) for s in shots]
    if max(counts) != 1:
        raise ValueError("Mluvčí chybí nebo je ve stejném záběru dvakrát")
    portrait = (root / scene["actors"][speaker]["portrait"]).resolve(strict=True)
    mask = portrait.with_name("maska.png").resolve(strict=True)
    if not all(root.resolve() in p.parents for p in (portrait, mask)):
        raise ValueError("Soubor mimo projekt")
    with Image.open(portrait) as image, Image.open(mask) as alpha:
        if image.size != alpha.size:
            raise ValueError("Rozměry masky a portrétu se liší")
        return shots[-1]["end"], image.size


def stream(source, size, command):
    width, height = size
    decoder = ["ffmpeg", "-v", "error", "-xerror", "-nostdin", "-i", str(source.resolve()),
               "-map", "0:v:0", "-vf", f"scale={width}:{height}", "-vsync", "0",
               "-pix_fmt", "rgb24", "-f", "rawvideo", "pipe:1"]
    with subprocess.Popen(decoder, stdout=subprocess.PIPE) as proc:
        try:
            subprocess.run(command, stdin=proc.stdout, check=True)
        finally:
            proc.stdout.close()
        if proc.wait():
            raise ValueError("Dekódování portrétu selhalo")


def mux(video, source, output, fps, frames):
    subprocess.run(["ffmpeg", "-v", "error", "-nostdin", "-n", "-i", video,
                    "-i", source.resolve(), "-map", "0:v:0", "-map", "1:a:0",
                    "-c:v", "copy", "-c:a", "aac", "-b:a", "192k", output], check=True)
    if verify(output, fps, frames) != (1920, 1080):
        raise ValueError("Výstup nemá rozlišení Full HD")


def render(scene_file, root, speaker, source, output, fps, binary):
    if output.exists() or output.suffix.lower() != ".mp4":
        raise ValueError("Zvolte nové jméno MP4")
    scene = json.loads(scene_file.read_text(encoding="utf-8-sig"))
    frames, size = prepare(scene, root, speaker, fps)
    width, height = verify(source, fps, frames)
    if abs(width - height * size[0] / size[1]) > 2:
        raise ValueError("Použijte samostatný portrét bez studia ve stejném poměru stran")
    with tempfile.TemporaryDirectory(dir=output.parent) as tmp:
        video = Path(tmp) / "silent.mp4"
        result = Path(tmp) / "result.mp4"
        stream(source, size, [binary, scene_file, root, video, str(fps), speaker])
        mux(video, source, result, fps, frames)
        os.link(result, output)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("scene_file", type=Path)
    parser.add_argument("speaker")
    parser.add_argument("source", type=Path)
    parser.add_argument("output", type=Path)
    parser.add_argument("--root", type=Path, default=Path(__file__).resolve().parent)
    parser.add_argument("--fps", type=int, default=50)
    parser.add_argument("--binary", type=Path, default=Path(__file__).resolve().parent /
                        "ntv-render" / "target" / "release" / ("scena238.exe" if os.name == "nt" else "scena238"))
    render(**vars(parser.parse_args()))
