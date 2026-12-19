<?php
/** Solde disponible : dépôts validés moins retraits en attente ou validés. */
function wallet_balance(PDO $db, $userId)
{
    $q = $db->prepare("SELECT COALESCE(SUM(CASE
            WHEN kind = 'deposit' AND status = 'approved' THEN amount
            WHEN kind = 'withdraw' AND status IN ('pending','approved') THEN -amount
            ELSE 0 END), 0) FROM wallet_transactions WHERE user_id = ?");
    $q->execute([(int)$userId]);
    return (float)$q->fetchColumn();
}
