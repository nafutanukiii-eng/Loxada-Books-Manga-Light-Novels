import Link from 'next/link';
import { notFound } from 'next/navigation';
import { createClient } from '@/lib/supabase/server';
import { followSeries } from '../actions';

export const dynamic = 'force-dynamic';

export default async function SeriesPage({ params, searchParams }: { params: Promise<{ slug: string }>; searchParams: Promise<{ message?: string; error?: string }> }) {
  const { slug } = await params;
  const supabase = await createClient();
  const search = await searchParams;
  const { data: { user } } = await supabase.auth.getUser();
  const { data: series, error } = await supabase.from('manga_series')
    .select('id,title,slug,synopsis,genre,cover_path,series_type,publication_status,created_at')
    .eq('slug', slug).maybeSingle();
  if (error || !series || series.publication_status !== 'published') notFound();

  const { data: followedRow } = user ? await supabase.from('series_follows').select('id').eq('user_id', user.id).eq('series_id', series.id).maybeSingle() : { data: null };

  const table = series.series_type === 'light_novel' ? 'novel_chapters' : 'chapters';
  const { data: chapters } = await supabase.from(table)
    .select('id,chapter_number,title,synopsis,access_type,created_at')
    .eq('series_id', series.id).eq('status', 'published')
    .order('chapter_number', { ascending: true });

  return <>
    <p className="crumbs"><Link href="/">Discover</Link> / <Link href={series.series_type === 'light_novel' ? '/light-novels' : '/manga'}>{series.series_type === 'light_novel' ? 'Light Novels' : 'Manga'}</Link> / <b>{series.title}</b></p>
    {search.message && <p className="empty-state">{search.message}</p>}
    {search.error && <p className="alert">{search.error}</p>}
    <section className="card detail">
      <div className="cover big">{series.cover_path ? <img src={series.cover_path} alt={series.title}/> : <span>Cover coming soon</span>}</div>
      <div>
        <p className="eyebrow">{series.series_type === 'light_novel' ? 'LIGHT NOVEL' : 'MANGA'}{series.genre ? ' · ' + series.genre : ''}</p>
        <h1>{series.title}</h1>
        <p>{series.synopsis || 'A new story from the Loxada Books creator community.'}</p>
        <p className="muted">{chapters?.length ?? 0} published {chapters?.length === 1 ? 'chapter' : 'chapters'}</p>
        {user && <form action={followSeries}><input type="hidden" name="series_id" value={series.id}/><input type="hidden" name="slug" value={series.slug}/><button className="button" type="submit" disabled={!!followedRow}>{followedRow ? 'In your library' : 'Add to my library'}</button></form>}
        {!user && <Link className="button button-ghost" href="/login">Log in to save this series</Link>}
      </div>
    </section>
    <section className="sectionhead"><h2>Chapters</h2></section>
    {chapters?.length ? <div className="card">
      {chapters.map(chapter => <article className="chapter-row" key={chapter.id}>
        <div><strong>Chapter {chapter.chapter_number}{chapter.title ? ' — ' + chapter.title : ''}</strong>
          {chapter.synopsis && <p className="cr-syn">{chapter.synopsis}</p>}
        </div>
        <span className="muted">{chapter.access_type === 'paid' ? 'Paid' : 'Free'}</span>
      </article>)}
      <p className="muted">Reading access and chapter reader are being added in the next build stage.</p>
    </div> : <div className="empty-state"><h2>No chapters yet</h2><p>The creator hasn't published any chapters for this series.</p></div>}
  </>;
}
