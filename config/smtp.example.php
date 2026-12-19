<?php
/**
 * Copiez ce fichier en config/smtp.local.php et remplissez-le.
 * Ce fichier local n'est PAS envoyé sur GitHub (voir .gitignore).
 *
 * Gmail : activez la validation en 2 étapes, puis créez un « mot de passe d'application »
 * sur https://myaccount.google.com/apppasswords et collez-le dans 'pass' (sans espaces).
 */
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'secure' => 'tls',
    'user' => 'votre.adresse@gmail.com',
    'pass' => 'xxxxxxxxxxxxxxxx',
];
