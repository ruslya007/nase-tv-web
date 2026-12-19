#version 330 core
// Naše TV – deformace portrétu moderátorky v jednom průchodu.
// Souřadnice: pixely portrétu, řádek 0 nahoře (glReadPixels pak vydá snímek od horního řádku).
uniform sampler2D img;
uniform vec2 isz;        // velikost portrétu v px
uniform vec3 crop;       // posun x, y a měřítko: pixel výstupu -> pixel portrétu
uniform vec2 hc;         // střed hlavy
uniform vec2 hr;         // poloměry hlavy
uniform float s;         // měřítko vůči referenčnímu portrétu 627 px
uniform float yaw, roll, nod, breath, sway;
// oči: vnější a vnitřní koutek, výška horního a dolního víčka (px), střed a poloměr duhovky
uniform vec2 eOut[2], eIn[2], eH[2];
uniform vec3 eIris[2];
uniform float blink[2], aper[2], gaze;
out vec4 col;

float S(float x) { x = clamp(x, 0.0, 1.0); return x * x * (3.0 - 2.0 * x); }

// bikubické vzorkování Catmull-Rom (16 texelů), ostřejší než lineární
vec4 cr(float t) {
  return vec4(t * (-0.5 + t * (1.0 - 0.5 * t)), 1.0 + t * t * (-2.5 + 1.5 * t), t * (0.5 + t * (2.0 - 1.5 * t)), t * t * (-0.5 + 0.5 * t));
}
vec3 tex(vec2 p) {
  p = clamp(p, vec2(0.5), isz - 0.5) - 0.5;
  vec2 f = fract(p); ivec2 b = ivec2(p - f) - 1; ivec2 mx = ivec2(isz) - 1;
  vec4 wx = cr(f.x), wy = cr(f.y);
  vec3 acc = vec3(0.0);
  for (int j = 0; j < 4; j++) {
    vec3 row = vec3(0.0);
    for (int i = 0; i < 4; i++) row += wx[i] * texelFetch(img, clamp(b + ivec2(i, j), ivec2(0), mx), 0).rgb;
    acc += wy[j] * row;
  }
  return clamp(acc, 0.0, 1.0);
}

// Mrknutí: horní víčko sjede po celé šířce oka. Pás řas se posouvá beze změny tloušťky, natahuje se kůže nad ním.
// Spodní víčko se zvedne jen trochu, vnitřní koutek zůstává. aper > 0 oko po mrknutí víc otevře, < 0 přivře.
// Vrací souřadnici pro víčko (lid) a pro otevřené oko (open), k = podíl open (vyhlazený okraj), w = síla vlivu.
void eye(vec2 p, int i, inout float shade, out vec2 lid, out vec2 open, out float k, out float w) {
  lid = p; open = p; k = 1.0; w = 0.0;
  vec2 a = eOut[i], d = eIn[i] - a; float L = length(d); if (L < 2.0) return;
  vec2 n = d / L; vec2 m = vec2(-n.y, n.x); if (m.y < 0.0) m = -m;
  float t = dot(p - a, n) / L, v = dot(p - a, m);
  float tc = clamp(t, 0.0, 1.0), sn = sin(3.14159265 * tc), sh = pow(sn, 0.8);
  float Hu = eH[i].x, Hl = eH[i].y;
  float up = -Hu * sh, lo = Hl * sn;
  float bl = blink[i];
  float rl = bl * 0.28 * Hl * sn;                        // zvednutí spodního víčka
  float seam = lo - rl + 1.2 * sn;                       // zavřené oko: horní víčko dosedne na spodní
  float A = up - 1.25 * Hu - 4.0, Lz = 0.4 * Hu * sh + 1.0;
  float h = mix(up, seam, bl) - aper[i] * sh;            // okraj horního víčka
  float side = smoothstep(-0.14, 0.04, t) * smoothstep(1.14, 0.96, t);
  float vert = smoothstep(A - 8.0, A, v) * (1.0 - smoothstep(lo + 14.0, lo + 24.0, v));
  w = side * vert;
  if (w <= 0.0) return;
  // větev víčka (nad okrajem)
  float vl = v;
  if (v > h - Lz) vl = up - (h - v);
  else if (v > A) vl = A + (v - A) * (up - Lz - A) / max(h - Lz - A, 0.5);
  // větev otevřeného oka (pod okrajem)
  float vo = v, ts = t * L;
  if (h < up && v < 0.0) vo = up + (v - h) * (0.0 - up) / max(0.0 - h, 0.5);
  vo += rl * smoothstep(lo - 7.0, lo, v) * (1.0 - smoothstep(lo, lo + 16.0, v));
  if (v > h && v < lo) {
    vec2 c = eIris[i].xy; float r = eIris[i].z;
    float op = smoothstep(h, h + 2.0, v) * smoothstep(lo, lo - 2.0, v);
    ts -= gaze * op * exp(-dot(p - c, p - c) / (2.6 * r * r)) * sign(n.x);
  }
  k = smoothstep(h - 0.7, h + 0.7, v);
  shade *= 1.0 - w * 0.18 * smoothstep(0.03, 0.3, bl) * exp(-pow((v - h + 1.0) / 2.0, 2.0));
  lid = mix(p, a + n * (t * L) + m * vl, w);
  open = mix(p, a + n * ts + m * vo, w);
}

void main() {
  vec2 P = crop.xy + gl_FragCoord.xy * crop.z;
  float X = P.x, Y = P.y;
  float q = pow((X - hc.x) / hr.x, 2.0) + pow((Y - hc.y) / hr.y, 2.0);
  float mask = S((1.7 - q) / 0.8) * S(Y / (46.0 * s));
  float depth = 115.0 * sqrt(max(0.0, 1.0 - q));               // v jednotkách referenčního portrétu
  float dx = mask * ((0.65 * depth + 34.0) * s * yaw - (Y - hc.y - 50.0 * s) * roll) + 1.8 * s * sway * S(Y / (180.0 * s));
  float dy = mask * ((0.007 * depth + 0.36) * nod * s + (X - hc.x) * roll) - breath * s * S(Y / (410.0 * s));
  vec2 Q = vec2(X - dx, Y - dy);
  float shade = 1.0;
  vec2 lid, open; float k, w;
  eye(Q, 0, shade, lid, open, k, w);
  if (w <= 0.0) eye(Q, 1, shade, lid, open, k, w);
  vec3 c = k >= 1.0 ? tex(open) : (k <= 0.0 ? tex(lid) : mix(tex(lid), tex(open), k));
  col = vec4(c * shade, 1.0);
}
