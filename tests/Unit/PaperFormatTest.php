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
	 * Description: Tests du format de papier : rouleau, mesures refusées.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle\Tests\Unit;

	use InvalidArgumentException;
	use PHPUnit\Framework\TestCase;
	use SocioLink\ImpressBundle\PaperFormat;
	use PHPUnit\Framework\Attributes\DataProvider;

	/**
	 * Un format faux donnerait un PDF illisible : il est refusé à la construction.
	 */
	final class PaperFormatTest extends TestCase {
		/** Sans hauteur, le papier est un rouleau. */
		public function testRoll(): void {
			self::assertTrue((new PaperFormat('POS80', '80.00'))->isRoll());
			self::assertFalse((new PaperFormat('A4', '210', '297'))->isRoll());
		}

		/**
		 * @return iterable<string, array{0: string, 1: string|null, 2: string}> Largeur, hauteur, marge haute
		 */
		public static function invalid(): iterable {
			yield 'largeur nulle'    => ['0', '297', '0'];
			yield 'hauteur nulle'    => ['210', '0.00', '0'];
			yield 'marge négative'   => ['210', '297', '-1'];
			yield 'texte'            => ['large', '297', '0'];
			yield 'injection de CSS' => ['210mm; }', null, '0'];
		}

		#[DataProvider('invalid')]
		public function testInvalid(string $width, string|null $height, string $top): void {
			$this->expectException(InvalidArgumentException::class);
			new PaperFormat('X', $width, $height, $top);
		}
	}
