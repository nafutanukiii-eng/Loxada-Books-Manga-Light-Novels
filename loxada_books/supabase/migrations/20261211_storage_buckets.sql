-- Loxada Books Storage buckets. Run in Supabase SQL Editor if these buckets do not exist.
insert into storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
values
  ('loxada-covers', 'loxada-covers', true, 12582912, array['image/jpeg','image/png','image/webp','image/svg+xml']),
  ('loxada-pages', 'loxada-pages', true, 12582912, array['image/jpeg','image/png','image/webp']),
  ('loxada-digital', 'loxada-digital', false, 52428800, array['application/pdf','application/epub+zip','application/zip'])
on conflict (id) do nothing;

-- Public read access for storefront artwork only.
create policy "Public can view Loxada covers" on storage.objects for select
  using (bucket_id = 'loxada-covers');
create policy "Public can view Loxada chapter pages" on storage.objects for select
  using (bucket_id = 'loxada-pages');

-- Authenticated authors/admins may upload artwork; final authorization should also
-- be enforced by database policies / server-side role checks before production use.
create policy "Authenticated users upload Loxada covers" on storage.objects for insert
  to authenticated with check (bucket_id = 'loxada-covers');
create policy "Authenticated users upload Loxada pages" on storage.objects for insert
  to authenticated with check (bucket_id = 'loxada-pages');
