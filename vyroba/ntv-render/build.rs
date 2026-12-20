fn main() {
    // SDL2 staticky na Windows potřebuje advapi32 (RegOpenKeyExW ...), zjištěno při testu Afterglow
    if std::env::var("CARGO_CFG_TARGET_OS").as_deref() == Ok("windows") {
        println!("cargo:rustc-link-lib=advapi32");
        // exportovat signály pro výkonnou grafiku (NVIDIA Optimus / AMD)
        println!("cargo:rustc-link-arg-bin=ntv-render=/EXPORT:NvOptimusEnablement");
        println!("cargo:rustc-link-arg-bin=scena238=/EXPORT:NvOptimusEnablement");
        println!("cargo:rustc-link-arg-bin=ntv-render=/EXPORT:AmdPowerXpressRequestHighPerformance");
        println!("cargo:rustc-link-arg-bin=scena238=/EXPORT:AmdPowerXpressRequestHighPerformance");
    }
}
