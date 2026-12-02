import { forwardRef, type AnchorHTMLAttributes } from "react";

type LinkProps = AnchorHTMLAttributes<HTMLAnchorElement> & {
  href: string | { pathname: string };
  prefetch?: boolean | null;
  scroll?: boolean;
  replace?: boolean;
};

/** Plain anchor: WordPress serves every page, so a link is a normal page load. */
const Link = forwardRef<HTMLAnchorElement, LinkProps>(function Link(
  { href, prefetch: _prefetch, scroll: _scroll, replace: _replace, ...rest },
  ref,
) {
  return <a ref={ref} href={typeof href === "string" ? href : href.pathname} {...rest} />;
});

export default Link;
