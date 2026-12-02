"use client";

import { useEffect, useRef } from "react";
import { cn } from "@/lib/utils";
import { site, whatsappUrl } from "@/lib/data/site";

const STEP = 10;

type AmbientTextFieldProps = {
  phrase: string;
  className?: string;
};

type StudioChatButtonProps = {
  className?: string;
  children: React.ReactNode;
};

/** Same mixer the white-to-black transition uses, so both fields pick the same letters. */
function hash(n: number) {
  let x = Math.imul(n ^ 0x9e3779b9, 0x85ebca6b);
  x = Math.imul(x ^ (x >>> 13), 0xc2b2ae35);
  return ((x ^ (x >>> 16)) >>> 0) / 4294967296;
}

function openExistingChat() {
  const header = document.querySelector("[data-site-header]");
  if (!header) return;
  const opener = Array.from(header.querySelectorAll("button")).find(
    (node) => node.textContent?.replace(/\s+/g, " ").trim() === "Let's chat",
  );
  opener?.click();
}

export function StudioChatButton({ className, children }: StudioChatButtonProps) {
  if (!site.features.chat) {
    return (
      <a href={whatsappUrl} target="_blank" rel="noopener noreferrer" className={className}>
        {children}
      </a>
    );
  }
  return (
    <button type="button" className={className} onClick={openExistingChat}>
      {children}
    </button>
  );
}

export function AmbientTextField({ phrase, className }: AmbientTextFieldProps) {
  const rootRef = useRef<HTMLDivElement>(null);
  const canvasRef = useRef<HTMLCanvasElement>(null);

  useEffect(() => {
    const node = rootRef.current;
    const canvas = canvasRef.current;
    if (!node || !canvas) return;
    const ctx = canvas.getContext("2d");
    if (!ctx) return;

    const glyphs = phrase.replace(/\s+/g, " ").trim();
    const seed = 4;
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    let frame = 0;
    let running = true;

    const glyphAt = (col: number, row: number) => {
      const ch = glyphs[Math.floor(hash(col * 9 + row * 3 + seed) * glyphs.length)] ?? "";
      return ch === " " ? "" : ch.toUpperCase();
    };

    const draw = (now: number) => {
      if (!running) return;
      const width = node.offsetWidth;
      const height = node.offsetHeight;
      if (width === 0 || height === 0) {
        frame = requestAnimationFrame(draw);
        return;
      }
      const ratio = window.devicePixelRatio || 1;
      const nextW = Math.max(1, Math.floor(width * ratio));
      const nextH = Math.max(1, Math.floor(height * ratio));
      if (canvas.width !== nextW || canvas.height !== nextH) {
        canvas.width = nextW;
        canvas.height = nextH;
      }
      ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
      ctx.clearRect(0, 0, width, height);
      ctx.font = `500 8px ${getComputedStyle(document.body).fontFamily}`;
      ctx.textAlign = "center";
      ctx.textBaseline = "middle";

      const cols = Math.ceil(width / STEP);
      const rows = Math.ceil(height / STEP);
      const t = reduce ? 0 : now / 1000;

      for (let col = 0; col < cols; col++) {
        const travel = 0.5 + 0.5 * Math.sin(col * 0.09 - t * 0.7 + seed);
        for (let row = 0; row < rows; row += 2) {
          const depth = row / Math.max(1, rows);
          const odds = 0.34 * Math.max(0.35, 1 - depth * 0.35);
          if (hash(col * 29 + row * 11 + seed) > odds) continue;
          const ch = glyphAt(col, row);
          if (!ch) continue;
          const alpha = (0.16 + 0.42 * travel) * Math.max(0.35, 1 - depth * 0.45);
          ctx.fillStyle = `rgba(232,229,220,${alpha.toFixed(2)})`;
          ctx.fillText(ch, col * STEP + STEP / 2, row * STEP + STEP / 2 + 0.5);
        }
      }
      frame = requestAnimationFrame(draw);
    };

    frame = requestAnimationFrame(draw);
    return () => {
      running = false;
      cancelAnimationFrame(frame);
    };
  }, [phrase]);

  return (
    <div
      ref={rootRef}
      aria-hidden="true"
      className={cn("pointer-events-none absolute inset-0 overflow-hidden", className)}
    >
      <canvas ref={canvasRef} className="block h-full w-full" />
    </div>
  );
}
