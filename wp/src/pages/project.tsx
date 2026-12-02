import type { Project } from "@/lib/data/projects";
import { ProjectCase } from "@/components/project-case";

export default function ProjectPage({ project, projects }: { project: Project; projects: Project[] }) {
  const index = Math.max(0, projects.findIndex((p) => p.slug === project.slug));
  const following = [1, 2]
    .map((step) => projects[(index + step) % projects.length])
    .filter((item) => item && item.slug !== project.slug);

  return (
    <div className="bg-background pt-28 text-foreground md:pt-32">
      <ProjectCase project={project} following={following} index={index} total={projects.length} />
    </div>
  );
}
