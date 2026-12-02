# Fichiers de configuration (.env)

## Trouvés (développement local uniquement)

| Copie | Origine | Notes |
|-------|---------|--------|
| `copies/env.local.sia-main` | `/sia-main/sia-main/.env` | `APP_ENV=local`, `APP_URL=http://localhost`, DB `siaV2` |
| `copies/env.local.sia-main-original` | `/sia-main/sia-main original/.env` | Idem local, DB `sia` |
| `copies/env.example` | `.env.example` | Modèle sans secrets |

### Points saillants (local `sia-main`)

```
APP_NAME=xbtp-pro
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=siaV2
DB_USERNAME=root
DB_PASSWORD=   (vide)
MAIL_MAILER=log
```

`APP_KEY` est présent dans les copies locales (clé de chiffrement **locale**, pas une preuve de clé production).

## `.env` production

**Non trouvé** dans le dépôt (et `.env` / `.env.production` sont ignorés par `.gitignore`).

À récupérer sur le serveur qui héberge `https://xbtp-pro.com`.

## Autres configs copiées

| Copie | Rôle |
|-------|------|
| `copies/config-app.php` | Nom d’app par défaut `xbtp-pro`, `APP_URL` |
| `copies/config-mail.php` | Drivers mail Laravel |
| `copies/config-services.php` | Services tiers Laravel (Postmark/SES/Resend/Slack) — **variables vides / non renseignées** dans les `.env` locaux |
