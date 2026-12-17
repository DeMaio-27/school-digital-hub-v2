<?php
declare(strict_types=1);
/** @var string $title */
/** @var string $content */
/** @var array<string, mixed>|null $user */
/** @var string|null $flash */
/** @var string|null $error */
?>
<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($title)?> · School Digital Hub</title>
<style>
:root{color-scheme:dark;--bg:#0b1020;--panel:#141d31;--line:#26334d;--text:#eef3ff;--muted:#a6b2ca;--blue:#7297ff;--green:#4bd6a0}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:15px/1.5 system-ui,Segoe UI,sans-serif}
a{color:var(--blue);text-decoration:none}.shell{max-width:1180px;margin:auto;padding:24px}.nav{display:flex;align-items:center;justify-content:space-between;gap:15px;flex-wrap:wrap;border-bottom:1px solid var(--line);padding-bottom:18px}
.brand{font-size:20px;font-weight:800;color:white}.links{display:flex;gap:14px;flex-wrap:wrap}.card{background:var(--panel);border:1px solid var(--line);border-radius:15px;padding:20px;margin:18px 0}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:15px}.muted{color:var(--muted)}h1{font-size:30px;margin:24px 0 5px}h2{font-size:19px;margin-top:0}
label{display:block;color:var(--muted);margin:12px 0 5px}input,select,textarea{width:100%;padding:11px;border:1px solid var(--line);border-radius:9px;background:#0d1527;color:var(--text);font:inherit}
button,.btn{border:0;border-radius:9px;padding:10px 15px;background:#557ef0;color:white;font-weight:700;cursor:pointer;display:inline-block;margin-top:12px}
table{width:100%;border-collapse:collapse;display:block;overflow-x:auto}th,td{text-align:left;padding:11px;border-bottom:1px solid var(--line);white-space:nowrap}th{color:var(--muted)}
.notice{background:#183c36;border:1px solid #286a5c;padding:12px;border-radius:9px;margin:15px 0}.error{background:#49232c;border:1px solid #713745;padding:12px;border-radius:9px;margin:15px 0}
.stat{font-size:30px;font-weight:800;color:var(--blue)}form.inline{display:inline}.small{font-size:13px}@media(max-width:600px){.shell{padding:14px}h1{font-size:25px}table{font-size:13px}}
</style></head><body><div class="shell">
<nav class="nav"><a class="brand" href="?">🏫 School Digital Hub</a><div class="links">
<?php if($user):?><a href="?">Dashboard</a><?php if($user['role']==='student'):?><a href="?page=grades">Voti</a><a href="?page=attendance">Presenze</a><a href="?page=assessments">Verifiche</a><?php endif?><a href="?page=messages">Messaggi</a><a href="?page=notifications">Notifiche</a>
<?php if(in_array($user['role'],['teacher','admin'],true)):?><a href="?page=manage">Gestione</a><?php endif?>
<?php if($user['role']==='admin'):?><a href="?page=accounts">Account</a><a href="?page=audit">Audit log</a><?php endif?>
<a href="?page=profile">Profilo</a><form method="post" class="inline"><input type="hidden" name="_csrf" value="<?=h(csrf())?>"><input type="hidden" name="action" value="logout"><button type="submit">Esci</button></form><?php else:?><a href="?page=login">Accedi</a><?php endif?></div></nav>
<?php if($flash):?><div class="notice"><?=h($flash)?></div><?php endif?>
<?php if($error):?><div class="error"><?=h($error)?></div><?php endif?>
<?=$content?>
<footer class="muted small" style="margin-top:40px">School Digital Hub v3 · Demo didattica · Non utilizzare con dati personali reali senza ulteriori verifiche di sicurezza e conformità.</footer>
</div></body></html>