<?php
include 'includes/session.php';
require_once 'includes/layout.php';

$roles = [2 => 'Vendeur', 3 => 'Acheteur', 4 => 'Acheteur + vendeur'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'save') {
            $email = trim($_POST['email'] ?? '');
            $type = (int)($_POST['type'] ?? 3);
            $password = $_POST['password'] ?? '';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !isset($roles[$type])) throw new RuntimeException('E-mail ou rôle invalide.');
            if ($password !== '' && strlen($password) < 8) throw new RuntimeException('Mot de passe : 8 caractères minimum.');
            if (val('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$email, $id])) throw new RuntimeException('Cet e-mail est déjà utilisé.');
            $data = [
                'email' => $email, 'type' => $type,
                'firstname' => trim($_POST['firstname'] ?? ''), 'lastname' => trim($_POST['lastname'] ?? ''),
                'address' => trim($_POST['address'] ?? ''), 'contact_info' => trim($_POST['contact_info'] ?? ''),
            ];
            if (has_column('users', 'wilaya_code')) $data['wilaya_code'] = isset(algeria_wilayas()[$_POST['wilaya_code'] ?? '']) ? $_POST['wilaya_code'] : null;
            // Même format que la page de connexion du site.
            if ($password !== '') $data['password'] = sha1(filter_var($password . '^%r8yuyg', FILTER_SANITIZE_STRING));
            if ($id) {
                $set = implode(', ', array_map(fn($k) => "`$k` = :$k", array_keys($data)));
                db()->prepare("UPDATE users SET $set WHERE id = :id AND type <> 1")->execute($data + ['id' => $id]);
                flash('ok', 'Utilisateur mis à jour.');
            } else {
                if ($password === '') throw new RuntimeException('Mot de passe obligatoire.');
                if (has_column('users', 'username')) $data['username'] = strstr($email, '@', true) . random_int(100, 999);
                if (has_column('users', 'gender')) $data['gender'] = '';
                $cols = implode(', ', array_keys($data));
                $marks = ':' . implode(', :', array_keys($data));
                db()->prepare("INSERT INTO users ($cols) VALUES ($marks)")->execute($data);
                flash('ok', 'Utilisateur ajouté.');
            }
        } elseif ($action === 'photo') {
            $name = save_image($_FILES['photo'] ?? [], __DIR__ . '/../images/users');
            if (!$name) throw new RuntimeException('Image invalide (JPG, PNG, WEBP ou GIF, 5 Mo maximum).');
            $col = has_column('users', 'picture') ? 'picture' : 'photo';
            if ($col === 'photo') rename(__DIR__ . "/../images/users/$name", __DIR__ . "/../images/$name");
            db()->prepare("UPDATE users SET $col = ? WHERE id = ?")->execute([$name, $id]);
            flash('ok', 'Photo mise à jour.');
        } elseif ($action === 'suspend' && has_column('users', 'is_suspended')) {
            db()->prepare('UPDATE users SET is_suspended = 1 - is_suspended WHERE id = ? AND type <> 1')->execute([$id]);
            flash('ok', 'État du compte modifié.');
        } elseif ($action === 'delete') {
            db()->prepare('DELETE FROM users WHERE id = ? AND type <> 1')->execute([$id]);
            flash('ok', 'Utilisateur supprimé.');
        }
    } catch (RuntimeException $e) {
        if ($e instanceof PDOException) { error_log($e->getMessage()); flash('err', 'Erreur de base de données : action non effectuée (ce compte a peut-être des commandes ou des produits).'); }
        else flash('err', $e->getMessage());
    }
    redirect('user.php');
}

$list = rows('SELECT * FROM users ORDER BY id DESC');
$wil = algeria_wilayas();
$canSuspend = has_column('users', 'is_suspended');
admin_header('Utilisateurs', 'users');
?>
<div class="card">
  <div class="bar"><input type="search" placeholder="Rechercher (nom, e-mail, rôle…)" data-filter="#users"><button class="btn" data-open="edit" data-fill='{"id":"0","type":"3"}'>+ Nouvel utilisateur</button></div>
  <div class="scroll"><table id="users"><thead><tr><th>Photo</th><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Wilaya</th><th>Rôle</th><th>État</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $u): $isAdmin = (int)$u['type'] <= 1; $off = !empty($u['is_suspended']);
    $fill = array_intersect_key($u, array_flip(['id','email','firstname','lastname','address','contact_info','type','wilaya_code'])); ?>
    <tr>
      <td><img class="thumb" src="<?= h(avatar_url($u)) ?>" alt=""></td>
      <td><?= h(trim($u['firstname'] . ' ' . $u['lastname'])) ?></td><td><?= h($u['email']) ?></td><td><?= h($u['contact_info'] ?? '') ?></td>
      <td><?= h($wil[$u['wilaya_code'] ?? ''] ?? '—') ?></td>
      <td><span class="tag"><?= h($isAdmin ? 'Administrateur' : ($roles[(int)$u['type']] ?? '?')) ?></span></td>
      <td><span class="tag <?= $off ? 'no' : 'ok' ?>"><?= $off ? 'Suspendu' : 'Actif' ?></span></td>
      <td><div class="acts">
        <button class="btn dark" data-open="photo" data-fill='<?= h(json_encode(['id' => $u['id']])) ?>'>Photo</button>
        <?php if (!$isAdmin): ?>
          <button class="btn" data-open="edit" data-fill='<?= h(json_encode($fill)) ?>'>Modifier</button>
          <?php if ($canSuspend): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn dark" name="action" value="suspend"><?= $off ? 'Réactiver' : 'Suspendre' ?></button></form><?php endif; ?>
          <form method="post" data-confirm="Supprimer définitivement ce compte ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn red" name="action" value="delete">Supprimer</button></form>
        <?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; ?></tbody></table></div>
</div>
<dialog id="edit"><form method="post"><h2>Utilisateur</h2><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id">
  <label>E-mail<input type="email" name="email" required></label>
  <label>Prénom<input name="firstname" required></label><label>Nom<input name="lastname" required></label>
  <label>Téléphone<input name="contact_info"></label><label>Adresse<input name="address"></label>
  <label>Wilaya<select name="wilaya_code"><option value="">—</option><?php foreach ($wil as $c => $n): ?><option value="<?= h($c) ?>"><?= h("$c $n") ?></option><?php endforeach; ?></select></label>
  <label>Rôle<select name="type"><?php foreach ($roles as $k => $v): ?><option value="<?= $k ?>"><?= h($v) ?></option><?php endforeach; ?></select></label>
  <label>Mot de passe (laisser vide pour ne pas changer)<input type="password" name="password" autocomplete="new-password"></label>
  <button class="btn">Enregistrer</button> <button type="button" class="btn dark" data-close>Annuler</button></form></dialog>
<dialog id="photo"><form method="post" enctype="multipart/form-data"><h2>Changer la photo</h2><?= csrf_field() ?><input type="hidden" name="action" value="photo"><input type="hidden" name="id">
  <label><input type="file" name="photo" accept="image/*" required></label>
  <button class="btn">Envoyer</button> <button type="button" class="btn dark" data-close>Annuler</button></form></dialog>
<?php admin_footer(); ?>
