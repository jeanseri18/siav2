# Services tiers et clés API

Recherche effectuée dans le code et les configs : **aucune clé API tierce de production n’a été trouvée**.

| Service demandé | Statut | Détail |
|-----------------|--------|--------|
| Sykapay | **Non trouvé** | Aucune occurrence dans le code / configs |
| Firebase | **Non trouvé** | Aucun fichier / config Firebase |
| Notifications push | **Non trouvé** | Pas d’intégration FCM / OneSignal / APNs trouvée |
| SMS | **Non trouvé** | Pas d’intégration SMS (Twilio, Orange, etc.) trouvée |
| Cartographie (Google Maps, etc.) | **Non trouvé** | Pas de clé Maps trouvée |
| AWS S3 (variables présentes) | Variables vides | `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET` vides dans les `.env` locaux |
| Postmark / Resend / Slack | Config Laravel vide | Voir `copies/config-services.php` + `.env` locaux |

## Julaya (présent dans l’application, sans clé API)

Julaya apparaît comme **moyen de règlement / comptes enregistrés en base** (module caisse / décomptes), pas comme un connecteur API avec secret dans le `.env`.

Fichiers / routes liés (indicatif) :
- modèle / contrôleur `CompteJulaya`
- routes `comptes_julaya.*`
- champs `compte_julaya_id` sur demandes de dépense / décomptes

Aucune clé API Julaya n’a été trouvée dans le dépôt.

## `config/services.php`

Copie : `copies/config-services.php`.  
Contient uniquement les stubs Laravel standard (Postmark, SES, Resend, Slack) alimentés par `env(...)` — non renseignés localement.
