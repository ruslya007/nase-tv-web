#version 330 core
// 2.42: zrcadlo CPU reference (scena238.rs render + vzorek). Až 4 plochy, skládání odzadu dopředu.
uniform vec3 eye, forwardDir, dx, dy;
uniform int blocks, layers;
uniform vec3 center[32], extent[32], tint[32];
uniform vec3 origin[4], normal[4], axis[4];
uniform vec2 sizeM[4], texel[4];
uniform sampler2D tex[4];
uniform float okraj;
out vec4 result;

vec4 vzorek(int i, vec2 uv) {
    // indexy samplerů musí být konstantní výrazy (GLSL 3.30)
    if (i == 0) return textureLod(tex[0], uv, 0.);
    if (i == 1) return textureLod(tex[1], uv, 0.);
    if (i == 2) return textureLod(tex[2], uv, 0.);
    return textureLod(tex[3], uv, 0.);
}

vec4 plocha(int i, vec2 uv) {
    vec4 c = vzorek(i, uv);
    // okraj vlasů: u poloprůhledných texelů barva z texelu blíž ke středu (8bit hranice jako v CPU)
    float a = floor(c.a * 255. + .5);
    if (okraj > 0. && a > 0. && a < 255.) {
        vec2 d = (vec2(.5) - uv) * texel[i];
        float n = length(d);
        if (n > 1e-9) c.rgb = vzorek(i, uv + d * (okraj / n) / texel[i]).rgb;
    }
    return c;
}

void main() {
    // ReadPixels řádek 0 = první řádek posílaný do FFmpeg (horní řádek obrazu).
    vec3 ray = forwardDir + dx*(gl_FragCoord.x-960.) + dy*(540.-gl_FragCoord.y);
    vec3 color = vec3(.95,.98,1.);
    float depth = 1e30;
    for(int i=0;i<blocks;i++){
        vec3 d=center[i]-eye;
        float lo=0., hi=1e30, light=1.;
        for(int j=0;j<3;j++){
            float h=extent[i][j]*.5;
            if(abs(ray[j])<1e-10){
                if(abs(d[j])>h) hi=-1.;
                continue;
            }
            float a=(d[j]-h)/ray[j], b=(d[j]+h)/ray[j];
            if(min(a,b)>lo){
                lo=min(a,b);
                light=vec3(.94,1.04,1.)[j];
            }
            hi=min(hi,max(a,b));
        }
        if(lo>0. && hi>=lo && lo<depth){depth=lo; color=tint[i]*light;}
    }
    // zásahy ploch před nejbližším kvádrem, seřazené od nejvzdálenější
    float tt[4]; vec4 cc[4]; int n=0;
    for(int i=0;i<layers;i++){
        float denom=dot(ray,normal[i]);
        if(denom>=-1e-9) continue;
        float t=dot(origin[i]-eye,normal[i])/denom;
        if(t<=0. || t>=depth) continue;
        vec3 p=eye+ray*t-origin[i];
        vec2 uv=.5+vec2(dot(p,axis[i]),-p.y)/sizeM[i];
        if(any(lessThan(uv,vec2(0.))) || any(greaterThanEqual(uv,vec2(1.)))) continue;
        tt[n]=t; cc[n]=plocha(i,uv); n++;
    }
    for(int a=1;a<n;a++){            // vkládání podle t sestupně (max. 4 prvky)
        for(int b=a;b>0 && tt[b]>tt[b-1];b--){
            float t0=tt[b]; tt[b]=tt[b-1]; tt[b-1]=t0;
            vec4 c0=cc[b]; cc[b]=cc[b-1]; cc[b-1]=c0;
        }
    }
    for(int i=0;i<n;i++) color=mix(color,cc[i].rgb,cc[i].a);
    result=vec4(color,1.);
}
