<div class="cam-wrap">
    <div class="cam-bingkai" id="bingkai">
        <video id="videoFeed" autoplay playsinline muted></video>
        <div class="cam-kosong" id="camKosong">Menyalakan kamera perangkat...</div>
        <div class="cam-kilat" id="kilat"></div>
    </div>
    <svg class="cincin" viewBox="0 0 200 200" aria-hidden="true">
        <circle class="cincin-latar" cx="100" cy="100" r="94"></circle>
        <circle class="cincin-isi" id="cincin" cx="100" cy="100" r="94"></circle>
    </svg>
</div>

<p class="instruksi" id="instruksi" aria-live="polite">Menyiapkan kamera dan model wajah...</p>

<ol class="pose" id="langkah">
    <li>Depan</li><li>Kiri</li><li>Kanan</li><li>Atas</li><li>Bawah</li>
</ol>

<button type="button" class="ghost" id="tombolManual" hidden>Ambil pose ini sekarang</button>
