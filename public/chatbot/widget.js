/* Widget Asisten Virtual (mengambang di semua halaman portal pekebun).
 * Memakai sesi login + CSRF; TIDAK ada token Sanctum di browser. Semua teks lewat textContent (aman dari XSS).
 * Dipasang oleh portal-layout:
 *   <script src="/chatbot/widget.js" data-asisten data-endpoint="..." data-csrf="..." defer></script>
 * Kartu "Asisten Virtual" di portal (href="#asisten") membuka widget ini. */
(function () {
  var cfg = document.querySelector("script[data-asisten]");
  if (!cfg || document.getElementById("cbw-root")) return;
  var endpoint = cfg.dataset.endpoint, csrf = cfg.dataset.csrf;
  var CONTOH = ["Berapa stok bibit siap tanam?", "Jadwal pemupukan minggu ini", "Berapa biaya operasional bulan ini?",
                "Bagaimana pertumbuhan pohon saya?", "Berapa harga durian musang king?", "Bagaimana cara memilih bibit yang bagus?"];

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; }

  var root = el("div"); root.id = "cbw-root";
  var fab = el("button", "cbw-fab", "Asisten Virtual"); fab.type = "button"; fab.setAttribute("aria-expanded", "false");
  var box = el("div", "cbw-box cbw-hidden"); box.setAttribute("role", "dialog"); box.setAttribute("aria-label", "Asisten Virtual");
  var head = el("div", "cbw-head"), title = el("span", "", "Asisten Virtual"), close = el("button", "cbw-close", "×");
  close.type = "button"; close.setAttribute("aria-label", "Tutup");
  head.appendChild(title); head.appendChild(close);
  var log = el("div", "cbw-log"); log.setAttribute("aria-live", "polite");
  var chips = el("div", "cbw-chips");
  CONTOH.forEach(function (q) { var c = el("button", "cbw-chip", q); c.type = "button"; c.dataset.q = q; chips.appendChild(c); });
  var form = el("form", "cbw-form"), input = el("input", "cbw-input"), send = el("button", "cbw-send", "Kirim");
  input.type = "text"; input.maxLength = 300; input.placeholder = "Tulis pertanyaan..."; input.autocomplete = "off"; input.required = true;
  send.type = "submit";
  form.appendChild(input); form.appendChild(send);
  box.appendChild(head); box.appendChild(log); box.appendChild(chips); box.appendChild(form);
  root.appendChild(box); root.appendChild(fab); document.body.appendChild(root);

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
      return r.json().then(function (j) { wait.textContent = j.jawaban || "Maaf, terjadi kesalahan."; });
    }).catch(function () { wait.textContent = "Tidak dapat menghubungi server. Periksa koneksi Anda."; })
      .then(function () { send.disabled = false; log.scrollTop = log.scrollHeight; input.focus(); });
  }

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
