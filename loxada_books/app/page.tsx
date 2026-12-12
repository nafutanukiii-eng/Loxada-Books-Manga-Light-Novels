import Link from 'next/link';
import { createClient } from '@/lib/supabase/server';
export const dynamic = 'force-dynamic';
export default async function HomePage(){
 const supabase=await createClient();
 const [{data:series,error},{data:products},{data:chapters}]=await Promise.all([
 supabase.from('manga_series').select('id,title,slug,synopsis,genre,cover_path,series_type').eq('publication_status','published').order('id',{ascending:false}).limit(12),
 supabase.from('products').select('id,title,slug,format,cover_path,price').eq('status','active').limit(6),
 supabase.from('chapters').select('id,series_id,chapter_number,title,created_at').eq('status','published').order('created_at',{ascending:false}).limit(24)
 ]);
 const cover=(p:string|null)=>p?(/^https?:\/\//i.test(p)?p:supabase.storage.from('loxada-covers').getPublicUrl(p).data.publicUrl):null;

 return <><section className="collection-hero"><div><span className="collection-kicker">THE LOXADA COLLECTION</span><h1>Your next great<br/>adventure awaits.</h1><Link className="button" href="/manga">Explore collection</Link></div><div className="collection-books">{series?.slice(0,2).map(item=><Link key={item.id} href={'/series/'+item.slug} className="collection-book">{cover(item.cover_path)?<img src={cover(item.cover_path)!} alt={item.title}/>:<span>{item.title}</span>}</Link>)}</div></section>
 <div className="sectionhead"><h2>Recently updated</h2><Link href="/manga">View all →</Link></div>
 {error?<p className="empty-state">Unable to load titles. Please try again.</p>:<div className="dex-updates collection-updates dex-feed">{series?.filter(item=>chapters?.some(c=>c.series_id===item.id)).map(item=><article className="dex-update" key={item.id}><Link className="dex-thumb" href={'/series/'+item.slug}>{cover(item.cover_path)&&<img src={cover(item.cover_path)!} alt={item.title}/>}</Link><div className="dex-info"><Link className="dex-title" href={'/series/'+item.slug}>{item.title}</Link><small>{item.genre}</small>{chapters?.filter(c=>c.series_id===item.id).slice(0,3).map(c=><Link className="dex-chapter" key={c.id} href={'/read/manga/'+c.id}><span>Chapter {c.chapter_number}{c.title?' · '+c.title:''}</span><time>{new Date(c.created_at).toLocaleDateString('en-PH',{month:'short',day:'numeric'})}</time></Link>)}<Link className="dex-all" href={"/series/"+item.slug}>Show all chapters →</Link></div></article>)}</div>}
 <div className="sectionhead"><h2>Recently Added</h2><Link href="/manga">View all →</Link></div><div className="lox-recent dex-shelf">{series?.map(item=><Link className="title-card" key={item.id} href={'/series/'+item.slug}><div className="cover">{cover(item.cover_path)&&<img src={cover(item.cover_path)!} alt={item.title}/>}</div><h3>{item.title}</h3><p>{item.genre}</p></Link>)}</div>
 {!!products?.length&&<><div className="sectionhead"><h2>From the Store</h2><Link href="/shop">Browse all →</Link></div><div className="lox-market">{products.map(p=><Link className="title-card" key={p.id} href={'/shop#product-'+p.id}><div className="cover">{cover(p.cover_path)&&<img src={cover(p.cover_path)!} alt={p.title}/>}<span className="fmt-badge">{p.format}</span><span className="price-badge">₱{Number(p.price).toFixed(2)}</span></div><h3>{p.title}</h3></Link>)}</div></>}
 </>;
}