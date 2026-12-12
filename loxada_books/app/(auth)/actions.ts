'use server';

import { redirect } from 'next/navigation';
import { createClient } from '@/lib/supabase/server';

const PRODUCTION_SITE_URL = 'https://loxadabooksmangalightnovels-ruddy.vercel.app';

function getSiteUrl() {
  const previewHost = process.env.VERCEL_ENV === 'preview' ? process.env.VERCEL_URL : undefined;
  const configured = previewHost ? `https://${previewHost}` : process.env.NEXT_PUBLIC_SITE_URL?.trim();
  const value = configured || PRODUCTION_SITE_URL;
  try {
    const url = new URL(value);
    return url.protocol === 'https:' && !['localhost','127.0.0.1','[::1]'].includes(url.hostname) ? url.origin : PRODUCTION_SITE_URL;
  } catch {
    return PRODUCTION_SITE_URL;
  }
}

export async function signIn(formData: FormData) {
  const email = String(formData.get('email') || '').trim();
  const password = String(formData.get('password') || '');
  if (!email || !password) redirect('/login?error=' + encodeURIComponent('Enter your email and password.'));
  const supabase = await createClient();
  const { error } = await supabase.auth.signInWithPassword({ email, password });
  if (error) redirect('/login?error=' + encodeURIComponent('Unable to sign in. Check your credentials and email verification, or try again later.'));
  redirect('/');
}

export async function signUp(formData: FormData) {
  const display_name = String(formData.get('display_name') || '').trim();
  const email = String(formData.get('email') || '').trim();
  const password = String(formData.get('password') || '');
  if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) redirect('/signup?error=' + encodeURIComponent('Enter a valid email address.'));
  if (!display_name || display_name.length > 100) redirect('/signup?error=' + encodeURIComponent('Enter a display name.'));
  if (password.length < 8) redirect('/signup?error=' + encodeURIComponent('Password must be at least 8 characters.'));
  const supabase = await createClient();
  const { error } = await supabase.auth.signUp({
    email,
    password,
    options: {
      data: { display_name },
      emailRedirectTo: `${getSiteUrl()}/auth/callback`,
    },
  });
  if (error) redirect('/signup?error=' + encodeURIComponent(error.message));
  redirect('/login?message=' + encodeURIComponent('Check your email to confirm your account.'));
}

export async function requestPasswordReset(formData: FormData) {
  const email = String(formData.get('email') || '').trim();
  if (!email) redirect('/forgot-password?error=' + encodeURIComponent('Enter your email address.'));
  const supabase = await createClient();
  const { error } = await supabase.auth.resetPasswordForEmail(email, {
    redirectTo: `${getSiteUrl()}/auth/confirm?next=/update-password`,
  });
  if (error) redirect('/forgot-password?error=' + encodeURIComponent(error.message));
  redirect('/forgot-password?message=' + encodeURIComponent('If an account exists for that email, a password reset link has been sent. Check your inbox, including Spam.'));
}

export async function updatePassword(formData: FormData) {
  const password = String(formData.get('password') || '');
  const confirmPassword = String(formData.get('confirm_password') || '');
  if (password.length < 8) redirect('/update-password?error=' + encodeURIComponent('Password must be at least 8 characters.'));
  if (password !== confirmPassword) redirect('/update-password?error=' + encodeURIComponent('The passwords do not match.'));
  const supabase = await createClient();
  const { data: { user } } = await supabase.auth.getUser();
  if (!user) redirect('/forgot-password?error=' + encodeURIComponent('Your reset session is missing or expired. Request a new reset link.'));
  const { error } = await supabase.auth.updateUser({ password });
  if (error) redirect('/update-password?error=' + encodeURIComponent(error.message));
  await supabase.auth.signOut();
  redirect('/login?message=' + encodeURIComponent('Your password has been updated. You can now log in.'));
}
