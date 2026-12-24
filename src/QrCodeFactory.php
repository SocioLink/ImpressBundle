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
	 * Creation Date: 15/12/2026 06:10
	 *
	 * Description: Génération du code QR d'un document : un SVG net à toute taille, rendu en URI de données pour que WeasyPrint le lise sans fichier ni requête réseau.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	use Endroid\QrCode\QrCode;
	use Endroid\QrCode\Writer\SvgWriter;
	use Endroid\QrCode\ErrorCorrectionLevel;
	use Endroid\QrCode\RoundBlockSizeMode;

	/**
	 * SVG plutôt que PNG : net sur papier comme sur imprimante thermique. Marge nulle : la zone de silence est réservée par la mise en page.
	 * Correction M (15 %) : lisible même froissé, sans trop densifier le code. Le QR est produit en interne : aucune route ne le sert.
	 */
	final class QrCodeFactory {
		/**
		 * @param string $text Texte à encoder (jeton, référence et empreinte…)
		 *
		 * @return string URI de données « data:image/svg+xml;base64,… » à poser dans un attribut src
		 */
		public function dataUri(string $text): string {
			$code = new QrCode(data: $text, errorCorrectionLevel: ErrorCorrectionLevel::Medium, size: 300, margin: 0, roundBlockSizeMode: RoundBlockSizeMode::Margin);
			$svg  = (new SvgWriter())->write($code, options: [SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true])->getString();

			return 'data:image/svg+xml;base64,' . base64_encode($svg);
		}
	}
