<?php
declare(strict_types=1);
require_once __DIR__.'/includes/database.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=300');
try{
 $q=velora_db()->query("SELECT t.display_name,t.quote_text,t.source_label FROM testimonials t WHERE t.status='published' AND t.consent_confirmed=1 AND EXISTS(SELECT 1 FROM testimonial_reviews r WHERE r.testimonial_id=t.id AND r.decision='approved') ORDER BY t.sort_order,t.id DESC LIMIT 12");
 echo json_encode(['testimonials'=>$q->fetchAll()],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){http_response_code(503);echo '{"testimonials":[]}';}
