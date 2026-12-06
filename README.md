# Artisanat DZ — Marketplace d'export de l'artisanat algérien

MVP réalisé pour une soutenance universitaire : des **artisans algériens** publient leurs produits
(tenues traditionnelles, tapis, cuivre, produits du terroir) et des **clients à l'étranger** les achètent,
avec conversion DZD → EUR / USD, frais d'expédition **EMS** calculés au poids et **paiement simulé**.

Développé par **ETDLedger**. Le nom de l'application (« Artisanat DZ ») se change dans `config.php` (`app_name`).

## Technologies
- PHP 8 natif (sans framework ni Composer) + MySQL/MariaDB via **PDO, requêtes préparées**
- Bootstrap 5 (CDN) + un peu de JavaScript natif
- PWA : `manifest.json` + `sw.js` (cache des fichiers statiques, page `offline.html`)
- Hébergement mutualisé cPanel : on dépose les fichiers, c'est tout (pas de cron, pas de build)

## Comptes de démonstration
| Rôle | Email | Mot de passe |
|---|---|---|
| Artisan (Tizi Ouzou) | `artisan@demo.dz` | `Demo1234!` |
| Client (France) | `client@demo.fr` | `Demo1234!` |

**Carte de test** : `4242 4242 4242 4242`, date d'expiration future (ex. `12/30`), CVC `123`.

## Arborescence
```
schema.sql            structure de la base (7 tables InnoDB utf8mb4)
seed.sql              données de démo (2 comptes, 20 produits, grille EMS PLACEHOLDER, taux)
public_html/          ← contenu à envoyer dans public_html sur cPanel
  config.example.php  modèle de configuration → à copier en config.php
  db.php              point d'entrée commun (config, session sécurisée, PDO, inclusions)
  index.php           catalogue (filtre catégorie + recherche + pagination)
  product.php         fiche produit + galerie
  cart.php            panier en session + pays de livraison + frais EMS
  checkout.php        paiement simulé (Luhn) + création de commande en transaction
  orders.php          « Mes commandes » + confirmation
  login.php / register.php / logout.php
  artisan/            dashboard.php, product_form.php, product_delete.php
  inc/                header, footer, auth, csrf, rates (taux), ems (zones), helpers
  uploads/            photos (.htaccess : aucune exécution de script)
  assets/             css, js, icônes, images de démo
  manifest.json, sw.js, offline.html
```

## Déploiement sur cPanel (pas à pas)
1. **Base de données** : cPanel → *Bases de données MySQL* (ou *Assistant de base de données MySQL*)
   - créer une base (ex. `cpuser_artisanat`) ;
   - créer un utilisateur avec un mot de passe fort ;
   - l'ajouter à la base avec **TOUS LES PRIVILÈGES**.
2. **Import** : cPanel → *phpMyAdmin* → sélectionner la base → onglet *Importer* :
   d'abord `schema.sql`, puis `seed.sql`.
3. **Fichiers** : envoyer le **contenu** du dossier `public_html/` dans `public_html` du serveur
   (Gestionnaire de fichiers → *Charger* un .zip puis *Extraire*, ou FTP).
   `schema.sql`, `seed.sql` et `README.md` n'ont pas besoin d'être en ligne.
4. **Racine du site** : pour le domaine principal, la racine est déjà `public_html`.
   Pour un sous-domaine ou un domaine additionnel, cPanel → *Domaines* → définir la *racine du document*
   vers le dossier contenant `index.php`.
   Si le site est dans un sous-dossier (ex. `public_html/boutique`), mettre `'base_url' => '/boutique'` dans `config.php`.
5. **Configuration** : dans le Gestionnaire de fichiers, copier `config.example.php` en `config.php`,
   puis renseigner `db_name`, `db_user`, `db_pass`.
6. **Droits** : le dossier `uploads/` doit être en `755` (inscriptible par PHP) ; fichiers en `644`.
7. **PHP** : cPanel → *Sélectionner une version de PHP* → **PHP 8.1 ou plus**, extensions `pdo_mysql`,
   `fileinfo`, `curl` (activées par défaut en général). Vérifier `upload_max_filesize ≥ 2M` et
   `post_max_size ≥ 10M` (4 photos de 2 Mo).
8. **HTTPS** : cPanel → *SSL/TLS Status* → **Run AutoSSL**. Le HTTPS est nécessaire pour la PWA
   (service worker) et active automatiquement le cookie de session `secure`.
9. Ouvrir le site, se connecter avec un compte démo. ✅

## Déploiement par Git (cPanel « Git Version Control »)
Alternative au FTP : le serveur récupère le code directement depuis GitHub.
1. **Clé SSH** (le dépôt est privé) : cPanel → *SSH Access* → *Manage SSH Keys* → *Generate a New Key*
   (sans phrase secrète), puis *Authorize*. Copier la clé **publique** et l'ajouter sur GitHub :
   dépôt → *Settings* → *Deploy keys* → *Add deploy key* (lecture seule).
2. cPanel → *Git™ Version Control* → *Create* :
   - Clone URL : `git@github.com:aymen-22-22/Artizo.git`
   - Repository Path : `/home/VOTRE_USER/repositories/Artizo` (**pas** dans public_html)
3. Onglet *Pull or Deploy* : choisir la branche, *Update from Remote* (= git pull),
   puis *Deploy HEAD Commit* → le fichier `.cpanel.yml` copie `public_html/` du dépôt vers `~/public_html`.
4. Première fois seulement : créer `config.php` (étape 5 ci-dessus) et importer schema/seed.
5. Mises à jour suivantes : pousser sur GitHub → cPanel → *Update from Remote* → *Deploy HEAD Commit*.

`config.php` et les photos de `uploads/` ne sont jamais écrasés par le déploiement.
Après une modification de CSS/JS, changer `CACHE_VERSION` dans `sw.js` pour que la PWA se mette à jour.

## Choix techniques à présenter au jury
- **Taux de change** — convention : `settings.rate_eur` / `rate_usd` = **nombre de DZD pour 1 EUR / 1 USD**
  (ex. 150 → 1 500 DA = 10 €). Mise à jour automatique au chargement d'une page si les taux ont plus de 24 h :
  1. API Frankfurter avec base DZD (délai max 5 s) ;
  2. **secours** si DZD n'est pas proposé : Frankfurter EUR→USD, on garde `rate_eur` (saisi à la main
     dans phpMyAdmin, ex. taux Banque d'Algérie) et on recalcule `rate_usd` ;
  3. en cas d'échec : on garde les derniers taux, nouvel essai au bout d'1 h. La page n'est jamais bloquée.
  Le pied de page affiche le taux, sa date et sa source.
- **EMS** — `inc/ems.php` associe chaque pays à une zone (1 Maghreb, 2 Europe, 3 Moyen-Orient/Afrique,
  4 reste du monde). Le prix = 1re ligne de `ems_rates` de la zone avec `max_weight_g >= poids du panier`.
  Au-delà de la dernière tranche, un message d'erreur bloque le paiement.
  ⚠ **Les tarifs fournis sont des PLACEHOLDER** : saisir la vraie grille Algérie Poste dans phpMyAdmin
  (table `ems_rates`) ; ajouter/modifier des pays dans `EMS_COUNTRIES`.
- **Commande figée** — chaque commande stocke sous-total, frais EMS, total, devise et **taux utilisé** :
  les anciennes commandes ne changent jamais, même si les prix ou les taux évoluent.
- **Paiement** en transaction SQL : verrouillage des produits (`SELECT … FOR UPDATE`), revérification
  du stock, insertion commande + lignes, décrémentation du stock. Montants recalculés côté serveur.
- **Suppression** d'un produit déjà vendu → masqué (`is_active = 0`) pour préserver l'historique.
- **Expédition** : chaque artisan marque ses propres lignes ; quand toutes les lignes sont expédiées,
  la commande passe à « expédiée ».

## Sécurité
- `password_hash` / `password_verify`, `session_regenerate_id` à la connexion ;
  cookie de session `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS.
- Jeton **CSRF** sur tous les formulaires POST (y compris la déconnexion).
- Toutes les sorties échappées avec `e()` (= `htmlspecialchars`).
- **PDO préparé** pour toutes les requêtes, `ATTR_EMULATE_PREPARES = false`.
- **Uploads** : 2 Mo max, vrai type MIME vérifié par `finfo` (JPEG/PNG/WebP), nom aléatoire,
  `uploads/.htaccess` désactive PHP et refuse tout fichier non image.
- **Propriété** contrôlée côté serveur : chaque requête artisan filtre sur `artisan_id` ;
  un client ne voit que ses commandes.
- Carte : seuls les **4 derniers chiffres** sont enregistrés. `config.php` est exclu de Git.

## Script de démonstration (5 minutes)
1. **(30 s) Présentation** — page d'accueil : catalogue, filtres par catégorie, recherche « tapis ».
   Montrer les prix en DA + € + $ et le taux en pied de page.
2. **(1 min 30) Artisan** — se connecter avec `artisan@demo.dz` → *Mon atelier* → *Ajouter un produit* :
   « Plateau en cuivre gravé », catégorie Cuivre, 12 000 DA, 1 200 g, stock 3, 2 photos → Enregistrer.
   (Bonus : essayer d'envoyer un fichier .pdf renommé en .jpg → refusé.) Se déconnecter.
3. **(2 min) Client** — se connecter avec `client@demo.fr` → rechercher « gravé » → fiche produit, galerie →
   *Ajouter au panier* (qté 2). Dans le panier : France (zone 2) → frais EMS affichés ;
   passer à **États-Unis** → frais recalculés (zone 4) ; choisir USD.
   *Passer au paiement* : taper d'abord `4242 4242 4242 4241` → refusé (Luhn) ;
   puis `4242 4242 4242 4242`, `12/30`, `123` → confirmation, commande « Payée (simulation) ».
   Montrer *Mes commandes* : montants et taux figés.
4. **(1 min) Artisan** — se reconnecter en artisan → la commande apparaît dans *Commandes à traiter*,
   stock passé de 3 à 1 → *Marquer expédiée*. Côté client, la commande passe à « Expédiée ».
5. **(Bonus PWA)** — sur mobile en HTTPS : menu du navigateur → *Ajouter à l'écran d'accueil* ;
   couper le réseau → la page « Vous êtes hors ligne » s'affiche.

## Tester en local (facultatif)
```bash
mysql -u root -e "CREATE DATABASE artisanat CHARACTER SET utf8mb4"
mysql -u root artisanat < schema.sql && mysql -u root artisanat < seed.sql
cp public_html/config.example.php public_html/config.php   # puis éditer
php -S localhost:8000 -t public_html
```

## Limites connues (MVP)
- Paiement entièrement simulé, pas d'email de confirmation.
- Pas d'espace administrateur : la grille EMS et les taux se gèrent dans phpMyAdmin.
- Un seul envoi EMS par commande, même si plusieurs artisans y participent.
