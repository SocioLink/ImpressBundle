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
	 * Description: Format de papier d'une impression : référence, largeur, hauteur (vide pour un rouleau) et marges, en millimètres.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	use InvalidArgumentException;
	use Symfony\Component\Uid\Uuid;

	/**
	 * Valeur immuable : l'application la construit depuis ses propres données (table de formats, configuration). Les mesures sont des
	 * décimaux en texte, comme Doctrine les rend, pour ne rien perdre en virgule flottante.
	 */
	final readonly class PaperFormat {
		/**
		 * @param string      $reference      Référence du format (A4, POS80, CARD), reprise dans la classe CSS du document
		 * @param string      $widthMm        Largeur
		 * @param string|null $heightMm       Hauteur ; null pour un rouleau, ajusté sur son contenu
		 * @param string      $marginTopMm    Marge haute
		 * @param string      $marginRightMm  Marge droite
		 * @param string      $marginBottomMm Marge basse
		 * @param string      $marginLeftMm   Marge gauche
		 * @param Uuid|null   $id             Identifiant du format dans l'application, pour son journal ; null s'il n'en a pas
		 *
		 * @throws InvalidArgumentException Mesure mal formée ou papier sans surface
		 */
		public function __construct(
			public string      $reference,
			public string      $widthMm,
			public string|null $heightMm = null,
			public string      $marginTopMm = '0',
			public string      $marginRightMm = '0',
			public string      $marginBottomMm = '0',
			public string      $marginLeftMm = '0',
			public Uuid|null   $id = null,
		) {
			foreach ([$widthMm, $heightMm ?? '1', $marginTopMm, $marginRightMm, $marginBottomMm, $marginLeftMm] as $value) {
				if (preg_match('/^\d+(\.\d+)?$/', $value) !== 1) {
					throw new InvalidArgumentException('Une mesure de papier est un nombre décimal positif ou nul, en millimètres.');
				}
			}
			if ((float)$widthMm <= 0.0 || ($heightMm !== null && (float)$heightMm <= 0.0)) {
				throw new InvalidArgumentException('Un format de papier a une largeur et une hauteur strictement positives.');
			}
		}

		/**
		 * @return bool Vrai pour un rouleau (sans hauteur)
		 */
		public function isRoll(): bool {
			return $this->heightMm === null;
		}
	}
