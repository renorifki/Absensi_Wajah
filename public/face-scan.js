(function () {
  "use strict";

  var MODEL_URL = "https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.12/model/";
  var POSES = [
    {
      nama: "Depan",
      cocok: function (yaw, pitch) {
        return Math.abs(yaw) < 0.09 && Math.abs(pitch) < 0.16;
      },
    },
    {
      nama: "Kiri",
      cocok: function (yaw) {
        return yaw > 0.14;
      },
    },
    {
      nama: "Kanan",
      cocok: function (yaw) {
        return yaw < -0.14;
      },
    },
    {
      nama: "Atas",
      cocok: function (yaw, pitch) {
        return Math.abs(yaw) < 0.22 && pitch < -0.12;
      },
    },
    {
      nama: "Bawah",
      cocok: function (yaw, pitch) {
        return Math.abs(yaw) < 0.22 && pitch > 0.12;
      },
    },
  ];

  window.FaceScan = function (opsi) {
    opsi = opsi || {};
    var video = document.getElementById("videoFeed");
    var instruksi = document.getElementById("instruksi");
    var kosong = document.getElementById("camKosong");
    var bingkai = document.getElementById("bingkai");
    var tombol = document.getElementById("tombolManual");
    var cincin = document.getElementById("cincin");
    var langkah = document.querySelectorAll("#langkah li");
    var stream = null;
    var timer = null;
    var descriptors = [];
    var poseAktif = 0;
    var stabil = 0;
    var sibuk = false;
    var berhenti = false;
    var modelSiap = false;
    var radius = 94;
    var keliling = 2 * Math.PI * radius;

    if (cincin) {
      cincin.style.strokeDasharray = String(keliling);
      cincin.style.strokeDashoffset = String(keliling);
    }

    function status(teks, nada) {
      if (!instruksi) return;
      instruksi.textContent = teks;
      if (nada) instruksi.dataset.nada = nada;
      else delete instruksi.dataset.nada;
    }

    function kemajuan() {
      var nilai = Math.min(1, descriptors.length / POSES.length);
      if (cincin) cincin.style.strokeDashoffset = String(keliling * (1 - nilai));
      for (var i = 0; i < langkah.length; i++) {
        langkah[i].classList.toggle("done", i < descriptors.length);
        langkah[i].classList.toggle("aktif", i === poseAktif && descriptors.length < POSES.length);
      }
    }

    function hentikan() {
      berhenti = true;
      if (timer) window.clearTimeout(timer);
      if (stream)
        stream.getTracks().forEach(function (track) {
          track.stop();
        });
      if (video) video.srcObject = null;
      if (tombol) tombol.hidden = true;
    }

    function ulangi(pesan, nada) {
      descriptors = [];
      poseAktif = 0;
      stabil = 0;
      kemajuan();
      if (!berhenti) status(pesan, nada);
      sibuk = false;
    }

    function ambilPose(descriptor) {
      if (sibuk || berhenti || poseAktif >= POSES.length) return;
      sibuk = true;
      descriptors.push(
        Array.from(descriptor).map(function (v) {
          return Number(v.toFixed(6));
        }),
      );
      poseAktif++;
      stabil = 0;
      kemajuan();
      if (poseAktif === POSES.length) {
        status("Pemindaian selesai. Menyimpan data wajah...", "ok");
        if (tombol) tombol.hidden = true;
        Promise.resolve(opsi.onSelesai ? opsi.onSelesai(descriptors.slice()) : null)
          .then(function (hasil) {
            if (hasil && hasil.teks) status(hasil.teks, hasil.nada);
            var jeda = hasil && hasil.jeda ? hasil.jeda : 0;
            window.setTimeout(function () {
              if (berhenti) {
                sibuk = false;
                return;
              }
              if (hasil && hasil.nada === "err") ulangi("Pemindaian gagal disimpan. Ikuti pose dari awal untuk mencoba lagi.", "err");
              else ulangi("Pemindaian diulang. Ikuti pose dari awal.", "");
            }, jeda);
          })
          .catch(function () {
            status("Gagal mengirim data wajah. Periksa koneksi lalu coba lagi.", "err");
            window.setTimeout(function () {
              ulangi("Ikuti pose dari awal untuk mencoba lagi.", "");
            }, 3000);
          });
        return;
      }
      status("Pose " + POSES[poseAktif - 1].nama + " tersimpan. Berikutnya: " + POSES[poseAktif].nama + ".", "ok");
      window.setTimeout(function () {
        sibuk = false;
      }, 650);
    }

    function ukurPose(landmark) {
      var p = landmark.positions;
      var mataKiri = (p[36].x + p[39].x) / 2;
      var mataKanan = (p[42].x + p[45].x) / 2;
      var tengahMata = (mataKiri + mataKanan) / 2;
      var lebarMata = Math.max(1, Math.abs(mataKanan - mataKiri));
      var tengahHidung = (p[27].x + p[30].x + p[33].x) / 3;
      var garisMata = (p[36].y + p[39].y + p[42].y + p[45].y) / 4;
      var bawahHidung = p[33].y;
      var tinggiWajah = Math.max(1, p[8].y - (p[19].y + p[24].y) / 2);
      return {
        yaw: (tengahHidung - tengahMata) / lebarMata,
        pitch: (bawahHidung - garisMata) / tinggiWajah - 0.35,
      };
    }

    async function pindai() {
      if (berhenti || sibuk || !modelSiap || !video || video.readyState < 2) {
        jadwalkan();
        return;
      }
      try {
        var hasil = await faceapi
          .detectAllFaces(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.55 }))
          .withFaceLandmarks()
          .withFaceDescriptors();
        if (hasil.length !== 1) {
          stabil = 0;
          status(hasil.length > 1 ? "Lebih dari satu wajah terdeteksi. Pastikan hanya Anda di depan kamera." : "Posisikan wajah di dalam bingkai kamera.", hasil.length > 1 ? "err" : "");
          jadwalkan();
          return;
        }
        var pose = ukurPose(hasil[0].landmarks);
        if (POSES[poseAktif].cocok(pose.yaw, pose.pitch)) {
          stabil++;
          status("Pertahankan pose " + POSES[poseAktif].nama + "... " + Math.min(stabil, 3) + "/3");
          if (stabil >= 3) ambilPose(hasil[0].descriptor);
        } else {
          stabil = 0;
          var nama = POSES[poseAktif].nama;
          var petunjuk = {
            Depan: "Lihat lurus ke kamera.",
            Kiri: "Putar wajah sedikit ke kiri.",
            Kanan: "Putar wajah sedikit ke kanan.",
            Atas: "Arahkan dagu sedikit ke atas.",
            Bawah: "Arahkan dagu sedikit ke bawah.",
          };
          status("Pose " + nama + ". " + petunjuk[nama]);
        }
      } catch (err) {
        console.error("Pemindaian wajah gagal", err);
        status("Pemindaian terganggu. Tahan posisi dan coba lagi.", "err");
      }
      jadwalkan();
    }

    function jadwalkan() {
      if (!berhenti) timer = window.setTimeout(pindai, 250);
    }

    async function mulai() {
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        status("Browser ini tidak dapat mengakses kamera. Gunakan localhost atau HTTPS.", "err");
        return;
      }
      if (typeof faceapi === "undefined") {
        status("Library wajah tidak termuat. Periksa koneksi internet lalu muat ulang halaman.", "err");
        return;
      }
      try {
        status("Memuat model pengenalan wajah...");
        await Promise.all([faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL), faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL), faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)]);
        modelSiap = true;
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" }, audio: false });
        video.srcObject = stream;
        await video.play();
        if (kosong) kosong.hidden = true;
        if (bingkai) bingkai.classList.add("siap");
        status("Lihat lurus ke kamera untuk memulai pemindaian.");
        if (tombol) tombol.hidden = true;
        jadwalkan();
      } catch (err) {
        console.error("Kamera atau model wajah gagal disiapkan", err);
        status("Kamera/model gagal disiapkan. Izinkan akses kamera, lalu muat ulang halaman.", "err");
        if (kosong) kosong.hidden = false;
        if (tombol) tombol.hidden = true;
      }
    }

    if (tombol)
      tombol.addEventListener("click", function () {
        if (!video || video.readyState < 2 || !modelSiap) return;
        status("Memeriksa pose wajah...");
        faceapi
          .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.55 }))
          .withFaceLandmarks()
          .withFaceDescriptor()
          .then(function (hasil) {
            if (!hasil) {
              status("Wajah tidak terlihat jelas. Posisikan wajah lalu coba lagi.", "err");
              return;
            }
            var pose = ukurPose(hasil.landmarks);
            if (POSES[poseAktif].cocok(pose.yaw, pose.pitch)) ambilPose(hasil.descriptor);
            else status("Pose belum sesuai. Ikuti petunjuk di atas.", "err");
          })
          .catch(function () {
            status("Gagal membaca pose. Coba lagi.", "err");
          });
      });

    kemajuan();
    mulai();
    return { hentikan: hentikan };
  };
})();
