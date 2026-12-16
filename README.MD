# API F1 — Gestion des infractions

API REST sécurisée développée sous **Symfony 7.4** pour gérer les écuries, les pilotes et les infractions (amendes et pénalités) distribuées lors d'une compétition de Formule 1.

## Membres du groupe
- Sloan PORTECOP

---

## Prérequis
- **PHP** >= 8.2 (avec extensions `pdo_sqlite`, `pdo_mysql`, `openssl`, `intl`)
- **Composer**
- **Git**

---

## Installation et démarrage rapide

### 1. Cloner le dépôt et installer les dépendances
```bash
git clone <URL_DU_DEPOT>
cd f1-infractions-api
composer install
```

### 2. Base de données (SQLite fournie)
La base de données **SQLite** est directement versionnée dans le dépôt afin que l'application soit immédiatement testable :
- Fichier : `var/data.db`
- Elle contient déjà le schéma migré et les **fixtures** (5 écuries, 15 pilotes, des infractions d'exemple et les comptes utilisateurs).
- Configuration présente dans `.env` :
  ```env
  DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"
  ```

Si vous souhaitez repartir de zéro avec SQLite :
```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
```

#### Compatibilité MySQL
Le code et le mapping Doctrine utilisent uniquement des types standards et des requêtes portables compatibles avec **MySQL**. Pour basculer sur une base MySQL :
1. Modifier `DATABASE_URL` dans un fichier `.env.local` :
   ```env
   DATABASE_URL="mysql://user:password@127.0.0.1:3306/f1_infractions?serverVersion=8.0"
   ```
2. Lancer les migrations et les fixtures :
   ```bash
   php bin/console doctrine:migrations:migrate --no-interaction
   php bin/console doctrine:fixtures:load --no-interaction
   ```

### 3. Authentification JWT
Si les clés SSL ne sont pas présentes dans `config/jwt/`, générez-les avec :
```bash
php bin/console lexik:jwt:generate-keypair
```
Assurez-vous que `JWT_PASSPHRASE` est bien définie dans `.env` ou `.env.local`.

### 4. Lancer le serveur local
```bash
symfony serve
```
Ou avec le serveur interne de PHP :
```bash
php -S 127.0.0.1:8000 -t public
```

---

## Comptes de test (Fixtures)

| Rôle | Email | Mot de passe | Droits |
| :--- | :--- | :--- | :--- |
| **`ROLE_ADMIN`** | `admin@f1-api.local` | `Admin1234!` | Accès complet + distribution d'infractions (`POST /api/infractions`) |
| **`ROLE_USER`** | `steward@f1-api.local` | `User1234!` | Lecture et gestion des écuries/pilotes (pas de création d'infraction) |

---

## Documentation de l'API

Toutes les routes échangent des données au format **JSON** et renvoient les codes HTTP appropriés (`200`, `201`, `400`, `401`, `403`, `404`, `422`).
Sauf `/api/login`, **toutes les routes `/api/*` sont protégées par JWT** et nécessitent l'en-tête :
```http
Authorization: Bearer <TOKEN_JWT>
```

### 1. Connexion (JWT)
- **URL :** `POST /api/login`
- **Body JSON :**
  ```json
  {
    "email": "admin@f1-api.local",
    "password": "Admin1234!"
  }
  ```
- **Réponse (`200 OK`) :**
  ```json
  {
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9..."
  }
  ```

### 2. Lister les pilotes titulaires de la saison
- **URL :** `GET /api/pilotes/titulaires`
- **Description :** Retourne uniquement les pilotes ayant le statut `titulaire`, accompagnés de leur écurie associée.

### 3. Modifier les pilotes d'une écurie
- **URL :** `PUT` ou `PATCH /api/ecuries/{id}/pilotes` (`id` doit être un entier)
- **Règles métier :** Maximum **3 pilotes** par écurie et maximum **2 titulaires**. Un pilote suspendu (`< 1` point) ne peut pas être nommé titulaire.
- **Body JSON :**
  ```json
  {
    "pilotes": [
      { "id": 1, "statut": "titulaire" },
      { "id": 2, "statut": "titulaire" },
      { "id": 3, "statut": "reserviste" }
    ]
  }
  ```

### 4. Infliger une amende et/ou une pénalité (`ROLE_ADMIN` uniquement)
- **URL :** `POST /api/infractions`
- **Règles métier :**
  - Réservé aux utilisateurs ayant le rôle **`ROLE_ADMIN`** (`403 Forbidden` sinon).
  - Doit concerner un pilote (`piloteId`) **ou** une écurie (`ecurieId`).
  - Maximum **12 points** d'infraction (`penalitePoints`).
  - Déclenche automatiquement `InfractionService` : si un pilote descend à **moins de 1 point** sur sa licence, son statut passe automatiquement à **`suspendu`**.
- **Body JSON (exemple sur un pilote) :**
  ```json
  {
    "nomCourse": "Grand Prix de Spa",
    "description": "Dépassement sous drapeau jaune",
    "amendeEuros": 2500,
    "penalitePoints": 3,
    "piloteId": 1
  }
  ```

### 5. Lister les infractions (avec filtres)
- **URL :** `GET /api/infractions`
- **Paramètres de requête optionnels (combinables) :**
  - `ecurieId` (entier) : filtre par identifiant d'écurie
  - `piloteId` (entier) : filtre par identifiant de pilote
  - `date` (`YYYY-MM-DD`) : filtre par date de l'infraction
- **Exemple :**
  ```http
  GET /api/infractions?piloteId=1&date=2026-05-24
  ```

---

## Règles métier implémentées
- **Écurie** : nom unique (3 à 100 car.), marque de moteur (3 à 100 car.), max 3 pilotes dont max 2 titulaires.
- **Pilote** : prénom (3 à 50 car.), nom (3 à 150 car.), 12 points par défaut, date de début en F1, écurie obligatoire.
- **Infraction** : nom de la course, description datée, amende en euros et/ou pénalité en points (max 12 points), liée à un pilote ou une écurie.
- **Service de suspension** : déclenché à chaque ajout d'infraction (`src/Service/InfractionService.php`). Passe le pilote en `suspendu` si `pointsLicence < 1`.
- **Sécurité & Logs** : aucune donnée sensible retournée par l'API ; suivi des événements métier dans `var/log/dev.log`.

---

## Arborescence principale
- `src/Entity/` — Entités Doctrine (`Ecurie`, `Pilote`, `Infraction`, `User`)
- `src/Controller/` — Contrôleurs REST (`EcuriePiloteController`, `InfractionController`)
- `src/Service/` — Logique métier (`InfractionService`)
- `src/DataFixtures/` — Données de test (`AppFixtures`)
- `var/data.db` — Base SQLite prête à l'emploi