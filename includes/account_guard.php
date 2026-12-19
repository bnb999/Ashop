<?php
/**
 * Un changement d'e-mail ou de numéro sur un compte déjà vérifié remet
 * la vérification à zéro : le compte devra la refaire à la prochaine connexion.
 * À appeler AVANT la mise à jour de la ligne utilisateur.
 */
function otp_guard_changes(PDO $db, $uid, $newEmail, $newPhone)
{
    $s = $db->prepare('SELECT email, contact_info FROM users WHERE id = ?');
    $s->execute([(int) $uid]);
    $cur = $s->fetch(PDO::FETCH_ASSOC);
    if (!$cur) {
        return;
    }
    if (strcasecmp(trim((string) $cur['email']), trim((string) $newEmail)) !== 0) {
        $db->prepare('UPDATE users SET email_verified = 0 WHERE id = ?')->execute([(int) $uid]);
    }
    if (trim((string) $cur['contact_info']) !== trim((string) $newPhone)) {
        $db->prepare('UPDATE users SET phone_verified = 0 WHERE id = ?')->execute([(int) $uid]);
    }
}
