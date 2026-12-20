use super::*;
use std::ffi::{CStr,CString};
use std::ptr;

pub struct Gpu {
    program: u32,
    textures: [u32;2],
    _context: sdl2::video::GLContext,
    _window: sdl2::video::Window,
    _sdl: sdl2::Sdl,
}

impl Gpu {
    pub fn new() -> Result<Self> {
        let sdl=sdl2::init()?;
        let video=sdl.video()?;
        video.gl_attr().set_context_profile(sdl2::video::GLProfile::Core);
        video.gl_attr().set_context_version(3,3);
        let window=video.window("FreeCZTV 2.41",W as u32,H as u32).opengl().hidden().build()?;
        let context=window.gl_create_context()?;
        gl::load_with(|s|video.gl_get_proc_address(s) as *const _);
        if window.drawable_size()!=(W as u32,H as u32) {return Err("Unexpected framebuffer size".into());}
        unsafe {
            eprintln!("OpenGL {:?}",CStr::from_ptr(gl::GetString(gl::RENDERER).cast()));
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
            let mut textures=[0;2];
            gl::GenTextures(2,textures.as_mut_ptr());
            Ok(Self{program,textures,_context:context,_window:window,_sdl:sdl})
        }
    }

    pub fn draw(&self, scene:&Scene, cam:Camera, panels:&[Panel]) -> Result<Vec<u8>> {
        if panels.len()>2 || scene.studio.objects.len()>32 {return Err("GPU limit: 2 panels, 32 blocks".into());}
        let f=unit(sub(cam.target,cam.position))?;
        let r=unit(cross(f,UP))?;
        let scale=(cam.fov.to_radians()/2.).tan()*2./H as f64;
        let mut pixels=vec![0u8;W*H*3];
        unsafe {
            let loc=|s:&str|gl::GetUniformLocation(self.program,CString::new(s).unwrap().as_ptr());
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
                gl::ActiveTexture(gl::TEXTURE0+i as u32);
                gl::BindTexture(gl::TEXTURE_2D,self.textures[i]);
                gl::Uniform1i(loc(&format!("tex{i}")),i as _);
                for key in [gl::TEXTURE_MIN_FILTER,gl::TEXTURE_MAG_FILTER] {
                    gl::TexParameteri(gl::TEXTURE_2D,key,gl::NEAREST as _);
                }
                gl::TexImage2D(gl::TEXTURE_2D,0,gl::RGBA8 as _,p.image.width() as _,p.image.height() as _,0,gl::RGBA,gl::UNSIGNED_BYTE,p.image.as_ptr().cast());
            }
            gl::DrawArrays(gl::TRIANGLES,0,3);
            gl::ReadPixels(0,0,W as _,H as _,gl::RGB,gl::UNSIGNED_BYTE,pixels.as_mut_ptr().cast());
            let err=gl::GetError();
            if err!=0 {return Err(format!("OpenGL {err}").into());}
        }
        Ok(pixels)
    }
}
