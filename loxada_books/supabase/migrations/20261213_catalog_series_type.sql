-- Catalog compatibility and publishing type.
-- The Next.js storefront filters manga and light novels by series_type.
alter table public.manga_series
  add column if not exists series_type text not null default 'manga'
  check (series_type in ('manga','light_novel'));

create index if not exists manga_series_type_status_created_idx
  on public.manga_series(series_type, publication_status, created_at desc);

-- Public readers may see only published chapters. Creators can see their own drafts.
drop policy if exists "public read published chapters" on public.chapters;
create policy "public read published chapters" on public.chapters
  for select to anon, authenticated
  using (
    (status = 'published' and exists (
      select 1 from public.manga_series s
      where s.id = chapters.series_id and s.publication_status = 'published'
    ))
    or exists (
      select 1 from public.manga_series s
      where s.id = chapters.series_id and s.creator_id = auth.uid()
    )
  );

drop policy if exists "public read published novels" on public.novel_chapters;
create policy "public read published novels" on public.novel_chapters
  for select to anon, authenticated
  using (
    (status = 'published' and exists (
      select 1 from public.manga_series s
      where s.id = novel_chapters.series_id and s.publication_status = 'published'
    ))
    or exists (
      select 1 from public.manga_series s
      where s.id = novel_chapters.series_id and s.creator_id = auth.uid()
    )
  );
