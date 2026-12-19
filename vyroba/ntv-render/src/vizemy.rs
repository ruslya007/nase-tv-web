use super::sm;
pub type Event = (f32, String);
pub fn read(p: &std::path::Path) -> Result<Vec<Event>, String> {
    let v: Vec<Event> = serde_json::from_slice(&std::fs::read(p).map_err(|e| e.to_string())?)
        .map_err(|e| e.to_string())?;
    if v.len() < 2
        || v.iter()
            .any(|(t, c)| !t.is_finite() || *t < 0. || c.is_empty())
        || v.windows(2).any(|w| w[1].0 < w[0].0)
    {
        return Err("Chybné časování hlásek".into());
    }
    Ok(v)
}
// Gaussian coarticulation with 25 ms anticipation. Channels: jaw, O, U, spread.
pub fn pose(v: &[Event], t: f32) -> [f32; 4] {
    let mut out = [0.; 4];
    let mut sum = 0.;
    let mut seal: f32 = 1.;
    let mut i = v.partition_point(|e| e.0 <= t - 0.18);
    for j in -40..=40 {
        let x = j as f32 * 0.005;
        let now = t + x + 0.025;
        while i < v.len() && v[i].0 <= now {
            i += 1
        }
        let w = (-0.5 * (x / 0.048).powi(2)).exp();
        sum += w;
        if i == 0 || i == v.len() {
            continue;
        }
        let (start, c) = &v[i - 1];
        let a = match c.as_str() {
            "a" | "á" | "aː" => [0.72, 0., 0., 0.],
            "e" | "é" | "ɛ" | "ɛː" => [0.49, 0., 0., 0.53],
            "i" | "í" | "ɪ" | "iː" => [0.24, 0., 0., 1.],
            "o" | "ó" | "oː" => [0.60, 1., 0., 0.],
            "u" | "ú" | "ů" | "uː" => [0.36, 0., 1., 0.],
            "m" | "b" | "p" => {
                seal = seal.min(sm(((*start - 0.015 - t)
                    .max(t - (v[i].0 - 0.028).max(*start - 0.005)))
                    / 0.074));
                [0.; 4]
            }
            "_" | " " => [0.; 4],
            "v" | "f" | "s" | "z" => [0.12, 0., 0., 0.15],
            _ => [0.235, 0., 0., 0.],
        };
        for k in 0..4 {
            out[k] += w * a[k]
        }
    }
    for n in &mut out {
        *n /= sum
    }
    out[0] *= seal;
    out
}
#[test]
fn contacts() {
    for c in ["m", "b", "p"] {
        let v = vec![
            (0., "a".into()),
            (0.2, c.into()),
            (0.25, "a".into()),
            (0.5, "_".into()),
        ];
        assert_eq!(pose(&v, 0.2)[0], 0.);
        assert!(pose(&v, 0.38)[0] > 0.6);
        assert_eq!(pose(&v, 1.), [0.; 4]);
    }
}
#[test]
fn vowels() {
    let f = |c: &str| pose(&[(0., c.into()), (1., "_".into())], 0.5);
    assert!(f("o")[1] > 0.99 && f("u")[2] > 0.99 && f("e")[0] > f("i")[0] && f("i")[3] > f("e")[3]);
}
