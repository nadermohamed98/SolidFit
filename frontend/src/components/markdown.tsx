import ReactMarkdown from "react-markdown";

/** Styled markdown for legal documents and AI text. Raw HTML is not rendered. */
export function Markdown({ children }: { children: string }) {
  return (
    <ReactMarkdown
      components={{
        h2: (p) => <h2 className="mt-10 mb-3 text-xl font-bold text-fg" {...p} />,
        h3: (p) => <h3 className="mt-6 mb-2 text-lg font-semibold text-fg" {...p} />,
        p: (p) => <p className="my-3 leading-7 text-subtle" {...p} />,
        ul: (p) => <ul className="my-3 list-disc space-y-1.5 ps-6 text-subtle" {...p} />,
        ol: (p) => <ol className="my-3 list-decimal space-y-1.5 ps-6 text-subtle" {...p} />,
        li: (p) => <li className="leading-7" {...p} />,
        strong: (p) => <strong className="font-semibold text-fg" {...p} />,
        a: (p) => <a className="text-primary-light underline" {...p} />,
      }}
    >
      {children}
    </ReactMarkdown>
  );
}
