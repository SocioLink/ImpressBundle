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
	 * Description: Erreur du service Impress : une panne de rendu, un conflit de numéro d'exemplaire ou une donnée d'impression invalide, avec le statut HTTP à répondre.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	use Throwable;
	use Symfony\Component\HttpKernel\Exception\HttpException;

	/**
	 * Porte le statut HTTP de la réponse : 409 quand le numéro d'exemplaire reste en conflit, 422 pour une donnée d'impression
	 * invalide (montant négatif, format sans surface), 500 pour un rendu en échec, 503 quand WeasyPrint n'est pas disponible.
	 */
	final class ImpressException extends HttpException {
		/**
		 * @param int                  $status   Statut HTTP
		 * @param string               $message  Message en français, montré au client
		 * @param Throwable|null       $previous Cause
		 * @param array<string,string> $headers  En-têtes de la réponse (Retry-After)
		 */
		public function __construct(int $status, string $message, Throwable|null $previous = null, array $headers = []) {
			parent::__construct($status, $message, $previous, $headers);
		}

		/**
		 * Un autre exemplaire du même document s'imprime au même moment, et les tentatives sont épuisées.
		 *
		 * @param Throwable $previous Violation d'unicité
		 */
		public static function conflict(Throwable $previous): self {
			return new self(409, 'Plusieurs impressions de ce document sont en cours : réessayez dans un instant.', $previous, ['Retry-After' => '2']);
		}

		/**
		 * Le rendu PDF a échoué.
		 *
		 * @param Throwable $previous Cause (WeasyPrint, Twig)
		 */
		public static function renderFailed(Throwable $previous): self {
			return new self(500, 'Le document n\'a pas pu être produit. Réessayez dans un instant.', $previous);
		}
	}
