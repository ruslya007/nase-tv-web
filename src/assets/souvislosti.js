/* Naše TV 2.87 – souvislosti k zprávám. Data vytváří tools/sestav.py ze src/souvislosti.txt (vlastní texty, trvale platná fakta).
   Když zdroj dovoluje vysílat jen titulek, moderátor po něm řekne vlastní vysvětlení, aby zpráva měla aspoň 21 vteřin. */
(function (w) {
  var D = __SOUVISLOSTI__,
    MIN = 21,
    ZN = 15.5 /* znaků za vteřinu u rychlejšího hlasu prohlížeče */,
    UVOD = ["Co je k tomu dobré vědět.", "Krátce k souvislostem.", "Pro lepší představu.", "Podívejme se na to v širších souvislostech."],
    kdy = {},
    poradi = 0;
  var T = D.map(function (t) {
    return {
      k: t[0],
      p: t[1],
      r: new RegExp("(?:^|[^\\p{L}\\p{N}])(?:" + t[2] + ")", "iu"),
      R: t[3] ? new RegExp("(?:^|[^\\p{L}\\p{N}])(?:" + t[3] + ")", "u") : null,
      v: t[4],
    };
  });
  function sedi(t, s) {
    return t.r.test(s) || (t.R && t.R.test(s));
  }
  /* témata zprávy podle titulku, kraje a teprve potom podle textu; nejkonkrétnější první, „obecne“ vždy poslední */
  function temata(z) {
    var o = [],
      ob = T[T.length - 1];
    [String(z.title || ""), String(z.text || "")].forEach(function (s, i) {
      if (i && o.length) return;
      T.forEach(function (t) {
        t !== ob && s && o.indexOf(t) < 0 && sedi(t, s) && o.push(t);
      });
    });
    z.reg && T.forEach(function (t) {
      t.k === "kraj:" + z.reg && o.indexOf(t) < 0 && o.push(t);
    });
    return o.concat(ob);
  }
  /* text, který zazněl nejdávněji; u stejných přednost konkrétnějšímu tématu */
  function vyber(L, bez) {
    var n = null;
    L.forEach(function (t) {
      t.v.forEach(function (v) {
        bez.indexOf(v) < 0 && (!n || (kdy[v] || 0) < (kdy[n] || 0)) && (n = v);
      });
    });
    return n;
  }
  w.NTV_SOUV = {
    min: MIN,
    tema: function (k) {
      var n = [];
      T.forEach(function (t) {
        t.k === k && (n = t.v.slice());
      });
      return n;
    },
    temata: function (z) {
      return temata(z).map(function (t) { return t.k; });
    },
    podklad: function (z) {
      return temata(z)[0].p;
    },
    dopln: function (z, tempo) {
      var cil = Math.ceil((MIN + 1) * ZN * Math.max(1, tempo || 1)),
        text = String(z.text || "").trim(),
        L = temata(z),
        hl = L.slice(0, -1),
        bez = [],
        delka = String(z.title || "").length + text.length;
      if (delka >= cil) return { text: text, doplneno: !1, podklad: L[0].p };
      for (var i = 0; i < 3 && delka < cil; i++) {
        /* nejdřív hlavní téma, potom ostatní témata zprávy, nakonec obecná rada divákovi */
        var v = (0 === i && hl.length && vyber(hl.slice(0, 1), bez)) || (hl.length && vyber(hl, bez)) || vyber(L, bez);
        if (0 === i && hl.length > 1 && Date.now() - (kdy[v] || 0) < 18e5) v = vyber(hl, bez) || v;
        if (!v) break;
        (bez.push(v), (kdy[v] = Date.now() + ++poradi / 1e3), (delka += v.length + 1));
      }
      return { text: (text ? text + " " : "") + UVOD[poradi % UVOD.length] + " " + bez.join(" "), doplneno: !0, podklad: L[0].p };
    },
  };
})(window);
