# URLs et accès

## URL de production (application / back-office)

| Type | URL | Source |
|------|-----|--------|
| Application admin XBTP | `https://xbtp-pro.com` | Usage live (ex. fiche cotation `https://xbtp-pro.com/demande-cotations/66`), nom d’app `APP_NAME=xbtp-pro` |
| Site vitrine distinct | — | **Non trouvé** dans le dépôt |

Connexion applicative : écran login Laravel de l’application (pas de portail séparé trouvé par rôle avec URL différente).  
Les droits se gèrent ensuite par **rôle / permissions** dans l’app (un seul point d’entrée web).

## Back-office / comptes administrateur

### Comptes production (mots de passe réels)

**Non trouvés** dans le dépôt ni dans les `.env` locaux.  
Aucun fichier de passation préalable, aucun `.env.production`, aucun mot de passe admin prod versionné.

À récupérer auprès de l’équipe / de l’hébergeur / via la base `users` en production.

### Comptes présents dans le code (seeder de démo uniquement)

Source : `database/seeders/UserSeeder.php` (copie : `copies/UserSeeder.php`).

> Attention : ce sont des comptes de **seed / démo**. Ils ne confirment pas les accès production. Mot de passe seedé pour tous : `password123`.

| Rôle | Email | Mot de passe (seeder) |
|------|-------|------------------------|
| admin | `admin@sia.com` | `password123` |
| chef_projet | `jean.kouassi@sia.com` | `password123` |
| conducteur_travaux | `marie.traore@sia.com` | `password123` |
| chef_chantier | `ibrahim.diabate@sia.com` | `password123` |
| comptable | `fatou.bamba@sia.com` | `password123` |
| acheteur | `seydou.ouattara@sia.com` | `password123` |
| controleur_gestion | `aminata.kone@sia.com` | `password123` |
| secretaire | `akissi.yao@sia.com` | `password123` |
| employe | `moussa.doumbia@sia.com` | `password123` |
| employe (inactif) | `adama.sanogo@sia.com` | `password123` |

Référence démo PDF : `admin@sia.com` / `password123` (mentionné aussi dans `PdfDemoSeeder`).

## Accès technique dépôt

| Élément | Valeur |
|---------|--------|
| Remote Git trouvé | `origin` → `https://github.com/jeanseri18/siav2.git` |
| Branche courante au moment de la passation | `main` |
