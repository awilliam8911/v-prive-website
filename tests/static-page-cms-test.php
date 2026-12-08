<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/content-html.php';
$input='<div class="safe-layout" onclick="alert(1)"><script>alert(1)</script><p style="color: red">Safe paragraph</p><a href="javascript:alert(1)" onmouseover="alert(1)">Unsafe link</a><a href="/booking/" target="_blank">Safe link</a><img src="/assets/photo.webp" alt="Portrait" onerror="alert(1)"><iframe src="https://example.com"></iframe><unknown><strong>Nested safe text</strong><script>alert(2)</script></unknown></div>';
$output=velora_sanitize_public_html($input);
foreach(['safe-layout','Safe paragraph','Safe link','/booking/','/assets/photo.webp','Nested safe text'] as $expected)if(!str_contains($output,$expected))throw new RuntimeException('Sanitizer removed required safe content: '.$expected);
foreach(['<script','onclick=','onmouseover=','onerror=','javascript:','<iframe','alert(1)','alert(2)'] as $forbidden)if(str_contains(strtolower($output),strtolower($forbidden)))throw new RuntimeException('Sanitizer retained unsafe content: '.$forbidden);
if(!str_contains($output,'rel="noopener noreferrer"')&&!str_contains($output,'rel="noreferrer noopener"'))throw new RuntimeException('External target links must receive safe rel attributes.');
echo "Static page HTML sanitizer checks passed.",PHP_EOL;
