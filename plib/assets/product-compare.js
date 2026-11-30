(function () {
  var STORAGE_KEY = "bahman_compare_v1";
  var MAX = 4;
  var PEER_LIST_LIMIT = 40;

  var root = document.getElementById("product-compare-root");
  if (!root) return;

  var bar = document.querySelector("[data-compare-bar]");
  var slotsEl = document.querySelector("[data-compare-slots]");
  var countEl = document.querySelector("[data-compare-count]");
  var hintEl = document.querySelector("[data-compare-hint]");
  var openBtn = document.querySelector("[data-compare-open]");
  var clearBtn = document.querySelector("[data-compare-clear]");
  var drawer = document.querySelector("[data-compare-drawer]");
  var matrixEl = document.querySelector("[data-compare-matrix]");
  var peersWrap = document.querySelector("[data-compare-peers]");
  var peersList = document.querySelector("[data-compare-peers-list]");
  var pickModal = null;
  var pickSearch = null;
  var pickList = null;
  var pickCountEl = null;
  var toggles = Array.prototype.slice.call(document.querySelectorAll("[data-compare-toggle]"));

  var fileUrl = (root.getAttribute("data-file-url") || "").replace(/\/$/, "");
  var siteUrl = (root.getAttribute("data-site-url") || "").replace(/\/$/, "");
  var compareUrl = root.getAttribute("data-compare-url") || siteUrl + "/product-compare-data";
  function readProductId() {
    var fromAttr = parseInt(root.getAttribute("data-product-id") || "0", 10) || 0;
    if (fromAttr > 0) return fromAttr;
    var m = String(location.pathname || "").match(/\/product\/(\d+)(?:\/|$)/);
    return m ? parseInt(m[1], 10) || 0 : 0;
  }

  var current = {
    id: readProductId(),
    title: root.getAttribute("data-product-title") || "",
    image: root.getAttribute("data-product-image") || "",
    company: normalizeCompany(root.getAttribute("data-company") || ""),
    category: (root.getAttribute("data-category") || "").trim(),
  };
  var peers = [];
  try {
    peers = JSON.parse(root.getAttribute("data-peers") || "[]") || [];
  } catch (e) {
    peers = [];
  }

  function normalizeCompany(raw) {
    return String(raw || "")
      .split(",")
      .map(function (s) {
        return s.trim();
      })
      .filter(function (s) {
        return /^\d+$/.test(s);
      })
      .sort()
      .join(",");
  }

  function companyOverlap(a, b) {
    var as = String(a || "").split(",").filter(Boolean);
    var bs = String(b || "").split(",").filter(Boolean);
    for (var i = 0; i < as.length; i++) {
      if (bs.indexOf(as[i]) !== -1) return true;
    }
    return false;
  }

  function toPersianDigits(n) {
    return String(n).replace(/\d/g, function (d) {
      return "۰۱۲۳۴۵۶۷۸۹"[d];
    });
  }

  function thumb(image, size) {
    if (!image) return "";
    if (/^https?:\/\//i.test(image)) return image;
    return fileUrl + "/thumb/" + image + "/" + (size || 200);
  }

  function loadState() {
    try {
      var raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) return { company: "", category: "", products: [] };
      var data = JSON.parse(raw);
      if (!data || !Array.isArray(data.products)) {
        return { company: "", category: "", products: [] };
      }
      return {
        company: normalizeCompany(data.company || ""),
        category: String(data.category || "").trim(),
        products: data.products
          .filter(function (p) {
            return p && p.id;
          })
          .slice(0, MAX)
          .map(function (p) {
            return {
              id: parseInt(p.id, 10),
              title: p.title || "",
              image: p.image || "",
              company: normalizeCompany(p.company || ""),
              category: String(p.category || "").trim(),
            };
          }),
      };
    } catch (e) {
      return { company: "", category: "", products: [] };
    }
  }

  function saveState(state) {
    if (!state.products.length) {
      localStorage.removeItem(STORAGE_KEY);
      return;
    }
    localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
  }

  function findIndex(state, id) {
    for (var i = 0; i < state.products.length; i++) {
      if (state.products[i].id === id) return i;
    }
    return -1;
  }

  function canAdd(state, product) {
    if (!product.id || !product.category || !product.company) {
      return { ok: false, reason: "اطلاعات محصول برای مقایسه کامل نیست." };
    }
    if (findIndex(state, product.id) !== -1) {
      return { ok: true, exists: true };
    }
    if (state.products.length >= MAX) {
      return { ok: false, reason: "حداکثر ۴ محصول می‌توانید مقایسه کنید." };
    }
    if (!state.products.length) {
      return { ok: true };
    }
    if (product.category !== state.category || !companyOverlap(product.company, state.company)) {
      return { ok: false, reason: "فقط محصولات هم‌شرکت و هم‌دسته قابل مقایسه‌اند." };
    }
    return { ok: true };
  }

  function setHint(msg) {
    if (!hintEl) return;
    if (!msg) {
      hintEl.hidden = true;
      hintEl.textContent = "";
      return;
    }
    hintEl.hidden = false;
    hintEl.textContent = msg;
  }

  function renderBar(state) {
    if (!bar) return;
    bar.hidden = true;
    document.body.classList.remove("has-product-compare-bar");
    if (!slotsEl) return;
    var n = state.products.length;
    if (countEl) {
      countEl.textContent = toPersianDigits(n) + " از " + toPersianDigits(MAX);
    }
    if (openBtn) {
      openBtn.disabled = n < 1;
    }
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function syncSpecsLinkLabel(btn) {
    if (!btn.classList.contains("product-compare-specs-link")) {
      return;
    }
    btn.textContent = "مقایسه";
  }

  function syncToggle(state) {
    var idx = findIndex(state, current.id);
    var inList = idx !== -1;
    var check = canAdd(state, current);
    toggles.forEach(function (btn) {
      var isSpecs = btn.classList.contains("product-compare-specs-link");
      if (isSpecs) {
        syncSpecsLinkLabel(btn);
        btn.classList.toggle("is-active", inList);
        if (inList) {
          btn.disabled = false;
          btn.setAttribute("aria-label", "مشاهده مقایسه");
          btn.title = "مشاهده مقایسه";
          return;
        }
        btn.setAttribute("aria-label", "افزودن به مقایسه");
        btn.classList.remove("is-active");
        if (!check.ok && state.products.length) {
          btn.disabled = true;
          btn.title = check.reason || "";
        } else if (!check.ok && !state.products.length) {
          btn.disabled = !current.category || !current.company;
          btn.title = btn.disabled ? "اطلاعات شرکت/دسته این محصول ناقص است." : "افزودن به مقایسه";
        } else {
          btn.disabled = false;
          btn.title = "افزودن به مقایسه";
        }
        return;
      }
      if (inList) {
        btn.setAttribute("aria-label", "حذف از مقایسه");
        btn.setAttribute("title", "حذف از مقایسه");
        btn.disabled = false;
        btn.classList.add("is-active");
        return;
      }
      btn.setAttribute("aria-label", "افزودن به مقایسه");
      btn.classList.remove("is-active");
      if (!check.ok && state.products.length) {
        btn.disabled = true;
        btn.title = check.reason || "";
      } else if (!check.ok && !state.products.length) {
        btn.disabled = !current.category || !current.company;
        btn.title = btn.disabled ? "اطلاعات شرکت/دسته این محصول ناقص است." : "افزودن به مقایسه";
      } else {
        btn.disabled = false;
        btn.title = "افزودن به مقایسه";
      }
    });
    if (!inList && !check.ok && state.products.length) {
      setHint(check.reason);
    } else if (state.products.length) {
      setHint("");
    }
  }

  function addCurrent(fromBtn) {
    var state = loadState();
    var check = canAdd(state, current);
    var isSpecs =
      fromBtn && fromBtn.classList && fromBtn.classList.contains("product-compare-specs-link");
    if (check.exists) {
      if (isSpecs) {
        openDrawer();
        return;
      }
      state.products.splice(findIndex(state, current.id), 1);
      if (!state.products.length) {
        state.company = "";
        state.category = "";
      }
      saveState(state);
      renderBar(state);
      syncToggle(state);
      if (state.products.length) {
        openDrawer();
      } else {
        closeDrawer();
      }
      return;
    }
    if (!check.ok) {
      setHint(check.reason || "");
      return;
    }
    if (!state.products.length) {
      state.company = current.company;
      state.category = current.category;
    }
    state.products.push({
      id: current.id,
      title: current.title,
      image: current.image,
      company: current.company,
      category: current.category,
    });
    saveState(state);
    setHint("");
    renderBar(state);
    syncToggle(state);
    openDrawer();
  }

  function removeId(id) {
    var state = loadState();
    var idx = findIndex(state, id);
    if (idx === -1) return;
    state.products.splice(idx, 1);
    if (!state.products.length) {
      state.company = "";
      state.category = "";
    }
    saveState(state);
    renderBar(state);
    syncToggle(state);
    if (drawer && !drawer.hidden) {
      if (state.products.length >= 1) openDrawer();
      else closeDrawer();
    }
  }

  function clearAll() {
    saveState({ company: "", category: "", products: [] });
    var state = loadState();
    renderBar(state);
    syncToggle(state);
    closeDrawer();
  }

  function normalizeSpecKey(str) {
    return String(str || "")
      .replace(/[۰-۹]/g, function (d) {
        return "۰۱۲۳۴۵۶۷۸۹".indexOf(d);
      })
      .replace(/[×✕✖ｘ]/gi, "x")
      .replace(/[:：]/g, ":")
      .replace(/[،,]/g, ",")
      .replace(/[()（）]/g, "")
      .replace(/\s+/g, "")
      .toLowerCase();
  }

  function isMetricValue(value) {
    var v = String(value || "").trim();
    if (!v) return false;
    if (v.length <= 48 && /[0-9۰-۹]/.test(v)) return true;
    if (/^(دارد|ندارد|بله|خیر|yes|no)$/i.test(v)) return true;
    return false;
  }

  function groupIsChecklist(features) {
    if (!features || !features.length) return false;
    var metric = 0;
    var checklistish = 0;
    features.forEach(function (fe) {
      var v = String(fe.value || "").trim();
      if (!v) {
        checklistish += 1;
        return;
      }
      if (isMetricValue(v)) metric += 1;
      else checklistish += 1;
    });
    return checklistish >= metric;
  }

  function emptySlotCount(count) {
    return Math.max(0, MAX - count);
  }

  function buildMatrix(products) {
    var groups = [];
    var groupMap = {};
    var emptySlots = emptySlotCount(products.length);
    var colCount = products.length + emptySlots + 1;

    function ensureGroup(gTitle) {
      if (!groupMap[gTitle]) {
        groupMap[gTitle] = { title: gTitle, rows: {}, order: [], mode: "kv" };
        groups.push(groupMap[gTitle]);
      }
      return groupMap[gTitle];
    }

    function addCell(group, label, productId, cell) {
      var norm = normalizeSpecKey(label);
      if (!norm) return;
      if (!group.rows[norm]) {
        group.rows[norm] = { label: label, cells: {} };
        group.order.push(norm);
      }
      group.rows[norm].cells[productId] = cell;
    }

    products.forEach(function (p) {
      (p.details || []).forEach(function (g) {
        var gTitle = g.title || "مشخصات";
        var features = g.features || [];
        var group = ensureGroup(gTitle);
        var checklist = groupIsChecklist(features);
        if (checklist) group.mode = "checklist";

        features.forEach(function (fe) {
          var title = String(fe.title || "").trim();
          var value = String(fe.value || "").trim();
          if (!title) return;

          if (checklist) {
            addCell(group, title, p.id, { type: "flag", on: true });
            if (value) addCell(group, value, p.id, { type: "flag", on: true });
            return;
          }

          addCell(group, title, p.id, { type: "text", value: value });
        });
      });
    });

    if (!groups.length && !products.length) {
      return '<p class="product-compare-drawer__empty">مشخصات فنی برای این محصولات ثبت نشده است.</p>';
    }

    var html = '<div class="product-compare-table-wrap"><table class="product-compare-table"><thead><tr><th>مشخصات</th>';
    products.forEach(function (p) {
      var img = thumb(p.image, 200);
      html +=
        "<th>" +
        (img ? '<img src="' + img + '" alt="" width="88" height="48" loading="lazy">' : "") +
        "<span>" +
        escapeHtml(p.title) +
        "</span>" +
        '<a class="product-compare-table__link" href="' +
        siteUrl +
        "/product/" +
        p.id +
        '">مشاهده</a>' +
        '<button type="button" class="product-compare-table__remove" data-compare-remove="' +
        p.id +
        '" aria-label="حذف از مقایسه">×</button>' +
        "</th>";
    });
    for (var e = 0; e < emptySlots; e++) {
      html +=
        '<th class="product-compare-table__add-col">' +
        '<button type="button" class="product-compare-table__add-slot" data-compare-open-pick>افزودن محصول</button>' +
        "</th>";
    }
    html += "</tr></thead><tbody>";

    if (!groups.length) {
      html +=
        '<tr><td colspan="' +
        colCount +
        '"><p class="product-compare-drawer__empty">مشخصات فنی برای این محصول ثبت نشده است.</p></td></tr>';
    } else {
      groups.forEach(function (g) {
        html +=
          '<tr class="product-compare-table__group"><td colspan="' +
          colCount +
          '">' +
          escapeHtml(g.title) +
          "</td></tr>";
        g.order.forEach(function (norm) {
          var row = g.rows[norm];
          html += '<tr><th scope="row">' + escapeHtml(row.label) + "</th>";
          products.forEach(function (p) {
            var cell = row.cells[p.id];
            if (!cell) {
              html += "<td>—</td>";
              return;
            }
            if (cell.type === "flag") {
              html += cell.on
                ? '<td class="is-yes"><span class="product-compare-yes">دارد</span></td>'
                : "<td>—</td>";
              return;
            }
            html += "<td>" + (cell.value !== "" ? escapeHtml(cell.value) : "—") + "</td>";
          });
          for (var i = 0; i < emptySlots; i++) {
            html += '<td class="product-compare-table__empty-cell">—</td>';
          }
          html += "</tr>";
        });
      });
    }

    html += "</tbody></table></div>";
    return html;
  }

  function normalizeSearch(str) {
    return String(str || "")
      .replace(/[۰-۹]/g, function (d) {
        return "۰۱۲۳۴۵۶۷۸۹".indexOf(d);
      })
      .replace(/\s+/g, "")
      .toLowerCase();
  }

  function getPickSearchQuery() {
    if (!pickSearch) return "";
    return String(pickSearch.value || "").trim();
  }

  function peersForState(state, query) {
    var selected = {};
    state.products.forEach(function (p) {
      selected[p.id] = true;
    });
    var qNorm = normalizeSearch(query != null ? query : getPickSearchQuery());
    var filtered = peers.filter(function (p) {
      var id = parseInt(p.id, 10);
      if (!id || selected[id]) return false;
      var company = normalizeCompany(p.company || "");
      var category = String(p.product_category || p.category || "").trim();
      if (category !== state.category) return false;
      return companyOverlap(company, state.company);
    });
    if (qNorm) {
      filtered = filtered.filter(function (p) {
        return normalizeSearch(p.title || "").indexOf(qNorm) !== -1;
      });
    }
    return {
      total: filtered.length,
      list: filtered.slice(0, PEER_LIST_LIMIT),
    };
  }

  function peerButtonHtml(p) {
    var id = parseInt(p.id, 10);
    var img = thumb(p.image, 200);
    return (
      '<button type="button" class="product-compare-pick-card" data-compare-add-peer="' +
      id +
      '" data-title="' +
      escapeHtml(p.title || "") +
      '" data-image="' +
      escapeHtml(p.image || "") +
      '" data-company="' +
      escapeHtml(normalizeCompany(p.company || "")) +
      '" data-category="' +
      escapeHtml(String(p.product_category || p.category || "").trim()) +
      '">' +
      (img
        ? '<img class="product-compare-pick-card__img" src="' + img + '" alt="" width="120" height="68" loading="lazy">'
        : '<span class="product-compare-pick-card__ph"></span>') +
      '<span class="product-compare-pick-card__title">' +
      escapeHtml(p.title || "") +
      "</span>" +
      '<span class="product-compare-pick-card__action">افزودن به مقایسه</span>' +
      "</button>"
    );
  }

  function renderPeers() {
    if (peersWrap) peersWrap.hidden = true;
    if (peersList) peersList.innerHTML = "";
  }

  function ensurePickModal() {
    if (pickModal) return;
    if (!drawer) return;
    var el = document.createElement("div");
    el.className = "product-compare-pick";
    el.setAttribute("data-compare-pick", "");
    el.hidden = true;
    el.innerHTML =
      '<div class="product-compare-pick__backdrop" data-compare-pick-close tabindex="-1"></div>' +
      '<div class="product-compare-pick__dialog" role="dialog" aria-modal="true" aria-labelledby="product-compare-pick-title">' +
      '<header class="product-compare-pick__head">' +
      '<h3 id="product-compare-pick-title">انتخاب محصول برای مقایسه</h3>' +
      '<button type="button" class="product-compare-pick__close" data-compare-pick-close aria-label="بستن">×</button>' +
      "</header>" +
      '<div class="product-compare-pick__search-wrap">' +
      '<label class="product-compare-pick__search-label">' +
      '<span class="visually-hidden">جستجو</span>' +
      '<input type="search" class="product-compare-pick__search" data-compare-pick-search placeholder="جستجو در محصولات هم‌دسته…" autocomplete="off" enterkeyhint="search">' +
      "</label>" +
      "</div>" +
      '<div class="product-compare-pick__meta">' +
      '<span class="product-compare-pick__meta-title">محصولات قابل مقایسه</span>' +
      '<span class="product-compare-pick__count" data-compare-pick-count></span>' +
      "</div>" +
      '<div class="product-compare-pick__grid" data-compare-pick-list></div>' +
      "</div>";
    drawer.appendChild(el);
    pickModal = el;
    pickSearch = el.querySelector("[data-compare-pick-search]");
    pickList = el.querySelector("[data-compare-pick-list]");
    pickCountEl = el.querySelector("[data-compare-pick-count]");

    if (pickSearch) {
      pickSearch.addEventListener("input", function () {
        renderPickModal(loadState());
      });
    }
    pickModal.addEventListener("click", function (e) {
      if (e.target.closest("[data-compare-pick-close]")) {
        closePickModal();
        return;
      }
      var peerBtn = e.target.closest("[data-compare-add-peer]");
      if (peerBtn) {
        addPeerFromButton(peerBtn);
      }
    });
  }

  function renderPickModal(state) {
    ensurePickModal();
    if (!pickList) return;
    var result = peersForState(state);
    if (pickCountEl) {
      pickCountEl.textContent = toPersianDigits(result.total) + " محصول";
    }
    if (!result.list.length) {
      pickList.innerHTML =
        '<p class="product-compare-pick__empty">' +
        (getPickSearchQuery() ? "محصولی با این نام یافت نشد." : "محصول دیگری در این دسته برای مقایسه نیست.") +
        "</p>";
      return;
    }
    pickList.innerHTML = result.list.map(peerButtonHtml).join("");
  }

  function openPickModal() {
    var state = loadState();
    if (state.products.length >= MAX) return;
    ensurePickModal();
    if (!pickModal) return;
    pickModal.hidden = false;
    document.body.classList.add("product-compare-pick-open");
    if (pickSearch) {
      pickSearch.value = "";
    }
    renderPickModal(state);
    window.setTimeout(function () {
      if (pickSearch) pickSearch.focus();
    }, 0);
  }

  function closePickModal() {
    if (!pickModal) return;
    pickModal.hidden = true;
    document.body.classList.remove("product-compare-pick-open");
  }

  function compareEndpoints(ids) {
    var q = "ids=" + encodeURIComponent(ids);
    var pretty = (compareUrl || siteUrl + "/product-compare-data").replace(/\/$/, "");
    var fallback = siteUrl + "/index.php?include=product_compare_json&" + q;
    return [pretty + (pretty.indexOf("?") >= 0 ? "&" : "?") + q, fallback];
  }

  function fetchCompareJson(ids) {
    var urls = compareEndpoints(ids);
    var i = 0;
    function next() {
      if (i >= urls.length) {
        return Promise.reject(new Error("compare_fetch_failed"));
      }
      var url = urls[i++];
      return fetch(url, {
        headers: { Accept: "application/json" },
        credentials: "same-origin",
      })
        .then(function (res) {
          var type = (res.headers.get("content-type") || "").toLowerCase();
          if (!res.ok || type.indexOf("json") === -1) {
            return next();
          }
          return res.json().then(function (data) {
            if (!data || !Array.isArray(data.products)) {
              return next();
            }
            return data;
          });
        })
        .catch(function () {
          return next();
        });
    }
    return next();
  }

  function openDrawer() {
    var state = loadState();
    if (state.products.length < 1 || !drawer || !matrixEl) return;
    drawer.hidden = false;
    document.body.classList.add("product-compare-open");
    matrixEl.innerHTML = '<p class="product-compare-drawer__loading">در حال بارگذاری…</p>';
    renderPeers();
    closePickModal();

    var ids = state.products
      .map(function (p) {
        return p.id;
      })
      .join(",");
    fetchCompareJson(ids)
      .then(function (data) {
        var byId = {};
        data.products.forEach(function (p) {
          byId[p.id] = p;
        });
        var ordered = state.products
          .map(function (p) {
            var full = byId[p.id];
            if (full) return full;
            return {
              id: p.id,
              title: p.title,
              image: p.image,
              details: [],
            };
          })
          .filter(Boolean);
        if (!ordered.length) {
          matrixEl.innerHTML = '<p class="product-compare-drawer__empty">خطا در دریافت مشخصات.</p>';
          return;
        }
        matrixEl.innerHTML = buildMatrix(ordered);
        renderPeers();
      })
      .catch(function () {
        var fallback = state.products.map(function (p) {
          return { id: p.id, title: p.title, image: p.image, details: [] };
        });
        matrixEl.innerHTML = buildMatrix(fallback);
        renderPeers();
      });
  }

  function closeDrawer() {
    closePickModal();
    if (!drawer) return;
    drawer.hidden = true;
    document.body.classList.remove("product-compare-open");
  }

  function addPeerFromButton(btn) {
    var state = loadState();
    var product = {
      id: parseInt(btn.getAttribute("data-compare-add-peer") || "0", 10),
      title: btn.getAttribute("data-title") || "",
      image: btn.getAttribute("data-image") || "",
      company: normalizeCompany(btn.getAttribute("data-company") || ""),
      category: (btn.getAttribute("data-category") || "").trim(),
    };
    var check = canAdd(state, product);
    if (!check.ok || check.exists) {
      setHint(check.reason || "");
      return;
    }
    state.products.push(product);
    saveState(state);
    setHint("");
    renderBar(state);
    syncToggle(state);
    closePickModal();
    openDrawer();
  }

  toggles.forEach(function (btn) {
    btn.addEventListener("click", function (e) {
      e.preventDefault();
      addCurrent(btn);
    });
  });

  if (clearBtn) {
    clearBtn.addEventListener("click", function () {
      clearAll();
    });
  }
  if (openBtn) {
    openBtn.addEventListener("click", function () {
      openDrawer();
    });
  }
  if (bar) {
    bar.addEventListener("click", function (e) {
      var t = e.target.closest("[data-compare-remove]");
      if (!t) return;
      removeId(parseInt(t.getAttribute("data-compare-remove"), 10));
    });
  }
  if (drawer) {
    drawer.addEventListener("click", function (e) {
      if (e.target.closest("[data-compare-close]")) {
        closeDrawer();
        return;
      }
      if (e.target.closest("[data-compare-open-pick]")) {
        openPickModal();
        return;
      }
      var removeBtn = e.target.closest("[data-compare-remove]");
      if (removeBtn) {
        removeId(parseInt(removeBtn.getAttribute("data-compare-remove"), 10));
        return;
      }
    });
  }
  document.addEventListener("keydown", function (e) {
    if (e.key !== "Escape") return;
    if (pickModal && !pickModal.hidden) {
      closePickModal();
      return;
    }
    if (drawer && !drawer.hidden) closeDrawer();
  });

  var initial = loadState();
  renderBar(initial);
  syncToggle(initial);
})();