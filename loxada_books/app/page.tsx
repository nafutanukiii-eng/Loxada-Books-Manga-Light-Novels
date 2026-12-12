import Link from 'next/link';
import { createClient } from '@/lib/supabase/server';
export const dynamic = 'force-dynamic';
export default async function HomePage(){
 const supabase=await createClient();
 const [{data:series,error},{data:products},{data:chapters}]=await Promise.all([
 supabase.from('manga_series').select('id,title,slug,synopsis,genre,cover_path').eq('publication_status','published').order('id',{ascending:false}).limit(12),
 supabase.from('products').select('id,title,slug,format,cover_path,price').eq('status','active').limit(6),
 supabase.from('chapters').select('id,series_id,chapter_number,title').eq('status','published').order('id',{ascending:false}).limit(24)
 ]);
 const cover=(p:string|null)=>p?(/^https?:\/\//i.test(p)?p:supabase.storage.from('loxada-covers').getPublicUrl(p).data.publicUrl):null;
 const feature=series?.[0];
 return <><nav className="lox-discovery" aria-label="Browse collections"><Link href="/manga"><strong>Manga</strong><small>Explore illustrated stories</small></Link><Link href="/light-novels"><strong>Light novels</strong><small>Discover new worlds</small></Link><Link href="/library"><strong>My library</strong><small>Your reading collection</small></Link></nav>{feature&&<section className="banner">{cover(feature.cover_path)&&<img className="banner-bg" src={cover(feature.cover_path)!} alt=""/>}<div className="banner-inner"><Link className="banner-cover" href={'/series/'+feature.slug}>{cover(feature.cover_path)&&<img src={cover(feature.cover_path)!} alt={feature.title}/>}</Link><div><span className="eyebrow">FEATURED TITLE</span><h1>{feature.title}</h1><div className="banner-tags">{(feature.genre||'').split(/[/,]/).filter(Boolean).map((g:string)=><span className="tag" key={g}>{g.trim()}</span>)}</div><p className="banner-syn">{feature.synopsis}</p><div className="banner-actions"><Link className="button" href={'/series/'+feature.slug}>Start reading</Link><Link className="btn-ghost" href={'/series/'+feature.slug}>View title</Link></div></div></div></section>}
 <div className="sectionhead"><h2>Latest Updates</h2><Link href="/manga">View all →</Link></div>
 {error?<p className="empty-state">Unable to load titles. Please try again.</p>:<div className="lox-updates">{series?.map(item=><Link className="lox-update-card" key={item.id} href={'/series/'+item.slug}><div className="cover">{cover(item.cover_path)&&<img src={cover(item.cover_path)!} alt={item.title}/>}</div><h3>{item.title}</h3><p>{chapters?.filter(c=>c.series_id===item.id).slice(0,2).map(c=>'Chapter '+c.chapter_number).join(' · ')||item.genre}</p></Link>)}</div>}
 <div className="sectionhead"><h2>Recently Added</h2><Link href="/manga">View all →</Link></div><div className="lox-recent">{series?.map(item=><Link className="title-card" key={item.id} href={'/series/'+item.slug}><div className="cover">{cover(item.cover_path)&&<img src={cover(item.cover_path)!} alt={item.title}/>}</div><h3>{item.title}</h3><p>{item.genre}</p></Link>)}</div>
 {!!products?.length&&<><div className="sectionhead"><h2>From the Store</h2><Link href="/shop">Browse all →</Link></div><div className="lox-market">{products.map(p=><Link className="title-card" key={p.id} href={'/shop/'+p.slug}><div className="cover">{cover(p.cover_path)&&<img src={cover(p.cover_path)!} alt={p.title}/>}<span className="fmt-badge">{p.format}</span><span className="price-badge">₱{Number(p.price).toFixed(2)}</span></div><h3>{p.title}</h3></Link>)}</div></>}
 </>;
}