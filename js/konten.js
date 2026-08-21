/* ============================================================
   KONTEN DINAMIS - render berita, agenda, layanan, kalender
   ============================================================ */
(function () {
  "use strict";

  function tk(key) {
    if (window.__t) return window.__t(key);
    var dict = window.I18N || { id: {}, en: {} };
    var lang = window.__getLang ? window.__getLang() : (localStorage.getItem("lang") || "id");
    var map = dict[lang] || {};
    return map[key] !== undefined ? map[key] : (dict.id[key] !== undefined ? dict.id[key] : key);
  }

  function getLang() {
    return window.__getLang ? window.__getLang() : (localStorage.getItem("lang") || "id");
  }

  function getJSON(url) {
    return fetch(url).then(function (r) {
      if (!r.ok) throw new Error("HTTP " + r.status);
      return r.json();
    });
  }

  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }

  /* ---------- Nama bulan / hari (sesuai bahasa aktif) ---------- */
  function monthNames() {
    var arr = tk("cal.fullmonths").split(",");
    if (arr.length === 12) return arr;
    return ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
  }
  function monthShort() {
    var arr = tk("cal.mons").split(",");
    if (arr.length === 12) return arr;
    return ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
  }
  function dayNames() {
    var arr = tk("cal.days").split(",");
    if (arr.length === 7) return arr;
    return ["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min"];
  }

  function parseDate(s) {
    var m = String(s).match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!m) return null;
    return { y: +m[1], mo: +m[2], d: +m[3] };
  }
  function fmtTanggal(s, withYear) {
    var p = parseDate(s);
    if (!p) return String(s);
    var out = p.d + " " + monthNames()[p.mo - 1];
    if (withYear !== false) out += " " + p.y;
    return out;
  }
  function fmtBulanPendek(s) {
    var p = parseDate(s);
    return p ? monthShort()[p.mo - 1] : "";
  }
  function toISO(d) {
    var y = d.getFullYear();
    var mo = String(d.getMonth() + 1).padStart(2, "0");
    var day = String(d.getDate()).padStart(2, "0");
    return y + "-" + mo + "-" + day;
  }

  /* ---------- Animasi reveal (untuk elemen baru) ---------- */
  function reveal(el) {
    if (!el) return;
    if ("IntersectionObserver" in window) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting) {
            en.target.style.opacity = "1";
            en.target.style.transform = "none";
            io.unobserve(en.target);
          }
        });
      }, { threshold: 0.15 });
      el.style.opacity = "0";
      el.style.transform = "translateY(18px)";
      el.style.transition = "opacity .5s ease, transform .5s ease, box-shadow .2s ease";
      io.observe(el);
    }
  }

  function tanggalIcon() {
    return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z"/></svg>';
  }

  /* ---------- Kartu berita ---------- */
  function beritaCard(b) {
    var img = b.gambar ? '<img src="' + esc(b.gambar) + '" alt="' + esc(b.judul) + '" loading="lazy">' : "";
    return (
      '<article class="newscard">' +
      '<a href="berita-detail.html?id=' + b.id + '" class="newscard__img" aria-label="' + esc(b.judul) + '">' +
      (b.kategori ? '<span class="newscard__cat">' + esc(b.kategori) + "</span>" : "") +
      img +
      "</a>" +
      '<div class="newscard__body">' +
      '<span class="newscard__date">' + tanggalIcon() + " " + esc(fmtTanggal(b.tanggal)) + "</span>" +
      '<h3 class="newscard__title"><a href="berita-detail.html?id=' + b.id + '">' + esc(b.judul) + "</a></h3>" +
      '<p class="newscard__excerpt">' + esc(b.ringkas) + "</p>" +
      '<a href="berita-detail.html?id=' + b.id + '" class="newscard__more">' + esc(tk("news.more")) + "</a>" +
      "</div>" +
      "</article>"
    );
  }

  function renderBeritaGrid(container) {
    var limit = parseInt(container.getAttribute("data-limit"), 10) || 3;
    var paged = container.getAttribute("data-paged") === "1";
    var params = new URLSearchParams(location.search);
    var kategori = params.get("kategori") || "";
    var query = params.get("q") || "";
    var page = 1;
    var state = { page: 1 };

    function renderSearchInfo(total) {
      var box = document.getElementById("searchInfo");
      if (!box) return;
      if (!query && !kategori) {
        box.innerHTML = "";
        box.style.display = "none";
        return;
      }
      var label = tk(query ? "nl.search.title" : "nl.search.title");
      var term = esc(query || kategori);
      var none = total === 0;
      var inner =
        '<strong class="searchinfo__term">' + label + ': "' + term + '"</strong>' +
        ' <span class="searchinfo__count">(' + total + ")</span>";
      if (none) {
        inner += '<p class="searchinfo__none">' + esc(tk("nl.search.none")) + ' "' + term + '".</p>';
      }
      inner += ' <a class="searchinfo__clear" href="berita.html">' + esc(tk("nl.search.clear")) + "</a>";
      box.innerHTML = inner;
      box.style.display = "block";
    }

    function load() {
      var q = "api-berita.php?page=" + state.page + "&page_size=" + limit;
      if (kategori) q += "&kategori=" + encodeURIComponent(kategori);
      if (query) q += "&q=" + encodeURIComponent(query);
      getJSON(q)
        .then(function (data) {
          var items = (data.items || []).map(beritaCard).join("");
          container.innerHTML = items || '<div class="empty" style="text-align:center;color:#5d6b7a">' + esc(tk("konten.kosong")) + "</div>";
          Array.prototype.forEach.call(container.children, reveal);
          if (paged) renderPagination(data.total);
          renderSearchInfo(data.total);
        })
        .catch(function () {
          container.innerHTML = '<div class="empty" style="text-align:center;color:#5d6b7a">' + esc(tk("konten.gagal")) + "</div>";
        });
    }

    function renderPagination(total) {
      var pages = Math.max(1, Math.ceil(total / limit));
      var nav = document.getElementById("beritaPagination");
      if (!nav) return;
      var html = "";
      for (var i = 1; i <= pages; i++) {
        html +=
          '<a href="#" data-p="' + i + '" class="' + (i === state.page ? "active" : "") + '" ' +
          (i === state.page ? 'aria-current="page"' : "") + ">" + i + "</a>";
      }
      html += '<a href="#" data-p="' + (state.page < pages ? state.page + 1 : pages) + '">&#8250;</a>';
      nav.innerHTML = html;
      Array.prototype.forEach.call(nav.querySelectorAll("a"), function (a) {
        a.addEventListener("click", function (e) {
          e.preventDefault();
          var p = parseInt(a.getAttribute("data-p"), 10);
          if (p === state.page) return;
          state.page = p;
          load();
          window.scrollTo({ top: container.offsetTop - 120, behavior: "smooth" });
        });
      });
    }

    load();
  }

  /* ---------- Agenda (list) ---------- */
  function agendaItem(a) {
    return (
      '<div class="agenda-item">' +
      '<div class="agenda-item__date"><b>' + esc(String(parseDate(a.tanggal) ? parseDate(a.tanggal).d : a.tanggal)) + "</b><span>" + esc(fmtBulanPendek(a.tanggal)) + "</span></div>" +
      "<div>" +
      '<div class="agenda-item__title">' + esc(a.judul) + "</div>" +
      '<div class="agenda-item__meta">' + esc(a.jam) + " &middot; " + esc(a.tempat) + "</div>" +
      "</div>" +
      "</div>"
    );
  }

  function renderAgendaList(container) {
    var limit = parseInt(container.getAttribute("data-limit"), 10) || 5;
    getJSON("api-agenda.php?limit=" + limit)
      .then(function (data) {
        var items = (data.items || []).map(agendaItem).join("");
        container.innerHTML = items || '<div class="empty" style="text-align:center;color:#5d6b7a">' + esc(tk("konten.kosong")) + "</div>";
        Array.prototype.forEach.call(container.children, reveal);
      })
      .catch(function () {
        container.innerHTML = '<div class="empty" style="text-align:center;color:#5d6b7a">' + esc(tk("konten.gagal")) + "</div>";
      });
  }

  /* ---------- Strip kalender minggu ini (beranda) ---------- */
  function renderCalStrip(container) {
    getJSON("api-agenda.php?limit=90")
      .then(function (data) {
        var byDate = {};
        (data.items || []).forEach(function (a) {
          var iso = toISO(new Date(String(a.tanggal) + "T00:00:00"));
          byDate[iso] = true;
        });
        var now = new Date();
        var dow = (now.getDay() + 6) % 7; // Senin = 0
        var monday = new Date(now.getFullYear(), now.getMonth(), now.getDate() - dow);
        var html = "";
        var dnames = dayNames();
        for (var i = 0; i < 7; i++) {
          var d = new Date(monday.getFullYear(), monday.getMonth(), monday.getDate() + i);
          var iso = toISO(d);
          var isToday = iso === toISO(now);
          html +=
            '<div class="cal-day' + (isToday ? " cal-day--today" : "") + '">' +
            '<span class="cal-day__date">' + d.getDate() + "</span>" +
            '<span class="cal-day__label">' + dnames[(d.getDay() + 6) % 7] + "</span>" +
            (isToday || byDate[iso] ? '<span class="cal-day__dot"></span>' : "") +
            "</div>";
        }
        container.innerHTML = html;
      })
      .catch(function () {});
  }

  /* ---------- Layanan: quickgrid (beranda) ---------- */
  var LAYANAN_ICONS = {
    administrasi: '<svg viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zM4 6h16v2H4V6zm16 12H4V10h16v8zM6 12h5v2H6v-2zm0 3h8v2H6v-2z"/></svg>',
    kesehatan: '<svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>',
    keuangan: '<svg viewBox="0 0 24 24"><path d="M6 10c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm12 0c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm-6 0c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/></svg>',
    pendidikan: '<svg viewBox="0 0 24 24"><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82zM12 3L1 9l11 6 9-4.91V17h2V9L12 3z"/></svg>',
    sosial: '<svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>',
    lainnya: '<svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>'
  };
  var LAYANAN_KATEGORI = {
    administrasi: "Administrasi",
    kesehatan: "Kesehatan",
    keuangan: "Keuangan",
    pendidikan: "Pendidikan",
    sosial: "Sosial",
    lainnya: "Lainnya"
  };

  var LAYANAN_NAMA_ICON = [
    {
      re: /domisili|tinggal/i,
      icon: '<svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>'
    },
    {
      re: /usaha|sku|dagang|wirausaha/i,
      icon: '<svg viewBox="0 0 24 24"><path d="M20 4H4v2h16V4zm1 10v-2l-1-5H4l-1 5v2h1v6h10v-6h4v6h2v-6h1zm-9 4H6v-4h6v4z"/></svg>'
    },
    {
      re: /tidak mampu|miskin|bantuan/i,
      icon: '<svg viewBox="0 0 24 24"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z"/></svg>'
    },
    {
      re: /ktp|kk\b|kartu/i,
      icon: '<svg viewBox="0 0 24 24"><path d="M12 12c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm0 2c1.1 0 3 .55 3 1.55V16H9v-.45C9 14.55 10.9 14 12 14zm5-10h-1.68C14.6 2.5 13.4 2 12 2s-2.6.5-3.32 2H7c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H7V6h2.22C9.87 7.3 10.86 8 12 8s2.13-.7 2.78-2H17v12z"/></svg>'
    },
    {
      re: /kelahiran|lahir|bayi/i,
      icon: '<svg viewBox="0 0 24 24"><path d="M13 2v8h8c0-4.42-3.58-8-8-8zm2 1.06c1.46.52 2.69 1.75 3.21 3.21H15V3.06zM18.01 11h-5.51c-.83 0-1.5-.67-1.5-1.5V9c0-.83.67-1.5 1.5-1.5H13c-.83 0-1.5-.67-1.5-1.5S12.17 4.5 13 4.5h.99c2.36 0 4.26 1.9 4.26 4.26V11h-.24zm3.5-6.5c.83 0 1.5-.67 1.5-1.5S22.34 2 21.5 2 20 2.67 20 3.5s.67 1.5 1.5 1.5zm-4 15.5c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm-10 0c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm11.8-2.18c.12-.42.2-.85.2-1.32 0-.69-.16-1.34-.44-1.92H6.44C6.16 15.66 6 16.31 6 17c0 .47.08.9.2 1.32C4.87 19.21 4 20.74 4 22.5c0 .28.22.5.5.5h15c.28 0 .5-.22.5-.5 0-1.76-.87-3.29-2.19-4.18z"/></svg>'
    },
    {
      re: /kematian|meninggal|dunia/i,
      icon: '<svg viewBox="0 0 24 24"><path d="M12 22c4.97 0 9-4.03 9-9-4.97 0-9 4.03-9 9zM5.6 10.25c0 1.38 1.12 2.5 2.5 2.5.53 0 1.01-.16 1.42-.44l-.02.19c0 1.38 1.12 2.5 2.5 2.5s2.5-1.12 2.5-2.5l-.02-.19c.4.28.89.44 1.42.44 1.38 0 2.5-1.12 2.5-2.5 0-1-.59-1.85-1.43-2.25.84-.4 1.43-1.25 1.43-2.25 0-1.38-1.12-2.5-2.5-2.5-.53 0-1.01.16-1.42.44l.02-.19C14.5 2.12 13.38 1 12 1S9.5 2.12 9.5 3.5l.02.19c-.4-.28-.89-.44-1.42-.44-1.38 0-2.5 1.12-2.5 2.5 0 1 .59 1.85 1.43 2.25-.84.4-1.43 1.25-1.43 2.25z"/></svg>'
    }
  ];

  function layananIcon(nama, kategori) {
    for (var i = 0; i < LAYANAN_NAMA_ICON.length; i++) {
      if (LAYANAN_NAMA_ICON[i].re.test(nama)) return LAYANAN_NAMA_ICON[i].icon;
    }
    return LAYANAN_ICONS[kategori] || LAYANAN_ICONS.lainnya;
  }

  function renderQuickGrid(container) {
    var limit = parseInt(container.getAttribute("data-limit"), 10) || 10;
    getJSON("api-layanan.php")
      .then(function (data) {
        var items = (data.items || []).slice(0, limit);
        container.innerHTML = items
          .map(function (l) {
            var icon = layananIcon(l.nama, l.kategori);
            return '<a href="layanan.html" class="quickcard"><span class="quickcard__icon">' + icon + '</span><span class="quickcard__title">' + esc(l.nama) + "</span></a>";
          })
          .join("");
        Array.prototype.forEach.call(container.children, reveal);
      })
      .catch(function () {
        container.innerHTML = '<div class="empty" style="text-align:center;color:#5d6b7a;grid-column:1/-1">' + esc(tk("konten.gagal")) + "</div>";
      });
  }

  /* ---------- Layanan: daftar (layanan.html) ---------- */
  function renderSvcList(container) {
    getJSON("api-layanan.php")
      .then(function (data) {
        var items = (data.items || []).map(function (l) {
          var icon = layananIcon(l.nama, l.kategori);
          return (
            '<div class="svc-item">' +
            '<div class="svc-item__head"><div class="svc-item__icon">' + icon + '</div><div class="svc-item__title">' + esc(l.nama) + "</div></div>" +
            '<p class="svc-item__desc">' + esc(l.deskripsi) + "</p>" +
            '<div class="svc-item__meta">' + tanggalIcon() + " <span>" + esc(l.durasi || "-") + "</span></div>" +
            '<span class="svc-item__fee">' + esc(l.biaya || "Gratis") + "</span>" +
            "</div>"
          );
        });
        container.innerHTML = items.join("") || '<div class="empty" style="text-align:center;color:#5d6b7a">' + esc(tk("konten.kosong")) + "</div>";
      })
      .catch(function () {
        container.innerHTML = '<div class="empty" style="text-align:center;color:#5d6b7a">' + esc(tk("konten.gagal")) + "</div>";
      });
  }

  /* ---------- Detail berita (berita-detail.html?id=) ---------- */
  function renderDetail() {
    var art = document.getElementById("artContent");
    if (!art) return;
    var params = new URLSearchParams(location.search);
    var id = params.get("id");

    function fill(data) {
      var item = data.item;
      var elCat = document.getElementById("artCat");
      var elTitle = document.getElementById("artTitle");
      var elMeta = document.getElementById("artMeta");
      var elImg = document.getElementById("artImg");
      var elContent = document.getElementById("artContent");
      var elLain = document.getElementById("beritaLainnya");
      var share = document.getElementById("shareLinks");

      if (elCat) elCat.textContent = item.kategori;
      if (elTitle) elTitle.textContent = item.judul;
      document.title = item.judul + " Ã¢â‚¬â€ Desa Jongkat";
      if (elMeta) {
        elMeta.innerHTML =
          "<span>" + tanggalIcon() + " " + esc(fmtTanggal(item.tanggal)) + "</span>" +
          "<span>" + tanggalIcon() + " " + esc(item.penulis) + "</span>" +
          "<span>" + tanggalIcon() + " " + esc(item.kategori) + "</span>";
      }
      if (elImg) {
        elImg.innerHTML = item.gambar ? '<img src="' + esc(item.gambar) + '" alt="' + esc(item.judul) + '">' : "";
      }
      if (elContent) {
        elContent.innerHTML = item.isi || "";
      }
      if (share) {
        var url = encodeURIComponent(location.href.split("#")[0]);
        var txt = encodeURIComponent(item.judul);
        var links = share.querySelectorAll("a");
        if (links[0]) links[0].href = "https://www.facebook.com/sharer/sharer.php?u=" + url;
        if (links[1]) links[1].href = "https://twitter.com/intent/tweet?url=" + url + "&text=" + txt;
        if (links[2]) links[2].href = "https://wa.me/?text=" + txt + "%20" + url;
      }
      if (elLain) {
        elLain.innerHTML = (data.lainnya || [])
          .map(function (b) {
            return (
              '<div class="sos-card" style="margin-bottom:14px;box-shadow:none;">' +
              '<div class="sos-card__img"><a href="berita-detail.html?id=' + b.id + '">' +
              (b.gambar ? '<img src="' + esc(b.gambar) + '" alt="' + esc(b.judul) + '" loading="lazy">' : "") +
              "</a></div>" +
              '<div class="sos-card__body"><div class="sos-card__title"><a href="berita-detail.html?id=' + b.id + '">' + esc(b.judul) + "</a></div>" +
              '<a href="berita-detail.html?id=' + b.id + '" class="sos-card__link">' + esc(tk("detail.baca")) + "</a>" +
              "</div></div>"
            );
          })
          .join("");
      }
    }

    if (id) {
      getJSON("api-berita-detail.php?id=" + encodeURIComponent(id))
        .then(fill)
        .catch(function () {
          var elContent = document.getElementById("artContent");
          if (elContent) elContent.innerHTML = '<div class="info-box info-box--yellow"><div>' + esc(tk("konten.gagal")) + "</div></div>";
        });
    } else {
      getJSON("api-berita.php?limit=1")
        .then(function (data) {
          var first = (data.items || [])[0];
          if (!first) throw new Error("kosong");
          history.replaceState(null, "", "berita-detail.html?id=" + first.id);
          return getJSON("api-berita-detail.php?id=" + first.id);
        })
        .then(fill)
        .catch(function () {
          var elContent = document.getElementById("artContent");
          if (elContent) elContent.innerHTML = '<div class="info-box info-box--yellow"><div>' + esc(tk("konten.gagal")) + "</div></div>";
        });
    }
  }

  /* ---------- Kalender bulanan penuh (agenda.html) ---------- */
  function initKalender() {
    var grid = document.getElementById("kalender");
    var titleEl = document.getElementById("kalenderTitle");
    var prevBtn = document.getElementById("kalenderPrev");
    var nextBtn = document.getElementById("kalenderNext");
    var listEl = document.getElementById("agendaHari");
    if (!grid) return;

    var now = new Date();
    var view = { y: now.getFullYear(), mo: now.getMonth() };
    var selected = null;
    var agendaByDate = {};

    function loadMonth() {
      var bulan = view.y + "-" + String(view.mo + 1).padStart(2, "0");
      return getJSON("api-agenda.php?bulan=" + bulan).then(function (data) {
        agendaByDate = {};
        (data.items || []).forEach(function (a) {
          var iso = toISO(new Date(String(a.tanggal) + "T00:00:00"));
          if (!agendaByDate[iso]) agendaByDate[iso] = [];
          agendaByDate[iso].push(a);
        });
        render();
      });
    }

    function render() {
      var dnames = dayNames();
      var first = new Date(view.y, view.mo, 1);
      var lead = (first.getDay() + 6) % 7;
      var daysInMonth = new Date(view.y, view.mo + 1, 0).getDate();
      var todayIso = toISO(now);
      var title = monthNames()[view.mo] + " " + view.y;
      if (titleEl) titleEl.textContent = title;

      var html = '<div class="kalender__row kalender__head">';
      for (var w = 0; w < 7; w++) html += '<span class="kalender__wday">' + dnames[w] + "</span>";
      html += "</div>";
      html += '<div class="kalender__grid">';
      for (var b = 0; b < lead; b++) html += '<span class="kalender__day is-empty"></span>';
      for (var d = 1; d <= daysInMonth; d++) {
        var iso = view.y + "-" + String(view.mo + 1).padStart(2, "0") + "-" + String(d).padStart(2, "0");
        var has = (agendaByDate[iso] || []).length > 0;
        var isToday = iso === todayIso;
        var isSel = selected === iso;
        html +=
          '<button type="button" class="kalender__day' +
          (isToday ? " is-today" : "") +
          (isSel ? " is-selected" : "") +
          '" data-iso="' + iso + '"><span class="kalender__num">' + d + "</span>" +
          (has ? '<span class="kalender__dot"></span>' : "") +
          "</button>";
      }
      html += "</div>";
      grid.innerHTML = html;

      Array.prototype.forEach.call(grid.querySelectorAll(".kalender__day[data-iso]"), function (btn) {
        btn.addEventListener("click", function () {
          selected = btn.getAttribute("data-iso");
          render();
          renderList(agendaByDate[selected] || []);
        });
      });
    }

    function renderList(items) {
      if (!listEl) return;
      if (!items.length) {
        listEl.innerHTML = '<div class="empty">' + esc(tk("konten.kosong")) + "</div>";
        return;
      }
      listEl.innerHTML = items
        .map(function (a) {
          return (
            '<div class="agenda-item">' +
            '<div class="agenda-item__date"><b>' + esc(String(parseDate(a.tanggal) ? parseDate(a.tanggal).d : a.tanggal)) + "</b><span>" + esc(fmtBulanPendek(a.tanggal)) + "</span></div>" +
            "<div>" +
            '<div class="agenda-item__title">' + esc(a.judul) + "</div>" +
            '<div class="agenda-item__meta">' + esc(a.jam) + " &middot; " + esc(a.tempat) + "</div>" +
            (a.deskripsi ? '<p style="font-size:13px;color:#5d6b7a;margin-top:4px">' + esc(a.deskripsi) + "</p>" : "") +
            "</div>" +
            "</div>"
          );
        })
        .join("");
    }

    if (prevBtn) prevBtn.addEventListener("click", function () { view.mo--; if (view.mo < 0) { view.mo = 11; view.y--; } selected = null; loadMonth(); });
    if (nextBtn) nextBtn.addEventListener("click", function () { view.mo++; if (view.mo > 11) { view.mo = 0; view.y++; } selected = null; loadMonth(); });

    loadMonth().then(function () {
      var todayIso = toISO(now);
      if (agendaByDate[todayIso]) {
        selected = todayIso;
        render();
        renderList(agendaByDate[todayIso]);
      }
    });
  }

  /* ---------- Peta Interaktif Kabupaten Mempawah ---------- */
  var PETA_KEC = [
    { id: "sungai-pinyuh", nama: "Sungai Pinyuh", pop: 41500, luas: 150, genderP: 50.7, genderW: 49.3, produktif: 70.5, tumbuh: 0.9, d: "M62,16 C140,12 230,12 296,18 C298,80 296,150 298,210 C240,204 140,206 64,190 Z", lx: 180, ly: 102 },
    { id: "toho", nama: "Toho", pop: 16900, luas: 210, genderP: 51.0, genderW: 49.0, produktif: 65.8, tumbuh: 0.5, d: "M296,18 C360,12 460,12 524,18 C526,80 524,150 526,210 C460,204 360,206 300,210 C298,150 298,80 296,18 Z", lx: 410, ly: 102 },
    { id: "sadaniang", nama: "Sadaniang", pop: 13800, luas: 230, genderP: 51.2, genderW: 48.8, produktif: 64.5, tumbuh: 0.4, d: "M524,18 C600,12 690,12 742,14 C744,80 744,150 742,210 C660,204 560,206 528,210 C526,150 524,80 524,18 Z", lx: 633, ly: 102 },
    { id: "mempawah-hilir", nama: "Mempawah Hilir", pop: 62000, luas: 165, genderP: 50.6, genderW: 49.4, produktif: 71.1, tumbuh: 1.1, d: "M64,196 C140,202 240,200 300,210 C298,270 302,330 300,362 C240,356 140,358 64,364 Z", lx: 180, ly: 280 },
    { id: "mempawah-timur", nama: "Mempawah Timur", pop: 43200, luas: 128, genderP: 50.1, genderW: 49.9, produktif: 69.8, tumbuh: 1.0, d: "M300,210 C360,204 460,206 528,210 C526,270 530,330 528,362 C460,356 360,358 300,362 C302,330 298,270 300,210 Z", lx: 410, ly: 280 },
    { id: "anjongan", nama: "Anjongan", pop: 28500, luas: 98, genderP: 50.3, genderW: 49.7, produktif: 70.2, tumbuh: 0.9, d: "M528,210 C600,204 660,206 742,210 C744,270 744,330 742,362 C660,356 560,358 528,362 C530,330 526,270 528,210 Z", lx: 635, ly: 280 },
    { id: "siantan", nama: "Siantan", pop: 36800, luas: 132, genderP: 50.4, genderW: 49.6, produktif: 70.3, tumbuh: 0.8, d: "M64,370 C140,376 240,374 300,368 C298,430 302,490 300,548 C240,542 140,544 64,548 Z", lx: 180, ly: 458 },
    { id: "segedong", nama: "Segedong", pop: 24100, luas: 118, genderP: 49.9, genderW: 50.1, produktif: 68.0, tumbuh: 0.7, d: "M300,368 C360,362 460,364 528,368 C526,430 530,490 528,548 C460,542 360,544 300,548 C302,490 298,430 300,368 Z", lx: 410, ly: 458 },
    { id: "sungai-kunyit", nama: "Sungai Kunyit", pop: 31600, luas: 140, genderP: 50.0, genderW: 50.0, produktif: 69.1, tumbuh: 0.8, d: "M528,368 C600,362 660,364 742,368 C744,430 744,490 742,548 C660,542 560,544 528,548 C530,490 526,430 528,368 Z", lx: 635, ly: 458 }
  ];

  function petaKat(kepadatan) {
    if (kepadatan > 300) return "tinggi";
    if (kepadatan >= 150) return "sedang";
    return "rendah";
  }
  function petaColor(kat) {
    return { tinggi: "#c0392b", sedang: "#efae2e", rendah: "#27ae60" }[kat] || "#2a7fb5";
  }
  var PETA_ICONS = {
    pop: '<svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>',
    luas: '<svg viewBox="0 0 24 24"><path d="M19 3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 16h-2v-2h2v2zm0-4h-2v-2h2v2zm0-4h-2V9h2v2zm4 8h-2v-2h2v2zm0-4h-2v-2h2v2zm0-4h-2V9h2v2zm-8 4H6v-2h2v2zm0-4H6V9h2v2zm0-4H6V5h2v2zm8 0h-2V5h2v2z"/></svg>',
    kec: '<svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5S10.62 6.5 12 6.5s2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>',
    desa: '<svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>',
    kepadatan: '<svg viewBox="0 0 24 24"><path d="M3 3v18h18V3H3zm16 16H5V5h14v14zM7 9h10V7H7v2zm0 4h10v-2H7v2zm0 4h7v-2H7v2z"/></svg>',
    gender: '<svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>',
    produktif: '<svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4 11h-4a1 1 0 0 1-1-1V6h2v5h3v2z"/></svg>',
    tumbuh: '<svg viewBox="0 0 24 24"><path d="M16 6l2.29 2.29-4.88 4.88-4-4L2 16.59 3.41 18l6-6 4 4 6.3-6.29L22 12V6z"/></svg>'
  };

  function renderPetaMap(statsEl, mapEl, panelEl) {
    if (!mapEl) return;
    var selectedId = "mempawah-hilir";
    var maxKep = 0;
    for (var mi = 0; mi < PETA_KEC.length; mi++) {
      var mk = Math.round(PETA_KEC[mi].pop / PETA_KEC[mi].luas);
      if (mk > maxKep) maxKep = mk;
    }

    function statcard(iconCls, label, value, sub) {
      var iconKey = iconCls.replace("peta-statcard__icon--", "");
      var iconMap = { navy: "pop", blue: "luas", yellow: "kec", green: "desa" };
      var icon = PETA_ICONS[iconMap[iconKey] || iconKey] || "";
      return (
        '<div class="peta-statcard">' +
        '<div class="peta-statcard__icon ' + iconCls + '">' + icon + "</div>" +
        '<div><div class="peta-statcard__label">' + label + '</div><div class="peta-statcard__value">' + value + "</div>" +
        (sub ? '<div class="peta-statcard__sub">' + sub + "</div>" : "") +
        "</div></div>"
      );
    }

    function statsFor() {
      var totalPop = 0, totalLuas = 0;
      for (var i = 0; i < PETA_KEC.length; i++) {
        totalPop += PETA_KEC[i].pop;
        totalLuas += PETA_KEC[i].luas;
      }
      return (
        statcard("peta-statcard__icon--navy", tk("peta.stat.pop"), totalPop.toLocaleString("id-ID") + " <small style='font-size:12px;font-weight:600;color:#5d6b7a'>" + tk("peta.stat.jiwa") + "</small>", tk("peta.stat.pop.sub")) +
        statcard("peta-statcard__icon--blue", tk("peta.stat.luas"), totalLuas.toLocaleString("id-ID"), "km²") +
        statcard("peta-statcard__icon--yellow", tk("peta.stat.kecamatan"), "9", tk("peta.stat.kecamatan.sub")) +
        statcard("peta-statcard__icon--green", tk("peta.stat.desa"), "60", tk("peta.stat.desa.sub"))
      );
    }

    function panelFor() {
      var k = null;
      for (var i = 0; i < PETA_KEC.length; i++) if (PETA_KEC[i].id === selectedId) k = PETA_KEC[i];
      if (!k) return "";
      var kep = Math.round(k.pop / k.luas);
      var kat = petaKat(kep);
      var kepBar = Math.min(100, Math.round((kep / maxKep) * 100));
      var produktifBar = Math.min(100, Math.round(k.produktif));
      var tumbuhBar = Math.min(100, Math.round((k.tumbuh / 1.1) * 100));
      return (
        '<div class="peta__panel-head">' +
        "<div>" +
        '<div class="peta__panel-kec">' + esc(tk("peta.kec")) + "</div>" +
        '<div class="peta__panel-name">' + esc(k.nama) + "</div>" +
        "</div>" +
        '<span class="peta__badge peta__badge--' + kat + '">' + esc(tk("peta.kat." + kat)) + "</span>" +
        "</div>" +
        '<div class="peta__cards">' +
        '<div class="peta__stat">' +
        '<div class="peta__stat-label">' + PETA_ICONS.kepadatan + esc(tk("peta.stat.kepadatan")) + "</div>" +
        '<div class="peta__stat-value">' + kep.toLocaleString("id-ID") + "</div>" +
        '<div class="peta__stat-sub">' + esc(tk("peta.stat.kepadatan.sub")) + "</div>" +
        '<div class="peta__bar"><div class="peta__bar-fill" style="width:' + kepBar + '%"></div></div>' +
        "</div>" +
        '<div class="peta__stat">' +
        '<div class="peta__stat-label">' + PETA_ICONS.produktif + esc(tk("peta.stat.produktif")) + "</div>" +
        '<div class="peta__stat-value">' + fmtAngka(k.produktif) + "%</div>" +
        '<div class="peta__stat-sub">' + esc(tk("peta.stat.produktif.sub")) + "</div>" +
        '<div class="peta__bar"><div class="peta__bar-fill" style="width:' + produktifBar + '%"></div></div>' +
        "</div>" +
        '<div class="peta__stat">' +
        '<div class="peta__stat-label">' + PETA_ICONS.tumbuh + esc(tk("peta.stat.tumbuh")) + "</div>" +
        '<div class="peta__stat-value">+' + fmtAngka(k.tumbuh) + "%</div>" +
        '<div class="peta__stat-sub">' + esc(tk("peta.stat.tumbuh.sub")) + "</div>" +
        '<div class="peta__bar"><div class="peta__bar-fill" style="width:' + tumbuhBar + '%"></div></div>' +
        "</div>" +
        '<div class="peta__gender">' +
        '<div class="peta__gender-col"><div class="peta__gender-head"><span>' + esc(tk("peta.gender.m")) + '</span><span>' + fmtAngka(k.genderP) + "%</span></div>" +
        '<div class="peta__bar"><div class="peta__bar-fill peta__bar-fill--m" style="width:' + k.genderP + '%"></div></div></div>' +
        '<div class="peta__gender-col"><div class="peta__gender-head"><span>' + esc(tk("peta.gender.w")) + '</span><span>' + fmtAngka(k.genderW) + "%</span></div>" +
        '<div class="peta__bar"><div class="peta__bar-fill peta__bar-fill--f" style="width:' + k.genderW + '%"></div></div></div>' +
        "</div>" +
        "</div>"
      );
    }

    function fmtAngka(n) {
      return String(n).replace(".", ",");
    }

    if (statsEl) statsEl.innerHTML = statsFor();
    if (panelEl) panelEl.innerHTML = panelFor();

    if (typeof L === "undefined") {
      mapEl.innerHTML = "<p class='peta__err'>Peta tidak dapat dimuat.</p>";
      return;
    }

    var map = null;
    var layer = null;

    function findKec(nama) {
      for (var i = 0; i < PETA_KEC.length; i++) {
        if (String(PETA_KEC[i].nama).toLowerCase() === String(nama).toLowerCase()) return PETA_KEC[i];
      }
      return null;
    }

    function styleFor(k) {
      var kep = Math.round(k.pop / k.luas);
      var kat = petaKat(kep);
      var active = k.id === selectedId;
      return {
        className: "peta__region",
        fillColor: petaColor(kat),
        fillOpacity: active ? 0.8 : 0.42,
        color: active ? "#f2c14e" : "#ffffff",
        weight: active ? 3 : 1.6
      };
    }

    function updatePanel(nama) {
      var k = findKec(nama);
      if (!k) return;
      selectedId = k.id;
      if (panelEl) panelEl.innerHTML = panelFor();
      if (layer) {
        layer.setStyle(function (f) {
          var kk = findKec(f.properties.nama);
          return kk ? styleFor(kk) : {};
        });
        layer.eachLayer(function (ll) {
          var el = ll.getElement();
          if (el) {
            var kk = findKec(ll.feature.properties.nama);
            el.classList.toggle("is-active", !!(kk && kk.id === selectedId));
          }
        });
      }
    }

    var legendEl = document.createElement("div");
    legendEl.className = "peta__legend";
    legendEl.innerHTML =
      '<div class="peta__legend-title">' + esc(tk("peta.legend.title")) + "</div>" +
      '<span class="peta__legend-item"><i style="background:#c0392b"></i>' + esc(tk("peta.kat.tinggi")) + "</span>" +
      '<span class="peta__legend-item"><i style="background:#efae2e"></i>' + esc(tk("peta.kat.sedang")) + "</span>" +
      '<span class="peta__legend-item"><i style="background:#27ae60"></i>' + esc(tk("peta.kat.rendah")) + "</span>";

    fetch("js/mempawah_kec.geojson")
      .then(function (r) { return r.json(); })
      .then(function (gj) {
        map = L.map(mapEl, {
          scrollWheelZoom: false,
          zoomControl: true
        });
        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
          maxZoom: 18,
          attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);

        layer = L.geoJSON(gj, {
          style: function (f) {
            var k = findKec(f.properties.nama);
            return k ? styleFor(k) : { className: "peta__region", fillColor: "#9aa7b2", fillOpacity: 0.4, color: "#ffffff", weight: 1.6 };
          },
          onEachFeature: function (f, lyr) {
            lyr.bindTooltip(String(f.properties.nama), {
              className: "peta__region-tip",
              direction: "top",
              offset: [0, -4]
            });
            lyr.on("click", function () {
              updatePanel(f.properties.nama);
              map.fitBounds(lyr.getBounds(), { padding: [18, 18] });
            });
          }
        }).addTo(map);

        map.fitBounds(layer.getBounds(), { padding: [6, 6] });
        layer.eachLayer(function (ll) {
          var el = ll.getElement();
          if (el) {
            var kk = findKec(ll.feature.properties.nama);
            el.classList.toggle("is-active", !!(kk && kk.id === selectedId));
          }
        });
        mapEl.appendChild(legendEl);
      })
      .catch(function () {
        mapEl.innerHTML = "<p class='peta__err'>Peta tidak dapat dimuat.</p>";
      });
  }

  /* ---------- Init per halaman ---------- */
  var beritaGrid = document.getElementById("beritaGrid");
  if (beritaGrid) renderBeritaGrid(beritaGrid);

  var quickGrid = document.getElementById("quickGrid");
  if (quickGrid) renderQuickGrid(quickGrid);

  var agendaList = document.getElementById("agendaList");
  if (agendaList) renderAgendaList(agendaList);

  var calStrip = document.getElementById("calStrip");
  if (calStrip) renderCalStrip(calStrip);

  var svcList = document.getElementById("svcList");
  if (svcList) renderSvcList(svcList);

  renderPetaMap(document.getElementById("petaStats"), document.getElementById("petaMap"), document.getElementById("petaPanel"));

  if (document.getElementById("artContent")) renderDetail();

  if (document.getElementById("kalender")) initKalender();
})();