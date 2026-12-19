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

void main() {
  vec2 P = crop.xy + gl_FragCoord.xy * crop.z;
  float X = P.x, Y = P.y;
  float q = pow((X - hc.x) / hr.x, 2.0) + pow((Y - hc.y) / hr.y, 2.0);
  float mask = S((1.7 - q) / 0.8) * S(Y / (46.0 * s));
  float depth = 115.0 * sqrt(max(0.0, 1.0 - q));               // v jednotkách referenčního portrétu
  float dx = mask * ((0.65 * depth + 34.0) * s * yaw - (Y - hc.y - 50.0 * s) * roll) + 1.8 * s * sway * S(Y / (180.0 * s));
  float dy = mask * ((0.007 * depth + 0.36) * nod * s + (X - hc.x) * roll) - breath * s * S(Y / (410.0 * s));
  col = vec4(tex(vec2(X - dx, Y - dy)), 1.0);
}
