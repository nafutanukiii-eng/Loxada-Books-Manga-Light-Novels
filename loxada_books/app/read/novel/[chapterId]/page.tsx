import Link from 'next/link';
import { notFound } from 'next/navigation';
import { createClient } from '@/lib/supabase/server';
import NovelReader from './NovelReader';

export const dynamic = 'force-dynamic';

export default async function NovelChapterPage({ params }: { params: Promise<{ chapterId: string }> }) {
  const { chapterId: rawId } = await params;
  const id = Number(rawId);
  if (!Number.isSafeInteger(id) || id <= 0) notFound();

  const supabase = await createClient();
  const { data: { user } } = await supabase.auth.getUser();
  const { data: chapter } = await supabase.from('novel_chapters')
    .select('id,series_id,chapter_number,title,content,status,access_type')
    .eq('id', id).maybeSingle();
  if (!chapter) notFound();

  const { data: series } = await supabase.from('manga_series')
    .select('id,title,slug,creator_id,publication_status')
    .eq('id', chapter.series_id).maybeSingle();
  if (!series) notFound();

  const isCreator = !!user && user.id === series.creator_id;
  if (chapter.status !== 'published' || series.publication_status !== 'published') {
    if (!isCreator) notFound();
  }
  if (chapter.access_type === 'paid' && !isCreator) {
    return <div className="empty-state">
      <p className="eyebrow">PREMIUM CHAPTER</p><h1>Chapter access required</h1>
      <p>This light-novel chapter is paid. Paid novel entitlements are not connected to the current user library schema yet, so it remains locked rather than exposing its content.</p>
      <p><Link href={`/series/${series.slug}`}>Return to {series.title}</Link></p>
    </div>;
  }

  const { data: chapters } = await supabase.from('novel_chapters')
    .select('id,chapter_number').eq('series_id', series.id).eq('status', 'published')
    .order('chapter_number', { ascending: true });
  const index = (chapters ?? []).findIndex((item) => item.id === chapter.id);
  const previous = index > 0 ? chapters?.[index - 1] : null;
  const next = index >= 0 && index < (chapters?.length ?? 0) - 1 ? chapters?.[index + 1] : null;
  const href = (chapterId: number) => `/read/novel/${chapterId}`;

  return <>
    <div className="reader-head">
      <p className="crumbs"><Link href={`/series/${series.slug}`}>{series.title}</Link> / Chapter {chapter.chapter_number}</p>
      <p className="eyebrow">LIGHT NOVEL READER</p>
      <h1>{chapter.title || `Chapter ${chapter.chapter_number}`}</h1>
      <p className="muted">{series.title}</p>
    </div>
    <NovelReader chapterId={chapter.id} content={chapter.content} backHref={`/series/${series.slug}`}
      previousHref={previous ? href(previous.id) : null} nextHref={next ? href(next.id) : null} />
  </>;
}
