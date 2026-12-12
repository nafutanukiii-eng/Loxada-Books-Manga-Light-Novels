import Link from 'next/link';
import {redirect} from 'next/navigation';
import {createClient} from '@/lib/supabase/server';
import {changeCart} from '../shop/actions';
export default async function Cart({searchParams}:{searchParams:Promise<{error?:string}>}){
 const sb=await createClient(); const {data:{user}}=await sb.auth.getUser(); if(!user) redirect('/login');
 const {data:items,error}=await sb.from('cart_items').select('id,quantity,edition,products(title,price,stock)').eq('user_id',user.id);
 const rows=(items??[]).map(i=>({...i,product:Array.isArray(i.products)?i.products[0]:i.products}));
 const total=rows.reduce((sum,i)=>sum+Number(i.product?.price??0)*i.quantity,0);
 return <><div className="sectionhead"><h1>Shopping cart</h1><Link href="/shop">Continue shopping</Link></div>{(await searchParams).error&&<p role="alert">Unable to update cart. Check quantity and stock.</p>}{error?<p>Unable to load cart.</p>:!rows.length?<p>Your cart is empty.</p>:<>{rows.map(i=><article className="title-card" key={i.id}><h3>{i.product?.title??'Unavailable product'}</h3><p>₱{Number(i.product?.price??0).toFixed(2)}</p><form action={changeCart}><input type="hidden" name="id" value={i.id}/><label>Quantity <input type="number" name="quantity" min="0" max="50" defaultValue={i.quantity} required/></label><button className="button">Update</button></form><form action={changeCart}><input type="hidden" name="id" value={i.id}/><input type="hidden" name="quantity" value="0"/><button className="button button-ghost">Remove</button></form></article>)}<h2>Subtotal: ₱{total.toFixed(2)}</h2><Link className="button" href="/checkout">Proceed to checkout</Link></>}</>;
}
