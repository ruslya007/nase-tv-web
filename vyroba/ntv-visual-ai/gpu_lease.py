"""Cooperative cross-process GPU lease, Windows and Linux.
All participating launchers must use the same local lock path.
OS releases the lock on process exit; this is not a VRAM allocator.
"""
import argparse
import os
import subprocess
import time
from pathlib import Path
from contextlib import contextmanager

@contextmanager
def lease(path, timeout=600):
    path=Path(path).resolve()
    path.parent.mkdir(parents=True,exist_ok=True)
    with path.open("a+b") as f:
        if f.seek(0,2)==0:
            f.write(b"0");f.flush()
        deadline=time.monotonic()+timeout
        while True:
            f.seek(0)
            try:
                if os.name=="nt":
                    import msvcrt
                    msvcrt.locking(f.fileno(),msvcrt.LK_NBLCK,1)
                else:
                    import fcntl
                    fcntl.flock(f.fileno(),fcntl.LOCK_EX|fcntl.LOCK_NB)
                break
            except OSError:
                if time.monotonic()>=deadline:
                    raise TimeoutError("GPU lease busy")
                time.sleep(.25)
        try:
            yield
        finally:
            f.seek(0)
            if os.name=="nt":
                msvcrt.locking(f.fileno(),msvcrt.LK_UNLCK,1)
            else:
                fcntl.flock(f.fileno(),fcntl.LOCK_UN)

def main():
    p=argparse.ArgumentParser()
    p.add_argument("--lock",type=Path,required=True)
    p.add_argument("--timeout",type=float,default=600)
    p.add_argument("command",nargs=argparse.REMAINDER)
    a=p.parse_args()
    cmd=a.command[1:] if a.command[:1]==["--"] else a.command
    if not cmd:p.error("Missing command")
    with lease(a.lock,a.timeout):
        return subprocess.call(cmd)

if __name__=="__main__":
    raise SystemExit(main())
