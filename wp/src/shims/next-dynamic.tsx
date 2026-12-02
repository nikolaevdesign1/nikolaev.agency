import { lazy, Suspense, type ComponentType } from "react";

type Loader<P> = () => Promise<ComponentType<P> | { default: ComponentType<P> }>;

/** next/dynamic on top of React.lazy; loaders may resolve to the component or to a module. */
export default function dynamic<P extends object>(loader: Loader<P>, options?: { loading?: () => React.ReactNode; ssr?: boolean }) {
  const Lazy = lazy(async () => {
    const mod = await loader();
    return "default" in mod ? mod : { default: mod };
  });
  return function Dynamic(props: P) {
    return (
      <Suspense fallback={options?.loading ? options.loading() : null}>
        <Lazy {...props} />
      </Suspense>
    );
  };
}
