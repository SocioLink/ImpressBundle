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
	 * Description: Lecture d'une image distante (photo, logo) pour l'incruster dans un document : téléchargée par PHP avec délai et taille bornés, jamais par WeasyPrint.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	use Throwable;
	use Psr\Log\LoggerInterface;
	use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
	use Symfony\Contracts\HttpClient\HttpClientInterface;

	/**
	 * Pourquoi PHP et non WeasyPrint : WeasyPrint télécharge sans limite de taille ni de délai, et une image introuvable ralentit tout le
	 * rendu. Ici le délai est de TIMEOUT secondes, la taille de MAX_BYTES, le type est contrôlé sur le contenu (pas sur l'en-tête), les
	 * adresses de réseau privé sont refusées (NoPrivateNetworkHttpClient) et toute panne donne null : le document s'imprime alors avec un
	 * emplacement vide au lieu d'échouer.
	 */
	class RemoteImage {
		/** Délai maximal du téléchargement, en secondes */
		public const float TIMEOUT = 3.0;

		/** Taille maximale de l'image, en octets (1,5 Mo) */
		public const int MAX_BYTES = 1_572_864;

		/** Types d'image admis, lus sur le contenu */
		private const array TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

		private HttpClientInterface $http;

		/**
		 * @param HttpClientInterface $http   Client HTTP
		 * @param LoggerInterface     $logger Journal applicatif
		 */
		public function __construct(HttpClientInterface $http, private readonly LoggerInterface $logger) {
			$this->http = new NoPrivateNetworkHttpClient($http);
		}

		/**
		 * Télécharge l'image et la rend en URI de données.
		 *
		 * @param string|null $url Adresse de l'image (https ou http), ou null
		 *
		 * @return string|null URI de données « data:image/jpeg;base64,… », ou null sans adresse, sur toute panne et pour un contenu qui n'est pas une image admise
		 */
		public function dataUri(string|null $url): string|null {
			if ($url === null || !preg_match('#^https?://#i', $url)) {
				return null;
			}

			try {
				$response = $this->http->request('GET', $url, [
					'timeout' => self::TIMEOUT, 'max_duration' => self::TIMEOUT * 2, 'max_redirects' => 2,
					'on_progress' => static function (int $downloaded): void {
						if ($downloaded > self::MAX_BYTES) {
							throw new \RuntimeException('Image trop grande.');
						}
					},
				]);
				if ($response->getStatusCode() !== 200) {
					return null;
				}
				$content = $response->getContent();
				$type    = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content);

				return in_array($type, self::TYPES, true) ? 'data:' . $type . ';base64,' . base64_encode($content) : null;
			}
			catch (Throwable $exception) {
				$this->logger->warning('Image distante non incrustée : le document s\'imprime sans elle.', ['url' => $url, 'exception' => $exception]);

				return null;
			}
		}
	}
