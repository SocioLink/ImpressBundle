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
	 * Description: Empreinte SHA-256 d'un contenu d'impression : JSON canonique (clés triées, sans espace), donc la même pour les mêmes données quel que soit l'ordre des champs.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	/**
	 * L'empreinte du contenu est reprise dans le code QR : elle se calcule avant le rendu (l'empreinte du PDF, elle, ne le peut pas : le
	 * PDF contient le code QR). Elle prouve que le papier présenté porte les données enregistrées au journal, pas qu'il est intact.
	 */
	final class Fingerprint {
		/**
		 * @param array<string, mixed> $data Données du document
		 *
		 * @return string 64 caractères hexadécimaux
		 */
		public static function of(array $data): string {
			return hash('sha256', json_encode(self::sorted($data), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION));
		}

		/**
		 * Trie récursivement les clés des tableaux associatifs ; l'ordre d'une liste compte et reste.
		 *
		 * @param mixed $value Valeur à trier
		 *
		 * @return mixed Valeur triée
		 */
		private static function sorted(mixed $value): mixed {
			if (!is_array($value)) {
				return $value;
			}
			$value = array_map(self::sorted(...), $value);
			if (!array_is_list($value)) {
				ksort($value);
			}

			return $value;
		}
	}
