<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/includes/database.php';
require_once dirname(__DIR__).'/includes/private-config.php';
function velora_seo_config():?array{
 $crawlerKeys=['VELORA_SEO_CRAWLER_ENABLED','VELORA_SEO_CRAWLER_BASE_URL','VELORA_SEO_CRAWLER_SITEMAP_PATH','VELORA_SEO_CRAWLER_MAX_PAGES','VELORA_SEO_CRAWLER_TIMEOUT_SECONDS','VELORA_SEO_CRAWLER_MAX_RESPONSE_BYTES'];
 $legacy=velora_env_any($crawlerKeys)?[]:velora_private_config_file('seo-crawler.php');
 $cfg=[
  'enabled'=>velora_env_bool('VELORA_SEO_CRAWLER_ENABLED',(bool)($legacy['enabled']??false)),
  'base_url'=>velora_env_value('VELORA_SEO_CRAWLER_BASE_URL',(string)($legacy['base_url']??''))??'',
  'sitemap_path'=>velora_env_value('VELORA_SEO_CRAWLER_SITEMAP_PATH',(string)($legacy['sitemap_path']??'/sitemap.php'))??'/sitemap.php',
  'max_pages'=>velora_env_int('VELORA_SEO_CRAWLER_MAX_PAGES',(int)($legacy['max_pages']??300),1,1000),
  'timeout_seconds'=>velora_env_int('VELORA_SEO_CRAWLER_TIMEOUT_SECONDS',(int)($legacy['timeout_seconds']??20),5,60),
  'max_response_bytes'=>velora_env_int('VELORA_SEO_CRAWLER_MAX_RESPONSE_BYTES',(int)($legacy['max_response_bytes']??5242880),262144,10485760),
 ];
 if(empty($cfg['enabled']))return null;
 $p=parse_url((string)($cfg['base_url']??''));if(!is_array($p)||strtolower((string)($p['scheme']??''))!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass'])||isset($p['query'])||isset($p['fragment'])||!empty($p['path']))throw new RuntimeException('Crawler base URL must be an HTTPS origin.');
 $host=strtolower(rtrim((string)$p['host'],'.'));if(filter_var($host,FILTER_VALIDATE_IP)!==false||$host==='localhost'||str_ends_with($host,'.local'))throw new RuntimeException('Crawler host must be a public DNS hostname.');
 $cfg['_scheme']='https';$cfg['_host']=$host;$cfg['_port']=(int)($p['port']??443);$cfg['_base']='https://'.$host.($cfg['_port']!==443?':'.$cfg['_port']:'').rtrim((string)($p['path']??''),'/');
 $cfg['_max_pages']=max(1,min(1000,(int)($cfg['max_pages']??300)));$cfg['_timeout']=max(5,min(60,(int)($cfg['timeout_seconds']??20)));$cfg['_max_bytes']=max(262144,min(10485760,(int)($cfg['max_response_bytes']??5242880)));
 $cfg['_sitemap']=(string)($cfg['sitemap_path']??'/sitemap.php');if(!str_starts_with($cfg['_sitemap'],'/')||str_starts_with($cfg['_sitemap'],'//')||str_contains($cfg['_sitemap'],'..'))throw new RuntimeException('Crawler sitemap path must be a safe same-site path.');
 return $cfg;
}
function velora_seo_public_ip(string $host):string{
 $records=@dns_get_record($host,DNS_A);$ips=[];if(is_array($records))foreach($records as $r)if(isset($r['ip']))$ips[]=$r['ip'];
 if(!$ips){$fallback=gethostbynamel($host);if(is_array($fallback))$ips=$fallback;}
 foreach(array_unique($ips) as $ip)if(filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))return $ip;
 throw new RuntimeException('Crawler host did not resolve to a public IPv4 address.');
}
function velora_seo_normalize(string $url,string $base):?string{
 $origin=parse_url($base);if(!is_array($origin))return null;
 $candidate=parse_url($url);if(!is_array($candidate))return null;
 $scheme=strtolower((string)($candidate['scheme']??$origin['scheme']??''));
 $host=strtolower((string)($candidate['host']??$origin['host']??''));
 $port=(int)($candidate['port']??$origin['port']??443);
 if($scheme!=='https'||$host!==strtolower((string)$origin['host'])||$port!==(int)($origin['port']??443))return null;
 if(isset($candidate['scheme']))$path=(string)($candidate['path']??'/');
 elseif(str_starts_with($url,'/'))$path=(string)($candidate['path']??'/');
 else{$currentPath=(string)($origin['path']??'/');$directory=substr($currentPath,0,(int)strrpos($currentPath,'/')+1);$path=$directory.(string)($candidate['path']??$url);}
 if($path===''||$path[0]!=='/'||str_contains(rawurldecode($path),'..'))return null;
 return 'https://'.$host.($port!==443?':'.$port:'').$path;
}
function velora_seo_fetch(array $cfg,string $url):array{
 $host=$cfg['_host'];$ip=velora_seo_public_ip($host);$current=$url;$redirects=0;
 while(true){
  $body='';$location='';$ch=curl_init($current);if($ch===false)throw new RuntimeException('SEO crawler HTTP client could not start.');
  curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>false,CURLOPT_HEADER=>false,CURLOPT_HEADERFUNCTION=>static function($ch,string $line)use(&$location):int{if(stripos($line,'Location:')===0)$location=trim(substr($line,9));return strlen($line);},CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>$cfg['_timeout'],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXREDIRS=>0,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_RESOLVE=>[$host.':'.$cfg['_port'].':'.$ip],CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$body,$cfg):int{if(strlen($body)+strlen($chunk)>(int)$cfg['_max_bytes'])return 0;$body.=$chunk;return strlen($chunk);}]);
  $ok=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$error=curl_error($ch);curl_close($ch);
  if($ok===false)throw new RuntimeException('SEO crawler request failed or response exceeded the configured size cap: '.substr($error,0,300));
  if($status>=300&&$status<400){
   if($redirects++>=5)throw new RuntimeException('Redirect chain exceeded five hops.');
   $next=$location;
   $normalized=$location!==''?velora_seo_normalize($next,$current):null;if($normalized===null)throw new RuntimeException('Page redirects outside the configured site origin.');
   $current=$normalized;continue;
  }
  return ['status'=>$status,'body'=>$body,'final_url'=>$current];
 }
}
function velora_seo_issue(PDO $pdo,int $run,string $page,string $key,string $severity,string $detail,?string $target=null):void{
 $q=$pdo->prepare('INSERT INTO seo_crawl_issues(run_id,page_url,issue_key,severity,detail,target_url) VALUES(:run,:page,:key,:severity,:detail,:target)');
 $q->execute(['run'=>$run,'page'=>$page,'key'=>$key,'severity'=>$severity,'detail'=>substr($detail,0,1000),'target'=>$target!==null?substr($target,0,1000):null]);
}
$cfg=velora_seo_config();if($cfg===null)exit(0);
if(!extension_loaded('curl')||!class_exists(DOMDocument::class)||!function_exists('simplexml_load_string'))throw new RuntimeException('PHP cURL and DOM extensions are required for SEO crawling.');
$pdo=velora_db();$lock=(int)$pdo->query("SELECT GET_LOCK('velora_seo_crawl',0)")->fetchColumn();if($lock!==1)exit(0);
$runId=0;
try{
 $pdo->prepare("INSERT INTO seo_crawl_runs(base_url,run_status) VALUES(:base,'running')")->execute(['base'=>$cfg['_base']]);$runId=(int)$pdo->lastInsertId();
 $sitemapUrl=velora_seo_normalize(rtrim($cfg['_base'],'/').$cfg['_sitemap'],$cfg['_base']);if($sitemapUrl===null)throw new RuntimeException('Sitemap URL is not same-origin.');
 $sitemap=velora_seo_fetch($cfg,$sitemapUrl);if($sitemap['status']<200||$sitemap['status']>=300)throw new RuntimeException('Sitemap returned HTTP '.$sitemap['status'].'.');
 $xml=simplexml_load_string($sitemap['body'],'SimpleXMLElement',LIBXML_NONET|LIBXML_NOCDATA);if(!$xml)throw new RuntimeException('Sitemap XML could not be parsed.');
 $queue=[];foreach($xml->xpath('//*[local-name()="loc"]')?:[] as $loc){$locPath=(string)(parse_url((string)$loc,PHP_URL_PATH)?:'/');$normalized=velora_seo_normalize(rtrim($cfg['_base'],'/').$locPath,$cfg['_base']);if($normalized!==null)$queue[$normalized]=true;}
 if(!$queue)throw new RuntimeException('Sitemap contained no same-origin page URLs.');
 $visited=[];$titles=[];$pages=0;$issueCount=0;
 while($queue&&$pages<$cfg['_max_pages']){
  $url=(string)array_key_first($queue);unset($queue[$url]);if(isset($visited[$url]))continue;$visited[$url]=true;$pages++;
  try{$response=velora_seo_fetch($cfg,$url);}catch(Throwable $e){velora_seo_issue($pdo,$runId,$url,'fetch_failed','error',$e->getMessage());$issueCount++;continue;}
  $status=(int)$response['status'];$title=null;$description=null;$canonical=null;$links=[];
  if($status<200||$status>=300){velora_seo_issue($pdo,$runId,$url,'http_status','error','Page returned HTTP '.$status);$issueCount++;}
  $dom=new DOMDocument();$previous=libxml_use_internal_errors(true);$loaded=$dom->loadHTML($response['body'],LIBXML_NONET|LIBXML_NOWARNING|LIBXML_NOERROR);libxml_clear_errors();libxml_use_internal_errors($previous);
  if($loaded){
   $xpath=new DOMXPath($dom);$titleNode=$xpath->query('//title')->item(0);if($titleNode)$title=trim((string)$titleNode->textContent);
   $meta=$xpath->query('//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="description"]')->item(0);if($meta)$description=trim((string)$meta->getAttribute('content'));
   $canonicalNode=$xpath->query('//link[translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="canonical"]')->item(0);if($canonicalNode)$canonical=trim((string)$canonicalNode->getAttribute('href'));
   foreach($xpath->query('//a[@href]') as $anchor){$href=trim((string)$anchor->getAttribute('href'));if($href===''||str_starts_with($href,'#')||preg_match('/^(?:mailto:|tel:|javascript:|data:)/i',$href))continue;$candidate=velora_seo_normalize($href,$response['final_url']);if($candidate!==null&&!isset($visited[$candidate]))$queue[$candidate]=true;}
  }
  if($title===null||$title===''){velora_seo_issue($pdo,$runId,$url,'missing_title','warning','Page has no document title.');$issueCount++;}else{$key=function_exists('mb_strtolower')?mb_strtolower($title):strtolower($title);$titles[$key][]=$url;}
  if($description===null||$description===''){velora_seo_issue($pdo,$runId,$url,'missing_meta_description','warning','Page has no meta description.');$issueCount++;}
  if($canonical===null||$canonical===''){velora_seo_issue($pdo,$runId,$url,'missing_canonical','warning','Page has no canonical link.');$issueCount++;}else{$canon=velora_seo_normalize($canonical,$cfg['_base']);if($canon===null){velora_seo_issue($pdo,$runId,$url,'canonical_off_origin','warning','Canonical URL is not on the configured site origin.',$canonical);$issueCount++;}}
  $pdo->prepare('INSERT INTO seo_crawl_pages(run_id,page_url,final_url,http_status,title,meta_description,canonical_url) VALUES(:run,:url,:final,:status,:title,:description,:canonical)')->execute(['run'=>$runId,'url'=>$url,'final'=>$response['final_url'],'status'=>$status,'title'=>$title,'description'=>$description,'canonical'=>$canonical]);
 }
 foreach($titles as $title=>$urls)if(count($urls)>1)foreach($urls as $url){velora_seo_issue($pdo,$runId,$url,'duplicate_title','warning','Document title is duplicated across '.$url.' and other crawled routes.');$issueCount++;}
 $pdo->prepare("UPDATE seo_crawl_runs SET run_status='completed',pages_checked=:pages,issues_found=:issues,finished_at=UTC_TIMESTAMP() WHERE id=:id")->execute(['pages'=>$pages,'issues'=>$issueCount,'id'=>$runId]);
}catch(Throwable $e){
 if($runId){$pdo->prepare("UPDATE seo_crawl_runs SET run_status='failed',finished_at=UTC_TIMESTAMP(),error_summary=:error WHERE id=:id")->execute(['error'=>substr($e->getMessage(),0,500),'id'=>$runId]);}
 error_log('SEO crawl failed: '.$e->getMessage());throw $e;
}finally{$pdo->query("SELECT RELEASE_LOCK('velora_seo_crawl')");}
