<?php
declare(strict_types=1);
$root=dirname(__DIR__);
foreach(['site-structure-data.php','announcements-data.php','translation-data.php'] as $file){
 $source=file_get_contents($root.'/'.$file);
 if(!is_string($source))throw new RuntimeException('Locale-sensitive endpoint is missing: '.$file);
 if(!str_contains($source,'velora_i18n_locale()'))throw new RuntimeException('Expected locale selection is missing: '.$file);
 if(!str_contains($source,"Cache-Control: private, no-store, max-age=0"))throw new RuntimeException('Locale-sensitive endpoint must not use a shared cache: '.$file);
 if(!str_contains($source,"Vary: Cookie"))throw new RuntimeException('Locale cookie variation header is missing: '.$file);
}
echo "Locale-cookie endpoints are protected against cross-visitor shared-cache language mixing.",PHP_EOL;
