import Link from 'next/link';
import { redirect } from 'next/navigation';
import { createClient } from '@/lib/supabase/server';
import { unfollowSeries } from './actions';

export const dynamic = 'force-dynamic';

export default async function LibraryPage() {
  const supabase = await createClient();
  const { data: { user } } = await supabase.auth.getUser();
  if (!user) redirect('/login?message=' + encodeURIComponent('Log in to view your library.'));

  const [{ data: follows }, { data: progress }] = await Promise.all([
    supabase.from('series_follows')
      .select('series_id,created_at,manga_series!series_follows_series_id_fkey(id,title,slug,series_type,cover_path,publication_status)')
      .eq('user_id', user.id).order('created_at', { ascending: false }),
    supabase.from('reading_progress')
      .select('series_id,chapter_id,page_number,updated_at,manga_series!reading_progress_series_id_fkey(id,title,slug,series_type,cover_path),chapters!reading_progress_chapter_id_fkey(chapter_number,title)')
      .eq('user_id', user.id).order('updated_at', { ascending: false }).limit(20),
  ]);

  return <>
    <div className="page-head">
      <p className="eyebrow">YOUR SPACE</p>
      <h1>My Library</h1>
      <p>Your followed stories and reading activity, all in one place.</p>
    </div>
    <section className="sectionhead"><h2>Following</h2><span className="muted">{follows?.length ?? 0} series</span></section>
    {follows?.length ? <div className="cover-grid">
      {follows.map((entry: any) => {
        const series = entry.manga_series;
        if (!series || series.publication_status !== 'published') return null;
        return <article className="title-card" key={entry.series_id}>
          <Link href={`/series/${series.slug}`}>
            <div className="cover">{series.cover_path ? <img src={series.cover_path} alt={series.title}/> : <span>Cover coming soon</span>}</div>
            <h3>{series.title}</h3>
            <p>{series.series_type === 'light_novel' ? 'Light Novel' : 'Manga'}</p>
          </Link>
          <form action={unfollowSeries}><input type="hidden" name="series_id" value={entry.series_id}/><button className="button button-sm button-ghost" type="submit">Unfollow</button></form>
        </article>;
      })}
    </div> : <div className="empty-state"><h2>Your library is waiting</h2><p>Follow a manga or light novel to keep it here.</p><Link className="button" href="/manga">Explore manga</Link></div>}

    <section className="sectionhead"><h2>Continue reading</h2><span className="muted">{progress?.length ?? 0} recent items</span></section>
    {progress?.length ? <div className="card">
      {progress.map((entry: any) => {
        const series = entry.manga_series, chapter = entry.chapters;
        if (!series) return null;
        return <Link className="chapter-row" href={`/read/manga/${entry.chapter_id}?page=${entry.page_number}`} key={entry.series_id}>
          <div className="cr-top"><strong>{series.title}</strong><span className="muted">Page {entry.page_number}</span></div>
          <div className="cr-bottom"><span>Chapter {chapter?.chapter_number ?? '—'}{chapter?.title ? ' · ' + chapter.title : ''}</span><span className="muted">Continue reading →</span></div>
        </Link>;
      })}
    </div> : <div className="empty-state"><p>Your manga reading progress will appear here when you start reading.</p></div>}
  </>;
}
