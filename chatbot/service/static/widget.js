/* Widget chatbot. Pakai:
 *   <script src="/static/widget.js"></script>
 *   <script>Chatbot.init({endpoint: "https://host-chatbot/chat", getToken: () => tokenSanctumPengguna});</script>
 * Semua teks disisipkan dengan textContent (bukan innerHTML) sehingga aman dari XSS. */
(function () {
  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== undefined) e.textContent = text;
    return e;
  }
  window.Chatbot = {
    init: function (opt) {
      var box = el("div", "cb-box cb-hidden"), log = el("div", "cb-log");
      var form = el("form", "cb-form"), input = el("input", "cb-input"), send = el("button", "cb-send", "Kirim");
      var fab = el("button", "cb-fab", "Tanya");
      input.type = "text"; input.maxLength = 300; input.placeholder = "Tulis pertanyaan..."; input.autocomplete = "off";
      send.type = "submit";
      var head = el("div", "cb-head", "Asisten Kebun Durian");
      form.appendChild(input); form.appendChild(send);
      box.appendChild(head); box.appendChild(log); box.appendChild(form);
      document.body.appendChild(box); document.body.appendChild(fab);
      function add(who, text) { var m = el("div", "cb-msg cb-" + who, text); log.appendChild(m); log.scrollTop = log.scrollHeight; return m; }
      fab.onclick = function () {
        box.classList.toggle("cb-hidden");
        if (!log.childNodes.length) add("bot", "Halo! Tanyakan stok bibit, jadwal, harga produk, atau biaya operasional.");
        input.focus();
      };
      form.onsubmit = function (ev) {
        ev.preventDefault();
        var q = input.value.trim(); if (!q) return;
        add("user", q); input.value = ""; send.disabled = true;
        var wait = add("bot", "...");
        fetch(opt.endpoint, {
          method: "POST",
          headers: {"Content-Type": "application/json", "Authorization": "Bearer " + opt.getToken()},
          body: JSON.stringify({pesan: q})
        }).then(function (r) { return r.json(); })
          .then(function (j) { wait.textContent = j.jawaban || "Maaf, terjadi kesalahan."; })
          .catch(function () { wait.textContent = "Tidak dapat menghubungi layanan chatbot."; })
          .then(function () { send.disabled = false; log.scrollTop = log.scrollHeight; });
      };
    }
  };
})();
