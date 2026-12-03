import { awardsOf, type Project } from "@/lib/data/projects";
import { siAwwwards, siBehance, siCssdesignawards } from "simple-icons";
import { TagIcon } from "@/components/tag-icon";

/** White pills with an icon: category and services, sitting on the cover. */
export function ProjectTags({
  project,
  stagger = false,
}: {
  project: Pick<Project, "category" | "services">;
  /** Each pill fades in after the previous one once the parent gets [data-shown]. */
  stagger?: boolean;
}) {
  const tags = Array.from(new Set([project.category, ...project.services]));
  return (
    <div className="flex flex-wrap gap-2">
      {tags.map((tag, i) => (
        <span
          key={tag}
          style={stagger ? { ["--d" as string]: `${120 + i * 70}ms` } : undefined}
          className={`${stagger ? "reveal-fade " : ""}inline-flex items-center gap-2 rounded-full bg-white px-4 py-2.5 text-[14px] leading-none text-[#141414] shadow-[0_2px_12px_rgba(0,0,0,0.16)] ring-1 ring-black/[0.06]`}
        >
          <TagIcon label={tag} />
          {tag}
        </span>
      ))}
    </div>
  );
}

/** Black vertical tab hanging from the top edge by a punched hole; the source name reads bottom-to-top. Drops a little on hover. */
type Awarded = Pick<Project, "awards" | "award" | "awardSource">;

/** Short name on the tab. CSS Design Awards is too long to hang on the cover. */
function awardTabLabel(source: string): string {
  const text = source.trim().toLowerCase();
  if (!text) return "";
  if (text.includes("behance")) return "Behance";
  if (text.includes("awwward")) return "Awwwards";
  if (/css\s*da|cssda|css\s*design/.test(text)) return "CSSDA";
  return source.trim();
}

/** One tab per award source, in the order they were entered. */
function awardTabs(project: Awarded): { label: string; title: string }[] {
  const seen = new Set<string>();
  const tabs: { label: string; title: string }[] = [];
  for (const award of awardsOf(project)) {
    const label = awardTabLabel(award.source);
    if (!label || seen.has(label)) continue;
    seen.add(label);
    tabs.push({ label, title: award.title });
  }
  return tabs;
}

export function AwardBadge({ project }: { project: Awarded }) {
  const tabs = awardTabs(project);
  if (tabs.length === 0) return null;
  const hole = "radial-gradient(circle at 50% 18px, transparent 4.5px, #000 5px)";
  return (
    <div className="pointer-events-none absolute left-4 top-4 z-10 flex items-start gap-1.5 transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:translate-y-1.5">
      {tabs.map((tab) => (
        <div key={tab.label} title={tab.title} className="drop-shadow-[0_6px_10px_rgba(0,0,0,0.22)]">
          <span
            className="block rounded-b-[6px] bg-[#0a0a0a] px-2.5 pb-3.5 pt-9 text-[14px] leading-none text-white"
            style={{ maskImage: hole, WebkitMaskImage: hole }}
          >
            <span className="block rotate-180 whitespace-nowrap [writing-mode:vertical-rl]">{tab.label}</span>
          </span>
        </div>
      ))}
    </div>
  );
}

const awardIcons: Record<string, { path: string; hex: string }> = {
  Behance: siBehance,
  Awwwards: siAwwwards,
  CSSDA: siCssdesignawards,
};

/** Round brand-coloured logos of the award sources, for the Field view. */
export function AwardIcon({ project }: { project: Awarded }) {
  const tabs = awardTabs(project);
  if (tabs.length === 0) return null;
  return (
    <span className="pointer-events-none absolute left-4 top-4 z-10 flex gap-2">
      {tabs.map((tab) => {
        const icon = awardIcons[tab.label];
        return (
          <span
            key={tab.label}
            title={tab.title || tab.label}
            className="grid size-11 place-items-center rounded-full text-white shadow-[0_4px_14px_rgba(0,0,0,0.22)] ring-1 ring-white/20 transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-105"
            style={{ backgroundColor: icon ? `#${icon.hex}` : "#0a0a0a" }}
          >
            {icon ? (
              <svg width="20" height="20" viewBox="0 0 24 24" aria-label={tab.label} role="img">
                <path d={icon.path} fill="currentColor" />
              </svg>
            ) : (
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6" aria-label={tab.label} role="img">
                <path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z" />
              </svg>
            )}
          </span>
        );
      })}
    </span>
  );
}
