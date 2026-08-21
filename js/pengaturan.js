/* ============================================================
   PENGATURAN SITUS - terapkan pengaturan dari api-pengaturan.php
   ============================================================ */
(function () {
  "use strict";

  function setText(sel, val) {
    if (!val) return;
    var el = document.querySelector(sel);
    if (el) el.textContent = val;
  }

  function setTextKeepIcons(sel, val) {
    if (!val) return;
    var el = document.querySelector(sel);
    if (!el) return;
    for (var i = el.childNodes.length - 1; i >= 0; i--) {
      var n = el.childNodes[i];
      if (n.nodeType === 3) {
        el.removeChild(n);
      } else if (n.nodeType === 1 && n.nodeName.toLowerCase() !== "svg") {
        el.removeChild(n);
      }
    }
    el.appendChild(document.createTextNode(val));
  }

  function apply(s) {
    var id = s.identitas || {};

    setTextKeepIcons('[data-set="alamat"]', id.alamat);
    setTextKeepIcons('[data-set="telepon"]', id.telepon);
    setTextKeepIcons('[data-set="cuaca"]', id.cuaca);
    setTextKeepIcons('[data-set="footer.alamat"]', id.alamat);
    setTextKeepIcons('[data-set="footer.telepon"]', id.telepon);
    setTextKeepIcons('[data-set="footer.email"]', id.email);
    setText('[data-set="footer.tentang"]', id.footer_tentang);
    setText('[data-set="footer.copyright"]', id.copyright);

    var hours = document.querySelector('[data-set="footer.hours"]');
    if (hours && id.jam_layanan) hours.innerHTML = id.jam_layanan;

    var brand = document.querySelector('.brand__title span');
    if (brand && id.nama_desa) brand.textContent = id.nama_desa.toUpperCase();

    var wa = document.querySelector('.floatmenu a[href*="wa.me"]');
    if (wa && id.whatsapp) wa.setAttribute("href", "https://wa.me/" + id.whatsapp);

    var sm = (s.sosmed || []).map(function (x) {
      return { n: String(x.nama || "").trim().toLowerCase(), u: String(x.url || "").trim() };
    });
    function applySosmed(list) {
      Array.prototype.forEach.call(list, function (a, i) {
        var label = (a.getAttribute("aria-label") || a.textContent.trim() || "").toLowerCase();
        var hit = null;
        for (var j = 0; j < sm.length; j++) {
          if (sm[j].n && label.indexOf(sm[j].n) !== -1) { hit = sm[j]; break; }
        }
        if (!hit && sm[i]) hit = sm[i];
        if (hit && hit.u) a.setAttribute("href", hit.u);
      });
    }
    applySosmed(document.querySelectorAll(".nav__dropdown--sosmed a"));
    applySosmed(document.querySelectorAll(".footer__socmed a"));

    var slides = document.querySelectorAll("#heroSlides .hero__slide");
    (s.hero || []).forEach(function (h, i) {
      var el = slides[i];
      if (!el) return;
      var img = el.querySelector("img");
      if (img && h.gambar) {
        img.setAttribute("src", h.gambar);
        if (h.judul) img.setAttribute("alt", h.judul);
      }
      if (h.tag) {
        var tag = el.querySelector(".hero__tag");
        if (tag) tag.textContent = h.tag;
      }
      if (h.judul) {
        var t = el.querySelector(".hero__title");
        if (t) t.textContent = h.judul;
      }
      if (h.deskripsi) {
        var d = el.querySelector(".hero__desc");
        if (d) d.textContent = h.deskripsi;
      }
      var b = el.querySelector(".hero__btn");
      if (b) {
        if (h.btn_teks) b.textContent = h.btn_teks;
        if (h.btn_link) b.setAttribute("href", h.btn_link);
      }
    });

    var stats = document.querySelectorAll(".stats .stat__num");
    (s.statistik || []).forEach(function (st, i) {
      var el = stats[i];
      if (el && st.nilai) el.textContent = st.nilai;
    });

    var cards = document.querySelectorAll(".etalase-row .element");
    (s.etalase || []).forEach(function (e, i) {
      var el = cards[i];
      if (!el) return;
      var a = el.querySelector("a");
      var img = el.querySelector("img");
      var t = el.querySelector(".thumboverlay__title");
      if (a && e.link) a.setAttribute("href", e.link);
      if (img && e.gambar) {
        img.setAttribute("src", e.gambar);
        if (e.judul) img.setAttribute("alt", e.judul);
      }
      if (t && e.judul) t.textContent = e.judul;
    });
  }

  function bind() {
    fetch("api-pengaturan.php")
      .then(function (r) {
        if (!r.ok) throw new Error("HTTP " + r.status);
        return r.json();
      })
      .then(apply)
      .catch(function () {});
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", bind);
  } else {
    bind();
  }
})();
