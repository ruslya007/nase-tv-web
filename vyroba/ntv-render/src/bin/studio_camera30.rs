use serde::Deserialize;
type V=[f64;3];
#[derive(Clone, Deserialize)]
struct Camera { id:String, position:V, target:V, fov:f64 }
#[derive(Deserialize)]
struct Scene { cameras:Vec<Camera>, objects:Vec<Object> }
#[derive(Deserialize)]
struct Object { center:V, size:V, color:V }
fn sub(a:V,b:V)->V {[a[0]-b[0],a[1]-b[1],a[2]-b[2]]}
fn dot(a:V,b:V)->f64 {a.iter().zip(b).map(|(x,y)|x*y).sum()}
fn cross(a:V,b:V)->V {[a[1]*b[2]-a[2]*b[1],a[2]*b[0]-a[0]*b[2],a[0]*b[1]-a[1]*b[0]]}
fn unit(a:V)->Option<V>{let n=dot(a,a).sqrt(); if n.is_finite() && n>1e-9 {Some(a.map(|x|x/n))} else {None}}
fn project(c:&Camera,p:V,aspect:f64)->Option<[f64;2]>{
    if !(1.0..179.0).contains(&c.fov) || !aspect.is_finite() || aspect<=0.0 {return None;}
    let f=unit(sub(c.target,c.position))?;
    let r=unit(cross(f,[0.,1.,0.]))?;
    let u=cross(r,f);
    let d=sub(p,c.position);
    let z=dot(d,f);
    if !z.is_finite() || z<=0.01 {return None;}
    let scale=(c.fov.to_radians()/2.).tan();
    Some([dot(d,r)/(z*scale*aspect),dot(d,u)/(z*scale)])
}
fn main(){
    let path=std::env::args().nth(1).expect("studio JSON path");
    let scene:Scene=serde_json::from_str(&std::fs::read_to_string(path).expect("read scene")).expect("parse scene");
    if let Some(output)=std::env::args().nth(2) {
        let id=std::env::args().nth(3).unwrap_or_else(||"wide".into());
        let c=scene.cameras.iter().find(|c|c.id==id).expect("camera ID");
        let svg=if std::env::args().nth(4).as_deref()==Some("solid"){solid(c,&scene.objects)}else{wireframe(c,&scene.objects)};
        std::fs::write(output,svg).expect("write SVG");
        return;
    }
    for c in scene.cameras {
        println!("{}: target NDC {:?}",c.id,project(&c,c.target,16./9.).expect("valid camera"));
    }
}
#[cfg(test)]
mod tests{
    use super::*;
    #[test] fn perspective(){
        let c=Camera{id:"test".into(),position:[0.,0.,5.],target:[0.,0.,0.],fov:90.};
        assert_eq!(project(&c,c.target,1.),Some([0.,0.]));
        assert!(project(&c,[0.,0.,6.],1.).is_none());
        assert!((project(&c,[1.,0.,0.],1.).unwrap()[0]-0.2).abs()<1e-9);
    }
}

#[derive(Deserialize)]
struct Keyframe { time:f64, position:V, target:V, fov:f64 }
fn sample(keys:&[Keyframe],t:f64)->Option<Camera>{
    if keys.is_empty() || !t.is_finite() || keys.iter().any(|k| !k.time.is_finite() || !(1.0..179.0).contains(&k.fov) || k.position.iter().chain(k.target.iter()).any(|x| !x.is_finite())) || keys.windows(2).any(|w| w[0].time>=w[1].time){return None;}
    let make=|k:&Keyframe| Camera{id:"trajectory".into(),position:k.position,target:k.target,fov:k.fov};
    if t<=keys[0].time{return Some(make(&keys[0]));}
    for w in keys.windows(2){
        if t<=w[1].time{
            let k=(t-w[0].time)/(w[1].time-w[0].time);
            let e=k*k*(3.-2.*k);
            let mix=|a:V,b:V| std::array::from_fn(|i|a[i]+(b[i]-a[i])*e);
            return Some(Camera{id:"trajectory".into(),position:mix(w[0].position,w[1].position),target:mix(w[0].target,w[1].target),fov:w[0].fov+(w[1].fov-w[0].fov)*e});
        }
    }
    keys.last().map(make)
}
#[test]
fn trajectory_midpoint(){
    let keys=[Keyframe{time:0.,position:[0.,1.,5.],target:[0.,1.,0.],fov:60.},Keyframe{time:4.,position:[2.,1.,3.],target:[0.,1.,0.],fov:40.}];
    let c=sample(&keys,2.).unwrap();
    assert_eq!(c.position,[1.,1.,4.]);
    assert_eq!(c.fov,50.);
    assert!(project(&c,c.target,16./9.).is_some());
}

fn wireframe(c:&Camera,objects:&[Object])->String{
    use std::fmt::Write;
    let mut svg=String::from(r##"<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1280 720"><rect width="1280" height="720" fill="#eef4fb"/>"##);
    for o in objects{
        let points:Vec<_>=(0..8).map(|i|{
            let p=std::array::from_fn(|j|o.center[j]+o.size[j]*if i&(1<<j)==0 {-0.5}else{0.5});
            project(c,p,16./9.).map(|p|[640.+640.*p[0],360.-360.*p[1]])
        }).collect();
        let rgb=o.color.map(|v|(v.clamp(0.,1.)*255.) as u8);
        for i in 0..8 {for j in 0..3{
            let k=i^(1<<j);
            if i<k {if let (Some(a),Some(b))=(points[i],points[k]){
                write!(svg,r#"<line x1="{}" y1="{}" x2="{}" y2="{}" stroke="rgb({},{},{})" stroke-width="2"/>"#,a[0],a[1],b[0],b[1],rgb[0],rgb[1],rgb[2]).unwrap();
            }}
        }}
    }
    svg.push_str("</svg>");svg
}

fn solid(c:&Camera,objects:&[Object])->String{
    use std::fmt::Write;
    let mut svg=String::from(r##"<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1280 720"><rect width="1280" height="720" fill="#eef4fb"/>"##);
    let Some(f)=unit(sub(c.target,c.position)) else{return svg+"</svg>";};
    let mut faces=Vec::new();
    for o in objects{
        let vertices:[V;8]=std::array::from_fn(|i|std::array::from_fn(|j|o.center[j]+o.size[j]*if i&(1<<j)==0 {-0.5}else{0.5}));
        for (ids,n) in [([0,4,6,2],[-1.,0.,0.]),([1,3,7,5],[1.,0.,0.]),([0,1,5,4],[0.,-1.,0.]),([2,6,7,3],[0.,1.,0.]),([0,2,3,1],[0.,0.,-1.]),([4,5,7,6],[0.,0.,1.])]{
            let center:V=std::array::from_fn(|j|ids.iter().map(|&i|vertices[i][j]).sum::<f64>()/4.);
            if dot(n,sub(c.position,center))<=0. {continue;}
            let points:Option<Vec<_>>=ids.iter().map(|&i|project(c,vertices[i],16./9.)).collect();
            if let Some(points)=points{
                let depth=dot(sub(center,c.position),f);
                let light=0.82+0.18*dot(n,unit([0.4,1.,0.6]).unwrap()).max(0.);
                let rgb=o.color.map(|v|(v.clamp(0.,1.)*light*255.) as u8);
                faces.push((depth,points,rgb));
            }
        }
    }
    faces.sort_by(|a,b|b.0.total_cmp(&a.0));
    for (_,points,rgb) in faces{
        let coords=points.iter().map(|p|format!("{},{}",640.+640.*p[0],360.-360.*p[1])).collect::<Vec<_>>().join(" ");
        write!(svg,r#"<polygon points="{}" fill="rgb({},{},{})"/>"#,coords,rgb[0],rgb[1],rgb[2]).unwrap();
    }
    svg.push_str("</svg>");svg
}
