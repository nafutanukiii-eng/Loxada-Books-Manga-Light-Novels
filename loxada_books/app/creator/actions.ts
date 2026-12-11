'use server';

import { redirect } from 'next/navigation';
import { revalidatePath } from 'next/cache';
import { createClient } from '@/lib/supabase/server';

const clean = (value: FormDataEntryValue | null) => String(value ?? '').trim();
const slugify = (value: string) => value.toLowerCase().normalize('NFKD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 70);

export async function applyAsCreator(formData: FormData) {
  const supabase = await createClient();
  const { data: { user } } = await supabase.auth.getUser();
  if (!user) redirect('/login');

  const pen_name = clean(formData.get('pen_name'));
  const biography = clean(formData.get('biography'));
  const portfolio_url = clean(formData.get('portfolio_url'));
  if (pen_name.length < 2) redirect('/creator?error=Enter+a+pen+name.');

  const { data: existing } = await supabase.from('author_applications')
    .select('id,status').eq('user_id', user.id).in('status', ['pending','approved']).maybeSingle();
  if (existing?.status === 'approved') redirect('/creator?message=Your+creator+account+is+already+approved.');
  if (existing?.status === 'pending') redirect('/creator?message=Your+application+is+already+under+review.');

  const { error } = await supabase.from('author_applications')
    .insert({ user_id: user.id, pen_name, biography, portfolio_url: portfolio_url || null });
  if (error) redirect('/creator?error=' + encodeURIComponent(error.message));
  revalidatePath('/creator');
  redirect('/creator?message=Your+creator+application+was+submitted.');
}

export async function createSeries(formData: FormData) {
  const supabase = await createClient();
  const { data: { user } } = await supabase.auth.getUser();
  if (!user) redirect('/login');

  const { data: profile } = await supabase.from('profiles').select('role,status').eq('id', user.id).maybeSingle();
  if (profile?.role !== 'author' || profile.status !== 'active') redirect('/creator?error=Your+creator+application+must+be+approved+first.');

  const title = clean(formData.get('title'));
  const synopsis = clean(formData.get('synopsis'));
  const genre = clean(formData.get('genre'));
  const series_type = clean(formData.get('series_type')) === 'light_novel' ? 'light_novel' : 'manga';
  if (title.length < 2) redirect('/creator?error=Series+title+is+required.');

  const baseSlug = slugify(title);
  const slug = baseSlug ? baseSlug + '-' + crypto.randomUUID().slice(0, 8) : crypto.randomUUID();
  const { error } = await supabase.from('manga_series').insert({
    creator_id: user.id, title, slug, synopsis, genre, series_type, publication_status: 'draft'
  });
  if (error) redirect('/creator?error=' + encodeURIComponent(error.message));
  revalidatePath('/creator');
  redirect('/creator?message=Draft+series+created.');
}
