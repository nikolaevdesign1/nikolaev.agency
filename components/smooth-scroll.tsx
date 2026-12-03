"use client";

import { useEffect } from "react";
import { usePathname } from "next/navigation";
import "locomotive-scroll/dist/locomotive-scroll.css";

/**
 * Locomotive Scroll (v5): inertial smooth scrolling plus `data-scroll-speed` parallax.
 * It is rebuilt on each route so it sees the new page's `[data-scroll]` elements.
 */
export function SmoothScroll({ children }: { children: React.ReactNode }) {
  const pathname = usePathname();

  useEffect(() => {
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;

    let instance: { destroy: () => void; resize: () => void } | null = null;
    let cancelled = false;
    let stopWatching = () => {};

    const projectPage = /^\/projects\/.+/.test(pathname);
    void import("locomotive-scroll").then(({ default: LocomotiveScroll }) => {
      if (cancelled) return;
      const scroll = new LocomotiveScroll({
        lenisOptions: {
          lerp: projectPage ? 0.055 : 0.075,
          smoothWheel: true,
          wheelMultiplier: projectPage ? 0.8 : 0.95,
          // layers with their own smooth scroll (the projects list) keep their wheel events
          prevent: (node: HTMLElement) => node.hasAttribute("data-own-lenis"),
        },
      });
      instance = scroll;

      // The page height is locked to the viewport, so photos and long articles
      // that arrive after the first measure never extend the scroll limit.
      const refresh = () => scroll.resize();
      const observer = new ResizeObserver(refresh);
      observer.observe(document.body);
      const onAsset = (event: Event) => {
        const target = event.target;
        if (target instanceof HTMLImageElement || target instanceof HTMLVideoElement) refresh();
      };
      document.addEventListener("load", onAsset, true);
      window.addEventListener("load", refresh);
      const timers = [400, 1200, 2800].map((ms) => window.setTimeout(refresh, ms));
      stopWatching = () => {
        observer.disconnect();
        document.removeEventListener("load", onAsset, true);
        window.removeEventListener("load", refresh);
        timers.forEach((timer) => window.clearTimeout(timer));
      };
    });

    return () => {
      cancelled = true;
      stopWatching();
      instance?.destroy();
    };
  }, [pathname]);

  return <>{children}</>;
}
