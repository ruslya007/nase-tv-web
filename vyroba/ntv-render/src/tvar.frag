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
  float tc = clamp(t, 0.0, 1.0), sn = max(0.,sin(3.14159265 * tc)), sh = pow(sn, 0.8);
  float Hu = eH[i].x, Hl = eH[i].y;
  float up = -Hu * sh, lo = Hl * sn;
  float bl = 0.;
  float rl = bl * 0.28 * Hl * sn;                        // zvednutí spodního víčka
  float seam = lo - rl + 1.2 * sn;                       // zavřené oko: horní víčko dosedne na spodní
  float A = up - 1.25 * Hu - 4.0, Lz = 0.4 * Hu * sh + 1.0;
  float h = mix(up, seam, bl) - aper[i] * sh;            // okraj horního víčka
  float side = smoothstep(-0.14, 0.04, t) * (1.-smoothstep(0.96, 1.14, t));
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
    float op = smoothstep(h, h + 2.0, v) * (1.-smoothstep(lo - 2.0, lo, v));
    ts -= gaze * op * exp(-dot(p - c, p - c) / (2.6 * r * r)) * sign(n.x);
  }
  k = smoothstep(h - 0.7, h + 0.7, v);
  shade *= 1.0 - w * 0.18 * smoothstep(0.03, 0.3, bl) * exp(-abs(v-h+1.));
  lid = mix(p, a + n * (t * L) + m * vl, w);
  open = mix(p, a + n * ts + m * vo, w);
}

// Adapted from Eva27. Coordinates are normalized to 64 portrait pixels per eye.
uniform sampler2D shut;
uniform vec3 exposure[2];
float sweep(float y,float z,float a,float radius){
 return radius*sin(mix(asin(clamp(y/radius,-1.,1.)),asin(clamp(z/radius,-1.,1.)),a));
}
float sq(float x){return x*x;}
vec3 closeEye(vec2 p,int i,vec3 base){
 vec2 axis=eOut[i]-eIn[i];
 float scale=length(axis)/64.;
 if(scale<0.1||blink[i]<0.001)return base;
 vec2 n=normalize(axis),m=vec2(-n.y,n.x)*sign(n.x);
 vec2 center=(eOut[i]+eIn[i])*0.5;
 float r=dot(p-center,n)/scale,y=dot(p-center,m)/scale;
 if(abs(r)>45.||y< -38.||y>39.)return base;
 float q=clamp(r/32.,-1.,1.);
 float arc=max(0.,1.-q*q);
 float fade=S((45.-abs(r))/12.)*S((y+38.)/15.)*S((39.-y)/15.);
 float top=-eH[i].x/scale*pow(arc,0.78);
 float lo=eH[i].y/scale*pow(arc,0.87);
 float seam=lo*0.73;
 float rad=sqrt(max(225.,1225.-r*r));
 float dir=i==0?-1.:1.;
 float cx=i==0?195.:320.;
 float cy=i==0?189.:183.;
 float ridge=i==0?15.+q-6.*q*q:16.-q-7.*q*q;
 vec3 result=vec3(0.);
 for(int j=0;j<3;j++){
  float a=exposure[i][j];
  float h=sweep(top,seam,a,rad);
  float b=sweep(lo,seam,a*(1.55-.55*a),rad);
  float rel=y-h;
  vec2 u=p+n*scale*a*(0.4+1.05*S((r+24.)/50.))*fade;
  vec3 face=tex(u+m*scale*min(1.35,lo-b)*exp(-sq((y-b)/15.))*fade);
  face=mix(face,base,S((b-y+1.)/2.)*S((32.-abs(r))/5.));
  vec3 upper=tex(u-m*scale*(h-top)*S((y-top+19.)/(19.+h-top)));
  float sy=ridge+(rel<0.?rel*(1.+0.26*(1.-a)):rel/(0.32+0.68*a));
  vec2 uv=vec2(cx+dir*r,cy+sy)/vec2(512.,384.);
  vec3 skin=texture(shut,uv).rgb;
  vec3 tone=tex(center+m*scale*36.);
  vec3 ref=texture(shut,vec2(cx,cy+4.)/vec2(512.,384.)).rgb;
  vec2 pore=u+m*scale*(47.-0.25*(h-top));
  vec3 detail=tex(pore)-0.5*(tex(pore+2.*n)+tex(pore-2.*n));
  skin+=(clamp((tone-ref)*0.72,vec3(-0.15),vec3(0.15))+clamp(detail,vec3(-0.024),vec3(0.024)))*S((-rel-1.)/5.)*S((y+27.)/12.);
  upper=mix(upper,skin,S(a/0.48));
  float bg=0.5*(texture(shut,uv+vec2(0.,0.008)).g+texture(shut,uv-vec2(0.,0.008)).g);
  float dark=clamp((bg-skin.g)*5.3,0.,1.);
  upper=mix(upper,min(upper,face*(1.-0.58*dark)),S((rel-1.)/4.)*S(a/0.4));
  float cover=S((4.+13.*a-rel)/6.)*S((43.-abs(r))/10.);
  vec3 c=mix(face,upper,cover);
  c*=1.-0.24*a*S((42.-abs(r))/9.)*exp(-sq(rel/1.45));
  result+=mix(base,c,fade*S(a/0.15))/3.;
 }
 return result;
}

uniform vec4 speech;
uniform vec2 mouth,gesture;
uniform vec4 curve;
uniform sampler2D teeth;
float bell(float x){return exp(-x*x);}
vec4 lips(inout vec2 pos){
 float sc=max(curve.x/41.,0.01);
 vec2 p=(pos-mouth)/sc;
 float a=speech.x, o=speech.y, u=speech.z, e=speech.w;
 if((a<=0.0 && gesture.x<=0.) || abs(p.x)>125.0 || abs(p.y)>115.0) return vec4(0);
 float pull=e-0.85*o-1.08*u;
 float cheek=bell((abs(p.x)-54.0)/32.0)*bell((p.y+23.0)/32.0);
 float edge=1.0-smoothstep(95.0,125.0,abs(p.x));
 float x=p.x-2.8*pull*sin(clamp(p.x/41.0,-1.0,1.0)*3.141593)*bell(p.y/22.0);
 float smile=gesture.x;
 float y=p.y+edge*((1.9*pull+1.3*a+2.7*smile)*cheek+4.0*smile*bell((abs(x)-41.)/20.)*bell(p.y/22.));
 float line=mix(curve.z,x<0.?curve.y:curve.w,pow(min(1.,abs(x)/41.),2.5))/sc;
 float z=y-line;
 float q=x/(41.-17.*o-21.*u);
 float arc=pow(max(0.,1.-q*q),0.77-0.24*(o+u));
 float hi=-(5.+3.*o+4.*u+1.6*e)*a*arc, lo=18.*a*arc;
 float sy=y-10.*a*bell(x/69.)*smoothstep(-5.,39.,z)*(1.-smoothstep(70.,105.,z))*edge;
 sy-=z<hi?hi*bell((z-hi)/16.):(z>lo?lo*bell((z-lo)/25.):-z);
 pos=mouth+sc*vec2(x,sy);
 float k=S((z-hi+0.5)/1.35)*S((lo-z+0.5)/1.35)*S((lo-hi)/1.9);
 if(k<=0.)return vec4(0.);
 q=clamp(q,-1.,1.);
 float r=pow(clamp((z-hi)/max(0.05,lo-hi),0.,1.),1.17);
 vec2 uv=vec2(198.+38.*q,160.+5.*u-2.*q+8.*q*q+r*(29.-5.*u-20.*q*q))/vec2(384.,288.);
 return vec4(texture(teeth,uv).rgb*(0.71+0.28*S(a/0.4)),k);
}
uniform sampler2D credit262;
uniform float creditH;
void main() {
  vec2 P = crop.xy + gl_FragCoord.xy * crop.z;
  float X = P.x, Y = P.y;
  float q = sq((X-hc.x)/hr.x)+sq((Y-hc.y)/hr.y);
  float mask = S((1.7 - q) / 0.8) * S(Y / (46.0 * s));
  float depth = 115.0 * sqrt(max(0.0, 1.0 - q));               // v jednotkách referenčního portrétu
  float dx = mask * ((0.65 * depth + 34.0) * s * yaw - (Y - hc.y - 50.0 * s) * roll) + 1.8 * s * sway * S(Y / (180.0 * s));
  float dy = mask * ((0.007 * depth + 0.36) * nod * s + (X - hc.x) * roll) - breath * s * S(Y / (410.0 * s));
  vec2 Q = vec2(X - dx, Y - dy);
  for(int j=0;j<2;j++){
    vec2 d=(Q-0.5*(eOut[j]+eIn[j]))/s;
    Q.y+=s*gesture.y*2.35*bell(d.x/25.)*bell((d.y+22.)/8.);
  }
  vec4 innerLip=lips(Q);
  float shade = 1.0;
  vec2 lid, open; float k, w;
  eye(Q, 0, shade, lid, open, k, w);
  if (w <= 0.0) eye(Q, 1, shade, lid, open, k, w);
  vec3 c = k >= 1.0 ? tex(open) : (k <= 0.0 ? tex(lid) : mix(tex(lid), tex(open), k));
  c=closeEye(Q,0,c); c=closeEye(Q,1,c);
  col = vec4(mix(c * shade,innerLip.rgb,innerLip.a), 1.0);

  if(creditH>0.){
    vec2 uv=(gl_FragCoord.xy*1080./creditH-vec2(36.,950.))/vec2(610.,94.);
    if(all(greaterThanEqual(uv,vec2(0.))) && all(lessThan(uv,vec2(1.))))
        col.rgb=texture(credit262,uv).rgb;
  }
}
