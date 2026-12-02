import { useEffect } from "react";

type ScriptProps = { id?: string; src?: string; strategy?: string; children?: string; onLoad?: () => void };

/** Adds the script once, after the page is interactive. */
export default function Script({ id, src, children, onLoad }: ScriptProps) {
  useEffect(() => {
    if (id && document.getElementById(id)) return;
    const el = document.createElement("script");
    if (id) el.id = id;
    if (src) {
      el.src = src;
      el.async = true;
      if (onLoad) el.onload = onLoad;
    } else if (children) {
      el.text = children;
    }
    document.body.appendChild(el);
  }, [id, src, children, onLoad]);
  return null;
}
