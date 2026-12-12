'use server';
import {createClient} from '@/lib/supabase/server';
import {redirect} from 'next/navigation';
import {revalidatePath} from 'next/cache';
export async function checkout(form:FormData){
 const sb=await createClient();const {data:{user}}=await sb.auth.getUser();if(!user)redirect('/login');
 const {error}=await sb.rpc('checkout_demo',{p_recipient:String(form.get('recipient')??''),p_phone:String(form.get('phone')??''),p_address:String(form.get('address')??''),p_method:String(form.get('method')??'')});
 if(error)redirect('/checkout?error=1');
 revalidatePath('/cart');revalidatePath('/shop');revalidatePath('/orders');redirect('/orders');
}
