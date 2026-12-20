//! Experimental 2.30 scene renderer. One CPU image per cut, streamed to ffmpeg.
use image::RgbaImage;
use serde::Deserialize;
use std::{collections::HashMap, error::Error, fs, io::Write, path::Path,
          process::{Command, Stdio}};

type Result<T> = std::result::Result<T, Box<dyn Error>>;
type V = [f64; 3];
const W: usize = 1920;
const H: usize = 1080;
const UP: V = [0., 1., 0.];

#[derive(Deserialize)]
struct Scene {
    version: u32,
    duration: f64,
    studio: Studio,
    cameras: HashMap<String, Camera>,
    #[serde(default)]
    actors: HashMap<String, Actor>,
    shots: Vec<Shot>,
}
#[derive(Deserialize)]
struct Studio { objects: Vec<Block> }
#[derive(Deserialize)]
struct Block { id: String, center: V, size: V, color: V }
#[derive(Deserialize)]
struct Camera { position: V, target: V, fov: f64 }
#[derive(Deserialize)]
struct Actor { portrait: String }
#[derive(Deserialize)]
struct Placement { id: String, position: V }
#[derive(Deserialize)]
struct Wall { asset: Option<String> }
#[derive(Deserialize)]
struct Shot {
    start: f64, end: f64, camera: String, transition: Option<String>,
    #[serde(default)]
    actors: Vec<Placement>,
    wall: Option<Wall>,
}

fn add(a: V, b: V) -> V { std::array::from_fn(|i| a[i]+b[i]) }
fn sub(a: V, b: V) -> V { std::array::from_fn(|i| a[i]-b[i]) }
fn mul(a: V, k: f64) -> V { a.map(|x| x*k) }
fn dot(a: V, b: V) -> f64 { a[0]*b[0]+a[1]*b[1]+a[2]*b[2] }
fn cross(a: V, b: V) -> V {
    [a[1]*b[2]-a[2]*b[1], a[2]*b[0]-a[0]*b[2], a[0]*b[1]-a[1]*b[0]]
}
fn unit(v: V) -> Result<V> {
    let n = dot(v,v).sqrt();
    if !n.is_finite() || n < 1e-9 { return Err("Degenerate direction".into()); }
    Ok(mul(v,1./n))
}

impl Block {
    fn hit(&self, origin: V, ray: V) -> Option<(f64, V)> {
        let (mut near, mut far, mut light) = (0., f64::INFINITY, 1.);
        for i in 0..3 {
            let d = self.center[i]-origin[i];
            let h = self.size[i]*0.5;
            if ray[i].abs() < 1e-10 {
                if d.abs() > h { return None; }
                continue;
            }
            let a = (d-h)/ray[i];
            let b = (d+h)/ray[i];
            if a.min(b) > near {
                near = a.min(b);
                light = [0.94,1.04,1.][i];
            }
            far = far.min(a.max(b));
            if far < near { return None; }
        }
        (near > 0.).then(|| (near,mul(self.color,light)))
    }
}

struct Panel {
    center: V, normal: V, right: V, width: f64, height: f64, image: RgbaImage,
}
impl Panel {
    fn hit(&self, origin: V, ray: V) -> Option<(f64, [u8;4])> {
        let denom = dot(ray,self.normal);
        if denom >= -1e-9 { return None; }
        let t = dot(sub(self.center,origin),self.normal)/denom;
        if t <= 0. { return None; }
        let p = sub(add(origin,mul(ray,t)),self.center);
        let u = 0.5+dot(p,self.right)/self.width;
        let v = 0.5-p[1]/self.height;
        if !(0.0..1.0).contains(&u) || !(0.0..1.0).contains(&v) { return None; }
        Some((t,self.image.get_pixel((u*self.image.width() as f64) as u32,
                                     (v*self.image.height() as f64) as u32).0))
    }
}

fn asset(root: &Path, name: &Path) -> Result<RgbaImage> {
    if name.is_absolute() { return Err("Relative asset path required".into()); }
    let path = root.join(name).canonicalize()?;
    if !path.starts_with(root) { return Err("Asset outside project".into()); }
    Ok(image::open(path)?.into_rgba8())
}

fn render(scene: &Scene, shot: &Shot, root: &Path) -> Result<Vec<u8>> {
    let cam = scene.cameras.get(&shot.camera).ok_or("Unknown camera")?;
    let eye = cam.position;
    let forward = unit(sub(cam.target,eye))?;
    let right = unit(cross(forward,UP))?;
    let up = cross(right,forward);
    if !(10.0..=100.0).contains(&cam.fov) { return Err("Invalid FOV".into()); }
    let scale = (cam.fov.to_radians()/2.).tan()*2./H as f64;
    let mut panels = vec![];
    if let Some(name) = shot.wall.as_ref().and_then(|w| w.asset.as_ref()) {
        let wall = scene.studio.objects.iter().find(|b| b.id=="wall").ok_or("Missing wall")?;
        panels.push(Panel {
            center:add(wall.center,[0.,0.,wall.size[2]/2.+0.02]),
            normal:[0.,0.,1.], right:[1.,0.,0.], width:5., height:2.8,
            image:asset(root,Path::new(name))?,
        });
    }
    for a in &shot.actors {
        let actor = scene.actors.get(&a.id).ok_or("Unknown actor")?;
        let path = Path::new(&actor.portrait);
        let mut image = asset(root,path)?;
        let mask = asset(root,&path.with_file_name("maska.png"))?;
        if mask.dimensions()!=image.dimensions() { return Err("Mask size mismatch".into()); }
        for (p,m) in image.pixels_mut().zip(mask.pixels()) {
            p[3] = ((p[3] as u16 * m[1] as u16 + 127)/255) as u8;
        }
        let center = add(a.position,[0.,1.45,0.]);
        let normal = unit([eye[0]-center[0],0.,eye[2]-center[2]])?;
        panels.push(Panel { center, normal, right:cross(UP,normal), width:0.9, height:1.35, image });
    }
    let mut pixels = Vec::with_capacity(W*H*3);
    let mut layers = Vec::with_capacity(panels.len());
    for y in 0..H {
        let row = add(forward,mul(up,(H as f64/2.-y as f64-0.5)*scale));
        for x in 0..W {
            let ray = add(row,mul(right,(x as f64+0.5-W as f64/2.)*scale));
            let (mut depth, mut color) = (f64::INFINITY,[0.95,0.98,1.]);
            for block in &scene.studio.objects {
                if let Some((t,c)) = block.hit(eye,ray) {
                    if t < depth { depth=t; color=c; }
                }
            }
            layers.clear();
            layers.extend(panels.iter().filter_map(|p| p.hit(eye,ray)).filter(|h| h.0<depth));
            layers.sort_unstable_by(|a,b| b.0.total_cmp(&a.0));
            for (_,p) in &layers {
                let alpha = p[3] as f64/255.;
                for i in 0..3 { color[i] += alpha*(p[i] as f64/255.-color[i]); }
            }
            pixels.extend(color.map(|v| (v*255.).round() as u8));
        }
    }
    Ok(pixels)
}

fn cuts(scene: &Scene, fps: u32) -> Result<Vec<u64>> {
    if scene.version!=1 || scene.shots.is_empty() || !(1..=120).contains(&fps) {
        return Err("Invalid scene or fps".into());
    }
    let mut counts = vec![];
    let (mut last,mut frame) = (0.,0u64);
    for shot in &scene.shots {
        let end = (shot.end*fps as f64).round() as u64;
        if shot.start!=last || end<=frame || !matches!(shot.transition.as_deref(),None|Some("strih")) {
            return Err("Invalid timeline or unsupported transition".into());
        }
        counts.push(end-frame);
        last=shot.end;
        frame=end;
    }
    if last!=scene.duration { return Err("Incomplete scene".into()); }
    Ok(counts)
}

fn main() -> Result<()> {
    let args: Vec<_> = std::env::args_os().skip(1).collect();
    if args.len()!=4 { return Err("scena238 scene.json asset_root output.mp4 fps".into()); }
    let scene: Scene = serde_json::from_slice(&fs::read(&args[0])?)?;
    let root = Path::new(&args[1]).canonicalize()?;
    let fps: u32 = args[3].to_str().ok_or("fps")?.parse()?;
    let counts = cuts(&scene,fps)?;
    let output = Path::new(&args[2]);
    let temp = output.with_extension("partial.mp4");
    if output.exists() || temp.exists() { return Err("Output already exists".into()); }
    let mut child = Command::new("ffmpeg").args(["-v","error","-n","-f","rawvideo",
        "-pix_fmt","rgb24","-s","1920x1080","-framerate",&fps.to_string(),"-i","pipe:0",
        "-an","-c:v","libx264","-pix_fmt","yuv420p"]).arg(&temp).stdin(Stdio::piped()).spawn()?;
    let result = (|| -> Result<()> {
        let mut pipe = child.stdin.take().ok_or("ffmpeg stdin")?;
        for (shot,n) in scene.shots.iter().zip(counts) {
            let image = render(&scene,shot,&root)?;
            for _ in 0..n { pipe.write_all(&image)?; }
        }
        Ok(())
    })();
    let status = child.wait()?;
    if result.is_err() || !status.success() {
        let _ = fs::remove_file(&temp);
        result?;
        return Err("FFmpeg failed".into());
    }
    fs::hard_link(&temp,output)?;
    fs::remove_file(temp)?;
    Ok(())
}
