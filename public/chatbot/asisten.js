/* Halaman Asisten Virtual. Semua teks disisipkan lewat textContent (aman dari XSS).
 * Tidak ada token di sisi browser: permintaan memakai sesi login + CSRF. */
(function () {
  var box = document.getElementById("asisten");
  if (!box) return;
  var log = document.getElementById("asisten-log"),
      form = document.getElementById("asisten-form"),
      input = document.getElementById("asisten-input"),
      kirim = document.getElementById("asisten-kirim"),
      contoh = document.getElementById("asisten-contoh");

  function tambah(siapa, teks) {
    var m = document.createElement("div");
    m.className = "asisten-msg asisten-" + siapa;
    m.textContent = teks;
    log.appendChild(m);
    log.scrollTop = log.scrollHeight;
    return m;
  }

  function tanya(q) {
    q = (q || "").trim();
    if (!q) return;
    tambah("user", q);
    input.value = "";
    kirim.disabled = true;
    var tunggu = tambah("bot", "Sedang mencari jawaban...");
    fetch(box.dataset.endpoint, {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json",
        "X-CSRF-TOKEN": box.dataset.csrf,
        "X-Requested-With": "XMLHttpRequest"
      },
      body: JSON.stringify({ pesan: q })
    })
      .then(function (r) {
        if (r.status === 419) { tunggu.textContent = "Sesi halaman berakhir. Muat ulang halaman ini."; return null; }
        if (r.status === 401) { tunggu.textContent = "Anda belum login. Silakan login ulang."; return null; }
        if (r.status === 422) { tunggu.textContent = "Pertanyaan tidak valid (maks. 300 karakter)."; return null; }
        return r.json().then(function (j) { tunggu.textContent = j.jawaban || "Maaf, terjadi kesalahan."; });
      })
      .catch(function () { tunggu.textContent = "Tidak dapat menghubungi server. Periksa koneksi Anda."; })
      .then(function () { kirim.disabled = false; log.scrollTop = log.scrollHeight; input.focus(); });
  }

  form.addEventListener("submit", function (e) { e.preventDefault(); tanya(input.value); });
  if (contoh) contoh.addEventListener("click", function (e) {
    var b = e.target.closest("[data-q]");
    if (b) tanya(b.dataset.q);
  });
  tambah("bot", "Halo! Silakan pilih contoh pertanyaan di bawah atau ketik pertanyaan Anda.");
})();
