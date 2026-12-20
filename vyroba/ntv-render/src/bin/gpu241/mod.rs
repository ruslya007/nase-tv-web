//! 2.42 OpenGL 3.3 renderer scény (stejný výsledek jako CPU reference v scena238.rs).
//! Výslovně nastaveno: CLAMP_TO_EDGE, filtr z render242.json, zarovnání 1 B, textury se nahrávají jen při změně.
use super::*;
use std::ffi::{CStr,CString};
use std::ptr;

const SLOTY: usize = 4;

pub struct Gpu {
    program: u32,
    textures: [u32;SLOTY],
    /// (adresa dat, generace, šířka, výška) posledního nahrání do slotu
    stav: [(usize,u64,u32,u32);SLOTY],
    filtr: i32,
    max_ploch: usize,
    max_kvadru: usize,
    pub renderer: String,
    _context: sdl2::video::GLContext,
    _window: sdl2::video::Window,
    _sdl: sdl2::Sdl,
}

impl Gpu {
    pub fn new(k: &GpuNast) -> Result<Self> {
        if k.max_ploch > SLOTY { return Err(format!("GPU: max_ploch {} > {SLOTY}", k.max_ploch).into()); }
        let sdl=sdl2::init()?;
        let video=sdl.video()?;
        video.gl_attr().set_context_profile(sdl2::video::GLProfile::Core);
        video.gl_attr().set_context_version(3,3);
        video.gl_attr().set_double_buffer(false);
        let window=video.window("FreeCZTV 2.42",W as u32,H as u32).opengl().hidden().build()?;
        let context=window.gl_create_context()?;
        gl::load_with(|s|video.gl_get_proc_address(s) as *const _);
        if window.drawable_size()!=(W as u32,H as u32) {return Err("Unexpected framebuffer size".into());}
        unsafe {
            let renderer=CStr::from_ptr(gl::GetString(gl::RENDERER).cast()).to_string_lossy().into_owned();
            eprintln!("OpenGL {renderer}");
            let program=gl::CreateProgram();
            let vertex="#version 330 core\nvoid main(){vec2 p=vec2((gl_VertexID<<1)&2,gl_VertexID&2);gl_Position=vec4(p*2.-1.,0.,1.);}";
            for (kind,src) in [(gl::VERTEX_SHADER,vertex),(gl::FRAGMENT_SHADER,include_str!("scene.frag"))] {
                let shader=gl::CreateShader(kind);
                let text=CString::new(src)?;
                gl::ShaderSource(shader,1,&text.as_ptr(),ptr::null());
                gl::CompileShader(shader);
                let mut ok=0;
                gl::GetShaderiv(shader,gl::COMPILE_STATUS,&mut ok);
                if ok==0 {
                    let mut log=[0u8;4096];
                    gl::GetShaderInfoLog(shader,4096,ptr::null_mut(),log.as_mut_ptr().cast());
                    return Err(String::from_utf8_lossy(&log).into_owned().into());
                }
                gl::AttachShader(program,shader);
                gl::DeleteShader(shader);
            }
            gl::LinkProgram(program);
            let mut ok=0;
            gl::GetProgramiv(program,gl::LINK_STATUS,&mut ok);
            if ok==0 {return Err("OpenGL link failed".into());}
            gl::UseProgram(program);
            let mut vao=0;
            gl::GenVertexArrays(1,&mut vao);
            gl::BindVertexArray(vao);
            gl::Disable(gl::DITHER);
            gl::Disable(gl::BLEND);
            gl::Disable(gl::DEPTH_TEST);
            gl::Disable(gl::FRAMEBUFFER_SRGB);
            gl::PixelStorei(gl::PACK_ALIGNMENT,1);
            gl::PixelStorei(gl::UNPACK_ALIGNMENT,1);
            gl::Viewport(0,0,W as _,H as _);
            let filtr=if k.filtr_textur=="linear" {gl::LINEAR} else {gl::NEAREST} as i32;
            let mut textures=[0;SLOTY];
            gl::GenTextures(SLOTY as _,textures.as_mut_ptr());
            for (i,&t) in textures.iter().enumerate() {
                gl::ActiveTexture(gl::TEXTURE0+i as u32);
                gl::BindTexture(gl::TEXTURE_2D,t);
                gl::TexParameteri(gl::TEXTURE_2D,gl::TEXTURE_MIN_FILTER,filtr);
                gl::TexParameteri(gl::TEXTURE_2D,gl::TEXTURE_MAG_FILTER,filtr);
                gl::TexParameteri(gl::TEXTURE_2D,gl::TEXTURE_WRAP_S,gl::CLAMP_TO_EDGE as _);
                gl::TexParameteri(gl::TEXTURE_2D,gl::TEXTURE_WRAP_T,gl::CLAMP_TO_EDGE as _);
                gl::TexParameteri(gl::TEXTURE_2D,gl::TEXTURE_MAX_LEVEL,0);
                gl::Uniform1i(gl::GetUniformLocation(program,CString::new(format!("tex[{i}]"))?.as_ptr()),i as _);
            }
            gl::Uniform1f(gl::GetUniformLocation(program,CString::new("okraj")?.as_ptr()),k.okraj_vlasu_texelu as f32);
            Ok(Self{program,textures,stav:[(0,u64::MAX,0,0);SLOTY],filtr,max_ploch:k.max_ploch,max_kvadru:k.max_kvadru,
                    renderer,_context:context,_window:window,_sdl:sdl})
        }
    }

    /// Zapomenout nahrané textury (volá se při načtení ploch nového záběru).
    pub fn zneplatni(&mut self) { self.stav = [(0,u64::MAX,0,0);SLOTY]; }

    pub fn draw(&mut self, scene:&Scene, cam:Camera, panels:&[Panel]) -> Result<Vec<u8>> {
        if panels.len()>self.max_ploch || scene.studio.objects.len()>self.max_kvadru {
            return Err(format!("GPU limit z render242.json: {} ploch, {} kvádrů",self.max_ploch,self.max_kvadru).into());
        }
        let f=unit(sub(cam.target,cam.position))?;
        let r=unit(cross(f,UP))?;
        let scale=(cam.fov.to_radians()/2.).tan()*2./H as f64;
        let mut pixels=vec![0u8;W*H*3];
        let _ = self.filtr;
        unsafe {
            let program=self.program;
            let loc=|s:&str|gl::GetUniformLocation(program,CString::new(s).unwrap().as_ptr());
            let vec3=|s:&str,v:V|gl::Uniform3f(loc(s),v[0] as _,v[1] as _,v[2] as _);
            vec3("eye",cam.position);
            vec3("forwardDir",f);
            vec3("dx",mul(r,scale));
            vec3("dy",mul(cross(r,f),scale));
            gl::Uniform1i(loc("blocks"),scene.studio.objects.len() as _);
            for (i,b) in scene.studio.objects.iter().enumerate(){
                vec3(&format!("center[{i}]"),b.center);
                vec3(&format!("extent[{i}]"),b.size);
                vec3(&format!("tint[{i}]"),b.color);
            }
            gl::Uniform1i(loc("layers"),panels.len() as _);
            for (i,p) in panels.iter().enumerate(){
                vec3(&format!("origin[{i}]"),p.center);
                vec3(&format!("normal[{i}]"),p.normal);
                vec3(&format!("axis[{i}]"),p.right);
                gl::Uniform2f(loc(&format!("sizeM[{i}]")),p.width as _,p.height as _);
                gl::Uniform2f(loc(&format!("texel[{i}]")),p.image.width() as _,p.image.height() as _);
                let klic=(p.image.as_ptr() as usize,p.ver,p.image.width(),p.image.height());
                if self.stav[i]!=klic {
                    gl::ActiveTexture(gl::TEXTURE0+i as u32);
                    gl::BindTexture(gl::TEXTURE_2D,self.textures[i]);
                    if (self.stav[i].2,self.stav[i].3)==(klic.2,klic.3) {
                        gl::TexSubImage2D(gl::TEXTURE_2D,0,0,0,klic.2 as _,klic.3 as _,gl::RGBA,gl::UNSIGNED_BYTE,p.image.as_ptr().cast());
                    } else {
                        gl::TexImage2D(gl::TEXTURE_2D,0,gl::RGBA8 as _,klic.2 as _,klic.3 as _,0,gl::RGBA,gl::UNSIGNED_BYTE,p.image.as_ptr().cast());
                    }
                    self.stav[i]=klic;
                }
            }
            gl::DrawArrays(gl::TRIANGLES,0,3);
            gl::ReadPixels(0,0,W as _,H as _,gl::RGB,gl::UNSIGNED_BYTE,pixels.as_mut_ptr().cast());
            let err=gl::GetError();
            if err!=0 {return Err(format!("OpenGL {err}").into());}
        }
        Ok(pixels)
    }
}
