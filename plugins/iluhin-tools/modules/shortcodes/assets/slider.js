/*
 * Iluhin Shortcodes: sliders. The track is a native scroll-snap strip (swipe and trackpad come
 * from the browser); this script adds arrows, dots, thumbnails, keyboard, autoplay and the
 * stories view, and pauses video in slides the visitor leaves.
 */
(() => {
  const word = (s) => window.ilusText?.[s] || s; // translated by the page
  const reduce = matchMedia("(prefers-reduced-motion: reduce)");
  const YT_PAUSE = '{"event":"command","func":"pauseVideo","args":""}';

  const pauseMedia = (slide) => {
    if (!slide) return;
    slide.querySelectorAll("video").forEach((v) => v.pause());
    slide.querySelectorAll("iframe").forEach((f) => f.contentWindow?.postMessage(YT_PAUSE, "*"));
  };

  const youtube = (btn) => {
    const f = document.createElement("iframe");
    f.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(btn.dataset.ilusYt)}?autoplay=1&enablejsapi=1&rel=0`;
    f.title = word("Видео YouTube");
    f.allow = "autoplay; encrypted-media; picture-in-picture; fullscreen";
    f.allowFullscreen = true;
    f.className = "ilus-slider__media";
    btn.replaceWith(f);
  };

  const init = (root) => {
    const track = root.querySelector(".ilus-slider__track");
    const frame = root.querySelector(".ilus-slider__frame");
    if (!track) return;
    const slides = [...track.children];
    const n = slides.length;
    const view = root.dataset.view;
    const stories = view === "stories";
    const carousel = view === "carousel";
    const loop = root.dataset.loop === "1";
    const delay = Number(root.dataset.autoplay) || 0;
    const prev = root.querySelector(".ilus-slider__prev");
    const next = root.querySelector(".ilus-slider__next");
    const dots = [...root.querySelectorAll(".ilus-slider__dot")];
    const count = root.querySelector(".ilus-slider__count span");
    const thumbBox = root.querySelector(".ilus-slider__thumbs");
    const thumbs = thumbBox ? [...thumbBox.children] : [];
    const bars = [...root.querySelectorAll(".ilus-slider__bar")];
    const play = root.querySelector(".ilus-slider__play");

    let index = -1;
    let per = 1;
    let pending = -1; // slide a button scroll is heading to; scroll events in between are ignored
    let pendingTimer = 0;
    const state = { user: false, hover: false, focus: false, video: false, yt: false, hold: false, visible: true };

    root.querySelectorAll(".ilus-slider__prev, .ilus-slider__next, .ilus-slider__dots, .ilus-slider__count, .ilus-slider__thumbs, .ilus-slider__play")
      .forEach((el) => { el.hidden = false; });
    root.classList.add("is-ready");
    track.setAttribute("aria-live", delay ? "off" : "polite");

    const maxScroll = () => track.scrollWidth - track.clientWidth;
    const atStart = () => (stories ? index <= 0 : track.scrollLeft <= 2);
    const atEnd = () => (stories ? index >= n - 1 : track.scrollLeft >= maxScroll() - 2);

    /* Autoplay: one timer that remembers the time left when paused. */
    let left = delay;
    let started = 0;
    let timer = 0;
    let running = false;
    const currentVideo = () => (stories ? slides[index]?.querySelector("video") : null);
    // In stories a video moves on when it ends; a YouTube slide waits for a tap.
    const waits = () => stories && (currentVideo() || slides[index]?.dataset.type === "youtube");
    const halt = () => {
      if (!running) return;
      clearTimeout(timer);
      left -= performance.now() - started;
      running = false;
    };
    const run = () => {
      if (running || !delay || waits()) return;
      started = performance.now();
      running = true;
      timer = setTimeout(() => {
        running = false;
        left = delay;
        if (!loop && atEnd()) return;
        step(1);
      }, Math.max(0, left));
    };
    const sync = () => {
      const stop = state.user || state.hover || state.focus || state.video || state.yt || state.hold
        || !state.visible || document.hidden || reduce.matches;
      root.classList.toggle("is-paused", stop);
      if (stop) halt(); else run();
    };

    const updateArrows = () => {
      if (loop) return;
      if (prev) prev.disabled = atStart();
      if (next) next.disabled = atEnd();
    };

    /* Stories: bars before the current one are full, the current one fills over the interval (or follows the video). */
    const updateBars = () => {
      bars.forEach((b, k) => {
        b.classList.toggle("is-done", k < index);
        b.classList.remove("is-current", "is-static");
        b.firstElementChild.style.width = "";
      });
      const bar = bars[index];
      if (!bar) return;
      void bar.offsetWidth; // restart the fill animation
      bar.classList.add("is-current");
      if (!delay || waits()) bar.classList.add("is-static");
      if (currentVideo()) bar.firstElementChild.style.width = "0%";
      bar.style.setProperty("--ilus-bar", `${delay}ms`);
    };

    const setActive = (i) => {
      if (i === index) return;
      pauseMedia(slides[index]);
      index = i;
      state.yt = false;
      slides.forEach((s, k) => s.classList.toggle("is-active", k === i));
      dots.forEach((d, k) => d.toggleAttribute("aria-current", k === i));
      thumbs.forEach((t, k) => t.toggleAttribute("aria-current", k === i));
      if (count) count.textContent = String(i + 1);
      const thumb = thumbs[i];
      if (thumb) {
        const side = getComputedStyle(thumbBox).flexDirection === "column";
        thumbBox.scrollTo(side
          ? { top: thumb.offsetTop - (thumbBox.clientHeight - thumb.offsetHeight) / 2, behavior: "smooth" }
          : { left: thumb.offsetLeft - (thumbBox.clientWidth - thumb.offsetWidth) / 2, behavior: "smooth" });
      }
      if (stories) {
        updateBars();
        const v = currentVideo();
        if (v) {
          v.muted = true;
          v.currentTime = 0;
          v.play().catch(() => {});
        }
      }
      updateArrows();
      halt();
      left = delay;
      sync();
    };

    const go = (i) => {
      i = loop ? (i + n) % n : Math.max(0, Math.min(n - 1, i));
      if (stories) { setActive(i); return; }
      const s = slides[i];
      const pad = parseFloat(getComputedStyle(track).paddingLeft) || 0;
      const target = carousel ? s.offsetLeft + s.offsetWidth / 2 - track.clientWidth / 2 : s.offsetLeft - pad;
      pending = Math.min(i, Math.max(0, n - per));
      clearTimeout(pendingTimer);
      pendingTimer = setTimeout(() => { pending = -1; onScroll(); }, 1500);
      // Long jumps (loop wrap, far dots) are instant: a smooth scroll across many slides drags.
      track.scrollTo({ left: target, behavior: reduce.matches || Math.abs(i - index) > 2 ? "auto" : "smooth" });
      setActive(pending);
    };

    function step(dir) {
      if (!stories && per > 1) {
        if (dir > 0 && atEnd()) { if (loop) go(0); return; }
        if (dir < 0 && atStart()) { if (loop) go(n - 1); return; }
      }
      go(index + dir);
    }

    /* Which slide the strip shows, read from the scroll position. */
    const nearest = () => {
      if (!carousel && atEnd()) return Math.max(0, n - per);
      const ref = carousel ? track.scrollLeft + track.clientWidth / 2 : track.scrollLeft + (parseFloat(getComputedStyle(track).paddingLeft) || 0);
      let best = 0;
      let dist = Infinity;
      slides.forEach((s, k) => {
        const d = Math.abs((carousel ? s.offsetLeft + s.offsetWidth / 2 : s.offsetLeft) - ref);
        if (d < dist) { dist = d; best = k; }
      });
      return best;
    };
    let frameReq = 0;
    function onScroll() {
      if (stories) return;
      cancelAnimationFrame(frameReq);
      frameReq = requestAnimationFrame(() => {
        const k = nearest();
        if (pending >= 0) {
          if (k !== pending) return;
          pending = -1;
          clearTimeout(pendingTimer);
        }
        setActive(k);
        updateArrows();
      });
    }

    /* Cards show several slides: dots past the last full page would go nowhere. */
    const measure = () => {
      per = stories ? 1 : Math.max(1, Math.round(track.clientWidth / (slides[0].offsetWidth || 1)));
      if (carousel) per = 1;
      // Everything fits (fewer cards than per view): nothing to scroll, so no dots or arrows.
      const fits = per >= n;
      dots.forEach((d, k) => { d.hidden = fits || k > n - per; });
      if (prev) prev.hidden = fits;
      if (next) next.hidden = fits;
      updateArrows();
    };

    prev?.addEventListener("click", () => step(-1));
    next?.addEventListener("click", () => step(1));
    dots.forEach((d, k) => d.addEventListener("click", () => go(k)));
    thumbs.forEach((t, k) => t.addEventListener("click", () => go(k)));
    play?.addEventListener("click", () => {
      state.user = !state.user;
      play.classList.toggle("is-off", state.user);
      play.setAttribute("aria-label", word(state.user ? "Запустить" : "Пауза"));
      sync();
    });
    track.addEventListener("scroll", onScroll, { passive: true });

    // A neighbour in the carousel comes to the centre instead of reacting to the click.
    track.addEventListener("click", (e) => {
      const s = e.target.closest(".ilus-slider__slide");
      const k = slides.indexOf(s);
      if (carousel && k >= 0 && k !== index) {
        e.preventDefault();
        e.stopPropagation();
        go(k);
        return;
      }
      const yt = e.target.closest(".ilus-yt");
      if (yt) {
        youtube(yt);
        state.yt = true;
        sync();
      }
    }, true);

    root.addEventListener("keydown", (e) => {
      if (e.target.closest("video, iframe, input, textarea")) return;
      const map = { ArrowLeft: () => step(-1), ArrowRight: () => step(1), Home: () => go(0), End: () => go(n - 1) };
      if (!map[e.key]) return;
      e.preventDefault();
      map[e.key]();
    });

    if (!stories) {
      root.addEventListener("pointerenter", (e) => { if (e.pointerType === "mouse") { state.hover = true; sync(); } });
      root.addEventListener("pointerleave", () => { state.hover = false; sync(); });
    }
    // Only keyboard focus pauses: a click or tap also focuses the track, and must not stop autoplay for good.
    root.addEventListener("focusin", (e) => { state.focus = e.target.matches(":focus-visible"); sync(); });
    root.addEventListener("focusout", (e) => { if (!root.contains(e.relatedTarget)) { state.focus = false; sync(); } });

    const videoState = () => {
      state.video = !stories && [...root.querySelectorAll("video")].some((v) => !v.paused && !v.ended);
      sync();
    };
    root.addEventListener("play", videoState, true);
    root.addEventListener("pause", videoState, true);
    root.addEventListener("ended", (e) => {
      videoState();
      if (stories && e.target === currentVideo() && (loop || index < n - 1)) step(1);
    }, true);
    if (stories) {
      root.addEventListener("timeupdate", (e) => {
        const v = e.target;
        if (v !== currentVideo() || !v.duration) return;
        bars[index]?.firstElementChild.style.setProperty("width", `${(100 * v.currentTime) / v.duration}%`);
      }, true);
    }

    /* Stories: tap the left third to go back, the rest to go on, hold to pause, swipe sideways. */
    if (stories && frame) {
      let x0 = 0;
      let holdTimer = 0;
      let down = false;
      const ignore = (e) => e.target.closest("button, video, iframe, a");
      frame.addEventListener("pointerdown", (e) => {
        if (ignore(e)) return;
        down = true;
        x0 = e.clientX;
        holdTimer = setTimeout(() => { state.hold = true; sync(); }, 250);
      });
      const end = (e) => {
        if (!down) return;
        down = false;
        clearTimeout(holdTimer);
        const held = state.hold;
        state.hold = false;
        sync();
        if (e.type === "pointercancel" || held) return;
        const dx = e.clientX - x0;
        if (Math.abs(dx) > 50) { step(dx < 0 ? 1 : -1); return; }
        const r = frame.getBoundingClientRect();
        step(e.clientX - r.left < r.width / 3 ? -1 : 1);
      };
      frame.addEventListener("pointerup", end);
      frame.addEventListener("pointercancel", end);
      frame.addEventListener("contextmenu", (e) => { if (!ignore(e)) e.preventDefault(); });
    }

    document.addEventListener("visibilitychange", sync);
    reduce.addEventListener?.("change", sync);
    new IntersectionObserver(([entry]) => { state.visible = entry.isIntersecting; sync(); }).observe(root);
    new ResizeObserver(() => { measure(); if (!stories) onScroll(); }).observe(track);

    measure();
    setActive(0);
  };

  document.querySelectorAll("[data-ilus-slider]").forEach(init);
})();
