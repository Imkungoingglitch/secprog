<?php
require __DIR__.'/config/config.php';

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function go(string $url): never { header('Location: '.$url); exit; }
function flash(string $msg, string $type='success'): void { $_SESSION['flash']=['msg'=>$msg,'type'=>$type]; }
function csrf(): string { if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(): void {
 if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf']??'', $_POST['csrf']??'')) {
  http_response_code(419); exit('Invalid CSRF token. Refresh halaman dan coba lagi.');
 }
}
function me(): ?array { return $_SESSION['user']??null; }
function require_login(): void { if(!me()) go('?page=login'); }
function require_role(array $roles): void { require_login(); if(!in_array(me()['role'],$roles,true)){http_response_code(403);exit('403 - Anda tidak memiliki akses.');} }
function is_staff(): bool { return in_array(me()['role']??'', ['it_staff','admin'], true); }
function role_name($r): string { return ['user'=>'User','it_staff'=>'IT Staff','admin'=>'Admin'][$r]??$r; }
function seed_demo(PDO $pdo): void {
 if((int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn()===0){
  $q=$pdo->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,? ,?)");
  foreach([['Administrator','admin@helpdesk.local','admin'],['IT Support','staff@helpdesk.local','it_staff'],['Demo User','user@helpdesk.local','user']] as $a)
   $q->execute([$a[0],$a[1],password_hash('password',PASSWORD_DEFAULT),$a[2]]);
 }
}
seed_demo($pdo);
verify_csrf();
$page=$_GET['page']??(me()?'dashboard':'login');
$errors=[];
if(isset($_SESSION['flash'])){$flashData=$_SESSION['flash'];unset($_SESSION['flash']);}else{$flashData=null;}

if($page==='logout'){session_unset();session_destroy();session_start();flash('Anda berhasil keluar.');go('?page=login');}

if($page==='login' && $_SERVER['REQUEST_METHOD']==='POST'){
 $email=strtolower(trim($_POST['email']??'')); $password=$_POST['password']??'';
 $q=$pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE email=? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)");
 $q->execute([$email]); $locked=(int)$q->fetchColumn()>=5;
 $q=$pdo->prepare("SELECT * FROM users WHERE email=?");$q->execute([$email]);$u=$q->fetch();
 if(!$locked && $u && password_verify($password,$u['password'])){
  session_regenerate_id(true); unset($u['password']); $_SESSION['user']=$u;
  $pdo->prepare("DELETE FROM login_attempts WHERE email=?")->execute([$email]);
  go('?page=dashboard');
 }
 $pdo->prepare("INSERT INTO login_attempts(email) VALUES(?)")->execute([$email]);
 $errors[]=$locked?'Terlalu banyak percobaan. Coba lagi dalam 15 menit.':'Email atau password tidak sesuai.';
}
if($page==='register' && $_SERVER['REQUEST_METHOD']==='POST'){
 $name=trim($_POST['name']??'');$email=strtolower(trim($_POST['email']??''));$pass=$_POST['password']??'';$confirm=$_POST['confirm']??'';
 if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pass)<8||$pass!==$confirm)$errors[]='Periksa nama, email, dan password (minimal 8 karakter; konfirmasi harus sama).';
 else {try{$q=$pdo->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,'user')");$q->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]);flash('Akun berhasil dibuat. Silakan login.');go('?page=login');}catch(PDOException $x){$errors[]='Email sudah digunakan.';}}
}
if($page==='forgot' && $_SERVER['REQUEST_METHOD']==='POST'){
 $email=strtolower(trim($_POST['email']??''));$q=$pdo->prepare("SELECT id FROM users WHERE email=?");$q->execute([$email]);$u=$q->fetch();
 if($u){$token=bin2hex(random_bytes(24));$pdo->prepare("INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE))")->execute([$u['id'],password_hash($token,PASSWORD_DEFAULT)]);$_SESSION['demo_reset_link']='?page=reset&uid='.$u['id'].'&token='.$token;}
 flash('Jika email terdaftar, instruksi reset telah dibuat. Mode demo menampilkan tautan reset di bawah.','info');
}
if($page==='reset' && $_SERVER['REQUEST_METHOD']==='POST'){
 $uid=(int)($_POST['uid']??0);$token=$_POST['token']??'';$pass=$_POST['password']??'';
 $q=$pdo->prepare("SELECT * FROM password_resets WHERE user_id=? AND used=0 AND expires_at>NOW() ORDER BY id DESC LIMIT 1");$q->execute([$uid]);$r=$q->fetch();
 if($r && password_verify($token,$r['token_hash']) && strlen($pass)>=8){
  $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($pass,PASSWORD_DEFAULT),$uid]);
  $pdo->prepare("UPDATE password_resets SET used=1 WHERE id=?")->execute([$r['id']]);unset($_SESSION['demo_reset_link']);flash('Password berhasil diperbarui. Silakan login.');go('?page=login');
 }$errors[]='Token tidak valid/kedaluwarsa atau password kurang dari 8 karakter.';
}
if($page==='create-ticket' && $_SERVER['REQUEST_METHOD']==='POST'){
 require_login();$subject=trim($_POST['subject']??'');$desc=trim($_POST['description']??'');$cat=(int)($_POST['category_id']??0);$priority=$_POST['priority']??'Medium';
 if($subject===''||$desc===''||!in_array($priority,['Low','Medium','High','Urgent'],true))$errors[]='Lengkapi semua data tiket.';
 else {$code='HD-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(2)));$q=$pdo->prepare("INSERT INTO tickets(ticket_code,user_id,category_id,subject,description,priority) VALUES(?,?,?,?,?,?)");$q->execute([$code,me()['id'],$cat,$subject,$desc,$priority]);flash('Tiket berhasil dibuat: '.$code);go('?page=tickets');}
}
if($page==='update-ticket' && $_SERVER['REQUEST_METHOD']==='POST'){
 require_role(['it_staff','admin']);$id=(int)($_POST['id']??0);$status=$_POST['status']??'Open';$assignee=(int)($_POST['assigned_to']??0);$priority=$_POST['priority']??'Medium';
 if(!in_array($status,['Open','In Progress','Resolved','Closed'],true))$errors[]='Status tidak valid.';
 else {$pdo->prepare("UPDATE tickets SET status=?,priority=?,assigned_to=? WHERE id=?")->execute([$status,$priority,$assignee?:null,$id]);flash('Perubahan tiket disimpan.');go('?page=ticket&id='.$id);}
}
if($page==='profile' && $_SERVER['REQUEST_METHOD']==='POST'){
 require_login();$name=trim($_POST['name']??'');$phone=trim($_POST['phone']??'');$photo=me()['photo']??null;
 if(!empty($_FILES['photo']['name'])){
  $f=$_FILES['photo'];$mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
  if(!$ext||$f['size']>2*1024*1024)$errors[]='Foto harus JPG/PNG/WEBP dan maksimal 2 MB.';
  else {$filename='user_'.me()['id'].'_'.bin2hex(random_bytes(4)).'.'.$ext;move_uploaded_file($f['tmp_name'],__DIR__.'/uploads/profiles/'.$filename);$photo='uploads/profiles/'.$filename;}
 }
 if(!$errors){$pdo->prepare("UPDATE users SET name=?,phone=?,photo=? WHERE id=?")->execute([$name,$phone,$photo,me()['id']]);$q=$pdo->prepare("SELECT * FROM users WHERE id=?");$q->execute([me()['id']]);$u=$q->fetch();unset($u['password']);$_SESSION['user']=$u;flash('Profil berhasil diperbarui.');go('?page=profile');}
}
if($page==='add-category' && $_SERVER['REQUEST_METHOD']==='POST'){
 require_role(['admin']);$n=trim($_POST['name']??'');if($n!==''){try{$pdo->prepare("INSERT INTO categories(name,description) VALUES(?,?)")->execute([$n,trim($_POST['description']??'')]);flash('Kategori ditambahkan.');}catch(PDOException $x){$errors[]='Kategori sudah ada.';}}go('?page=categories');
}
if($page==='role-update' && $_SERVER['REQUEST_METHOD']==='POST'){
 require_role(['admin']);$id=(int)$_POST['id'];$role=$_POST['role']??'user';if(in_array($role,['user','it_staff','admin'],true)&&$id!==me()['id'])$pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$role,$id]);flash('Role pengguna diperbarui.');go('?page=users');
}
if($page==='delete-category' && $_SERVER['REQUEST_METHOD']==='POST'){
 require_role(['admin']);$id=(int)$_POST['id'];$q=$pdo->prepare("SELECT COUNT(*) FROM tickets WHERE category_id=?");$q->execute([$id]);if(!(int)$q->fetchColumn())$pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);else flash('Kategori masih digunakan oleh tiket.','error');go('?page=categories');
}

function status_class($s){return strtolower(str_replace(' ','-',$s));}
function header_ui($title){
 global $flashData,$errors;
 echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' · HelpDesk</title><link rel="stylesheet" href="assets/style.css"></head><body>';
 if(me()){
  $u=me();echo '<aside class="sidebar"><a class="brand" href="?page=dashboard"><span class="brandmark">H</span><span>Help<span class="blue">Desk</span><small>IT SUPPORT PORTAL</small></span></a><div class="nav-label">MENU UTAMA</div>';
  $items=[['dashboard','Dashboard','▦'],['tickets',is_staff()?'All Tickets':'My Tickets','▤'],['create-ticket','Create Ticket','＋'],['profile','Profile','◎']];
  if(me()['role']==='admin'){$items[]=['users','Manage Users','♙'];$items[]=['categories','Manage Categories','▧'];}
  foreach($items as $it)echo '<a class="navitem '.(($_GET['page']??'')===$it[0]?'active':'').'" href="?page='.$it[0].'"><span>'.$it[2].'</span>'.$it[1].'</a>';
  echo '<div class="side-bottom"><div class="mini-user"><div class="avatar">'.e(strtoupper(substr($u['name'],0,1))).'</div><div><b>'.e($u['name']).'</b><small>'.e(role_name($u['role'])).'</small></div></div><a class="navitem" href="?page=logout">↪ Sign out</a></div></aside><main class="main"><header class="topbar"><div><span class="muted">Workspace</span> / '.e($title).'</div><div class="topright"><span class="status-dot"></span> System operational <span class="avatar small">'.e(strtoupper(substr($u['name'],0,1))).'</span></div></header><div class="content">';
 }else echo '<main class="auth-shell">';
 if($flashData)echo '<div class="alert '.e($flashData['type']).'">'.e($flashData['msg']).'</div>';
 foreach($errors as $er)echo '<div class="alert error">'.e($er).'</div>';
}
function footer_ui(){echo '</div></main></body></html>';}
function ticket_query(PDO $pdo, bool $staff, int $uid): array {
 $sql="SELECT t.*,u.name AS requester,c.name AS category,s.name AS assignee FROM tickets t JOIN users u ON u.id=t.user_id JOIN categories c ON c.id=t.category_id LEFT JOIN users s ON s.id=t.assigned_to";
 if(!$staff){$sql.=" WHERE t.user_id=? ORDER BY t.created_at DESC";$q=$pdo->prepare($sql);$q->execute([$uid]);return $q->fetchAll();}
 $sql.=" ORDER BY t.created_at DESC";return $pdo->query($sql)->fetchAll();
}

if(in_array($page,['login','register','forgot','reset'],true)){
 $titles=['login'=>'Login','register'=>'Register','forgot'=>'Forgot Password','reset'=>'Reset Password'];header_ui($titles[$page]);
 echo '<div class="auth-card"><section class="auth-brand"><div class="brand white"><span class="brandmark">H</span><span>HelpDesk<small>IT SUPPORT PORTAL</small></span></div><div class="auth-copy"><span class="eyebrow">IT SUPPORT MADE SIMPLE</span><h1>Dapatkan bantuan IT sekarang.</h1><p>Laporkan kendala, pantau progres, dan tetap produktif bersama tim IT Support.</p><ul><li>✓ Pantau status tiket secara real-time</li><li>✓ Dukungan dari tim IT terpusat</li><li>✓ Riwayat permintaan tersimpan</li></ul></div><small class="copyright">© 2026 HelpDesk · Secure support portal</small></section><section class="auth-form">';
 if($page==='login')echo '<h2>Selamat datang kembali</h2><p class="muted">Masuk ke akun HelpDesk Anda.</p><form method="post"><input type="hidden" name="csrf" value="'.e(csrf()).'"><label>Email</label><input type="email" name="email" placeholder="nama@email.com" required><label>Password</label><input type="password" name="password" placeholder="Masukkan password" required><div class="form-between"><span></span><a href="?page=forgot">Lupa password?</a></div><button class="btn full">Login</button></form><p class="center muted">Belum punya akun? <a href="?page=register">Buat akun</a></p>';
 if($page==='register')echo '<h2>Buat akun Anda</h2><p class="muted">Daftar untuk mulai menggunakan layanan IT.</p><form method="post"><input type="hidden" name="csrf" value="'.e(csrf()).'"><label>Nama lengkap</label><input name="name" required><label>Email</label><input type="email" name="email" required><label>Password</label><input type="password" name="password" minlength="8" required><label>Konfirmasi password</label><input type="password" name="confirm" minlength="8" required><button class="btn full">Buat Akun</button></form><p class="center muted">Sudah punya akun? <a href="?page=login">Login</a></p>';
 if($page==='forgot')echo '<h2>Lupa kata sandi?</h2><p class="muted">Masukkan email akun untuk membuat instruksi reset password.</p><form method="post"><input type="hidden" name="csrf" value="'.e(csrf()).'"><label>Email</label><input type="email" name="email" required><button class="btn full">Kirim instruksi reset</button></form>'.(!empty($_SESSION['demo_reset_link'])?'<div class="alert info">Demo reset link: <a href="'.e($_SESSION['demo_reset_link']).'">Buka halaman reset password</a></div>':'').'<p class="center"><a href="?page=login">Kembali ke login</a></p>';
 if($page==='reset')echo '<h2>Atur password baru</h2><form method="post"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="uid" value="'.e($_GET['uid']??'').'"><input type="hidden" name="token" value="'.e($_GET['token']??'').'"><label>Password baru</label><input type="password" name="password" minlength="8" required><button class="btn full">Simpan password</button></form>';
 echo '</section></div>';footer_ui();exit;
}
require_login();
if($page==='users'||$page==='categories')require_role(['admin']);
if($page==='tickets'||$page==='ticket')require_login();
$labels=['dashboard'=>'Dashboard','tickets'=>'Tickets','ticket'=>'Ticket Detail','create-ticket'=>'Create Ticket','profile'=>'Profile','users'=>'Manage Users','categories'=>'Manage Categories'];
header_ui($labels[$page]??'HelpDesk');

if($page==='dashboard'){
 $uid=me()['id'];$staff=is_staff();$where=$staff?'':' WHERE user_id='.$uid;
 $total=(int)$pdo->query("SELECT COUNT(*) FROM tickets".$where)->fetchColumn();
 $open=(int)$pdo->query("SELECT COUNT(*) FROM tickets".($staff?" WHERE status='Open'":" WHERE user_id=$uid AND status='Open'"))->fetchColumn();
 $progress=(int)$pdo->query("SELECT COUNT(*) FROM tickets".($staff?" WHERE status='In Progress'":" WHERE user_id=$uid AND status='In Progress'"))->fetchColumn();
 $resolved=(int)$pdo->query("SELECT COUNT(*) FROM tickets".($staff?" WHERE status IN ('Resolved','Closed')":" WHERE user_id=$uid AND status IN ('Resolved','Closed')"))->fetchColumn();
 $rows=ticket_query($pdo,$staff,$uid);
 echo '<div class="welcome"><div><span class="eyebrow">OVERVIEW</span><h1>Selamat pagi, '.e(explode(' ',me()['name'])[0]).'! <span>👋</span></h1><p>Berikut ringkasan aktivitas layanan IT Anda hari ini.</p></div><a class="btn" href="?page=create-ticket">＋ Buat Tiket</a></div><div class="stats"><div class="stat"><span>Total Tickets</span><strong>'.$total.'</strong><small>Seluruh permintaan</small></div><div class="stat"><span>Open</span><strong>'.$open.'</strong><small>Menunggu penanganan</small></div><div class="stat"><span>In Progress</span><strong>'.$progress.'</strong><small>Sedang dikerjakan</small></div><div class="stat"><span>Resolved</span><strong>'.$resolved.'</strong><small>Selesai ditangani</small></div></div><div class="panel"><div class="panel-head"><div><h3>'.($staff?'Recent Tickets':'Tiket Terbaru').'</h3><p class="muted">Pantau permintaan bantuan IT terbaru.</p></div><a href="?page=tickets">Lihat semua →</a></div>';
 render_tickets_table(array_slice($rows,0,6),$staff);echo '</div>';
}
elseif($page==='tickets'){
 $rows=ticket_query($pdo,is_staff(),me()['id']);echo '<div class="page-head"><div><h1>'.(is_staff()?'All Tickets':'My Tickets').'</h1><p class="muted">Kelola dan pantau permintaan bantuan IT.</p></div>'.(!is_staff()?'<a class="btn" href="?page=create-ticket">＋ Create Ticket</a>':'').'</div><div class="panel"><div class="panel-head"><h3>Daftar tiket</h3><span class="muted">'.count($rows).' tiket</span></div>';render_tickets_table($rows,is_staff());echo '</div>';
}
elseif($page==='ticket'){
 $id=(int)($_GET['id']??0);$q=$pdo->prepare("SELECT t.*,u.name requester,u.email,c.name category,s.name assignee FROM tickets t JOIN users u ON u.id=t.user_id JOIN categories c ON c.id=t.category_id LEFT JOIN users s ON s.id=t.assigned_to WHERE t.id=?");$q->execute([$id]);$t=$q->fetch();
 if(!$t||(!is_staff()&&$t['user_id']!=me()['id'])){echo '<div class="panel">Tiket tidak ditemukan atau Anda tidak memiliki akses.</div>';}else{
 echo '<div class="page-head"><div><a href="?page=tickets">← Kembali ke tiket</a><h1>'.e($t['subject']).'</h1><p class="muted">'.e($t['ticket_code']).' · Dibuat '.e($t['created_at']).'</p></div><span class="pill '.status_class($t['status']).'">'.e($t['status']).'</span></div><div class="detail-grid"><div class="panel"><h3>Deskripsi masalah</h3><p class="description">'.nl2br(e($t['description'])).'</p><hr><div class="meta-grid"><div><small>Pelapor</small><b>'.e($t['requester']).'</b></div><div><small>Kategori</small><b>'.e($t['category']).'</b></div><div><small>Prioritas</small><b>'.e($t['priority']).'</b></div><div><small>Ditugaskan ke</small><b>'.e($t['assignee']??'Belum ditugaskan').'</b></div></div></div><div class="panel"><h3>Informasi tiket</h3><p><small>Ticket ID</small><br><b>'.e($t['ticket_code']).'</b></p><p><small>Terakhir diperbarui</small><br>'.e($t['updated_at']).'</p>';
 if(is_staff()){$staffs=$pdo->query("SELECT id,name FROM users WHERE role IN ('it_staff','admin')")->fetchAll();echo '<form method="post" action="?page=update-ticket"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="id" value="'.$id.'"><label>Status</label><select name="status">';foreach(['Open','In Progress','Resolved','Closed'] as $s)echo '<option '.($s===$t['status']?'selected':'').'>'.$s.'</option>';echo '</select><label>Prioritas</label><select name="priority">';foreach(['Low','Medium','High','Urgent'] as $s)echo '<option '.($s===$t['priority']?'selected':'').'>'.$s.'</option>';echo '</select><label>Assign to</label><select name="assigned_to"><option value="0">Belum ditugaskan</option>';foreach($staffs as $s)echo '<option value="'.$s['id'].'" '.($s['id']==$t['assigned_to']?'selected':'').'>'.e($s['name']).'</option>';echo '</select><button class="btn full">Simpan perubahan</button></form>';}
 echo '</div></div>';
 }}
elseif($page==='create-ticket'){
 $cats=$pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();echo '<div class="page-head"><div><a href="?page=tickets">← Kembali</a><h1>Buat tiket baru</h1><p class="muted">Jelaskan kendala yang Anda alami agar tim IT dapat membantu.</p></div></div><div class="form-panel"><form method="post"><input type="hidden" name="csrf" value="'.e(csrf()).'"><label>Judul masalah</label><input name="subject" placeholder="Contoh: Tidak dapat terhubung ke Wi-Fi" required><div class="two-col"><div><label>Kategori</label><select name="category_id" required>';foreach($cats as $c)echo '<option value="'.$c['id'].'">'.e($c['name']).'</option>';echo '</select></div><div><label>Prioritas</label><select name="priority"><option>Low</option><option selected>Medium</option><option>High</option><option>Urgent</option></select></div></div><label>Deskripsi masalah</label><textarea name="description" rows="7" placeholder="Ceritakan detail kendala, pesan error, dan langkah yang sudah dicoba..." required></textarea><div class="actions"><a class="btn secondary" href="?page=tickets">Batal</a><button class="btn">Kirim Tiket</button></div></form></div>';
}
elseif($page==='profile'){
 $u=me();echo '<div class="page-head"><div><h1>Profil Saya</h1><p class="muted">Kelola informasi akun dan foto profil Anda.</p></div></div><div class="form-panel"><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="'.e(csrf()).'"><div class="profile-top"><div class="avatar big">'.e(strtoupper(substr($u['name'],0,1))).'</div><div><h3>'.e($u['name']).'</h3><p class="muted">'.e(role_name($u['role'])).' · '.e($u['email']).'</p></div></div><label>Nama lengkap</label><input name="name" value="'.e($u['name']).'" required><label>Email</label><input value="'.e($u['email']).'" disabled><label>Nomor telepon</label><input name="phone" value="'.e($u['phone']??'').'"><label>Change Profile Photo</label><input type="file" name="photo" accept="image/png,image/jpeg,image/webp"><small class="muted">Format JPG, PNG, WEBP · Maksimal 2 MB.</small><div class="actions"><button class="btn">Simpan Perubahan</button></div></form></div>';
}
elseif($page==='users'){
 $users=$pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();echo '<div class="page-head"><div><h1>Manage Users</h1><p class="muted">Atur pengguna dan hak akses aplikasi.</p></div></div><div class="panel"><div class="table-wrap"><table><thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Bergabung</th><th>Aksi</th></tr></thead><tbody>';foreach($users as $u){echo '<tr><td><b>'.e($u['name']).'</b></td><td>'.e($u['email']).'</td><td><span class="pill">'.e(role_name($u['role'])).'</span></td><td>'.e(substr($u['created_at'],0,10)).'</td><td><form class="inline-form" method="post" action="?page=role-update"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="id" value="'.$u['id'].'"><select name="role"><option value="user" '.($u['role']==='user'?'selected':'').'>User</option><option value="it_staff" '.($u['role']==='it_staff'?'selected':'').'>IT Staff</option><option value="admin" '.($u['role']==='admin'?'selected':'').'>Admin</option></select><button class="btn smallbtn">Update</button></form></td></tr>';}echo '</tbody></table></div></div>';
}
elseif($page==='categories'){
 $cats=$pdo->query("SELECT c.*,COUNT(t.id) ticket_count FROM categories c LEFT JOIN tickets t ON t.category_id=c.id GROUP BY c.id ORDER BY c.name")->fetchAll();echo '<div class="page-head"><div><h1>Manage Categories</h1><p class="muted">Kelola kategori untuk mengelompokkan permintaan bantuan.</p></div></div><div class="detail-grid"><div class="panel"><h3>Daftar kategori</h3><div class="table-wrap"><table><thead><tr><th>Nama</th><th>Deskripsi</th><th>Tiket</th><th></th></tr></thead><tbody>';foreach($cats as $c)echo '<tr><td><b>'.e($c['name']).'</b></td><td>'.e($c['description']).'</td><td>'.$c['ticket_count'].'</td><td><form method="post" action="?page=delete-category" onsubmit="return confirm(\'Hapus kategori ini?\')"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="id" value="'.$c['id'].'"><button class="textbtn">Hapus</button></form></td></tr>';echo '</tbody></table></div></div><div class="panel"><h3>Tambah kategori</h3><form method="post" action="?page=add-category"><input type="hidden" name="csrf" value="'.e(csrf()).'"><label>Nama kategori</label><input name="name" required><label>Deskripsi</label><textarea name="description" rows="4"></textarea><button class="btn full">Tambah Kategori</button></form></div></div>';
}
else {echo '<div class="panel"><h2>Halaman tidak ditemukan</h2><a href="?page=dashboard">Kembali ke dashboard</a></div>';}

function render_tickets_table(array $rows,bool $staff): void {
 echo '<div class="table-wrap"><table><thead><tr><th>Ticket ID</th><th>Subjek</th>'.($staff?'<th>Pelapor</th>':'').'<th>Kategori</th><th>Prioritas</th><th>Status</th><th>Tanggal</th><th></th></tr></thead><tbody>';
 if(!$rows)echo '<tr><td colspan="8" class="empty">Belum ada tiket. Buat tiket pertama Anda untuk meminta bantuan IT.</td></tr>';
 foreach($rows as $r)echo '<tr><td><a class="ticket-code" href="?page=ticket&id='.$r['id'].'">'.e($r['ticket_code']).'</a></td><td><b>'.e($r['subject']).'</b></td>'.($staff?'<td>'.e($r['requester']).'</td>':'').'<td>'.e($r['category']).'</td><td><span class="priority '.strtolower($r['priority']).'">'.e($r['priority']).'</span></td><td><span class="pill '.status_class($r['status']).'">'.e($r['status']).'</span></td><td>'.e(substr($r['created_at'],0,10)).'</td><td><a href="?page=ticket&id='.$r['id'].'">Detail →</a></td></tr>';
 echo '</tbody></table></div>';
}
footer_ui();
