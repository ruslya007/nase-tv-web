#!/usr/bin/env python3
"""Sestaví 3D studio: src/studio3d/studio.js + three.js 0.188 → assets/studio3d.js. Potřebuje Node (npm). Použití: python3 tools/studio3d.py"""
import pathlib, subprocess
D = pathlib.Path(__file__).resolve().parent.parent; S = D / 'src/studio3d'
if not (S / 'node_modules/three').exists(): subprocess.run(['npm', 'ci' if (S / 'package-lock.json').exists() else 'install', '--no-audit', '--no-fund'], cwd=S, check=True)
subprocess.run(['node_modules/.bin/esbuild', 'studio.js', '--bundle', '--minify', '--format=iife', '--target=es2020', '--legal-comments=inline', f'--outfile={D / "assets/studio3d.js"}'], cwd=S, check=True)
