(function () {
  var akar = document.documentElement;

  function baca(kunci) {
    try {
      return localStorage.getItem(kunci);
    } catch (e) {
      return null;
    }
  }
  function simpan(kunci, nilai) {
    try {
      localStorage.setItem(kunci, nilai);
    } catch (e) {
    }
  }
  function pakaiTema(tema) {
    if (tema === "terang" || tema === "gelap") akar.setAttribute("data-tema", tema);
    else akar.removeAttribute("data-tema");
  }

  pakaiTema(baca("tema"));
  var menu = baca("dx-mini");
  if (menu === "1" || (menu === null && window.innerWidth < 800)) document.body.classList.add("dx-mini");

  document.addEventListener("DOMContentLoaded", function () {
    var toggle = document.getElementById("dxToggle");
    if (toggle) {
      toggle.addEventListener("click", function () {
        var mini = document.body.classList.toggle("dx-mini");
        simpan("dx-mini", mini ? "1" : "0");
      });
    }

    var akun = document.getElementById("dxAkun");
    if (akun) {
      document.addEventListener("click", function (ev) {
        if (!akun.contains(ev.target)) akun.removeAttribute("open");
      });
      document.addEventListener("keydown", function (ev) {
        if (ev.key === "Escape") akun.removeAttribute("open");
      });
    }

    var tombolTema = document.querySelectorAll(".dx-tema button");
    function tandaiTema() {
      var sekarang = akar.getAttribute("data-tema") || "perangkat";
      tombolTema.forEach(function (b) {
        b.setAttribute("aria-pressed", b.dataset.tema === sekarang ? "true" : "false");
      });
    }
    tombolTema.forEach(function (b) {
      b.addEventListener("click", function () {
        simpan("tema", b.dataset.tema);
        pakaiTema(b.dataset.tema);
        tandaiTema();
      });
    });
    tandaiTema();
  });
})();
