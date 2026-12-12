import {addCart} from './actions';
import Link from 'next/link';
import { createClient } from '@/lib/supabase/server';
export default async function Shop() {
 const sb=await createClient();
 const {data:products,error}=await sb.from('products').select('id,title,slug,format,cover_path,price,stock').eq('status','active').order('title');
 return <><div className="sectionhead"><h1>Bookstore</h1></div>{error?<p>Unable to load the bookstore. Please try again.</p>:!products?.length?<div className="catalog-empty"><h2>No products available yet</h2><p>Books will appear here once they are listed for sale.</p><Link className="button" href="/manga">Browse manga</Link></div>:<div className="cover-grid">{products.map(p=><article id={"product-"+p.id} className="title-card" key={p.id}>{p.cover_path&&<img alt={p.title} src={/^https?:\/\//i.test(p.cover_path)?p.cover_path:sb.storage.from('loxada-covers').getPublicUrl(p.cover_path).data.publicUrl}/>}<h3>{p.title}</h3><span className="fmt-badge">{p.format}</span><p className="price-badge">₱{Number(p.price).toFixed(2)}</p><p>{p.stock>0?'In stock':'Out of stock'}</p><form action={addCart}><input type="hidden" name="id" value={p.id}/><input type="number" name="quantity" min="1" max={Math.min(50,p.stock)} defaultValue="1" aria-label="Quantity" required/><button className="button" disabled={p.stock<1}>Add to cart</button></form></article>)}</div>}</>;
}
