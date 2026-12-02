/** Any other WordPress page: its title and the content written in the editor. */
export default function WpPage({ title, html }: { title: string; html: string }) {
  return (
    <section className="bg-background gutter pb-32 pt-36 text-foreground md:pt-44">
      <div className="mx-auto max-w-[900px]">
        <h1 className="font-serif text-4xl font-medium leading-[1.06] md:text-6xl">{title}</h1>
        <div
          className="nk-prose mt-10 flex flex-col gap-5 text-[17px] leading-relaxed [&_a]:underline [&_h2]:mt-8 [&_h2]:font-serif [&_h2]:text-3xl [&_h3]:mt-6 [&_h3]:font-serif [&_h3]:text-2xl [&_img]:h-auto [&_img]:max-w-full [&_img]:rounded-[12px] [&_ol]:list-decimal [&_ol]:pl-6 [&_ul]:list-disc [&_ul]:pl-6"
          dangerouslySetInnerHTML={{ __html: html }}
        />
      </div>
    </section>
  );
}
