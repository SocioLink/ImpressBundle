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
	 * Creation Date: 15/12/2026 11:00
	 *
	 * Description: Test du montant en lettres : zéro, singulier et pluriel, vingt et un, quatre-vingts, millions ronds, décimales selon la devise, refus des montants invalides.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle\Tests\Unit;

	use InvalidArgumentException;
	use PHPUnit\Framework\TestCase;
	use PHPUnit\Framework\Attributes\DataProvider;
	use SocioLink\ImpressBundle\AmountInWords;

	/**
	 * Le nom de la devise vient d'ICU : le test fixe ce que le français imprime sur un reçu.
	 */
	final class AmountInWordsTest extends TestCase {
		/**
		 * @return iterable<string, array{0: string, 1: string, 2: string}> Montant, devise, lettres attendues
		 */
		public static function amounts(): iterable {
			yield 'zéro (singulier)'           => ['0', 'CDF', 'zéro franc congolais'];
			yield 'un (singulier)'             => ['1', 'USD', 'un dollar des États-Unis'];
			yield 'vingt et un'                => ['21', 'USD', 'vingt-et-un dollars des États-Unis'];
			yield 'quatre-vingts'              => ['80', 'EUR', 'quatre-vingts euros'];
			yield 'quatre-vingt mille'         => ['80000', 'CDF', 'quatre-vingt mille francs congolais'];
			yield 'deux cents'                 => ['200', 'USD', 'deux cents dollars des États-Unis'];
			yield 'un million rond'            => ['1000000', 'USD', 'un million de dollars des États-Unis'];
			yield 'deux millions ronds, élision' => ['2000000', 'EUR', 'deux millions d\'euros'];
			yield 'million et centimes'        => ['1234567.89', 'USD', 'un million deux cent trente-quatre mille cinq cent soixante-sept dollars des États-Unis et quatre-vingt-neuf centièmes'];
			yield 'un centième'                => ['5.01', 'USD', 'cinq dollars des États-Unis et un centième'];
			yield 'décimales nulles'           => ['12.00', 'USD', 'douze dollars des États-Unis'];
			yield 'arrondi à la devise'        => ['9.999', 'USD', 'dix dollars des États-Unis'];
			yield 'devise sans décimale'       => ['100.4', 'JPY', 'cent yens japonais'];
		}

		/**
		 * @param string $amount   Montant
		 * @param string $currency Devise
		 * @param string $expected Lettres attendues
		 */
		#[DataProvider('amounts')]
		public function testAmountInWords(string $amount, string $currency, string $expected): void {
			self::assertSame($expected, (new AmountInWords())->of($amount, $currency));
		}

		/**
		 * Un code que ICU ne connaît pas garde son code comme nom, invariable ; un montant négatif ou mal formé est refusé.
		 */
		public function testUnknownCurrencyAndInvalidAmounts(): void {
			self::assertStringEndsWith('QQQ', (new AmountInWords())->of('3', 'QQQ'));

			foreach (['-1', 'abc', '1,5', '', '1e3'] as $bad) {
				try {
					(new AmountInWords())->of($bad, 'USD');
					self::fail('Montant « ' . $bad . ' » accepté.');
				}
				catch (InvalidArgumentException) {
					self::addToAssertionCount(1);
				}
			}
		}
	}
