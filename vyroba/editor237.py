"""FreeCZTV 2.37 – local script and camera editor."""
import json
import sys
import os
import subprocess
import tempfile
from copy import deepcopy
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent / "portal074-monitor"))
import production230
from production.manifest import timeline
from production.profiles import PROFILES, plan
from scena230 import scena_z_planu


def draft(scene=None):
    if scene is None:
        scene = scena_z_planu({}, 10)
    return dict(editor=237, profile=scene["format"], fps=50, scene=scene,
                segments=[dict(id="s1", intent="intro" if scene["format"] == "news"
                               else PROFILES[scene["format"]]["intents"][0], text="", sources=[])])


def check(doc):
    scene = production230.validate(doc["scene"])
    if doc.get("editor") != 237 or doc.get("profile") not in PROFILES:
        raise ValueError("Neznámý projekt")
    planned = plan(doc["profile"], doc["segments"])
    shots = timeline(scene["shots"], doc["fps"])
    for shot in shots:
        if shot.get("transition") not in (None, "strih", "jizda"):
            raise ValueError("Neznámý přechod")
    return f'Úseky {len(planned)} · Záběry {len(shots)} · Snímky {shots[-1]["end"]}'


def split(scene, index, at, fps):
    shots = deepcopy(scene["shots"])
    right = deepcopy(shots[index])
    right["start"] = shots[index]["end"] = at
    right["transition"] = "strih"
    shots.insert(index + 1, right)
    production230.validate(dict(scene, shots=shots))
    timeline(shots, fps)
    scene["shots"] = shots


def save(path, data):
    payload = json.dumps(data, ensure_ascii=False, indent=2, allow_nan=False)
    with Path(path).open("x", encoding="utf-8") as file:
        file.write(payload)


def main():
    import tkinter as tk
    from tkinter import filedialog, messagebox, simpledialog, ttk

    root = tk.Tk()
    root.title("FreeCZTV    /    Režie 2.39")
    root.geometry("1150x650")
    root.configure(bg="white")
    style = ttk.Style()
    style.theme_use("clam")
    style.configure(".", background="white", foreground="#1265ad", font=("Segoe UI", 11))
    style.configure("TButton", background="#e4f3ff", padding=6)
    style.map("TButton", background=[("active", "#c5e7ff")])
    doc = draft()
    history = []
    toolbar = ttk.Frame(root)
    toolbar.pack(fill="x", padx=12, pady=12)
    status = tk.StringVar()
    ttk.Label(root, textvariable=status).pack(side="bottom", pady=12)
    tabs = ttk.Notebook(root)
    tabs.pack(fill="both", expand=True, padx=12)
    lists = []
    for title in ("Scénář", "Kamery a stěna"):
        panel = ttk.Frame(tabs)
        tabs.add(panel, text=title)
        box = tk.Listbox(panel, font=("Segoe UI", 12), fg="#1265ad", selectbackground="#1675ca",
                         borderwidth=0, exportselection=False)
        box.pack(fill="both", expand=True, padx=10, pady=10)
        lists.append(box)

    def refresh():
        for box in lists:
            box.delete(0, "end")
        for s in doc["segments"]:
            lists[0].insert("end", f' {s["id"]}    {s["intent"]}     {s.get("text", "")}')
        for s in doc["scene"]["shots"]:
            wall = (s.get("wall") or {}).get("asset") or "—"
            transition = s.get("transition") or "strih"
            lists[1].insert("end", f' {s["start"]:g} – {s["end"]:g} s     {s["camera"]}    {transition}    {wall}')
        for box in lists:
            box.selection_set(0)
        try:
            status.set(doc["profile"] + "   /   " + check(doc))
        except ValueError as exc:
            status.set("Rozpracováno – " + str(exc))

    def render_test():
        check(doc)
        base = Path(__file__).resolve().parent
        binary = base / "ntv-render" / "target" / "release" / ("scena238.exe" if sys.platform == "win32" else "scena238")
        if not binary.is_file():
            raise ValueError("Chybí sestavení scena238. Spusťte Test238.cmd.")
        path = filedialog.asksaveasfilename(defaultextension=".mp4", confirmoverwrite=False)
        if not path:
            return
        work = tempfile.TemporaryDirectory()
        scene_file = Path(work.name) / "scene.json"
        save(scene_file, doc["scene"])
        # 2.42: výslovně režim GPU a konfigurace renderu (scena238 nemá výchozí hodnoty)
        env = dict(os.environ, NTV_SCENE="gpu", NTV_RENDER=str(base / "production" / "render242.json"))
        process = subprocess.Popen([binary, scene_file, base, path, str(doc["fps"])], env=env)
        render_button.configure(state="disabled")
        status.set("Probíhá testovací render bez zvuku…")

        def poll():
            if process.poll() is None:
                root.after(300, poll)
                return
            work.cleanup()
            render_button.configure(state="normal")
            if process.returncode:
                messagebox.showerror("Render", "Render selhal. Zkontrolujte konzoli a cílový název.")
                refresh()
            else:
                status.set("Testovací video bez zvuku – " + path)
        poll()

    def action(name):
        nonlocal doc
        try:
            if name == "Test MP4":
                render_test()
                return
            if name == "Zpět":
                if history:
                    doc = history.pop()
                    refresh()
                return
            if name in ("Uložit kopii", "Export scény"):
                export = name == "Export scény"
                if export:
                    check(doc)
                path = filedialog.asksaveasfilename(defaultextension=".json", confirmoverwrite=False)
                if path:
                    save(path, doc["scene"] if export else doc)
                    status.set("Uloženo do " + path)
                return
            new = deepcopy(doc)
            scene = new["scene"]
            camera = tabs.index("current")
            rows = scene["shots"] if camera else new["segments"]
            i = (lists[camera].curselection() or (0,))[0]
            row = rows[i]

            def ask(title, initial=""):
                value = simpledialog.askstring("FreeCZTV", title, initialvalue=initial, parent=root)
                if value is None:
                    raise InterruptedError
                return value.strip()

            if name == "Otevřít":
                path = filedialog.askopenfilename(filetypes=[("JSON", "*.json")])
                if not path:
                    return
                raw = json.loads(Path(path).read_text(encoding="utf-8-sig"))
                new = raw if "editor" in raw else draft(raw)
                production230.validate(new["scene"])
                timeline(new["scene"]["shots"], new["fps"])
                if new["editor"] != 237 or new["profile"] not in PROFILES or not new["segments"]:
                    raise ValueError("Formát projektu")
                for segment in new["segments"]:
                    if not isinstance(segment["id"], str) or not isinstance(segment["intent"], str):
                        raise ValueError("Segment")
            elif name == "Profil":
                profile = ask(", ".join(PROFILES), new["profile"])
                if profile not in PROFILES:
                    raise ValueError("Profil")
                new["profile"] = profile
                scene["format"] = profile if profile in ("documentary", "series", "film", "anime") else "news"
            elif name == "Odebrat":
                if len(rows) == 1:
                    raise ValueError("Poslední položku nelze odebrat")
                rows.pop(i)
                if camera:
                    if i:
                        rows[i-1]["end"] = row["end"]
                    else:
                        rows[0]["start"] = 0
            elif camera:
                if name == "Přidat":
                    split(scene, i, float(ask("Čas střihu v sekundách").replace(",", ".")), new["fps"])
                else:
                    key = ask(", ".join(scene["cameras"]), row["camera"])
                    if key not in scene["cameras"]:
                        raise ValueError("Kamera")
                    row["camera"] = key
                    row["transition"] = "strih"
                    if i:
                        glide = messagebox.askyesnocancel(
                            "Přechod", "Plynulá jízda z předchozí kamery? Volba Ne použije střih.",
                            default="yes" if doc["scene"]["shots"][i].get("transition") == "jizda" else "no")
                        if glide is None:
                            return
                        row["transition"] = "jizda" if glide else "strih"
                    asset = ask("Grafika stěny (prázdné pole ji odstraní)", (row.get("wall") or {}).get("asset") or "")
                    if asset:
                        row["wall"] = dict(row.get("wall") or {}, asset=asset)
                    else:
                        row.pop("wall", None)
            else:
                if name == "Přidat":
                    key = ask("ID úseku")
                    if not key or any(s["id"] == key for s in rows):
                        raise ValueError("ID musí být jedinečné")
                    row = dict(id=key)
                    rows.insert(i+1, row)
                intents = PROFILES[new["profile"]]["intents"]
                row["intent"] = ask(", ".join(intents), row.get("intent", intents[0]))
                row["text"] = ask("Text", row.get("text", ""))
                sources = ask("Zdroje oddělené znakem |", " | ".join(row.get("sources", [])))
                row["sources"] = [s.strip() for s in sources.split("|") if s.strip()]
                plan(new["profile"], [row])
            for shot in new["scene"]["shots"]:
                if shot.get("wall") is not None and not isinstance(shot["wall"], dict):
                    raise ValueError("Grafika stěny")
            history.append(doc)
            doc = new
            refresh()
        except InterruptedError:
            return
        except (ValueError, KeyError, TypeError, OSError, AttributeError, OverflowError) as exc:
            messagebox.showerror("Operace se nezdařila", str(exc))

    for name in ("Otevřít", "Profil", "Přidat", "Upravit", "Odebrat", "Zpět", "Uložit kopii", "Export scény"):
        ttk.Button(toolbar, text=name, command=lambda n=name: action(n)).pack(side="left", padx=2)
    render_button = ttk.Button(toolbar, text="Test MP4", command=lambda: action("Test MP4"))
    render_button.pack(side="left", padx=2)
    for box in lists:
        box.bind("<Double-Button-1>", lambda event: action("Upravit"))
    refresh()
    def close():
        if render_button.instate(["disabled"]):
            messagebox.showinfo("FreeCZTV", "Počkejte na dokončení renderu.")
            return
        if messagebox.askyesno("FreeCZTV", "Zavřít editor? Neuložené změny se ztratí."):
            root.destroy()

    root.protocol("WM_DELETE_WINDOW", close)
    root.mainloop()


if __name__ == "__main__":
    main()
