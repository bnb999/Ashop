<?php
/**
 * Connexion base de données partagée par le site et l'API.
 * En production, définissez DB_DSN, DB_USER, DB_PASS dans l'environnement (ne rien écrire ici).
 * Les valeurs par défaut correspondent au XAMPP local.
 */
return [
    'dsn'  => getenv('DB_DSN') ?: 'mysql:host=localhost;dbname=shopmeextest;charset=utf8mb4',
    'user' => getenv('DB_USER') ?: 'root',
    'pass' => getenv('DB_PASS') ?: '',
];
