// The project list comes from WordPress; types and helpers stay in the shared module.
export * from "../../../lib/data/projects";
import type { Project } from "../../../lib/data/projects";
import { wpData } from "./data";

export const projects: Project[] = wpData.projects;
export const featuredProjects = projects.filter((p) => p.featured);
