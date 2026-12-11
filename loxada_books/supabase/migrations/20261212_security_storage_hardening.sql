-- Restrict the Auth profile bootstrap trigger function to trigger execution only.
revoke all on function public.handle_new_user() from public;
revoke all on function public.handle_new_user() from anon;
revoke all on function public.handle_new_user() from authenticated;

-- Paid chapter artwork must never be retrievable through a public object URL.
update storage.buckets set public = false where id = 'loxada-pages';
drop policy if exists "public read loxada pages" on storage.objects;
drop policy if exists "public read pages" on storage.objects;
