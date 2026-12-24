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
	 * Description: Test de l'empreinte du contenu : stable quel que soit l'ordre des clés, sensible à toute donnée, SHA-256 hexadécimal.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle\Tests\Unit;

	use PHPUnit\Framework\TestCase;
	use SocioLink\ImpressBundle\Fingerprint;

	/**
	 * L'empreinte est reprise dans le code QR d'un reçu : elle doit être la même pour tous les exemplaires d'un même contenu.
	 */
	final class FingerprintTest extends TestCase {
		/** Même contenu, clés dans un autre ordre (à tous les niveaux) : même empreinte ; 64 caractères hexadécimaux. */
		public function testStableWhateverTheKeyOrder(): void {
			$a = ['school' => 'Mwangaza', 'lines' => [['label' => 'Minerval', 'amount' => '10'], ['label' => 'Bus', 'amount' => '5']], 'total' => '15'];
			$b = ['total' => '15', 'lines' => [['amount' => '10', 'label' => 'Minerval'], ['amount' => '5', 'label' => 'Bus']], 'school' => 'Mwangaza'];

			self::assertSame(Fingerprint::of($a), Fingerprint::of($b));
			self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', Fingerprint::of($a));
		}

		/** Un montant changé, ou l'ordre des lignes inversé, change l'empreinte. */
		public function testAnyChangeChangesTheFingerprint(): void {
			$base = ['lines' => ['a', 'b'], 'total' => '15'];

			self::assertNotSame(Fingerprint::of($base), Fingerprint::of(['lines' => ['a', 'b'], 'total' => '16']));
			self::assertNotSame(Fingerprint::of($base), Fingerprint::of(['lines' => ['b', 'a'], 'total' => '15']));
		}
	}
