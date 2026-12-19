use super::Pulz;
// PCM16 mono from hlas25. Compare local power and autocorrelation pitch to voiced medians.
fn pitch(x: &[f32], rate: usize) -> Option<(f32, f32)> {
    let power = x.iter().map(|a| a * a).sum::<f32>() / x.len() as f32;
    if power < 0.00015 {
        return None;
    }
    let mut best = (0., 0);
    for lag in rate / 380..=rate / 120 {
        let (mut a, mut b, mut c) = (0., 0., 0.);
        for (&l, &r) in x.iter().zip(&x[lag..]) {
            a += l * l;
            b += r * r;
            c += l * r
        }
        let corr = c / (a * b + 1e-12).sqrt() - 0.05 * lag as f32 / (rate / 120) as f32;
        if corr > best.0 {
            best = (corr, lag)
        }
    }
    (best.0 > 0.54).then(|| (rate as f32 / best.1 as f32, power.sqrt()))
}
pub fn add(p: &std::path::Path, nod: &mut Vec<Pulz>, gain: f32) {
    let Ok(b) = std::fs::read(p) else { return };
    if b.len() < 44
        || &b[12..16] != b"fmt "
        || &b[20..24] != [1, 0, 1, 0]
        || &b[34..36] != [16, 0]
        || &b[36..40] != b"data"
    {
        return;
    }
    let rate = u32::from_le_bytes(b[24..28].try_into().unwrap()) as usize;
    if !(8000..=96000).contains(&rate) {
        return;
    }
    let x: Vec<_> = b[44..]
        .chunks_exact(2)
        .map(|a| i16::from_le_bytes([a[0], a[1]]) as f32 / 32768.)
        .collect();
    let mut peaks: Vec<_> = x
        .chunks_exact(rate / 20)
        .enumerate()
        .filter_map(|(i, f)| pitch(f, rate).map(|(h, v)| (i as f32 * 0.05 + 0.025, h, v)))
        .collect();
    if peaks.is_empty() {
        return;
    }
    peaks.sort_by(|a, b| a.1.total_cmp(&b.1));
    let h = peaks[peaks.len() / 2].1;
    peaks.sort_by(|a, b| a.2.total_cmp(&b.2));
    let v = peaks[peaks.len() / 2].2;
    let score = |p: &(f32, f32, f32)| (p.1 / h).min(1.5) * 0.65 + (p.2 / v).min(2.) * 0.35;
    peaks.sort_by(|a, b| score(b).total_cmp(&score(a)));
    for p in peaks {
        let t = p.0 + 0.085;
        if score(&p) > 1.16 && t > 1.5 && nod.iter().all(|n| (n.t - t).abs() > 1.95) {
            nod.push(Pulz {
                t,
                a: gain * score(&p) * 1.65,
                w: 0.285,
            });
        }
    }
    nod.sort_by(|a, b| a.t.total_cmp(&b.t));
}
#[test]
fn tone() {
    assert!(pitch(&[0.; 1102], 22050).is_none());
    let x: Vec<_> = (0..1102)
        .map(|i| (i as f32 * std::f32::consts::TAU * 210. / 22050.).sin())
        .collect();
    assert!((pitch(&x, 22050).unwrap().0 - 210.).abs() < 3.);
}
