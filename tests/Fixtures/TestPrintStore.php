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
	 * Creation Date: 24/12/2026 04:50
	 *
	 * Description: Journal d'impression de test : une table PostgreSQL, écrite par DBAL comme le ferait une application.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle\Tests\Fixtures;

	use Doctrine\DBAL\Connection;
	use Symfony\Component\Uid\Uuid;
	use SocioLink\ImpressBundle\PrintEntry;
	use SocioLink\ImpressBundle\PrintStoreInterface;

	/**
	 * Sert aussi d'exemple d'implémentation (README).
	 */
	final readonly class TestPrintStore implements PrintStoreInterface {
		/** Table du journal de test */
		public const string TABLE = 'impress_test_log';

		/**
		 * @param Connection $connection Connexion partagée avec PrintJournal
		 */
		public function __construct(private Connection $connection) {}

		/** {@inheritDoc} */
		public function nextCopyNumber(Uuid $scope, string $documentType, string $reference): int {
			return 1 + (int)$this->connection->fetchOne('SELECT MAX(copy_number) FROM ' . self::TABLE . ' WHERE scope = ? AND document_type = ? AND reference = ?', [$scope->toRfc4122(), $documentType, $reference]);
		}

		/** {@inheritDoc} */
		public function add(PrintEntry $entry): void {
			$this->connection->insert(self::TABLE, [
				'id'            => $entry->id->toRfc4122(),
				'scope'         => $entry->scope->toRfc4122(),
				'document_type' => $entry->documentType,
				'reference'     => $entry->reference,
				'copy_number'   => $entry->copyNumber,
				'pdf_hash'      => $entry->pdfHash,
			]);
		}
	}
