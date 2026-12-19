import { S as Swiper, N as Navigation } from "./navigation.js";

const FILE_URL = (window.__SHOWROOM_FILE_URL || "").replace(/\/$/, "");
const SITE_URL = (window.__SHOWROOM_SITE_URL || "").replace(/\/$/, "");
const TEMPLATE_URL = (window.__SHOWROOM_TEMPLATE_URL || "").replace(/\/$/, "");
const DIR_ICON = TEMPLATE_URL + "/images/icon/icon_directions.png";

function parseShowrooms() {
  const el = document.getElementById("showroomsData");
  if (!el) return [];
  try {
    const data = JSON.parse(el.textContent || "[]");
    return Array.isArray(data) ? data : [];
  } catch (_) {
    return [];
  }
}

function escapeHtml(str) {
  return String(str ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

function thumbUrl(uuid, size = 600) {
  if (!uuid) return "";
  return `${FILE_URL}/thumb/${uuid}/${size}`;
}

function productUrl(id) {
  return `${SITE_URL}/product/${id}`;
}

function productShowTarget(product) {
  const outLink = String(product?.out_link || "").trim();
  if (outLink && !/^\s*(javascript|data|vbscript):/i.test(outLink)) {
    return { href: outLink, external: true };
  }
  return { href: productUrl(product?.id), external: false };
}

const page = document.querySelector(".showroom-page");
const pageSize = Math.max(1, parseInt(page?.dataset.pageSize || "6", 10) || 6);
const showrooms = parseShowrooms();
const showroomMap = new Map(showrooms.map((item) => [String(item.id), item]));

const detailSection = document.getElementById("showroomDetail");
const detailTitle = document.getElementById("showroom-detail-title");
const detailInfo = document.getElementById("showroomDetailInfo");
const detailActions = document.getElementById("showroomDetailActions");
const productsSection = document.getElementById("showroomProducts");
const productsTitle = document.getElementById("showroom-products-title");
const sliderCar = document.getElementById("showroomSliderCar");
const productTabs = document.getElementById("showroomProductTabs");
const sliderInfo = document.getElementById("showroomSliderInfo");
const productsEmpty = document.getElementById("showroomProductsEmpty");
const loadMoreBtn = document.getElementById("showroomLoadMore");
const galleryModal = document.getElementById("showroomGalleryModal");
const galleryRoot = galleryModal?.querySelector(".pgallery") || null;
const galleryThumbs = document.getElementById("showroomGalleryThumbs");
const galleryTabs = document.getElementById("showroomGalleryTabs");
const galleryTitle = document.getElementById("showroomGalleryTitle");

const titleEl = document.getElementById("product_slider_title");
const descEl = document.getElementById("product_slider_desc");
const linkEl = document.getElementById("product_slider_link");
const link2El = document.getElementById("product_slider_link2");

let visibleCount = pageSize;
let activeShowroomId = null;
let galleryKeyHandler = null;

function updateLoadMore() {
  if (!loadMoreBtn) return;
  const cards = document.querySelectorAll(".showroom-card");
  const hiddenLeft = Array.from(cards).some((card) => card.classList.contains("is-hidden"));
  loadMoreBtn.hidden = !hiddenLeft;
}

function revealCards() {
  document.querySelectorAll(".showroom-card").forEach((card, index) => {
    card.classList.toggle("is-hidden", index >= visibleCount);
  });
  updateLoadMore();
}

function setActiveCard(id) {
  document.querySelectorAll(".showroom-card").forEach((card) => {
    card.classList.toggle("is-active", card.dataset.showroomId === String(id));
  });
}

function getGalleryPayload(showroom) {
  const gallery = showroom?.gallery && typeof showroom.gallery === "object" ? showroom.gallery : null;
  if (!gallery) {
    return { images: [], videos: [], hasItems: false };
  }
  const images = Array.isArray(gallery.images)
    ? gallery.images.map((id) => String(id || "").trim()).filter(Boolean)
    : [];
  const videos = Array.isArray(gallery.videos)
    ? gallery.videos
        .map((item) => {
          if (!item) return null;
          if (typeof item === "string") {
            const src = item.trim();
            return src ? { src, uuid: "" } : null;
          }
          const src = String(item.src || "").trim();
          if (!src) return null;
          return { src, uuid: String(item.uuid || "").trim() };
        })
        .filter(Boolean)
    : [];
  // Show gallery CTA only when at least one image or playable video exists
  return { images, videos, hasItems: images.length > 0 || videos.length > 0 };
}

function closeGalleryModal() {
  if (!galleryModal) return;
  const mainVideo = galleryRoot?.querySelector("[data-pgallery-main-video]");
  if (mainVideo) {
    try {
      mainVideo.pause();
    } catch (_) {}
    mainVideo.removeAttribute("src");
  }
  galleryModal.hidden = true;
  document.body.classList.remove("showroom-gallery-open");
  if (galleryKeyHandler) {
    document.removeEventListener("keydown", galleryKeyHandler);
    galleryKeyHandler = null;
  }
}

function openGalleryModal(showroom) {
  if (!galleryModal || !galleryRoot || !galleryThumbs || !galleryTabs) return;
  const { images, videos, hasItems } = getGalleryPayload(showroom);
  if (!hasItems) return;

  if (galleryTitle) {
    galleryTitle.textContent = showroom.title ? `گالری ${showroom.title}` : "گالری";
  }

  const tabImages = galleryTabs.querySelector('[data-pgallery-tab="images"]');
  const tabVideos = galleryTabs.querySelector('[data-pgallery-tab="videos"]');
  if (tabImages) tabImages.hidden = images.length === 0;
  if (tabVideos) tabVideos.hidden = videos.length === 0;

  const imageThumbs = images
    .map((uuid, index) => {
      const src1200 = escapeHtml(thumbUrl(uuid, 1200));
      const src1600 = escapeHtml(thumbUrl(uuid, 1600));
      const src400 = escapeHtml(thumbUrl(uuid, 400));
      const caption = escapeHtml(`تصویر ${index + 1}`);
      return `<button type="button" class="pgallery__thumb" data-pgallery-thumb="1" data-tab="images" data-type="image" data-src="${src1200}" data-full="${src1600}" data-thumb="${src400}" data-caption="${caption}" aria-label="${caption}">
        <img class="pgallery__thumb-media" src="${src400}" alt="${caption}" loading="lazy" decoding="async">
      </button>`;
    })
    .join("");

  const videoThumbs = videos
    .map((video, index) => {
      const src = escapeHtml(video.src);
      const caption = escapeHtml(`ویدیو ${index + 1}`);
      return `<button type="button" class="pgallery__thumb" data-pgallery-thumb="1" data-tab="videos" data-type="video" data-src="${src}" data-full="${src}" data-caption="${caption}" aria-label="${caption}">
        <video class="pgallery__thumb-media" muted playsinline preload="metadata" src="${src}"></video>
      </button>`;
    })
    .join("");

  galleryThumbs.innerHTML = imageThumbs + videoThumbs;

  galleryModal.hidden = false;
  document.body.classList.add("showroom-gallery-open");

  const init = () => {
    if (typeof window.initBahmanPGallery === "function") {
      window.initBahmanPGallery(galleryRoot);
    }
  };
  // product-gallery.js is defer — wait until it exposes the init helper
  if (typeof window.initBahmanPGallery === "function") init();
  else window.setTimeout(init, 50);

  if (galleryKeyHandler) document.removeEventListener("keydown", galleryKeyHandler);
  galleryKeyHandler = (event) => {
    if (event.key === "Escape") closeGalleryModal();
  };
  document.addEventListener("keydown", galleryKeyHandler);
}

function renderDetail(showroom) {
  if (!detailSection || !detailTitle || !detailInfo || !detailActions) return;

  detailTitle.textContent = showroom.title || "";

  const specHtml = String(showroom.spec || "").trim();
  if (specHtml) {
    detailInfo.innerHTML = `<div class="showroom-spec">${specHtml}</div>`;
  } else {
    detailInfo.innerHTML = "";
  }

  const actions = [];
  const { hasItems: hasGallery } = getGalleryPayload(showroom);
  if (hasGallery) {
    actions.push(
      `<button type="button" class="showroom-btn showroom-btn--gallery" data-showroom-gallery="${escapeHtml(String(showroom.id))}">گالری</button>`
    );
  }

  (showroom.routes || []).forEach((route, index) => {
    if (!route?.href) return;
    const label = route.title || "لینک";
    const isMap = /مسیریابی|نقشه|مسیر/u.test(label) || /maps\.|goo\.gl|neshan|waze/i.test(route.href);
    const btnClass =
      index === 0 && !isMap && !hasGallery
        ? "showroom-btn showroom-btn--primary"
        : "showroom-btn showroom-btn--outline";
    const icon = isMap
      ? `<img class="showroom-btn__icon" src="${escapeHtml(DIR_ICON)}" alt="" width="18" height="18">`
      : "";
    actions.push(
      `<a class="${btnClass}" href="${escapeHtml(route.href)}" target="_blank" rel="noopener noreferrer">
        ${escapeHtml(label)}
        ${icon}
      </a>`
    );
  });
  detailActions.innerHTML = actions.join("");
  detailSection.hidden = false;
}

function bindGalleryUi() {
  if (detailActions && detailActions.dataset.galleryBound !== "1") {
    detailActions.dataset.galleryBound = "1";
    detailActions.addEventListener("click", (event) => {
      const btn = event.target.closest("[data-showroom-gallery]");
      if (!btn) return;
      event.preventDefault();
      const id = btn.getAttribute("data-showroom-gallery");
      const showroom = showroomMap.get(String(id));
      if (showroom) openGalleryModal(showroom);
    });
  }

  if (galleryModal && galleryModal.dataset.closeBound !== "1") {
    galleryModal.dataset.closeBound = "1";
    galleryModal.addEventListener("click", (event) => {
      if (event.target.closest("[data-showroom-gallery-close]")) {
        event.preventDefault();
        closeGalleryModal();
      }
    });
  }
}

function slideCount(el) {
  return el.querySelectorAll(".swiper-wrapper > .swiper-slide").length;
}

function updateProductInfo(swiper) {
  let slide = swiper.slides?.[swiper.activeIndex];
  if (!slide || !slide.querySelector?.("img")) {
    slide = swiper.el?.querySelector(".swiper-slide-active");
  }
  if (!slide) return;
  const img = slide.querySelector("img");
  if (!img) return;

  const title = img.dataset.title || "";
  const showLink = (img.dataset.showLink || "").trim();
  const externalLink = img.dataset.outLink === "1";

  if (sliderInfo) sliderInfo.classList.remove("show");
  window.setTimeout(() => {
    if (titleEl) titleEl.textContent = title;
    if (descEl) {
      descEl.textContent = "";
      descEl.style.display = "none";
    }
    if (linkEl) {
      if (showLink) {
        linkEl.href = showLink;
        if (externalLink) {
          linkEl.target = "_blank";
          linkEl.rel = "noopener noreferrer";
        } else {
          linkEl.removeAttribute("target");
          linkEl.removeAttribute("rel");
        }
        linkEl.style.display = "flex";
      } else {
        linkEl.href = "#";
        linkEl.removeAttribute("target");
        linkEl.removeAttribute("rel");
        linkEl.style.display = "none";
      }
    }
    if (link2El) {
      link2El.href = "#";
      link2El.style.display = "none";
    }
    if (sliderInfo) sliderInfo.classList.add("show");
  }, 200);
}

function onSlideClick(event, swiper) {
  const slide = event.target.closest(".swiper-slide");
  if (!slide) return;
  if (slide.classList.contains("swiper-slide-active")) {
    const img = slide.querySelector("img");
    const href = img?.dataset.showLink?.trim();
    if (!href) return;
    if (img?.dataset.outLink === "1") {
      window.open(href, "_blank", "noopener,noreferrer");
    } else {
      window.location.href = href;
    }
    return;
  }
  const index = parseInt(slide.getAttribute("data-swiper-slide-index"), 10);
  if (Number.isNaN(index)) return;
  const current = swiper.realIndex;
  if (index === current) return;
  const total = slideCount(swiper.el);
  let delta = index - current;
  if (delta > total / 2) delta -= total;
  if (delta < -total / 2) delta += total;
  if (delta > 0) swiper.slideNext();
  else if (delta < 0) swiper.slidePrev();
}

function destroyCarousels() {
  if (!sliderCar) return;
  sliderCar.querySelectorAll(".carousel-wrap").forEach((wrap) => {
    const slider = wrap.querySelector(".ProductCategory_Slider");
    if (slider?.swiperInstance) {
      try {
        slider.swiperInstance.destroy(true, true);
      } catch (_) {}
      slider.swiperInstance = null;
    }
    wrap.remove();
  });
}

function initSwiper(el) {
  if (!el || el.swiperInstance) return el?.swiperInstance || null;

  const count = slideCount(el);
  if (!count) return null;

  // < 3 products: single centered slide (avoids side peek overflowing the page)
  const canLoop = count >= 3;
  const desktopPerView = canLoop ? 3 : 1;
  const prev = el.querySelector(".prev");
  const next = el.querySelector(".next");

  const instance = new Swiper(el, {
    modules: [Navigation],
    observer: true,
    observeParents: true,
    slidesPerView: desktopPerView,
    centeredSlides: true,
    centerInsufficientSlides: true,
    loop: canLoop,
    loopedSlides: canLoop ? count : undefined,
    slideToClickedSlide: false,
    speed: 750,
    watchOverflow: true,
    navigation: { nextEl: next, prevEl: prev },
    breakpoints: {
      0: { slidesPerView: 1, centeredSlides: true, centerInsufficientSlides: true },
      1420: {
        slidesPerView: desktopPerView,
        centeredSlides: true,
        centerInsufficientSlides: true,
      },
    },
    on: {
      init() {
        if (el.closest(".carousel-wrap")?.classList.contains("active")) {
          updateProductInfo(this);
        }
      },
      slideChange() {
        if (el.closest(".carousel-wrap")?.classList.contains("active")) {
          updateProductInfo(this);
        }
      },
      click(swiper, event) {
        onSlideClick(event, swiper);
      },
    },
  });

  el.swiperInstance = instance;
  return instance;
}

function activateCarousel(pane) {
  if (!pane || !sliderCar) return;
  const slider = pane.querySelector(".ProductCategory_Slider");
  if (!slider) return;

  // Wait until the visible container has a real width (prevents Swiper 16777216 bug)
  const hostWidth = sliderCar.clientWidth || sliderCar.getBoundingClientRect().width;
  if (!hostWidth || hostWidth < 100) {
    window.requestAnimationFrame(() => activateCarousel(pane));
    return;
  }

  const count = slideCount(slider);
  const swiper = initSwiper(slider);
  if (!swiper) return;

  swiper.updateSize();
  swiper.updateSlides();
  swiper.updateProgress();
  swiper.update();

  // Guard against runaway width
  if (slider.clientWidth > window.innerWidth * 2) {
    try {
      swiper.destroy(true, true);
    } catch (_) {}
    slider.swiperInstance = null;
    window.requestAnimationFrame(() => activateCarousel(pane));
    return;
  }

  if (count >= 3 && typeof swiper.slideToLoop === "function") swiper.slideToLoop(0, 0);
  else swiper.slideTo(0, 0);
  updateProductInfo(swiper);
}

function bindProductTabs() {
  const tabs = productTabs?.querySelectorAll("[tab_content_title]") || [];
  const panes = sliderCar?.querySelectorAll("[tab_content_item]") || [];
  tabs.forEach((tab) => {
    if (tab.dataset.bound === "1") return;
    tab.dataset.bound = "1";
    tab.addEventListener("click", () => {
      tabs.forEach((item) => item.classList.remove("active"));
      tab.classList.add("active");
      const key = tab.getAttribute("tab_content_title");
      panes.forEach((pane) => pane.classList.remove("active"));
      const activePane = sliderCar?.querySelector(`[tab_content_item="${key}"]`);
      if (activePane) {
        activePane.classList.add("active");
        window.requestAnimationFrame(() => activateCarousel(activePane));
      }
    });
  });
}

function renderProducts(showroom) {
  if (!productsSection || !productsTitle || !productTabs || !sliderCar || !sliderInfo) return;

  destroyCarousels();
  productsTitle.textContent = `لیست محصولات موجود در ${showroom.title || "نمایشگاه"}`;

  // Tabs = companies that own the selected products
  const companies = Array.isArray(showroom.companies)
    ? showroom.companies
    : Array.isArray(showroom.categories)
      ? showroom.categories
      : [];
  if (!companies.length) {
    productTabs.innerHTML = "";
    if (sliderInfo) sliderInfo.style.display = "none";
    if (productsEmpty) productsEmpty.hidden = false;
    productsSection.hidden = false;
    return;
  }

  if (productsEmpty) productsEmpty.hidden = true;
  if (sliderInfo) sliderInfo.style.display = "";

  productTabs.innerHTML = companies
    .map(
      (company, index) =>
        `<p class="Item${index === 0 ? " active" : ""}" tab_content_title="item${index + 1}">${escapeHtml(company.title)}</p>`
    )
    .join("");

  // Insert carousel-wrap nodes as DIRECT children of .slider_car (same as homepage), before .info
  const frag = document.createDocumentFragment();
  companies.forEach((company, index) => {
    const wrap = document.createElement("div");
    wrap.className = `carousel-wrap${index === 0 ? " active" : ""}`;
    wrap.setAttribute("tab_content_item", `item${index + 1}`);

    const slides = (company.products || [])
      .map((product) => {
        const target = productShowTarget(product);
        return `
        <div class="swiper-slide">
          <div class="Item">
            <img class="image"
              src="${escapeHtml(thumbUrl(product.image, 600))}"
              alt="${escapeHtml(product.title)}"
              data-title="${escapeHtml(product.title)}"
              data-show-link="${escapeHtml(target.href)}"
              data-out-link="${target.external ? "1" : "0"}"
              data-buy-link=""
              data-desc=""
              decoding="async"
              loading="lazy">
          </div>
        </div>`;
      })
      .join("");

    wrap.innerHTML = `
      <div class="swiper ProductCategory_Slider">
        <div class="navigation prev"><i class="icon icon-arrow_right"></i></div>
        <div class="swiper-wrapper">${slides}</div>
        <div class="navigation next"><i class="icon icon-arrow_left"></i></div>
      </div>`;
    frag.appendChild(wrap);
  });

  sliderCar.insertBefore(frag, sliderInfo);
  productsSection.hidden = false;
  bindProductTabs();

  const firstPane = sliderCar.querySelector(".carousel-wrap.active");
  window.requestAnimationFrame(() => {
    window.requestAnimationFrame(() => activateCarousel(firstPane));
  });
}

function selectShowroom(id, { scroll = true } = {}) {
  const showroom = showroomMap.get(String(id));
  if (!showroom) return;

  activeShowroomId = String(id);
  setActiveCard(id);
  renderDetail(showroom);
  renderProducts(showroom);

  if (scroll && detailSection) {
    window.requestAnimationFrame(() => {
      detailSection.scrollIntoView({ behavior: "smooth", block: "start" });
    });
  }
}

function bindCards() {
  document.querySelectorAll("[data-showroom-select]").forEach((btn) => {
    btn.addEventListener("click", (event) => {
      event.preventDefault();
      event.stopPropagation();
      const id = btn.getAttribute("data-showroom-select");
      if (id) selectShowroom(id, { scroll: true });
    });
  });

  document.querySelectorAll(".showroom-card").forEach((card) => {
    card.addEventListener("click", (event) => {
      if (event.target.closest("[data-showroom-select]")) return;
      const id = card.dataset.showroomId;
      if (id) selectShowroom(id, { scroll: true });
    });
  });
}

function bindLoadMore() {
  loadMoreBtn?.addEventListener("click", () => {
    visibleCount += pageSize;
    revealCards();
  });
}

document.addEventListener("DOMContentLoaded", () => {
  revealCards();
  bindCards();
  bindLoadMore();
  bindGalleryUi();

  if (showrooms.length) {
    selectShowroom(showrooms[0].id, { scroll: false });
  }
});
