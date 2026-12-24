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
	 * Creation Date: 15/12/2026 06:30
	 *
	 * Description: Service d'impression PDF commun : données, gabarit Twig et paramètres en entrée, PDF WeasyPrint en sortie, avec numéro d'exemplaire sous verrou, mention DUPLICATA et journal d'impression.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	use Throwable;

	/**
	 * Point d'entrée d'Impress. Rien de propre à un domaine ici : le périmètre est un UUID, le document un type et une référence, les
	 * données un tableau déjà formaté, le papier un PaperFormat.
	 *
	 * Déroulement : empreinte du contenu, puis, sous le verrou du document, numéro d'exemplaire, rendu du PDF (duplicata dès le
	 * deuxième), ligne du journal. Reprise de l'impression d'EasyTax avec ces corrections : formats lus en base et non énumérés en
	 * code, rendu d'un rouleau mesuré par le moteur et non estimé, journal sans lien avec un domaine, empreinte du contenu séparée de
	 * celle du PDF (le code QR est dans le PDF : son empreinte ne peut pas y figurer), pas de cache de PDF (un cache qui ne tient pas
	 * compte du numéro d'exemplaire a servi un original pour un duplicata).
	 */
	final readonly class Impress {
		/**
		 * @param PdfRenderer  $renderer Rendu HTML puis PDF
		 * @param PrintJournal $journal  Numéro d'exemplaire et journal
		 */
		public function __construct(private PdfRenderer $renderer, private PrintJournal $journal) {}

		/**
		 * Imprime un exemplaire du document.
		 *
		 * @param ImpressRequest $request Demande d'impression
		 *
		 * @return ImpressResult PDF, empreintes, numéro d'exemplaire et ligne du journal
		 *
		 * @throws ImpressException Conflit de numéro (409), rendu en échec (500)
		 */
		public function print(ImpressRequest $request): ImpressResult {
			$contentHash = Fingerprint::of($request->data);

			try {
				$result = $this->journal->record($request, $contentHash, fn(int $copy): string => $this->renderer->pdf($request, $copy, $contentHash));
			}
			catch (ImpressException $exception) {
				throw $exception;
			}
			catch (Throwable $exception) {
				throw ImpressException::renderFailed($exception);
			}

			return new ImpressResult($result['pdf'], $result['pdfHash'], $contentHash, $result['copy'], $result['log'], ImpressResult::filenameOf($request->title, $request->reference));
		}
	}
