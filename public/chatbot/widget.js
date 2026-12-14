/* Widget Asisten Virtual AgriSmart (mengambang di semua halaman portal pekebun).
 * Memakai sesi login + CSRF; TIDAK ada token Sanctum di browser. Semua teks lewat textContent (aman dari XSS);
 * satu-satunya markup yang dibuat adalah ikon SVG tetap dari kode ini.
 * Pemasangan (partials/asisten-widget.blade.php):
 *   <script src="/chatbot/widget.js" data-asisten data-endpoint=".." data-riwayat=".." data-baru=".." data-csrf=".." defer></script>
 * Tombol mengambang "Asisten Virtual" membuka widget ini (tanpa kartu portal tersendiri).
 *
 * Percakapan: pesan dikirim dengan percakapan_id bila pengguna melanjutkan percakapan dari riwayat, sehingga
 * pertanyaan baru menyambung ke percakapan yang dipilih (bukan ke percakapan aktif lain). */
(function () {
  var cfg = document.querySelector("script[data-asisten]");
  if (!cfg || document.getElementById("cbw-root")) return;
  var endpoint = cfg.dataset.endpoint, csrf = cfg.dataset.csrf, urlRiwayat = cfg.dataset.riwayat, urlBaru = cfg.dataset.baru;
  var CONTOH = ["Berapa stok bibit siap tanam?", "Jadwal pemupukan minggu ini", "Berapa biaya operasional bulan ini?",
                "Bagaimana pertumbuhan pohon saya?", "Berapa harga durian musang king?", "Bagaimana cara memilih bibit yang bagus?"];
  var KATEGORI = [
    {ikon: "sprout", judul: "Bibit & stok", q: ["Berapa stok bibit siap tanam?", "Bagaimana cara memilih bibit yang bagus?"]},
    {ikon: "bug", judul: "Hama & penyakit", q: ["Daun durian saya menguning, kenapa?", "Bagaimana mencegah penyakit pada durian?"]},
    {ikon: "cal", judul: "Jadwal pemupukan", q: ["Jadwal pemupukan minggu ini", "Jadwal perawatan besok"]},
    {ikon: "drops", judul: "Perawatan tanaman", q: ["Bagaimana cara merawat bibit durian?", "Bagaimana pertumbuhan pohon saya?"]}
  ];
  var NAMA = {stok_bibit: "Stok bibit", status_pertumbuhan: "Pertumbuhan", jadwal: "Jadwal", operasional: "Operasional",
              harga_produk: "Harga produk", stok_produk: "Stok produk", identifikasi_gejala: "Gejala hama/penyakit",
              panduan_umum_penyakit: "Info penyakit", cara_memilih_bibit: "Memilih bibit", panduan_perawatan: "Perawatan"};
  var reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ---------- util DOM ---------- */
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; }
  var SVGNS = "http://www.w3.org/2000/svg";
  var PATH = {
    chat: "M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z",
    x: "M18 6 6 18M6 6l12 12",
    history: "M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5M12 7v5l3 2",
    plus: "M12 5v14M5 12h14",
    send: "M22 2 11 13M22 2l-7 20-4-9-9-4z",
    left: "M19 12H5M12 19l-7-7 7-7",
    right: "M5 12h14M12 5l7 7-7 7",
    chevL: "M15 18l-6-6 6-6",
    chevR: "M9 18l6-6-6-6",
    alert: "M12 8v4M12 16h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z",
    bug: "M8 2l1.9 1.9M14.1 3.9 16 2M9 7.1v-1a3 3 0 1 1 6 0v1M12 20c-3.3 0-6-2.7-6-6v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3c0 3.3-2.7 6-6 6zM12 20v-9M6.5 9C4.6 8.8 3 7.1 3 5M6 13H2M3 21c0-2.1 1.7-3.9 3.8-4M20.9 5c0 2.1-1.6 3.8-3.5 4M22 13h-4M17.2 17c2.1.1 3.8 1.9 3.8 4",
    cal: "M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z",
    drops: "M7 16.3c2.2 0 4-1.8 4-4 0-1.2-.6-2.3-1.7-3.2S7.3 6.8 7 5.3c-.3 1.5-1.1 2.8-2.3 3.8S3 11.1 3 12.3c0 2.2 1.8 4 4 4zM12.6 6.6A11 11 0 0 0 14 3c.5 2.5 2 4.9 4 6.5s3 3.5 3 5.5a7 7 0 0 1-11.9 5",
    trash: "M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6",
    search: "M21 21l-4.3-4.3M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16z",
    sprout: "M7 20h10M10 20c5.5-2.5.8-6.4 3-10M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8zM14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"
  };
  function icon(name, cls) {
    var s = document.createElementNS(SVGNS, "svg"); s.setAttribute("viewBox", "0 0 24 24"); s.setAttribute("aria-hidden", "true");
    s.setAttribute("class", "cbw-svg" + (cls ? " " + cls : ""));
    var p = document.createElementNS(SVGNS, "path"); p.setAttribute("d", PATH[name]); s.appendChild(p); return s;
  }
  function btn(cls, label, ic) {
    var b = el("button", cls); b.type = "button"; b.setAttribute("aria-label", label); b.title = label; if (ic) b.appendChild(icon(ic)); return b;
  }
  function store(k, v) { try { if (v === undefined) return sessionStorage.getItem(k); sessionStorage.setItem(k, v); } catch (e) { return null; } }

  /* ---------- kerangka ---------- */
  var root = el("div"); root.id = "cbw-root";
  var fab = btn("cbw-fab", "Buka Asisten Virtual"); fab.setAttribute("aria-expanded", "false");
  fab.appendChild(icon("chat", "cbw-i-chat")); fab.appendChild(icon("x", "cbw-i-x"));
  var hello = el("div", "cbw-hello"); hello.setAttribute("role", "status");
  hello.appendChild(el("span", "", "Halo! Ada yang bisa saya bantu soal kebun durian Anda?"));
  var helloX = btn("", "Tutup sapaan", "x"); hello.appendChild(helloX);

  var box = el("div", "cbw-box"); box.setAttribute("role", "dialog"); box.setAttribute("aria-label", "Asisten Virtual"); box.setAttribute("aria-hidden", "true");
  var head = el("div", "cbw-head");
  var av = el("div", "cbw-avatar"); av.appendChild(icon("sprout")); av.appendChild(el("i"));
  var titles = el("div", "cbw-titles"); titles.appendChild(el("div", "cbw-title", "Asisten AgriSmart")); titles.appendChild(el("div", "cbw-sub", "Tanya soal kebun durian Anda"));
  var acts = el("div", "cbw-acts");
  var btnHist = btn("cbw-ibtn", "Riwayat percakapan", "history"), btnNew = btn("cbw-ibtn", "Mulai percakapan baru", "plus"), close = btn("cbw-ibtn", "Tutup", "x");
  if (urlRiwayat) acts.appendChild(btnHist);
  if (urlBaru) acts.appendChild(btnNew);
  acts.appendChild(close);
  head.appendChild(av); head.appendChild(titles); head.appendChild(acts);

  var views = el("div", "cbw-views");
  var chat = el("div", "cbw-chat");
  var log = el("div", "cbw-log"); log.setAttribute("aria-live", "polite");
  var chipsWrap = el("div", "cbw-chipwrap"), chips = el("div", "cbw-chips");
  var chipL = btn("cbw-chipnav cbw-cl", "Geser saran ke kiri", "chevL"), chipR = btn("cbw-chipnav cbw-cr", "Geser saran ke kanan", "chevR");
  CONTOH.forEach(function (q) { var c = el("button", "cbw-chip", q); c.type = "button"; c.dataset.q = q; chips.appendChild(c); });
  var form = el("form", "cbw-form"), input = el("input", "cbw-input"), send = btn("cbw-send", "Kirim", "send");
  input.type = "text"; input.maxLength = 300; input.placeholder = "Tulis pertanyaan Anda..."; input.autocomplete = "off"; input.setAttribute("aria-label", "Pertanyaan");
  send.type = "submit"; send.disabled = true;
  form.appendChild(input); form.appendChild(send);
  chipsWrap.appendChild(chipL); chipsWrap.appendChild(chips); chipsWrap.appendChild(chipR);
  chat.appendChild(log); chat.appendChild(chipsWrap); chat.appendChild(form);
  var hist = el("div", "cbw-hist"); hist.setAttribute("aria-hidden", "true");
  views.appendChild(chat); views.appendChild(hist);
  box.appendChild(head); box.appendChild(views);
  root.appendChild(hello); root.appendChild(box); root.appendChild(fab); document.body.appendChild(root);

  /* ---------- status ---------- */
  var currentId = null;        // id percakapan yang sedang berjalan di layar (null = percakapan baru)
  var busy = false, touched = false, restored = false, helloTimer = null;

  /* ---------- pesan ---------- */
  function jam(d) { return (d || new Date()).toLocaleTimeString("id-ID", {hour: "2-digit", minute: "2-digit"}).replace(".", ":"); }
  function scrollEnd(c) { c = c || log; if (reduce) c.scrollTop = c.scrollHeight; else c.scrollTo({top: c.scrollHeight, behavior: "smooth"}); }
  /* Format ringan yang didukung (semua lewat textContent/node teks, jadi aman dari XSS):
       ## Judul        -> subjudul        1. langkah  -> daftar bernomor
       - poin / • poin -> daftar poin     **tebal**   -> huruf tebal di mana saja            */
  function inline(parent, txt) {
    String(txt).split(/\*\*([^*\n]+)\*\*/).forEach(function (bag, k) {
      if (!bag) return;
      parent.appendChild(k % 2 ? el("strong", "", bag) : document.createTextNode(bag));
    });
  }
  function renderBody(box_, text) {
    var lines = String(text || "").split("\n"), n = 0, lastGap = true;
    lines.slice(0, 120).forEach(function (ln) {
      if (!ln.trim()) { if (!lastGap) box_.appendChild(el("div", "cbw-gap")); lastGap = true; return; }
      lastGap = false;
      var h = /^\s*#{2,3}\s+(.*)$/.exec(ln), nm = /^\s*(\d{1,2})[.)]\s+(.*)$/.exec(ln), li = /^\s*[-•]\s+(.*)$/.exec(ln), d;
      if (h) { d = el("div", "cbw-ln cbw-h"); inline(d, h[1]); }
      else if (nm) { d = el("div", "cbw-ln cbw-nm"); d.appendChild(el("b", "", nm[1])); var t = el("span"); inline(t, nm[2]); d.appendChild(t); }
      else if (li) { d = el("div", "cbw-ln cbw-li"); var t2 = el("span"); inline(t2, li[1]); d.appendChild(t2); }
      else { d = el("div", "cbw-ln"); inline(d, ln); }
      d.style.setProperty("--i", Math.min(n++, 14)); box_.appendChild(d);
    });
  }
  function meta(m, intent, conf, waktu) {
    var row = el("div", "cbw-meta");
    row.appendChild(el("span", "cbw-tag" + (intent ? "" : " cbw-off"), intent ? (NAMA[intent] || intent) : "Di luar topik kebun durian"));
    if (typeof conf === "number") {
      var c = el("span", "cbw-conf"), bar = el("b"), fill = el("i"); bar.appendChild(fill); c.appendChild(bar);
      c.appendChild(el("span", "", Math.round(conf * 100) + "%")); c.title = "Tingkat keyakinan model"; row.appendChild(c);
      setTimeout(function () { fill.style.width = Math.round(conf * 100) + "%"; }, 60);
    }
    row.appendChild(el("span", "cbw-time", waktu || jam()));
    m.appendChild(row);
  }
  function addMsg(who, text, waktu) {
    var m = el("div", "cbw-msg cbw-" + who); renderBody(m, text);
    if (who === "user") m.appendChild(el("div", "cbw-time", waktu || jam()));
    log.appendChild(m); scrollEnd(); return m;
  }
  function addSys(t) { log.appendChild(el("div", "cbw-sys", t)); scrollEnd(); }
  function typing() {
    var m = el("div", "cbw-msg cbw-bot"), t = el("div", "cbw-typing"); t.setAttribute("aria-label", "Asisten sedang mengetik");
    t.appendChild(el("i")); t.appendChild(el("i")); t.appendChild(el("i")); m.appendChild(t); log.appendChild(m); scrollEnd(); return m;
  }
  function fill(m, text, intent, conf) { m.textContent = ""; renderBody(m, text); if (typeof conf === "number") meta(m, intent, conf); scrollEnd(); }
  function welcome() {
    log.textContent = "";
    var w = el("div", "cbw-welcome"), big = el("div", "cbw-big"); big.appendChild(icon("sprout")); w.appendChild(big);
    w.appendChild(el("h3", "", "Halo! Saya Asisten AgriSmart"));
    w.appendChild(el("p", "", "Pilih topik di bawah atau ketik pertanyaan Anda sendiri."));
    var grid = el("div", "cbw-cats");
    KATEGORI.forEach(function (k) {
      var c = el("div", "cbw-cat"), h = el("div", "cbw-cat-h"); h.appendChild(icon(k.ikon)); h.appendChild(el("span", "", k.judul)); c.appendChild(h);
      k.q.forEach(function (q) { var b = el("button", "cbw-ex", q); b.type = "button"; b.dataset.q = q; c.appendChild(b); });
      grid.appendChild(c);
    });
    w.appendChild(grid); log.appendChild(w); chat.classList.add("cbw-fresh");
  }
  function clearWelcome() { var w = log.querySelector(".cbw-welcome"); if (w) w.remove(); chat.classList.remove("cbw-fresh"); setTimeout(panah, 30); }
  function updateSend() {
    send.disabled = busy || !input.value.trim();
    form.classList.toggle("cbw-has", !!input.value.trim()); form.classList.toggle("cbw-busy", busy);
    input.placeholder = busy ? "Asisten sedang menjawab..." : "Tulis pertanyaan Anda...";
  }
  /* pesan galat seragam: ikon + teks, dengan tombol "Coba lagi" bila masuk akal diulang */
  function galat(m, text, q) {
    m.textContent = ""; m.classList.add("cbw-err"); m.setAttribute("role", "alert");
    var row = el("div", "cbw-err-row"); row.appendChild(icon("alert", "cbw-err-i")); row.appendChild(el("span", "", text)); m.appendChild(row);
    if (q) { var r = el("button", "cbw-retry", "Coba lagi"); r.type = "button"; r.dataset.ulang = q; m.appendChild(r); }
    scrollEnd();
  }

  /* ---------- buka / tutup ---------- */
  function open() {
    box.classList.add("cbw-open"); box.setAttribute("aria-hidden", "false"); fab.classList.add("cbw-on", "cbw-seen");
    fab.setAttribute("aria-expanded", "true"); fab.setAttribute("aria-label", "Tutup Asisten Virtual"); hideHello(true);
    if (!log.childNodes.length) { welcome(); pulihkan(); }
    setTimeout(function () { input.focus({preventScroll: true}); panah(); }, 250);
  }
  function shut() {
    box.classList.remove("cbw-open"); box.setAttribute("aria-hidden", "true"); fab.classList.remove("cbw-on");
    fab.setAttribute("aria-expanded", "false"); fab.setAttribute("aria-label", "Buka Asisten Virtual");
    setTimeout(function () { fab.focus({preventScroll: true}); }, 80);
  }
  function panah() {
    var max = chips.scrollWidth - chips.clientWidth;
    chipL.classList.toggle("cbw-on", chips.scrollLeft > 4); chipR.classList.toggle("cbw-on", chips.scrollLeft < max - 4);
    chips.classList.toggle("cbw-ml", chips.scrollLeft > 4); chips.classList.toggle("cbw-mr", chips.scrollLeft < max - 4);
  }
  function hideHello(selamanya) { clearTimeout(helloTimer); hello.classList.remove("cbw-show"); if (selamanya) store("cbw-hello", "1"); }

  /* ---------- kirim pertanyaan ---------- */
  function ask(q, ulang) {
    q = (q || "").trim(); if (!q || busy) return;
    touched = true; busy = true; clearWelcome(); input.value = ""; updateSend();
    if (!ulang) addMsg("user", q);
    var wait = typing(), body = {pesan: q};
    if (currentId) body.percakapan_id = currentId;
    fetch(endpoint, {
      method: "POST", credentials: "same-origin",
      headers: {"Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": csrf, "X-Requested-With": "XMLHttpRequest"},
      body: JSON.stringify(body)
    }).then(function (r) {
      if (r.status === 419) { galat(wait, "Sesi halaman berakhir. Muat ulang halaman ini."); return; }
      if (r.status === 401) { galat(wait, "Anda belum login. Silakan login ulang."); return; }
      if (r.status === 422) { galat(wait, "Pertanyaan tidak dapat diproses. Pastikan tidak kosong dan maksimal 300 karakter."); return; }
      if (r.status === 403 && currentId) {          // percakapan yang dilanjutkan sudah dihapus: sambung ke percakapan baru
        currentId = null; wait.remove(); busy = false; addSys("Percakapan sebelumnya sudah tidak tersedia. Memulai percakapan baru."); return ask(q, true);
      }
      return r.json().then(function (j) {
        if (!r.ok) { galat(wait, j.jawaban || "Maaf, terjadi kesalahan.", q); return; }
        fill(wait, j.jawaban || "Maaf, terjadi kesalahan.", j.intent, j.confidence);
        if (j.percakapan_id) currentId = j.percakapan_id;
      });
    }).catch(function () { galat(wait, "Tidak dapat menghubungi server. Periksa koneksi Anda.", q); })
      .then(function () { busy = false; updateSend(); if (box.classList.contains("cbw-open") && !hist.classList.contains("cbw-show")) input.focus({preventScroll: true}); });
  }

  /* ---------- pemulihan percakapan terakhir yang masih berjalan ---------- */
  function jsonGet(url) {
    return fetch(url, {credentials: "same-origin", headers: {"Accept": "application/json", "X-Requested-With": "XMLHttpRequest"}})
      .then(function (r) { return r.json().then(function (j) { return {status: r.status, body: j}; }); });
  }
  function urlDetail(id) { return urlRiwayat.replace(/\/$/, "") + "/" + encodeURIComponent(id); }
  function isiChat(id, pesan, catatan) {
    currentId = id; log.textContent = ""; chat.classList.remove("cbw-fresh"); setTimeout(panah, 30);
    if (catatan) addSys(catatan);
    (pesan || []).forEach(function (m) {
      var u = el("div", "cbw-msg cbw-user"); renderBody(u, m.pertanyaan); u.appendChild(el("div", "cbw-time", m.waktu)); u.style.animation = "none"; log.appendChild(u);
      var b = el("div", "cbw-msg cbw-bot"); renderBody(b, m.jawaban); b.style.animation = "none";
      if (typeof m.confidence === "number") meta(b, m.intent, m.confidence, m.waktu);
      log.appendChild(b);
    });
    log.style.scrollBehavior = "auto"; log.scrollTop = log.scrollHeight; log.style.scrollBehavior = "";
  }
  function pulihkan() {
    if (restored || !urlRiwayat) return; restored = true;
    jsonGet(urlRiwayat).then(function (x) {
      var p = x.status === 200 && x.body && x.body.percakapan && x.body.percakapan[0];
      if (!p || !p.aktif || touched) return;
      return jsonGet(urlDetail(p.id)).then(function (d) {
        if (d.status !== 200 || touched || !d.body.pesan || !d.body.pesan.length) return;
        isiChat(p.id, d.body.pesan, "Melanjutkan percakapan terakhir Anda");
      });
    }).catch(function () {});
  }

  /* ---------- riwayat ---------- */
  var detailId = null;
  function showHist(on) {
    hist.classList.toggle("cbw-show", on); hist.setAttribute("aria-hidden", on ? "false" : "true"); btnHist.classList.toggle("cbw-act", on);
    if (!on) { chat.classList.remove("cbw-back"); void chat.offsetWidth; chat.classList.add("cbw-back"); setTimeout(function () { input.focus({preventScroll: true}); }, 330); }
  }
  function clearHist() { hist.textContent = ""; detailId = null; }
  function hHead(judul, kembali) {
    var h = el("div", "cbw-hhead"), b = btn("cbw-ibtn", kembali ? "Kembali ke daftar riwayat" : "Kembali ke percakapan", "left");
    b.dataset.act = kembali ? "list" : "chat"; h.appendChild(b); h.appendChild(el("div", "cbw-htitle", judul)); return h;
  }
  function note(t, ic) {
    var n = el("div", "cbw-note"); n.appendChild(icon(ic || "history")); n.appendChild(el("div", "", t)); return n;
  }
  function relHari(iso) {
    var d = new Date(iso), n = new Date(), s0 = new Date(n.getFullYear(), n.getMonth(), n.getDate()), dd = Math.round((s0 - new Date(d.getFullYear(), d.getMonth(), d.getDate())) / 864e5);
    return dd <= 0 ? "Hari ini" : dd === 1 ? "Kemarin" : dd < 7 ? "Minggu ini" : "Lebih lama";
  }
  function waktuSingkat(iso) {
    var d = new Date(iso); if (isNaN(d)) return "";
    return relHari(iso) === "Hari ini" ? jam(d) : d.toLocaleDateString("id-ID", {day: "numeric", month: "short"}) + " " + jam(d);
  }
  function loadList() {
    clearHist(); hist.appendChild(hHead("Riwayat percakapan", false));
    var body = el("div", "cbw-hbody"); hist.appendChild(body);
    for (var k = 0; k < 4; k++) body.appendChild(el("div", "cbw-skel"));
    jsonGet(urlRiwayat).then(function (x) {
      var list = (x.body && x.body.percakapan) || [];
      body.textContent = "";
      if (x.status !== 200) return body.appendChild(note("Riwayat tidak dapat dimuat. Coba lagi nanti.", "x"));
      if (!list.length) return body.appendChild(note("Belum ada riwayat percakapan. Mulai bertanya dan percakapan Anda akan tersimpan di sini.", "chat"));
      var s = el("div", "cbw-search"), q = el("input"); q.type = "search"; q.placeholder = "Cari percakapan..."; q.setAttribute("aria-label", "Cari percakapan");
      s.appendChild(icon("search")); s.appendChild(q); hist.insertBefore(s, body);
      var cards = [];
      function gambar() {
        body.textContent = ""; var grup = null, i = 0, kata = q.value.trim().toLowerCase(), ada = 0;
        list.forEach(function (p) {
          if (kata && (p.cuplikan || "").toLowerCase().indexOf(kata) < 0) return;
          ada++; var g = relHari(p.terakhir || p.mulai);
          if (g !== grup) { grup = g; body.appendChild(el("div", "cbw-group", g)); }
          var card = el("div", "cbw-card"); card.style.setProperty("--i", Math.min(i++, 10));
          var open_ = el("button", "cbw-open-btn"); open_.type = "button"; open_.dataset.id = p.id;
          var ic = el("div", "cbw-ico"); ic.appendChild(icon("chat")); open_.appendChild(ic);
          var tx = el("div", "cbw-txt"); tx.appendChild(el("strong", "", p.cuplikan || "Percakapan"));
          var sp = el("span", "", waktuSingkat(p.terakhir) + " · " + p.jumlah + " pesan");
          if (p.aktif) sp.appendChild(el("em", "cbw-live", "Berjalan")); tx.appendChild(sp); open_.appendChild(tx);
          var del = btn("cbw-trash", "Hapus percakapan", "trash"); del.dataset.del = p.id;
          card.appendChild(open_); card.appendChild(del); body.appendChild(card); cards.push(card);
        });
        if (!ada) body.appendChild(note("Tidak ada percakapan yang cocok.", "search"));
        else { var all = el("button", "cbw-delall", "Hapus semua riwayat"); all.type = "button"; all.dataset.delall = "1"; body.appendChild(all); }
      }
      q.addEventListener("input", gambar); gambar();
    }).catch(function () { body.textContent = ""; body.appendChild(note("Riwayat tidak dapat dimuat. Coba lagi nanti.", "x")); });
  }
  function loadDetail(id) {
    clearHist(); detailId = id; hist.appendChild(hHead("Percakapan", true));
    var body = el("div", "cbw-hbody cbw-detail"); hist.appendChild(body); body.appendChild(el("div", "cbw-skel"));
    jsonGet(urlDetail(id)).then(function (x) {
      body.textContent = "";
      if (x.status !== 200) return body.appendChild(note(x.status === 403 ? "Anda tidak berhak mengakses percakapan ini." : "Percakapan tidak dapat dimuat.", "x"));
      x.body.pesan.forEach(function (m) {
        var u = el("div", "cbw-msg cbw-user"); renderBody(u, m.pertanyaan); u.appendChild(el("div", "cbw-time", m.waktu)); body.appendChild(u);
        var a = el("div", "cbw-msg cbw-bot"); renderBody(a, m.jawaban); if (typeof m.confidence === "number") meta(a, m.intent, m.confidence, m.waktu); body.appendChild(a);
      });
      var foot = el("div", "cbw-hfoot"), go = el("button", "cbw-go"); go.type = "button"; go.dataset.lanjut = id;
      go.appendChild(el("span", "", "Lanjutkan percakapan")); go.appendChild(icon("right"));
      var del = btn("cbw-trash", "Hapus percakapan ini", "trash"); del.dataset.del = id; del.dataset.kembali = "1";
      foot.appendChild(go); foot.appendChild(del); hist.appendChild(foot);
      detailData = x.body;
    }).catch(function () { body.textContent = ""; body.appendChild(note("Percakapan tidak dapat dimuat.", "x")); });
  }
  var detailData = null;
  function lanjutkan(id) {
    if (!detailData || String(detailData.id) !== String(id)) return;
    isiChat(detailData.id, detailData.pesan, "Melanjutkan percakapan ini. Silakan bertanya lagi.");
    touched = true; showHist(false);
  }
  function hapus(url, selesai, fail) {
    fetch(url, {method: "DELETE", credentials: "same-origin",
      headers: {"Accept": "application/json", "X-CSRF-TOKEN": csrf, "X-Requested-With": "XMLHttpRequest"}})
      .then(function (r) { if (!r.ok && r.status !== 404) throw new Error(r.status); selesai(); }).catch(fail);
  }
  /* Konfirmasi dua langkah di tempat (tanpa window.confirm): klik pertama mengubah tombol menjadi "Hapus?", klik kedua menghapus. */
  function dua(b, aksi) {
    if (b.classList.contains("cbw-ask")) { clearTimeout(b._t); return aksi(); }
    var asal = b.cloneNode(true); b.classList.add("cbw-ask"); b.textContent = "Hapus?";
    b._t = setTimeout(function () { b.classList.remove("cbw-ask"); b.textContent = ""; Array.prototype.forEach.call(asal.childNodes, function (n) { b.appendChild(n.cloneNode(true)); }); }, 3000);
  }
  hist.addEventListener("click", function (e) {
    var t = e.target;
    var a = t.closest("[data-act]"); if (a) return a.dataset.act === "list" ? loadList() : showHist(false);
    var d = t.closest("[data-del]");
    if (d) return dua(d, function () {
      var id = d.dataset.del, kartu = d.closest(".cbw-card");
      hapus(urlDetail(id), function () {
        if (String(currentId) === String(id)) { currentId = null; welcome(); }
        if (d.dataset.kembali) return loadList();
        if (kartu) { kartu.classList.add("cbw-gone"); setTimeout(loadList, 320); } else loadList();
      }, function () { d.classList.remove("cbw-ask"); d.title = "Gagal menghapus, coba lagi"; });
    });
    var da = t.closest("[data-delall]");
    if (da) { if (!da.classList.contains("cbw-ask")) { da.classList.add("cbw-ask"); da.textContent = "Yakin hapus semua? Klik lagi"; da._t = setTimeout(function () { da.classList.remove("cbw-ask"); da.textContent = "Hapus semua riwayat"; }, 3500); return; }
      clearTimeout(da._t); return hapus(urlRiwayat, function () { currentId = null; welcome(); loadList(); }, function () { da.textContent = "Gagal menghapus, coba lagi"; }); }
    var g = t.closest("[data-lanjut]"); if (g) return lanjutkan(g.dataset.lanjut);
    var b = t.closest("[data-id]"); if (b) loadDetail(b.dataset.id);
  });
  btnHist.addEventListener("click", function () { if (hist.classList.contains("cbw-show")) showHist(false); else { showHist(true); loadList(); } });
  btnNew.addEventListener("click", function () {
    btnNew.disabled = true;
    fetch(urlBaru, {method: "POST", credentials: "same-origin",
      headers: {"Accept": "application/json", "X-CSRF-TOKEN": csrf, "X-Requested-With": "XMLHttpRequest"}})
      .then(function () { currentId = null; touched = false; welcome(); showHist(false); })
      .catch(function () { addSys("Gagal memulai percakapan baru. Coba lagi."); })
      .then(function () { btnNew.disabled = false; });
  });

  /* ---------- peristiwa ---------- */
  fab.addEventListener("click", function () { box.classList.contains("cbw-open") ? shut() : open(); });
  close.addEventListener("click", shut);
  hello.addEventListener("click", function (e) { if (e.target.closest("button")) hideHello(true); else open(); });
  form.addEventListener("submit", function (e) { e.preventDefault(); ask(input.value); });
  input.addEventListener("input", updateSend);
  chips.addEventListener("scroll", panah, {passive: true}); window.addEventListener("resize", panah);
  chipL.addEventListener("click", function () { chips.scrollBy({left: -170, behavior: reduce ? "auto" : "smooth"}); });
  chipR.addEventListener("click", function () { chips.scrollBy({left: 170, behavior: reduce ? "auto" : "smooth"}); });
  log.addEventListener("click", function (e) {
    var b = e.target.closest(".cbw-ex"); if (b) { ask(b.dataset.q); return; }
    var r = e.target.closest(".cbw-retry"); if (r) { var q = r.dataset.ulang, m = r.closest(".cbw-msg"); if (m) m.remove(); ask(q, true); }
  });
  chips.addEventListener("click", function (e) { var b = e.target.closest("[data-q]"); if (b) ask(b.dataset.q); });
  document.addEventListener("keydown", function (e) {
    if (e.key !== "Escape" || !box.classList.contains("cbw-open")) return;
    if (hist.classList.contains("cbw-show")) showHist(false); else shut();
  });
  document.addEventListener("click", function (e) {            // kartu di portal: <a href="#asisten">
    var a = e.target.closest('a[href="#asisten"]'); if (a) { e.preventDefault(); open(); }
  });
  if (location.hash === "#asisten") open();
  else if (!store("cbw-hello") && !reduce) helloTimer = setTimeout(function () { hello.classList.add("cbw-show"); helloTimer = setTimeout(function () { hideHello(true); }, 9000); }, 3000);
})();
