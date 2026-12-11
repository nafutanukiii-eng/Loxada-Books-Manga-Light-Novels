import type { Metadata } from 'next';
import Link from 'next/link';
import './globals.css';
import { createClient } from '@/lib/supabase/server';

export const metadata: Metadata = { title: 'Loxada Books | Manga & Light Novels', description: 'Read, discover, and collect manga and light novels.' };
export default async function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  const supabase = await createClient();
  const { data: { user } } = await supabase.auth.getUser();
  return <html lang="en"><body><div className="app-shell"><header className="topbar"><div className="topbar-inner"><Link href="/" className="site-brand">Loxada <span>Books</span></Link><nav className="app-nav"><Link href="/">Discover</Link><Link href="/manga">Manga</Link><Link href="/light-novels">Light Novels</Link>{user && <><Link href="/library">My Library</Link><Link href="/creator">Creator Studio</Link></>}</nav><div className="topbar-right">{user ? <><span>{user.email}</span><form action="/auth/signout" method="post"><button className="button button-sm button-ghost">Sign out</button></form></> : <><Link className="button button-sm button-ghost" href="/login">Log in</Link><Link className="button button-sm" href="/signup">Create account</Link></>}</div></div></header><main className="app-main">{children}</main><footer className="app-footer"><span>© {new Date().getFullYear()} Loxada Books</span><span>Manga · Light Novels · Merchandise</span></footer></div></body></html>;
}
