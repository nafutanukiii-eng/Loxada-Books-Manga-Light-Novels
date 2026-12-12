import Link from 'next/link';
import {createClient} from '@/lib/supabase/server';
import {redirect} from 'next/navigation';
import {checkout} from './actions';
export default async function Checkout({searchParams}:{searchParams:Promise<{error?:string}>}){
 const sb=await createClient();const {data:{user}}=await sb.auth.getUser();if(!user)redirect('/login');
 const {data:items,error}=await sb.from('cart_items').select('quantity,products(title,price)').eq('user_id',user.id);
 const rows=(items??[]).map(i=>({...i,p:Array.isArray(i.products)?i.products[0]:i.products}));
 const total=rows.reduce((s,i)=>s+i.quantity*Number(i.p?.price??0),0);
 return <><div className="sectionhead"><h1>Checkout</h1><Link href="/cart">Back to cart</Link></div><p>Demonstration only. No real payment or delivery. Demo shipping is free.</p>{(await searchParams).error&&<p role="alert">Order could not be placed. Check your details and available stock.</p>}{error||!rows.length?<p>Cart unavailable or empty.</p>:<div className="checkout-grid"><form className="checkout-panel" action={checkout}><h2>Delivery details</h2><label>Recipient<input name="recipient" required maxLength={100}/></label><label>Phone<input name="phone" type="tel" required minLength={7} maxLength={30}/></label><label>Address<textarea name="address" required minLength={5} maxLength={500}/></label><label>Demo payment method<select name="method"><option>GCash</option><option>Maya</option><option>COD</option></select></label><button className="button">Place demo order</button></form><section className="checkout-panel"><h2>Order summary</h2>{rows.map((i,k)=><p key={k}>{i.p?.title??'Unavailable'} × {i.quantity} — ₱{(Number(i.p?.price??0)*i.quantity).toFixed(2)}</p>)}<h3>Total ₱{total.toFixed(2)}</h3></section></div>}</>;
}
