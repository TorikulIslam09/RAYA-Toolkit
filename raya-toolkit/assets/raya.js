/* RAYA & Co. front end: catalogue variations, quotation list, quotation + meeting forms. */
(function () {
  "use strict";
  var CFG = window.RAYA || {};
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; }
  function plural(n, one, many) { return n + " " + (n === 1 ? one : many); }

  /* ---------------- Quotation list (kept in the browser) ---------------- */
  var KEY = "raya-quotation-v2";
  var mem = {};
  var Cart = {
    load: function () {
      var raw = null;
      try { raw = JSON.parse(localStorage.getItem(KEY) || "null"); } catch (e) { raw = null; }
      if (!raw || typeof raw !== "object") raw = mem;
      var out = {};
      Object.keys(raw).forEach(function (k) { var n = parseInt(raw[k], 10); if (k.indexOf("|") > 0 && n >= 0) out[k] = n; });
      return out;
    },
    save: function (c) {
      mem = JSON.parse(JSON.stringify(c));
      try { localStorage.setItem(KEY, JSON.stringify(c)); } catch (e) { /* memory copy only */ }
    },
    key: function (code, colour) { return code + "|" + (colour || ""); },
    split: function (k) { var i = k.indexOf("|"); return { code: k.slice(0, i), colour: k.slice(i + 1) }; },
    total: function (c) { return Object.keys(c).reduce(function (s, k) { return s + (c[k] || 0); }, 0); }
  };

  /* ---------------- Catalogue ---------------- */
  function initCatalogue(root) {
    var labels = {};
    try { labels = JSON.parse(root.getAttribute("data-labels") || "{}"); } catch (e) { labels = {}; }
    var addL = labels.add || "Add to quotation", addedL = labels.added || "Added. Remove";
    var cart = Cart.load();
    var cards = $$(".card", root);
    var chips = $$(".chip", root);
    var count = $(".count", root);
    var tray = $(".tray", root);
    var filter = "All";

    function applyFilter() {
      var n = 0;
      cards.forEach(function (c) { var on = filter === "All" || c.getAttribute("data-cat") === filter; c.hidden = !on; if (on) n++; });
      chips.forEach(function (b) { b.setAttribute("aria-pressed", String(b.getAttribute("data-filter") === filter)); });
      if (count) count.textContent = "Showing " + plural(n, "style", "styles") + (filter === "All" ? "" : " in " + filter);
    }
    chips.forEach(function (b) {
      b.addEventListener("click", function () {
        filter = b.getAttribute("data-filter");
        applyFilter();
        try { history.replaceState(null, "", filter === "All" ? location.pathname : "#" + filter.toLowerCase()); } catch (e) {}
      });
    });
    function fromHash() {
      var h = (location.hash || "").replace("#", "").toLowerCase();
      chips.forEach(function (b) { if (b.getAttribute("data-filter").toLowerCase() === h) filter = b.getAttribute("data-filter"); });
      applyFilter();
    }
    window.addEventListener("hashchange", fromHash);
    fromHash();

    function showVariant(card, sw) {
      var tile = $(".tile", card), img = $(".v-img", card), svg = $(".raya-glyph", card);
      var def = tile.getAttribute("data-default-img");
      var src = sw ? sw.getAttribute("data-img") : "";
      var hex = sw ? sw.getAttribute("data-hex") : "";
      var target = sw ? src : def;
      if (target) {
        tile.classList.add("photo");
        if (img.getAttribute("src") !== target) {
          tile.classList.add("swapping");
          var pre = new Image();
          pre.onload = pre.onerror = function () { img.src = target; img.hidden = false; requestAnimationFrame(function () { tile.classList.remove("swapping"); }); };
          pre.src = target;
        } else { img.hidden = false; }
        if (svg) svg.style.removeProperty("--g-fill");
      } else {
        tile.classList.remove("photo");
        img.hidden = true;
        if (svg) { if (hex) svg.style.setProperty("--g-fill", hex); else svg.style.removeProperty("--g-fill"); }
      }
      tile.classList.toggle("tinted", !!(sw && !src));
      var lab = $(".code", card);
      if (lab) lab.textContent = card.getAttribute("data-code") + (sw ? " · " + sw.getAttribute("data-colour") : "");
    }
    function picked(card) { return $$(".sw[aria-pressed='true']", card); }
    function selected(card) { var p = picked(card); return p.length ? p[p.length - 1] : null; }
    function keysFor(card) {
      var code = card.getAttribute("data-code"), p = picked(card);
      if (!p.length) return [Cart.key(code, "")];
      return p.map(function (s) { return Cart.key(code, s.getAttribute("data-colour")); });
    }
    function sync(card) {
      var keys = keysFor(card);
      var on = keys.length > 0 && keys.every(function (k) { return Object.prototype.hasOwnProperty.call(cart, k); });
      var b = $(".btn.add", card);
      var n = keys.length;
      b.textContent = on ? addedL : (n > 1 ? addL + " (" + n + " colours)" : addL);
      b.classList.toggle("added", on);
      b.setAttribute("aria-pressed", String(on));
      var code = card.getAttribute("data-code");
      var inQuote = Object.keys(cart).filter(function (x) { return Cart.split(x).code === code; });
      card.classList.toggle("in-quote", inQuote.length > 0);
      $$(".sw", card).forEach(function (s) {
        s.classList.toggle("in-cart", Object.prototype.hasOwnProperty.call(cart, Cart.key(code, s.getAttribute("data-colour"))));
      });
    }
    function updateTray() {
      if (!tray) return;
      var n = Object.keys(cart).length;
      tray.hidden = n === 0;
      document.body.classList.toggle("has-tray", n > 0);
      $(".tray-text", tray).textContent = plural(n, "style", "styles") + " in your quotation";
    }

    cards.forEach(function (card) {
      var code = card.getAttribute("data-code");
      var sws = $$(".sw", card);
      var pre = null;
      sws.forEach(function (sw) {
        if (!pre && Object.prototype.hasOwnProperty.call(cart, Cart.key(code, sw.getAttribute("data-colour")))) pre = sw;
      });
      function choose(sw) {
        sws.forEach(function (s) { var on = s === sw; s.setAttribute("aria-pressed", String(on)); s.setAttribute("aria-checked", String(on)); });
      }
      sws.forEach(function (sw) { sw.setAttribute("role", "radio"); });
      choose(pre);
      sws.forEach(function (sw) {
        sw.addEventListener("click", function () {
          choose(sw);
          showVariant(card, sw);
          sync(card);
        });
        sw.addEventListener("mouseenter", function () { if (window.matchMedia("(hover: hover)").matches) showVariant(card, sw); });
        sw.addEventListener("mouseleave", function () { if (window.matchMedia("(hover: hover)").matches) showVariant(card, selected(card)); });
      });
      $(".btn.add", card).addEventListener("click", function () {
        var keys = keysFor(card);
        var all = keys.every(function (k) { return Object.prototype.hasOwnProperty.call(cart, k); });
        keys.forEach(function (k) { if (all) delete cart[k]; else if (!Object.prototype.hasOwnProperty.call(cart, k)) cart[k] = CFG.minPerStyle || 25; });
        Cart.save(cart);
        showVariant(card, selected(card));
        sync(card);
        updateTray();
      });
      if (selected(card)) showVariant(card, selected(card));
      sync(card);
    });
    updateTray();
  }

  /* ---------------- Quotation + meeting ---------------- */
  function initQuote(root) {
    var products = {}, days = [];
    try { products = JSON.parse(root.getAttribute("data-products") || "{}"); } catch (e) {}
    try { days = JSON.parse(root.getAttribute("data-days") || "[]"); } catch (e) {}
    var MIN = parseInt(root.getAttribute("data-min"), 10) || CFG.minTotal || 100;
    var MINS = parseInt(root.getAttribute("data-min-style"), 10) || CFG.minPerStyle || 25;
    var cart = Cart.load();
    Object.keys(cart).forEach(function (k) { if (!products[Cart.split(k).code]) delete cart[k]; });
    var qForm = $("[data-form='quote']", root), mForm = $("[data-form='meeting']", root);
    var result = $("[data-result]", root);
    var qty = qForm.querySelector("[name='qty']");
    var manualQty = false;

    /* Tabs */
    var tabs = $$(".tab", root);
    function setTab(name) {
      if (name === "meeting" && !mForm) name = "quote";
      tabs.forEach(function (t) { t.setAttribute("aria-selected", String(t.getAttribute("data-tab") === name)); });
      $$(".panel", root).forEach(function (p) { p.hidden = p.getAttribute("data-panel") !== name; });
      $$(".side-pane", root).forEach(function (p) { p.hidden = p.getAttribute("data-side") !== name; });
      result.hidden = true;
      if (name === "meeting") refreshDays();
    }
    tabs.forEach(function (t) { t.addEventListener("click", function () { setTab(t.getAttribute("data-tab")); }); });
    function tabFromHash() { var h = (location.hash || "").replace("#", "").toLowerCase(); if (h === "meeting" || h === "quote") setTab(h); }
    window.addEventListener("hashchange", tabFromHash);

    /* Errors and validation (driven by the field settings in RAYA & Co. > Forms) */
    function q(sel, ctx) { try { return (ctx || root).querySelector(sel); } catch (e) { return null; } }
    function setErr(form, name, msg) {
      var err = q("[data-err='" + name + "']", form);
      if (err) err.textContent = msg || "";
      $$("[name='" + name + "'], [name='" + name + "[]']", form).forEach(function (i) { if (msg) i.setAttribute("aria-invalid", "true"); else i.removeAttribute("aria-invalid"); });
      var wrap = q(".f[data-name='" + name + "']", form);
      if (wrap) wrap.classList.toggle("has-err", !!msg);
      return !msg;
    }
    function clearErrs(form) {
      $$("[data-err]", form).forEach(function (e) { e.textContent = ""; });
      $$("[aria-invalid]", form).forEach(function (i) { i.removeAttribute("aria-invalid"); });
      $$(".has-err", form).forEach(function (i) { i.classList.remove("has-err"); });
    }
    function valueOf(form, f) {
      var name = f.getAttribute("data-name"), type = f.getAttribute("data-type");
      if (type === "checkbox") return $$("[name='" + name + "[]']:checked", form).map(function (i) { return i.value; }).join(", ");
      if (type === "radio") { var r = q("[name='" + name + "']:checked", form); return r ? r.value : ""; }
      var el2 = q("[name='" + name + "']", form);
      return el2 ? (el2.value || "").trim() : "";
    }
    function validate(form) {
      var ok = true;
      $$(".f[data-name]", form).forEach(function (f) {
        var name = f.getAttribute("data-name"), type = f.getAttribute("data-type"), v = valueOf(form, f);
        var label = (f.getAttribute("data-label") || "this field").toLowerCase();
        var msg = "";
        if (f.hasAttribute("data-required") && !v) msg = type === "email" ? "Enter your work email." : "Please fill in " + label + ".";
        else if (type === "email" && v && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) msg = "Enter a valid email, like name@company.com.";
        else if (name === "qty" && v && (parseInt(v, 10) || 0) < MIN) msg = "The minimum order is " + MIN + " pieces. You entered " + (parseInt(v, 10) || 0) + ".";
        if (!setErr(form, name, msg)) ok = false;
      });
      return ok;
    }
    function focusBad(form) { var b = form.querySelector("[aria-invalid='true']"); if (b) { b.focus(); b.scrollIntoView({ behavior: "smooth", block: "center" }); } }
    [qForm, mForm].forEach(function (f) {
      if (!f) return;
      f.addEventListener("input", function (e) { var n = (e.target.name || "").replace(/\[\]$/, ""); if (n && e.target.getAttribute("aria-invalid")) setErr(f, n, ""); });
      f.addEventListener("change", function (e) { var n = (e.target.name || "").replace(/\[\]$/, ""); if (n) setErr(f, n, ""); });
    });

    /* Styles in the quotation */
    var itemsBox = $("[data-items]", root), countBox = $("[data-items-count]", root);
    function thumbFor(p, colour) {
      var i = p.colours.indexOf(colour);
      return (i >= 0 && p.imgs && p.imgs[i]) ? p.imgs[i] : (p.img || "");
    }
    function cartChanged() {
      Cart.save(cart);
      renderItems();
      if (qty && !manualQty) { var t = Cart.total(cart); qty.value = t > 0 ? t : ""; }
      updateSummary();
    }
    function renderItems() {
      if (!itemsBox) return;
      itemsBox.textContent = "";
      var keys = Object.keys(cart);
      itemsBox.hidden = !keys.length;
      if (countBox) countBox.textContent = keys.length ? plural(keys.length, "style", "styles") + " · " + Cart.total(cart) + " pieces" : "No styles added yet. Add styles on the Products page, or describe what you need in the notes.";
      keys.forEach(function (k) {
        var it = Cart.split(k), p = products[it.code];
        var row = el("div", "it");
        var th = el("span", "th");
        var src = thumbFor(p, it.colour);
        if (src) { var im = document.createElement("img"); im.src = src; im.alt = ""; im.loading = "lazy"; th.appendChild(im); }
        else { th.textContent = it.code; th.classList.add("none"); }
        row.appendChild(th);
        var nm = el("div", "nm"); nm.appendChild(el("b", null, it.code)); nm.appendChild(el("span", null, p.name)); row.appendChild(nm);
        var sel = document.createElement("select");
        sel.className = "col"; sel.setAttribute("aria-label", "Colour for " + p.name);
        var o0 = document.createElement("option"); o0.value = ""; o0.textContent = p.colours.length ? "Colour: to choose" : "Colour: on request"; sel.appendChild(o0);
        p.colours.forEach(function (c) { var o = document.createElement("option"); o.value = c; o.textContent = c; if (c === it.colour) o.selected = true; sel.appendChild(o); });
        if (!p.colours.length) sel.disabled = true;
        sel.addEventListener("change", function () { var nk = Cart.key(it.code, sel.value), n = cart[k]; delete cart[k]; cart[nk] = (cart[nk] || 0) + n; cartChanged(); });
        row.appendChild(sel);
        var qi = document.createElement("input");
        qi.type = "number"; qi.min = "1"; qi.inputMode = "numeric"; qi.value = cart[k]; qi.className = "qty";
        qi.setAttribute("aria-label", "Pieces of " + p.name);
        qi.addEventListener("input", function () {
          cart[k] = Math.max(0, parseInt(qi.value, 10) || 0); manualQty = false; Cart.save(cart);
          if (qty) qty.value = Cart.total(cart) || "";
          if (countBox) countBox.textContent = plural(Object.keys(cart).length, "style", "styles") + " · " + Cart.total(cart) + " pieces";
          qi.classList.toggle("low", cart[k] > 0 && cart[k] < MINS);
          updateSummary();
        });
        qi.classList.toggle("low", cart[k] > 0 && cart[k] < MINS);
        row.appendChild(qi);
        var rm = el("button", "rm", "✕"); rm.type = "button"; rm.setAttribute("aria-label", "Remove " + p.name);
        rm.addEventListener("click", function () { delete cart[k]; cartChanged(); });
        row.appendChild(rm);
        itemsBox.appendChild(row);
      });
    }
    if (qty) qty.addEventListener("input", function () { manualQty = true; updateSummary(); });

    /* Summary panel */
    function updateSummary() {
      var total = qty ? (parseInt(qty.value, 10) || 0) : Cart.total(cart);
      var tEl = $("[data-sum-total]", root); if (!tEl) return;
      tEl.textContent = total;
      $("[data-sum-bar]", root).style.width = Math.min(100, Math.round(total / MIN * 100)) + "%";
      $("[data-sum-bar]", root).classList.toggle("done", total >= MIN);
      var hint = $("[data-sum-hint]", root);
      hint.textContent = !total ? "Add styles or enter a total quantity." : (total < MIN ? "Add " + (MIN - total) + " more pieces to reach the minimum order." : "Minimum order reached.");
      var list = $("[data-sum-list]", root); list.textContent = "";
      function li(a, b) { var l = el("li"); l.appendChild(el("span", null, a)); l.appendChild(el("b", null, b)); list.appendChild(l); }
      Object.keys(cart).forEach(function (k) { var it = Cart.split(k), p = products[it.code]; li(p.name + (it.colour ? " · " + it.colour : ""), String(cart[k])); });
      var br = $$("[name='branding[]']:checked", qForm).map(function (i) { return i.value; });
      if (br.length) li("Logo", br.join(", "));
      var dv = q("[name='delivery']:checked", qForm); if (dv) li("Delivery", dv.value);
      var dt = q("[name='date']", qForm); if (dt && dt.value) li("Wanted by", dt.value);
    }
    qForm.addEventListener("change", updateSummary);

    /* Dates: from tomorrow */
    var tm = new Date(); tm.setDate(tm.getDate() + 1);
    $$("input[type='date']", root).forEach(function (d) { d.min = tm.getFullYear() + "-" + String(tm.getMonth() + 1).padStart(2, "0") + "-" + String(tm.getDate()).padStart(2, "0"); });

    /* Uploads */
    var files = [], MAXF = 3, MAXB = 5 * 1024 * 1024;
    var fileInput = q("input[type='file']", qForm), thumbs = $("[data-thumbs]", root);
    function renderThumbs() {
      if (!thumbs) return;
      $$("img", thumbs).forEach(function (im) { URL.revokeObjectURL(im.src); });
      thumbs.textContent = "";
      files.forEach(function (f, i) {
        var li = el("li"), im = document.createElement("img");
        im.src = URL.createObjectURL(f); im.alt = "Design sample " + (i + 1) + ": " + f.name;
        var rm = el("button", "rm", "✕"); rm.type = "button"; rm.setAttribute("aria-label", "Remove " + f.name);
        rm.addEventListener("click", function () { files.splice(i, 1); setErr(qForm, "design", ""); renderThumbs(); });
        li.appendChild(im); li.appendChild(el("span", "fn", f.name)); li.appendChild(rm);
        thumbs.appendChild(li);
      });
    }
    if (fileInput) fileInput.addEventListener("change", function () {
      var problems = [];
      Array.prototype.forEach.call(this.files, function (f) {
        if (f.type.indexOf("image/") !== 0) { problems.push(f.name + " is not a picture."); return; }
        if (f.size > MAXB) { problems.push(f.name + " is larger than 5 MB."); return; }
        if (files.length >= MAXF) { problems.push("You can add up to " + MAXF + " pictures."); return; }
        files.push(f);
      });
      this.value = "";
      setErr(qForm, "design", problems.filter(function (x, i, a) { return a.indexOf(x) === i; }).join(" "));
      renderThumbs();
    });

    /* Send */
    function busy(form, on) { var b = $("button[type='submit']", form); b.disabled = on; b.classList.toggle("loading", on); }
    function post(action, fd) {
      fd.append("action", action);
      fd.append("nonce", CFG.nonce || "");
      return fetch(CFG.ajax, { method: "POST", body: fd, credentials: "same-origin" }).then(function (r) {
        return r.json().catch(function () { return { success: false, data: { message: "Something went wrong. Please try again." } }; });
      });
    }
    function showResult(title, ref, main, text) {
      $$(".panel", root).forEach(function (p) { p.hidden = true; });
      $("[data-result-title]", result).textContent = title;
      $("[data-result-ref]", result).textContent = ref;
      $("[data-result-main]", result).textContent = main;
      $("[data-result-text]", result).textContent = text;
      result.hidden = false;
      result.scrollIntoView({ behavior: "smooth", block: "center" });
      result.focus({ preventScroll: true });
    }
    $("[data-again]", result).addEventListener("click", function () {
      var cur = $(".tab[aria-selected='true']", root);
      setTab(cur ? cur.getAttribute("data-tab") : "quote");
      root.scrollIntoView({ behavior: "smooth", block: "start" });
    });
    function handleErrors(form, res) {
      var d = (res && res.data) || {};
      if (d.errors) Object.keys(d.errors).forEach(function (k) { setErr(form, k, d.errors[k]); });
      $(".form-msg", form).textContent = d.message || "";
      focusBad(form);
    }

    qForm.addEventListener("submit", function (e) {
      e.preventDefault();
      clearErrs(qForm);
      $(".form-msg", qForm).textContent = "";
      if (!validate(qForm)) { $(".form-msg", qForm).textContent = "Please check the highlighted fields."; focusBad(qForm); return; }
      var fd = new FormData(qForm);
      fd.append("items", JSON.stringify(Object.keys(cart).map(function (k) { var s = Cart.split(k); return { code: s.code, colour: s.colour, qty: cart[k] }; })));
      files.forEach(function (f) { fd.append("design[]", f, f.name); });
      busy(qForm, true);
      post("raya_quote", fd).then(function (res) {
        busy(qForm, false);
        if (!res.success) return handleErrors(qForm, res);
        cart = {}; Cart.save(cart); files = []; renderThumbs(); qForm.reset(); manualQty = false; renderItems(); updateSummary();
        showResult("Quotation request sent", "Reference " + res.data.ref, "Thank you. We have received your request.", res.data.message);
      }).catch(function () { busy(qForm, false); $(".form-msg", qForm).textContent = "Sending did not work. Please check your connection and try again."; });
    });

    /* Booking */
    if (mForm) {
      var daysBox = $("[data-days]", root), slotsBox = $("[data-slots]", root), sumBox = $("[data-summary]", root);
      var pick = { date: "", time: "" };
      var WD = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"], WDL = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"], MO = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
      var parseD = function (s) { var p = s.split("-"); return new Date(+p[0], +p[1] - 1, +p[2]); };
      var fmtDay = function (s) { var d = parseD(s); return WD[d.getDay()] + " " + d.getDate() + " " + MO[d.getMonth()]; };
      var renderDays = function () {
        daysBox.textContent = "";
        if (!days.length) { daysBox.appendChild(el("p", "hint", "No days available right now. Please call or email us.")); return; }
        if (!pick.date || !days.some(function (d) { return d.date === pick.date; })) {
          var firstFree = days.filter(function (d) { return d.slots.some(function (s) { return s.free; }); })[0];
          pick.date = firstFree ? firstFree.date : days[0].date;
        }
        days.forEach(function (d) {
          var free = d.slots.filter(function (s) { return s.free; }).length, dt = parseD(d.date);
          var b = el("button", "day"); b.type = "button";
          b.setAttribute("aria-pressed", String(d.date === pick.date)); b.disabled = free === 0;
          b.appendChild(el("span", "dw", WD[dt.getDay()])); b.appendChild(el("span", "dn", String(dt.getDate()))); b.appendChild(el("span", "dm", MO[dt.getMonth()])); b.appendChild(el("span", "df", free ? free + " free" : "Full"));
          b.setAttribute("aria-label", fmtDay(d.date) + ", " + (free ? free + " times free" : "fully booked"));
          b.addEventListener("click", function () { pick.date = d.date; pick.time = ""; renderDays(); renderSlots(); });
          daysBox.appendChild(b);
        });
        var on = $(".day[aria-pressed='true']", daysBox);
        if (on && daysBox.scrollWidth > daysBox.clientWidth) daysBox.scrollLeft = Math.max(0, on.offsetLeft - daysBox.offsetLeft - 8);
      };
      var renderSlots = function () {
        slotsBox.textContent = "";
        var day = days.filter(function (d) { return d.date === pick.date; })[0];
        if (day) day.slots.forEach(function (s) {
          var b = el("button", "slot" + (s.free ? "" : " taken"), s.t);
          b.type = "button"; b.disabled = !s.free; b.setAttribute("aria-pressed", String(s.t === pick.time));
          if (!s.free) b.setAttribute("aria-label", s.t + ", booked");
          b.addEventListener("click", function () { pick.time = s.t; setErr(mForm, "slot", ""); renderSlots(); });
          slotsBox.appendChild(b);
        });
        updateMeeting();
      };
      var updateMeeting = function () {
        var f = mForm.querySelector("[name='format']:checked");
        sumBox.textContent = pick.date && pick.time ? fmtDay(pick.date) + " · " + pick.time + (f ? " · " + f.value : "") : (pick.date ? fmtDay(pick.date) + " · choose a time" : "Choose a day and time");
        $(".rq-submit", mForm).classList.toggle("ready", !!(pick.date && pick.time));
        var d1 = $("[data-msum-day]", root);
        if (d1) {
          d1.textContent = pick.date ? WDL[parseD(pick.date).getDay()] + " " + parseD(pick.date).getDate() + " " + MO[parseD(pick.date).getMonth()] : "Choose a day";
          $("[data-msum-time]", root).textContent = pick.time ? "at " + pick.time + " (Amsterdam time)" : "and a time that suits you";
          $("[data-msum-format]", root).textContent = f ? f.value : "—";
        }
      };
      $$("[name='format']", mForm).forEach(function (r) { r.addEventListener("change", updateMeeting); });
      $$(".days-nav", root).forEach(function (b) { b.addEventListener("click", function () { daysBox.scrollBy({ left: (b.classList.contains("next") ? 1 : -1) * daysBox.clientWidth * 0.8, behavior: "smooth" }); }); });
      var refreshDays = function () {
        post("raya_slots", new FormData()).then(function (res) { if (res && res.success) { days = res.data.days || []; renderDays(); renderSlots(); } }).catch(function () {});
      };
      renderDays(); renderSlots();

      mForm.addEventListener("submit", function (e) {
        e.preventDefault();
        clearErrs(mForm);
        $(".form-msg", mForm).textContent = "";
        var ok = setErr(mForm, "slot", pick.date && pick.time ? "" : "Choose a day and a time.");
        ok = validate(mForm) && ok;
        if (!ok) {
          $(".form-msg", mForm).textContent = "Please check the highlighted fields.";
          if (!(pick.date && pick.time)) slotsBox.scrollIntoView({ behavior: "smooth", block: "center" }); else focusBad(mForm);
          return;
        }
        var fd = new FormData(mForm);
        fd.append("date", pick.date); fd.append("time", pick.time);
        busy(mForm, true);
        post("raya_book", fd).then(function (res) {
          busy(mForm, false);
          if (!res.success) {
            if (res.data && res.data.taken) { pick.time = ""; if (res.data.days) { days = res.data.days; renderDays(); renderSlots(); } else refreshDays(); }
            return handleErrors(mForm, res);
          }
          mForm.reset(); pick.time = ""; refreshDays();
          showResult(res.data.confirmed ? "Meeting confirmed" : "Meeting booked", "Reference " + res.data.ref, res.data.when + " · " + res.data.format, res.data.message + (res.data.confirmed ? "" : " We confirm the meeting by email."));
        }).catch(function () { busy(mForm, false); $(".form-msg", mForm).textContent = "Booking did not work. Please check your connection and try again."; });
      });
    } else {
      var refreshDays = function () {};
    }

    renderItems();
    var t0 = Cart.total(cart); if (qty && t0 > 0) qty.value = t0;
    updateSummary();
    tabFromHash();
  }

  /* ---------------- Copy buttons: link to "#copy=TEXT" ---------------- */
  document.addEventListener("click", function (e) {
    var a = e.target.closest && e.target.closest("a[href^='#copy=']");
    if (!a) return;
    e.preventDefault();
    var text = decodeURIComponent(a.getAttribute("href").slice(6));
    var label = a.querySelector(".elementor-button-text") || a;
    var orig = label.textContent;
    function done(m) { label.textContent = m; setTimeout(function () { label.textContent = orig; }, 1800); }
    try { navigator.clipboard.writeText(text).then(function () { done("Copied"); }, function () { done(text); }); } catch (err) { done(text); }
  });

  function boot() {
    $$("[data-raya-catalogue]").forEach(function (r) { if (!r.__raya) { r.__raya = 1; initCatalogue(r); } });
    $$("[data-raya-quote]").forEach(function (r) { if (!r.__raya) { r.__raya = 1; initQuote(r); } });
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot); else boot();
  /* Elementor editor preview */
  window.addEventListener("elementor/frontend/init", function () {
    if (window.elementorFrontend && elementorFrontend.hooks) {
      elementorFrontend.hooks.addAction("frontend/element_ready/raya-catalogue.default", function ($s) { var r = $s[0].querySelector("[data-raya-catalogue]"); if (r) { r.__raya = 1; initCatalogue(r); } });
      elementorFrontend.hooks.addAction("frontend/element_ready/raya-quote.default", function ($s) { var r = $s[0].querySelector("[data-raya-quote]"); if (r) { r.__raya = 1; initQuote(r); } });
    }
  });
})();
