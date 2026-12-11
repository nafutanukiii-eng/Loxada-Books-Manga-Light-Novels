<?php
// Local XAMPP configuration. Change credentials if your MySQL setup differs.
define('DB_HOST',getenv('LOXADA_DB_HOST')?:'127.0.0.1'); define('DB_NAME',getenv('LOXADA_DB_NAME')?:'loxada_books'); define('DB_USER',getenv('LOXADA_DB_USER')?:'root'); define('DB_PASS',getenv('LOXADA_DB_PASS')?:'');
define('APP_NAME','Loxada Books');
if(!defined('APP_ENV'))define('APP_ENV','local');
if(!defined('MAIL_DRIVER'))define('MAIL_DRIVER',getenv('LOXADA_MAIL_DRIVER')?:'log');
if(!defined('SMTP_HOST'))define('SMTP_HOST',getenv('LOXADA_SMTP_HOST')?:'');
if(!defined('SMTP_PORT'))define('SMTP_PORT',(int)(getenv('LOXADA_SMTP_PORT')?:587));
if(!defined('SMTP_USER'))define('SMTP_USER',getenv('LOXADA_SMTP_USER')?:'');
if(!defined('SMTP_PASS'))define('SMTP_PASS',getenv('LOXADA_SMTP_PASS')?:'');
if(!defined('SMTP_FROM'))define('SMTP_FROM',getenv('LOXADA_SMTP_FROM')?:'');
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax', 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
function db(){ static $pdo=null; if(!$pdo){
 $opt=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
 try{$pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,$opt);}
 catch(PDOException $e){
  if((int)($e->errorInfo[1]??0)!==1049)throw $e; // 1049 = database does not exist yet: create it automatically
  require_once __DIR__.'/installer.php';
  $boot=new PDO('mysql:host='.DB_HOST.';charset=utf8mb4',DB_USER,DB_PASS,$opt);
  $boot->exec('CREATE DATABASE IF NOT EXISTS `'.DB_NAME.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');$boot->exec('USE `'.DB_NAME.'`');
  lx_run_file($boot,__DIR__.'/sql/schema.sql',true);
  $pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,$opt);
 }
} return $pdo; }
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function user(){
    static $refreshed=false; static $current=null;
    if($refreshed)return $current;
    $refreshed=true;
    if(empty($_SESSION['user']['id']))return $current=null;
    try{
        $q=db()->prepare('SELECT id,name,email,role,status FROM users WHERE id=? LIMIT 1');
        $q->execute([(int)$_SESSION['user']['id']]);$fresh=$q->fetch();
        if(!$fresh||$fresh['status']!=='active'){
            $_SESSION=[];
            if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);}
            session_destroy();return $current=null;
        }
        $_SESSION['user']=['id'=>(int)$fresh['id'],'name'=>$fresh['name'],'email'=>$fresh['email'],'role'=>$fresh['role']];
        return $current=$_SESSION['user'];
    }catch(Throwable $e){unset($_SESSION['user']);return $current=null;}
}
function require_login(){if(!user()){header('Location: index.php?page=login');exit;}}
function require_role($roles){require_login();if(!in_array(user()['role'],$roles,true)){http_response_code(403);exit('Access denied');}}
function csrf(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function verify_csrf(){if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(419);exit('Session token expired. Refresh and try again.');}}
function money($n){return '₱'.number_format((float)$n,2);}
function go($page){header('Location: index.php?page='.$page);exit;}
