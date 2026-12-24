# Journal des modifications

## [Non publié]

## [1.0.0] — 2026-12-24

### Ajouté

- Service `Impress`, repris de SchooLink School : rendu Twig puis WeasyPrint, rouleaux ajustés, numéro d'exemplaire sous verrou PostgreSQL, mention
  DUPLICATA, empreintes, code QR, montant en lettres, images distantes incrustées.
- `PaperFormat`, `PrintEntry` et `PrintStoreInterface` : le format et le journal ne dépendent plus d'aucune entité d'application.
- Configuration `sociolink_impress` (binaire et délai de WeasyPrint), squelette `@SocioLinkImpress/layout.html.twig`, tests et analyse statique.

### Modifié

- Licence : la licence MIT créée avec le dépôt est remplacée par une licence propriétaire gratuite (SocioLINK SAS, auteur Xavier KONGOLO).
