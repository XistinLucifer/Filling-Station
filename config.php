<?php
declare(strict_types=1);
const DB_HOST = '127.0.0.1';
const DB_NAME = 'fuelstation';
const DB_USER = 'root';
const DB_PASSWORD = '';
function db(): PDO {
 static $connection=null;
 if($connection instanceof PDO)return $connection;
 $host=getenv('MYSQL_HOST')?:DB_HOST;$name=getenv('MYSQL_DB')?:DB_NAME;$user=getenv('MYSQL_USER')?:DB_USER;$pass=getenv('MYSQL_PASSWORD')!==false?getenv('MYSQL_PASSWORD'):DB_PASSWORD;$port=getenv('MYSQL_PORT')?:'3306';
 $connection=new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);return $connection;
}
function allq(string $s,array $p=[]):array{$q=db()->prepare($s);$q->execute($p);return $q->fetchAll();}
function oneq(string $s,array $p=[]):?array{$q=db()->prepare($s);$q->execute($p);$r=$q->fetch();return $r?:null;}
function execq(string $s,array $p=[]):int{$q=db()->prepare($s);$q->execute($p);return $q->rowCount();}
function esc($v):string{return htmlspecialchars((string)($v??''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function out($v,int $status=200):never{http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($v,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function input():array{$v=json_decode(file_get_contents('php://input')?:'',true);return is_array($v)?$v:$_POST;}
function admin_only():void{if(empty($_SESSION['admin_id']))out(['error'=>'unauthorized'],401);}
