/* Widget Asisten Virtual (mengambang di semua halaman portal pekebun).
 * Memakai sesi login + CSRF; TIDAK ada token Sanctum di browser. Semua teks lewat textContent (aman dari XSS).
 * Dipasang oleh portal-layout:
 *   <script src="/chatbot/widget.js" data-asisten data-endpoint="..." data-csrf="..." defer></script>
 * Kartu "Asisten Virtual" di portal (href="#asisten") membuka widget ini. */
(function () {
  var cfg = document.querySelector("script[data-asisten]");
  if (!cfg || document.getElementById("cbw-root")) return;
  var endpoint = cfg.dataset.endpoint, csrf = cfg.dataset.csrf, urlRiwayat = cfg.dataset.riwayat, urlBaru = cfg.dataset.baru;
  var CONTOH = ["Berapa stok bibit siap tanam?", "Jadwal pemupukan minggu ini", "Berapa biaya operasional bulan ini?",
                "Bagaimana pertumbuhan pohon saya?", "Berapa harga durian musang king?", "Bagaimana cara memilih bibit yang bagus?"];

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; }

  var root = el("div"); root.id = "cbw-root";
  var fab = el("button", "cbw-fab", "Asisten Virtual"); fab.type = "button"; fab.setAttribute("aria-expanded", "false");
  var box = el("div", "cbw-box cbw-hidden"); box.setAttribute("role", "dialog"); box.setAttribute("aria-label", "Asisten Virtual");
  var head = el("div", "cbw-head"), title = el("span", "", "Asisten Virtual"), acts = el("span", "cbw-acts");
  var close = el("button", "cbw-close", "×"), btnHist = el("button", "cbw-hbtn", "Riwayat"), btnNew = el("button", "cbw-hbtn", "Baru");
  close.type = btnHist.type = btnNew.type = "button"; close.setAttribute("aria-label", "Tutup");
  btnNew.title = "Mulai percakapan baru"; btnHist.title = "Lihat riwayat percakapan";
  if (urlRiwayat) acts.appendChild(btnHist);
  if (urlBaru) acts.appendChild(btnNew);
  acts.appendChild(close);
  head.appendChild(title); head.appendChild(acts);
  var hist = el("div", "cbw-hist cbw-hidden");
  var log = el("div", "cbw-log"); log.setAttribute("aria-live", "polite");
  var chips = el("div", "cbw-chips");
  CONTOH.forEach(function (q) { var c = el("button", "cbw-chip", q); c.type = "button"; c.dataset.q = q; chips.appendChild(c); });
  var form = el("form", "cbw-form"), input = el("input", "cbw-input"), send = el("button", "cbw-send", "Kirim");
  input.type = "text"; input.maxLength = 300; input.placeholder = "Tulis pertanyaan..."; input.autocomplete = "off"; input.required = true;
  send.type = "submit";
  form.appendChild(input); form.appendChild(send);
  box.appendChild(head); box.appendChild(hist); box.appendChild(log); box.appendChild(chips); box.appendChild(form);
  root.appendChild(box); root.appendChild(fab); document.body.appendChild(root);

  var NAMA = {stok_bibit: "Stok bibit", status_pertumbuhan: "Pertumbuhan", jadwal: "Jadwal", operasional: "Operasional",
              harga_produk: "Harga produk", stok_produk: "Stok produk", identifikasi_gejala: "Gejala hama/penyakit",
              panduan_umum_penyakit: "Info penyakit", cara_memilih_bibit: "Memilih bibit", panduan_perawatan: "Perawatan"};
  /* Garis kecil di bawah jawaban: intent terdeteksi + tingkat keyakinan model (SVM). */
  function meta(m, intent, conf) {
    var t = intent ? "Topik: " + (NAMA[intent] || intent) : "Di luar topik kebun durian";
    if (typeof conf === "number") t += " · Keyakinan: " + Math.round(conf * 100) + "%";
    m.appendChild(el("div", "cbw-meta", t));
  }
  function add(who, text) { var m = el("div", "cbw-msg cbw-" + who, text); log.appendChild(m); log.scrollTop = log.scrollHeight; return m; }
  function open() {
    box.classList.remove("cbw-hidden"); fab.setAttribute("aria-expanded", "true");
    if (!log.childNodes.length) add("bot", "Halo! Pilih contoh pertanyaan di bawah atau ketik pertanyaan Anda.");
    input.focus();
  }
  function shut() { box.classList.add("cbw-hidden"); fab.setAttribute("aria-expanded", "false"); }

  function ask(q) {
    q = (q || "").trim(); if (!q) return;
    add("user", q); input.value = ""; send.disabled = true;
    var wait = add("bot", "Sedang mencari jawaban...");
    fetch(endpoint, {
      method: "POST", credentials: "same-origin",
      headers: {"Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": csrf, "X-Requested-With": "XMLHttpRequest"},
      body: JSON.stringify({pesan: q})
    }).then(function (r) {
      if (r.status === 419) { wait.textContent = "Sesi halaman berakhir. Muat ulang halaman ini."; return; }
      if (r.status === 401) { wait.textContent = "Anda belum login. Silakan login ulang."; return; }
      if (r.status === 422) { wait.textContent = "Pertanyaan tidak valid (maks. 300 karakter)."; return; }
      return r.json().then(function (j) {
        wait.textContent = j.jawaban || "Maaf, terjadi kesalahan.";
        if (r.ok && typeof j.confidence === "number") meta(wait, j.intent, j.confidence);
      });
    }).catch(function () { wait.textContent = "Tidak dapat menghubungi server. Periksa koneksi Anda."; })
      .then(function () { send.disabled = false; log.scrollTop = log.scrollHeight; input.focus(); });
  }

  function jsonGet(url) {
    return fetch(url, {credentials: "same-origin", headers: {"Accept": "application/json", "X-Requested-With": "XMLHttpRequest"}})
      .then(function (r) { return r.json().then(function (j) { return {status: r.status, body: j}; }); });
  }
  function showChat(on) {
    [log, chips, form].forEach(function (n) { n.classList.toggle("cbw-hidden", !on); });
    hist.classList.toggle("cbw-hidden", on);
    btnHist.textContent = on ? "Riwayat" : "Kembali";
  }
  function histNote(t) { hist.textContent = ""; hist.appendChild(el("div", "cbw-note", t)); }
  function loadList() {
    histNote("Memuat riwayat...");
    jsonGet(urlRiwayat).then(function (x) {
      var list = (x.body && x.body.percakapan) || [];
      if (x.status !== 200 || !list.length) return histNote(x.status === 200 ? "Belum ada riwayat percakapan." : "Riwayat tidak dapat dimuat.");
      hist.textContent = "";
      list.forEach(function (p) {
        var row = el("div", "cbw-row");
        var b = el("button", "cbw-item"); b.type = "button"; b.dataset.id = p.id;
        b.appendChild(el("strong", "", p.mulai + " · " + p.jumlah + " pesan"));
        b.appendChild(el("span", "", p.cuplikan));
        var d = el("button", "cbw-del", "Hapus"); d.type = "button"; d.dataset.del = p.id; d.title = "Hapus percakapan ini";
        row.appendChild(b); row.appendChild(d);
        hist.appendChild(row);
      });
      var all = el("button", "cbw-delall", "Hapus semua riwayat"); all.type = "button"; all.dataset.delall = "1";
      hist.appendChild(all);
    }).catch(function () { histNote("Riwayat tidak dapat dimuat."); });
  }
  function loadDetail(id) {
    histNote("Memuat percakapan...");
    jsonGet(urlRiwayat.replace(/\/$/, "") + "/" + encodeURIComponent(id)).then(function (x) {
      if (x.status !== 200) return histNote(x.status === 403 ? "Anda tidak berhak mengakses percakapan ini." : "Percakapan tidak dapat dimuat.");
      hist.textContent = "";
      var back = el("button", "cbw-item cbw-back", "← Daftar riwayat"); back.type = "button"; back.dataset.back = "1"; hist.appendChild(back);
      var del1 = el("button", "cbw-delall", "Hapus percakapan ini"); del1.type = "button"; del1.dataset.del = id; del1.dataset.kembali = "1"; hist.appendChild(del1);
      x.body.pesan.forEach(function (m) {
        hist.appendChild(el("div", "cbw-msg cbw-user", m.pertanyaan));
        var a = el("div", "cbw-msg cbw-bot", m.jawaban);
        if (typeof m.confidence === "number") meta(a, m.intent, m.confidence);
        hist.appendChild(a);
      });
    }).catch(function () { histNote("Percakapan tidak dapat dimuat."); });
  }
  btnHist.addEventListener("click", function () {
    if (hist.classList.contains("cbw-hidden")) { showChat(false); loadList(); } else showChat(true);
  });
  function hapus(url, pesanKonfirmasi, sesudah) {
    if (!window.confirm(pesanKonfirmasi)) return;
    fetch(url, {method: "DELETE", credentials: "same-origin",
      headers: {"Accept": "application/json", "X-CSRF-TOKEN": csrf, "X-Requested-With": "XMLHttpRequest"}})
      .then(function (r) { if (!r.ok) throw new Error(r.status); sesudah(); })
      .catch(function () { histNote("Riwayat tidak dapat dihapus. Coba lagi."); });
  }
  hist.addEventListener("click", function (e) {
    if (e.target.closest("[data-back]")) return loadList();
    var d = e.target.closest("[data-del]");
    if (d) return hapus(urlRiwayat.replace(/\/$/, "") + "/" + encodeURIComponent(d.dataset.del),
      "Hapus percakapan ini dari riwayat? Tindakan ini tidak bisa dibatalkan.", loadList);
    if (e.target.closest("[data-delall]")) return hapus(urlRiwayat,
      "Hapus SEMUA riwayat percakapan Anda? Tindakan ini tidak bisa dibatalkan.", loadList);
    var b = e.target.closest("[data-id]"); if (b) loadDetail(b.dataset.id);
  });
  btnNew.addEventListener("click", function () {
    fetch(urlBaru, {method: "POST", credentials: "same-origin",
      headers: {"Accept": "application/json", "X-CSRF-TOKEN": csrf, "X-Requested-With": "XMLHttpRequest"}})
      .then(function () { log.textContent = ""; showChat(true); add("bot", "Percakapan baru dimulai. Silakan bertanya."); input.focus(); })
      .catch(function () { add("bot", "Gagal memulai percakapan baru."); });
  });
  fab.addEventListener("click", function () { box.classList.contains("cbw-hidden") ? open() : shut(); });
  close.addEventListener("click", shut);
  form.addEventListener("submit", function (e) { e.preventDefault(); ask(input.value); });
  chips.addEventListener("click", function (e) { var b = e.target.closest("[data-q]"); if (b) ask(b.dataset.q); });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") shut(); });
  document.addEventListener("click", function (e) {            // kartu di portal: <a href="#asisten">
    var a = e.target.closest('a[href="#asisten"]'); if (a) { e.preventDefault(); open(); }
  });
  if (location.hash === "#asisten") open();
})();
