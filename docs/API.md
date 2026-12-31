# API Ashop v1

Les applications Android, iOS et web ne se connectent **jamais** directement à MySQL.
Elles appellent cette API en HTTPS et reçoivent du JSON. Le site web continue de fonctionner à l'identique.

## Adresse

```
https://<votre-domaine>/api/index.php?r=<route>
```

Sans `mod_rewrite` (XAMPP ou hébergement simple), la route est passée dans `r`.
En local : `http://localhost/ashop/api/index.php?r=health`.

## Format des réponses

```json
{ "ok": true, "data": { ... } }
{ "ok": false, "error": { "code": "validation", "message": "Prix invalide." } }
```

Codes HTTP : 200 / 201 succès, 401 non connecté, 403 interdit, 404 introuvable,
409 conflit, 422 données invalides, 429 trop de tentatives.

## Authentification

Après `auth/login` ou `auth/register`, envoyez le jeton à chaque appel :

```
Authorization: Bearer <token>
```

- Jeton de 64 caractères hexadécimaux, valable 90 jours, révocable (`auth/logout`).
- En base, seule son empreinte SHA-256 est stockée (table `api_tokens`).
- Après 10 échecs de connexion en 15 minutes depuis la même adresse : 429.
- Les administrateurs (type 1) ne peuvent pas se connecter à l'API.

## Routes

| Méthode | Route | Auth | Rôle |
|---|---|---|---|
| GET | `health` | non | Test de disponibilité |
| POST | `auth/register` | non | Créer un compte acheteur (`email`, `password` ≥ 8, `firstname`, `lastname`) |
| POST | `auth/login` | non | `login` (e-mail ou pseudo), `password`, `device` → `token`, `user` |
| POST | `auth/logout` | oui | Révoque le jeton courant |
| GET | `me` | oui | Profil de l'utilisateur connecté |
| POST | `my/product` | oui | Modifier son annonce : `id`, et au choix `name`, `description`, `price`, `category_id`, `quantity`, `remove_photo1`, `remove_photo2`, fichiers `photo`, `photo1`, `photo2`. Tout sauf la quantité attend la validation de l'équipe (`pending: true`). |
| POST | `my/product/delete` | oui | Supprimer son annonce (`id`). Une annonce déjà commandée est seulement retirée de la vente. |
| POST | `my/orders` | oui | Commander un article : `product_id`, `quantity`, `payment` (`cod` ou `wallet`), `delivery` (`yalidine_manual` ou `pickup`), `notes`. Profil complet exigé. |
| GET | `wilayas` | non | Liste `code` / `name` des 69 wilayas |
| POST | `me` | oui | Modifier le profil. Champs facultatifs : `firstname`, `lastname`, `email`, `phone`, `address`, `address2`, `city`, `postal`, `wilaya` (01–69). Changer `email` ou `phone` exige `current_password`. |
| GET | `categories` | non | Liste des catégories |
| GET | `products` | non | `q`, `category`, `page`, `per_page` (max 50) |
| GET | `product` | non | `id` : détail, description, note moyenne |
| GET | `my/products` | oui | Mes annonces (vendeur) |
| POST | `my/products` | oui (vendeur) | Publier une annonce, multipart : `name`, `description`, `price`, `quantity`, `category_id`, `photos[]` (1 à 3 images) |
| GET | `my/sales` | oui (vendeur) | Ventes de mes annonces |
| GET | `my/orders` | oui | Mes achats, avec articles et statut |
| GET | `my/wallet` | oui | `balance` (disponible), `pending_balance` (ventes en attente de livraison) et opérations : `deposit`, `withdraw`, `purchase`, `sale` |
| GET | `chat/threads` | oui | Mes conversations, avec messages non lus |
| GET | `chat/messages` | oui | `product_id`, `with` (id de l'autre), `since_id` |
| POST | `chat/messages` | oui | JSON : `product_id`, `to`, `body` |
| GET | `sync` | facultatif | `since` (AAAA-MM-JJ HH:MM:SS) → nouveautés, voir ci-dessous |

## Synchronisation « temps réel » (polling)

Les hébergements PHP classiques ne gèrent pas les WebSockets. L'application appelle `sync`
toutes les 5 à 10 secondes (et au premier plan) :

1. Premier appel sans `since` : la réponse contient `cursor`.
2. Gardez `cursor` et envoyez-le en `since` au prochain appel.
3. La réponse contient seulement ce qui a changé : `products`, `messages`, `wallet`, `balance`.

Les dates viennent toutes de MySQL (`NOW()`), donc le téléphone n'a pas besoin d'avoir l'heure exacte.
Limite connue : une annonce supprimée n'est pas signalée (à ajouter avec une table d'événements).

## Exemples

```bash
curl -X POST "http://localhost/ashop/api/index.php?r=auth/login" \
  -H "Content-Type: application/json" \
  -d '{"login":"u2@test.dz","password":"<mot de passe>","device":"android-pixel"}'

curl "http://localhost/ashop/api/index.php?r=products&q=baskets&per_page=10"

curl "http://localhost/ashop/api/index.php?r=sync&since=2026-12-22%2010:00:00" \
  -H "Authorization: Bearer <token>"
```

## Installation

Aucune action manuelle : les tables `api_tokens` et `api_login_attempts` sont créées automatiquement
à la première requête. Les autres tables sont celles du site.

Configuration de la base (facultatif, sinon valeurs XAMPP par défaut) :
`DB_DSN`, `DB_USER`, `DB_PASS` dans l'environnement du serveur. Voir `config/db.php`.

## Points à traiter avant la mise en production

- **Mots de passe** : le site et l'API utilisent encore le hachage SHA-1 historique (compatibilité).
  Étape suivante : `password_hash()` avec mise à niveau à la connexion.
- **HTTPS obligatoire** en production (les jetons circulent dans l'en-tête).
- **Vérification e-mail** : `auth/register` crée le compte avec `email_verified = 0`, le code se
  reçoit encore sur le site web. Une route `auth/verify` reste à ajouter.
- **Photos** : redimensionnées en carré 800 px à l'envoi ; pour un trafic élevé, prévoir un CDN ou des miniatures.
- **Portefeuille** : les demandes de dépôt / retrait avec reçu ne sont pas encore dans l'API (lecture seule).
- **Notifications push** (Firebase) : à ajouter pour remplacer le polling.

Tout compte non administrateur peut acheter et publier des annonces (`role.buyer` et `role.seller` valent `true`).
