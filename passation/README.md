# Passation XBTP / SIA (production)

Dossier de passation constitué **uniquement à partir des éléments trouvés** dans le dépôt et l’environnement local de développement.  
Rien n’a été inventé. Les rubriques absentes sont marquées **Non trouvé**.

Date de constitution : 2026-12-02  
Projet : application web Laravel `xbtp-pro` (dépôt `siav2`)  
Remote Git : `https://github.com/jeanseri18/siav2.git`

## Contenu

| Fichier | Contenu |
|--------|---------|
| `01-urls-et-acces.md` | URL connue + comptes issus du seeder (pas les mots de passe prod confirmés) |
| `02-smtp-et-messagerie.md` | Paramètres mail trouvés (mailer `log` en local) |
| `03-env-et-configuration.md` | Fichiers `.env` / configs trouvés |
| `04-mobile-signature.md` | Keystore / certificats iOS |
| `05-services-tiers.md` | Sykapay, Firebase, SMS, push, cartographie, clés API |
| `copies/` | Copies brutes des fichiers réellement présents |

## Synthèse rapide

| Élément demandé | Statut |
|-----------------|--------|
| URL de production (admin / app) | Trouvée : `https://xbtp-pro.com` |
| Site vitrine séparé | Non trouvé |
| Compte administrateur **production** (mot de passe réel) | Non trouvé dans le dépôt |
| Comptes de démo / seeder | Trouvés (`UserSeeder`) |
| `.env` production serveur | Non trouvé |
| `.env` local de développement | Trouvé (copies dans `copies/`) |
| SMTP production | Non trouvé (local = `MAIL_MAILER=log`) |
| Keystore Android + mots de passe | Non trouvé |
| Certificats iOS | Non trouvé |
| Sykapay / Firebase / push / SMS / maps API | Non trouvé |
| Julaya | Présent comme **comptes internes** en base (pas de clé API dans le code) |

## À compléter hors dépôt (côté hébergeur / client)

- `.env` réel du serveur de production
- Identifiants admin / rôles production
- Accès panneau d’hébergement / SSH / base MySQL prod
- SMTP réel si activé en prod
- Tout artefact mobile (ce dépôt est une application web Laravel, sans projet mobile)
