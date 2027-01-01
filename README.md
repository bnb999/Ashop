# Ashop (nom provisoire)

Marketplace algérienne (PHP + MySQL/MariaDB) : des particuliers et des vendeurs publient, achètent et vendent ; la plateforme prélève une commission. Prix en dinars (DA).

## Installation avec XAMPP

1. **Sauvegardez** votre dossier `htdocs/Ashop` actuel (renommez-le `Ashop_ancien`) et **exportez votre base** dans phpMyAdmin.
2. Copiez ce dossier dans `htdocs/Ashop`.
3. Reprenez depuis l'ancien dossier vos photos ajoutées localement (`images/items`, `images/users`).
4. Base `shopmeextest`, utilisateur `root`, mot de passe vide (à adapter dans `includes/`, `admin/includes/connn.php`, `customer/includes/`).
5. Dans phpMyAdmin, exécutez dans l'ordre les migrations de `database/migrations/` **qui ne l'ont pas encore été** :
   - `001_review_integrity.sql` (intégrité des avis, voir les requêtes de contrôle au début du fichier) ;
   - `002_algeria_marketplace.sql` (wilayas, commissions, suivi, suspension) : **une seule fois** ;
   - `003_admin_messages_reset.sql` (messages et mot de passe oublié).
6. Ouvrez http://localhost/Ashop/ puis videz le cache du navigateur (Ctrl+F5).

**Admin** : mettez `type = 1` dans la table `users`, puis connectez-vous sur `login.php`.

## Dashboard admin (`admin/`)

| Page | Contenu |
|---|---|
| `admin.php` | Ventes, commission, commandes en attente, ventes par mois, notes et avis, meilleurs produits, stock faible, carte des 69 wilayas, taux de commission |
| `user.php` | Recherche, ajout, modification, mot de passe, photo, suspension, suppression |
| `product.php` | Ajout, modification, photo, stock, ventes et note par produit |
| `category.php` | Catégories |
| `orders.php` | Filtre par statut, statut et numéro de suivi Yalidine |
| `reviews.php` | Statistiques et modération des commentaires |
| `messages.php` | Messages du formulaire de contact : lu / non lu, réponse par e-mail, suppression |

La barre latérale se replie sur ordinateur et s'ouvre en menu sur téléphone.

## Ce qui a changé

- Sécurité : réinitialisation du mot de passe par jeton à usage unique ; injection SQL du stock corrigée ; un vendeur ne peut plus agir sur les produits, commandes ou coupons des autres ; mot de passe retiré des cookies ; jeton CSRF sur les actions admin.
- Le formulaire de contact n'envoie plus les messages à une adresse e-mail jetable : ils arrivent dans le dashboard.
- Étoiles remplies selon la moyenne réelle des avis ; prix en DA ; barre de recherche ; photo de profil.
- Thème noir et jaune, nouveau logo.
- Anciennes pages de démonstration de l'admin supprimées.

Le lien de mot de passe oublié nécessite l'envoi d'e-mails (`mail()`), rarement configuré avec XAMPP. Sur un serveur en ligne, définissez la variable `APP_URL`. En attendant, l'admin peut changer un mot de passe depuis `user.php`.

## Compte unique, annonces et portefeuille

- Mots de passe : `password_hash()` ; les anciens comptes (SHA-1) sont convertis à leur prochaine connexion. Mettez à jour tout le code en une fois : une ancienne version du site ne saurait plus les vérifier.
- Après chaque mise à jour : `php database/install.php` (ou `admin/setup.php`).
- Un seul compte pour acheter et vendre ; profil modifiable dans `account.php`.
- Les modifications d'annonce sont validées dans `admin/product_edits.php` (la quantité s'applique tout de suite).
- Portefeuille : le vendeur est crédité quand l'équipe marque la commande terminée. Le paiement à la livraison ne crédite pas le portefeuille.
- Newsletter : `SITE_URL` et `SMTP_*` à configurer, puis `database/send_newsletter.php` une fois par jour (cron).

## À faire (pas encore réalisé)

| Étape | Contenu | Ce qu'il vous faut fournir |
|---|---|---|
| 1. Comptes | Vérification e-mail et téléphone par OTP, choix de l'indicatif pays | Compte SMTP et fournisseur SMS (payant) |
| 2. Identité | Envoi carte d'identité ou passeport, validation par l'équipe puis par un service IA | Service de vérification, déclaration pour les données personnelles (loi 18-07) |
| 3. Échanges | Chat acheteur et vendeur, offres de prix, litiges et retours | |
| 4. Argent | Solde vendeur, virements, frais de livraison, stock décrémenté, coupons déduits du total | Contrats transporteur et paiement, registre de commerce |
| 5. Langues | Arabe (affichage de droite à gauche), français, anglais | Relecture des textes |
| 6. Assistant IA | Aide au choix des produits | Clé API (payante) |
| 7. Mobile | API REST puis application Flutter (Android, iOS, web) dans un nouveau dépôt | Comptes Google Play et Apple Developer (Mac ou service de build pour iOS) |

## MySQL ou autre ?

Gardez MySQL/MariaDB : il suffit largement pour ce volume. L'application Flutter ne doit pas se connecter à la base directement, mais passer par une API. Changer de base n'apporterait rien aujourd'hui.

## Crédits

Contours des wilayas © contributeurs OpenStreetMap, licence ODbL 1.0 ; noms des wilayas : paquet `geoalgeria` (MIT).

## Vérification du compte (e-mail puis téléphone)

Après l'inscription, l'utilisateur reçoit un code à 6 chiffres par e-mail, puis un code par SMS sur son numéro (indicatif choisi dans la liste mondiale). Le compte n'est activé qu'après les deux étapes ; la connexion renvoie vers la vérification tant qu'elle n'est pas terminée.

**Migration :** exécutez `database/migrations/004_otp_verification.sql` une fois dans phpMyAdmin (ou laissez `admin/setup.php` ajouter les colonnes). Les comptes existants restent actifs.

**Réglages** (`config/otp.php`) :
- `dev_mode` : quand il est à `true`, le code s'affiche à l'écran **seulement sur localhost**, pour tester sans e-mail ni SMS. Ne le désactivez pas en local, mais il n'a aucun effet en ligne.
- `OTP_SECRET` : clé secrète des codes (variable d'environnement, à définir en ligne).
- `SMS_URL` et `SMS_TOKEN` : passerelle SMS (POST `to` + `message`, en-tête `Authorization: Bearer`). **Sans passerelle, le SMS ne part pas** : il faut choisir un fournisseur (payant) et renseigner ces deux valeurs.
- `MAIL_FROM` : expéditeur des e-mails. L'envoi utilise `mail()` : un serveur SMTP doit être configuré (sur XAMPP, il faut un `sendmail` ou un relais SMTP).

**Sécurité :** code valable 10 minutes, 5 essais maximum par code, un renvoi toutes les 60 secondes et 5 envois par heure. Les codes sont stockés sous forme de hachage. Un numéro déjà vérifié par un autre compte est refusé.

### Envoi des e-mails (Gmail)

1. Copiez `config/smtp.example.php` vers `config/smtp.local.php` (ce fichier n'est pas versionné).
2. Dans Gmail : activez la validation en 2 étapes, puis créez un **mot de passe d'application** sur https://myaccount.google.com/apppasswords.
3. Renseignez `user` (votre adresse Gmail) et `pass` (le mot de passe d'application, sans espaces).
4. Sur XAMPP, si l'envoi échoue avec une erreur TLS, activez `extension=openssl` et définissez `openssl.cafile` dans `php.ini`.

Sans ce fichier, l'application utilise `mail()` de PHP. Pour la production, un service comme Brevo ou SendGrid est plus fiable que Gmail (limite d'envoi quotidienne).

### Statistiques de visite (admin > Visiteurs)

- Chaque page vue (hors admin) enregistre la date, la page, le pays et la ville, sans compteur de cookie. Un même visiteur ne compte qu'une fois par page toutes les 10 minutes.
- L'IP n'est **jamais stockée en clair** : seule une empreinte HMAC est gardée.
- Le pays et la ville sont trouvés via **ipapi.co** (service gratuit, limite quotidienne, nécessite un accès internet depuis le serveur). Les résultats sont gardés en cache 7 jours.
- Pour la confidentialité (Loi 18-07 en Algérie / RGPD), mentionnez ce traitement dans votre politique de confidentialité.
