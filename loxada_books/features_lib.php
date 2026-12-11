<?php
/** Loxada Books Phase 1 business logic. Keep database-specific SQL isolated here. */
function feature_notify(int $uid,string $type,string $title,string $body,?string $link=null):void{
 $q=db()->prepare('INSERT INTO notifications(user_id,type,title,body,link) VALUES(?,?,?,?,?)');$q->execute([$uid,$type,$title,$body,$link]);
}
function feature_record_series_view(int $seriesId):void{
 // MySQL upsert isolated here; PG: INSERT ... ON CONFLICT(series_id,view_date) DO UPDATE SET views=series_views.views+1.
 $q=db()->prepare('INSERT INTO series_views(series_id,view_date,views) VALUES(?,CURRENT_DATE,1) ON DUPLICATE KEY UPDATE views=views+1');$q->execute([$seriesId]);
}
function feature_followed(int $uid,int $sid):bool{$q=db()->prepare('SELECT 1 FROM series_follows WHERE user_id=? AND series_id=?');$q->execute([$uid,$sid]);return (bool)$q->fetchColumn();}
function feature_can_read(int $uid,int $chapterId):bool{
 $q=db()->prepare("SELECT c.access_type,c.series_id,s.creator_id,s.publication_status,c.status FROM chapters c JOIN manga_series s ON s.id=c.series_id WHERE c.id=?");$q->execute([$chapterId]);$c=$q->fetch();if(!$c||$c['status']!=='published'||$c['publication_status']!=='published')return false;
 $u=user();if($u&&($u['role']==='admin'||(int)$u['id']===(int)$c['creator_id']))return true;if($c['access_type']==='free')return true;
 $q=db()->prepare('SELECT 1 FROM user_library WHERE user_id=? AND chapter_id=?');$q->execute([$uid,$chapterId]);return (bool)$q->fetchColumn();
}
function feature_save_progress(int $uid,int $chapterId,int $pageNo):void{
 if(!feature_can_read($uid,$chapterId))throw new RuntimeException('You are not allowed to save progress for this chapter.');
 $q=db()->prepare('SELECT series_id FROM chapters WHERE id=?');$q->execute([$chapterId]);$sid=(int)$q->fetchColumn();if(!$sid)throw new RuntimeException('Chapter not found.');
 $q=db()->prepare('SELECT COUNT(*) FROM chapter_pages WHERE chapter_id=?');$q->execute([$chapterId]);$max=max(1,(int)$q->fetchColumn());$pageNo=max(1,min($max,$pageNo));
 // MySQL upsert isolated here; PostgreSQL port: INSERT ... ON CONFLICT(user_id,series_id) DO UPDATE.
 $q=db()->prepare('INSERT INTO reading_progress(user_id,series_id,chapter_id,page_number) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE chapter_id=VALUES(chapter_id),page_number=VALUES(page_number),updated_at=CURRENT_TIMESTAMP');$q->execute([$uid,$sid,$chapterId,$pageNo]);
}
function feature_order_access(int $orderId):array{
 $q=db()->prepare('SELECT o.*,u.name customer,u.email FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=?');$q->execute([$orderId]);$o=$q->fetch();if(!$o){http_response_code(404);exit('Order not found.');}$u=user();if(!$u||($u['role']!=='admin'&&(int)$u['id']!==(int)$o['user_id'])){http_response_code(403);exit('Access denied');}return $o;
}
function feature_review_eligible(int $uid,?int $sid,?int $pid):bool{
 if($sid){$q=db()->prepare('SELECT 1 FROM reading_progress WHERE user_id=? AND series_id=?');$q->execute([$uid,$sid]);if($q->fetchColumn())return true;}
 if($pid){$q=db()->prepare("SELECT 1 FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.user_id=? AND o.payment_status='paid' AND oi.product_id=? LIMIT 1");$q->execute([$uid,$pid]);if($q->fetchColumn())return true;}
 if($sid){$q=db()->prepare("SELECT 1 FROM orders o JOIN order_items oi ON oi.order_id=o.id JOIN products p ON p.id=oi.product_id WHERE o.user_id=? AND o.payment_status='paid' AND p.source_series_id=? LIMIT 1");$q->execute([$uid,$sid]);if($q->fetchColumn())return true;}
 return false;
}
function feature_order_event(int $oid,string $event,?string $note=null):void{$q=db()->prepare('INSERT INTO order_events(order_id,event,note,created_by) VALUES(?,?,?,?)');$q->execute([$oid,$event,$note,user()['id']??null]);}
function send_mail(string $to,string $subject,string $body):bool{
 $driver=defined('MAIL_DRIVER')?MAIL_DRIVER:'log';
 if($driver==='smtp'){
  // SMTP transport intentionally delegated to a configured local mail library in later deployment.
  if(function_exists('loxada_smtp_send'))return (bool)loxada_smtp_send($to,$subject,$body);
  throw new RuntimeException('SMTP driver selected but no SMTP transport is configured.');
 }
 $dir=__DIR__.'/storage';if(!is_dir($dir))mkdir($dir,0700,true);$line='['.date('c')."] TO: ".$to." | ".$subject."\n".$body."\n---\n";return file_put_contents($dir.'/mail.log',$line,FILE_APPEND|LOCK_EX)!==false;
}
// PG: replace DATE_SUB(... INTERVAL ...) with CURRENT_TIMESTAMP - INTERVAL '15 minutes'.
function feature_login_locked(string $email,string $ip):int{
 $pdo=db();$lockedFor=0;
 foreach([['email',$email],['ip',$ip]] as [$column,$value]){
  $q=$pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE success=0 AND created_at>=DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 15 MINUTE) AND $column=?");$q->execute([$value]);
  if((int)$q->fetchColumn()>=5){$q=$pdo->prepare("SELECT created_at FROM login_attempts WHERE success=0 AND created_at>=DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 15 MINUTE) AND $column=? ORDER BY created_at ASC LIMIT 1");$q->execute([$value]);$first=$q->fetchColumn();$lockedFor=max($lockedFor,max(1,900-(time()-strtotime((string)$first))));}
 }
 return $lockedFor;
}
