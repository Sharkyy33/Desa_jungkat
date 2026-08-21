/* ============================================================
   FORM ADUAN DESA JONGKAT - validasi & submit
   ============================================================ */
(function () {
  "use strict";

  var form = document.getElementById("aduanForm");
  if (!form) return;

  /* ---------- Terjemahan ---------- */
  function tA(key) {
    var dict = (window.I18N || { id: {}, en: {} });
    var lang = localStorage.getItem("lang") || "id";
    var map = dict[lang] || {};
    return map[key] !== undefined ? map[key] : (dict.id[key] !== undefined ? dict.id[key] : key);
  }
  function alertT(key) { alert(tA(key)); }

  /* ---------- Helper ---------- */
  function setError(input, valid) {
    var group = input.closest(".form-group");
    if (group) {
      group.classList.toggle("has-error", !valid);
      group.classList.toggle("is-invalid", !valid);
    }
    input.classList.toggle("is-invalid", !valid);
    input.setAttribute("aria-invalid", valid ? "false" : "true");
  }

  function clearError(input) {
    var group = input.closest(".form-group");
    if (group) {
      group.classList.remove("has-error", "is-invalid");
    }
    input.classList.remove("is-invalid");
    input.setAttribute("aria-invalid", "false");
  }

  /* ---------- Validator ---------- */
  var validators = {
    nama: function (v) { return v.trim().length >= 3; },
    nik: function (v) { return /^\d{16}$/.test(v.trim()); },
    hp: function (v) {
      var n = v.replace(/[^\d]/g, "");
      return /^(0|62|8)\d{9,13}$/.test(n);
    },
    kategori: function (v) { return v.trim() !== ""; },
    lokasi: function (v) { return v.trim().length >= 5; },
    isi: function (v) { return v.trim().length >= 20; },
    syarat: function (v, checkbox) { return checkbox.checked; }
  };

  var fields = ["nama", "nik", "hp", "kategori", "lokasi", "isi"];

  /* ---------- Live clear on input ---------- */
  fields.forEach(function (id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.addEventListener("input", function () {
      if (el.classList.contains("is-invalid")) {
        var ok = validators[id](el.value, el);
        if (ok) clearError(el);
      }
    });
    el.addEventListener("change", function () {
      if (el.classList.contains("is-invalid")) {
        var ok = validators[id](el.value, el);
        if (ok) clearError(el);
      }
    });
  });

  var syaratEl = document.getElementById("syarat");
  if (syaratEl) {
    syaratEl.addEventListener("change", function () {
      if (this.checked) {
        var group = this.closest(".form-group");
        if (group) group.classList.remove("has-error", "is-invalid");
      }
    });
  }

  /* ---------- File upload ---------- */
  var fileInput = document.getElementById("file");
  var fileDrop = document.getElementById("fileDrop");
  var fileList = document.getElementById("fileList");
  var files = [];

  function renderFiles() {
    if (!fileList) return;
    fileList.innerHTML = "";
    files.forEach(function (f, i) {
      var item = document.createElement("div");
      item.className = "file-item";
      item.innerHTML =
        '<span>File: ' +
        (f.name.length > 30 ? f.name.slice(0, 27) + "..." : f.name) +
        " (" + (f.size / 1024).toFixed(0) + " KB)</span>" +
        '<button type="button" data-i="' + i + '" aria-label="' + tA("aduan.file.remove") + '">&times;</button>';
      item.querySelector("button").addEventListener("click", function () {
        files.splice(i, 1);
        renderFiles();
      });
      fileList.appendChild(item);
    });
  }

  if (fileDrop && fileInput) {
    fileDrop.addEventListener("click", function () { fileInput.click(); });
    fileDrop.addEventListener("dragover", function (e) {
      e.preventDefault();
      fileDrop.classList.add("dragover");
    });
    fileDrop.addEventListener("dragleave", function () {
      fileDrop.classList.remove("dragover");
    });
    fileDrop.addEventListener("drop", function (e) {
      e.preventDefault();
      fileDrop.classList.remove("dragover");
      addFiles(e.dataTransfer.files);
    });
    fileInput.addEventListener("change", function () {
      addFiles(fileInput.files);
      fileInput.value = "";
    });

    function addFiles(list) {
      Array.prototype.forEach.call(list, function (f) {
        var okType = /^(image\/|application\/pdf)/.test(f.type);
        if (!okType) {
          alertT("aduan.file.err.type");
          return;
        }
        if (f.size > 5 * 1024 * 1024) {
          alertT("aduan.file.err.size");
          return;
        }
        if (files.length >= 3) {
          alertT("aduan.file.err.max");
          return;
        }
        files.push(f);
      });
      renderFiles();
    }
  }

  /* ---------- Submit ---------- */
  form.addEventListener("submit", function (e) {
    e.preventDefault();

    var firstError = null;

    fields.forEach(function (id) {
      var el = document.getElementById(id);
      if (!el) return;
      var ok = validators[id](el.value, el);
      setError(el, ok);
      if (!ok && !firstError) firstError = el;
    });

    var syaratOk = syaratEl ? syaratEl.checked : true;
    if (syaratEl) {
      var sg = syaratEl.closest(".form-group");
      if (sg) sg.classList.toggle("has-error", !syaratOk);
      syaratEl.setAttribute("aria-invalid", syaratOk ? "false" : "true");
    }
    if (!syaratOk && !firstError) firstError = syaratEl;

    if (firstError) {
      firstError.focus();
      return;
    }

    /* Kirim ke backend */
    var btn = document.getElementById("submitAduan");
    btn.disabled = true;
    btn.textContent = tA("aduan.sending");

    var fd = new FormData(form);
    files.forEach(function (f) {
      fd.append("files[]", f, f.name);
    });
    fd.set("syarat", syaratEl && syaratEl.checked ? "on" : "off");

    fetch("simpan-aduan.php", { method: "POST", body: fd })
      .then(function (res) { return res.json().catch(function () { return null; }); })
      .then(function (data) {
        if (data && data.ok && data.tracking) {
          var trackNo = document.getElementById("trackNo");
          if (trackNo) trackNo.textContent = data.tracking;

          var modal = document.getElementById("suksesModal");
          if (modal) modal.classList.add("open");

          form.reset();
          files = [];
          renderFiles();
        } else {
          alert(data && data.message ? data.message : tA("aduan.err.server"));
        }
      })
      .catch(function () {
        alert(tA("aduan.err.network"));
      })
      .finally(function () {
        btn.disabled = false;
        btn.textContent = tA("aduan.submit");
      });
  });

  /* ---------- Modal sukses ---------- */
  var modal = document.getElementById("suksesModal");
  function closeModal() { if (modal) modal.classList.remove("open"); }

  var closeBtn = document.getElementById("suksesClose");
  var okBtn = document.getElementById("suksesOk");
  if (closeBtn) closeBtn.addEventListener("click", closeModal);
  if (okBtn) okBtn.addEventListener("click", closeModal);
  if (modal) {
    modal.addEventListener("click", function (e) {
      if (e.target === modal) closeModal();
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") closeModal();
    });
  }
})();
