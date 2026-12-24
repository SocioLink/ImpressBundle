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
	 * Creation Date: 24/12/2026 04:50
	 *
	 * Description: Noyau Symfony minimal des tests : framework, Twig, Doctrine DBAL, WeasyPrint et le bundle, avec un journal d'impression de test.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle\Tests\Fixtures;

	use Symfony\Component\HttpKernel\Kernel;
	use SocioLink\ImpressBundle\Impress;
	use SocioLink\ImpressBundle\PdfRenderer;
	use SocioLink\ImpressBundle\PrintStoreInterface;
	use SocioLink\ImpressBundle\SocioLinkImpressBundle;
	use Symfony\Bundle\TwigBundle\TwigBundle;
	use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
	use Pontedilana\WeasyprintBundle\WeasyprintBundle;
	use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
	use Symfony\Component\Config\Loader\LoaderInterface;
	use Symfony\Component\DependencyInjection\ContainerBuilder;

	/**
	 * Le cache va dans le dossier temporaire du système : rien n'est écrit dans le dépôt.
	 */
	final class TestKernel extends Kernel {
		/**
		 * @return iterable<\Symfony\Component\HttpKernel\Bundle\BundleInterface>
		 */
		public function registerBundles(): iterable {
			return [new FrameworkBundle(), new TwigBundle(), new DoctrineBundle(), new WeasyprintBundle(), new SocioLinkImpressBundle()];
		}

		/**
		 * @param LoaderInterface $loader Chargeur de configuration
		 */
		public function registerContainerConfiguration(LoaderInterface $loader): void {
			$loader->load(static function (ContainerBuilder $container): void {
				$container->loadFromExtension('framework', ['test' => true, 'secret' => 'test', 'http_client' => true]);
				$container->loadFromExtension('twig', ['paths' => [__DIR__ . '/templates' => null], 'strict_variables' => true]);
				$container->loadFromExtension('doctrine', ['dbal' => ['url' => getenv('IMPRESS_TEST_DSN') ?: 'sqlite:///:memory:']]);
				$container->register(PrintStoreInterface::class, TestPrintStore::class)->setAutowired(true)->setPublic(true);
				$container->setAlias('test.impress', Impress::class)->setPublic(true);
				$container->setAlias('test.renderer', PdfRenderer::class)->setPublic(true);
			});
		}

		/** Dossier de cache, hors du dépôt */
		public function getCacheDir(): string {
			return sys_get_temp_dir() . '/impress-bundle-tests/' . hash('xxh32', __DIR__ . getenv('IMPRESS_TEST_DSN')) . '/cache';
		}

		/** Dossier des journaux, hors du dépôt */
		public function getLogDir(): string {
			return sys_get_temp_dir() . '/impress-bundle-tests/log';
		}
	}
