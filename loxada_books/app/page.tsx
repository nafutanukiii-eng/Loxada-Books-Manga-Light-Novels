import Link from 'next/link';
import { createClient } from '@/lib/supabase/server';

export const dynamic = 'force-dynamic';
export default async function HomePage() {
 const supabase = await createClient();
 const [{ data: series }, { data: products }] = await Promise.all([
  supabase.from('manga_series').select('id,title,slug,synopsis,genre,cover_path,publication_status').eq('publication_status','published').order('created_at',{ascending:false}).limit(12),
  supabase.from('products').select('id,title,slug,author,format,cover_path,price').eq('status','active').order('created_at',{ascending:false}).limit(12),
 ]);
 return <><section className="banner"><div className="banner-inner"><div><p className="eyebrow">WELCOME TO LOXADA BOOKS</p><h1>Your next favorite story starts here.</h1><p className="banner-syn">Discover manga, light novels, and stories from independent creators. Build your library and continue reading anytime.</p><div className="banner-actions"><Link className="button" href="/manga">Explore manga</Link><Link className="button button-ghost" href="/light-novels">Browse light novels</Link></div></div></div></section>
 <div className="sectionhead"><h2>Latest series</h2><Link href="/manga">View manga →</Link></div>
 {series?.length ? <div className="cover-grid">{series.map(item=><Link className="title-card" key={item.id} href={`/series/${item.slug}`}><div className="cover">{item.cover_path ? <img src={item.cover_path} alt={item.title}/> : <span>Cover coming soon</span>}</div><h3>{item.title}</h3><p>{item.genre || 'Manga'}</p></Link>)}</div> : <div className="empty-state catalog-empty"><h2>The shelves are waiting.</h2><p>No manga or light novels have been published yet. Add your own titles through Creator Studio after signing in.</p><Link href="/signup" className="button">Join Loxada Books</Link></div>}
 <div className="sectionhead"><h2>Books & merchandise</h2><Link href="/shop">Visit shop →</Link></div>
 {products?.length ? <div className="cover-grid">{products.map(item=><Link className="title-card" key={item.id} href={`/shop/${item.slug}`}><div className="cover">{item.cover_path ? <img src={item.cover_path} alt={item.title}/> : <span>Cover coming soon</span>}</div><h3>{item.title}</h3><p>{item.format} · ₱{Number(item.price).toFixed(2)}</p></Link>)}</div> : <div className="empty-state"><p>No store products yet.</p></div>}</>;
}
