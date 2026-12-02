import type { Project } from "../../../lib/data/projects";
import type { Article } from "../../../lib/data/media";

/** Everything WordPress hands the page: which screen to draw and the content it needs. */
export type Route =
  | { type: "home" | "projects" | "media" | "about" | "contact" | "privacy" | "cookies" | "terms" | "accessibility" | "404" }
  | { type: "project"; slug: string }
  | { type: "article"; slug: string }
  | { type: "page"; title: string; html: string };

export type SiteData = { route: Route; projects: Project[]; articles: Article[] };

const empty: SiteData = { route: { type: "404" }, projects: [], articles: [] };

export const wpData: SiteData = (() => {
  if (typeof document === "undefined") return empty;
  const node = document.getElementById("nk-data");
  try {
    return node?.textContent ? { ...empty, ...JSON.parse(node.textContent) } : empty;
  } catch {
    return empty;
  }
})();
