/*!
 * Repost — library setup
 * Version: 3.0
 * Developer: HideDev — https://hidedev.com
 * Support: https://t.me/hidedevsupport
 */

// Image gallery
function setMediaLoading(el, isLoading) {
  const media = el?.closest?.(".post__media, .post__media-video");

  if (!media) return;

  media.classList.toggle("is-media-loading", isLoading);
}

function setPostMediaSlideOrientation(carousel) {
  const images = carousel.querySelectorAll(".post__media-image");

  images.forEach((image) => {
    const setOrientation = () => {
      const slide = image.closest(".f-carousel__slide");

      if (!slide || !image.naturalWidth || !image.naturalHeight) return;

      const isVertical = image.naturalHeight > image.naturalWidth;
      slide.classList.toggle("is-vertical", isVertical);
      slide.classList.toggle("is-horizontal", !isVertical);

      if (carousel.hasAttribute("data-paired-carousel")) {
        // CSS owns the paired layout widths so desktop stays two-up and mobile stays swipeable.
        return;
      }

      if (isVertical) {
        const carouselHeight = carousel.getBoundingClientRect().height || 340;
        const slideWidth = Math.round(
          (carouselHeight * image.naturalWidth) / image.naturalHeight,
        );
        slide.style.setProperty("--f-carousel-slide-width", `${slideWidth}px`);
      } else {
        slide.style.setProperty("--f-carousel-slide-width", "100%");
      }
    };

    if (image.complete) {
      setOrientation();
    } else {
      image.addEventListener("load", setOrientation, { once: true });
    }
  });
}
function initPlayerSwipeGuards(carousel) {
  carousel.querySelectorAll(".post__media-player-slide").forEach((slide) => {
    slide.style.setProperty("--f-carousel-slide-width", "100%");
    slide.style.height = "100%";
    slide.style.minHeight = "0";
    slide.style.maxHeight = "none";

    if (slide.querySelector(".post__media-player-guard")) return;

    const guard = document.createElement("div");
    guard.className = "post__media-player-guard";
    guard.setAttribute("aria-hidden", "true");
    slide.appendChild(guard);

    let startX = 0;
    let startY = 0;
    let isDragging = false;

    guard.addEventListener("pointerdown", (event) => {
      startX = event.clientX;
      startY = event.clientY;
      isDragging = false;
      guard.classList.remove("is-hidden");
      guard.setPointerCapture?.(event.pointerId);
    });

    guard.addEventListener("pointermove", (event) => {
      if (
        Math.abs(event.clientX - startX) > 8 ||
        Math.abs(event.clientY - startY) > 8
      ) {
        isDragging = true;
      }
    });

    guard.addEventListener("click", (event) => {
      event.preventDefault();
      event.stopPropagation();

      if (isDragging) return;

      guard.classList.add("is-hidden");

      const target = document.elementFromPoint(event.clientX, event.clientY);
      target?.dispatchEvent(
        new MouseEvent("click", {
          bubbles: true,
          cancelable: true,
          clientX: event.clientX,
          clientY: event.clientY,
        }),
      );
    });
  });
}

function fitPlayerjsElement(el) {
  el.style.width = "100%";
  el.style.height = "100%";
  el.style.minHeight = "0";
  el.style.maxHeight = "none";

  el.querySelectorAll("iframe, video, object, embed").forEach((media) => {
    media.style.width = "100%";
    media.style.height = "100%";
    media.style.minHeight = "0";
    media.style.maxHeight = "none";
  });

  [...el.children].forEach((child) => {
    child.style.width = "100%";
    child.style.height = "100%";
    child.style.minHeight = "0";
    child.style.maxHeight = "none";
  });
}

function hideMediaLoader(el) {
  window.setTimeout(() => setMediaLoading(el, false), 250);
}

function resetPlayerSwipeGuards(carousel) {
  carousel.querySelectorAll(".post__media-player-guard").forEach((guard) => {
    guard.classList.remove("is-hidden");
  });
}

function initFancyCarousels() {
  if (typeof Carousel === "undefined") return;

  document.querySelectorAll("[data-fancy-carousel]").forEach((carousel) => {
    if (carousel.dataset.fancyCarouselInit) return;

    carousel.dataset.fancyCarouselInit = "pending";

    setPostMediaSlideOrientation(carousel);
    initPlayerSwipeGuards(carousel);

    const carouselInstance = Carousel(carousel, {
      center: false,
      fill: false,
      infinite: false,
      slidesPerPage: "auto",
      transition: "tween",
      tween: {
        friction: 20,
        tension: 180,
      },
    });

    carouselInstance.on("change", () => resetPlayerSwipeGuards(carousel));
    carouselInstance.init();

    // Repost media navigation controls are rendered in _media.blade.php.
    // Connect their explicit buttons to the Fancyapps Carousel instance.
    carousel.querySelectorAll("[data-carousel-go-prev]").forEach((button) => {
      if (button.dataset.carouselControlInit) return;
      button.addEventListener("click", (event) => {
        event.preventDefault();
        event.stopPropagation();
        carouselInstance.prev();
      });
      button.dataset.carouselControlInit = "true";
    });

    carousel.querySelectorAll("[data-carousel-go-next]").forEach((button) => {
      if (button.dataset.carouselControlInit) return;
      button.addEventListener("click", (event) => {
        event.preventDefault();
        event.stopPropagation();
        carouselInstance.next();
      });
      button.dataset.carouselControlInit = "true";
    });

    carousel.dataset.fancyCarouselInit = "true";

    if (!carousel.querySelector("[data-player-url]")) {
      hideMediaLoader(carousel);
    }
  });
}

function initFancybox() {
  if (typeof Fancybox === "undefined" || document.body.dataset.fancyboxInit)
    return;

  const syncPanorama = (instance) => window.ografiPanoramaToolbar?.(instance);
  const on = {
    ready: syncPanorama,
    "Carousel.ready Carousel.change Carousel.contentReady": syncPanorama
  };
  Fancybox.bind("[data-fancybox]:not([data-post-image-group])", { on });
  Fancybox.bind("[data-fancybox][data-post-image-group]", { Hash: false, on });
  document.body.dataset.fancyboxInit = "true";
}

const fancyAssetPromises = {};
function loadFancyAsset(name) {
  const src = window.ografiFancyAssets?.[name];
  if (!src) return Promise.resolve();
  if (!fancyAssetPromises[name]) {
    fancyAssetPromises[name] = new Promise((resolve, reject) => {
      const script = document.createElement("script");
      script.src = src;
      script.async = true;
      script.onload = resolve;
      script.onerror = () => {
        delete fancyAssetPromises[name];
        script.remove();
        reject(new Error("Gallery asset unavailable"));
      };
      document.head.append(script);
    });
  }
  return fancyAssetPromises[name];
}

// Yazı görselleri: tıklayınca ham dosyayı açmak yerine ön izleme (Fancybox) göster.
// href değişmez; Ctrl/Cmd/Shift tıklaması ve sansürlü görseller eskisi gibi çalışır.
function enableImagePreview() {
  if (document.body.dataset.imagePreviewInit) return;
  document.body.dataset.imagePreviewInit = "true";
  document.addEventListener("click", (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const link = event.target instanceof Element ? event.target.closest("a[data-post-image-group]:not([data-fancybox])") : null;
    if (!link || link.hasAttribute("data-sansur-gizli")) return;
    if (link.closest('[data-adult-hidden="true"]') || link.closest(".sansur, .post__censored")) return;
    link.dataset.fancybox = link.dataset.postImageGroup;
  }, true);
}

function initFancyapp() {
  enableImagePreview();
  if (!window.ografiFancyAssets) {
    initFancyCarousels();
    initFancybox();
    return;
  }
  const scan = () => {
    if (document.querySelector('[data-fancy-carousel]:not([data-fancy-carousel-init])')) {
      loadFancyAsset("carousel").then(initFancyCarousels).catch(() => {});
    }
  };
  scan();
  new MutationObserver(scan).observe(document.body, {childList:true, subtree:true});
  document.addEventListener("click", event => {
    const link = event.target instanceof Element ? event.target.closest("a[data-fancybox]") : null;
    if (!link || document.body.dataset.fancyboxInit || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    // Do not bypass the existing adult-media overlay.
    if (link.closest('[data-adult-hidden="true"]') || link.closest('.sansur')) return;
    event.preventDefault();
    if (link.dataset.fancyLoading) return;
    link.dataset.fancyLoading = "1";
    loadFancyAsset("fancybox").then(() => {
      initFancybox();
      if (link.isConnected) link.click();
    }).catch(() => {
      if (link.isConnected) window.location.assign(link.href);
    }).finally(() => delete link.dataset.fancyLoading);
  });
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initFancyapp);
} else {
  initFancyapp();
}

// Bootstrap popovers
const popoverTriggerList = document.querySelectorAll(
  '[data-bs-toggle="popover"]',
);
const popoverList =
  typeof bootstrap !== "undefined" && bootstrap.Popover
    ? [...popoverTriggerList].map(
        (popoverTriggerEl) => new bootstrap.Popover(popoverTriggerEl),
      )
    : [];

// Bootstrap tooltips
const tooltipTriggerList = document.querySelectorAll(
  '[data-bs-toggle="tooltip"]',
);
const tooltipList =
  typeof bootstrap !== "undefined" && bootstrap.Tooltip
    ? [...tooltipTriggerList].map(
        (tooltipTriggerEl) => new bootstrap.Tooltip(tooltipTriggerEl),
      )
    : [];

// PlayerJS
let playerjsLoader;

function loadPlayerjs(src) {
  if (typeof Playerjs !== "undefined") {
    return Promise.resolve();
  }

  if (!src) {
    return Promise.reject(new Error("Playerjs script URL is not set"));
  }

  if (playerjsLoader) return playerjsLoader;

  playerjsLoader = new Promise((resolve, reject) => {
    const script = document.createElement("script");

    script.src = src;
    script.async = true;
    script.dataset.playerjsLoader = "";
    script.addEventListener(
      "load",
      () =>
        typeof Playerjs !== "undefined"
          ? resolve()
          : reject(new Error("Playerjs is unavailable")),
      { once: true },
    );
    script.addEventListener(
      "error",
      () => reject(new Error("Playerjs failed to load")),
      { once: true },
    );
    document.head.append(script);
  });

  return playerjsLoader;
}

// YouTube bağlantıları PlayerJS yerine çerezsiz (youtube-nocookie.com) iframe ile açılır;
// böylece sayfa yüklenirken www.youtube.com üçüncü taraf çerezleri oluşmaz.
function youtubeVideoId(url) {
  try {
    const parsed = new URL(url, window.location.href);
    const host = parsed.hostname.replace(/^(www\.|m\.)/, "");
    let id = "";
    if (host === "youtu.be") id = parsed.pathname.slice(1).split("/")[0];
    else if (host === "youtube.com" || host === "youtube-nocookie.com" || host === "music.youtube.com") {
      id = parsed.searchParams.get("v") || (parsed.pathname.match(/^\/(?:embed|shorts|live|v)\/([^/?#]+)/) || [])[1] || "";
    }
    return /^[\w-]{11}$/.test(id) ? id : "";
  } catch (_) {
    return "";
  }
}

function initYoutubeEmbed(el, id, autoplay = false) {
  el.dataset.playerInit = "true";
  const slot = el.querySelector(".post__media-player-slide") || el;
  const iframe = document.createElement("iframe");
  iframe.src = `https://www.youtube-nocookie.com/embed/${id}?rel=0&playsinline=1${autoplay ? "&autoplay=1" : ""}`;
  iframe.title = "YouTube video oynatıcısı";
    iframe.allow = "accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share";
  iframe.allowFullscreen = true;
  iframe.referrerPolicy = "strict-origin-when-cross-origin";
  iframe.style.cssText = "display:block;width:100%;height:auto;aspect-ratio:16/9;max-height:72vh;border:0;background:#000;";
  iframe.addEventListener("load", () => hideMediaLoader(el), { once: true });
  slot.append(iframe);
  window.setTimeout(() => hideMediaLoader(el), 1500);
}

// Harici videolar (YouTube, Wikimedia vb.) sayfa açılırken yüklenmez: önce yalnızca bir
// "oynat" kapağı gösterilir, oynatıcı tıklanınca kurulur. Böylece açılışta üçüncü taraf
// çerezi oluşmaz ve uzak sunuculara (ör. upload.wikimedia.org 429) istek gitmez.
function ensureVideoFacadeStyles() {
  if (document.getElementById("ografi-video-facade-css")) return;
  const style = document.createElement("style");
  style.id = "ografi-video-facade-css";
  style.textContent = `
.ografi-video-facade{position:relative;display:flex;align-items:center;justify-content:center;width:100%;aspect-ratio:16/9;max-height:72vh;padding:0;border:0;border-radius:inherit;background:#000 center/cover no-repeat;cursor:pointer;color:#fff}
.ografi-video-facade::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,transparent 55%,rgba(0,0,0,.35));pointer-events:none}
.ografi-video-facade__btn{position:relative;z-index:1;display:grid;place-items:center;width:68px;height:68px;border-radius:50%;background:rgba(0,0,0,.6);box-shadow:0 4px 18px rgba(0,0,0,.35);transition:transform .2s cubic-bezier(.34,1.56,.64,1),background .2s}
.ografi-video-facade:hover .ografi-video-facade__btn,.ografi-video-facade:focus-visible .ografi-video-facade__btn{transform:scale(1.08);background:rgba(0,0,0,.78)}
.ografi-video-facade:focus-visible{outline:3px solid #fff;outline-offset:-3px}
.ografi-video-facade svg{width:30px;height:30px;margin-left:4px;fill:currentColor}`;
  document.head.append(style);
}

function renderVideoFacade(el, onPlay) {
  if (el.querySelector(".ografi-video-facade")) return;
  ensureVideoFacadeStyles();
  const slot = el.querySelector(".post__media-player-slide") || el;
  const youtubeId = youtubeVideoId((el.dataset.playerUrl || "").trim());
  const poster = el.dataset.playerPoster || (youtubeId ? `https://i.ytimg.com/vi/${youtubeId}/hqdefault.jpg` : "");

  const button = document.createElement("button");
  button.type = "button";
  button.className = "ografi-video-facade";
  button.setAttribute("aria-label", youtubeId ? "YouTube videosunu oynat" : "Videoyu oynat");
  if (poster) button.style.backgroundImage = `url("${poster.replace(/"/g, "%22")}")`;
  button.innerHTML = '<span class="ografi-video-facade__btn" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 5.96v12.08a1.2 1.2 0 0 0 1.83 1.02l9.73-6.04a1.2 1.2 0 0 0 0-2.04L7.83 4.94A1.2 1.2 0 0 0 6 5.96z"/></svg></span>';
  button.addEventListener("click", (event) => {
    event.preventDefault();
    event.stopPropagation();
    button.remove();
    setMediaLoading(el, true);
    onPlay();
  }, { once: true });

  slot.append(button);
  hideMediaLoader(el);
}

async function startPlayerjs(el) {
  const url = (el.dataset.playerUrl || "").trim();
  if (!url || !el.isConnected || el.dataset.playerInit) return;

  try {
    await loadPlayerjs(el.dataset.playerScript);
  } catch (error) {
    console.error(error);
    hideMediaLoader(el);
    return;
  }

  if (!el.id) {
    el.id = `playerjs-${Math.random().toString(36).slice(2)}`;
  }

  // Kullanıcı oynat'a bastığı için video kendiliğinden başlar.
  const options = { id: el.id, file: url, width: "100%", height: "100%", autoplay: 1 };
  if (el.dataset.playerPoster) options.poster = el.dataset.playerPoster;
  el.dataset.playerInit = "true";
  try {
    new Playerjs(options);
  } catch (error) {
    delete el.dataset.playerInit;
    hideMediaLoader(el);
    console.error("PlayerJS initialization failed", error);
    return;
  }
  fitPlayerjsElement(el);
  requestAnimationFrame(() => fitPlayerjsElement(el));
  window.setTimeout(() => {
    fitPlayerjsElement(el);
    hideMediaLoader(el);
  }, 300);
}

function initPlayerjs() {
  document.querySelectorAll("[data-player-url]").forEach((el) => {
    // Sansürlü video açılana kadar kapak da gösterilmez; açılınca MutationObserver yeniden çağırır.
    if (el.dataset.playerInit || el.querySelector("[data-censored]")) return;
    const url = (el.dataset.playerUrl || "").trim();
    if (!url) return;

    renderVideoFacade(el, () => {
      const id = youtubeVideoId(url);
      if (id) {
        initYoutubeEmbed(el, id, true);
      } else {
        startPlayerjs(el);
      }
    });
  });
}

function startPostPlayers() {
  initPlayerjs();
  let pending = false;
  new MutationObserver(records => {
    if (pending || !records.some(record =>
      [...record.addedNodes].some(node => node instanceof Element &&
        (node.matches("[data-player-url]:not([data-player-init])") ||
         node.querySelector("[data-player-url]:not([data-player-init])"))) ||
      [...record.removedNodes].some(node => node instanceof Element && node.matches("[data-censored]"))
    )) return;
    pending = true;
    requestAnimationFrame(() => {
      pending = false;
      initPlayerjs();
    });
  }).observe(document.body, {childList: true, subtree: true});
}
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", startPostPlayers, {once: true});
} else {
  startPostPlayers();
}

// Reuse the existing validated post-cover upload, including dynamically opened composers.
document.addEventListener("click", event => {
  const button = event.target.closest?.("[data-video-cover-pick]");
  if (!button) return;
  const composer = button.closest(".post-create-simple");
  composer?.querySelector("[data-post-cover-input]")?.click();
});
document.addEventListener("change", event => {
  const input = event.target;
  if (!input.matches?.("[data-post-cover-input]")) return;
  const status = input.closest(".post-create-simple")?.querySelector("[data-video-cover-status]");
  if (status) status.textContent = input.files?.[0]?.name || "İsteğe bağlı · JPG, PNG, WebP veya GIF";
});

// Respect the player's existing fullscreen button. Never request fullscreen on play.
(() => {
  const mobile = window.matchMedia("(pointer: coarse) and (hover: none)");
  const selector = ".post-uploaded-video, .medya.video, [data-player-url]";
  let lockedFor = null;
  let pendingFor = null;
  const fullscreen = () => document.fullscreenElement || document.webkitFullscreenElement;
  function unlock() {
    if (!lockedFor) return;
    lockedFor = null;
    try { screen.orientation?.unlock?.(); } catch (_) {}
  }
  async function fullscreenChanged() {
    const target = fullscreen();
    if (lockedFor && lockedFor !== target) unlock();
    if (!target || !mobile.matches || !screen.orientation?.lock ||
        lockedFor === target || pendingFor === target) return;
    const video = target instanceof HTMLVideoElement ? target : target.querySelector("video");
    if (!video || !video.closest(selector) || video.videoHeight <= 0 ||
        video.videoWidth <= video.videoHeight || video.closest("[data-sansur-gizli]")) return;
    pendingFor = target;
    try {
      await screen.orientation.lock("landscape");
      if (fullscreen() === target) lockedFor = target;
      else if (!fullscreen()) screen.orientation.unlock?.();
    } catch (_) {
      // Unsupported browsers continue using their native fullscreen player.
    } finally {
      if (pendingFor === target) pendingFor = null;
    }
  }
  document.addEventListener("fullscreenchange", fullscreenChanged);
  document.addEventListener("webkitfullscreenchange", fullscreenChanged);
  // Metadata may arrive after the user presses fullscreen.
  document.addEventListener("loadedmetadata", event => {
    const target = fullscreen();
    if (target && (target === event.target || target.contains(event.target))) fullscreenChanged();
  }, true);
})();

// Select2
if (typeof jQuery !== "undefined" && jQuery.fn?.select2) {
  jQuery(".js-addpost-categories").each(function () {
    const $categorySelect = jQuery(this);

    if ($categorySelect.hasClass("select2-hidden-accessible")) return;

    $categorySelect.select2({
      width: "auto",
      multiple: true,
      maximumSelectionLength:
        Number($categorySelect.data("maximum-selection-length")) || 3,
      closeOnSelect: false,
      placeholder: "Select a channel",
      templateResult: formatCategory,
      templateSelection: formatCategorySelection,
      escapeMarkup: (markup) => markup,
      language: {
        noResults: () => "No channels found",
        searching: () => "Searching…",
        maximumSelected: ({ maximum }) =>
          `You can select up to ${maximum} categories`,
        removeItem: () => "Remove",
        removeAllItems: () => "Remove all",
      },
    });

    const syncCategorySearchWidth = () => {
      const container = $categorySelect.next(".select2-container")[0];
      const searchField = container?.querySelector(".select2-search__field");
      const searchWrapper = container?.querySelector(".select2-search--inline");
      const hasSelection = ($categorySelect.val() || []).length > 0;

      if (!searchField || !searchWrapper) return;

      searchField.style.setProperty(
        "width",
        hasSelection ? "0px" : "103px",
        "important",
      );
      searchField.style.setProperty(
        "min-width",
        hasSelection ? "0px" : "103px",
        "important",
      );
      searchWrapper.style.setProperty("width", "auto", "important");
      searchWrapper.style.setProperty("min-width", "0px", "important");
    };

    $categorySelect.on(
      "change.addpostCategories select2:open select2:close",
      () => {
        window.requestAnimationFrame(syncCategorySearchWidth);
      },
    );

    syncCategorySearchWidth();
  });
}

function formatCategory(data) {
  if (!data.id) return data.text;

  if (data.id === "0") {
    return `<div class="addpost__category-blog">My blog</div>`;
  }

  const $el = jQuery(data.element);
  const icon = $el.data("icon");
  const count = $el.data("count");
  const name = data.text;

  return `
<div class="addpost__category">
${
  icon
    ? `<img src="${icon}" alt="${name}">`
    : `<span class="addpost__category-placeholder" aria-hidden="true">
           <svg width="16" height="16">
               <use href="#image"></use>
           </svg>
       </span>`
}
<div class="addpost__category-info">
<span>${name}</span>
<p>${count} posts</p>
</div>
</div>`;
}

function formatCategorySelection(data) {
  if (data.id === "0") return "My blog";

  return data.text;
}

// Tagify
const tagsInput = document.querySelector("#tags");
if (tagsInput && typeof Tagify !== "undefined") {
  new Tagify(tagsInput, {
    delimiters: null,
    originalInputValueFormat: (valuesArr) =>
      valuesArr.map((item) => item.value).join(","),
  });
}


// Post audience: the same icon-only control works in full-page and live composers.
(() => {
  const control = "[data-post-audience-control]";
  const close = (root, restoreFocus = false) => {
    root.querySelector(".post-audience-menu").hidden = true;
    const trigger = root.querySelector("[data-post-audience-trigger]");
    trigger.setAttribute("aria-expanded", "false");
    if (restoreFocus) trigger.focus();
  };
  document.addEventListener("click", event => {
    const root = event.target.closest?.(control);
    document.querySelectorAll(control).forEach(other => { if (other !== root) close(other); });
    if (!root) return;
    const trigger = root.querySelector("[data-post-audience-trigger]");
    const menu = root.querySelector(".post-audience-menu");
    const choice = event.target.closest("[data-post-audience-choice]");
    if (choice) {
      const value = choice.dataset.postAudienceChoice;
      if (!["public", "friends"].includes(value)) return;
      root.querySelector('input[name="audience"]').value = value;
      root.querySelectorAll("[data-audience-icon]").forEach(icon => icon.toggleAttribute("hidden", icon.dataset.audienceIcon !== value));
      root.querySelectorAll("[data-post-audience-choice]").forEach(button => button.setAttribute("aria-pressed", String(button.dataset.postAudienceChoice === value)));
      const label = value === "friends" ? "Arkadaşlar" : "Herkese açık";
      trigger.setAttribute("aria-label", "Görünürlük: " + label);
      trigger.title = label;
      close(root, true);
    } else if (event.target.closest("[data-post-audience-trigger]")) {
      menu.hidden = !menu.hidden;
      trigger.setAttribute("aria-expanded", String(!menu.hidden));
      if (!menu.hidden && event.detail === 0) menu.querySelector('[aria-pressed="true"]')?.focus();
    }
  });
  document.addEventListener("keydown", event => {
    const root = event.target.closest?.(control);
    if (root && event.key === "Escape" && !root.querySelector(".post-audience-menu").hidden) {
      event.preventDefault();
      event.stopPropagation();
      close(root, true);
    }
  }, true);
})();
