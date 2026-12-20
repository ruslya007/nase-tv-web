"""Pure transitions. Approval and QC evidence are supplied by the caller."""
from dataclasses import dataclass, replace

STEPS = ("draft", "editorial_approved", "planned", "assets_ready", "audio_ready",
         "compiled", "rendered", "qc_passed", "release_approved", "published")
RETRYABLE = ("planned", "assets_ready", "audio_ready", "compiled", "rendered", "qc_passed")


@dataclass(frozen=True)
class Job:
    revision: int = 1
    checkpoint: str = "draft"
    failed: bool = False

    def advance(self, event, *, approved=False, qc=None, frames=None):
        if event == "revise":
            return Job(self.revision + 1)
        remaining = STEPS[STEPS.index(self.checkpoint) + 1:]
        if not remaining:
            raise ValueError("Hotovo")
        target = remaining[0]
        if self.failed:
            if event != "retry" or target not in RETRYABLE:
                raise ValueError("Nelze opakovat")
            return replace(self, failed=False)
        if event == "fail":
            return replace(self, failed=True)
        if event != target:
            raise ValueError("Pořadí výroby")
        if target.endswith("_approved") and approved is not True:
            raise ValueError("Chybí schválení")
        if target == "qc_passed":
            if type(frames) is not int or frames <= 0 or not isinstance(qc, dict):
                raise ValueError("Chybí QC")
            for name in ("web", "export"):
                data = qc.get(name)
                if (not isinstance(data, dict) or data.get("size") != [1920, 1080]
                        or type(data.get("frames")) is not int or data["frames"] != frames
                        or data.get("sync") is not True or data.get("labels") is not True):
                    raise ValueError(name)
            if qc["export"].get("credits") is not True:
                raise ValueError("Chybí kredity")
        return replace(self, checkpoint=target)
