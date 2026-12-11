<?php
require __DIR__.'/config.php';
$id=(int)($_GET['id']??0);
$q=db()->prepare("SELECT p.image_path,c.id chapter_id,c.access_type,c.status chapter_status,s.creator_id,s.publication_status FROM chapter_pages p JOIN chapters c ON c.id=p.chapter_id JOIN manga_series s ON s.id=c.series_id WHERE p.id=?");
$q->execute([$id]);$r=$q->fetch();
if(!$r||$r['chapter_status']!=='published'||$r['publication_status']!=='published'){http_response_code(404);exit;}
$viewer=user();$allowed=$r['access_type']==='free'||($viewer&&($viewer['role']==='admin'||(int)$viewer['id']===(int)$r['creator_id']));
if(!$allowed&&$viewer){$a=db()->prepare('SELECT 1 FROM user_library WHERE user_id=? AND chapter_id=?');$a->execute([$viewer['id'],$r['chapter_id']]);$allowed=(bool)$a->fetchColumn();}
if(!$allowed){http_response_code(403);exit;}
$base=realpath(__DIR__.'/uploads/pages');$file=realpath(__DIR__.'/'.$r['image_path']);if(!$base||!$file||strpos($file,$base.DIRECTORY_SEPARATOR)!==0||!is_file($file)){http_response_code(404);exit;}
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($file);if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)){http_response_code(415);exit;}
header('Content-Type: '.$mime);header('Content-Length: '.filesize($file));header('X-Content-Type-Options: nosniff');header('Cache-Control: private, max-age=300');readfile($file);
