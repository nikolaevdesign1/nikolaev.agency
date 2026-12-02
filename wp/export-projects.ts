// Prints the project list the live site showed: the seed with the case texts applied.
import { projects } from "../lib/data/projects";
import { applyCaseTexts } from "../lib/data/case-texts";

console.log(JSON.stringify(applyCaseTexts(projects).projects, null, 1));
