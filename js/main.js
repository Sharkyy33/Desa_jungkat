/* ============================================================
   PORTAL DESA JUNGKAT - main.js
   ============================================================ */
(function () {
  "use strict";

  /* ---------- NAVBAR TOGGLE (mobile) ---------- */
  var navToggle = document.querySelector(".nav-toggle");
  var nav = document.querySelector(".nav");

  if (navToggle && nav) {
    navToggle.addEventListener("click", function () {
      var open = nav.classList.toggle("open");
      navToggle.setAttribute("aria-expanded", open ? "true" : "false");
    });

    // Dropdown submenu: klik induk membuka/tutup (mobile & tautan kosong)
    nav.querySelectorAll(".has-dropdown > a").forEach(function (link) {
      link.addEventListener("click", function (e) {
        if (link.getAttribute("href") === "#") {
          e.preventDefault();
          link.parentElement.classList.toggle("open");
          return;
        }
        if (window.innerWidth > 1240) return;
        e.preventDefault();
        link.parentElement.classList.toggle("open");
      });
    });

    // Tutup menu saat link biasa diklik (kecuali induk dropdown)
    nav.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", function () {
        if (link.parentElement.classList.contains("has-dropdown")) return;
        nav.classList.remove("open");
        navToggle.setAttribute("aria-expanded", "false");
      });
    });
  }

  /* ---------- PENCARIAN (header) ---------- */
  var searchBtn = document.querySelector(".nav__search");
  var searchbar = document.getElementById("headerSearchbar");
  if (searchBtn && searchbar) {
    searchBtn.addEventListener("click", function () {
      var open = searchbar.classList.toggle("open");
      searchBtn.setAttribute("aria-expanded", open ? "true" : "false");
      if (open) searchbar.querySelector("input").focus();
    });
    document.addEventListener("click", function (e) {
      if (!searchbar.contains(e.target) && !searchBtn.contains(e.target)) {
        searchbar.classList.remove("open");
        searchBtn.setAttribute("aria-expanded", "false");
      }
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") {
        searchbar.classList.remove("open");
        searchBtn.setAttribute("aria-expanded", "false");
      }
    });

    /* ---------- SARAN PENCARIAN (langsung ke halaman yang dimau) ---------- */
    var suggestBox = document.createElement("div");
    suggestBox.className = "search-suggest";
    suggestBox.setAttribute("role", "listbox");
    searchbar.appendChild(suggestBox);

    var searchInput = searchbar.querySelector("input");
    var QUICK = [
      { k: "q.population", url: "index.html#peta", kw: ["penduduk", "data penduduk", "kependudukan", "sensus", "statistik", "demografi", "jumlah penduduk"] },
      { k: "q.profile", url: "profil.html", kw: ["profil", "sejarah", "visi", "misi", "tentang", "desa"] },
      { k: "q.certificate", url: "layanan.html", kw: ["surat", "keterangan", "surat keterangan", "sk", "sktm", "surat desa"] },
      { k: "q.fund", url: "index.html#berita", kw: ["dana desa", "dana", "apbdes", "bantuan", "keuangan"] },
      { k: "q.map", url: "index.html#peta", kw: ["peta", "wilayah", "kecamatan", "mempawah", "maps", "geografi"] },
      { k: "q.poor", url: "layanan.html", kw: ["miskin", "skm", "keterangan miskin", "tidak mampu", "kurang mampu"] },
      { k: "q.civil", url: "layanan.html", kw: ["kk", "ktp", "akta", "nik", "administrasi", "kependudukan"] },
      { k: "q.potential", url: "profil.html", kw: ["potensi", "umkm", "perikanan", "mangrove", "ekonomi"] },
      { k: "q.permit", url: "layanan.html", kw: ["izin", "usaha", "prosedur", "perizinan", "ijin"] },
      { k: "q.contact", url: "index.html#kontak", kw: ["kontak", "aspirasi", "aduan", "hubungi", "alamat", "telepon"] }
    ];

    function sT(key) {
      if (window.__t) return window.__t(key);
      var dict = window.I18N || { id: {}, en: {} };
      var lang = (window.__getLang ? window.__getLang() : null) || localStorage.getItem("lang") || "id";
      var m = dict[lang] || {};
      return m[key] !== undefined ? m[key] : (dict.id[key] !== undefined ? dict.id[key] : key);
    }

    function sE(s) {
      return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
        return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
      });
    }

    function renderSuggest() {
      var q = (searchInput.value || "").trim();
      if (q.length < 2) {
        suggestBox.innerHTML = "";
        suggestBox.style.display = "none";
        return;
      }
      var lower = q.toLowerCase();
      var hits = QUICK.filter(function (it) {
        var byKw = it.kw.some(function (w) { return lower.indexOf(w) !== -1 || w.indexOf(lower) !== -1; });
        var lab = sT(it.k).toLowerCase();
        return byKw || lab.indexOf(lower) !== -1 || lower.indexOf(lab) !== -1;
      }).slice(0, 5);
      var html = hits.map(function (it) {
        return (
          '<a class="search-suggest__link" href="' + it.url + '" role="option">' +
          '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5S10.62 6.5 12 6.5s2.5 1.12 2.5 2.5S13.38 11.5 12 11.5z"/></svg>' +
          '<span>' + sE(sT(it.k)) + "</span>" +
          "</a>"
        );
      }).join("");
      html += '<a class="search-suggest__all" href="berita.html?q=' + encodeURIComponent(q) + '">' + sE(sT("srch.go")) + " &quot;" + sE(q) + "&quot;</a>";
      suggestBox.innerHTML = html;
      suggestBox.style.display = "block";
    }

    searchInput.addEventListener("input", renderSuggest);
    searchInput.addEventListener("keyup", renderSuggest);
    searchInput.addEventListener("focus", renderSuggest);
    suggestBox.addEventListener("click", function (e) {
      if (e.target.closest("a")) {
        searchbar.classList.remove("open");
        searchBtn.setAttribute("aria-expanded", "false");
      }
    });
  }

  /* ---------- HERO SLIDER ---------- */
  var slides = document.querySelectorAll(".hero__slide");
  var dotsWrap = document.getElementById("heroDots");
  var prevBtn = document.getElementById("heroPrev");
  var nextBtn = document.getElementById("heroNext");
  var current = 0;
  var timer = null;

  function showSlide(index) {
    slides.forEach(function (s, i) {
      s.classList.toggle("active", i === index);
    });
    if (dotsWrap) {
      dotsWrap.querySelectorAll("button").forEach(function (d, i) {
        d.classList.toggle("active", i === index);
      });
    }
    current = index;
  }

  function nextSlide() {
    showSlide((current + 1) % slides.length);
  }

  function prevSlide() {
    showSlide((current - 1 + slides.length) % slides.length);
  }

  function startAuto() {
    timer = setInterval(nextSlide, 3000);
  }

  function resetAuto() {
    clearInterval(timer);
    startAuto();
  }

  if (slides.length > 0 && dotsWrap) {
    // Buat dot indicator
    slides.forEach(function (_, i) {
      var dot = document.createElement("button");
      dot.setAttribute("aria-label", "Slide ke-" + (i + 1));
      dot.addEventListener("click", function () {
        showSlide(i);
        resetAuto();
      });
      dotsWrap.appendChild(dot);
    });
    showSlide(0);

    if (prevBtn) prevBtn.addEventListener("click", function () { prevSlide(); resetAuto(); });
    if (nextBtn) nextBtn.addEventListener("click", function () { nextSlide(); resetAuto(); });

    // Swipe gesture
    var startX = 0;
    var hero = document.querySelector(".hero");
    hero.addEventListener("touchstart", function (e) {
      startX = e.touches[0].clientX;
    }, { passive: true });
    hero.addEventListener("touchend", function (e) {
      var diff = e.changedTouches[0].clientX - startX;
      if (Math.abs(diff) > 50) {
        if (diff < 0) nextSlide(); else prevSlide();
        resetAuto();
      }
    }, { passive: true });

    startAuto();
  }

  /* ---------- STICKY HEADER / BACK TO TOP ---------- */
  var backtop = document.getElementById("backtop");
  window.addEventListener("scroll", function () {
    if (backtop) {
      backtop.classList.toggle("show", window.scrollY > 400);
    }
  }, { passive: true });

  if (backtop) {
    backtop.addEventListener("click", function () {
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
  }

  /* ---------- MODAL POPUP (auto muncul) ---------- */
  var popupModal = document.getElementById("popupModal");
  var popupClose = document.getElementById("popupClose");
  var popupOk = document.getElementById("popupOk");

  function openPopup() {
    if (popupModal && !sessionStorage.getItem("popupShown")) {
      popupModal.classList.add("open");
      sessionStorage.setItem("popupShown", "1");
    }
  }

  function closePopup() {
    if (popupModal) popupModal.classList.remove("open");
  }

  if (popupClose) popupClose.addEventListener("click", closePopup);
  if (popupOk) popupOk.addEventListener("click", closePopup);
  if (popupModal) {
    popupModal.addEventListener("click", function (e) {
      if (e.target === popupModal) closePopup();
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") closePopup();
    });
  }
  setTimeout(openPopup, 1500);

  /* ---------- FEEDBACK MODAL ---------- */
  var feedbackModal = document.getElementById("feedbackModal");
  var feedbackFab = document.getElementById("feedbackFab");
  var feedbackClose = document.getElementById("feedbackClose");
  var feedbackSubmit = document.getElementById("feedbackSubmit");
  var ratingButtons = document.querySelectorAll("#rating button");
  var selectedRating = 0;

  function openFeedback() {
    if (feedbackModal) feedbackModal.classList.add("open");
  }
  function closeFeedback() {
    if (feedbackModal) feedbackModal.classList.remove("open");
  }

  if (feedbackFab) {
    feedbackFab.addEventListener("click", function () {
      if (feedbackModal) {
        openFeedback();
      } else {
        window.location.href = "index.html";
      }
    });
  }
  if (feedbackClose) feedbackClose.addEventListener("click", closeFeedback);
  if (feedbackModal) {
    feedbackModal.addEventListener("click", function (e) {
      if (e.target === feedbackModal) closeFeedback();
    });
  }

  ratingButtons.forEach(function (btn) {
    btn.addEventListener("click", function () {
      selectedRating = parseInt(btn.getAttribute("data-value"), 10);
      ratingButtons.forEach(function (b) {
        b.classList.toggle("active", parseInt(b.getAttribute("data-value"), 10) <= selectedRating);
      });
    });
  });

  if (feedbackSubmit) {
    feedbackSubmit.addEventListener("click", function () {
      var msg = document.getElementById("fbMessage").value.trim();
      var cat = document.getElementById("fbCategory").value;

      if (selectedRating === 0) {
        alert(t("fb.err.rating"));
        return;
      }
      if (!msg) {
        alert(t("fb.err.message"));
        return;
      }

      // Simulasi pengiriman
      feedbackSubmit.textContent = t("fb.sending");
      feedbackSubmit.disabled = true;
      setTimeout(function () {
        feedbackSubmit.textContent = t("fb.submit");
        feedbackSubmit.disabled = false;
        document.getElementById("fbMessage").value = "";
        document.getElementById("fbCategory").value = "";
        ratingButtons.forEach(function (b) { b.classList.remove("active"); });
        selectedRating = 0;
        closeFeedback();
        alert(t("fb.done"));
      }, 800);
    });
  }

  /* ---------- ANIMASI REVEAL ON SCROLL ---------- */
  if ("IntersectionObserver" in window) {
    var revealEls = document.querySelectorAll(".quickcard, .newscard, .dashcard, .stat, .sos-card");
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.style.opacity = "1";
          entry.target.style.transform = "none";
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15 });

    revealEls.forEach(function (el) {
      el.style.opacity = "0";
      el.style.transform = "translateY(18px)";
      el.style.transition = "opacity .5s ease, transform .5s ease, box-shadow .2s ease";
      io.observe(el);
    });
  }

  /* ---------- LANGUAGE SWITCH (i18n) ---------- */
  var dict = window.I18N || { id: {}, en: {} };
  var currentLang = localStorage.getItem("lang") || "id";
  if (dict[currentLang] === undefined) currentLang = "id";

  function t(key) {
    var map = dict[currentLang] || {};
    return map[key] !== undefined ? map[key] : (dict.id[key] !== undefined ? dict.id[key] : key);
  }

  function setTextKeepChildren(el, text) {
    var nodes = Array.prototype.slice.call(el.childNodes);
    nodes.forEach(function (n) {
      if (n.nodeType === 3) el.removeChild(n);
    });
    el.appendChild(document.createTextNode(text));
  }

  function applyLang(lang) {
    if (!dict[lang]) lang = "id";
    currentLang = lang;
    localStorage.setItem("lang", lang);
    document.documentElement.setAttribute("lang", lang);

    // Update tombol ID/EN
    document.querySelectorAll(".lang-switch a").forEach(function (a) {
      var code = a.getAttribute("data-lang") || a.textContent.trim().toLowerCase();
      a.classList.toggle("active", code === lang);
      a.setAttribute("aria-pressed", code === lang ? "true" : "false");
    });

    // Terjemahkan elemen teks
    document.querySelectorAll("[data-i18n]").forEach(function (el) {
      var key = el.getAttribute("data-i18n");
      if (key && t(key) !== key) setTextKeepChildren(el, t(key));
    });

    // Elemen dengan HTML
    document.querySelectorAll("[data-i18n-html]").forEach(function (el) {
      var key = el.getAttribute("data-i18n-html");
      if (key && t(key) !== key) el.innerHTML = t(key);
    });

    // Atribut
    document.querySelectorAll("[data-i18n-placeholder]").forEach(function (el) {
      el.setAttribute("placeholder", t(el.getAttribute("data-i18n-placeholder")));
    });
    document.querySelectorAll("[data-i18n-alt]").forEach(function (el) {
      el.setAttribute("alt", t(el.getAttribute("data-i18n-alt")));
    });
    document.querySelectorAll("[data-i18n-aria]").forEach(function (el) {
      el.setAttribute("aria-label", t(el.getAttribute("data-i18n-aria")));
    });

    // Title & meta description
    document.querySelectorAll("[data-i18n-title]").forEach(function (el) {
      document.title = t(el.getAttribute("data-i18n-title"));
    });
    document.querySelectorAll("[data-i18n-meta-desc]").forEach(function (el) {
      el.setAttribute("content", t(el.getAttribute("data-i18n-meta-desc")));
    });

    // Elemen statis tambahan
    var sk = document.getElementById("skipLink");
    if (sk) sk.textContent = t("skip.link");
    var fab = document.getElementById("feedbackFab");
    if (fab) fab.textContent = t("fab.label");
  }

  document.querySelectorAll(".lang-switch a").forEach(function (a) {
    a.setAttribute("data-lang", a.textContent.trim().toLowerCase());
    a.addEventListener("click", function (e) {
      e.preventDefault();
      applyLang(a.getAttribute("data-lang"));
    });
  });

  applyLang(currentLang);

  // Tampilkan pesan feedback sesuai bahasa aktif
  function tAlert(key) { alert(t(key)); }

  // Ganti pesan statis pada tombol & pesan feedback agar ikut bahasa
  var fbSubmit = document.getElementById("feedbackSubmit");
  if (fbSubmit) {
    var fbText = fbSubmit.textContent;
    fbSubmit.setAttribute("data-i18n", "fb.submit");
  }
  window.__getLang = function () { return currentLang; };
  window.__t = t;
  window.__tAlert = tAlert;
})();
