<?php
declare(strict_types=1);
require_once __DIR__.'/database.php';

/** Resolve a locale only from enabled database language records. */
function velora_i18n_locale(): string {
    static $locale=null;
    if(is_string($locale))return $locale;
    $requested=(string)($_GET['lang']??$_COOKIE['velora_locale']??'');
    try{
        $pdo=velora_db();
        if($requested!==''){
            $q=$pdo->prepare('SELECT locale FROM languages WHERE locale=:locale AND is_enabled=1 LIMIT 1');
            $q->execute(['locale'=>$requested]);$found=$q->fetchColumn();
            if(is_string($found))return $locale=$found;
        }
        $default=$pdo->query('SELECT locale FROM languages WHERE is_default=1 AND is_enabled=1 LIMIT 1')->fetchColumn();
        return $locale=is_string($default)?$default:'en';
    }catch(Throwable $e){return $locale='en';}
}

/** Look up a reviewed translation with deterministic default-language fallback. */
function velora_t(string $key, ?string $fallback=null, ?string $locale=null): string {
    static $cache=[];
    if(!preg_match('/^[a-z][a-z0-9]*(?:[._-][a-z0-9]+)*$/',$key))return $fallback??$key;
    $locale=$locale??velora_i18n_locale();$cacheKey=$locale.'|'.$key;
    if(array_key_exists($cacheKey,$cache))return $cache[$cacheKey];
    try{
        $pdo=velora_db();
        try{
            $q=$pdo->prepare("SELECT t.translation_text FROM translations t JOIN languages l ON l.id=t.language_id WHERE t.translation_key=:key AND l.locale=:locale AND l.is_enabled=1 AND t.translation_status='published' LIMIT 1");
            $q->execute(['key'=>$key,'locale'=>$locale]);$value=$q->fetchColumn();
            if(!is_string($value)||$value===''){
                $q=$pdo->prepare("SELECT t.translation_text FROM translations t JOIN languages l ON l.id=t.language_id WHERE t.translation_key=:key AND l.is_default=1 AND l.is_enabled=1 AND t.translation_status='published' LIMIT 1");
                $q->execute(['key'=>$key]);$value=$q->fetchColumn();
            }
        }catch(PDOException $workflowUnavailable){
            if((string)$workflowUnavailable->getCode()!=='42S22')throw $workflowUnavailable;
            $q=$pdo->prepare('SELECT t.translation_text FROM translations t JOIN languages l ON l.id=t.language_id WHERE t.translation_key=:key AND l.locale=:locale AND l.is_enabled=1 LIMIT 1');
            $q->execute(['key'=>$key,'locale'=>$locale]);$value=$q->fetchColumn();
            if(!is_string($value)||$value===''){$q=$pdo->prepare('SELECT t.translation_text FROM translations t JOIN languages l ON l.id=t.language_id WHERE t.translation_key=:key AND l.is_default=1 AND l.is_enabled=1 LIMIT 1');$q->execute(['key'=>$key]);$value=$q->fetchColumn();}
        }
        return $cache[$cacheKey]=is_string($value)&&$value!==''?$value:($fallback??$key);
    }catch(Throwable $e){return $fallback??$key;}
}

/** Return enabled languages for locale switchers and hreflang generation. */
function velora_i18n_languages(): array {
    try{return velora_db()->query('SELECT locale,language_name,is_default FROM languages WHERE is_enabled=1 ORDER BY is_default DESC,language_name')->fetchAll();}
    catch(Throwable $e){return [['locale'=>'en','language_name'=>'English','is_default'=>1]];}
}
