import Link from 'next/link';
import { createClient } from '@/lib/supabase/server';

export const dynamic = 'force-dynamic';

export default async function HomePage() {
  const supabase = await createClient();
  const [{ data: series, error: seriesError }, { data: products }] = await Promise.all([
    supabase.from('manga_series')
      .select('id,title,slug,synopsis,genre,cover_path,publication_status')
      .eq('publication_status', 'published')
      .order('created_at', { ascending: false })
      .limit(12),
    supabase.from('products')
      .select('id,title,slug,author,format,cover_path,price')
      .eq('status', 'active')
      .order('created_at', { ascending: false })
      .limit(8),
  ]);

  const coverUrl = (path: string | null) => {
    if (!path) return null;
    if (/^https?:\/\//i.test(path)) return path;
    return supabase.storage.from('loxada-covers').getPublicUrl(path).data.publicUrl;
  };

  return (
    <>
      <div className="market-search"><form action="/manga" method="get"><input name="q" aria-label="Search manga" placeholder="Search manga, titles and genres"/><button className="button" type="submit">Search</button></form><nav aria-label="Explore"><Link href="/manga">Manga</Link><Link href="/light-novels">Light novels</Link><Link href="/shop">Book shop</Link><Link href="/library">My library</Link></nav></div><section className="banner">
        <div className="banner-inner">
          <div>
            <p className="eyebrow">WELCOME TO LOXADA BOOKS</p>
            <h1>Discover your next obsession.</h1>
            <p className="banner-syn">Discover manga, light novels, and independent stories. Find your next favorite, build your reading shelf, and pick up right where you left off.</p>
            <div className="banner-actions">
              <Link className="button" href="/manga">Explore manga</Link>
              <Link className="button button-ghost" href="/light-novels">Browse light novels</Link>
            </div>
          </div>
        </div>
      </section>

      <div className="sectionhead">
        <div><p className="eyebrow">FRESH FROM THE SHELF</p><h2>Latest manga</h2></div>
        <Link href="/manga">View all manga →</Link>
      </div>

      {seriesError ? (
        <div className="empty-state"><h2>We couldn't load the shelf.</h2><p>Please refresh in a moment. Your library has not been changed.</p></div>
      ) : series?.length ? (
        <div className="cover-grid">
          {series.map(item => {
            const image = coverUrl(item.cover_path);
            return (
              <Link className="title-card" key={item.id} href={`/series/${item.slug}`}>
                <div className="cover">
                  {image ? <img src={image} alt={`${item.title} cover`} loading="lazy" /> : <span>Cover coming soon</span>}
                </div>
                <h3>{item.title}</h3>
                <p>{item.genre || 'Manga'}</p>
              </Link>
            );
          })}
        </div>
      ) : (
        <div className="empty-state catalog-empty"><h2>The shelves are waiting.</h2><p>No published manga is available yet.</p><Link href="/creator" className="button">Open Creator Studio</Link></div>
      )}

      <div className="sectionhead">
        <div><p className="eyebrow">MORE TO EXPLORE</p><h2>Books & merchandise</h2></div>
        <Link href="/shop">Visit shop →</Link>
      </div>
      {products?.length ? (
        <div className="cover-grid">
          {products.map(item => {
            const image = coverUrl(item.cover_path);
            return (
              <Link className="title-card" key={item.id} href={`/shop/${item.slug}`}>
                <div className="cover">{image ? <img src={image} alt={item.title} loading="lazy" /> : <span>Cover coming soon</span>}</div>
                <h3>{item.title}</h3>
                <p>{item.format || 'Book'} · ₱{Number(item.price).toFixed(2)}</p>
              </Link>
            );
          })}
        </div>
      ) : <div className="empty-state"><p>New books and merchandise are coming soon.</p></div>}
    </>
  );
}
