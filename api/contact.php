<?php
// Hostinger version of the contact form mailer. The inbox address stays on the server only.
header('Content-Type: application/json');
$TO = 'webquery.dmsbahrain@gmail.com';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo '{"ok":false}'; exit; }
$b = json_decode(file_get_contents('php://input'), true);
if (!is_array($b)) $b = $_POST;
if (!empty($b['website'])) { echo '{"ok":true}'; exit; } // honeypot
$c = function ($k, $n) use ($b) { return mb_substr(trim(str_replace(["\r", "\n"], ' ', (string)($b[$k] ?? ''))), 0, $n); };
$d = ['service'=>$c('service',120),'group'=>$c('group',80),'first'=>$c('first',80),'last'=>$c('last',80),'email'=>$c('email',160),'company'=>$c('company',160),'phone'=>$c('phone',40),'page'=>$c('page',200)];
$msg = mb_substr(trim((string)($b['message'] ?? '')), 0, 4000);
if ($d['service']==='' || $d['first']==='' || $msg==='' || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) { http_response_code(400); echo '{"ok":false,"error":"missing"}'; exit; }
$e = function ($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); };
$name = trim($d['first'].' '.$d['last']);
$rows = [['Service', $d['group'] ? $d['service'].' ('.$d['group'].')' : $d['service']], ['Name',$name], ['Email',$d['email']], ['Phone',$d['phone'] ?: '—'], ['Company',$d['company'] ?: '—']];
$tr = ''; foreach ($rows as $r) $tr .= '<tr><td style="padding:7px 0;color:#6b7470;width:110px;vertical-align:top">'.$r[0].'</td><td style="padding:7px 0;font-weight:600">'.$e($r[1]).'</td></tr>';
$html = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:620px;margin:0 auto;border:1px solid #e3e8e5;border-radius:12px;overflow:hidden"><div style="background:#0d9b49;color:#fff;padding:22px 26px"><div style="font-size:12px;letter-spacing:.12em;opacity:.85">NEW WEBSITE ENQUIRY</div><div style="font-size:26px;font-weight:700;margin-top:6px">'.$e(mb_strtoupper($d['service'])).'</div></div><div style="padding:22px 26px;color:#1d2124"><table style="width:100%;border-collapse:collapse;font-size:14px">'.$tr.'</table><div style="margin-top:16px;padding:14px 16px;background:#f3f8f5;border-radius:8px;font-size:14px;line-height:1.55;white-space:pre-wrap">'.$e($msg).'</div><div style="margin-top:16px;font-size:12px;color:#9aa19d">Sent from the DMS Bahrain website contact form'.($d['page'] ? ' · '.$e($d['page']) : '').'</div></div></div>';
$host = preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
$from = getenv('MAIL_FROM') ?: 'noreply@'.$host;
$subject = '=?UTF-8?B?'.base64_encode('['.$d['service'].'] New enquiry – '.$name).'?=';
$headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: DMS Website <$from>\r\nReply-To: ".str_replace(['"',"<",">"],'',$name)." <{$d['email']}>\r\n";
$ok = @mail($TO, $subject, $html, $headers, '-f'.$from);
if (!$ok) { http_response_code(502); echo '{"ok":false,"error":"send_failed"}'; exit; }
echo '{"ok":true}';
