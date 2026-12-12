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

  const {data:profile}=user?await supabase.from('profiles').select('role,status').eq('id',user.id).maybeSingle():{data:null};
  return (
    <html lang="en">
      <head><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" /></head>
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
<div className="side-group"><Link className="side-main" href="/">⌂ <span>Home</span></Link></div>
<div className="side-group"><Link className="side-main" href={user?'/library':'/login'}>▣ <span>Library</span></Link>{!user&&<><Link className="side-sub" href="/login">Log in</Link><Link className="side-sub" href="/signup">Create account</Link></>}</div>
<div className="side-group"><Link className="side-main" href="/manga">▤ <span>Titles</span></Link><Link className="side-sub" href="/manga">Advanced search</Link><Link className="side-sub" href="/manga">Manga</Link><Link className="side-sub" href="/light-novels">Light novels</Link></div>
<div className="side-group"><Link className="side-main" href="/shop">▣ <span>Bookstore</span></Link><Link className="side-sub" href="/cart">Shopping cart</Link></div>
{user&&<div className="side-group"><Link className="side-main" href="/creator">✎ <span>Creator studio</span></Link></div>}
{profile?.role==='admin'&&profile.status==='active'&&<div className="side-group"><Link className="side-main" href="/admin">⚙ <span>Administration</span></Link></div>}
</nav>

            <div className="side-foot">
              Powered by <b>Next.js</b> · <b>Supabase</b> · <b>Vercel</b><br/>© {new Date().getFullYear()} Loxada Books
            </div>
          </aside>

          <div className="main-col">
            <header className="topbar">
              <div className="topbar-left">
                <Link href="/" className="topbar-brand brand">
                  <span className="brand-mark">L</span>
                  <span className="brand-name">Loxada <b>Books</b></span>
                </Link>
                
              </div>

              <div className="topbar-right"><form className="searchbar" action="/manga" method="get" role="search"><span aria-hidden="true">⌕</span><input type="search" name="q" placeholder="Search" aria-label="Search titles"/></form>
                {user ? (
                  <>
                    <details className="menu-wrap account-wrap"><summary className="avatar-button" aria-label="Open account menu"><span className="avatar-circle">{(user.email||'U').slice(0,1).toUpperCase()}</span></summary><div className="dropdown-menu account-menu" style={{display:'block'}}><div className="account-menu-head"><strong>{user.email}</strong></div><Link href="/library">My library</Link><Link href="/orders">My Purchases</Link><Link href="/creator">Creator studio</Link><div className="menu-divider"/><form action="/auth/signout" method="post"><button type="submit" className="menu-logout">Log out</button></form></div></details>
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
