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
	 * Description: Résultat d'une impression : le PDF, son empreinte, le numéro d'exemplaire (avec l'indication de duplicata) et la ligne du journal.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	use Symfony\Component\Uid\Uuid;
	use Symfony\Component\String\Slugger\AsciiSlugger;

	/**
	 * Ce que rend Impress::print() : le contenu du PDF et de quoi le décrire dans la réponse HTTP.
	 */
	final readonly class ImpressResult {
		/**
		 * @param string $pdf         Contenu du fichier PDF
		 * @param string $pdfHash     Empreinte SHA-256 du PDF (64 caractères hexadécimaux)
		 * @param string $contentHash Empreinte SHA-256 des données imprimées
		 * @param int    $copy        Numéro de l'exemplaire (1 = original)
		 * @param Uuid   $log         Identifiant de la ligne du journal
		 * @param string $filename    Nom de fichier sûr (ASCII, sans espace)
		 */
		public function __construct(
			public string $pdf,
			public string $pdfHash,
			public string $contentHash,
			public int    $copy,
			public Uuid   $log,
			public string $filename,
		) {}

		/**
		 * @return bool Vrai pour un duplicata (exemplaire 2 et suivants)
		 */
		public function isDuplicate(): bool {
			return $this->copy >= 2;
		}

		/**
		 * Nom de fichier sûr « <titre>-<référence>.pdf » : ASCII, sans accent ni espace.
		 *
		 * @param string $title     Titre du document
		 * @param string $reference Référence du document
		 *
		 * @return string Nom de fichier
		 */
		public static function filenameOf(string $title, string $reference): string {
			$slugger = new AsciiSlugger('fr');
			$name    = $slugger->slug($title)->lower()->toString();
			$suffix  = $slugger->slug($reference)->toString();

			return ($name !== '' ? $name : 'document') . ($suffix !== '' ? '-' . $suffix : '') . '.pdf';
		}
	}
