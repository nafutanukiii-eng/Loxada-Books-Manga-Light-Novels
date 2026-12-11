<?php
require __DIR__.'/config.php';
require_login();
$assetId=(int)($_GET['asset']??0);
$q=db()->prepare("SELECT a.file_path,a.format,p.title FROM product_digital_assets a JOIN products p ON p.id=a.product_id JOIN order_items oi ON oi.product_id=p.id JOIN orders o ON o.id=oi.order_id WHERE a.id=? AND oi.edition='digital' AND o.user_id=? AND o.payment_status='paid' LIMIT 1");
$q->execute([$assetId,user()['id']]);
$asset=$q->fetch();
if(!$asset){http_response_code(403);exit('Digital file unavailable. A paid digital order is required.');}
$base=realpath(__DIR__.'/private_downloads');
$file=realpath(__DIR__.'/'.$asset['file_path']);
if(!$base||!$file||strpos($file,$base.DIRECTORY_SEPARATOR)!==0||!is_file($file)){http_response_code(404);exit('File not found.');}
$ext=strtolower(pathinfo($file,PATHINFO_EXTENSION));$mime=['pdf'=>'application/pdf','epub'=>'application/epub+zip','cbz'=>'application/vnd.comicbook+zip'][$ext]??'application/octet-stream';
header('Content-Type: '.$mime);header('Content-Length: '.filesize($file));header('Content-Disposition: attachment; filename="'.preg_replace('/[^A-Za-z0-9._-]/','_',basename($file)).'"');header('X-Content-Type-Options: nosniff');readfile($file);exit;
