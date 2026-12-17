-- ShopMeex: contraintes et relations de la table des avis.
-- Sauvegardez la base avant exécution. Exécuter une seule fois après import
-- du schéma et seulement si les trois contrôles ci-dessous retournent 0.

-- Doit retourner 0 : doublons (un seul avis par utilisateur et produit).
SELECT COUNT(*) AS duplicate_groups
FROM (
    SELECT product_id, user_id
    FROM review
    GROUP BY product_id, user_id
    HAVING COUNT(*) > 1
) AS duplicates;

-- Doivent chacun retourner 0 : aucun avis orphelin.
SELECT COUNT(*) AS orphan_products
FROM review r
LEFT JOIN products p ON p.id = r.product_id
WHERE p.id IS NULL;

SELECT COUNT(*) AS orphan_users
FROM review r
LEFT JOIN users u ON u.id = r.user_id
WHERE u.id IS NULL;

-- Ajoute l’unicité et les relations :
-- review.product_id -> products.id
-- review.user_id -> users.id
ALTER TABLE review
    ADD UNIQUE KEY uq_review_product_user (product_id, user_id),
    ADD CONSTRAINT fk_review_product
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    ADD CONSTRAINT fk_review_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE;
