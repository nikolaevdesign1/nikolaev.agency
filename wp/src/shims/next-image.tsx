import type { ImgHTMLAttributes } from "react";

type ImageProps = Omit<ImgHTMLAttributes<HTMLImageElement>, "src"> & {
  src: string | { src: string };
  fill?: boolean;
  priority?: boolean;
  quality?: number;
  placeholder?: string;
  unoptimized?: boolean;
};

/** next/image without the optimiser: a plain <img>, stretched when `fill` is set. */
export default function Image({ src, fill, priority, quality: _q, placeholder: _p, unoptimized: _u, style, ...rest }: ImageProps) {
  const url = typeof src === "string" ? src : src.src;
  const fillStyle = fill ? { position: "absolute" as const, inset: 0, width: "100%", height: "100%" } : {};
  // eslint-disable-next-line @next/next/no-img-element, jsx-a11y/alt-text
  return <img src={url} loading={priority ? "eager" : "lazy"} decoding="async" style={{ ...fillStyle, ...style }} {...rest} />;
}
