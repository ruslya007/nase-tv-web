//! FreeCZTV 2.9 – skládání pořadu na GPU (studio s moderátorkou, podklady, grafické vrstvy).
//! Nahrazuje CPU střih z rezie28.py (Pillow + FFmpeg filter_complex): obraz jde rovnou z grafiky do kodéru,
//! bez mezividea studio.mp4 a bez druhé komprese.
//! Souřadnice v `plocha` (výchozí 1280 × 720, stejně jako rezie28), výstup `sirka` × `vyska`.
use serde::Deserialize;
use std::{ffi::CString, path::PathBuf, ptr};

#[derive(Deserialize)]
pub struct Strih {
    pub sirka: u32,
    pub vyska: u32,
    #[serde(default = "d_plocha")]
    pub plocha: [f32; 2],
    /// barva pozadí 0–1 (výchozí světle modrá #EEF4FB – bílomodrá grafika, bez tmavých ploch)
    #[serde(default = "d_zaklad")]
    pub zaklad: [f32; 3],
    pub studio: Studio,
    #[serde(default)]
    pub podklady: Vec<Podklad>,
    #[serde(default)]
    pub vrstvy: Vec<Vrstva>,
    /// 2.11: druhý výstup „čistý obraz“ pro web – stejný render moderátorky, jiné vrstvy (bez lišty a patičky)
    #[serde(default)]
    pub cisty: Option<Cisty>,
}
#[derive(Deserialize)]
pub struct Cisty {
    pub vystup: String,
    pub vrstvy: Vec<Vrstva>,
}
fn d_plocha() -> [f32; 2] { [1280.0, 720.0] }
fn d_zaklad() -> [f32; 3] { [238.0 / 255.0, 244.0 / 255.0, 251.0 / 255.0] }
#[derive(Deserialize)]
pub struct Studio {
    /// x, y, šířka, výška okna se studiem v ploše
    pub rect: [f32; 4],
    /// časové intervaly [od, do], kdy je studio v obraze
    pub intervaly: Vec<[f32; 2]>,
    /// 2.13: zmenšení postavy v okně (1.0 = na výšku okna); postava stojí dole uprostřed,
    /// volné místo doplní světlé pozadí portrétu s měkkým přechodem
    #[serde(default = "d_meritko")]
    pub meritko: f32,
    /// 2.13: detail obličeje – jen horní čtverec portrétu (u portrétu do pasu); běžně celá postava do pasu
    #[serde(default)]
    pub detail: bool,
    /// Optional top safe margin in logical canvas pixels; legacy default zero.
    #[serde(default)]
    pub horni_okraj: f32,
    #[serde(default)]
    pub zabery: Vec<Zaber>,
    #[serde(default)]
    pub pohyb_tela: f32,
    /// 2.55: maska moderátorky (stejný rozměr jako portret.png) – moderátorka se vyřízne a pozadí je za ní
    #[serde(default)]
    pub maska: Option<String>,
}
#[derive(Deserialize)]
pub struct Zaber {
    pub od: f32,
    pub detail: bool,
    #[serde(default)]
    pub rect: Option<[f32;4]>,
}
impl Studio {
    fn rect_at(&self, t: f32) -> [f32;4] {
        let mut previous = self.rect;
        let mut value = previous;
        for z in &self.zabery {
            if t < z.od { break; }
            if let Some(target) = z.rect {
                let u = ((t-z.od)/0.6).clamp(0.0,1.0);
                let e = u*u*(3.0-2.0*u);
                for i in 0..4 { value[i] = previous[i]+(target[i]-previous[i])*e; }
                previous = target;
            }
        }
        value
    }
    fn detail_at(&self, t: f32) -> f32 {
        let mut previous = if self.detail { 1.0 } else { 0.0 };
        let mut value = previous;
        for z in &self.zabery {
            if t < z.od { break; }
            let target = if z.detail { 1.0 } else { 0.0 };
            let u = ((t-z.od)/0.6).clamp(0.0,1.0);
            value = previous + (target-previous)*u*u*(3.0-2.0*u);
            previous = target;
        }
        value
    }
}
fn d_meritko() -> f32 { 1.0 }
#[derive(Deserialize)]
pub struct Podklad {
    pub soubor: String,
    pub rect: [f32; 4],
    /// true = celý obrázek uvnitř rámečku (astronomie), false = vyplnit a oříznout
    #[serde(default)]
    pub fit: bool,
    /// od kdy je podklad v obraze (pozdější překrývá dřívější)
    pub od: f32,
    /// pomalé přiblížení během záběru (0.05 = o 5 %), jen u vyplnění
    #[serde(default)]
    pub pohyb: f32,
    /// konec záběru pro výpočet přiblížení
    #[serde(default)]
    pub konec: f32,
    /// 2.55: lehký plynulý posun pozadí (0.015 = 1,5 % plochy), obraz se úměrně přiblíží, aby nebyly vidět okraje
    #[serde(default)]
    pub posun: f32,
    /// 2.55: zesvětlení podkladu k základní barvě (0 = beze změny, 0.25 = o čtvrtinu) – bílomodrý vzhled, čitelnost
    #[serde(default)]
    pub zesvetleni: f32,
}
#[derive(Deserialize)]
pub struct Vrstva {
    pub soubor: String,
    pub od: f32,
    #[serde(rename = "do")]
    pub do_: f32,
}

const FRAG: &str = r#"#version 330 core
uniform sampler2D modTex, assetTex, layerTex, maskTex;
uniform vec2 outSz, canvas, modSz, assetSz;
uniform vec3 base;
uniform vec4 studioRect, studioBase, assetRect;
uniform float studioOn, assetOn, assetFit, zoom, layerOn, meritko, detail, horniOkraj, cas, pohybTela, maskOn, posun, zesvetleni;
out vec4 col;
void main() {
  vec2 q = gl_FragCoord.xy * canvas / outSz;          // řádek 0 nahoře (stejně jako tvar.frag)
  vec3 c = base;
  if (assetOn > 0.5) {
    vec2 l = (q - assetRect.xy) / assetRect.zw;
    if (all(greaterThanEqual(l, vec2(0.0))) && all(lessThanEqual(l, vec2(1.0)))) {
      float ia = assetSz.x / assetSz.y, ra = assetRect.z / assetRect.w;
      vec2 uv = l; bool inside = true;
      if (assetFit > 0.5) {
        if (ia > ra) { uv.y = 0.5 + (l.y - 0.5) * ia / ra; } else { uv.x = 0.5 + (l.x - 0.5) * ra / ia; }
        inside = all(greaterThanEqual(uv, vec2(0.0))) && all(lessThanEqual(uv, vec2(1.0)));
      } else {
        if (ia > ra) { uv.x = 0.5 + (l.x - 0.5) * ra / ia; } else { uv.y = 0.5 + (l.y - 0.5) * ia / ra; }
        float z = zoom * (1.0 + 2.2 * posun);
        uv = 0.5 + (uv - 0.5) / z + posun * vec2(sin(cas * 0.13), cos(cas * 0.09));
      }
      if (inside) c = mix(texture(assetTex, uv).rgb, base, clamp(zesvetleni, 0.0, 1.0));
    }
  }
  if (studioOn > 0.5) {
    vec2 l = q - studioRect.xy;
    // 2.21b: okno studia pokrývá sjednocení výchozího a pohyblivého obdélníku, odkrytá plocha = světlé pozadí studia
    vec2 u0 = min(studioBase.xy, studioRect.xy), u1 = max(studioBase.xy + studioBase.zw, studioRect.xy + studioRect.zw);
    bool uvnitr = l.x >= 0.0 && l.y >= 0.0 && l.x < studioRect.z && l.y < studioRect.w;
    if (maskOn < 0.5 && !uvnitr && all(greaterThanEqual(q, u0)) && all(lessThan(q, u1))) {
      c = mix(texture(modTex, vec2(0.03, 0.03)).rgb, texture(modTex, vec2(0.97, 0.03)).rgb, clamp((q.x - u0.x) / (u1.x - u0.x), 0.0, 1.0));
    }
    if (uvnitr) {
      float m = clamp(meritko, 0.3, 1.0);
      float v = mix(1.0, min(1.0, modSz.x / modSz.y), clamp(detail,0.0,1.0));   // viditelná část výšky portrétu (shora)
      float safeH = studioRect.w - clamp(horniOkraj, 0.0, studioRect.w * 0.35);
      float k = safeH / (modSz.y * v) * m;
      if (horniOkraj > 0.0 && modSz.y > modSz.x * 1.2) {
        k = mix(min(k, studioRect.z / modSz.x), k, clamp(detail,0.0,1.0));
      }
      vec2 ps = modSz * k;
      vec2 o = vec2((studioRect.z - ps.x) * 0.5, studioRect.w - ps.y * v);  // vodorovně na střed, dole
      vec2 uv = (l - o) / ps;
      float body = smoothstep(0.65, 1.0, uv.y) * step(1.2, modSz.y/modSz.x);
      uv.x += body * clamp(pohybTela,0.0,1.0) * 0.008 * sin(cas*1.7);
      vec3 fg = texture(modTex, clamp(uv, 0.0, 1.0)).rgb;
      if (maskOn > 0.5) {
        // 2.55: vyříznutí podle masky, mimo portrét zůstává pozadí; spodní okraj portrétu (pas) prolne do pozadí
        bool vPortretu = all(greaterThanEqual(uv, vec2(0.0))) && all(lessThanEqual(uv, vec2(1.0)));
        float a = vPortretu ? texture(maskTex, uv).r : 0.0;
        a *= smoothstep(1.0, 0.965, uv.y);
        c = mix(c, fg, a);
      } else {
      float d = 1.0;
      if (o.x > 0.0) d = min(d, min(uv.x, 1.0 - uv.x));
      if (o.y > 0.0) d = min(d, uv.y);
      if (d < 0.07) {
        vec3 bg = mix(texture(modTex, vec2(0.03, 0.03)).rgb, texture(modTex, vec2(0.97, 0.03)).rgb, clamp(uv.x, 0.0, 1.0));
        c = mix(bg, fg, smoothstep(0.0, 0.07, d));
      } else { c = fg; }
      }
    }
  }
  if (layerOn > 0.5) { vec4 L = texture(layerTex, q / canvas); c = mix(c, L.rgb, L.a); }
  col = vec4(c, 1.0);
}
"#;

fn nacti(p: &PathBuf) -> (u32, u32, Vec<u8>) {
    let im = image::open(p).unwrap_or_else(|e| crate::chyba(format!("{}: {e}", p.display())));
    let im = im.to_rgba8();
    let (w, h) = im.dimensions();
    (w, h, im.into_raw())
}
unsafe fn textura(unit: u32, w: u32, h: u32, rgba: &[u8], mip: bool) -> u32 {
    let mut id = 0;
    gl::GenTextures(1, &mut id);
    gl::ActiveTexture(gl::TEXTURE0 + unit);
    gl::BindTexture(gl::TEXTURE_2D, id);
    gl::PixelStorei(gl::UNPACK_ALIGNMENT, 1);
    gl::TexImage2D(gl::TEXTURE_2D, 0, gl::RGBA8 as _, w as _, h as _, 0, gl::RGBA, gl::UNSIGNED_BYTE, rgba.as_ptr().cast());
    if mip { gl::GenerateMipmap(gl::TEXTURE_2D); }
    gl::TexParameteri(gl::TEXTURE_2D, gl::TEXTURE_MIN_FILTER, if mip { gl::LINEAR_MIPMAP_LINEAR } else { gl::LINEAR } as _);
    gl::TexParameteri(gl::TEXTURE_2D, gl::TEXTURE_MAG_FILTER, gl::LINEAR as _);
    gl::TexParameteri(gl::TEXTURE_2D, gl::TEXTURE_WRAP_S, gl::CLAMP_TO_EDGE as _);
    gl::TexParameteri(gl::TEXTURE_2D, gl::TEXTURE_WRAP_T, gl::CLAMP_TO_EDGE as _);
    id
}

pub struct Comp {
    s: Strih,
    prog: u32,
    fbo: u32,
    assets: Vec<(u32, u32, u32)>,
    layers: Vec<u32>,
    layers2: Vec<u32>,
    l_rect: i32, l_cas: i32, l_detail: i32, l_studio: i32, l_asset: i32, l_fit: i32, l_zoom: i32, l_layer: i32, l_arect: i32, l_asz: i32, l_posun: i32, l_zesv: i32,
}

impl Comp {
    /// mod_tex = textura s renderem moderátorky (mod_w × mod_h)
    pub fn new(s: Strih, rel: &dyn Fn(&str) -> PathBuf, mod_tex: u32, mod_w: u32, mod_h: u32) -> Comp {
        if s.sirka % 2 == 1 || s.vyska % 2 == 1 { crate::chyba("střih: sudé rozměry výstupu"); }
        unsafe {
            let prog = gl::CreateProgram();
            for (k, src) in [(gl::VERTEX_SHADER, "#version 330 core\nvoid main(){gl_Position=vec4(gl_VertexID==1?3.:-1.,gl_VertexID==2?3.:-1.,0.,1.);}"), (gl::FRAGMENT_SHADER, FRAG)] {
                let sh = gl::CreateShader(k);
                let t = CString::new(src).unwrap();
                gl::ShaderSource(sh, 1, &t.as_ptr(), ptr::null());
                gl::CompileShader(sh);
                let mut ok = 0;
                gl::GetShaderiv(sh, gl::COMPILE_STATUS, &mut ok);
                if ok != 1 { let mut log = [0u8; 4096]; gl::GetShaderInfoLog(sh, 4096, ptr::null_mut(), log.as_mut_ptr().cast()); crate::chyba(format!("shader střihu: {}", String::from_utf8_lossy(&log).trim_matches('\0'))); }
                gl::AttachShader(prog, sh);
            }
            gl::LinkProgram(prog);
            let mut ok = 0;
            gl::GetProgramiv(prog, gl::LINK_STATUS, &mut ok);
            if ok != 1 { crate::chyba("link shaderu střihu selhal"); }
            gl::UseProgram(prog);
            let un = |n: &str| gl::GetUniformLocation(prog, CString::new(n).unwrap().as_ptr());
            // render moderátorky: lineární vzorkování bez mipmap
            gl::ActiveTexture(gl::TEXTURE4);
            gl::BindTexture(gl::TEXTURE_2D, mod_tex);
            for (p, v) in [(gl::TEXTURE_MIN_FILTER, gl::LINEAR), (gl::TEXTURE_MAG_FILTER, gl::LINEAR), (gl::TEXTURE_WRAP_S, gl::CLAMP_TO_EDGE), (gl::TEXTURE_WRAP_T, gl::CLAMP_TO_EDGE)] { gl::TexParameteri(gl::TEXTURE_2D, p, v as _); }
            let assets = s.podklady.iter().map(|a| { let (w, h, d) = nacti(&rel(&a.soubor)); (textura(5, w, h, &d, true), w, h) }).collect();
            let maska = s.studio.maska.as_ref().map(|m| { let (w, h, d) = nacti(&rel(m)); (textura(3, w, h, &d, false), w, h) });
            if let Some((_, w, h)) = maska {
                if ((w as f32 / h as f32) - (mod_w as f32 / mod_h as f32)).abs() > 0.01 { crate::chyba(format!("maska {w}×{h} nemá poměr stran renderu moderátorky {mod_w}×{mod_h}")); }
            }
            let layers = s.vrstvy.iter().map(|v| { let (w, h, d) = nacti(&rel(&v.soubor)); textura(6, w, h, &d, false) }).collect();
            let layers2 = s.cisty.iter().flat_map(|c| c.vrstvy.iter()).map(|v| { let (w, h, d) = nacti(&rel(&v.soubor)); textura(6, w, h, &d, false) }).collect();
            let mut fbo = 0;
            gl::GenFramebuffers(1, &mut fbo);
            gl::BindFramebuffer(gl::FRAMEBUFFER, fbo);
            let mut out = 0;
            gl::GenTextures(1, &mut out);
            gl::ActiveTexture(gl::TEXTURE7);
            gl::BindTexture(gl::TEXTURE_2D, out);
            gl::TexImage2D(gl::TEXTURE_2D, 0, gl::RGB8 as _, s.sirka as _, s.vyska as _, 0, gl::RGB, gl::UNSIGNED_BYTE, ptr::null());
            gl::FramebufferTexture2D(gl::FRAMEBUFFER, gl::COLOR_ATTACHMENT0, gl::TEXTURE_2D, out, 0);
            if gl::CheckFramebufferStatus(gl::FRAMEBUFFER) != gl::FRAMEBUFFER_COMPLETE { crate::chyba("framebuffer střihu"); }
            gl::Uniform1i(un("modTex"), 4);
            gl::Uniform1i(un("assetTex"), 5);
            gl::Uniform1i(un("layerTex"), 6);
            gl::Uniform1i(un("maskTex"), 3);
            gl::Uniform1f(un("maskOn"), if maska.is_some() { 1.0 } else { 0.0 });
            gl::Uniform2f(un("outSz"), s.sirka as f32, s.vyska as f32);
            gl::Uniform2f(un("canvas"), s.plocha[0], s.plocha[1]);
            gl::Uniform2f(un("modSz"), mod_w as f32, mod_h as f32);
            gl::Uniform3f(un("base"), s.zaklad[0], s.zaklad[1], s.zaklad[2]);
            let r = s.studio.rect;
            gl::Uniform4f(un("studioRect"), r[0], r[1], r[2], r[3]);
            gl::Uniform4f(un("studioBase"), r[0], r[1], r[2], r[3]);
            gl::Uniform1f(un("meritko"), s.studio.meritko);
            gl::Uniform1f(un("detail"), if s.studio.detail { 1.0 } else { 0.0 });
            gl::Uniform1f(un("horniOkraj"), s.studio.horni_okraj);
            gl::Uniform1f(un("pohybTela"), s.studio.pohyb_tela);
            gl::ActiveTexture(gl::TEXTURE0);
            let c = Comp { prog, fbo, assets, layers, layers2,
                l_rect: un("studioRect"), l_cas: un("cas"), l_detail: un("detail"), l_studio: un("studioOn"), l_asset: un("assetOn"), l_fit: un("assetFit"), l_zoom: un("zoom"), l_layer: un("layerOn"),
                l_arect: un("assetRect"), l_asz: un("assetSz"), l_posun: un("posun"), l_zesv: un("zesvetleni"), s };
            eprintln!("Střih na GPU: {}×{} · podklady {} · vrstvy {}{}", c.s.sirka, c.s.vyska, c.assets.len(), c.layers.len(),
                if c.s.cisty.is_some() { format!(" · čistý obraz ({} vrstev)", c.layers2.len()) } else { String::new() });
            c
        }
    }
    pub fn rozmer(&self) -> (u32, u32) { (self.s.sirka, self.s.vyska) }
    pub fn cisty_vystup(&self) -> Option<&str> { self.s.cisty.as_ref().map(|c| c.vystup.as_str()) }
    pub fn studio(&self, t: f32) -> bool { self.s.studio.intervaly.iter().any(|i| t >= i[0] && t < i[1]) }
    /// Složí snímek v čase t do `out` (RGB). Předtím musí být (je-li studio v obraze) vykreslena moderátorka.
    /// Po návratu je aktivní program `prog_zpet`, framebuffer `fbo_zpet` a viewport moderátorky.
    /// `cisty` = vrstvy čistého obrazu místo exportních.
    pub fn draw(&self, t: f32, cisty: bool, out: &mut [u8], prog_zpet: u32, fbo_zpet: u32, vp: (u32, u32)) {
        unsafe {
            gl::UseProgram(self.prog);
            gl::BindFramebuffer(gl::FRAMEBUFFER, self.fbo);
            gl::Viewport(0, 0, self.s.sirka as _, self.s.vyska as _);
            let r = self.s.studio.rect_at(t);
            gl::Uniform4f(self.l_rect,r[0],r[1],r[2],r[3]);
            gl::Uniform1f(self.l_cas, t);
            gl::Uniform1f(self.l_detail, self.s.studio.detail_at(t));
            gl::Uniform1f(self.l_studio, if self.studio(t) { 1.0 } else { 0.0 });
            // nejpozději nastoupivší podklad je navrchu
            let a = self.s.podklady.iter().enumerate().filter(|(_, p)| t >= p.od).max_by(|x, y| x.1.od.partial_cmp(&y.1.od).unwrap().then(x.0.cmp(&y.0)));
            if let Some((i, p)) = a {
                let (tex, w, h) = self.assets[i];
                gl::ActiveTexture(gl::TEXTURE5);
                gl::BindTexture(gl::TEXTURE_2D, tex);
                gl::Uniform1f(self.l_asset, 1.0);
                gl::Uniform1f(self.l_fit, if p.fit { 1.0 } else { 0.0 });
                let k = if p.konec > p.od { ((t - p.od) / (p.konec - p.od)).clamp(0.0, 1.0) } else { 0.0 };
                let e = k * k * (3.0 - 2.0 * k);
                gl::Uniform1f(self.l_zoom, 1.0 + p.pohyb.max(0.0) * e);
                gl::Uniform1f(self.l_posun, p.posun.clamp(0.0, 0.05));
                gl::Uniform1f(self.l_zesv, p.zesvetleni);
                gl::Uniform4f(self.l_arect, p.rect[0], p.rect[1], p.rect[2], p.rect[3]);
                gl::Uniform2f(self.l_asz, w as f32, h as f32);
            } else {
                gl::Uniform1f(self.l_asset, 0.0);
            }
            let (sada, tex): (&[Vrstva], &[u32]) = match (&self.s.cisty, cisty) {
                (Some(c), true) => (&c.vrstvy, &self.layers2),
                _ => (&self.s.vrstvy, &self.layers),
            };
            match sada.iter().position(|v| t >= v.od && t < v.do_) {
                Some(i) => {
                    gl::ActiveTexture(gl::TEXTURE6);
                    gl::BindTexture(gl::TEXTURE_2D, tex[i]);
                    gl::Uniform1f(self.l_layer, 1.0);
                }
                None => gl::Uniform1f(self.l_layer, 0.0),
            }
            gl::ActiveTexture(gl::TEXTURE0);
            gl::DrawArrays(gl::TRIANGLES, 0, 3);
            gl::ReadPixels(0, 0, self.s.sirka as _, self.s.vyska as _, gl::RGB, gl::UNSIGNED_BYTE, out.as_mut_ptr().cast());
            let e = gl::GetError();
            if e != 0 { crate::chyba(format!("OpenGL chyba ve střihu {e}")); }
            gl::UseProgram(prog_zpet);
            gl::BindFramebuffer(gl::FRAMEBUFFER, fbo_zpet);
            gl::Viewport(0, 0, vp.0 as _, vp.1 as _);
        }
    }
}
