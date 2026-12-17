<div class="user-show">
    <div class="container">
        <div class="head">
            <a href="#addnew" data-toggle="modal"><i class="fa fa-plus"></i> Nouvel utilisateur</a>
        </div>
        <div class="content-box">
            <table id="example1">
                <thead>
                    <tr><th>Photo</th><th>Email</th><th>Nom</th><th>État</th><th>Rôle</th><th>Outils</th></tr>
                </thead>
                <tbody>
                <?php
                $conn = $pdo->open();
                try {
                    $stmt = $conn->query('SELECT * FROM users ORDER BY id DESC');
                    $roles = [0 => 'Webmaster', 1 => 'Admin', 2 => 'Vendeur', 3 => 'Acheteur', 4 => 'Acheteur + vendeur'];
                    foreach ($stmt as $row) {
                        $id = (int)$row['id'];
                        $photo = !empty($row['photo']) ? '../images/' . basename($row['photo']) : '../images/profile.jpg';
                        $isSuspended = isset($row['is_suspended']) && (int)$row['is_suspended'] === 1;
                        $fullname = trim(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? ''));
                        ?>
                        <tr>
                            <td>
                                <img src="<?php echo htmlspecialchars($photo, ENT_QUOTES, 'UTF-8'); ?>" alt="Photo profil" width="36" height="36">
                                <button type="button" class="photo" data-toggle="modal" data-target="#edit_photo" onclick="edphotus(<?php echo $id; ?>)" aria-label="Changer la photo"><i class="fa fa-camera"></i></button>
                            </td>
                            <td><?php echo htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo $isSuspended ? 'Suspendu' : 'Actif'; ?></td>
                            <td><?php echo htmlspecialchars($roles[(int)$row['type']] ?? 'Autre', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <a href="carts.php?user=<?php echo $id; ?>" class="btn btn-info btn-sm">Panier</a>
                                <button type="button" class="btn btn-default" data-edit-user
                                    data-id="<?php echo $id; ?>"
                                    data-email="<?php echo htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-firstname="<?php echo htmlspecialchars($row['firstname'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-lastname="<?php echo htmlspecialchars($row['lastname'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-address="<?php echo htmlspecialchars($row['address'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-contact="<?php echo htmlspecialchars($row['contact_info'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-type="<?php echo (int)$row['type']; ?>">Modifier</button>
                                <?php if ((int)$row['type'] !== 1 && $id !== (int)$admin['id']): ?>
                                    <form method="post" action="user_status.php" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                                        <input type="hidden" name="suspend" value="<?php echo $isSuspended ? '0' : '1'; ?>">
                                        <button type="submit" class="btn btn-warning btn-sm"><?php echo $isSuspended ? 'Réactiver' : 'Suspendre'; ?></button>
                                    </form>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="del(<?php echo htmlspecialchars(json_encode($fullname, JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8'); ?>, <?php echo $id; ?>)">Supprimer</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php
                    }
                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    echo '<tr><td colspan="6">Impossible de charger les utilisateurs.</td></tr>';
                }
                $pdo->close();
                ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
