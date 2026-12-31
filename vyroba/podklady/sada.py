#!/usr/bin/env python3
"""Podklady k tématům zpráv (2.87): 3D miniatury počítané v Blenderu (Cycles). Každé téma má dva záběry.
   pip install bpy==5.3.1 pillow
   python3 sada.py                 vyrobí všechno, co chybí, do assets/podklady/<tema>-<1|2>.webp
   python3 sada.py --nahled hokej  rychlý náhled do /tmp/podklady
Všechno je vlastní geometrie z kódu, bez cizích modelů, log a textur. Obrysy pevnin: Natural Earth (volné dílo)."""
import bpy, sys, math, random, pathlib, json
from math import pi, sin, cos, radians
from mathutils import Vector, noise
D = pathlib.Path(__file__).resolve().parents[2] / 'assets/podklady'
NAH = '--nahled' in sys.argv
M = {}
def hexc(h):
    return tuple((lambda c: c / 12.92 if c <= .04045 else ((c + .055) / 1.055) ** 2.4)(int(h[i:i + 2], 16) / 255) for i in (0, 2, 4)) + (1,)
def mat(h, r=.45, m=0., sv=0., sklo=0., kuze=0.):
    k = (h, r, m, sv, sklo, kuze)
    if k in M: return M[k]
    a = bpy.data.materials.new(h); a.use_nodes = True; b = next(n for n in a.node_tree.nodes if n.type == 'BSDF_PRINCIPLED')
    b.inputs['Base Color'].default_value = hexc(h); b.inputs['Roughness'].default_value = r; b.inputs['Metallic'].default_value = m
    if sv: b.inputs['Emission Color'].default_value = hexc(h); b.inputs['Emission Strength'].default_value = sv
    if sklo: b.inputs['Alpha'].default_value = 1 - sklo * .72; b.inputs['Roughness'].default_value = .04; b.inputs['Coat Weight'].default_value = 1
    if kuze: b.inputs['Coat Weight'].default_value = kuze
    M[k] = a; return a
BILA, KREM, SVETLA, MODRA, TMAVA, NEBE = 'f4f8fe', 'f3ead9', 'cfe0f7', '2a62c9', '173f86', '8fbcf5'
ZLATA, CERV, ZELENA, LES, HNEDA, SEDA, CIHLA, KAMEN = 'e8b445', 'd5433f', '7fb55a', '3f7d4c', '8a5a35', '9aa8ba', 'c9744f', 'd9d4c8'
def dej(o, h, zk=.02, hl=False, **k):
    if h: o.data.materials.clear(); o.data.materials.append(mat(h, **k))
    if zk:
        z = o.modifiers.new('z', 'BEVEL'); z.width = zk; z.segments = 3; z.limit_method = 'ANGLE'
    if hl:
        for p in o.data.polygons: p.use_smooth = True
    return o
def K(x, y, z, a, b, c, h=BILA, rz=0, zk=.02, rx=0, ry=0, **k):
    """kvádr: střed základny x,y,z a rozměry a,b,c"""
    bpy.ops.mesh.primitive_cube_add(size=1, location=(x, y, z + c / 2), rotation=(rx, ry, rz)); o = bpy.context.object; o.scale = (a, b, c); bpy.ops.object.transform_apply(location=False, rotation=False); return dej(o, h, min(zk, min(a, b, c) * .3), **k)
def V(x, y, z, pol, v, h=BILA, r2=None, n=48, rot=(0, 0, 0), zk=.015, stred=False, **k):
    """válec nebo kužel (r2) od z nahoru"""
    p = (x, y, z + (0 if stred else v / 2))
    if r2 is None: bpy.ops.mesh.primitive_cylinder_add(radius=pol, depth=v, vertices=n, location=p, rotation=rot)
    else: bpy.ops.mesh.primitive_cone_add(radius1=pol, radius2=r2, depth=v, vertices=n, location=p, rotation=rot)
    o = bpy.context.object; dej(o, h, min(zk, pol * .3, v * .3) if n > 5 else zk, **k)
    if n > 12:
        for q in o.data.polygons: q.use_smooth = len(q.vertices) < 5
    return o
def G(x, y, z, pol, h=BILA, s=(1, 1, 1), sub=4, **k):
    bpy.ops.mesh.primitive_ico_sphere_add(subdivisions=sub, radius=pol, location=(x, y, z)); o = bpy.context.object; o.scale = s; return dej(o, h, 0, hl=sub > 2, **k)
def T(x, y, z, R, pol, h=BILA, rot=(0, 0, 0), **k):
    bpy.ops.mesh.primitive_torus_add(major_radius=R, minor_radius=pol, major_segments=96, minor_segments=20, location=(x, y, z), rotation=rot); return dej(bpy.context.object, h, 0, hl=True, **k)
def P(body, h, v=.1, loc=(0, 0, 0), rot=(0, 0, 0), zk=.01, **k):
    """vytažený mnohoúhelník z bodů v rovině xy"""
    m = bpy.data.meshes.new('p'); n = len(body); m.from_pydata([(a, b, 0) for a, b in body] + [(a, b, v) for a, b in body], [], [list(range(n))[::-1], list(range(n, 2 * n))] + [[i, (i + 1) % n, (i + 1) % n + n, i + n] for i in range(n)])
    o = bpy.data.objects.new('p', m); bpy.context.collection.objects.link(o); o.location = loc; o.rotation_euler = rot; return dej(o, h, zk, **k)
def hadice(b, pol, h, **k):
    c = bpy.data.curves.new('c', 'CURVE'); c.dimensions = '3D'; c.bevel_depth = pol; c.bevel_resolution = 6; c.use_fill_caps = True; s = c.splines.new('NURBS'); s.points.add(len(b) - 1); s.use_endpoint_u = True; s.order_u = 4 if len(b) > 3 else 2; s.resolution_u = 16
    for p, q in zip(s.points, b): p.co = (*q, 1)
    o = bpy.data.objects.new('c', c); bpy.context.collection.objects.link(o); c.materials.append(mat(h, **k)); return o
def zem(h='eaf2fc', r=.35): return K(0, 0, -.2, 200, 200, .2, h, zk=0, r=r)
def teren(f, h, a=16, b=12, n=130, loc=(0, 0, 0), snih=None, r=.8):
    v = [(a * (i / n - .5), b * (j / n - .5), f(a * (i / n - .5), b * (j / n - .5))) for j in range(n + 1) for i in range(n + 1)]
    m = bpy.data.meshes.new('t'); m.from_pydata(v, [], [(j * (n + 1) + i, j * (n + 1) + i + 1, (j + 1) * (n + 1) + i + 1, (j + 1) * (n + 1) + i) for j in range(n) for i in range(n)])
    o = bpy.data.objects.new('t', m); bpy.context.collection.objects.link(o); o.location = loc; m.materials.append(mat(h, r=r))
    for p in m.polygons: p.use_smooth = True
    if snih:
        m.materials.append(mat(snih[0], r=.6)); m.update()
        for p in m.polygons:
            if snih[1](p.center, p.normal): p.material_index = 1
    return o
def smrk(x, y, z=0, s=1., h=LES, snih=False):
    V(x, y, z, .07 * s, .3 * s, HNEDA, n=10)
    for i in range(4): V(x, y, z + (.22 + i * .3) * s, (.5 - i * .1) * s, .5 * s, BILA if snih and i % 2 else h, r2=.03 * s, n=18, zk=.01, r=.8)
def strom(x, y, z=0, s=1., h=ZELENA):
    V(x, y, z, .07 * s, .7 * s, HNEDA, n=10)
    for a, b, c, r in ((0, 0, 1, .42), (.25, .1, .85, .3), (-.24, -.08, .88, .3), (.02, -.2, .8, .28)): G(x + a * s, y + b * s, z + c * s, r * s, h, sub=3, r=.85)
def okna(x, y, z, a, v, pat, sl, h='9cc4f2', y0=-.012, **k):
    for i in range(pat):
        for j in range(sl): K(x + a * ((j + .5) / sl - .5), y + y0, z + v * (i + .28) / pat, a / sl * .55, .03, v / pat * .52, h, zk=.004, r=.12, **k)
def dum(x, y, a=1., b=1., v=.9, st=CIHLA, h=KREM, rz=0, z=0):
    bpy.ops.object.empty_add(location=(0, 0, 0)); e = bpy.context.object; o = [K(0, 0, 0, a, b, v, h), P([(-a * .6, 0), (a * .6, 0), (0, a * .55)], st, b * 1.14, (0, b * .57, v - .02), (pi / 2, 0, 0), zk=.02, r=.7),
        K(-a * .24, -b / 2, v * .4, a * .2, .04, v * .3, '9cc4f2', zk=.005, r=.12), K(a * .24, -b / 2, v * .4, a * .2, .04, v * .3, '9cc4f2', zk=.005, r=.12), K(0, -b / 2, 0, a * .2, .05, v * .5, MODRA, zk=.01), K(a * .3, b * .15, v + .1, a * .12, a * .12, a * .5, BILA)]
    for q in o: q.parent = e
    e.location = (x, y, z); e.rotation_euler = (0, 0, rz); return e
def panelak(x, y, a, b, v, h=BILA, p=None, s=None):
    K(x, y, 0, a, b, v, h); okna(x, y - b / 2, .1, a * .92, v - .2, p or max(2, int(v / .34)), s or max(2, int(a / .3))); K(x, y, v, a * .4, b * .4, .12, SVETLA)
    for i in range(p or max(2, int(v / .34))):
        for j in range(max(2, int(b / .3))): K(x + a / 2 + .01, y + b * .92 * ((j + .5) / max(2, int(b / .3)) - .5), .1 + (v - .2) * (i + .28) / (p or max(2, int(v / .34))), .03, b / max(2, int(b / .3)) * .5, (v - .2) / (p or max(2, int(v / .34))) * .52, '9cc4f2', zk=.004, r=.12)
def auto(x, y, h, rz=0, z=0, maj=None, dod=False):
    bpy.ops.object.empty_add(); e = bpy.context.object; o = []
    if dod: o += [K(0, 0, .16, 1.5, .62, .75, h, zk=.09, r=.25, kuze=.6), K(.56, 0, .5, .42, .64, .3, '26364d', zk=.04, r=.1)]
    else: o += [K(0, 0, .14, 1.3, .58, .27, h, zk=.09, r=.25, kuze=.7), P([(-.42, 0), (.38, 0), (.18, .27), (-.3, .27)], '26364d', .5, (0, .25, .4), (pi / 2, 0, 0), zk=.05, r=.1), K(-.05, 0, .63, .46, .46, .05, h, zk=.02, r=.25)]
    for a in (-.4, .42):
        for b in (-.29, .29): o += [V(a, b, .15, .15, .1, '20262f', rot=(pi / 2, 0, 0), stred=True, r=.7), V(a, b * 1.02, .15, .08, .11, 'c9d2dd', rot=(pi / 2, 0, 0), stred=True, r=.3, m=.6)]
    if maj: o += [K(.1, 0, .92 if dod else .68, .2, .5, .1, maj, zk=.04, sv=2.5)]
    for q in o: q.parent = e
    e.location = (x, y, z); e.rotation_euler = (0, 0, rz); return e
def postava(x, y, h, z=0, s=1.): V(x, y, z, .2 * s, .62 * s, h, r2=.11 * s, zk=.05); G(x, y, z + .78 * s, .16 * s, 'f0cdb0')
def mrak(x, y, z, s=1., h='ffffff'):
    for a, b, c, r in ((0, 0, 0, .5), (.48, .05, -.06, .38), (-.5, 0, -.08, .36), (.2, -.1, .28, .36), (-.2, .1, .24, .34), (.85, 0, -.16, .24), (-.84, 0, -.17, .23)): G(x + a * s, y + b * s, z + c * s, r * s, h, sub=3, r=.95)
def sloupy(x, y, z, a, n, v, r=.13):
    for i in range(n): X = x + a * (i / (n - 1) - .5); K(X, y, z, r * 2.8, r * 2.8, .08); V(X, y, z + .08, r, v - .2, BILA, r2=r * .86); K(X, y, z + v - .12, r * 2.8, r * 2.8, .12)
def vlajka(x, y, z, v, pruhy, sir=1., rz=0):
    V(x, y, z, .025, v, 'd5dce6', n=16, m=.7, r=.3); G(x, y, z + v, .05, ZLATA, m=.8, r=.3)
    n = 26; vy = sir * .62
    for q, (h, a, b) in enumerate(pruhy):
        p = [(x + sir * i / n * cos(rz), y + .07 * sin(i / n * 7) * (i / n) + sir * i / n * sin(rz), z + v - .06 - vy * c) for c in (a, b) for i in range(n + 1)]
        m = bpy.data.meshes.new('v'); m.from_pydata(p, [], [(i, i + 1, n + 2 + i, n + 1 + i) for i in range(n)]); o = bpy.data.objects.new('v', m); bpy.context.collection.objects.link(o); m.materials.append(mat(h, r=.7)); [setattr(f, 'use_smooth', True) for f in m.polygons]
def hvezda(x, y, z, pol, h, v=.05, rot=(pi / 2, 0, 0), **k): return P([(pol * (1 if i % 2 == 0 else .42) * sin(i * pi / 5), pol * (1 if i % 2 == 0 else .42) * cos(i * pi / 5)) for i in range(10)][::-1], h, v, (x, y, z), rot, **k)
def globus(x, y, z, R, more='4b8ee6', souse='f4f8fe', naklon=(.55, 0, -1.8)):
    bpy.ops.object.empty_add(); e = bpy.context.object; o = [G(0, 0, 0, R, more, sub=6, r=.2, kuze=.5)]
    J = json.loads((pathlib.Path(__file__).parent / 'pevniny.json').read_text()); import mathutils.geometry as mg
    def bod(lo, la, q): lo, la = radians(lo), radians(la); return (q * cos(la) * cos(lo), q * cos(la) * sin(lo), q * sin(la))
    import bmesh
    for kr in J:
        if min(q[1] for q in kr) > -80:   # přes 180. poledník spojitě
            for i in range(1, len(kr)): kr[i][0] += 360 * round((kr[i - 1][0] - kr[i][0]) / 360)
        pts = [Vector((a, b, 0)) for a, b in kr]; tri = mg.tessellate_polygon([pts]);
        if not tri: continue
        bm = bmesh.new(); vs = [bm.verts.new(p) for p in pts]
        for t in tri:
            try: bm.faces.new([vs[i] for i in t])
            except ValueError: pass
        for _ in range(5):
            dl = [q for q in bm.edges if q.calc_length() > 6]
            if not dl: break
            bmesh.ops.subdivide_edges(bm, edges=dl, cuts=1); bmesh.ops.triangulate(bm, faces=bm.faces[:])
        horni = {v: bod(v.co.x, v.co.y, R * 1.022) for v in bm.verts}; okraj = [q for q in bm.edges if len(q.link_faces) == 1]
        r = bmesh.ops.extrude_edge_only(bm, edges=okraj)['geom']; nov = [q for q in r if isinstance(q, bmesh.types.BMVert)]
        for v in nov: v.co = bod(v.co.x, v.co.y, R * .99)
        for v, c in horni.items(): v.co = c
        bmesh.ops.recalc_face_normals(bm, faces=bm.faces[:]); m = bpy.data.meshes.new('k'); bm.to_mesh(m); bm.free(); q = bpy.data.objects.new('k', m); bpy.context.collection.objects.link(q); m.materials.append(mat(souse, r=.55)); o.append(q)
    for q in o: q.parent = e
    e.location = (x, y, z); e.rotation_mode = 'ZYX'; e.rotation_euler = naklon; return e
def budova(x=0, y=0):
    """vládní budova s portikem"""
    for i in range(4): K(x, y - .2 - i * .001, i * .1, 6.6 - i * .3, 3.6 - i * .3, .1, BILA)
    K(x, y + .35, .4, 5.4, 2.1, 2., KREM); okna(x - 1.95, y - .7, .55, 1.3, 1.7, 2, 3); okna(x + 1.95, y - .7, .55, 1.3, 1.7, 2, 3)
    sloupy(x, y - 1.15, .4, 2.3, 6, 2.); K(x, y - .9, 2.4, 2.9, 1., .22, BILA); P([(-1.55, 0), (1.55, 0), (0, .72)], BILA, .9, (x, y - .48, 2.62), (pi / 2, 0, 0)); K(x, y + .35, 2.4, 5.7, 2.35, .16, BILA)
    V(x, y + .5, 2.55, .85, .5, BILA); G(x, y + .5, 3.05, .8, MODRA, s=(1, 1, .8), r=.3); V(x, y + .5, 3.65, .12, .35, BILA); K(x, y - .72, .4, .5, .08, 1.2, TMAVA)
ZX = random.Random
# ---------- témata: každé vrátí dva záběry (poloha kamery, cíl, ohnisko)
def politika():
    zem(); budova(); [strom(a, -1.4 + b, s=1.) for a, b in ((-3.9, .2), (3.9, .1), (-4.6, 1.8), (4.7, 1.9))]; vlajka(-2.5, -2.3, 0, 2.7, [('ffffff', 0, .5), (CERV, .5, 1)], .95); vlajka(2.5, -2.3, 0, 2.7, [(MODRA, 0, 1)], .95)
    P([(0, 0), (0, .59), (.45, .295)], MODRA, .012, (-2.48, -2.33, 2.05), (pi / 2, 0, 0), zk=0); return ((3.4, -9.5, 2.1), (0, 0, 1.55), 42), ((-4.6, -6.2, 1.1), (.2, -.2, 1.75), 40)
def svet():
    zem(); globus(0, 0, 2.05, 1.55, naklon=(.55, 0, -1.8)); T(0, 0, 2.05, 1.95, .035, ZLATA, rot=(.5, .3, 0), m=.8, r=.25); V(0, 0, 0, .8, .14, TMAVA); V(0, 0, .14, .12, .5, ZLATA, m=.8, r=.25); [mrak(a, b, c, .5) for a, b, c in ((-3, 1.5, 2.8), (3.2, 2, 3.2), (3.6, 1, 1.4))]; return ((1.2, -7.4, 2.7), (0, 0, 1.75), 45), ((-3.6, -4.8, 3.3), (.1, 0, 2.05), 48)
def jednani():
    zem(); K(0, 0, .78, 5., 1.7, .1, 'e8d6bd', zk=.05, r=.25, kuze=.4); [K(a, 0, 0, .3, 1., .78, BILA) for a in (-1.7, 1.7)]
    for i in range(5):
        for s in (-1, 1): X = -1.9 + i * .95; K(X, s * 1.35, .42, .55, .5, .1, MODRA, zk=.04, r=.7); K(X, s * 1.62, .5, .55, .09, .75, MODRA, zk=.04, r=.7); V(X, s * 1.35, 0, .04, .42, 'c9d2dd', n=12, m=.7); K(X, s * .52, .88, .36, .26, .012, 'ffffff', zk=0); V(X + .28, s * .5, .88, .045, .15, 'dcecff', sklo=.9, r=.05)
    globus(0, 0, 1.3, .32, naklon=(.55, 0, -1.8)); V(0, 0, .88, .16, .06, TMAVA); K(0, 3, 0, 9, .15, 3.4, BILA); [K(-3.3 + i * 1.65, 2.9, .5, 1.1, .05, 2.3, 'b9d6fb', sv=.5, zk=.01) for i in range(5)]; return ((3.6, -5.8, 2.7), (0, .1, .95), 40), ((-3.9, -3.6, 1.5), (.3, .2, 1.05), 38)
def soud():
    zem(); V(0, 0, 0, .75, .12, ZLATA, m=.85, r=.25); V(0, 0, .12, .09, 2.5, ZLATA, r2=.06, m=.85, r=.25); G(0, 0, 2.72, .13, ZLATA, m=.85, r=.25); K(0, 0, 2.42, 2.9, .09, .09, ZLATA, m=.85, r=.25)
    for s in (-1, 1):
        for q in range(3): a = q * 2 * pi / 3 + .5; hadice([(s * 1.4, 0, 2.42), (s * 1.4 + .52 * cos(a), .52 * sin(a), 1.32)], .012, ZLATA, m=.85, r=.3)
        G(s * 1.4, 0, 1.34, .56, ZLATA, s=(1, 1, .28), m=.85, r=.22)
    [K(-2.9 + i * .04, .5, i * .28, 1.5, 1.1, .26, h, rz=.1 * i, zk=.03) for i, h in enumerate((TMAVA, 'b8453f', MODRA, KREM))]; V(2.5, -1.1, 0, .5, .16, HNEDA, r=.3); V(2.5, -1.1, .47, .24, .62, HNEDA, rot=(0, pi / 2, .5), stred=True, r=.3); V(2.06, -1.75, .52, .05, 1.5, 'a06c41', rot=(pi / 2, 0, -.98), stred=True, r=.3); K(0, 3.4, 0, 70, .3, 4.4, 'dfeafa'); return ((1.5, -7.6, 2.2), (0, 0, 1.25), 44), ((4.6, -4.6, 1.5), (.6, -.2, 1.05), 44)
def ekonomika():
    zem()
    for i, v in enumerate((5, 8, 7, 11, 14)):
        for j in range(v): V(-2.4 + i * 1.15 + .03 * sin(j * 2.1 + i), .03 * cos(j * 1.7), j * .13, .44, .12, ZLATA if i % 2 == 0 else 'dfe5ec', m=.85, r=.27, zk=.02)
    hadice([(-2.6, -.75, 1.0), (-1.3, -.75, 1.55), (-.2, -.75, 1.3), (1, -.75, 2.0), (2.4, -.75, 2.75)], .05, MODRA, r=.25); V(2.55, -.75, 2.86, .17, .36, MODRA, r2=0, rot=(0, .95, 0), stred=True); [K(-3 + i * 1.2, 2.2, 0, .8, .6, 1. + .5 * i + (i % 2) * .4, SVETLA, r=.5) for i in range(6)]; return ((1.6, -8., 2.3), (.1, 0, 1.05), 46), ((-4.4, -4.6, .95), (.2, 0, .95), 42)
def mesto():
    zem('dfe8f3'); r = ZX(4)
    for i in range(-4, 5):
        for j in range(0, 5):
            if abs(i) < 1 and j < 3: continue
            panelak(i * 1.55, j * 1.7, 1.05, 1.05, .9 + r.random() * 1.4 + j * .28, r.choice((BILA, KREM, SVETLA, 'e9d5c4')))
    K(0, 0, 0, 1.5, 40, .02, 'b9c6d6', zk=0, r=.7); [K(0, -6 + i * 1.1, .02, .07, .55, .006, 'ffffff', zk=0) for i in range(14)]; auto(.35, -2.2, CERV, pi / 2); auto(-.36, -.4, MODRA, -pi / 2); auto(.35, 1.2, BILA, pi / 2); [strom(s * .98, -1.7 + i * 1.5, s=.62) for s in (-1, 1) for i in range(4)]; return ((.6, -8.2, 3.1), (0, 1, .9), 40), ((-4.4, -5.2, 4.6), (.3, 1, .4), 40)
def nemocnice():
    zem(); panelak(0, .6, 4.4, 1.8, 2.3, BILA, 4, 11); panelak(-2.9, .9, 1.5, 2.4, 3.2, 'eaf2fc', 6, 4); K(.5, -.75, 0, 1.7, .95, .85, SVETLA); K(.5, -1.25, .85, 2., 1.1, .1, MODRA); K(.5, -1.24, .05, .85, .05, .7, '9cc4f2', r=.1)
    for a, b in ((.9, .28), (.28, .9)): K(-2.9, -.36 - a * .02, 2.55 - b / 2, a, .1, b, MODRA, zk=.02)
    auto(2.6, -1.7, BILA, .25, maj='3f8cff', dod=True); K(2.62, -2.03, .42, .9, .03, .1, CERV, rz=.25, zk=0); [strom(a, b, s=.85) for a, b in ((3.4, .3), (4.2, 1.5), (-4.4, -.2), (-1.4, -1.9))]; return ((3., -8.6, 2.5), (-.1, 0, 1.2), 42), ((4.6, -5., 1.3), (.6, -.4, .95), 40)
def lekarna():
    zem(); [V(-1.9 + i * .82, .5 * (i % 2), 0, .33, .95 + .15 * (i % 2), h, r=.2, sklo=.5) or V(-1.9 + i * .82, .5 * (i % 2), .95 + .15 * (i % 2), .3, .22, BILA) for i, h in enumerate(('8fbcf5', 'f0b36b', '8fbcf5', '9fd8b0'))]
    r = ZX(2)
    for i in range(13): a, b, w = -1.5 + r.random() * 4, -1.7 + r.random() * 1., r.random() * 3; V(a, b, .13, .13, .26, r.choice((MODRA, CERV, BILA)), rot=(pi / 2, 0, w), stred=True, r=.15, kuze=.6); q = Vector((sin(w), -cos(w), 0)) * .13; G(a + q.x, b + q.y, .13, .13, BILA, r=.15); G(a - q.x, b - q.y, .13, .13, MODRA, r=.15)
    hadice([(1.6, .9, .06), (2.4, 1.2, .06), (3.2, .5, .06), (2.6, -.3, .06), (1.9, .1, .06), (1.7, .5, .06)], .05, TMAVA); V(1.55, .85, 0, .22, .1, 'd5dce6', m=.8, r=.2); K(0, 2.6, 0, 70, .2, 3.6, 'e2edfb'); return ((1., -6.4, 2.2), (.2, 0, .55), 44), ((-3.2, -4., 1.4), (0, -.1, .5), 44)
def veda():
    zem(); K(0, 0, 0, 1.5, 1.05, .16, TMAVA, zk=.06, r=.25); K(0, .42, .16, .34, .3, 1.7, BILA, zk=.08, r=.25); K(0, .05, .75, .95, .75, .08, '26364d', zk=.03); V(0, -.02, 1.75, .19, 1.15, BILA, rot=(.42, 0, 0), stred=True, r=.2); V(0, -.36, 2.45, .13, .5, '26364d', rot=(.42, 0, 0), stred=True); V(0, .17, 1.1, .1, .42, 'c9d2dd', rot=(.12, 0, 0), stred=True, m=.8, r=.2); [V(s * .28, .42, .5, .17, .12, 'c9d2dd', rot=(0, pi / 2, 0), stred=True, m=.7, r=.3) for s in (-1, 1)]
    for x, h, s in ((-1.9, '4b9bff', 1), (-2.8, '7fd0a5', .8), (1.75, 'f1b04c', .9)): V(x, -.2, 0, .5 * s, .95 * s, 'e6f1ff', r2=.14 * s, sklo=.95, r=.03); V(x, -.2, .02, .46 * s, .42 * s, h, r2=.31 * s, r=.15); V(x, -.2, .93 * s, .14 * s, .4 * s, 'e6f1ff', sklo=.95, r=.03)
    at = [(2.9, .6, 1.5), (3.5, .4, 2.1), (2.4, .7, 2.2), (3.1, .3, .8), (3.9, .7, 1.4), (2.9, .5, 2.8)]
    for i, p in enumerate(at): G(*p, .26 if i % 2 else .32, (MODRA, CERV, BILA)[i % 3], r=.2, kuze=.5)
    for a, b in ((0, 1), (0, 2), (0, 3), (1, 4), (1, 5)): hadice([at[a], at[b]], .06, 'c9d2dd', r=.3)
    K(0, 3, 0, 70, .2, 5, 'e2edfb'); return ((1.4, -7.4, 2.1), (.3, 0, 1.3), 42), ((-3.4, -4.4, 1.7), (.1, 0, 1.2), 42)
def _hory(x, y): return max(0, (y + 1.2) * .62) * (.55 + .9 * abs(noise.noise(Vector((x * .42, y * .42, 3))))) + max(0, y) * 1.0 * abs(noise.noise(Vector((x * .3 + 9, y * .3, 1)))) + .1 * noise.noise(Vector((x * 1.7, y * 1.7, 5))) + (.07 * noise.noise(Vector((x * 6, y * 6, 5))) if y > 0 else 0)
def zima():
    teren(_hory, 'f3f8ff', 26, 16, 190, snih=('8ea3bd', lambda c, n: n.z < .42 and c.z > 1.)); r = ZX(7)
    for _ in range(75): a, b = r.uniform(-7, 7), r.uniform(-3.6, 1.6); (abs(a) > 1.2 or b > .7) and smrk(a, b, _hory(a, b) - .05, r.uniform(.45, .85), '3d7564', True)
    dum(.35, -1.6, .9, .8, .6, 'f7fbff', 'a9744a', .3, _hory(.35, -1.6)); K(0, 0, -.6, 200, 200, .2, 'eaf2fc', zk=0); return ((.5, -9.4, 2.), (0, 0, 1.5), 40), ((-4.6, -7., 2.9), (.6, 0, 1.2), 40)
def bourka():
    zem('a9c991', .9); teren(lambda x, y: .5 * noise.noise(Vector((x * .3, y * .3, 2))) + max(0, y) * .16, '9cc083', 26, 16, 90, (0, 0, .15)); [mrak(a, b, c, s, h) for a, b, c, s, h in ((-2.4, 1, 3.5, 1.5, 'b8c7da'), (1.2, 1.6, 3.8, 1.8, 'a9bad0'), (3.8, .6, 3.2, 1.2, 'c9d6e6'), (-.6, 0, 3.4, 1.1, 'd5e0ee'))]; r = ZX(3)
    for _ in range(150): a, b, c = r.uniform(-4, 4.6), r.uniform(-1.4, 2), r.uniform(.5, 2.8); V(a, b, c, .011, .24, '5f98e8', n=6, zk=0, rot=(0, .22, 0))
    P([(0, 0), (.34, .62), (.12, .6), (.42, 1.3), (-.12, .52), (.1, .54)], ZLATA, .06, (.9, .6, 1.25), (pi / 2, 0, 0), sv=3); [strom(a, b, .15, s, LES) for a, b, s in ((-3, -.6, .9), (-2.2, .2, 1.1), (3.1, -.3, 1), (3.9, .7, 1.2), (-4.1, .6, 1.2))]; dum(.2, -.5, 1, .9, .75, z=.15); return ((.6, -8.8, 1.9), (.2, 0, 1.95), 40), ((-4.2, -6., 1.), (.4, 0, 1.9), 38)
def slunce():
    zem('a9d08a', .9); teren(lambda x, y: .7 * noise.noise(Vector((x * .25, y * .3, 6))) + max(0, y) * .2, 'a6cf82', 26, 16, 90, (0, 0, .2)); G(2.2, 4.5, 4., 1., 'ffd45e', sv=2.2); [mrak(a, b, c, s) for a, b, c, s in ((-2.6, 2, 3.4, 1.1), (.6, 3, 4.1, .8), (4.5, 2, 2.9, 1.))]; r = ZX(5)
    for _ in range(26): a, b = r.uniform(-6, 6), r.uniform(-1.6, 3); (abs(a) > 1.3 or b > 1) and strom(a, b, .2 + b * .1, r.uniform(.6, 1.1), r.choice((ZELENA, LES, '9cc45e')))
    dum(-.3, -.3, 1.1, 1, .8, z=.2); return ((-.6, -9., 2.1), (0, 0, 1.75), 40), ((3.8, -6.4, 1.6), (-.2, 0, 1.6), 38)
def divadlo():
    K(0, 0, -.2, 60, 60, .2, 'e6eefa', zk=0); K(0, 1.4, 0, 7.4, 4, .5, 'b98656', zk=.04, r=.3); K(0, 3.4, .5, 7.4, .1, 4.4, 'bcd6f8')
    for s in (-1, 1):
        for i in range(9): V(s * (3.4 - i * .19), 1.2 + .1 * (i % 2), .5, .15, 3.9, MODRA, n=20, r=.8)
        V(s * 3.75, -.5, 0, .26, 4.5, ZLATA, r2=.24, m=.6, r=.35)
    for i in range(13): G(-3.3 + i * .55, .95, 4.35, .42, MODRA, s=(1, .5, 1.1 + .2 * (i % 2)), r=.8)
    K(0, -.5, 4.5, 8.3, .6, .42, ZLATA, m=.6, r=.35); globus and None; V(0, 1.6, .5, .55, .08, BILA); [G(s * .55, 1.6, 1.55, .5, h, s=(.82, .42, 1.05), r=.25, kuze=.5) for s, h in ((-1, BILA), (1, ZLATA))]
    for s, u in ((-1, 1), (1, -1)):
        [G(s * .55 + e * .16, 1.38, 1.68, .07, '22304a', s=(1.2, .5, .7)) for e in (-1, 1)]; hadice([(s * .55 + .22 * q, 1.36, 1.32 + u * (abs(q) - .5) * .16) for q in (-1, -.5, 0, .5, 1)], .035, '22304a')
    for i in range(3):
        for j in range(9): K(-3.2 + j * .8, -1.8 - i * .95, .1, .6, .16, .85, TMAVA, zk=.07, r=.8); K(-3.2 + j * .8, -2.05 - i * .95, .1, .6, .45, .36, TMAVA, zk=.07, r=.8)
    bpy.ops.object.light_add(type='SPOT', location=(0, -3, 6)); l = bpy.context.object; l.data.energy = 900; l.data.spot_size = .5; l.data.shadow_soft_size = .3; l.rotation_euler = (Vector((0, 1.6, 1)) - l.location).to_track_quat('-Z', 'Y').to_euler(); return ((.4, -9.2, 3.2), (0, 0, 1.9), 36), ((-2.5, -3.2, 1.9), (.1, 1.5, 1.55), 38)
def knihy():
    zem(); hh = (MODRA, KREM, CERV, SVETLA, ZLATA, TMAVA, '7fa98c')
    for i in range(6): K(-1.6, 0, i * .3, 2.1 - .1 * (i % 3), 1.45, .28, hh[i], rz=.12 * sin(i * 2), zk=.03, r=.5); K(-1.57, -.03, i * .3 + .035, 2.1 - .1 * (i % 3), 1.45, .21, 'fbf7ee', rz=.12 * sin(i * 2), zk=0)
    for s in (-1, 1): teren(lambda x, y, s=s: .32 * math.sqrt(max(0, 1 - ((x * s + .55) / 1.15 - .5) ** 2 * 3.2)) if True else 0, 'fdfaf2', 1.1, 1.6, 40, (1.6 + s * .56, -.4, .05), r=.7); [K(1.6 + s * .56, -1 + j * .13, .372, .7 - .2 * (j == 8), .018, .002, '8c97a6', zk=0) for j in range(9)]
    K(1.6, -.4, 0, 2.4, 1.75, .06, MODRA, zk=.02); [K(-4 + i * .36, 2.6, 0, .3, 1.1, 1.7 + .5 * abs(sin(i * 1.9)), hh[i % 7], zk=.03, r=.5) for i in range(24)]; V(3.5, .4, 0, .34, .55, BILA, r=.2); T(3.86, .4, .3, .17, .045, BILA, rot=(pi / 2, 0, 0)); return ((1.4, -6.6, 2.5), (.1, .2, .85), 42), ((-3.6, -4.2, 1.5), (.2, 0, .8), 42)
def hudba():
    zem(); K(0, 1., 0, 6.4, 1.2, 1.1, '1f2c44', zk=.05, r=.12, kuze=1.); K(0, 1.45, 1.1, 6.4, .3, 1.5, '1f2c44', zk=.05, r=.12, kuze=1.); K(0, .2, .82, 6.2, .75, .12, '1f2c44', zk=.03, r=.12, kuze=1.)
    for i in range(28): K(-2.97 + i * .22, .05, .94, .21, .85, .1, 'fffdf7', zk=.015, r=.2)
    for i in range(27): i % 7 not in (2, 6) and K(-2.86 + i * .22, .25, 1.04, .12, .5, .09, '15181f', zk=.02, r=.2)
    for x, z, h in ((-2.2, 3.3, MODRA), (-.6, 3.7, ZLATA), (1.1, 3.4, MODRA), (2.5, 3.9, ZLATA)): G(x, .9, z, .2, h, s=(1.2, .8, .85), r=.25); V(x + .2, .9, z, .03, .85, h, n=12); K(x + .33, .9, z + .72, .3, .06, .14, h, ry=.4, zk=.02)
    K(0, 3.6, 0, 70, .2, 6, 'dfeafa'); return ((2.6, -5.8, 3.2), (.1, .6, 1.75), 38), ((-3.6, -2.6, 2.2), (0, .5, 1.2), 36)
def film():
    zem(); K(-1.1, 0, .05, 2.5, .22, 1.6, '26364d', zk=.03, r=.3)
    for i, (z, r) in enumerate(((1.68, 0), (2., -.24))):
        K(-1.1 + (.0 if i == 0 else -.03), 0, z + (0 if i == 0 else .12), 2.5, .24, .28, '26364d', ry=r, zk=.02, r=.3)
        for j in range(5): c, s = cos(r), sin(r); u = -1 + j * .5; P([(-.13, -.14), (.1, -.14), (.16, .14), (-.07, .14)], 'ffffff', .02, (-1.1 + u * c, -.13, z + (0 if i == 0 else .12) + .14 - u * s), (pi / 2, -0, 0) if i == 0 else (pi / 2, r, 0), zk=0)
    for x, y, r in ((1.6, .3, .95), (2.9, .9, .75)):
        for q in (-.12, .12): V(x, y + q, r, r, .04, 'c9d2dd', rot=(pi / 2, 0, 0), stred=True, m=.8, r=.3)
        V(x, y, r, r * .8, .2, '2b2622', rot=(pi / 2, 0, 0), stred=True); [V(x + r * .52 * cos(a * pi / 2.5), y - .15, r + r * .52 * sin(a * pi / 2.5), r * .2, .02, '5a6c86', rot=(pi / 2, 0, 0), stred=True) for a in range(5)]; V(x, y - .15, r, r * .13, .03, ZLATA, rot=(pi / 2, 0, 0), stred=True, m=.8)
    V(.55, -1.2, 0, .34, .85, BILA, r2=.45); [K(.55 + .39 * cos(a * pi / 6), -1.2 + .39 * sin(a * pi / 6), .02, .08, .08, .82, CERV, rz=a * pi / 6, zk=.02) for a in range(0, 12, 2)]; r = ZX(1); [G(.55 + r.uniform(-.34, .34), -1.2 + r.uniform(-.34, .34), .9 + r.uniform(0, .2), .1, 'fbedbf', sub=2, r=.9) for _ in range(45)]; K(0, 3, 0, 70, .2, 5, 'dfeafa'); return ((1.2, -7., 2.), (.4, 0, 1.05), 42), ((-3.6, -4.4, 1.5), (.2, 0, 1.), 42)
def branka(x, y, a, v, h, h2, h3='e8eef6'):
    for s in (-1, 1): V(x + s * a / 2, y, 0, .055, v, h, n=20); hadice([(x + s * a / 2, y, v), (x + s * a / 2, y + h2, v * .7 if v > 1.4 else v), (x + s * a / 2, y + h2 * 1.2, 0)], .03, h)
    V(x, y, v, .055, a + .11, h, rot=(0, pi / 2, 0), stred=True, n=20)
    for i in range(15): X = x + a * (i / 14 - .5); hadice([(X, y, v), (X, y + h2, v * .85), (X, y + h2 * 1.2, 0)], .009, h3)
    for j in range(8): z = v * j / 8 + .05; hadice([(x - a / 2, y + h2 * (1.2 - .2 * j / 8), z), (x + a / 2, y + h2 * (1.2 - .2 * j / 8), z)], .009, h3)
def hokej():
    K(0, 0, -.2, 60, 60, .2, 'f2f8ff', zk=0, r=.08, kuze=.8); K(0, 1.05, 0, 30, .09, .005, CERV, zk=0); K(0, -4.4, 0, 30, .3, .005, MODRA, zk=0); T(0, 1.0, .0, 1.5, .03, CERV); branka(0, 1.1, 2.1, 1.35, CERV, .75)
    V(.7, -1.9, 0, .24, .13, '15181f', r=.5); hadice([(2.6, -.7, 2.1), (1.55, -1.65, .5), (1.25, -1.9, .13)], .05, 'e0b070'); K(1., -1.95, .03, .62, .07, .2, 'e0b070', rz=.15, ry=.05, zk=.02); [V(-1.9 + i * .5, -1.2 - .3 * (i % 2), 0, .16, .09, '15181f') for i in range(3)]
    K(0, 5, 0, 30, .12, .3, ZLATA, zk=.02); K(0, 5, .3, 30, .12, .9, BILA); K(0, 5.02, 1.2, 30, .05, 1.2, 'e6f1ff', sklo=.9, r=.03); r = ZX(8)
    for j in range(5):
        for i in range(30): postava(-8.7 + i * .6 + .3 * (j % 2), 6.2 + j * .75, r.choice((MODRA, BILA, CERV, SVETLA, '6f9ade')), .5 + j * .5, .8)
    return ((1.5, -6.6, 1.5), (.2, .3, .85), 40), ((-3.6, -4.2, .7), (.3, 0, .7), 38)
def fotbal():
    for i in range(18): K(0, -8 + i * 1.2, -.2, 60, 1.2, .2, '7dbb5a' if i % 2 else '8bc766', zk=0, r=.9)
    K(0, 2.4, 0, 30, .1, .006, 'ffffff', zk=0); branka(0, 2.45, 4.6, 1.75, BILA, 1.); V(.4, -1.6, 0, .0101, .001, 'ffffff')
    G(.35, -1.7, .5, .5, BILA, r=.3, kuze=.3); f = (1 + 5 ** .5) / 2
    for v in [Vector(p).normalized() for a in (-1, 1) for b in (-f, f) for p in ((0, a, b), (a, b, 0), (b, 0, a))]:
        q = v.to_track_quat('Z', 'Y'); V(.35 + v.x * .478, -1.7 + v.y * .478, .5 + v.z * .478, .165, .05, TMAVA, n=5, rot=q.to_euler(), stred=True, zk=.004, r=.4)
    r = ZX(8); K(0, 6, 0, 30, .15, .9, MODRA)
    for j in range(6):
        for i in range(32): postava(-9.3 + i * .6 + .3 * (j % 2), 7 + j * .75, r.choice((MODRA, BILA, CERV, SVETLA, '6f9ade')), .7 + j * .5, .8)
    return ((1.6, -5.6, 1.3), (.2, .4, .95), 38), ((-2.6, -4.3, .55), (.3, 0, .85), 36)
def sport():
    zem(); [K(x, 0, 0, 1.5, 1.3, v, h, zk=.05, r=.3) for x, v, h in ((0, 1.2, MODRA), (-1.55, .85, SVETLA), (1.55, .6, SVETLA))]
    V(0, 0, 1.2, .34, .12, TMAVA); V(0, 0, 1.32, .08, .42, ZLATA, m=.9, r=.18); V(0, 0, 1.7, .2, .75, ZLATA, r2=.5, m=.9, r=.18); [T(s * .48, 0, 2.12, .22, .04, ZLATA, rot=(pi / 2, 0, 0), m=.9, r=.18) for s in (-1, 1)]; hvezda(0, -.42, 2.08, .16, BILA)
    for x, z, h in ((-1.55, .85, 'dfe5ec'), (1.55, .6, 'c98a52')): V(x, -.1, z + .42, .36, .08, h, rot=(pi / 2 - .2, 0, 0), stred=True, m=.85, r=.25); hvezda(x, -.18, z + .42, .18, BILA, .02, (pi / 2 - .2, 0, 0)); [K(x + s * .13, .0, z + .7, .12, .03, .5, MODRA, ry=s * .3, zk=.005) for s in (-1, 1)]
    T(0, 0, .01, 3.1, .05, CERV); G(-3., -1., .3, .3, 'cfe25a', r=.8); G(3., -.9, .42, .42, 'e88a3c', r=.6); r = ZX(3); [K(r.uniform(-4, 4), r.uniform(-1, 2), r.uniform(1, 4), .1, .02, .07, r.choice((MODRA, ZLATA, CERV, BILA)), rx=r.random() * 3, ry=r.random() * 3, zk=0) for _ in range(90)]; K(0, 3.4, 0, 70, .2, 6, 'dfeafa'); return ((1.2, -7.8, 2.1), (0, 0, 1.45), 42), ((-3.8, -4.6, 1.2), (.1, 0, 1.4), 40)
def tenis():
    K(0, 0, -.2, 60, 60, .2, '5b8fdc', zk=0, r=.7); [K(x, y, 0, a, b, .005, 'ffffff', zk=0) for x, y, a, b in ((-3.4, 0, .09, 30), (0, -2.8, 6.8, .09), (0, -6.2, .09, 6.8))]
    [V(s * 4, 1.4, 0, .06, 1.25, BILA) for s in (-1, 1)]; K(0, 1.4, 1.1, 8, .05, .1, BILA); [hadice([(-4 + i * .16, 1.4, 0), (-4 + i * .16, 1.4, 1.1)], .008, '22304a') for i in range(51)]; [hadice([(-4, 1.4, .06 + j * .13), (4, 1.4, .06 + j * .13)], .008, '22304a') for j in range(8)]
    o = T(-.9, -1.5, .62, .55, .045, CERV, rot=(1.15, 0, .35)); o.scale = (.85, 1.1, 1); hadice([(-.9, -1.5, .62), (-1.2, -2.3, .25)], .001, CERV)
    e = bpy.data.objects.new('r', None); bpy.context.collection.objects.link(e); L = [hadice([(-.42 + i * .084, -.55 * math.sqrt(max(0, 1 - ((-.42 + i * .084) / .46) ** 2)), 0), (-.42 + i * .084, .55 * math.sqrt(max(0, 1 - ((-.42 + i * .084) / .46) ** 2)), 0)], .006, 'ffffff') for i in range(11)] + [hadice([(-.46 * math.sqrt(max(0, 1 - (y / .6) ** 2)), y, 0), (.46 * math.sqrt(max(0, 1 - (y / .6) ** 2)), y, 0)], .006, 'ffffff') for y in [-.5 + .1 * i for i in range(11)]] + [hadice([(0, -.58, 0), (0, -1.75, 0)], .05, '22304a')]
    for q in L: q.parent = e
    e.location = o.location; e.rotation_euler = o.rotation_euler; [G(x, y, .2, .2, 'd5e84e', r=.9) for x, y in ((.7, -1.7), (1.25, -1.3), (.95, -2.3))]; return ((1.6, -6., 1.7), (0, -.2, .65), 42), ((-2.6, -4.8, .7), (.1, -1, .55), 40)
def hasici():
    zem('dbe5f1'); K(0, 0, .3, 4.2, 1.3, 1.15, CERV, zk=.08, r=.25, kuze=.6); K(1.75, 0, .3, 1.2, 1.32, 1.45, CERV, zk=.12, r=.25, kuze=.6); K(2.2, 0, 1., .34, 1.2, .58, '26364d', zk=.06, r=.08); K(1.75, -.66, 1., .7, .03, .5, '26364d', zk=.02, r=.08); K(-.4, -.67, .72, 3., .02, .14, 'ffffff', zk=0); [K(-1.6 + i * .8, -.67, .92, .66, .03, .45, 'c9d2dd', zk=.02, m=.6, r=.3) for i in range(4)]
    [V(x, y, .33, .33, .26, '20262f', rot=(pi / 2, 0, 0), stred=True, r=.7) or V(x, y * 1.03, .33, .17, .27, 'd5dce6', rot=(pi / 2, 0, 0), stred=True, m=.6, r=.3) for x in (-1.3, -.55, 1.6) for y in (-.62, .62)]; [K(1.75, s * .35, 1.75, .3, .36, .16, '2f7dff', zk=.06, sv=3) for s in (-1, 1)]
    for s in (-.2, .2): hadice([(1.1, s, 1.62), (-3.1, s, 2.55)], .035, 'd5dce6', m=.7, r=.3)
    [hadice([(1. - i * .27, -.2, 1.64 + i * .06), (1. - i * .27, .2, 1.64 + i * .06)], .022, 'd5dce6', m=.7, r=.3) for i in range(15)]; panelak(-.6, 3.2, 3, 1.4, 2.6, KREM); panelak(3, 3.4, 2, 1.4, 1.9, BILA); [V(-3.2 + i * .1, -1.5 - .5 * i, 0, .2, .5, 'f08a3c', r2=.04) for i in range(2)]; return ((3.8, -6.4, 2.), (.1, 0, 1.05), 40), ((-3.4, -5.4, .9), (.4, 0, 1.15), 38)
def policie():
    zem('dbe5f1'); auto(-.3, 0, BILA, -.25, maj='2f7dff'); [K(-.3, 0, .27, 1.33, .6, .06, MODRA, rz=-.25, zk=.01)]
    for x in (-2.3, 1.9): K(x, -1.1, .55, 1.6, .08, .26, BILA); [K(x - .6 + i * .4, -1.15, .55, .2, .02, .26, CERV, ry=.0, zk=0) for i in range(4)]; [V(x + s * .6, -1.1, 0, .035, .85, 'c9d2dd', n=12) for s in (-1, 1)]; G(x + .6, -1.1, .93, .09, 'ffb84a', sv=2.5)
    for x, y in ((-.7, -1.6), (.35, -1.7), (2.9, -.2)): V(x, y, 0, .22, .04, 'f08a3c', n=4); V(x, y, .03, .15, .5, 'f08a3c', r2=.03); V(x, y, .2, .115, .12, 'ffffff', r2=.088)
    [panelak(-4.4 + i * 1.9, 3., 1.5, 1.3, 1.6 + .5 * (i % 3), (BILA, KREM, SVETLA)[i % 3]) for i in range(6)]; [strom(-3.4 + i * 2.2, 1.6, s=.7) for i in range(4)]; return ((1.6, -5.4, 1.5), (0, 0, .7), 42), ((-3., -3.6, .7), (.1, 0, .7), 38)
def doprava():
    zem('b4d79a', .9); K(0, 0, 0, 40, 2.6, .03, '8c99aa', zk=0, r=.8); [K(-9 + i * 1.3, 0, .03, .7, .07, .005, 'ffffff', zk=0) for i in range(15)]; auto(-1.6, -.62, CERV, z=.03); auto(1.2, -.62, BILA, z=.03, dod=True); auto(.3, .62, MODRA, pi, .03); auto(-3.4, .62, ZLATA, pi, .03)
    K(0, 2.6, 0, 40, .9, .1, 'c8bfae', r=.9); [K(0, 2.6 + s * .25, .16, 40, .05, .06, '7c8794', zk=0, m=.6) for s in (-1, 1)]; [K(-10 + i * .4, 2.6, .1, .16, .8, .06, HNEDA, zk=0) for i in range(52)]
    for i in range(3): X = -2.6 + i * 2.55; K(X, 2.6, .3, 2.45, .72, .95, BILA, zk=.1, r=.25); K(X, 2.6, .42, 2.46, .735, .26, MODRA, zk=.02); [K(X - .9 + j * .45, 2.23, .78, .34, .03, .28, '26364d', zk=.01, r=.08) for j in range(5)]
    [strom(-5 + i * 1.7, 4. + .4 * (i % 2), s=1) for i in range(8)]; [V(-3.2 + i * 3.4, -1.75, 0, .035, 1.7, 'd5dce6', n=12) and K(-3.2 + i * 3.4, -1.5, 1.7, .14, .6, .06, 'd5dce6') for i in range(3)]; return ((1.4, -6.8, 2.7), (0, .7, .65), 40), ((-4.6, -4.4, 1.5), (.2, .7, .6), 38)
def skola():
    zem('e9ddc9', .4); K(0, 2.4, 0, 70, .15, 4.6, 'eef4fc'); K(0, 2.28, 1.05, 4.6, .08, 2.2, 'caa06f', zk=.03); K(0, 2.23, 1.15, 4.4, .04, 2., '2f6b57', zk=.01, r=.9)
    [hadice([(-1.6 + .6 * cos(a), 2.18, 2.2 + .6 * sin(a)) for a in [i * pi / 8 for i in range(17)]], .014, 'f4f8fe')]; [hadice(b, .014, 'f4f8fe') for b in ([(.2, 2.18, 1.6), (1.1, 2.18, 2.8)], [(1.1, 2.18, 2.8), (1.9, 2.18, 1.6)], [(1.9, 2.18, 1.6), (.2, 2.18, 1.6)])]
    for j in range(2):
        for i in range(3): X, Y = -2.2 + i * 2.2, -1.5 + j * 1.7; K(X, Y, .75, 1.35, .7, .07, 'e2bd8c', zk=.02, r=.3); [V(X + a * .58, Y + b * .26, 0, .03, .75, MODRA, n=10) for a in (-1, 1) for b in (-1, 1)]; K(X, Y - .62, .42, .5, .45, .05, MODRA); K(X, Y - .84, .47, .5, .05, .45, MODRA); K(X - .25, Y, .82, .42, .3, .05, (CERV, ZLATA, SVETLA)[(i + j) % 3], rz=.2); V(X + .35, Y + .1, .82, .08, .16, BILA); [V(X + .35 + .03 * q, Y + .1, .85, .014, .3, h, n=8, rot=(0, .12 * q, 0)) for q, h in ((-1, CERV), (0, ZLATA), (1, MODRA))]
    globus(3.3, 1.7, 1.45, .4, naklon=(.55, 0, -1.8)); K(3.3, 1.7, 0, .8, .7, 1.02, 'e2bd8c'); return ((1.6, -6.2, 2.7), (0, .6, 1.25), 38), ((-3.6, -4., 1.6), (.4, .7, 1.2), 36)
def technika():
    zem(); K(0, 0, 0, 5.4, 4, .12, '1f6f5c', zk=.03, r=.35); K(0, 0, .12, 1.7, 1.7, .16, '26364d', zk=.03, r=.3); K(0, 0, .28, 1.3, 1.3, .05, 'c9d2dd', zk=.03, m=.85, r=.25); r = ZX(6)
    for i in range(11):
        q = -.75 + i * .15
        for a, b in (((q, .85), (q, 1.05)), ((q, -.85), (q, -1.05)), ((.85, q), (1.05, q)), ((-.85, q), (-1.05, q))): hadice([(*a, .2), (*b, .14)], .025, ZLATA, m=.9, r=.25)
        if i % 2 == 0: [hadice(p, .016, '7fd0ff', sv=1.2) for p in ([(q, 1.05, .13), (q * 1.8, 1.5, .13), (q * 1.8, 1.95, .13)], [(q, -1.05, .13), (q * 1.8, -1.5, .13), (q * 1.8, -1.95, .13)], [(1.05, q, .13), (1.7, q * 1.8, .13), (2.65, q * 1.8, .13)], [(-1.05, q, .13), (-1.7, q * 1.8, .13), (-2.65, q * 1.8, .13)])]
    for x, y in ((-2.1, 1.2), (2.1, -1.3), (2.2, 1.3), (-2.1, -1.3)): K(x, y, .12, .6, .4, .13, '26364d', zk=.02); V(x + .5, y - .1, .12, .12, .28, MODRA, r=.25)
    K(-.0, 1.4, .8, .95, .7, .75, BILA, zk=.16, r=.2, kuze=.6); K(0, 1.04, 1.0, .74, .05, .36, '16233a', zk=.1, r=.08); [G(s * .17, 1.0, 1.19, .065, '6fd0ff', sv=4) for s in (-1, 1)]; V(0, 1.4, 1.55, .025, .28, 'c9d2dd', n=10); G(0, 1.4, 1.87, .07, '6fd0ff', sv=3); K(0, 1.4, .1, .75, .55, .66, SVETLA, zk=.14, r=.25); [hadice([(s * .42, 1.35, .6), (s * .72, 1.15, .5), (s * .6, .85, .42)], .08, BILA, r=.25) for s in (-1, 1)]
    return ((1.4, -5.6, 3.1), (0, .2, .6), 42), ((-2.6, -3.1, 1.5), (0, .5, .7), 40)
def priroda():
    zem('9fc97c', .95); teren(lambda x, y: .45 * noise.noise(Vector((x * .35, y * .35, 8))) + max(0, y) * .13 - .5 * math.exp(-((x - .6) ** 2 + (y + 1.2) ** 2) / 1.6), '98c676', 26, 16, 110, (0, 0, .3), r=.95); V(.6, -1.2, .08, 1.7, .02, '6fb2f2', r=.04); r = ZX(11)
    for _ in range(46):
        a, b = r.uniform(-6, 6), r.uniform(-1.4, 4.5)
        if (a - .6) ** 2 + (b + 1.2) ** 2 > 4.2: (smrk if r.random() < .4 else strom)(a, b, .25 + max(0, b) * .12, r.uniform(.7, 1.25), r.choice((LES, ZELENA, '6fa653')))
    x, y = -1.7, -1.5; G(x, y, .98, .3, 'b98254', s=(1.5, .8, .85), r=.9); [V(x + a, y + b, .28, .035, .6, 'a06c41', n=10) for a in (-.28, .28) for b in (-.1, .1)]; hadice([(x + .35, y, 1.05), (x + .52, y, 1.3), (x + .56, y, 1.45)], .1, 'b98254', r=.9); G(x + .64, y, 1.52, .13, 'b98254', s=(1.5, .8, .85), r=.9); [hadice([(x + .56, y + s * .06, 1.6), (x + .5, y + s * .2, 1.85), (x + .62, y + s * .26, 2.05)], .018, KREM) or hadice([(x + .51, y + s * .18, 1.8), (x + .68, y + s * .16, 1.95)], .015, KREM) for s in (-1, 1)]; G(x - .46, y, 1.05, .07, 'ffffff', r=.9)
    [mrak(a, b, c, s) for a, b, c, s in ((-3, 5, 4.2, 1.1), (3.4, 5, 4.6, 1.2))]; return ((.2, -8., 2.1), (0, 0, 1.15), 42), ((-3.9, -4.7, 1.6), (-.4, 0, 1.1), 38)
def zvirata():
    zem('b4d79a', .95)
    def pes(x, y, h, h2, s=1.): G(x, y, .42 * s, .3 * s, h, s=(.9, 1, 1.3), r=.9); G(x, y - .1 * s, .95 * s, .27 * s, h, r=.9); G(x, y - .34 * s, .87 * s, .12 * s, h2, r=.9); G(x, y - .46 * s, .9 * s, .045 * s, '22304a', r=.2); [G(x + q * .1 * s, y - .32 * s, 1.02 * s, .035 * s, '22304a', r=.05) for q in (-1, 1)]; [V(x + q * .13 * s, y - .28 * s, 0, .07 * s, .3 * s, h2) for q in (-1, 1)]
    pes(-1., 0, 'c98f58', KREM); [G(-1. + q * .27, -.05, .98, .13, '8a5a35', s=(.5, .8, 1.5), r=.9) for q in (-1, 1)]; hadice([(-1.1, .3, .2), (-1.5, .5, .3), (-1.6, .5, .6)], .06, 'c98f58', r=.9); T(-1., -.06, .72, .22, .035, CERV)
    pes(.5, -.1, 'aab4c1', BILA, .85); [V(.5 + q * .14, -.18, .98, .09, .2, 'aab4c1', r2=.01, n=12) for q in (-1, 1)]; hadice([(.6, .2, .12), (1.05, .3, .1), (1.2, -.1, .1), (1.0, -.35, .12)], .05, 'aab4c1', r=.9)
    G(1.9, .2, .34, .3, BILA, s=(1, 1.15, .95), r=.95); G(1.9, -.14, .62, .2, BILA, r=.95); [G(1.9 + q * .08, -.1, .95, .08, BILA, s=(.7, .5, 2.3), r=.95) for q in (-1, 1)]; [G(1.9 + q * .08, -.31, .66, .028, '22304a', r=.05) for q in (-1, 1)]; G(1.9, -.33, .59, .03, 'f0a0a8')
    [strom(a, 2.2 + b, s=1.2) for a, b in ((-3.4, .4), (-1.6, 1.2), (.6, 1.5), (2.8, .7), (4.4, 1.2))]; [V(-4 + i * .4, 1.5, 0, .06, .7, BILA, n=4) for i in range(22)]; [K(0, 1.5, z, 9, .05, .08, BILA) for z in (.25, .5)]; dum(-3.1, .7, .9, .9, .5, MODRA); return ((.9, -5.4, 1.5), (.3, 0, .65), 44), ((-2.8, -3.8, .8), (.2, 0, .65), 42)
def bydleni():
    zem('b4d79a', .95); hh = (CIHLA, MODRA, 'a9544a', '7c8ca3'); [dum(-3.6 + i * 1.8, .4 * (i % 2), 1.15, 1.1, .9, hh[i % 4], (KREM, BILA, 'f6e0c8', SVETLA)[i % 4], .08 * (i - 2)) for i in range(5)]; [dum(-4.4 + i * 1.9, 2.8, 1.2, 1.1, 1.05, hh[(i + 2) % 4], (BILA, KREM)[i % 2]) for i in range(6)]; [strom(-2.7 + i * 1.8, -.7, s=.55) for i in range(4)]; K(0, -1.7, 0, 30, 1., .02, 'c3cedb', zk=0, r=.8)
    T(-.5, -2.7, .1, .3, .07, ZLATA, m=.85, r=.22); K(.45, -2.7, .04, 1.3, .13, .1, ZLATA, m=.85, r=.22); [K(.8 + i * .2, -2.86, .04, .1, .24, .1, ZLATA, m=.85, r=.22) for i in range(2)]; auto(2.6, -1.7, BILA); return ((1.6, -7.4, 2.7), (0, 0, .65), 42), ((-3.6, -5., 1.4), (.1, 0, .7), 40)
def energie():
    zem('a9d08a', .95); teren(lambda x, y: .5 * noise.noise(Vector((x * .25, y * .3, 4))) + max(0, y) * .15, 'a6cf82', 26, 16, 80, (0, 0, .15), r=.95)
    for x, y, s, r in ((-2.7, 1.5, 1., .3), (0, 2.6, 1.1, 1.1), (2.9, 1.8, .95, .7)):
        V(x, y, 0, .1 * s, 3.2 * s, BILA, r2=.055 * s); K(x, y, 3.13 * s, .18, .45, .18, BILA, zk=.05); V(x, y - .3, 3.22 * s, .11, .14, BILA, rot=(pi / 2, 0, 0), stred=True)
        for q in range(3): a = r + q * 2 * pi / 3; o = P([(-.04, 0), (.1, .25), (.03, 1.45), (0, 1.5), (-.04, 1.4)], BILA, .03, (x, y - .36, 3.22 * s), (pi / 2, a, 0)); o.scale = (s, s, 1)
    for i in range(3):
        for j in range(2): X, Y = -1.9 + i * 1.6, -1.5 + j * .95; K(X, Y, .5, 1.4, .04, .75, '1d4d9e', rx=-.95, zk=.01, r=.12, kuze=1.); [K(X - .46 + q * .3, Y - .02, .52, .015, .045, .73, 'cfe0f7', rx=-.95, zk=0) for q in range(4)]; V(X, Y + .1, 0, .04, .6, 'c9d2dd', n=10)
    [mrak(a, b, c, s) for a, b, c, s in ((-4, 4, 4.4, .9), (1.6, 5, 5, 1.))]; [strom(a, b, .15, .8) for a, b in ((3.6, -.2), (4.4, .8), (-4.4, .2))]; return ((1.4, -8., 1.9), (0, .3, 1.75), 40), ((-4., -4.4, 1.1), (.3, .4, 1.4), 36)
def voda():
    K(0, 0, -.2, 60, 60, .2, 'dcebfb', zk=0, r=.3); teren(lambda x, y: .05 * sin(x * 2.2 + y) + .04 * sin(y * 3 - x), '4f9cf0', 26, 14, 150, (0, 1.6, .12), r=.05); K(0, -1.3, 0, 26, .5, .45, KAMEN); V(-1.4, -2.6, 0, .4, .95, 'e9f4ff', r2=.5, sklo=.95, r=.03); V(-1.4, -2.6, .05, .385, .62, '9fd0fb', r2=.45, r=.05, sklo=.6)
    V(1.2, -2.2, 0, .3, .1, 'd5dce6', m=.85, r=.15); hadice([(1.2, -2.2, .05), (1.2, -2.2, 1.3), (1.2, -2.3, 1.85), (.9, -2.5, 1.9), (.5, -2.65, 1.8), (.45, -2.65, 1.5)], .1, 'd5dce6', m=.85, r=.12); [G(.45, -2.65, z, .07 * s, '6fb2f2', s=(1, 1, 1.5), sklo=.6, r=.03) for z, s in ((1.2, 1), (.8, .85), (.45, .7))]
    [dum(-4 + i * 2, 6.4, 1.3, 1.2, 1., (CIHLA, MODRA)[i % 2]) for i in range(5)]; [strom(-5 + i * 2, 5.6, .1, .9) for i in range(6)]; return ((.8, -7.4, 2.1), (0, .2, .95), 42), ((-3.2, -5.6, 1.), (.1, -.8, .85), 42)
def evropa():
    zem(); K(0, 2.2, 0, 70, .15, 5, 'dfeafa'); V(0, 1.7, 2.15, 1.75, .12, '1f4fae', rot=(pi / 2, 0, 0), stred=True, r=.35, zk=.03); [hvezda(1.32 * sin(i * pi / 6), 1.63, 2.15 + 1.32 * cos(i * pi / 6), .21, 'f3c53c', .09, m=.4, r=.3) for i in range(12)]
    [vlajka(-4.4 + i * .9 + (3.9 if i > 2 else 0), .5, 0, 2.7, [('1f4fae', 0, 1)] if i % 2 else [(BILA, 0, .5), (NEBE, .5, 1)], .72) for i in range(6)]; globus(0, -.6, .75, .62, naklon=(.55, 0, -1.8)); V(0, -.6, 0, .35, .12, TMAVA); return ((1.2, -7.2, 1.9), (0, .4, 1.65), 42), ((-3.6, -4.8, 1.), (.2, .5, 1.75), 40)
def obchod():
    zem()
    for x, y, a, v, h in ((-2., .1, 1.2, 1.5, MODRA), (-.7, .5, 1., 1.2, CERV), (.45, .2, 1.1, 1.7, BILA)): K(x, y, 0, a, .6, v, h, zk=.03, r=.6); [hadice([(x - a * .22, y + s * .24, v - .02), (x - a * .2, y + s * .24, v + .38), (x + a * .2, y + s * .24, v + .38), (x + a * .22, y + s * .24, v - .02)], .025, 'f3ead9') for s in (-1, 1)]; hvezda(x, y - .31, v * .5, a * .2, ZLATA if h != CERV else BILA, .02)
    for i in range(11): hadice([(1.6 + i * .15, -.7, 1.1), (1.75 + i * .12, -.6, .5)], .014, 'c9d2dd', m=.8, r=.2); hadice([(1.6 + i * .15, .4, 1.1), (1.75 + i * .12, .3, .5)], .014, 'c9d2dd', m=.8, r=.2)
    for z, q in ((1.1, 0), (.8, .06), (.5, .13)): hadice([(1.6 + q, -.7 + q, z), (3.1 - q, -.7 + q, z), (3.1 - q, .4 - q, z), (1.6 + q, .4 - q, z), (1.6 + q, -.7 + q, z)], .022, 'c9d2dd', m=.8, r=.2)
    hadice([(3.1, -.7, 1.1), (3.5, -.7, 1.32), (3.5, .4, 1.32), (3.1, .4, 1.1)], .035, MODRA); [V(x, y, .12, .12, .07, '26364d', rot=(pi / 2, 0, 0), stred=True) or hadice([(x, y, .12), (x, y, .5)], .02, 'c9d2dd', m=.8) for x in (1.9, 2.9) for y in (-.5, .2)]; [K(1.95 + i * .4, -.15, .5, .34, .5, .5 + .2 * (i % 2), h, zk=.03) for i, h in enumerate((ZLATA, 'e9835a', ZELENA))]; [G(-3.4 + i * .3, -1.2 - .2 * (i % 2), .17, .17, (CERV, ZELENA)[i % 2], r=.25) for i in range(4)]; K(0, 2.6, 0, 70, .2, 5, 'dfeafa'); return ((1.4, -7., 2.1), (.4, 0, .9), 42), ((-3.8, -4.6, 1.2), (.4, 0, .85), 40)
def cestovani():
    zem(); K(-1.9, 0, .12, 1.4, .65, 1.9, MODRA, zk=.12, r=.35); [K(-2.35 + i * .3, -.335, .3, .07, .03, 1.55, '1f4fae', zk=.01) for i in range(4)]; [hadice([(-2.2, .1, 2.), (-2.2, .1, 2.6), (-1.6, .1, 2.6), (-1.6, .1, 2.)], .03, 'c9d2dd', m=.8)]; [V(-1.9 + s * .5, 0, .08, .08, .5, '26364d', rot=(pi / 2, 0, 0), stred=True) for s in (-1, 1)]; K(-.6, .2, 0, .9, .5, 1.15, ZLATA, zk=.1, r=.4); globus(1.8, .5, 1.05, .95, naklon=(.55, 0, -1.8)); V(1.8, .5, 0, .45, .1, TMAVA)
    e = [V(1.5, -.9, 2.55, .13, 1.5, BILA, rot=(0, pi / 2, 0), stred=True, r=.25), G(2.25, -.9, 2.55, .13, BILA, s=(1.8, 1, 1)), G(.75, -.9, 2.58, .13, BILA, s=(2, 1, .9)), P([(-.1, -1.1), (.12, -1.1), (.45, 0), (.12, 1.1), (-.1, 1.1), (.05, 0)], NEBE, .04, (1.4, -.9, 2.5)), P([(0, 0), (.32, 0), (.05, .42), (-.12, .42)], MODRA, .04, (.65, -.88, 2.62), (pi / 2, 0, 0)), P([(-.08, -.4), (.05, -.4), (.2, 0), (.05, .4), (-.08, .4)], NEBE, .03, (.72, -.9, 2.6))]
    [mrak(a, b, c, s) for a, b, c, s in ((3.4, 1.8, 3.4, .7), (-.6, 1.8, 3.5, .8), (-3.8, 1.6, 2.8, .6))]; K(-.2, -1.3, 0, .8, .55, .03, 'b8453f', rz=.3, zk=.01); K(-.05, -1.2, .03, .8, .55, .03, TMAVA, rz=-.1, zk=.01); return ((1., -7.2, 2.), (.1, 0, 1.4), 42), ((-3.8, -4.8, 1.5), (.2, 0, 1.35), 42)
def historie():
    zem('a9d08a', .95); teren(lambda x, y: 1.1 * math.exp(-(x * x + (y - 1) ** 2) / 7), '9fc97c', 26, 16, 90, (0, 0, .02), r=.95); Z = .95; K(0, 1.2, Z, 3., 1.7, 1.3, KAMEN, zk=.03, r=.9); K(0, .32, Z, .62, .12, .85, HNEDA)
    for x, y, r, v in ((-1.7, .5, .48, 2.1), (1.7, .5, .48, 2.1), (-1.6, 2, .5, 2.6), (1.6, 2, .5, 2.4), (.3, 1.7, .6, 3.4)):
        V(x, y, Z - .4, r, v + .4, 'e4ddcf', r=.9); [K(x + r * cos(a), y + r * sin(a), Z + v, .16, .16, .18, 'e4ddcf', rz=a, zk=.01) for a in [i * pi / 5 for i in range(10)]]; V(x, y, Z + v + .1, r * .95, r * 2.1, CIHLA if x < 1 else MODRA, r2=.01, r=.7); K(x, y - r, Z + v * .6, .12, .05, .3, '26364d')
    for i in range(12): K(-1.35 + i * .245, .36, Z + 1.3, .13, .13, .17, KAMEN, zk=.01)
    r = ZX(5); [strom(a, b, .2, s, r.choice((ZELENA, LES))) for a, b, s in ((-3.4, 0, .9), (-4.2, 1.2, 1.1), (3.4, -.1, .9), (4.3, 1, 1.1), (-2.6, -1.5, .7), (2.7, -1.6, .75))]; [dum(a, b, .8, .8, .6, CIHLA, KREM, w) for a, b, w in ((-1.5, -2.2, .2), (1.2, -2.4, -.2))]; mrak(-3, 5, 4.8, 1.); mrak(3, 6, 5.4, 1.2); return ((1.4, -9., 2.4), (0, .4, 2.05), 42), ((-4.6, -6.2, 1.4), (.1, .6, 2.1), 40)
def jidlo():
    zem('e6cda8', .4); V(0, 0, 0, 1.3, .07, BILA, r=.15); V(0, 0, .07, 1.05, .01, 'eaf2fc', r=.15); r = ZX(9); [G(.45 * cos(a), .45 * sin(a), .22, .24, h, r=.35) for a, h in ((0, CERV), (1.6, CERV), (3.2, CERV))]; [G(r.uniform(-.7, .7), r.uniform(-.7, .7), .16, .2, r.choice((ZELENA, '6fa653')), s=(1.3, 1, .35), sub=3, r=.7) for _ in range(16)]
    G(-2.6, .5, .42, .62, 'c68642', s=(1.5, .85, .72), r=.75); [K(-3 + i * .38, .28, .82, .06, .5, .03, 'f0d2a0', rz=.5, zk=.01) for i in range(3)]; V(2.2, .6, 0, .34, 1.15, 'dcecff', sklo=.9, r=.04); V(2.2, .6, .03, .32, .8, 'fffdf5', r=.2); [G(2.7 + .35 * i, -.7 - .25 * (i % 2), .27, .27, h, r=.3) or V(2.7 + .35 * i, -.7 - .25 * (i % 2), .5, .015, .12, HNEDA, n=8) for i, h in enumerate((CERV, ZELENA, ZLATA))]; [K(s * 1.65, 0, 0, .1, 1.7, .03, 'd5dce6', m=.85, r=.2) for s in (-1, 1)]; K(0, 3, 0, 70, .2, 4, 'eef4fc'); return ((.8, -5.8, 2.5), (.1, 0, .4), 42), ((-3.2, -3.6, 1.4), (0, 0, .4), 42)
def oslava():
    K(0, 0, -.2, 60, 60, .2, 'c9dcf6', zk=0); r = ZX(4); [panelak(-6.2 + i * 1.25, 1.2 + .8 * (i % 2), 1., 1., .8 + r.random() * 1.1, r.choice((BILA, KREM, SVETLA))) for i in range(11)]
    for x, y, z, s, h in ((-2.3, 3, 4, 1.25, ZLATA), (1., 3.4, 4.7, 1.5, '4f8df0'), (3.3, 2.8, 3.6, 1.05, 'ef6a62')):
        for i in range(46):
            t = math.acos(1 - 2 * (i + .5) / 46); a = i * 2.39996; d = Vector((sin(t) * cos(a), sin(t) * sin(a), cos(t))); p0 = Vector((x, y, z)); hadice([tuple(p0 + d * s * .3), tuple(p0 + d * s * .7 + Vector((0, 0, -.03))), tuple(p0 + d * s + Vector((0, 0, -.12)))], .017, h, sv=2.2); q = p0 + d * s + Vector((0, 0, -.12)); G(*q, .045, h, sub=2, sv=4)
    [postava(-2.4 + i * .55, -1.6 - .3 * (i % 3), r.choice((MODRA, CERV, ZLATA, BILA, SVETLA)), s=.8) for i in range(10)]; return ((.4, -8.6, 1.6), (.2, .6, 2.35), 38), ((-3.6, -6., .8), (.5, .8, 2.4), 36)
def hvezdy():
    zem('eef5fe', .6); K(0, 42, -2, 260, .2, 130, '3f7bd6', zk=0, r=.9); r = ZX(6); [smrk(x, y, 0, s, snih=True) for x, y, s in ((-4.6, 1.2, 1.1), (-5.6, -.2, .9), (-3.7, 2.6, .8), (4.3, 1.6, 1.), (5.3, .2, 1.2), (3.4, 3., .75))]; dum(3.1, .2, .9, .9, .7, CIHLA, KREM, -.25)
    al, be = -.55, .55; d = Vector((cos(al) * sin(be), -sin(al), cos(al) * cos(be))); c = Vector((-1.35, -.9, 1.7)); ro = (al, be, 0); na = lambda t: tuple(c + d * t)
    V(*na(.1), .27, 2.1, BILA, rot=ro, stred=True, r=.25); V(*na(1.2), .33, .55, MODRA, rot=ro, stred=True, r=.3); V(*na(1.46), .29, .05, '16305c', rot=ro, stred=True, r=.05); [V(*na(t), .285, .1, ZLATA, rot=ro, stred=True, m=.7, r=.3) for t in (-.55, .45)]; V(*na(-1.05), .2, .3, MODRA, rot=ro, stred=True); V(*na(-1.32), .1, .34, '22304a', rot=ro, stred=True)
    G(-1.35, -.9, 1.36, .17, '22304a'); V(-1.35, -.9, 1.12, .1, .25, MODRA); [hadice([(-1.35, -.9, 1.2), (-1.35 + .85 * cos(u), -.9 + .85 * sin(u), 0)], .055, HNEDA) for u in (.5, 2.6, 4.7)]
    G(2.75, 6., 5.3, .98, 'f1cd84', r=.55); [T(2.75, 6., 5.3, R, .055, h, rot=(1.22, .38, 0)) for R, h in ((1.32, 'fbe9bf'), (1.45, 'e2bd78'), (1.58, 'fbe9bf'), (1.71, 'd9b06a'))]; G(-3.9, 7., 5.6, .66, 'ecd0ae', r=.55); [T(-3.9, 7., 5.6 + q, .66 * cos(math.asin(q / .66)), .035, 'b98257') for q in (-.24, .02, .27)]; G(-1.1, 8., 6.9, .27, 'e4744c', r=.6)
    [G(r.uniform(-10, 10), 11., r.uniform(1.6, 10.5), r.choice((.03, .04, .055)), r.choice(('ffffff', 'ffffff', 'ffe9b0', 'dcebff')), sub=2, sv=5) for _ in range(110)]
    for x, z, q, h in ((.35, 4.95, .1, 'ffb98a'), (1.25, 4.75, .07, 'ffffff'), (.62, 4.12, .065, 'ffffff'), (.84, 4.2, .065, 'ffffff'), (1.06, 4.28, .065, 'ffffff'), (.55, 3.3, .07, 'ffffff'), (1.42, 3.5, .1, 'cfe4ff')): G(x, 9.5, z, q, h, sub=3, sv=7)
    return ((.35, -8.8, 1.7), (.15, .8, 2.75), 36), ((3.1, -7.2, 1.05), (-.15, 1.4, 2.95), 33)
def penize():
    zem(); K(-.6, 0, 0, 2.3, 1.6, .5, MODRA, zk=.12, r=.5); K(-.6, -.05, .5, 2.3, 1.5, .08, '1f4fae', zk=.03, r=.5); V(-.6, -.82, .32, .13, .06, ZLATA, rot=(pi / 2, 0, 0), stred=True, m=.8)
    r = ZX(2); [V(1.3 + r.uniform(-.3, 2.), r.uniform(-1.3, .9), .06, .34, .08, r.choice((ZLATA, 'dfe5ec')), rot=(r.uniform(-.1, .1), r.uniform(-.1, .1), 0), stred=True, m=.85, r=.27) for _ in range(12)]; [V(2.7, .9, i * .1, .36, .09, ZLATA, m=.85, r=.27) for i in range(9)]; [K(-3., .6, i * .035, 1.5, .8, .03, ('a9cdb0', 'b9d6fb', 'f1c9a8')[i % 3], rz=.1 + .04 * i, zk=.004) for i in range(12)]
    G(.9, 1.3, 1.25, .62, 'f2a9ae', s=(1.25, .95, .95), r=.35); G(1.68, 1.2, 1.25, .2, 'ee969d', s=(.6, 1, .9)); [V(.55 + a * .75, 1.05 + b * .5, .4, .11, .45, 'ee969d') for a in (0, 1) for b in (0, 1)]; [V(1.35, 1.3 + s * .32, 1.75, .12, .22, 'ee969d', r2=.02, n=12) for s in (-1, 1)]; G(1.42, .72, 1.4, .04, '22304a'); K(.85, 1.3, 1.82, .35, .06, .03, '8f4d55'); K(.9, 1.3, 0, 1.5, 1.1, .42, BILA, zk=.05); K(0, 3.2, 0, 70, .2, 5, 'dfeafa'); return ((1.2, -6.4, 2.2), (.2, .1, .75), 42), ((-3.2, -4.4, 1.5), (.3, .2, .75), 42)
TEMATA = [politika, svet, jednani, soud, ekonomika, penize, mesto, nemocnice, lekarna, veda, zima, bourka, slunce, divadlo, knihy, hudba, film, hokej, fotbal, sport, tenis, hasici, policie, doprava, skola, technika, priroda, zvirata, bydleni, energie, voda, evropa, obchod, cestovani, historie, jidlo, oslava, hvezdy]
def priprav():
    bpy.ops.wm.read_factory_settings(use_empty=True); M.clear(); s = bpy.context.scene; s.render.engine = 'CYCLES'; c = s.cycles; c.device = 'CPU'; c.samples = 14 if NAH else 24; c.use_adaptive_sampling = True; c.adaptive_threshold = .08; c.use_denoising = True; c.denoiser = 'OPENIMAGEDENOISE'; c.max_bounces = 7; c.transmission_bounces = 6; c.caustics_reflective = c.caustics_refractive = False; c.sample_clamp_indirect = 4; c.seed = 7
    s.render.resolution_x, s.render.resolution_y = (480, 270) if NAH else (1152, 648); s.render.resolution_percentage = 100; s.render.use_persistent_data = True; s.view_settings.view_transform = 'AgX'; s.view_settings.look = 'AgX - Punchy'; s.view_settings.exposure = .85; s.render.image_settings.file_format = 'PNG'
    w = bpy.data.worlds.new('w'); s.world = w; w.use_nodes = True; n = w.node_tree; b = next(x for x in n.nodes if x.type == 'BACKGROUND'); q = n.nodes.new('ShaderNodeTexCoord'); g = n.nodes.new('ShaderNodeSeparateXYZ'); r = n.nodes.new('ShaderNodeValToRGB')
    n.links.new(q.outputs['Generated'], g.inputs[0]); n.links.new(g.outputs['Z'], r.inputs[0]); n.links.new(r.outputs[0], b.inputs[0]); e = r.color_ramp.elements; e[0].position = .0; e[0].color = hexc('c4defd'); e[1].position = .42; e[1].color = hexc('4a92f2'); b.inputs[1].default_value = .85
    bpy.ops.object.light_add(type='SUN', location=(0, 0, 9), rotation=(radians(46), radians(8), radians(-38))); l = bpy.context.object.data; l.energy = 4.2; l.angle = radians(5); l.color = (1, .95, .87)
    bpy.ops.object.light_add(type='AREA', location=(-7, -6, 6)); o = bpy.context.object; o.data.energy = 330; o.data.size = 6; o.data.color = (.8, .89, 1); o.rotation_euler = (Vector((0, 0, 1)) - o.location).to_track_quat('-Z', 'Y').to_euler()
def upr(o):
    from PIL import ImageEnhance as E
    return E.Contrast(E.Brightness(E.Color(o).enhance(1.32)).enhance(1.06)).enhance(1.07)
def nataz(f):
    cil = pathlib.Path('/tmp/podklady') if NAH else D; cil.mkdir(parents=True, exist_ok=True)
    if not NAH and all((cil / f'{f.__name__}-{i}.webp').exists() for i in (1, 2)): return
    priprav(); z = f(); s = bpy.context.scene
    for i, (kde, kam, oh) in enumerate(z, 1):
        c = bpy.data.cameras.new('c'); c.lens = oh; o = bpy.data.objects.new('c', c); bpy.context.collection.objects.link(o); o.location = kde; v = Vector(kam) - Vector(kde); o.rotation_euler = v.to_track_quat('-Z', 'Y').to_euler(); c.dof.use_dof = True; c.dof.focus_distance = v.length * .96; c.dof.aperture_fstop = 1.6; s.camera = o
        p = f'/tmp/podklad-{f.__name__}-{i}.png'; s.render.filepath = p; bpy.ops.render.render(write_still=True)
        from PIL import Image; upr(Image.open(p).convert('RGB')).save(cil / f'{f.__name__}-{i}.webp', quality=84, method=6); print('HOTOVO', f.__name__, i, flush=True)
if __name__ == '__main__':
    chci = [a for a in sys.argv[1:] if a[0] != '-']; chyby = []
    for f in TEMATA:
        if not chci or f.__name__ in chci:
            try: nataz(f)
            except Exception as e: import traceback; traceback.print_exc(); chyby.append(f.__name__)
    print('CHYBY', chyby)
