export const site = {
  name: "Nikolaev",
  domain: "nikolaev.agency",
  /** Browser title of the home page and the default share title. */
  title: "nikolaev.agency | Premium design agency",
  legalName: "Nikolaev Design Studio",
  tagline: "A design studio building digital presence for ambitious brands.",
  description:
    "nikolaev.agency is a premium design agency working at the intersection of brand, product, and motion.",
  /** Canonical host: the bare domain redirects here. */
  url: "https://www.nikolaev.agency",
  /** Notion page whose sub-pages are the Media articles (not a secret; the integration token is). */
  notionArticlesPage: "a3026fd3-15d1-4e7c-9dab-c3e55e428edc",
  /** Google Analytics 4 measurement ID (public). */
  analyticsId: "G-PBNJNW5B7B",
  email: "info@nikolaev.agency",
  /** Sections that can be switched off without removing their code. */
  features: {
    /** The Media section (articles from Notion). */
    media: true,
    /** The chat assistant; when off, every "Let's chat" button opens WhatsApp. */
    chat: false,
  },
  /** WhatsApp number in international format without "+" or spaces. */
  whatsapp: { phone: "40747283995", message: "Hello! I'm writing from nikolaev.agency." },
  /** Where contact-form messages are delivered. */
  inbox: "nikolaev.design1@gmail.com",
  location: "Los Angeles, CA",
  founded: "2021",
  social: [
    { label: "X (Twitter)", href: "https://x.com/oleg_nikolaev1" },
    { label: "Behance", href: "https://www.behance.net/oleg_nikolaev1" },
    { label: "Dribbble", href: "https://dribbble.com/nikolaev_design1" },
    { label: "Threads", href: "https://www.threads.com/@nikolaev_design1" },
    { label: "TikTok", href: "https://www.tiktok.com/@nikolaev_design1" },
    { label: "Awwwards", href: "https://www.awwwards.com/nikolaev_design/" },
  ],
  upcoming: { count: 7, month: "December" },
  cornerSocial: [
    { label: "X (Twitter)", href: "https://x.com/oleg_nikolaev1" },
    { label: "Behance", href: "https://www.behance.net/oleg_nikolaev1" },
    { label: "LinkedIn", href: "https://www.linkedin.com/in/nikolaevdesign1/" },
    { label: "Instagram", href: "https://www.instagram.com/nikolaev_design1/" },
  ],
} as const;

/** Opens a WhatsApp conversation with the studio, with the first message filled in. */
export const whatsappUrl = `https://wa.me/${site.whatsapp.phone}?text=${encodeURIComponent(site.whatsapp.message)}`;

export const navLinks = [
  { label: "Home", href: "/" },
  { label: "About", href: "/about" },
  { label: "Projects", href: "/projects" },
  { label: "Contact", href: "/contact" },
] as const;
