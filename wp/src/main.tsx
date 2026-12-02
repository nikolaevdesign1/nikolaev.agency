import { createRoot } from "react-dom/client";
import { site } from "@/lib/data/site";
import { Nav } from "@/components/nav";
import { Footer } from "@/components/footer";
import { SmoothScroll } from "@/components/smooth-scroll";
import { CornerSocial } from "@/components/corner-social";
import { CookieNotice } from "@/components/cookie-notice";
import { PageReveal } from "@/components/page-transition";
import { Preloader } from "@/components/preloader";
import { AutoScramble } from "@/components/auto-scramble";
import { BottomBlur } from "@/components/bottom-blur";
import { SoundToggle } from "@/components/sound";
import { Analytics } from "@/components/analytics";
import { ProjectsView } from "@/components/projects-view";
import { MediaIndex } from "@/components/media-index";
import AboutPage from "@/app/about/page";
import ContactPage from "@/app/contact/page";
import PrivacyPage from "@/app/privacy/page";
import CookiesPage from "@/app/cookies/page";
import TermsPage from "@/app/terms/page";
import AccessibilityPage from "@/app/accessibility/page";
import NotFound from "@/app/not-found";
import Home from "./pages/home";
import ProjectPage from "./pages/project";
import ArticlePage from "./pages/article";
import WpPage from "./pages/page";
import { wpData } from "./shims/data";

function Screen() {
  const { route, projects, articles } = wpData;
  switch (route.type) {
    case "home":
      return <Home />;
    case "projects":
      return <ProjectsView projects={projects} />;
    case "project": {
      const project = projects.find((p) => p.slug === route.slug);
      return project ? <ProjectPage project={project} projects={projects} /> : <NotFound />;
    }
    case "media":
      return <MediaIndex articles={articles} />;
    case "article": {
      const article = articles.find((a) => a.slug === route.slug);
      return article ? <ArticlePage article={article} articles={articles} /> : <NotFound />;
    }
    case "page":
      return <WpPage title={route.title} html={route.html} />;
    case "about":
      return <AboutPage />;
    case "contact":
      return <ContactPage />;
    case "privacy":
      return <PrivacyPage />;
    case "cookies":
      return <CookiesPage />;
    case "terms":
      return <TermsPage />;
    case "accessibility":
      return <AccessibilityPage />;
    default:
      return <NotFound />;
  }
}

/** The same shell as the Next.js root layout, drawn over the HTML that WordPress sent. */
function App() {
  return (
    <SmoothScroll>
      <>
        <Preloader />
        <Nav />
        <main className="flex-1">
          <PageReveal>
            <Screen />
          </PageReveal>
        </main>
        <Footer />
        <CornerSocial />
        <CookieNotice />
        <BottomBlur />
        <SoundToggle />
        <AutoScramble />
        <Analytics id={site.analyticsId} />
      </>
    </SmoothScroll>
  );
}

const root = document.getElementById("nk-root");
if (root) {
  root.replaceChildren();
  createRoot(root).render(<App />);
}
