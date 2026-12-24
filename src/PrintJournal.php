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
	 * Creation Date: 15/12/2026 06:30
	 *
	 * Description: Écriture du journal des impressions : attribue le numéro d'exemplaire d'un document sous verrou de base, produit le PDF et inscrit la ligne (empreintes comprises) dans une seule transaction.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	use Closure;
	use Throwable;
	use DateTimeImmutable;
	use Psr\Log\LoggerInterface;
	use Symfony\Component\Uid\Uuid;
	use Doctrine\DBAL\Connection;
	use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

	/**
	 * Anti-concurrence : le numéro d'exemplaire est propre à un document (périmètre, type, référence).
	 *   1. une transaction s'ouvre et prend un verrou consultatif PostgreSQL de transaction (pg_advisory_xact_lock) sur la clé du
	 *      document : une seconde impression du même document attend la fin de la première, puis lit le numéro suivant ; des documents
	 *      différents ne s'attendent jamais ;
	 *   2. sous le verrou, le numéro est MAX(copie) + 1 ; le PDF est produit avec ce numéro (duplicata dès le 2), la ligne est insérée,
	 *      la transaction validée : un rendu en échec ne laisse ni trou ni ligne ;
	 *   3. filet : la contrainte d'unicité (périmètre, type, référence, exemplaire) refuse tout doublon qui échapperait au verrou ; la
	 *      violation est rattrapée et l'opération reprise avec le numéro suivant, MAX_ATTEMPTS fois, puis 409.
	 * Le verrou est tenu pendant le rendu (0,3 à 1 s) : le coût est une file d'attente par document, jamais globale. Quand l'appelant a
	 * déjà une transaction ouverte (les tests), le verrou dure jusqu'à la fin de la sienne et la reprise est impossible : la violation
	 * d'unicité remonte en 409. L'écriture (PrintStoreInterface) passe par DBAL sur la même connexion : un EntityManager fermé par une violation d'unicité ne se reprendrait pas.
	 */
	final readonly class PrintJournal {
		/** Nombre maximal de tentatives avant d'abandonner (violation d'unicité répétée) */
		public const int MAX_ATTEMPTS = 5;

		/**
		 * @param Connection         $connection Connexion Doctrine
		 * @param PrintStoreInterface $store     Numéro du prochain exemplaire et écriture de la ligne, fournis par l'application
		 * @param LoggerInterface    $logger     Journal applicatif
		 */
		public function __construct(
			private Connection         $connection,
			private PrintStoreInterface $store,
			private LoggerInterface    $logger,
		) {}

		/**
		 * Nom du verrou consultatif d'un document (haché en entier 64 bits par PostgreSQL : hashtextextended). Public pour que les tests
		 * prennent le même verrou depuis une autre connexion.
		 *
		 * @param Uuid   $scope        Périmètre du document
		 * @param string $documentType Type du document
		 * @param string $reference    Référence du document
		 *
		 * @return string Nom du verrou
		 */
		public static function lockName(Uuid $scope, string $documentType, string $reference): string {
			return 'print:' . $scope->toRfc4122() . ':' . $documentType . ':' . $reference;
		}

		/**
		 * Attribue le numéro d'exemplaire, produit le PDF et inscrit la ligne du journal, dans une seule transaction.
		 *
		 * @param ImpressRequest       $request     Demande d'impression
		 * @param string               $contentHash Empreinte du contenu
		 * @param Closure(int): string $produce     Produit le PDF du numéro d'exemplaire reçu ; appelée sous le verrou
		 *
		 * @return array{copy: int, pdf: string, pdfHash: string, log: Uuid} Numéro attribué, PDF, empreinte du PDF et identifiant de la ligne inscrite
		 *
		 * @throws ImpressException 409 si les tentatives sont épuisées
		 * @throws Throwable        Toute erreur de la fonction de production, après annulation de la transaction
		 */
		public function record(ImpressRequest $request, string $contentHash, Closure $produce): array {
			$owner = !$this->connection->isTransactionActive();

			for ($attempt = 1; ; $attempt++) {
				$this->connection->beginTransaction();

				try {
					/* Verrou de transaction : libéré au COMMIT ou au ROLLBACK, jamais oublié */
					$this->connection->executeQuery('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', [self::lockName($request->scope, $request->documentType, $request->reference)]);

					$copy    = $this->store->nextCopyNumber($request->scope, $request->documentType, $request->reference);
					$pdf     = $produce($copy);
					$pdfHash = hash('sha256', $pdf);
					$id      = Uuid::v7();

					$this->store->add(new PrintEntry($id, $request->scope, $request->documentType, $request->reference, $copy, $request->format, $contentHash, $pdfHash, new DateTimeImmutable(), $request->author));

					$this->connection->commit();

					return ['copy' => $copy, 'pdf' => $pdf, 'pdfHash' => $pdfHash, 'log' => $id];
				}
				catch (UniqueConstraintViolationException $exception) {
					$this->connection->rollBack();
					$this->logger->warning('Numéro d\'exemplaire déjà pris pour ce document : nouvelle tentative.', ['reference' => $request->reference, 'attempt' => $attempt, 'exception' => $exception]);

					if (!$owner || $attempt >= self::MAX_ATTEMPTS) {
						throw ImpressException::conflict($exception);
					}
				}
				catch (Throwable $exception) {
					if ($this->connection->isTransactionActive()) {
						$this->connection->rollBack();
					}

					throw $exception;
				}
			}
		}
	}
