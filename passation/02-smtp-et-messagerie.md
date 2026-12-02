# Messagerie et SMTP

## Ce qui a été trouvé

Dans les `.env` locaux disponibles, le mailer est configuré en **log** (pas d’envoi SMTP réel) :

```
MAIL_MAILER=log
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"
```

Fichiers sources :
- `copies/env.local.sia-main`
- `copies/env.local.sia-main-original`
- `copies/env.example`
- `copies/config-mail.php` (`config/mail.php`)

## SMTP production

**Non trouvé.**  
Aucun host SMTP réel, aucun identifiant / mot de passe messagerie de production dans le dépôt.

Si la production envoie des mails, ces paramètres sont sur le serveur (`.env` prod) et n’étaient pas présents localement.
