<?php
declare(strict_types=1);
require dirname(__DIR__).'/includes/admin-auth.php';
$actor=velora_admin_require('analytics.read');$pdo=velora_db();
$from=(string)($_GET['from']??date('Y-m-d',strtotime('-29 days')));$to=(string)($_GET['to']??date('Y-m-d'));
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$from)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$to)||$from>$to||strtotime($to)>time()||strtotime($from)<strtotime('-2 years')){http_response_code(400);exit('Choose a valid reporting range within the last two years.');}
header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="velora-operations-report-'.$from.'-'.$to.'.csv"');header('Cache-Control: private, no-store');
$out=fopen('php://output','wb');fputcsv($out,['Metric','Date','Dimension','Value']);
$q=$pdo->prepare('SELECT metric_date,metric_key,dimension_key,metric_value FROM analytics_daily WHERE metric_date BETWEEN :from_date AND :to_date ORDER BY metric_date,metric_key,dimension_key');$q->execute(['from_date'=>$from,'to_date'=>$to]);foreach($q->fetchAll() as $row)fputcsv($out,[$row['metric_key'],$row['metric_date'],$row['dimension_key'],$row['metric_value']]);
$q=$pdo->prepare("SELECT DATE(created_at) report_date,COUNT(*) total FROM enquiries WHERE created_at>=:start_date AND created_at<DATE_ADD(:end_date,INTERVAL 1 DAY) GROUP BY DATE(created_at) ORDER BY report_date");$q->execute(['start_date'=>$from,'end_date'=>$to]);foreach($q->fetchAll() as $row)fputcsv($out,['enquiries',$row['report_date'],'all',$row['total']]);
$q=$pdo->prepare("SELECT DATE(created_at) report_date,COUNT(*) total FROM booking_operations WHERE created_at>=:start_date AND created_at<DATE_ADD(:end_date,INTERVAL 1 DAY) GROUP BY DATE(created_at) ORDER BY report_date");$q->execute(['start_date'=>$from,'end_date'=>$to]);foreach($q->fetchAll() as $row)fputcsv($out,['bookings_created',$row['report_date'],'all',$row['total']]);
fclose($out);velora_admin_audit((int)$actor['id'],'analytics.report_exported','report','operations','success',['from'=>$from,'to'=>$to]);
