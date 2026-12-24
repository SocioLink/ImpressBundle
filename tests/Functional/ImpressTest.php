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
	 * Description: Tests du bundle dans un vrai noyau Symfony : gabarit, duplicata, code QR, puis PDF WeasyPrint, journal et verrou PostgreSQL quand ils sont disponibles.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle\Tests\Functional;

	use RuntimeException;
	use Doctrine\DBAL\Connection;
	use PHPUnit\Framework\TestCase;
	use Symfony\Component\Uid\Uuid;
	use Doctrine\DBAL\DriverManager;
	use SocioLink\ImpressBundle\Impress;
	use SocioLink\ImpressBundle\PdfProbe;
	use SocioLink\ImpressBundle\PaperFormat;
	use SocioLink\ImpressBundle\PdfRenderer;
	use SocioLink\ImpressBundle\PrintJournal;
	use SocioLink\ImpressBundle\ImpressRequest;
	use SocioLink\ImpressBundle\ImpressException;
	use Symfony\Component\Process\ExecutableFinder;
	use SocioLink\ImpressBundle\Tests\Fixtures\TestKernel;
	use SocioLink\ImpressBundle\Tests\Fixtures\TestPrintStore;

	/**
	 * Les tests du PDF demandent le binaire weasyprint, ceux du journal une base PostgreSQL jetable (IMPRESS_TEST_DSN) : ils sont ignorés,
	 * et le disent, quand l'un manque. Le reste passe partout.
	 */
	final class ImpressTest extends TestCase {
		private TestKernel $kernel;

		/** Démarre le noyau de test. */
		protected function setUp(): void {
			$this->kernel = new TestKernel('test', true);
			$this->kernel->boot();
		}

		/** Arrête le noyau et rend les gestionnaires d'erreurs à PHPUnit. */
		protected function tearDown(): void {
			$this->kernel->shutdown();
			restore_exception_handler();
		}

		/** Le gabarit hérite du squelette ; l'original n'a pas de mention, le deuxième exemplaire porte DUPLICATA. */
		public function testHtmlOriginalAndDuplicate(): void {
			$original  = $this->renderer()->html($this->request(new PaperFormat('A4', '210.00', '297.00', '10.50')), 1, 'abc');
			$duplicate = $this->renderer()->html($this->request(new PaperFormat('A4', '210.00', '297.00')), 2, 'abc');

			self::assertStringContainsString('size: 210mm 297mm; margin: 10.5mm 0mm 0mm 0mm;', $original);
			self::assertStringContainsString('data:image/svg+xml;base64,', $original);
			self::assertStringNotContainsString('DUPLICATA', $original);
			self::assertStringContainsString('DUPLICATA', $duplicate);
			self::assertStringContainsString('<div class="impress-watermark">', $duplicate);
		}

		/** Un rouleau n'a pas de filigrane : le papier thermique ne rend pas le gris. */
		public function testRollHasNoWatermark(): void {
			$html = $this->renderer()->html($this->request(new PaperFormat('POS80', '80')), 2, 'abc', 120.5);

			self::assertStringContainsString('size: 80mm 120.5mm', $html);
			self::assertStringNotContainsString('<div class="impress-watermark">', $html);
		}

		/** Une feuille et un rouleau : une page ; le rouleau est ajusté sur son texte, plus haut quand il a plus de lignes. */
		public function testPdf(): void {
			$this->needsWeasyPrint();
			$roll  = new PaperFormat('POS80', '80', null, '3', '3', '3', '3');
			$short = $this->renderer()->pdf($this->request($roll, 2), 1, 'abc');
			$long  = $this->renderer()->pdf($this->request($roll, 60), 1, 'abc');

			self::assertSame(1, (new PdfProbe())->inspect($this->renderer()->pdf($this->request(new PaperFormat('A4', '210', '297')), 1, 'abc'))['pages'] ?? 0);
			self::assertSame(1, (new PdfProbe())->inspect($short)['pages'] ?? 0);
			self::assertSame(1, (new PdfProbe())->inspect($long)['pages'] ?? 0);
			self::assertGreaterThan((new PdfProbe())->inspect($short)['bottom'] ?? 0.0, (new PdfProbe())->inspect($long)['bottom'] ?? 0.0);
		}

		/** Impression complète : original puis duplicata, empreinte du contenu stable, une ligne au journal par exemplaire. */
		public function testPrintTwice(): void {
			$this->needsWeasyPrint();
			$connection = $this->database();
			$impress    = $this->kernel->getContainer()->get('test.impress');
			self::assertInstanceOf(Impress::class, $impress);
			$request = $this->request(new PaperFormat('A4', '210', '297'));
			$first   = $impress->print($request);
			$second  = $impress->print($request);

			self::assertSame([1, 2], [$first->copy, $second->copy]);
			self::assertFalse($first->isDuplicate());
			self::assertTrue($second->isDuplicate());
			self::assertSame($first->contentHash, $second->contentHash);
			self::assertSame(hash('sha256', $second->pdf), $second->pdfHash);
			self::assertSame('ticket-R-1.pdf', $first->filename);
			self::assertSame(2, (int)$connection->fetchOne('SELECT COUNT(*) FROM ' . TestPrintStore::TABLE));
		}

		/** Un rendu en échec ne laisse ni ligne, ni trou dans la numérotation. */
		public function testFailedRenderLeavesNothing(): void {
			$connection = $this->database();
			$journal    = $this->journal($connection);
			$request    = $this->request(new PaperFormat('A4', '210', '297'));

			try {
				$journal->record($request, 'abc', static fn(int $copy): string => throw new RuntimeException('panne'));
				self::fail('La panne devait remonter.');
			}
			catch (RuntimeException $exception) {
				self::assertSame('panne', $exception->getMessage());
			}

			self::assertFalse($connection->isTransactionActive());
			self::assertSame(1, $journal->record($request, 'abc', static fn(int $copy): string => 'pdf')['copy']);
		}

		/** Pendant le rendu, une autre connexion ne peut pas prendre le verrou du même document, mais prend celui d'un autre. */
		public function testDocumentIsLockedWhileRendering(): void {
			$connection = $this->database();
			$other      = DriverManager::getConnection($connection->getParams());
			$request    = $this->request(new PaperFormat('A4', '210', '297'));
			$try        = static fn(string $reference): bool => (bool)$other->fetchOne('SELECT pg_try_advisory_xact_lock(hashtextextended(?, 0))', [PrintJournal::lockName($request->scope, 'ticket', $reference)]);

			$this->journal($connection)->record($request, 'abc', static function (int $copy) use ($try): string {
				self::assertFalse($try('R-1'));
				self::assertTrue($try('R-2'));

				return 'pdf';
			});
			self::assertTrue($try('R-1'));
		}

		/** Un numéro déjà pris dans la transaction de l'appelant ne peut pas être repris : 409. */
		public function testConflictInsideCallerTransaction(): void {
			$connection = $this->database();
			$request    = $this->request(new PaperFormat('A4', '210', '297'));
			$connection->beginTransaction();

			try {
				$this->journal($connection)->record($request, 'abc', static function (int $copy) use ($connection, $request): string {
					$connection->insert(TestPrintStore::TABLE, ['id' => (string)Uuid::v7(), 'scope' => (string)$request->scope, 'document_type' => 'ticket', 'reference' => 'R-1', 'copy_number' => $copy, 'pdf_hash' => 'x']);

					return 'pdf';
				});
				self::fail('Le conflit devait remonter.');
			}
			catch (ImpressException $exception) {
				self::assertSame(409, $exception->getStatusCode());
			}
			finally {
				$connection->rollBack();
			}
		}

		/** Service de rendu du conteneur. */
		private function renderer(): PdfRenderer {
			$renderer = $this->kernel->getContainer()->get('test.renderer');
			self::assertInstanceOf(PdfRenderer::class, $renderer);

			return $renderer;
		}

		/**
		 * @param PaperFormat $format Papier
		 * @param int         $lines  Nombre de lignes du ticket
		 */
		private function request(PaperFormat $format, int $lines = 3): ImpressRequest {
			$scope = Uuid::fromString('0199a3c2-7f1e-7c1a-9d3e-2b5f8a6c4d10');

			return new ImpressRequest('ticket', 'R-1', $scope, $scope, $format, 'ticket.html.twig', ['lines' => array_map(static fn(int $line): string => 'Ligne ' . $line, range(1, $lines))], 'R-1:' . ImpressRequest::FINGERPRINT_MARK, title: 'Ticket');
		}

		/** Journal branché sur la connexion du test. */
		private function journal(Connection $connection): PrintJournal {
			return new PrintJournal($connection, new TestPrintStore($connection), new \Psr\Log\NullLogger());
		}

		/** Connexion PostgreSQL du noyau, avec une table de journal neuve ; test ignoré sans base. */
		private function database(): Connection {
			if (!getenv('IMPRESS_TEST_DSN')) {
				self::markTestSkipped('IMPRESS_TEST_DSN absent : pas de base PostgreSQL jetable.');
			}
			$connection = $this->kernel->getContainer()->get('doctrine.dbal.default_connection');
			self::assertInstanceOf(Connection::class, $connection);
			$connection->executeStatement('DROP TABLE IF EXISTS ' . TestPrintStore::TABLE);
			$connection->executeStatement('CREATE TABLE ' . TestPrintStore::TABLE . ' (id UUID PRIMARY KEY, scope UUID NOT NULL, document_type VARCHAR(30) NOT NULL, reference VARCHAR(100) NOT NULL, copy_number INT NOT NULL, pdf_hash VARCHAR(64) NOT NULL, UNIQUE (scope, document_type, reference, copy_number))');

			return $connection;
		}

		/** Ignore le test sans le binaire WeasyPrint. */
		private function needsWeasyPrint(): void {
			if ((new ExecutableFinder())->find('weasyprint') === null) {
				self::markTestSkipped('Binaire weasyprint absent.');
			}
		}
	}
