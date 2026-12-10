<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$html=file_get_contents($root.'/index.php');
if($html===false)throw new RuntimeException('Homepage is missing.');
$expected=['Angel','Anna','Chloe','Ella','Emily','Emma','Jenny','Lizzy','Monica','Nicole','Nina','Tina'];
preg_match_all('/<article class="vip-model-card">([\\s\\S]*?)<\\/article>/i',$html,$matches);
if(count($matches[1])!==count($expected))throw new RuntimeException('Homepage VIP section must contain exactly the 12 requested model cards.');
$seen=[];
foreach($matches[1] as $card){
 $alt=preg_match('/<img[^>]*\\balt="([^"]*)"/i',$card,$altMatch)?html_entity_decode($altMatch[1],ENT_QUOTES|ENT_HTML5,'UTF-8'):'';
 $name=preg_match('/<h3[^>]*>([\\s\\S]*?)<\\/h3>/i',$card,$nameMatch)?trim(strip_tags($nameMatch[1])):'';
 $slug=preg_match('~href="/model/([a-z0-9-]+)/"~i',$card,$slugMatch)?$slugMatch[1]:'';
 if($name===''||$alt!==$name)throw new RuntimeException('Homepage VIP image alt text must match its displayed profile name: '.$name);
 $cardImage=preg_match('/<img[^>]*\\bsrc="([^"]+)"/i',$card,$imageMatch)?basename((string)parse_url($imageMatch[1],PHP_URL_PATH)):'';
 if($cardImage!=='profile-placeholder.svg'||!is_file($root.'/assets/brand/'.$cardImage)||str_contains($card,'/assets/uploads/2026/'))throw new RuntimeException('Homepage VIP markup must use a safe placeholder and must not expose a direct profile photo URL: '.$name);
 if($slug!==strtolower($name))throw new RuntimeException('Homepage VIP profile route does not match its displayed name: '.$name);
 if(in_array($name,$seen,true))throw new RuntimeException('Duplicate VIP profile card: '.$name);
 $seen[]=$name;
}
sort($seen);$sorted=$expected;sort($sorted);
if($seen!==$sorted)throw new RuntimeException('Homepage VIP section must contain exactly the approved twelve names.');
foreach($expected as $name){
 $slug=strtolower($name);$path=$root.'/model/'.$slug.'/index.php';
 $page=is_file($path)?file_get_contents($path):false;
 if(!is_string($page)||!preg_match('~<h1[^>]*class="[^"]*wp-block-post-title[^"]*"[^>]*>\\s*'.$name.'\\s*</h1>~i',$page))throw new RuntimeException('Model page heading does not match route: '.$slug);
 if(!str_contains($page,'<link rel="canonical" href="/model/'.$slug.'/">'))throw new RuntimeException('Model page canonical URL does not match route: '.$slug);
 if(!preg_match('~<title>\\s*'.$name.'\\s+&#8211; Velora Privé</title>~i',$page))throw new RuntimeException('Model page title does not match route: '.$slug);
 if(!str_contains($page,'/booking/?companion='.$slug))throw new RuntimeException('Model booking link does not match route: '.$slug);
 if(!str_contains($page,'/assets/uploads/2026/'))throw new RuntimeException('Model page is missing its matched 2026 photo: '.$slug);
 preg_match_all('~<img[^>]*src="[^"]*/assets/uploads/2026/([^"]+)"~i',$page,$photoMatches);
 if(!$photoMatches[1])throw new RuntimeException('Model page has no matched gallery photos: '.$slug);
 foreach($photoMatches[1] as $photo){if(!is_file($root.'/assets/uploads/2026/'.$photo))throw new RuntimeException('Missing model photo asset: '.$photo);if(stripos($photo,$name.'photo_')!==0)throw new RuntimeException('Profile gallery contains a photograph assigned to a different name: '.$slug);}
}
echo "The 12 requested VIP cards, profile routes, booking links and named photo assets are consistent.",PHP_EOL;
