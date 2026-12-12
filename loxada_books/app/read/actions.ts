'use server';

import { createClient } from '@/lib/supabase/server';

export async function saveMangaProgress(chapterId: number, seriesId: number, pageNumber: number) {
  if (!Number.isSafeInteger(chapterId) || chapterId <= 0 ||
      !Number.isSafeInteger(seriesId) || seriesId <= 0 ||
      !Number.isSafeInteger(pageNumber) || pageNumber <= 0) return { ok: false };

  const supabase = await createClient();
  const { data: { user } } = await supabase.auth.getUser();
  if (!user) return { ok: false };

  const { error } = await supabase.from('reading_progress').upsert({
    user_id: user.id,
    series_id: seriesId,
    chapter_id: chapterId,
    page_number: pageNumber,
    updated_at: new Date().toISOString(),
  }, { onConflict: 'user_id,series_id' });

  return { ok: !error };
}
