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
// Gmail SMTP: credentials live OUTSIDE public_html in dms-mail-config.php (never in git)
$cfgFile = dirname(__DIR__, 2) . '/dms-mail-config.php';
$cfg = is_file($cfgFile) ? include $cfgFile : null;
if (!is_array($cfg) || empty($cfg['user']) || empty($cfg['pass'])) { http_response_code(500); echo '{"ok":false,"error":"not_configured"}'; exit; }
$user = $cfg['user']; $pass = str_replace(' ', '', $cfg['pass']);
$subject = '=?UTF-8?B?'.base64_encode('['.$d['service'].'] New enquiry – '.$name).'?=';
$replyName = str_replace(['"','<','>'], '', $name);
$data = "Date: ".date('r')."\r\nFrom: DMS Website <$user>\r\nTo: <$TO>\r\nReply-To: \"$replyName\" <{$d['email']}>\r\nSubject: $subject\r\nMessage-ID: <".bin2hex(random_bytes(12))."@dmsbahrain.com>\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($html));
function smtp_cmd($fp, $cmd, $expect) {
  if ($cmd !== null) fwrite($fp, $cmd."\r\n");
  $resp = '';
  while (($line = fgets($fp, 515)) !== false) { $resp .= $line; if (isset($line[3]) && $line[3] === ' ') break; }
  if ((int)substr($resp, 0, 3) !== $expect) throw new Exception(trim($resp));
}
try {
  $fp = stream_socket_client('ssl://smtp.gmail.com:465', $errno, $errstr, 20);
  if (!$fp) throw new Exception("connect: $errstr");
  stream_set_timeout($fp, 20);
  smtp_cmd($fp, null, 220);
  smtp_cmd($fp, 'EHLO dmsbahrain.com', 250);
  smtp_cmd($fp, 'AUTH LOGIN', 334);
  smtp_cmd($fp, base64_encode($user), 334);
  smtp_cmd($fp, base64_encode($pass), 235);
  smtp_cmd($fp, "MAIL FROM:<$user>", 250);
  smtp_cmd($fp, "RCPT TO:<$TO>", 250);
  smtp_cmd($fp, 'DATA', 354);
  smtp_cmd($fp, $data."\r\n.", 250);
  smtp_cmd($fp, 'QUIT', 221);
  fclose($fp);
} catch (Exception $ex) {
  error_log('DMS contact mail failed: '.$ex->getMessage());
  http_response_code(502); echo '{"ok":false,"error":"send_failed"}'; exit;
}
echo '{"ok":true}';
