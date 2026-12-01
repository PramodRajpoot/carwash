<template>
  <section
    class="responsive-banner"
    role="region"
    aria-roledescription="carousel"
    :aria-label="label"
    tabindex="0"
    @keydown.left.prevent="selectSlide(safeIndex - 1)"
    @keydown.right.prevent="selectSlide(safeIndex + 1)"
    @keydown.space.prevent="togglePlayback"
    @mouseenter="setHovered(true)"
    @mouseleave="setHovered(false)"
    @focusin="setFocused(true)"
    @focusout="onFocusOut"
  >
    <div
      class="responsive-banner-stage"
      :style="stageStyle"
      @touchstart.passive="onTouchStart"
      @touchend.passive="onTouchEnd"
      @touchcancel.passive="cancelTouch"
    >
      <div
        class="responsive-banner-backdrop"
        :style="{ backgroundImage: 'url(' + JSON.stringify(imageSource(slides[safeIndex])) + ')' }"
        aria-hidden="true"
      ></div>
      <div
        v-for="(banner, index) in slides"
        :key="String(banner.id || index) + '-' + index"
        class="responsive-banner-slide"
        :class="{ 'is-active': index === safeIndex }"
        role="group"
        aria-roledescription="slide"
        :aria-label="(index + 1) + ' of ' + slideCount"
        :aria-hidden="index !== safeIndex"
      >
        <picture>
          <source v-if="mobileSource(banner)" media="(max-width: 640px)" :srcset="mobileSource(banner)" />
          <img
            ref="slideImages"
            :src="imageSource(banner)"
            :data-slide-key="slideKey(banner, index)"
            :alt="banner.alt_text || banner.title || label + ' — slide ' + (index + 1)"
            :loading="index === safeIndex || index === (safeIndex + 1) % slideCount ? 'eager' : 'lazy'"
            :fetchpriority="index === 0 ? 'high' : 'auto'"
            decoding="async"
            draggable="false"
            @load="onImageLoad(banner, index, $event)"
            @error="onImageError(banner)"
          />
        </picture>
      </div>
    </div>
    <div v-if="slideCount > 1" class="responsive-banner-controls" aria-label="Slideshow navigation">
      <div class="responsive-banner-dots">
        <button
          v-for="(banner, index) in slides"
          :key="'dot-' + index"
          type="button"
          class="responsive-banner-dot"
          :class="{ 'is-active': index === safeIndex }"
          :aria-label="'Show slide ' + (index + 1) + ' of ' + slideCount"
          :aria-current="index === safeIndex ? 'true' : undefined"
          @click="selectSlide(index)"
        >
          <span></span>
        </button>
      </div>
      <span class="responsive-banner-status" :aria-live="playbackPaused ? 'polite' : 'off'">
        Slide {{ safeIndex + 1 }} of {{ slideCount }}
      </span>
    </div>
  </section>
</template>

<script>
const FALLBACK_IMAGE = '/images/banners/1782934775_hero.png';
const DEFAULT_ASPECT_RATIO = 3;
const WIDE_BANNER_MIN_RATIO = 2.2;

export default {
  name: 'ResponsiveBannerSlider',
  props: {
    banners: { type: Array, default: () => [] },
    activeIndex: { type: Number, default: 0 },
    label: { type: String, default: 'Cleanatdoorstep banners' },
    autoplay: { type: Boolean, default: true },
    interval: { type: Number, default: 5000 },
  },
  emits: ['select'],
  data() {
    return {
      timer: null,
      hovered: false,
      focusWithin: false,
      touchPoint: null,
      playbackPaused: false,
      userChosePlayback: false,
      failedImages: {},
      imageRatios: {},
      motionQuery: null,
      motionListener: null,
    };
  },
  computed: {
    slides() {
      const valid = Array.isArray(this.banners)
        ? this.banners.filter(b => b && typeof b.image_path === 'string' && b.image_path.trim())
        : [];
      return valid.length
        ? valid
        : [{ id: 'fallback', image_path: FALLBACK_IMAGE, alt_text: 'Professional car washing and vehicle care' }];
    },
    slideCount() {
      return this.slides.length;
    },
    safeIndex() {
      const value = Number.isFinite(this.activeIndex) ? Math.floor(this.activeIndex) : 0;
      return ((value % this.slideCount) + this.slideCount) % this.slideCount;
    },
    stageStyle() {
      const activeBanner = this.slides[this.safeIndex];
      const key = activeBanner ? this.slideKey(activeBanner, this.safeIndex) : '';
      const loadedRatio = key ? this.imageRatios[key] : null;
      const rawRatio = Number.isFinite(loadedRatio) && loadedRatio > 0 ? loadedRatio : DEFAULT_ASPECT_RATIO;
      const isFallback = !activeBanner || activeBanner.id === 'fallback' || this.failedImages[this.failedKey(activeBanner)];
      // Match the banner's natural aspect ratio for wide banners so no sidebars or cropping occur;
      // clamp square/portrait fallbacks so they stay within a balanced hero height.
      const aspectRatio = isFallback ? Math.max(rawRatio, 2.2) : Math.max(rawRatio, 1.75);
      const isWide = !isFallback && rawRatio >= WIDE_BANNER_MIN_RATIO;

      return {
        aspectRatio: String(aspectRatio),
        maxHeight: isWide ? 'none' : 'min(75vh, 640px)',
      };
    },
  },
  watch: {
    slideCount() {
      if (this.activeIndex !== this.safeIndex) this.$emit('select', this.safeIndex);
      this.startAutoplay();
    },
    slides() {
      this.$nextTick(() => this.syncLoadedImages());
    },
    autoplay() {
      this.startAutoplay();
    },
    interval() {
      this.startAutoplay();
    },
  },
  mounted() {
    if (typeof window !== 'undefined' && window.matchMedia) {
      this.motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
      this.playbackPaused = this.motionQuery.matches;
      this.motionListener = event => {
        if (!this.userChosePlayback) {
          this.playbackPaused = event.matches;
          this.startAutoplay();
        }
      };
      if (this.motionQuery.addEventListener) this.motionQuery.addEventListener('change', this.motionListener);
      else if (this.motionQuery.addListener) this.motionQuery.addListener(this.motionListener);
    }
    this.$nextTick(() => this.syncLoadedImages());
    this.startAutoplay();
  },
  beforeUnmount() {
    this.stopAutoplay();
    if (this.motionQuery && this.motionListener) {
      if (this.motionQuery.removeEventListener) this.motionQuery.removeEventListener('change', this.motionListener);
      else if (this.motionQuery.removeListener) this.motionQuery.removeListener(this.motionListener);
    }
  },
  methods: {
    failedKey(banner) {
      return String((banner && (banner.id || banner.image_path)) || 'fallback');
    },
    slideKey(banner, index) {
      return String((banner && banner.id) || index) + ':' + this.imageSource(banner);
    },
    imageSource(banner) {
      return this.failedImages[this.failedKey(banner)] ? FALLBACK_IMAGE : banner.image_path;
    },
    mobileSource(banner) {
      return this.failedImages[this.failedKey(banner)] ? '' : (banner.mobile_image_path || banner.mobile_image_url || '');
    },
    recordRatioFromElement(img, key) {
      if (!img || !key || !img.naturalWidth || !img.naturalHeight) return;
      const ratio = img.naturalWidth / img.naturalHeight;
      if (Number.isFinite(ratio) && ratio > 0) {
        this.imageRatios[key] = ratio;
      }
    },
    onImageLoad(banner, index, event) {
      this.recordRatioFromElement(event && event.target, this.slideKey(banner, index));
    },
    syncLoadedImages() {
      const refs = this.$refs.slideImages;
      const list = Array.isArray(refs) ? refs : refs ? [refs] : [];
      for (const img of list) {
        if (img && img.complete && img.naturalWidth > 0) {
          this.recordRatioFromElement(img, img.dataset.slideKey);
        }
      }
    },
    onImageError(banner) {
      this.failedImages[this.failedKey(banner)] = true;
    },
    selectSlide(index) {
      if (this.slideCount < 2) return;
      const target = ((index % this.slideCount) + this.slideCount) % this.slideCount;
      this.$emit('select', target);
      this.startAutoplay();
    },
    stopAutoplay() {
      if (this.timer !== null) {
        clearInterval(this.timer);
        this.timer = null;
      }
    },
    startAutoplay() {
      this.stopAutoplay();
      if (!this.autoplay || this.slideCount < 2 || this.playbackPaused || this.hovered || this.focusWithin || this.touchPoint) {
        return;
      }
      this.timer = setInterval(() => {
        if (typeof document === 'undefined' || !document.hidden) {
          this.selectSlide(this.safeIndex + 1);
        }
      }, Math.max(3000, this.interval));
    },
    togglePlayback() {
      this.userChosePlayback = true;
      this.playbackPaused = !this.playbackPaused;
      this.startAutoplay();
    },
    setHovered(value) {
      this.hovered = value;
      this.startAutoplay();
    },
    setFocused(value) {
      this.focusWithin = value;
      this.startAutoplay();
    },
    onFocusOut(event) {
      if (!this.$el.contains(event.relatedTarget)) this.setFocused(false);
    },
    onTouchStart(event) {
      if (!event.touches || event.touches.length !== 1) return;
      this.touchPoint = { x: event.touches[0].clientX, y: event.touches[0].clientY };
      this.stopAutoplay();
    },
    onTouchEnd(event) {
      const start = this.touchPoint;
      this.touchPoint = null;
      const end = event.changedTouches && event.changedTouches[0];
      if (start && end) {
        const dx = end.clientX - start.x;
        const dy = end.clientY - start.y;
        if (Math.abs(dx) >= 40 && Math.abs(dx) > Math.abs(dy) * 1.2) {
          this.selectSlide(this.safeIndex + (dx < 0 ? 1 : -1));
          return;
        }
      }
      this.startAutoplay();
    },
    cancelTouch() {
      this.touchPoint = null;
      this.startAutoplay();
    },
  },
};
</script>

<style scoped>
.responsive-banner {
  position: relative;
  width: 100%;
  max-width: 100%;
  margin: 0;
  background: var(--bg-primary, #070d1a);
  overflow: hidden;
  border-bottom: 1px solid var(--border-color, rgba(0, 180, 255, 0.14));
  outline: none;
}
.responsive-banner:focus-visible {
  outline: 2px solid var(--accent-cyan, #00b4ff);
  outline-offset: -2px;
}
.responsive-banner-stage {
  position: relative;
  isolation: isolate;
  width: 100%;
  aspect-ratio: 3 / 1;
  min-height: 0;
  overflow: hidden;
  touch-action: pan-y pinch-zoom;
  background: var(--bg-secondary, #0d1629);
}
.responsive-banner-backdrop {
  position: absolute;
  z-index: -1;
  inset: -20px;
  background-size: cover;
  background-position: center;
  filter: blur(18px);
  opacity: 0.18;
  pointer-events: none;
}
.responsive-banner-slide {
  position: absolute;
  inset: 0;
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
  transition: opacity 0.55s ease, visibility 0.55s ease;
}
.responsive-banner-slide.is-active {
  opacity: 1;
  visibility: visible;
}
.responsive-banner-slide picture {
  display: block;
  width: 100%;
  height: 100%;
}
.responsive-banner-slide img {
  display: block;
  width: 100%;
  height: 100%;
  max-width: 100%;
  object-fit: cover;
  object-position: center;
  user-select: none;
  -webkit-user-drag: none;
}
.responsive-banner-controls {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0;
  min-height: 28px;
  padding: 0 12px;
  border-top: 0;
  background: var(--bg-primary, #070d1a);
}
.responsive-banner-dots {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 3px;
  max-width: 100%;
  overflow-x: auto;
  scrollbar-width: none;
}
.responsive-banner-dots::-webkit-scrollbar {
  display: none;
}
.responsive-banner-dot {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex: none;
  width: 26px;
  height: 28px;
  padding: 0;
  border: 0;
  background: transparent;
  cursor: pointer;
  touch-action: manipulation;
}
.responsive-banner-dot span {
  display: block;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--text-muted, #647b96);
  transition: background 0.2s, transform 0.2s;
}
.responsive-banner-dot.is-active span {
  background: var(--accent-cyan, #00b4ff);
  transform: scale(1.3);
}
.responsive-banner button:focus-visible {
  outline: 2px solid var(--accent-cyan, #00b4ff);
  outline-offset: -3px;
  border-radius: 8px;
}
.responsive-banner-status {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}
@media (max-width: 640px) {
  .responsive-banner-controls {
    min-height: 28px;
    padding: 0 8px;
  }
  .responsive-banner-dot {
    width: 25px;
  }
}
@media (prefers-reduced-motion: reduce) {
  .responsive-banner-slide,
  .responsive-banner-dot span {
    transition: none;
  }
}
</style>
