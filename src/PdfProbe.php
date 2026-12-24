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
	 * Creation Date: 15/12/2026 06:20
	 *
	 * Description: Sonde de mise en page d'un PDF produit par WeasyPrint : nombre de pages et position du dernier texte de la première page, pour ajuster la hauteur d'un rouleau sur son contenu.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	/**
	 * Lit un PDF de WeasyPrint pour en mesurer la mise en page, sans bibliothèque PDF. Pourquoi : WeasyPrint n'a pas de hauteur de page
	 * automatique ; pour un rouleau on rend une première fois sur une page très haute, on lit où s'arrête le dernier texte, puis on rend à
	 * la hauteur exacte.
	 *
	 * Méthode : chaque page est un flux de contenu compressé (Flate) qui commence par la matrice de retournement « 1 0 0 -1 0 H cm » ;
	 * chaque texte y est posé par « 1 0 0 -1 x y Tm », suivi de « /Police taille Tf » quand la police change, y étant la ligne de base en
	 * pixels CSS. Un PDF qui ne suit pas ce format donne null : l'appelant refuse alors de deviner la hauteur.
	 */
	final class PdfProbe {
		/** Part de la taille de police entre la ligne de base et le bas de la ligne de texte (descendantes) */
		private const float BELOW_BASELINE = 0.35;

		/**
		 * Mesure un PDF.
		 *
		 * @param string $pdf Contenu du PDF
		 *
		 * @return array{pages: int, bottom: float}|null Nombre de pages et bas du dernier texte de la première page, en pixels CSS ; null si le PDF est illisible
		 */
		public function inspect(string $pdf): array|null {
			if (!str_starts_with($pdf, '%PDF-')) {
				return null;
			}

			$pages  = 0;
			$bottom = null;
			$offset = 0;

			/* Parcours par positions plutôt que par expression régulière : un flux d'image ou de police est long et ferait échouer le moteur de regex */
			while (($marker = strpos($pdf, "stream\n", $offset)) !== false) {
				$start  = $marker + 7;
				$end    = strpos($pdf, "\nendstream", $start);
				$offset = $start;

				/* « endstream\n » contient « stream\n » : on l'écarte (le caractère qui précède est alors le « d » de « end ») */
				if ($pdf[$marker - 1] === 'd' || $end === false) {
					continue;
				}

				$raw     = substr($pdf, $start, $end - $start);
				$content = @gzuncompress($raw) ?: $raw;
				$offset  = $end;

				/* Les autres flux (polices, images) ne commencent pas par la matrice de retournement de la page */
				if (preg_match('/\A1 0 0 -1 0 [\d.]+ cm\n/', $content) !== 1) {
					continue;
				}

				$pages++;
				/* Seule la première page sert de mesure : un rouleau qui en compte plusieurs est de toute façon trop court */
				if ($pages === 1) {
					$bottom = $this->lowestText($content);
				}
			}

			return $pages === 0 || $bottom === null ? null : ['pages' => $pages, 'bottom' => $bottom];
		}

		/**
		 * Bas du texte le plus bas d'un flux de contenu : ligne de base la plus basse plus BELOW_BASELINE fois sa taille de police.
		 *
		 * @param string $content Flux de contenu décompressé d'une page
		 *
		 * @return float|null Position en pixels CSS, null s'il n'y a aucun texte
		 */
		private function lowestText(string $content): float|null {
			if (preg_match_all('/^1 0 0 -1 [-\d.]+ ([-\d.]+) Tm$(?:\n\/\S+ ([\d.]+) Tf$)?/m', $content, $texts, PREG_SET_ORDER) < 1) {
				return null;
			}

			$bottom = null;
			$size   = 0.0;
			foreach ($texts as $text) {
				$size   = isset($text[2]) ? (float)$text[2] : $size;
				$bottom = max($bottom ?? 0.0, (float)$text[1] + self::BELOW_BASELINE * $size);
			}

			return $bottom;
		}
	}
