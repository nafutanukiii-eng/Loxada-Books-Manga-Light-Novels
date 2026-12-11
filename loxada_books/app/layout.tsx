import type { Metadata } from 'next';
import Link from 'next/link';
import './globals.css';
import { createClient } from '@/lib/supabase/server';

export const metadata: Metadata = {
  title: 'Loxada Books | Manga & Light Novels',
  description: 'Read, discover, and collect manga and light novels.',
};

export default async function RootLayout({
  children,
}: Readonly<{ children: React.ReactNode }>) {
  const supabase = await createClient();
  const {
    data: { user },
  } = await supabase.auth.getUser();

  return (
    <html lang="en">
      <body>
        <div className="app-shell">
          <a className="skip-link" href="#main-content">Skip to content</a>

          <aside className="sidebar" aria-label="Main navigation">
            <div className="sidebar-head">
              <Link href="/" className="brand" aria-label="Loxada Books home">
                <span className="brand-mark">L</span>
                <span className="brand-name">Loxada <b>Books</b></span>
              </Link>
            </div>

            <nav>
              <div className="side-group">
                <Link className="side-main" href="/">⌂ <span>Discover</span></Link>
                <Link className="side-main" href="/manga">▤ <span>Manga</span></Link>
                <Link className="side-main" href="/light-novels">▧ <span>Light Novels</span></Link>
              </div>

              {user && (
                <>
                  <div className="side-sep" />
                  <div className="side-group">
                    <p className="eyebrow" style={{ padding: '0 12px' }}>YOUR SPACE</p>
                    <Link className="side-main" href="/library">▣ <span>My Library</span></Link>
                    <Link className="side-main" href="/creator">✎ <span>Creator Studio</span></Link>
                  </div>
                </>
              )}
            </nav>

            <div className="side-foot">
              <b>Stories worth staying for.</b>
              <div>Manga · Light Novels · Independent Creators</div>
            </div>
          </aside>

          <div className="main-col">
            <header className="topbar">
              <div className="topbar-left">
                <Link href="/" className="topbar-brand brand">
                  <span className="brand-mark">L</span>
                  <span className="brand-name">Loxada <b>Books</b></span>
                </Link>
                <span className="eyebrow">MANGA & LIGHT NOVELS</span>
              </div>

              <div className="topbar-right">
                {user ? (
                  <>
                    <span className="muted" title={user.email ?? ''}>{user.email}</span>
                    <Link className="button button-sm button-ghost" href="/library">My Library</Link>
                    <Link className="button button-sm button-ghost" href="/creator">My workspace</Link>
                    <form action="/auth/signout" method="post">
                      <button className="button button-sm button-ghost" type="submit">Sign out</button>
                    </form>
                  </>
                ) : (
                  <>
                    <Link className="button button-sm button-ghost" href="/login">Log in</Link>
                    <Link className="button button-sm" href="/signup">Create account</Link>
                  </>
                )}
              </div>
            </header>

            <main id="main-content" className="wrap">
              {children}
            </main>

            <footer className="site-footer">
              <span>© {new Date().getFullYear()} Loxada Books</span>
              <span>Manga · Light Novels · Merchandise</span>
            </footer>
          </div>
        </div>
      </body>
    </html>
  );
}
