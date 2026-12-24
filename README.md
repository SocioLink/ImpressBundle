# sociolink/impress-bundle

Impression PDF commune aux applications Symfony : un gabarit Twig et des données en entrée, un PDF WeasyPrint en sortie.

- formats de papier en données (A4, A5, carte, ticket de 80 mm…) ; un **rouleau** est ajusté sur la hauteur réelle de son texte ;
- **numéro d'exemplaire** attribué sous verrou PostgreSQL ; mention **DUPLICATA** dès le deuxième ;
- empreintes SHA-256 du contenu et du PDF ; code QR vectoriel ;
- montant en toutes lettres (français, toute devise connue d'ICU) ;
- images distantes incrustées avec délai et taille bornés.

Le bundle ne connaît ni les tables, ni les documents de l'application : les gabarits, les formats et le journal restent chez elle.

## Prérequis

PHP 8.5, Symfony 8, PostgreSQL (verrou consultatif), le binaire `weasyprint` et la police DejaVu dans l'image du serveur.

## Installation

```bash
composer require sociolink/impress-bundle
```

`config/bundles.php` :

```php
Pontedilana\WeasyprintBundle\WeasyprintBundle::class  => ['all' => true],
SocioLink\ImpressBundle\SocioLinkImpressBundle::class => ['all' => true],
```

Configuration facultative, `config/packages/sociolink_impress.yaml` :

```yaml
sociolink_impress:
    binary: weasyprint   # binaire du système
    timeout: 30          # délai maximal d'un rendu, en secondes
```

## Journal d'impression

L'application implémente `PrintStoreInterface` sur sa propre table, avec une contrainte d'unicité (périmètre, type, référence, exemplaire) :

- `nextCopyNumber()` : plus grand numéro déjà imprimé, plus un ;
- `add()` : écrit la ligne tout de suite, par DBAL, sur la même connexion, sans ouvrir de transaction.

Déclarez la classe comme implémentation du contrat, sinon le conteneur ne démarre pas :

```php
#[AsAlias(PrintStoreInterface::class)]
final readonly class PrintLogStore implements PrintStoreInterface
```

`tests/Fixtures/TestPrintStore.php`, dans le dépôt, est un exemple complet.

## Imprimer

```php
$result = $impress->print(new ImpressRequest(
    documentType: 'receipt',
    reference:    $receipt->number,
    scope:        $establishmentId,
    author:       $profileId,
    format:       new PaperFormat('POS80', '80', null, '3', '3', '3', '3'),
    template:     'receipt/roll.html.twig',
    data:         $data,
    qr:           $receipt->number . ':' . ImpressRequest::FINGERPRINT_MARK,
    title:        'Reçu',
));

$result->pdf;      // contenu du fichier
$result->copy;     // 1 = original
$result->filename; // recu-<numéro>.pdf
```

Le gabarit hérite du squelette et remplit ses blocs `styles` et `body` :

```twig
{% extends '@SocioLinkImpress/layout.html.twig' %}
{% block body %}<h1>{{ data.title }}</h1>{% endblock %}
```

Variables : `data`, `format`, `copy`, `duplicate`, `reference`, `locale`, `title`, `qr`, `pageSize`, `pageMargin`. Le gabarit d'un rouleau finit par une
ligne de texte : c'est elle qui donne la hauteur.

Erreurs (`ImpressException`) : 409 quand plusieurs impressions du même document se chevauchent, 500 quand le rendu échoue.

## Tests

```bash
composer install
composer check
```

Les tests du PDF demandent `weasyprint` ; ceux du journal, une base PostgreSQL jetable :

```bash
IMPRESS_TEST_DSN="postgresql://user:password@127.0.0.1:5432/impress_test?serverVersion=18" composer test
```

Sans eux, ces tests sont signalés comme ignorés.

## Licence

Propriétaire, usage gratuit : voir [LICENSE](LICENSE).
