use serde::Deserialize;
type V=[f64;3];
#[derive(Deserialize)]
struct Camera { id:String, position:V, target:V, fov:f64 }
#[derive(Deserialize)]
struct Scene { cameras:Vec<Camera> }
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
