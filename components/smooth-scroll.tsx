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

    let instance: { destroy: () => void } | null = null;
    let cancelled = false;

    const projectPage = /^\/projects\/.+/.test(pathname);
    void import("locomotive-scroll").then(({ default: LocomotiveScroll }) => {
      if (cancelled) return;
      instance = new LocomotiveScroll({
        lenisOptions: {
          lerp: projectPage ? 0.055 : 0.075,
          smoothWheel: true,
          wheelMultiplier: projectPage ? 0.8 : 0.95,
          // layers with their own smooth scroll (the projects list) keep their wheel events
          prevent: (node: HTMLElement) => node.hasAttribute("data-own-lenis"),
        },
      });
    });

    return () => {
      cancelled = true;
      instance?.destroy();
    };
  }, [pathname]);

  return <>{children}</>;
}
