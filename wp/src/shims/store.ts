import { wpData } from "./data";

export async function getProjects() {
  return wpData.projects;
}

export async function getProject(slug: string) {
  return wpData.projects.find((p) => p.slug === slug);
}
