#version 330 core
uniform vec3 eye, forwardDir, dx, dy;
uniform int blocks, layers;
uniform vec3 center[32], extent[32], tint[32];
uniform vec3 origin[2], normal[2], axis[2];
uniform vec2 sizeM[2];
uniform sampler2D tex0, tex1;
out vec4 result;

void main() {
    // ReadPixels row zero is the first row sent to FFmpeg.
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
    vec4 farColor=vec4(0.), nearColor=vec4(0.);
    float closest=depth;
    for(int i=0;i<layers;i++){
        float denom=dot(ray,normal[i]);
        if(denom>=-1e-9) continue;
        float t=dot(origin[i]-eye,normal[i])/denom;
        if(t<=0. || t>=depth) continue;
        vec3 p=eye+ray*t-origin[i];
        vec2 uv=.5+vec2(dot(p,axis[i]),-p.y)/sizeM[i];
        if(any(lessThan(uv,vec2(0.))) || any(greaterThanEqual(uv,vec2(1.)))) continue;
        vec4 c=i==0 ? textureLod(tex0,uv,0.) : textureLod(tex1,uv,0.);
        if(t<=closest){farColor=nearColor; nearColor=c; closest=t;}
        else farColor=c;
    }
    color=mix(color,farColor.rgb,farColor.a);
    result=vec4(mix(color,nearColor.rgb,nearColor.a),1.);
}
