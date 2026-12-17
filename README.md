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

## À faire (pas encore réalisé)

| Étape | Contenu | Ce qu'il vous faut fournir |
|---|---|---|
| 1. Comptes | `password_hash()`, vérification e-mail et téléphone par OTP, choix de l'indicatif pays | Compte SMTP et fournisseur SMS (payant) |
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
