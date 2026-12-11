import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Animated,
  AppState,
  Easing,
  GestureResponderEvent,
  Pressable,
  StyleSheet,
  TouchableOpacity,
  View,
  useAnimatedValue,
  useWindowDimensions,
} from 'react-native';
import { Image as ExpoImage, ImageLoadEventData } from 'expo-image';
import { useIsFocused } from 'expo-router';

const FALLBACK_BANNER = require('../assets/images/home/hero_banner.png');
const REMOTE_DEFAULT_RATIO = 3.0;
const FALLBACK_RATIO = 455 / 207;

const BANNER_HEADERS = {
  'ngrok-skip-browser-warning': 'true',
  'Bypass-Tunnel-Reminder': 'true',
};

export interface HeroBannerItem {
  id?: number | string;
  image_path?: string;
  mobile_image_path?: string;
  mobile_image_url?: string;
  title?: string;
  alt_text?: string;
  order?: number;
}

interface NormalizedSlide {
  key: string;
  uri: string | null;
  banner: HeroBannerItem;
  isFallback: boolean;
}

interface HeroBannerSliderProps {
  banners: HeroBannerItem[];
  loading?: boolean;
  isDark?: boolean;
  apiBase: string;
  refreshKey?: number;
  onBannerPress?: (banner: HeroBannerItem, index: number) => void;
  autoPlayInterval?: number;
  transitionDuration?: number;
}

const resolveBannerUri = (apiBase: string, path?: string | null): string | null => {
  if (!path || typeof path !== 'string') return null;
  const trimmed = path.trim();
  if (!trimmed) return null;
  if (trimmed.startsWith('http://') || trimmed.startsWith('https://')) {
    return trimmed;
  }
  const clean = trimmed.startsWith('/') ? trimmed : `/${trimmed}`;
  return `${apiBase}${clean}`;
};

export default function HeroBannerSlider({
  banners,
  loading = false,
  isDark = false,
  apiBase,
  refreshKey = 0,
  onBannerPress,
  autoPlayInterval = 5500,
  transitionDuration = 1000,
}: HeroBannerSliderProps) {
  const { width: screenWidth } = useWindowDimensions();
  const isFocused = useIsFocused();

  const slideWidth = useMemo(
    () => Math.min(Math.max(Math.round(screenWidth - 24), 240), 460),
    [screenWidth]
  );

  const [failedState, setFailedState] = useState<{
    key: number;
    map: Record<string, boolean>;
  }>({ key: refreshKey, map: {} });
  const failedUris = useMemo(
    () => (failedState.key === refreshKey ? failedState.map : {}),
    [failedState, refreshKey]
  );
  const [slideRatios, setSlideRatios] = useState<Record<string, number>>({});
  const [dotState, setDotState] = useState<{ sig: string; index: number }>({ sig: '', index: 0 });
  const [appActive, setAppActive] = useState(() => AppState.currentState === 'active');

  const translateX = useAnimatedValue(0);
  const activeIndexRef = useRef(0);
  const slideWidthRef = useRef(slideWidth);
  const slideCountRef = useRef(1);
  const slidesSigRef = useRef('');
  const isDraggingRef = useRef(false);
  const touchStartRef = useRef<{ x: number; y: number; time: number; lastX: number; lastTime: number; vx: number } | null>(null);
  const isFocusedRef = useRef(isFocused);
  const appActiveRef = useRef(appActive);
  const timerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  useEffect(() => {
    slideWidthRef.current = slideWidth;
  }, [slideWidth]);

  useEffect(() => {
    isFocusedRef.current = isFocused;
  }, [isFocused]);

  useEffect(() => {
    appActiveRef.current = appActive;
  }, [appActive]);

  useEffect(() => {
    const sub = AppState.addEventListener('change', (nextState) => {
      setAppActive(nextState === 'active');
    });
    return () => sub.remove();
  }, []);

  const remoteUris = useMemo(() => {
    if (!Array.isArray(banners)) return [];
    const seen = new Set<string>();
    const urls: string[] = [];
    for (const item of banners) {
      const uri = resolveBannerUri(
        apiBase,
        item?.mobile_image_path || item?.mobile_image_url || item?.image_path
      );
      if (uri && !seen.has(uri)) {
        seen.add(uri);
        urls.push(uri);
      }
    }
    return urls;
  }, [banners, apiBase]);

  // Prefetch all banner images into memory-disk cache so slide transitions never flicker or blank out
  useEffect(() => {
    if (remoteUris.length === 0) return;
    remoteUris.forEach((uri) => {
      ExpoImage.prefetch(uri, {
        cachePolicy: 'memory-disk',
        headers: BANNER_HEADERS,
      }).catch(() => {});
    });
  }, [remoteUris]);

  const slides = useMemo<NormalizedSlide[]>(() => {
    const valid: NormalizedSlide[] = [];
    if (Array.isArray(banners)) {
      banners.forEach((banner, idx) => {
        const uri = resolveBannerUri(
          apiBase,
          banner?.mobile_image_path || banner?.mobile_image_url || banner?.image_path
        );
        if (uri && !failedUris[uri]) {
          valid.push({
            key: `${String(banner?.id ?? idx)}:${uri}`,
            uri,
            banner,
            isFallback: false,
          });
        }
      });
    }

    if (valid.length > 0) {
      return valid;
    }

    return [
      {
        key: 'fallback-hero',
        uri: null,
        banner: { id: 'fallback', title: 'Doorstep Car Wash' },
        isFallback: true,
      },
    ];
  }, [banners, apiBase, failedUris]);

  const slideCount = slides.length;
  const slidesSignature = useMemo(() => slides.map((s) => s.key).join('|'), [slides]);

  useEffect(() => {
    slideCountRef.current = slideCount;
    slidesSigRef.current = slidesSignature;
  }, [slideCount, slidesSignature]);

  // Append a clone of the first slide so wrapping from last -> first glides smoothly forward
  const trackSlides = useMemo(
    () => (slideCount > 1 ? [...slides, slides[0]] : slides),
    [slides, slideCount]
  );

  const showInitialLoader = loading && slides[0]?.isFallback;
  const activeDot = dotState.sig === slidesSignature ? dotState.index : 0;
  const safeDotIndex = slideCount > 0 ? activeDot % slideCount : 0;
  const activeSlide = slides[safeDotIndex] ?? slides[0];
  const defaultRatio = showInitialLoader
    ? REMOTE_DEFAULT_RATIO
    : activeSlide.isFallback
      ? FALLBACK_RATIO
      : REMOTE_DEFAULT_RATIO;
  const currentRatio = showInitialLoader
    ? REMOTE_DEFAULT_RATIO
    : (slideRatios[activeSlide.key] ?? defaultRatio);
  const bannerHeight = Math.round(slideWidth / currentRatio);

  const clearTimer = useCallback(() => {
    if (timerRef.current) {
      clearTimeout(timerRef.current);
      timerRef.current = null;
    }
  }, []);

  const scheduleNextRef = useRef<() => void>(() => {});

  const animateToIndex = useCallback(
    (targetRawIndex: number, duration: number) => {
      const count = slideCountRef.current;
      const width = slideWidthRef.current;
      if (count <= 1 || width <= 0) return;

      const clampedTarget = Math.min(count, Math.max(0, targetRawIndex));
      clearTimer();
      translateX.stopAnimation();

      const normalizedDot = ((clampedTarget % count) + count) % count;
      setDotState({ sig: slidesSigRef.current, index: normalizedDot });
      activeIndexRef.current = clampedTarget;

      Animated.timing(translateX, {
        toValue: -clampedTarget * width,
        duration,
        easing: Easing.inOut(Easing.cubic),
        useNativeDriver: true,
      }).start(({ finished }) => {
        if (!finished) return;
        if (clampedTarget >= count) {
          activeIndexRef.current = 0;
          translateX.setValue(0);
        }
        scheduleNextRef.current();
      });
    },
    [clearTimer, translateX]
  );

  const scheduleNextAutoSlide = useCallback(() => {
    clearTimer();
    if (
      slideCountRef.current <= 1 ||
      isDraggingRef.current ||
      !isFocusedRef.current ||
      !appActiveRef.current
    ) {
      return;
    }
    timerRef.current = setTimeout(() => {
      if (isDraggingRef.current || !isFocusedRef.current || !appActiveRef.current) {
        return;
      }
      const nextRaw = activeIndexRef.current + 1;
      animateToIndex(nextRaw, transitionDuration);
    }, autoPlayInterval);
  }, [animateToIndex, autoPlayInterval, clearTimer, transitionDuration]);

  useEffect(() => {
    scheduleNextRef.current = scheduleNextAutoSlide;
  }, [scheduleNextAutoSlide]);

  // Reset position when slide list changes
  useEffect(() => {
    clearTimer();
    translateX.stopAnimation();
    activeIndexRef.current = 0;
    translateX.setValue(0);
  }, [slidesSignature, clearTimer, translateX]);

  // Keep current slide aligned if viewport width changes
  useEffect(() => {
    if (isDraggingRef.current) return;
    translateX.setValue(-activeIndexRef.current * slideWidth);
  }, [slideWidth, translateX]);

  // Start or pause autoplay when focus / app activity / slide count changes
  useEffect(() => {
    if (slideCount > 1 && isFocused && appActive) {
      scheduleNextAutoSlide();
    } else {
      clearTimer();
      translateX.stopAnimation();
    }
    return () => {
      clearTimer();
    };
  }, [slideCount, slidesSignature, isFocused, appActive, scheduleNextAutoSlide, clearTimer, translateX]);

  const handleTouchStart = useCallback((e: GestureResponderEvent) => {
    const now = e.timeStamp || Date.now();
    const { pageX, pageY } = e.nativeEvent;
    touchStartRef.current = { x: pageX, y: pageY, time: now, lastX: pageX, lastTime: now, vx: 0 };
  }, []);

  const shouldSetHorizontalResponder = useCallback((e: GestureResponderEvent) => {
    const start = touchStartRef.current;
    if (!start || slideCountRef.current <= 1) return false;
    const dx = e.nativeEvent.pageX - start.x;
    const dy = e.nativeEvent.pageY - start.y;
    return Math.abs(dx) > 12 && Math.abs(dx) > Math.abs(dy) * 1.5;
  }, []);

  const handleResponderGrant = useCallback(() => {
    isDraggingRef.current = true;
    clearTimer();
    translateX.stopAnimation();
    const count = slideCountRef.current;
    if (activeIndexRef.current >= count) {
      activeIndexRef.current = 0;
      translateX.setValue(0);
    }
  }, [clearTimer, translateX]);

  const handleResponderMove = useCallback(
    (e: GestureResponderEvent) => {
      const start = touchStartRef.current;
      const count = slideCountRef.current;
      const width = slideWidthRef.current;
      if (!start || count <= 1 || width <= 0) return;

      const { pageX } = e.nativeEvent;
      const now = e.timeStamp || Date.now();
      const dt = Math.max(1, now - start.lastTime);
      start.vx = (pageX - start.lastX) / dt;
      start.lastX = pageX;
      start.lastTime = now;

      const dx = pageX - start.x;
      const current = activeIndexRef.current;
      const clampedDx = Math.max(-width, Math.min(width, dx));
      if (current === 0 && clampedDx > 0) {
        translateX.setValue(-count * width + clampedDx);
      } else {
        translateX.setValue(-current * width + clampedDx);
      }
    },
    [translateX]
  );

  const finishDrag = useCallback(
    (e: GestureResponderEvent, cancelled: boolean) => {
      isDraggingRef.current = false;
      const start = touchStartRef.current;
      touchStartRef.current = null;
      const count = slideCountRef.current;
      const width = slideWidthRef.current;
      if (count <= 1 || width <= 0) return;

      const current = activeIndexRef.current;
      if (cancelled || !start) {
        animateToIndex(current, 350);
        return;
      }

      const dx = e.nativeEvent.pageX - start.x;
      const vx = start.vx;
      const swipeDuration = Math.min(700, Math.max(450, Math.round(transitionDuration * 0.65)));

      if (dx < -40 || vx < -0.35) {
        animateToIndex(current + 1, swipeDuration);
      } else if (dx > 40 || vx > 0.35) {
        if (current === 0) {
          animateToIndex(count - 1, swipeDuration);
        } else {
          animateToIndex(current - 1, swipeDuration);
        }
      } else if (current === 0 && dx > 0) {
        animateToIndex(count, 350);
      } else {
        animateToIndex(current, 350);
      }
    },
    [animateToIndex, transitionDuration]
  );

  const handleImageLoad = useCallback((slideKey: string, event: ImageLoadEventData) => {
    const w = event?.source?.width;
    const h = event?.source?.height;
    if (!w || !h) return;
    const ratio = w / h;
    if (!Number.isFinite(ratio) || ratio <= 0) return;
    const clamped = Math.min(Math.max(ratio, 1.75), 3.2);
    setSlideRatios((prev) => {
      const existing = prev[slideKey];
      if (existing !== undefined && Math.abs(existing - clamped) < 0.03) {
        return prev;
      }
      return { ...prev, [slideKey]: clamped };
    });
  }, []);

  const handleImageError = useCallback(
    (uri: string | null) => {
      if (!uri) return;
      setFailedState((prev) => {
        const baseMap = prev.key === refreshKey ? prev.map : {};
        if (baseMap[uri]) return prev;
        return { key: refreshKey, map: { ...baseMap, [uri]: true } };
      });
    },
    [refreshKey]
  );

  const handleDotPress = useCallback(
    (idx: number) => {
      if (slideCount <= 1 || idx === safeDotIndex) return;
      const dotDuration = Math.min(800, Math.max(500, Math.round(transitionDuration * 0.75)));
      animateToIndex(idx, dotDuration);
    },
    [animateToIndex, safeDotIndex, slideCount, transitionDuration]
  );

  return (
    <View style={styles.heroSection}>
      <View
        style={[
          styles.heroBannerCard,
          isDark ? styles.darkHeroBannerCard : styles.lightHeroBannerCard,
          { width: slideWidth, height: bannerHeight },
        ]}
        onTouchStart={handleTouchStart}
        onMoveShouldSetResponder={shouldSetHorizontalResponder}
        onMoveShouldSetResponderCapture={shouldSetHorizontalResponder}
        onResponderTerminationRequest={() => false}
        onResponderGrant={handleResponderGrant}
        onResponderMove={handleResponderMove}
        onResponderRelease={(e) => finishDrag(e, false)}
        onResponderTerminate={(e) => finishDrag(e, true)}
      >
        {showInitialLoader ? (
          <View
            style={[
              styles.loaderBox,
              isDark ? styles.darkLoaderBox : styles.lightLoaderBox,
            ]}
          >
            <ActivityIndicator size="small" color="#0284c7" />
          </View>
        ) : (
          <Animated.View
            style={[
              styles.track,
              {
                width: slideWidth * trackSlides.length,
                height: bannerHeight,
                transform: [{ translateX }],
              },
            ]}
          >
            {trackSlides.map((slide, idx) => {
              const realIdx = idx % slideCount;
              return (
                <Pressable
                  key={`${slide.key}-${idx}`}
                  style={[styles.slideItem, { width: slideWidth, height: bannerHeight }]}
                  onPress={() => onBannerPress?.(slide.banner, realIdx)}
                  accessibilityRole="button"
                  accessibilityLabel={slide.banner.alt_text || slide.banner.title || `Banner ${realIdx + 1}`}
                >
                  <ExpoImage
                    source={
                      slide.uri
                        ? { uri: slide.uri, headers: BANNER_HEADERS }
                        : FALLBACK_BANNER
                    }
                    placeholder={FALLBACK_BANNER}
                    placeholderContentFit="cover"
                    cachePolicy="memory-disk"
                    contentFit="cover"
                    priority="high"
                    transition={200}
                    style={styles.slideImage}
                    onLoad={(e) => handleImageLoad(slide.key, e)}
                    onError={() => handleImageError(slide.uri)}
                  />
                </Pressable>
              );
            })}
          </Animated.View>
        )}
      </View>

      {slideCount > 1 && (
        <View style={styles.carouselDotsRow}>
          {slides.map((slide, idx) => (
            <TouchableOpacity
              key={slide.key}
              onPress={() => handleDotPress(idx)}
              hitSlop={{ top: 8, bottom: 8, left: 6, right: 6 }}
              style={[
                styles.dot,
                safeDotIndex === idx ? styles.dotActive : styles.dotInactive,
              ]}
              accessibilityLabel={`Go to banner ${idx + 1}`}
            />
          ))}
        </View>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  heroSection: {
    alignItems: 'center',
    paddingHorizontal: 12,
    marginBottom: 14,
  },
  heroBannerCard: {
    borderRadius: 18,
    overflow: 'hidden',
    borderWidth: 1,
    shadowColor: '#0f172a',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.08,
    shadowRadius: 8,
    elevation: 3,
  },
  lightHeroBannerCard: {
    backgroundColor: '#ffffff',
    borderColor: '#e2e8f0',
  },
  darkHeroBannerCard: {
    backgroundColor: '#111827',
    borderColor: '#1e293b',
  },
  loaderBox: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
  },
  lightLoaderBox: {
    backgroundColor: '#e0f2fe',
  },
  darkLoaderBox: {
    backgroundColor: '#1e293b',
  },
  track: {
    flexDirection: 'row',
  },
  slideItem: {
    overflow: 'hidden',
  },
  slideImage: {
    width: '100%',
    height: '100%',
  },
  carouselDotsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: 8,
    gap: 6,
  },
  dot: {
    height: 6,
    borderRadius: 3,
  },
  dotActive: {
    width: 18,
    backgroundColor: '#fbbf24',
  },
  dotInactive: {
    width: 6,
    backgroundColor: '#cbd5e1',
  },
});
