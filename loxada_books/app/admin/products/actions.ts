'use server';
import {createClient} from '@/lib/supabase/server';
import {redirect} from 'next/navigation';
import {revalidatePath} from 'next/cache';
export async function updateProduct(form:FormData){
 const sb=await createClient();const {data:{user}}=await sb.auth.getUser();if(!user)redirect('/login');
 const {data:p}=await sb.from('profiles').select('role,status').eq('id',user.id).maybeSingle();if(p?.role!=='admin'||p.status!=='active')redirect('/');
 const id=Number(form.get('id')),price=Number(form.get('price')),stock=Number(form.get('stock')),status=String(form.get('status'));
 if(!Number.isSafeInteger(id)||!Number.isFinite(price)||price<0||price>1000000||!Number.isInteger(stock)||stock<0||stock>1000000||!['draft','active','archived'].includes(status))redirect('/admin/products?error=1');
 const {error}=await sb.from('products').update({price,stock,status}).eq('id',id).select('id').single();if(error)redirect('/admin/products?error=1');
 revalidatePath('/admin/products');revalidatePath('/shop');revalidatePath('/');
}
