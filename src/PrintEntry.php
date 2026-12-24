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
	 * Creation Date: 24/12/2026 04:40
	 *
	 * Description: Ligne du journal d'impression à inscrire : document, exemplaire, format, empreintes, date et auteur.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	use DateTimeImmutable;
	use Symfony\Component\Uid\Uuid;

	/**
	 * Remise à PrintStoreInterface::add() : l'application l'écrit dans sa propre table.
	 */
	final readonly class PrintEntry {
		/**
		 * @param Uuid              $id           Identifiant de la ligne
		 * @param Uuid              $scope        Périmètre du document (l'établissement)
		 * @param string            $documentType Type du document
		 * @param string            $reference    Référence du document dans son type
		 * @param int               $copyNumber   Numéro de l'exemplaire (1 = original)
		 * @param PaperFormat       $format       Format de papier
		 * @param string            $contentHash  Empreinte SHA-256 des données imprimées
		 * @param string            $pdfHash      Empreinte SHA-256 du PDF
		 * @param DateTimeImmutable $createdAt    Date de l'impression
		 * @param Uuid              $author       Auteur de l'impression
		 */
		public function __construct(
			public Uuid              $id,
			public Uuid              $scope,
			public string            $documentType,
			public string            $reference,
			public int               $copyNumber,
			public PaperFormat       $format,
			public string            $contentHash,
			public string            $pdfHash,
			public DateTimeImmutable $createdAt,
			public Uuid              $author,
		) {}
	}
