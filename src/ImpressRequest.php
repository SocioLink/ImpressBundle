<?php

	/*
	 * Copyright (c) 2026, SocioLINK SAS.
	 * All rights reserved.
	 *
	 * This source code is proprietary and confidential.
	 * Unauthorized copying, distribution, modification, publication,
	 * or use of this source code, in whole or in part, is strictly prohibited
	 * without the prior written authorization of the copyright owner.
	 *
	 * Author: Xavier KONGOLO <xsompwe@gmail.com>
	 * Creation Date: 15/12/2026 06:00
	 *
	 * Description: Demande d'impression adressée au service Impress : le document (type, référence, données), son gabarit Twig, le format de papier, l'auteur et le périmètre (le tenant).
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	use Symfony\Component\Uid\Uuid;

	/**
	 * Tout ce qu'il faut pour imprimer un exemplaire, sans rien de propre à un domaine : le service ne connaît aucune entité de l'application.
	 */
	final readonly class ImpressRequest {
		/** Marque, dans le texte du code QR, où le service met l'empreinte du contenu (calculée après les données, avant le rendu) */
		public const string FINGERPRINT_MARK = '{fingerprint}';

		/**
		 * @param string               $documentType Type du document (card, receipt) : avec la référence et le périmètre, il porte le compteur d'exemplaires
		 * @param string               $reference    Référence du document dans son type (numéro de carte, identifiant de paiement) ; 100 caractères au plus
		 * @param Uuid                 $scope        Périmètre propriétaire du document (l'établissement) ; le compteur est propre à chaque périmètre
		 * @param Uuid                 $author       Auteur de l'impression (profil AuthLink), gardé au journal
		 * @param PaperFormat          $format       Format de papier : taille et marges
		 * @param string               $template     Gabarit Twig du document (hérite de @SocioLinkImpress/layout.html.twig)
		 * @param array<string, mixed> $data         Données du document, déjà formatées (texte, nombres, listes) : elles sont passées au gabarit sous « data » et leur empreinte SHA-256 est celle du contenu
		 * @param string|null          $qr           Texte du code QR ; FINGERPRINT_MARK y est remplacé par l'empreinte du contenu ; null : pas de code QR
		 * @param string               $locale       Langue du document (montant en lettres, mentions) ; français par défaut
		 * @param string               $title        Titre du fichier PDF (métadonnée) et base de son nom
		 */
		public function __construct(
			public string      $documentType,
			public string      $reference,
			public Uuid        $scope,
			public Uuid        $author,
			public PaperFormat $format,
			public string      $template,
			public array       $data,
			public string|null $qr = null,
			public string      $locale = 'fr',
			public string      $title = 'Document',
		) {}
	}
