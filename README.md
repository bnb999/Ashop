# ShopMeex

**ShopMeex** est une application de commerce électronique multi-catégories réalisée par le Groupe 10. Elle propose une boutique en ligne, des comptes clients et vendeurs, ainsi qu’un espace d’administration.

## Technologies

- PHP avec PDO pour le traitement côté serveur et l’accès à la base de données ;
- MySQL ou MariaDB ;
- HTML, CSS et JavaScript pour l’interface ;
- bibliothèques et ressources front-end fournies dans le dépôt (jQuery, Bootstrap, Owl Carousel, Font Awesome, entre autres).

Aucune installation Composer ou npm n’est nécessaire pour les dépendances actuellement utilisées. La version minimale de PHP n’est pas spécifiée par le projet. Vérifiez que l’extension **PDO MySQL** est activée dans votre installation PHP.

## Prérequis

- Windows avec [XAMPP](https://www.apachefriends.org/) ou un environnement équivalent ;
- Apache et MySQL/MariaDB démarrés ;
- PHP avec PDO et le pilote PDO MySQL ;
- un navigateur Web.

## Installation locale avec XAMPP

1. Placez ou clonez le projet dans le dossier `htdocs` de XAMPP, par exemple `C:\xampp\htdocs\Ashop`.
2. Démarrez **Apache** et **MySQL** depuis le panneau de contrôle XAMPP.
3. Ouvrez [phpMyAdmin](http://localhost/phpmyadmin) et créez une base de données nommée `shopmeextest`.
4. Importez dans cette base un schéma compatible et des données de démonstration **anonymisées**.
5. Vérifiez les paramètres de connexion à la base dans les fichiers de connexion du projet. Par défaut, ils utilisent `localhost`, la base `shopmeextest`, l’utilisateur `root` et un mot de passe vide, valeurs courantes dans une installation XAMPP locale.
6. Visitez [http://localhost/Ashop/](http://localhost/Ashop/) dans votre navigateur.

> **Important — base de données :** les fichiers SQL présents sur certains postes sont volontairement exclus du dépôt Git, car ils peuvent contenir des données personnelles. Ils ne seront donc pas disponibles après un nouveau clonage. N’importez et ne partagez pas un export avant d’avoir supprimé ou anonymisé ses données personnelles. Il faut obtenir un schéma sûr séparément ou en préparer un avant de lancer toutes les fonctionnalités.

### Relations et intégrité des avis

Après avoir importé votre propre base **anonymisée**, sauvegardez-la puis ouvrez `database/migrations/001_review_integrity.sql` dans phpMyAdmin. Exécutez d’abord les trois requêtes de contrôle : elles doivent toutes retourner `0`. Si c’est le cas, exécutez une seule fois la requête `ALTER TABLE` à la fin du fichier. Elle ajoute une relation entre avis, produits et utilisateurs, et interdit plusieurs avis du même utilisateur pour le même produit. Cette migration n’est pas appliquée automatiquement et n’a pas modifié votre base locale.

### Marketplace Algérie et administration

Après la migration `001`, sauvegardez la base et exécutez une seule fois `database/migrations/002_algeria_marketplace.sql`. Elle ajoute les wilayas de livraison, le statut de suspension, le suivi de colis, les instantanés de prix/commission par ligne et le réglage de commission. La commission initiale est de **5 %**, modifiable dans le dashboard admin entre 0 et 30 %. Les nouveaux comptes de type `4` sont acheteur et vendeur dans le même compte, avec accès aux deux espaces.

Les prix du site sont en dinars algériens (DZD / دج). La livraison Yalidine est proposée en suivi manuel : le numéro de suivi et le statut se gèrent depuis le dashboard. Aucun appel à l’API transporteur n’est effectué sans identifiants marchands. Le paiement à la livraison reste actif. L’option carte Edahabia est indiquée comme indisponible jusqu’à l’obtention d’un contrat et des accès d’un prestataire de paiement agréé; aucune transaction bancaire réelle n’est simulée.

Le dashboard calcule le volume et les commissions à partir des prix enregistrés; le bénéfice net réel ne peut pas être calculé tant que le coût d’achat, les remboursements et les frais de livraison ne sont pas gérés. Les anciennes commandes n’ayant pas d’instantané de prix utilisent le prix actuel du produit comme approximation.

### Compte administrateur

Créez un compte depuis le formulaire d’inscription du site, puis attribuez-lui le type `1` dans la colonne `type` de la table `users`. Connectez-vous ensuite depuis la page de connexion habituelle pour accéder aux fonctions d’administration. Les types historiques documentés sont : administrateur `1`, vendeur `2`, acheteur `3`, vendeur et acheteur `4` ; le type `0` correspond au webmaster.

## Configuration et précautions

- Les paramètres MySQL sont écrits directement dans plusieurs fichiers de connexion, notamment dans `includes/`, `admin/` et `customer/`. Si les identifiants MySQL locaux diffèrent des valeurs par défaut, mettez à jour les fichiers de connexion utilisés par les différentes parties de l’application.
- Le formulaire de contact nécessite la variable d’environnement serveur `RECAPTCHA_SECRET_KEY`. La clé secrète ne doit pas être enregistrée dans le dépôt. Configurez également le service d’envoi de courriels de PHP (`mail()`) pour que l’envoi fonctionne.
- Les fonctions de réinitialisation du mot de passe peuvent également nécessiter un service d’envoi de courriels opérationnel.
- N’ajoutez pas de fichiers `.env`, de clés, de mots de passe réels ou d’exports SQL non anonymisés au dépôt.

## Architecture du projet

```text
Ashop/
├── index.php, product.php, category.php, search.php   # Boutique et catalogue
├── login.php, register.php, profile.php               # Authentification et profil
├── cart*.php, checkout.php, place_order.php           # Panier et commandes
├── wishlist_add.php, review_*.php, contact.php        # Favoris, avis et contact
├── seller-dashboard.php, *seller-panel.php            # Fonctions vendeur
├── includes/                                          # Connexion, session et éléments communs
├── admin/                                             # Interface et gestion d’administration
├── customer/                                          # Espace client et commandes
├── css/, js/, fonts/, images/                         # Styles, scripts et médias
├── database/                                          # Notes de schéma et documentation SQL
└── Sequence Diagrams/                                 # Diagrammes PDF, draw.io et image
```

### Principaux modules

| Module | Rôle |
| --- | --- |
| Boutique (racine) | Accueil, catalogue, catégories, recherche et pages produit |
| Comptes | Inscription, connexion, profil et gestion de session |
| Panier et commandes | Ajout au panier, passage de commande et consultation des commandes |
| Espace client (`customer/`) | Coordonnées, adresses, commandes, téléchargements et liste de souhaits |
| Espace vendeur | Tableau de bord et gestion des produits proposés |
| Administration (`admin/`) | Gestion des produits, catégories, utilisateurs et paniers |
| Ressources partagées (`includes/`) | Connexions à la base, sessions et parties communes des pages |

## Diagrammes de séquence

Les diagrammes source du projet sont conservés dans le dossier [Sequence Diagrams](Sequence%20Diagrams/).

- [Diagramme d’authentification administrateur modifiable (draw.io)](Sequence%20Diagrams/Untitled%20Diagram.drawio)
- [Aperçu de l’authentification administrateur (JPG)](Sequence%20Diagrams/Admin%20Auth/0001.jpg)
- [Diagramme d’authentification administrateur (PDF)](Sequence%20Diagrams/Admin%20Auth/Untitled%20Diagram.pdf)
- [Diagramme de séquence client (PDF)](Sequence%20Diagrams/Diagramme%20de%20S%C3%A9quence%20Client.pdf)

### Connexion et accès administrateur

Le compte est vérifié dans la table `users`. Après authentification, le type de compte détermine l’accès aux fonctions disponibles ; l’espace administrateur est réservé au type `1`.

```mermaid
sequenceDiagram
	actor Utilisateur
	participant Navigateur
	participant PHP as Application PHP
	participant DB as MySQL (users)
	Utilisateur->>Navigateur: Saisit identifiant et mot de passe
	Navigateur->>PHP: Envoie le formulaire de connexion
	PHP->>DB: Recherche le compte correspondant
	DB-->>PHP: Compte et type utilisateur
	PHP->>PHP: Vérifie les informations et ouvre la session
	alt Connexion valide et type administrateur (1)
		PHP-->>Navigateur: Accès aux pages d’administration
	else Connexion invalide ou autre type
		PHP-->>Navigateur: Refus ou accès limité selon le type
	end
```

### Passage d’une commande

```mermaid
sequenceDiagram
	actor Client
	participant Navigateur
	participant PHP as Application PHP
	participant DB as MySQL
	Client->>Navigateur: Consulte le panier et valide la commande
	Navigateur->>PHP: Envoie les informations de commande
	PHP->>DB: Lit le panier et les informations nécessaires
	DB-->>PHP: Articles et données du panier
	PHP->>DB: Crée la commande et ses lignes
	DB-->>PHP: Confirmation d’enregistrement
	PHP-->>Navigateur: Redirige vers la confirmation de commande
	Navigateur-->>Client: Affiche le résultat
```

## État du projet

Le site comporte des règles adaptatives pour les écrans d’ordinateur, tablette et téléphone ; vérifiez les pages avec vos données et votre navigateur avant mise en production. Le dépôt ne fournit pas de jeu de données SQL anonymisé. Les fichiers d’images, polices et bibliothèques peuvent être référencés par des chemins relatifs distincts dans l’espace client et l’administration : ne supprimez pas de ressource simplement parce qu’elle semble dupliquée. Les gros fichiers non chargés par le navigateur peuvent être retirés lors d’un nettoyage séparé après vérification de toutes les références et sauvegarde. Configurez les services de courriel et reCAPTCHA avant d’utiliser les fonctions qui en dépendent.
