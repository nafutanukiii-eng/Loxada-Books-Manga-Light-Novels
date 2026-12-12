import Link from 'next/link';
import { redirect } from 'next/navigation';
import { createClient } from '@/lib/supabase/server';
export default async function Orders(){
 const sb=await createClient();
 const {data:{user}}=await sb.auth.getUser();
 if(!user) redirect('/login');
 const {data:orders,error}=await sb.from('orders').select('id,order_number,total,payment_status,order_status,created_at').eq('user_id',user.id).order('created_at',{ascending:false});
 return <><div className="sectionhead"><h1>My Purchases</h1><Link className="button" href="/shop">Bookstore</Link></div>{error?<p>Unable to load purchases.</p>:!orders?.length?<div className="catalog-empty"><h2>No purchases yet</h2><Link href="/shop">Browse the bookstore</Link></div>:orders.map(o=><article className="title-card" key={o.id}><h3>{o.order_number}</h3><p>{new Date(o.created_at).toLocaleDateString('en-PH')}</p><p>Order: {o.order_status} · Payment: {o.payment_status}</p><strong>₱{Number(o.total).toFixed(2)}</strong></article>)}</>;
}
