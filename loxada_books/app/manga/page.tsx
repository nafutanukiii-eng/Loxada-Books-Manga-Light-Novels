import Link from 'next/link';
import { createClient } from '@/lib/supabase/server';
export const dynamic = 'force-dynamic';
export default async function MangaPage({searchParams}:{searchParams:Promise<{q?:string}>}) {
 const q=((await searchParams).q??'').trim().slice(0,80), sb=await createClient();
 let req=sb.from('manga_series').select('id,title,slug,genre,cover_path').eq('series_type','manga').eq('publication_status','published').order('created_at',{ascending:false});
 if(q) req=req.ilike('title',`%${q.replace(/[%_]/g,'')}%`);
 const {data,error}=await req.limit(60);
 return <><div className="page-head"><p className="eyebrow">THE MANGA SHELF</p><h1>Manga</h1><p>Explore published manga series from Loxada creators.</p></div>
 <form className="catalog-toolbar" action="/manga" method="get" role="search"><input name="q" type="search" defaultValue={q} placeholder="Search manga titles…" aria-label="Search manga titles"/><button className="button button-sm">Search</button>{q&&<Link className="button button-sm button-ghost" href="/manga">Clear</Link>}</form>
 {error?<div className="empty-state"><h2>We couldn't load the manga shelf.</h2><p>Please refresh and try again.</p></div>:data?.length?<div className="cover-grid">{data.map(x=><Link className="title-card" key={x.id} href={`/series/${x.slug}`}><div className="cover">{x.cover_path?<img src={/^https?:\/\//i.test(x.cover_path)?x.cover_path:sb.storage.from('loxada-covers').getPublicUrl(x.cover_path).data.publicUrl} alt={x.title} loading="lazy"/>:<span>Cover coming soon</span>}</div><h3>{x.title}</h3><p>{x.genre||'Manga'}</p></Link>)}</div>:<div className="empty-state"><h2>{q?'No matching manga found':'No manga published yet'}</h2><p>{q?'Try another title or clear your search.':'New titles will appear here when creators publish them.'}</p></div>}</>;
}