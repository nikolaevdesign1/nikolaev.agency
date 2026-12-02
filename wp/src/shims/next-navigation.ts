/** Path without the trailing slash, so it compares like Next's ("/about", "/"). */
export function usePathname() {
  if (typeof window === "undefined") return "/";
  const path = window.location.pathname.replace(/\/+$/, "");
  return path || "/";
}

export function useRouter() {
  return {
    push: (href: string) => window.location.assign(href),
    replace: (href: string) => window.location.replace(href),
    back: () => (window.history.length > 1 ? window.history.back() : window.location.assign("/")),
    forward: () => window.history.forward(),
    refresh: () => window.location.reload(),
    prefetch: () => {},
  };
}

export function useSearchParams() {
  return new URLSearchParams(typeof window === "undefined" ? "" : window.location.search);
}

export function useParams() {
  return {};
}

export function notFound(): never {
  throw new Error("NEXT_NOT_FOUND");
}

export function redirect(href: string): never {
  window.location.replace(href);
  throw new Error("NEXT_REDIRECT");
}

export const permanentRedirect = redirect;
