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
	 * Description: Point d'entrée du bundle sociolink/impress-bundle : configuration sociolink_impress, réglage de WeasyPrint et enregistrement des services.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
	use Symfony\Component\DependencyInjection\ContainerBuilder;
	use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
	use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

	/**
	 * Impression PDF commune. L'application fournit une implémentation de PrintStoreInterface (son journal) et ses gabarits, qui héritent
	 * de « @SocioLinkImpress/layout.html.twig ». Configuration facultative :
	 *
	 *     sociolink_impress:
	 *         binary: weasyprint   # binaire WeasyPrint du système
	 *         timeout: 30          # délai maximal d'un rendu, en secondes
	 */
	final class SocioLinkImpressBundle extends AbstractBundle {
		/** Alias de l'extension : racine de configuration */
		protected string $extensionAlias = 'sociolink_impress';

		/**
		 * Déclare la configuration `sociolink_impress`.
		 */
		public function configure(DefinitionConfigurator $definition): void {
			$definition->rootNode()
				->children()
					->scalarNode('binary')->defaultValue('weasyprint')->cannotBeEmpty()->info('Binaire WeasyPrint du système.')->end()
					->integerNode('timeout')->defaultValue(30)->min(1)->info('Délai maximal d\'un rendu, en secondes : le verrou du document est tenu pendant ce temps.')->end()
				->end();
		}

		/**
		 * Transmet le binaire et le délai à WeasyPrintBundle ; la configuration `weasyprint` de l'application garde la priorité.
		 */
		public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void {
			$binary  = 'weasyprint';
			$timeout = 30;
			foreach ($builder->getExtensionConfig($this->extensionAlias) as $config) {
				$binary  = $config['binary'] ?? $binary;
				$timeout = $config['timeout'] ?? $timeout;
			}

			$builder->prependExtensionConfig('weasyprint', ['process_timeout' => $timeout, 'pdf' => ['binary' => $binary]]);
		}

		/**
		 * Enregistre les services du bundle.
		 *
		 * @param array{binary: string, timeout: int} $config Configuration validée
		 */
		public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void {
			$services = $container->services()->defaults()->autowire()->autoconfigure();

			foreach ([AmountInWords::class, Impress::class, PdfProbe::class, PdfRenderer::class, PrintJournal::class, QrCodeFactory::class, RemoteImage::class] as $service) {
				$services->set($service);
			}
		}
	}
