'use server';
import { redirect } from 'next/navigation';
import { createClient } from '@/lib/supabase/server';

export async function signIn(formData: FormData) {
 const email=String(formData.get('email')||'').trim(); const password=String(formData.get('password')||'');
 const supabase=await createClient(); const {error}=await supabase.auth.signInWithPassword({email,password});
 if(error) redirect('/login?error='+encodeURIComponent(error.message));
 redirect('/');
}
export async function signUp(formData: FormData) {
 const display_name=String(formData.get('display_name')||'').trim(); const email=String(formData.get('email')||'').trim(); const password=String(formData.get('password')||'');
 if(password.length<8) redirect('/signup?error='+encodeURIComponent('Password must be at least 8 characters.'));
 const supabase=await createClient(); const {error}=await supabase.auth.signUp({email,password,options:{data:{display_name},emailRedirectTo:`${process.env.NEXT_PUBLIC_SITE_URL || 'http://localhost:3000'}/auth/callback`}});
 if(error) redirect('/signup?error='+encodeURIComponent(error.message));
 redirect('/login?message='+encodeURIComponent('Check your email to confirm your account.'));
}
