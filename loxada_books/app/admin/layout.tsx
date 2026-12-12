import Link from 'next/link';
import {redirect} from 'next/navigation';
import {createClient} from '@/lib/supabase/server';
export default async function AdminLayout({children}:{children:React.ReactNode}){
 const sb=await createClient();const {data:{user}}=await sb.auth.getUser();if(!user)redirect('/login');
 const {data:p}=await sb.from('profiles').select('role,status').eq('id',user.id).maybeSingle();
 if(p?.role!=='admin'||p.status!=='active')redirect('/');
 return <><div className="sectionhead"><h1>Store administration</h1></div><nav className="catalog-toolbar"><Link href="/admin">Overview</Link><Link href="/admin/products">Products</Link><Link href="/admin/orders">Orders</Link><Link href="/admin/analytics">Analytics</Link></nav>{children}</>;
}
