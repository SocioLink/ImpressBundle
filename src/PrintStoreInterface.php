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
	 * Description: Contrat du journal d'impression : l'application fournit le prochain numéro d'exemplaire et écrit la ligne dans sa table.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	use Symfony\Component\Uid\Uuid;
	use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

	/**
	 * Seul point à écrire dans chaque application : le bundle ne connaît ni la table, ni les colonnes. Les deux méthodes sont appelées
	 * sous le verrou du document, dans la transaction ouverte par PrintJournal : l'implémentation utilise la même connexion Doctrine et
	 * n'ouvre ni ne valide de transaction. La table porte une contrainte d'unicité (périmètre, type, référence, exemplaire).
	 */
	interface PrintStoreInterface {
		/**
		 * Numéro du prochain exemplaire : le plus grand déjà imprimé plus un, 1 pour la première impression.
		 *
		 * @param Uuid   $scope        Périmètre du document
		 * @param string $documentType Type du document
		 * @param string $reference    Référence du document
		 */
		public function nextCopyNumber(Uuid $scope, string $documentType, string $reference): int;

		/**
		 * Inscrit la ligne au journal, tout de suite (DBAL, sans attendre un flush).
		 *
		 * @param PrintEntry $entry Ligne à inscrire
		 *
		 * @throws UniqueConstraintViolationException Numéro d'exemplaire déjà pris : l'impression est reprise avec le suivant
		 */
		public function add(PrintEntry $entry): void;
	}
