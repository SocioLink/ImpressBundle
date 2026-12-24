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
	 * Description: Rendu PDF d'un document d'Impress : le gabarit Twig est rendu en HTML, puis WeasyPrint en fait le PDF à la taille du format ; un rouleau est ajusté sur la hauteur réelle de son texte.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	use Throwable;
	use Twig\Environment;
	use Pontedilana\PhpWeasyPrint\Pdf;

	/**
	 * html() se teste sans WeasyPrint ; pdf() appelle le binaire. Le gabarit reçoit : data (les données du document), format (le
	 * PaperFormat), duplicate et copy, reference, locale, title, qr (URI de données du code QR, ou null), pageSize et pageMargin (valeurs
	 * CSS de @page, en millimètres). Rien n'est téléchargé au rendu : les polices sont celles du système, le code QR et les images sont
	 * des URI de données.
	 *
	 * Rouleau (hauteur vide) : une première page très haute (ROLL_PROBE_MM) sert de mesure, PdfProbe lit le bas du dernier texte, et la
	 * page définitive a cette hauteur plus la marge basse. Les gabarits de rouleau finissent donc par une ligne de texte. Corrigé par
	 * rapport à une estimation de hauteur écrite à la main : la mesure est celle du moteur, pas une approximation de retours à la ligne.
	 */
	class PdfRenderer {
		/** Hauteur de la page de mesure d'un rouleau, en millimètres (1,5 m : un reçu de 300 lignes y tient) */
		public const float ROLL_PROBE_MM = 1500.0;

		/** Pixels CSS vers millimètres : un pixel CSS vaut 1/96 de pouce */
		private const float MM_PER_PX = 25.4 / 96;

		/** Rouleau : marge de sécurité ajoutée si la page ajustée déborde encore sur une seconde page, en millimètres */
		private const float ROLL_RETRY_MM = 3.0;

		/**
		 * @param Environment    $twig  Gabarits
		 * @param Pdf            $pdf   WeasyPrint
		 * @param PdfProbe       $probe Mesure d'un PDF de rouleau
		 * @param QrCodeFactory  $qr    Code QR en URI de données
		 */
		public function __construct(
			private readonly Environment   $twig,
			private readonly Pdf           $pdf,
			private readonly PdfProbe      $probe,
			private readonly QrCodeFactory $qr,
		) {}

		/**
		 * HTML du document (testable sans WeasyPrint).
		 *
		 * @param ImpressRequest $request     Demande d'impression
		 * @param int            $copy        Numéro de l'exemplaire (2 et plus : duplicata)
		 * @param string         $contentHash Empreinte du contenu (remplace la marque du texte du code QR)
		 * @param float|null     $heightMm    Hauteur imposée à la page d'un rouleau ; ignorée pour un format à hauteur fixe
		 *
		 * @return string HTML complet
		 */
		public function html(ImpressRequest $request, int $copy, string $contentHash, float|null $heightMm = null): string {
			$format = $request->format;
			$qr     = $request->qr === null ? null : $this->qr->dataUri(str_replace(ImpressRequest::FINGERPRINT_MARK, $contentHash, $request->qr));

			return $this->twig->render($request->template, [
				'data'       => $request->data,
				'format'     => $format,
				'duplicate'  => $copy >= 2,
				'copy'       => $copy,
				'reference'  => $request->reference,
				'locale'     => $request->locale,
				'title'      => $request->title,
				'qr'         => $qr,
				'pageSize'   => self::mm($format->widthMm) . 'mm ' . self::mm($format->isRoll() ? (string)($heightMm ?? self::ROLL_PROBE_MM) : (string)$format->heightMm) . 'mm',
				'pageMargin' => implode(' ', array_map(static fn(string $margin): string => self::mm($margin) . 'mm', [$format->marginTopMm, $format->marginRightMm, $format->marginBottomMm, $format->marginLeftMm])),
			]);
		}

		/**
		 * PDF du document.
		 *
		 * @param ImpressRequest $request     Demande d'impression
		 * @param int            $copy        Numéro de l'exemplaire
		 * @param string         $contentHash Empreinte du contenu
		 *
		 * @return string Contenu du PDF
		 *
		 * @throws ImpressException Un rouleau dont le PDF de mesure est illisible
		 * @throws Throwable        Panne de WeasyPrint ou erreur de gabarit
		 */
		public function pdf(ImpressRequest $request, int $copy, string $contentHash): string {
			return $request->format->isRoll() ? $this->rollPdf($request, $copy, $contentHash) : $this->pdf->getOutputFromHtml($this->html($request, $copy, $contentHash));
		}

		/**
		 * PDF d'un rouleau, page ajustée sur le texte réel : pas de blanc sous le pied, jamais de seconde page.
		 *
		 * @param ImpressRequest $request     Demande d'impression
		 * @param int            $copy        Numéro de l'exemplaire
		 * @param string         $contentHash Empreinte du contenu
		 *
		 * @return string Contenu du PDF
		 */
		private function rollPdf(ImpressRequest $request, int $copy, string $contentHash): string {
			$tall  = $this->pdf->getOutputFromHtml($this->html($request, $copy, $contentHash, self::ROLL_PROBE_MM));
			$probe = $this->probe->inspect($tall);
			if ($probe === null || $probe['pages'] !== 1) {
				throw new ImpressException(500, 'Le ticket n\'a pas pu être mesuré : le document est trop long ou son PDF illisible.');
			}

			$height = ceil(($probe['bottom'] * self::MM_PER_PX + (float)$request->format->marginBottomMm) * 10) / 10;
			$fit    = $this->pdf->getOutputFromHtml($this->html($request, $copy, $contentHash, $height));
			$check  = $this->probe->inspect($fit);

			return $check !== null && $check['pages'] === 1 ? $fit : $this->pdf->getOutputFromHtml($this->html($request, $copy, $contentHash, $height + self::ROLL_RETRY_MM));
		}

		/**
		 * Écrit une mesure décimale sans zéros inutiles : « 80.00 » devient « 80 », « 85.60 » devient « 85.6 ».
		 *
		 * @param string $value Mesure en millimètres
		 *
		 * @return string Mesure pour du CSS
		 */
		public static function mm(string $value): string {
			return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
		}
	}
