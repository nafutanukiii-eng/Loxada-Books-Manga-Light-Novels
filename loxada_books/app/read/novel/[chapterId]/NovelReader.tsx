'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';

export default function NovelReader({ chapterId, content, previousHref, nextHref, backHref }: {
  chapterId: number;
  content: string;
  previousHref: string | null;
  nextHref: string | null;
  backHref: string;
}) {
  const [fontSize, setFontSize] = useState(18);
  const [theme, setTheme] = useState<'paper' | 'night' | 'sepia'>('paper');
  const [bookmarked, setBookmarked] = useState(false);

  useEffect(() => {
    try {
      const saved = JSON.parse(localStorage.getItem('loxada-reader-preferences') || '{}');
      if (typeof saved.fontSize === 'number') setFontSize(Math.min(26, Math.max(14, saved.fontSize)));
      if (saved.theme === 'paper' || saved.theme === 'night' || saved.theme === 'sepia') setTheme(saved.theme);
      const marks = JSON.parse(localStorage.getItem('loxada-novel-bookmarks') || '[]') as number[];
      setBookmarked(marks.includes(chapterId));
      localStorage.setItem('loxada-novel-last-read', String(chapterId));
    } catch { /* Browser storage may be unavailable. */ }
  }, [chapterId]);

  function updateFont(value: number) {
    setFontSize(value);
    try { localStorage.setItem('loxada-reader-preferences', JSON.stringify({ fontSize: value, theme })); } catch {}
  }
  function updateTheme(value: 'paper' | 'night' | 'sepia') {
    setTheme(value);
    try { localStorage.setItem('loxada-reader-preferences', JSON.stringify({ fontSize, theme: value })); } catch {}
  }
  function toggleBookmark() {
    const next = !bookmarked;
    setBookmarked(next);
    try {
      const marks = JSON.parse(localStorage.getItem('loxada-novel-bookmarks') || '[]') as number[];
      localStorage.setItem('loxada-novel-bookmarks', JSON.stringify(next ? [...new Set([...marks, chapterId])] : marks.filter((id) => id !== chapterId)));
    } catch {}
  }

  return (
    <section className={`novel-reader novel-${theme}`}>
      <div className="reader-tools">
        <label>Text size
          <input type="range" min="14" max="26" value={fontSize} onChange={(event) => updateFont(Number(event.target.value))} />
          <span>{fontSize}px</span>
        </label>
        <label>Reading theme
          <select value={theme} onChange={(event) => updateTheme(event.target.value as 'paper' | 'night' | 'sepia')}>
            <option value="paper">Paper</option><option value="sepia">Sepia</option><option value="night">Night</option>
          </select>
        </label>
        <button type="button" onClick={toggleBookmark}>{bookmarked ? '★ Bookmarked' : '☆ Bookmark chapter'}</button>
      </div>
      <article className="novel-content" style={{ fontSize: `${fontSize}px` }}>
        {content.split(/\n{2,}/).map((paragraph, index) => <p key={index}>{paragraph.trim()}</p>)}
      </article>
      <div className="reader-nav">
        {previousHref ? <Link href={previousHref}>← Previous chapter</Link> : <span />}
        <Link href={backHref}>Chapter list</Link>
        {nextHref ? <Link className="primary" href={nextHref}>Next chapter →</Link> : <span />}
      </div>
      <p className="reader-progress">Your novel reading position and bookmarks are saved on this device.</p>
    </section>
  );
}
