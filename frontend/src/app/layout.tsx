// The <html> element lives in app/[locale]/layout.tsx so it can set lang/dir per locale.
export default function RootLayout({ children }: { children: React.ReactNode }) {
  return children;
}
