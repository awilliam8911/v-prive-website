<?php
declare(strict_types=1);
$html=file_get_contents(dirname(__DIR__).'/index.html');
if($html===false)throw new RuntimeException('Homepage is missing.');
preg_match_all('/<article class="vip-model-card">([\\s\\S]*?)<\\/article>/i',$html,$matches);
if(count($matches[1])!==4)throw new RuntimeException('Expected four curated homepage profile cards.');
foreach($matches[1] as $card){
 $alt=preg_match('/<img[^>]*\\balt="([^"]*)"/i',$card,$altMatch)?html_entity_decode($altMatch[1],ENT_QUOTES|ENT_HTML5,'UTF-8'):'';
 $name=preg_match('/<h3[^>]*>([\\s\\S]*?)<\\/h3>/i',$card,$nameMatch)?trim(strip_tags($nameMatch[1])):'';
 $slug=preg_match('/href="\\/model\\/([a-z0-9-]+)\\/"/i',$card,$slugMatch)?$slugMatch[1]:'';
 if($name===''||$alt!==$name)throw new RuntimeException('Homepage profile image alt text must match its displayed profile name: '.$name);
 if($slug!==strtolower($name)&&$slug!==strtolower(str_replace(' ','-',$name)))throw new RuntimeException('Homepage profile card link does not match its displayed name: '.$name);
}
echo "Homepage curated profile image names and links are consistent.",PHP_EOL;
