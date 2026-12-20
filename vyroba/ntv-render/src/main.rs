//! Naše TV – GPU renderer virtuálních moderátorek.
//! Krok 2.1: portrét, dýchání a pohyby hlavy v shaderu (OpenGL 3.3), kódování přes FFmpeg
//! (NVENC, když je k dispozici, jinak x264). Úloha se zadává souborem JSON.
//!
//! Použití:  ntv-render uloha.json
//!           ntv-render uloha.json --snimky 0.5,3,7.2     (jen PNG snímky v daných sekundách, bez videa)
use serde::Deserialize;
use std::{ffi::CString, io::Write, path::{Path, PathBuf}, process::{Command, Stdio}, ptr, time::Instant};

#[derive(Deserialize)]
struct Uloha {
    #[serde(default)] oznaceni_ai: bool,
    /// složka moderátorky (portret.png + tvar.json)
    moderatorka: String,
    /// WAV s hlasem (volitelně)
    zvuk: Option<String>,
    /// časy hlásek [[čas, znak], …] z Hlas.py / hlasy_moderatorek (volitelně)
    hlasky: Option<String>,
    vystup: String,
    #[serde(default = "d_fps")]
    fps: u32,
    #[serde(default = "d_vyska")]
    vyska: u32,
    /// délka v sekundách, když chybí zvuk
    delka: Option<f32>,
    /// soubor průběhu pro monitor výroby (stejný formát jako scena.py)
    prubeh: Option<String>,
    /// "auto" | "nvenc" | "x264"
    #[serde(default = "d_kodek")]
    kodek: String,
    /// zpomalení pro kontrolu detailů (např. 6), bez zvuku
    #[serde(default = "one")]
    zpomaleni: f32,
    /// časový výřez v sekundách (volitelně)
    od: Option<f32>,
    #[serde(rename = "do")]
    do_: Option<f32>,
    /// 2.9: skládání celého pořadu na GPU (viz strih.rs)
    strih: Option<strih::Strih>,
    /// 2.60: časy výrazného úsměvu (např. před rozhodujícím šachovým tahem), v sekundách
    #[serde(default)]
    usmevy: Vec<f32>,
}
fn d_fps() -> u32 { 50 }
fn d_vyska() -> u32 { 1080 }
fn d_kodek() -> String { "auto".into() }

#[derive(Deserialize)]
struct Hlava { stred: [f32; 2], polomer: [f32; 2] }
#[derive(Deserialize, Default)]
struct Styl {
    #[serde(default)] usmev:f32,
    #[serde(default = "one")] hlava: f32,
    #[serde(default = "one")] kyvani: f32,
    #[serde(default = "one")] dech: f32,
    #[serde(default)] seed: u64,
    /// podíl mrknutí s důrazným otevřením očí (zbytek klidné přivření)
    #[serde(default = "d_duraz")] duraz: f32,
    /// síla drobných pohybů pohledu
    #[serde(default = "one")] pohled: f32,
}
fn d_duraz() -> f32 { 0.2 }
fn one() -> f32 { 1.0 }
#[derive(Deserialize)]
struct Tvar { #[serde(default)] krivka:Option<[f32;4]>, #[serde(default)] usta: Option<[f32;2]>, hlava: Hlava, #[serde(default)] oci: Vec<Oko>, #[serde(default)] styl: Styl }
#[derive(Deserialize)]
struct Oko { vnejsi: [f32; 2], vnitrni: [f32; 2], horni: f32, dolni: f32, duhovka: [f32; 3] }

fn chyba(t: impl std::fmt::Display) -> ! { eprintln!("CHYBA: {t}"); std::process::exit(1) }

// ---------- plán pohybů (deterministický podle seed) ----------
struct Rng(u64);
impl Rng {
    fn f(&mut self) -> f32 { self.0 ^= self.0 << 13; self.0 ^= self.0 >> 7; self.0 ^= self.0 << 17; (self.0 >> 40) as f32 / (1u64 << 24) as f32 }
    fn r(&mut self, a: f32, b: f32) -> f32 { a + (b - a) * self.f() }
    fn sign(&mut self) -> f32 { if self.f() < 0.5 { -1.0 } else { 1.0 } }
}
#[derive(Clone, Copy)]
struct Pulz { t: f32, a: f32, w: f32 }
fn suma(p: &[Pulz], t: f32) -> f32 { p.iter().map(|q| q.a * (-((t - q.t) / q.w).powi(2)).exp()).sum() }

struct Plan { roll: Vec<Pulz>, yaw: Vec<Pulz>, nod: Vec<Pulz>, dech: f32 }
fn plan(delka: f32, pauzy: &[f32], st: &Styl) -> Plan {
    let mut r = Rng(0x9E3779B97F4A7C15 ^ (st.seed.wrapping_mul(0x2545F4914F6CDD1D) | 1));
    let (mut roll, mut yaw, mut nod) = (vec![], vec![], vec![]);
    // klidné, nepravidelné pohyby s pauzami mezi nimi
    let mut t = r.r(0.4, 1.0);
    while t < delka {
        roll.push(Pulz { t, a: r.sign() * r.r(0.010, 0.026) * st.hlava, w: r.r(0.7, 1.5) });
        t += r.r(1.7, 3.4);
    }
    let mut t = r.r(1.0, 2.0);
    while t < delka {
        yaw.push(Pulz { t, a: r.sign() * r.r(0.012, 0.032) * st.hlava, w: r.r(0.8, 1.6) });
        t += r.r(2.0, 3.8);
    }
    // přikývnutí na pozdrav a na konci myšlenek (delší pauzy v řeči)
    nod.push(Pulz { t: 0.9, a: 3.2 * st.kyvani, w: 0.3 });
    let mut last = 0.9;
    for &p in pauzy {
        if p - last > 1.6 && p < delka - 0.5 {
            nod.push(Pulz { t: p - 0.06, a: r.r(2.2, 3.6) * st.kyvani, w: r.r(0.26, 0.36) });
            last = p;
        }
    }
    Plan { roll, yaw, nod, dech: st.dech }
}

// ---------- oči: mrkání podle schválené verze 0.2.7 ----------
struct Mrk { k: f32, down: f32, hold: f32, up: f32, peak: f32 }
struct Oci { mrk: Vec<Mrk>, sakady: Vec<(f32, f32)> }
fn plan_oci(delka: f32, pauzy: &[f32], st: &Styl, hu: f32) -> Oci {
    let mut r = Rng(0xD1B54A32D192ED03 ^ (st.seed.wrapping_add(17).wrapping_mul(0x9E3779B97F4A7C15) | 1));
    // mrkání v pauzách mezi větami; nejdéle 5,3 s bez mrknutí, nejméně 1,45 s mezi mrknutími
    let mut k: Vec<f32> = vec![];
    let mut last = r.r(0.9, 1.8) - 3.48;
    let mut body: Vec<f32> = pauzy.iter().copied().filter(|&p| p > 0.5).collect();
    body.push(delka);
    for p in body {
        while p - last > 5.3 { last += r.r(2.9, 4.1); if last > 0.45 && last < delka - 0.3 { k.push(last); } }
        if p - last > 1.45 && p < delka - 0.3 { last = p + 0.09; k.push(last); }
    }
    k.sort_by(|a, b| a.partial_cmp(b).unwrap());
    let mrk = k.iter().enumerate().map(|(i, &k)| {
        let duraz = r.f() < st.duraz;
        // zavření 60–71 ms, zavřené 10–14 ms, otevření 102–119 ms
        Mrk { k, down: 0.060 + 0.011 * r.f(), hold: 0.010 + 0.004 * r.f(), up: 0.102 + 0.017 * r.f() + 0.0 * i as f32,
              peak: if duraz { hu * r.r(0.12, 0.18) } else { -hu * r.r(0.04, 0.09) } }
    }).collect();
    // drobné změny pohledu: rychlý přesun (115 ms), pak klid 2,5–6 s
    let mut sakady = vec![]; let mut t = r.r(0.3, 1.5); let mut g = 0.0f32;
    while t < delka { let ng = r.r(-1.0, 1.0) * 1.1 * st.pohled; sakady.push((t, ng - g)); g = ng; t += r.r(2.5, 6.0); }
    Oci { mrk, sakady }
}
fn sm(x: f32) -> f32 { let a = x.clamp(0.0, 1.0); a * a * (3.0 - 2.0 * a) }
/// míra zavření víčka (0 otevřené, 1 zavřené) a změna otevření v px pro oko `i`
fn oko_stav(o: &Oci, t: f32, i: usize) -> (f32, f32) {
    let (mut a, mut e) = (0.0f32, 0.0f32);
    for m in &o.mrk {
        let d = t - m.k - i as f32 * 0.002;
        if d > -m.down - 0.02 && d < m.hold + m.up + 0.02 {
            let x = if d < 0.0 { sm(1.0 + d / m.down) } else { 1.0 - sm(((d - m.hold) / m.up).max(0.0).powf(0.69)) };
            a = a.max(x);
        }
        let dd = t - m.k - m.hold;
        if dd > -0.4 && dd < 0.0 { e -= 0.42 * sm((dd + 0.4) / 0.28) * sm(-dd / m.down); }
        else if (0.0..2.6).contains(&dd) {
            let trv = if m.peak < 0.0 { 1.65 } else { 0.88 };
            e += m.peak * sm(dd / m.up) * (1.0 - sm((dd - m.up - 0.08) / trv));
        }
    }
    (a, e)
}
fn pohled(o: &Oci, t: f32) -> f32 { o.sakady.iter().map(|&(k, v)| v * sm((t - k) / 0.115)).sum() }

// ---------- vstupy ----------
fn png_rgb(p: &Path) -> (u32, u32, Vec<u8>) {
    let f = std::fs::File::open(p).unwrap_or_else(|e| chyba(format!("{}: {e}", p.display())));
    let mut d = png::Decoder::new(f);
    d.set_transformations(png::Transformations::EXPAND | png::Transformations::STRIP_16);
    let mut rd = d.read_info().unwrap_or_else(|e| chyba(e));
    let mut buf = vec![0; rd.output_buffer_size()];
    let info = rd.next_frame(&mut buf).unwrap_or_else(|e| chyba(e));
    let (w, h) = (info.width, info.height);
    let ch = match info.color_type { png::ColorType::Rgb => 3, png::ColorType::Rgba => 4, png::ColorType::Grayscale => 1, png::ColorType::GrayscaleAlpha => 2, _ => chyba("nepodporovaný PNG") };
    let mut out = Vec::with_capacity((w * h * 3) as usize);
    for px in buf[..(w * h) as usize * ch].chunks(ch) {
        match ch { 1 | 2 => out.extend([px[0]; 3]), _ => out.extend(&px[..3]) }
    }
    (w, h, out)
}
fn wav_delka(p: &Path) -> Option<f32> {
    let b = std::fs::read(p).ok()?;
    if &b.get(0..4)? != b"RIFF" { return None; }
    let (mut i, mut rate, mut bpsf) = (12usize, 0u32, 0u32);
    while i + 8 <= b.len() {
        let id = &b[i..i + 4]; let n = u32::from_le_bytes(b[i + 4..i + 8].try_into().ok()?) as usize;
        if id == b"fmt " { rate = u32::from_le_bytes(b[i + 12..i + 16].try_into().ok()?); let ch = u16::from_le_bytes(b[i + 10..i + 12].try_into().ok()?) as u32; let bits = u16::from_le_bytes(b[i + 22..i + 24].try_into().ok()?) as u32; bpsf = ch * bits / 8; }
        if id == b"data" && rate > 0 && bpsf > 0 { return Some(n as f32 / (rate * bpsf) as f32); }
        i += 8 + n + (n & 1);
    }
    None
}
fn pauzy(p: &Path) -> Vec<f32> {
    let v: Vec<(f32, String)> = std::fs::read_to_string(p).ok().and_then(|s| serde_json::from_str(&s).ok()).unwrap_or_default();
    v.windows(2).filter(|w| w[0].1 == "_" && w[1].0 - w[0].0 >= 0.2).map(|w| w[0].0).collect()
}

// Notebooky s dvěma grafikami (NVIDIA Optimus, AMD): tyto exportované symboly řeknou ovladači, ať program běží na výkonné kartě.
#[no_mangle]
#[used]
pub static NvOptimusEnablement: u32 = 1;
#[no_mangle]
#[used]
pub static AmdPowerXpressRequestHighPerformance: u32 = 1;

fn kodek_nvenc() -> bool {
    match Command::new("ffmpeg").args(["-v", "error", "-f", "lavfi", "-i", "color=c=gray:s=1280x720:r=25:d=2", "-pix_fmt", "yuv420p", "-c:v", "h264_nvenc", "-f", "null", "-"])
        .stdout(Stdio::null()).output() {
        Ok(o) if o.status.success() => true,
        Ok(o) => { let e = String::from_utf8_lossy(&o.stderr); eprintln!("NVENC nedostupné:"); for l in e.lines().filter(|l| !l.trim().is_empty()).take(8) { eprintln!("  NVENC> {l}"); } false }
        Err(e) => { eprintln!("NVENC nedostupné: {e}"); false }
    }
}

mod strih;
mod vizemy;
mod duraz;
fn main() {
    let args: Vec<String> = std::env::args().collect();
    let cesta = args.get(1).unwrap_or_else(|| chyba("použití: ntv-render uloha.json [--snimky 0.5,3]"));
    let base = Path::new(cesta).parent().map(Path::to_path_buf).unwrap_or_default();
    let rel = |s: &str| -> PathBuf { let p = PathBuf::from(s); if p.is_absolute() { p } else { base.join(p) } };
    let mut u: Uloha = serde_json::from_str(&std::fs::read_to_string(cesta).unwrap_or_else(|e| chyba(e))).unwrap_or_else(|e| chyba(format!("úloha: {e}")));
    let snimky: Option<Vec<f32>> = args.iter().position(|a| a == "--snimky").and_then(|i| args.get(i + 1)).map(|s| s.split(',').filter_map(|x| x.trim().parse().ok()).collect());

    let md = rel(&u.moderatorka);
    let tvar: Tvar = serde_json::from_str(&std::fs::read_to_string(md.join("tvar.json")).unwrap_or_else(|e| chyba(e))).unwrap_or_else(|e| chyba(format!("tvar.json: {e}")));
    let (iw, ih, rgb) = png_rgb(&md.join("portret.png"));
    let zvuk = u.zvuk.as_deref().map(rel);
    let delka = zvuk.as_deref().and_then(wav_delka).or(u.delka).unwrap_or(10.0);
    let pz = u.hlasky.as_deref().map(|h| pauzy(&rel(h))).unwrap_or_default();
    let atlas = if md.join("Mouth.png").exists(){md.join("Mouth.png")}else{md.join("../Mouth.png")};
    let events = match (&u.hlasky,tvar.usta) {
        (Some(h),Some(_)) if atlas.exists()=>vizemy::read(&rel(h)).unwrap_or_else(|e|chyba(e)),
        _=>{eprintln!("Bez animace úst (chybí časování, střed nebo Mouth.png)");vec![]}
    };
    let mut pl = plan(delka, &pz, &tvar.styl);
    let usmevy = u.usmevy.clone();
    let onset=events.iter().find(|e|e.1!="_").map_or(0.55,|e|e.0);
    if let Some(p)=&zvuk{
        duraz::add(p,&mut pl.nod,tvar.styl.kyvani);
        eprintln!("Gesta včetně pozdravu a pauz: {}",pl.nod.len());
    }
    let hu = tvar.oci.first().map(|o| o.horni).unwrap_or(15.0);
    let oc = plan_oci(delka, &pz, &tvar.styl, hu);
    if !tvar.oci.is_empty() { eprintln!("Mrknutí: {} za {:.1} s ({})", oc.mrk.len(), delka, oc.mrk.iter().map(|m| format!("{:.2}", m.k)).collect::<Vec<_>>().join(" ")); }

    // výstup ve stejném poměru stran jako portrét, sudé rozměry kvůli yuv420p
    let oh = u.vyska & !1;
    let ow = ((oh as f32 * iw as f32 / ih as f32).round() as u32) & !1;
    let sc = ih as f32 / oh as f32;
    let s = tvar.hlava.polomer[1] / 207.0; // měřítko vůči referenčnímu portrétu (Tereza 627 px, poloměr hlavy 207)

    let sdl = sdl2::init().unwrap_or_else(|e| chyba(e));
    let video = sdl.video().unwrap_or_else(|e| chyba(e));
    let at = video.gl_attr();
    at.set_context_profile(sdl2::video::GLProfile::Core);
    at.set_context_version(3, 3);
    let win = video.window("ntv-render", ow, oh).opengl().hidden().build().unwrap_or_else(|e| chyba(e));
    let _ctx = win.gl_create_context().unwrap_or_else(|e| chyba(e));
    gl::load_with(|x| video.gl_get_proc_address(x) as _);

    let (mut fbo, mut tex_out, mut tex) = (0, 0, 0);
    let prog;
    let un = |p: u32, n: &str| unsafe { gl::GetUniformLocation(p, CString::new(n).unwrap().as_ptr()) };
    unsafe {
        eprintln!("GPU: {:?}", std::ffi::CStr::from_ptr(gl::GetString(gl::RENDERER).cast()));
        prog = gl::CreateProgram();
        for (k, src) in [(gl::VERTEX_SHADER, "#version 330 core\nvoid main(){gl_Position=vec4(gl_VertexID==1?3.:-1.,gl_VertexID==2?3.:-1.,0.,1.);}"), (gl::FRAGMENT_SHADER, include_str!("tvar.frag"))] {
            let sh = gl::CreateShader(k); let t = CString::new(src).unwrap();
            gl::ShaderSource(sh, 1, &t.as_ptr(), ptr::null()); gl::CompileShader(sh);
            let mut ok = 0; gl::GetShaderiv(sh, gl::COMPILE_STATUS, &mut ok);
            if ok != 1 { let mut log = [0u8; 4096]; gl::GetShaderInfoLog(sh, 4096, ptr::null_mut(), log.as_mut_ptr().cast()); chyba(format!("shader: {}", String::from_utf8_lossy(&log).trim_matches('\0'))); }
            gl::AttachShader(prog, sh);
        }
        gl::LinkProgram(prog);
        let mut ok = 0; gl::GetProgramiv(prog, gl::LINK_STATUS, &mut ok); if ok != 1 { chyba("link shaderu selhal"); }
        gl::UseProgram(prog);
        let mut vao = 0; gl::GenVertexArrays(1, &mut vao); gl::BindVertexArray(vao);
        gl::GenTextures(1, &mut tex); gl::ActiveTexture(gl::TEXTURE0); gl::BindTexture(gl::TEXTURE_2D, tex);
        gl::PixelStorei(gl::UNPACK_ALIGNMENT, 1);
        gl::TexImage2D(gl::TEXTURE_2D, 0, gl::RGB8 as _, iw as _, ih as _, 0, gl::RGB, gl::UNSIGNED_BYTE, rgb.as_ptr().cast());
        for (p, v) in [(gl::TEXTURE_MIN_FILTER, gl::NEAREST), (gl::TEXTURE_MAG_FILTER, gl::NEAREST), (gl::TEXTURE_WRAP_S, gl::CLAMP_TO_EDGE), (gl::TEXTURE_WRAP_T, gl::CLAMP_TO_EDGE)] { gl::TexParameteri(gl::TEXTURE_2D, p, v as _); }
        // vlastní framebuffer: výstup nezávislý na velikosti okna / ovladači
        gl::GenFramebuffers(1, &mut fbo); gl::BindFramebuffer(gl::FRAMEBUFFER, fbo);
        gl::GenTextures(1, &mut tex_out); gl::BindTexture(gl::TEXTURE_2D, tex_out);
        gl::TexImage2D(gl::TEXTURE_2D, 0, gl::RGB8 as _, ow as _, oh as _, 0, gl::RGB, gl::UNSIGNED_BYTE, ptr::null());
        gl::FramebufferTexture2D(gl::FRAMEBUFFER, gl::COLOR_ATTACHMENT0, gl::TEXTURE_2D, tex_out, 0);
        if gl::CheckFramebufferStatus(gl::FRAMEBUFFER) != gl::FRAMEBUFFER_COMPLETE { chyba("framebuffer"); }
        gl::BindTexture(gl::TEXTURE_2D, tex);
        if !events.is_empty(){
            let (w,h,data)=png_rgb(&atlas);
            let mut id=0;
            gl::GenTextures(1,&mut id);
            gl::ActiveTexture(gl::TEXTURE1);
            gl::BindTexture(gl::TEXTURE_2D,id);
            gl::TexImage2D(gl::TEXTURE_2D,0,gl::RGB8 as _,w as _,h as _,0,gl::RGB,gl::UNSIGNED_BYTE,data.as_ptr().cast());
            for p in [gl::TEXTURE_MIN_FILTER,gl::TEXTURE_MAG_FILTER]{gl::TexParameteri(gl::TEXTURE_2D,p,gl::LINEAR as _);}
            gl::ActiveTexture(gl::TEXTURE0);
            let [x,y]=tvar.usta.unwrap();
            gl::Uniform2f(un(prog,"mouth"),x,y);
            let [w,l,m,r]=tvar.krivka.unwrap_or([41.*s,0.,0.,-3.*s]);
            gl::Uniform4f(un(prog,"curve"),w,l,m,r);
            gl::Uniform1i(un(prog,"teeth"),1);
        }
        if !tvar.oci.is_empty(){
            let (w,h,data)=png_rgb(&md.join("../Lids.png"));
            let mut id=0; gl::GenTextures(1,&mut id);
            gl::ActiveTexture(gl::TEXTURE2); gl::BindTexture(gl::TEXTURE_2D,id);
            gl::TexImage2D(gl::TEXTURE_2D,0,gl::RGB8 as _,w as _,h as _,0,gl::RGB,gl::UNSIGNED_BYTE,data.as_ptr().cast());
            for p in [gl::TEXTURE_MIN_FILTER,gl::TEXTURE_MAG_FILTER]{gl::TexParameteri(gl::TEXTURE_2D,p,gl::LINEAR as _);}
            gl::Uniform1i(un(prog,"shut"),2);
            gl::ActiveTexture(gl::TEXTURE0);
        }
        gl::Uniform1i(un(prog,"credit262"),3);
        gl::Uniform1f(un(prog,"creditH"),if u.oznaceni_ai {oh as f32} else {0.0});
        if u.oznaceni_ai {
            let pixels: &[u8; 172020] = include_bytes!("credit262.rgb");
            let mut id=0;
            gl::GenTextures(1,&mut id);
            gl::ActiveTexture(gl::TEXTURE3);
            gl::BindTexture(gl::TEXTURE_2D,id);
            gl::PixelStorei(gl::UNPACK_ALIGNMENT,1);
            gl::TexImage2D(gl::TEXTURE_2D,0,gl::RGB8 as _,610,94,0,gl::RGB,gl::UNSIGNED_BYTE,pixels.as_ptr().cast());
            for p in [gl::TEXTURE_MIN_FILTER,gl::TEXTURE_MAG_FILTER]{gl::TexParameteri(gl::TEXTURE_2D,p,gl::LINEAR as _);}
            gl::ActiveTexture(gl::TEXTURE0);
        }
        gl::Viewport(0, 0, ow as _, oh as _);
        gl::Uniform1i(un(prog, "img"), 0);
        gl::Uniform2f(un(prog, "isz"), iw as f32, ih as f32);
        gl::Uniform3f(un(prog, "crop"), (iw as f32 - ow as f32 * sc) * 0.5, 0.0, sc);
        gl::Uniform2f(un(prog, "hc"), tvar.hlava.stred[0], tvar.hlava.stred[1]);
        gl::Uniform2f(un(prog, "hr"), tvar.hlava.polomer[0], tvar.hlava.polomer[1]);
        gl::Uniform1f(un(prog, "s"), s);
        gl::PixelStorei(gl::PACK_ALIGNMENT, 1);
        for i in 0..2 {
            let o = tvar.oci.get(i);
            let z = |v: Option<[f32; 2]>| v.unwrap_or([0.0, 0.0]);
            gl::Uniform2f(un(prog, &format!("eOut[{i}]")), z(o.map(|o| o.vnejsi))[0], z(o.map(|o| o.vnejsi))[1]);
            gl::Uniform2f(un(prog, &format!("eIn[{i}]")), z(o.map(|o| o.vnitrni))[0] + if o.is_none() { 1.0 } else { 0.0 }, z(o.map(|o| o.vnitrni))[1]);
            gl::Uniform2f(un(prog, &format!("eH[{i}]")), o.map_or(0.0, |o| o.horni), o.map_or(0.0, |o| o.dolni));
            let d = o.map_or([0.0, 0.0, 1.0], |o| o.duhovka);
            gl::Uniform3f(un(prog, &format!("eIris[{i}]")), d[0], d[1], d[2]);
        }
    }
    let (l_bl, l_ap, l_gz) = ([un(prog, "blink[0]"), un(prog, "blink[1]")], [un(prog, "aper[0]"), un(prog, "aper[1]")], un(prog, "gaze"));
    let ma_oci = !tvar.oci.is_empty();
    let (l_yaw, l_roll, l_nod, l_breath, l_sway) = (un(prog, "yaw"), un(prog, "roll"), un(prog, "nod"), un(prog, "breath"), un(prog, "sway"));
    let mut frame = vec![0u8; (ow * oh * 3) as usize];
    let gesture=un(prog,"gesture");
    let shutter=[un(prog,"exposure[0]"),un(prog,"exposure[1]")];
    let speech=un(prog,"speech");
    let kresli = |t: f32, out: &mut Vec<u8>, cist: bool| unsafe {
        gl::Uniform1f(l_yaw, suma(&pl.yaw, t));
        gl::Uniform1f(l_roll, suma(&pl.roll, t));
        gl::Uniform1f(l_nod, suma(&pl.nod, t));
        gl::Uniform1f(l_breath, pl.dech * 2.1 * (t * 1.45 + 0.2 * (0.8 * t).sin()).sin());
        gl::Uniform1f(l_sway, (t * 0.83).sin());
        for i in 0..2 {
            let (a, e) = if ma_oci { oko_stav(&oc, t, i) } else { (0.0, 0.0) };
            let before=oko_stav(&oc,t-0.005,i).0;
            let after=oko_stav(&oc,t+0.005,i).0;
            gl::Uniform3f(shutter[i],before,a,after);
            gl::Uniform1f(l_bl[i], a.max(before).max(after)); gl::Uniform1f(l_ap[i], e);
        }
        gl::Uniform1f(l_gz, if ma_oci { pohled(&oc, t) } else { 0.0 });
        let [a,o,u,e]=vizemy::pose(&events,t);
        let smile=if events.is_empty(){0.}else{tvar.styl.usmev*(-((t-onset+0.04)/0.67).powi(2)).exp()};
        // 2.60: výrazný úsměv v zadaných časech (náběh a doznění kolem 0,9 s), nejvýš 1,6× běžného úsměvu
        let smile=smile.max(usmevy.iter().map(|&tu|1.6*tvar.styl.usmev.max(0.25)*(-((t-tu)/0.9).powi(2)).exp()).fold(0.,f32::max));
        gl::Uniform2f(gesture,smile,smile*0.9+suma(&pl.nod,t+0.14)*0.11);
        gl::Uniform4f(speech,a,o,u,e);
        gl::DrawArrays(gl::TRIANGLES, 0, 3);
        if cist { gl::ReadPixels(0, 0, ow as _, oh as _, gl::RGB, gl::UNSIGNED_BYTE, out.as_mut_ptr().cast()); }
        let e = gl::GetError(); if e != 0 { chyba(format!("OpenGL chyba {e}")); }
    };

    let comp = u.strih.take().map(|st| strih::Comp::new(st, &rel, tex_out, ow, oh));
    // příprava střihu přepnula program a framebuffer: vrátit stav moderátorky
    unsafe { gl::UseProgram(prog); gl::BindFramebuffer(gl::FRAMEBUFFER, fbo); gl::Viewport(0, 0, ow as _, oh as _); gl::ActiveTexture(gl::TEXTURE0); gl::BindTexture(gl::TEXTURE_2D, tex); }
    let (fw, fh) = comp.as_ref().map_or((ow, oh), |c| c.rozmer());
    let mut cframe = vec![0u8; (fw * fh * 3) as usize];
    // jeden snímek: moderátorka (jen když je v obraze) a případně složení pořadu
    let cisty_out = comp.as_ref().and_then(|c| c.cisty_vystup().map(String::from));
    let mut cframe2 = if cisty_out.is_some() { vec![0u8; (fw * fh * 3) as usize] } else { Vec::new() };
    // moderátorka se vykreslí jednou; složí se export a případně čistý obraz pro web
    let snimek = |t: f32, frame: &mut Vec<u8>, cframe: &mut Vec<u8>, cframe2: &mut Vec<u8>| -> bool {
        match &comp {
            Some(c) => {
                if c.studio(t) { kresli(t, frame, false); }
                c.draw(t, false, cframe, prog, fbo, (ow, oh));
                if !cframe2.is_empty() { c.draw(t, true, cframe2, prog, fbo, (ow, oh)); }
                true
            }
            None => { kresli(t, frame, true); false }
        }
    };

    if let Some(ts) = snimky {
        for t in ts {
            let slozeno = snimek(t, &mut frame, &mut cframe, &mut Vec::new());
            let (frame, ow, oh) = if slozeno { (&cframe, fw, fh) } else { (&frame, ow, oh) };
            let name = rel(&format!("snimek_{t:.2}.png"));
            let f = std::fs::File::create(&name).unwrap_or_else(|e| chyba(e));
            let mut enc = png::Encoder::new(std::io::BufWriter::new(f), ow, oh);
            enc.set_color(png::ColorType::Rgb); enc.set_depth(png::BitDepth::Eight);
            enc.write_header().and_then(|mut w| w.write_image_data(&frame)).unwrap_or_else(|e| chyba(e));
            eprintln!("{}", name.display());
        }
        return;
    }

    let nv = match u.kodek.as_str() { "nvenc" => true, "x264" => false, _ => kodek_nvenc() };
    let out = rel(&u.vystup);
    let out2 = cisty_out.as_ref().map(|v| rel(v));
    let size = format!("{fw}x{fh}"); let fps = u.fps.to_string();
    let mut a: Vec<String> = ["-v", "error", "-y", "-f", "rawvideo", "-pix_fmt", "rgb24", "-s", &size, "-r", &fps, "-i", "-"].iter().map(|x| x.to_string()).collect();
    let zpom = u.zpomaleni.max(0.05);
    let (t_od, t_do) = (u.od.unwrap_or(0.0).max(0.0), u.do_.unwrap_or(delka).min(delka));
    let zvuk = if (zpom - 1.0).abs() > 1e-3 || t_od > 0.0 { None } else { zvuk };
    if let Some(z) = &zvuk { a.extend(["-i".into(), z.display().to_string()]); }
    if nv { a.extend(["-c:v", "h264_nvenc", "-preset", "p7", "-tune", "hq", "-rc", "vbr", "-cq", "20", "-b:v", "0", "-spatial-aq", "1", "-temporal-aq", "1", "-bf", "3"].map(String::from)); }
    else { a.extend(["-c:v", "libx264", "-preset", "medium", "-crf", "18"].map(String::from)); }
    a.extend(["-pix_fmt", "yuv420p", "-color_range", "tv", "-colorspace", "bt709", "-color_primaries", "bt709", "-color_trc", "bt709"].map(String::from));
    if zvuk.is_some() { a.extend(["-c:a", "aac", "-b:a", "160k", "-ac", "2", "-shortest"].map(String::from)); }
    a.extend(["-movflags".into(), "+faststart".into()]);
    let spust = |cil: &std::path::Path, popis: &str| {
        let mut b = a.clone();
        b.extend(["-metadata".into(), format!("comment=FreeCZTV {popis}; AI moderátorka a hlas Kasandra v3 (Ondřej Šimek, CC BY 4.0)"), cil.display().to_string()]);
        Command::new("ffmpeg").args(&b).stdin(Stdio::piped()).spawn().unwrap_or_else(|e| chyba(format!("ffmpeg: {e}")))
    };
    let mut ff = spust(&out, "export");
    let mut stdin = ff.stdin.take().unwrap();
    let mut ff2 = out2.as_ref().map(|o| spust(o, "čistý obraz pro web – lišty, označení AI a zdroje kreslí přehrávač"));
    let mut stdin2 = ff2.as_mut().map(|f| f.stdin.take().unwrap());
    let n = ((t_do - t_od) * zpom * u.fps as f32).ceil() as u32;
    let t0 = Instant::now();
    eprintln!("Kodek: {} · {}×{} · {} fps · {} snímků ({:.1} s)", if nv { "NVENC" } else { "x264" }, fw, fh, u.fps, n, delka);
    for i in 0..n {
        let slozeno = snimek(t_od + i as f32 / u.fps as f32 / zpom, &mut frame, &mut cframe, &mut cframe2);
        if stdin.write_all(if slozeno { &cframe } else { &frame }).is_err() { chyba("FFmpeg ukončil zápis (zkontrolujte kodek)"); }
        if let Some(s2) = stdin2.as_mut() { if s2.write_all(&cframe2).is_err() { chyba("FFmpeg (čistý obraz) ukončil zápis"); } }
        if i % 10 == 0 || i + 1 == n {
            if let Some(p) = &u.prubeh {
                let _ = std::fs::write(rel(p), format!("{{\"krok\":\"render\",\"i\":{},\"n\":{},\"delka\":{:.2}}}", i, n, delka));
            }
            if i % 50 == 0 { eprintln!("snímek {i}/{n}"); }
        }
    }
    drop(stdin);
    drop(stdin2);
    let st = ff.wait().unwrap_or_else(|e| chyba(e));
    if !st.success() { chyba("FFmpeg skončil chybou"); }
    if let Some(mut f) = ff2 {
        if !f.wait().map(|s| s.success()).unwrap_or(false) { chyba("FFmpeg (čistý obraz) skončil chybou"); }
        eprintln!("Čistý obraz: {}", out2.as_ref().unwrap().display());
    }
    let el = t0.elapsed().as_secs_f32();
    let dv = n as f32 / u.fps as f32;
    eprintln!("Hotovo: {} · {:.1} s práce · {:.1} snímků/s · {:.2}× reálný čas", out.display(), el, n as f32 / el, dv / el);
}
