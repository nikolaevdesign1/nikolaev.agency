// Builds the WordPress theme's front end from the Next.js sources:
//   assets/app.js  — the React app with Next modules swapped for small browser shims
//   assets/app.css — Tailwind compiled from app/globals.css over the same sources
// Run from the repo root: node wp/build.mjs
import { build } from "esbuild";
import { compile } from "@tailwindcss/node";
import { Scanner } from "@tailwindcss/oxide";
import { promises as fs } from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

const here = path.dirname(fileURLToPath(import.meta.url));
const root = path.resolve(here, "..");
const theme = path.join(here, "theme", "nikolaev");
const out = path.join(theme, "assets");
const shim = (name) => path.join(here, "src", "shims", name);

// Module specifiers that must not reach the browser bundle as they are.
const aliases = {
  "next/link": shim("next-link.tsx"),
  "next/navigation": shim("next-navigation.ts"),
  "next/image": shim("next-image.tsx"),
  "next/dynamic": shim("next-dynamic.tsx"),
  "next/script": shim("next-script.tsx"),
  "next/cache": shim("next-cache.ts"),
  "server-only": shim("server-only.ts"),
  "@/lib/content/store": shim("store.ts"),
  "@/lib/notion": shim("notion.ts"),
  "@/lib/data/projects": shim("projects.ts"),
};

const resolver = {
  name: "nk-resolve",
  setup(b) {
    b.onResolve({ filter: /^(next\/(link|navigation|image|dynamic|script|cache)|server-only|@\/lib\/(content\/store|notion|data\/projects))$/ }, (args) => ({
      path: aliases[args.path],
    }));
    b.onResolve({ filter: /^@\// }, async (args) => {
      const base = path.join(root, args.path.slice(2));
      for (const ext of ["", ".tsx", ".ts", "/index.tsx", "/index.ts"]) {
        try {
          const stat = await fs.stat(base + ext);
          if (stat.isFile()) return { path: base + ext };
        } catch {}
      }
      return { errors: [{ text: `Cannot resolve ${args.path}` }] };
    });
  },
};

await fs.mkdir(out, { recursive: true });

const result = await build({
  entryPoints: [path.join(here, "src", "main.tsx")],
  bundle: true,
  format: "esm",
  splitting: true,
  outdir: out,
  entryNames: "app",
  chunkNames: "chunks/[name]-[hash]",
  minify: true,
  sourcemap: false,
  target: ["es2020"],
  jsx: "automatic",
  define: { "process.env.NODE_ENV": '"production"' },
  loader: { ".svg": "text" },
  plugins: [resolver],
  logLevel: "warning",
  metafile: true,
});
const bytes = Object.entries(result.metafile.outputs).map(([f, o]) => `${path.relative(theme, f)} ${(o.bytes / 1024).toFixed(0)} KB`);
console.log(bytes.join("\n"));

// Tailwind: the same entry stylesheet, scanning the Next sources and the shims.
const cssEntry = path.join(root, "app", "globals.css");
const compiler = await compile(await fs.readFile(cssEntry, "utf8"), { base: path.dirname(cssEntry), onDependency: () => {} });
const scanner = new Scanner({
  sources: ["app", "components", "lib", "wp/src"].map((dir) => ({ base: path.join(root, dir), pattern: "**/*", negated: false })),
});
const css = compiler.build(scanner.scan());
await fs.writeFile(path.join(out, "app.css"), css);
console.log(`assets/app.css ${(css.length / 1024).toFixed(0)} KB`);
