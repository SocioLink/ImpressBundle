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
	 * Description: Montant en toutes lettres, en français, avec le nom de la devise lu dans les données ICU (pluriel, élision) : aucune devise écrite en dur.
	 */

	declare(strict_types=1);

	namespace SocioLink\ImpressBundle;

	use NumberFormatter;
	use RuntimeException;
	use InvalidArgumentException;
	use Symfony\Component\Intl\Currencies;

	/**
	 * Écrit un montant en lettres, mention d'un reçu.
	 *
	 * Forme : « cent quarante-cinq dollars des États-Unis » ; singulier pour 0 et 1 (règle du français, lue dans les données ICU), « de »
	 * ou « d' » après un million ou un milliard ronds (« un million de dollars des États-Unis », « deux millions d'euros ») ; partie
	 * décimale non nulle ajoutée en fractions de l'unité (« … et quatre-vingt-neuf centièmes ») : le nombre de décimales vient de la
	 * devise (2 pour l'USD et le CDF, 0 pour le yen). Le nom de la devise, au singulier et au pluriel, vient des données ICU (code ISO
	 * 4217) : pour un code que ICU ne connaît pas, le code lui-même, invariable. Rien n'est en dur : ni liste de devises, ni noms.
	 * Le résultat est en minuscules ; le gabarit met la première lettre en capitale s'il le souhaite.
	 */
	final class AmountInWords {
		/** Dénominateurs des fractions, par nombre de décimales de la devise */
		private const array FRACTIONS = [1 => 'dixième', 2 => 'centième', 3 => 'millième', 4 => 'dix-millième'];

		/** Nombre maximal de chiffres de la partie entière (un entier PHP de 64 bits en tient 18 sans perte) */
		private const int MAX_DIGITS = 18;

		/** Formateur ICU « spellout » français, créé à la demande (l'extension intl n'est lue qu'à l'usage) */
		private NumberFormatter|null $spellout = null;

		/** Formateur ICU de devise au pluriel (« 2,00 dollars des États-Unis »), créé à la demande */
		private NumberFormatter|null $plural = null;

		/**
		 * Écrit le montant en lettres.
		 *
		 * @param string $amount   Montant décimal positif ou nul, avec un point (« 1234567.89 »)
		 * @param string $currency Code ISO 4217 de la devise (USD, CDF, EUR…)
		 *
		 * @return string Montant en lettres, en minuscules
		 *
		 * @throws InvalidArgumentException Montant négatif, non numérique ou de plus de 18 chiffres
		 */
		public function of(string $amount, string $currency): string {
			$amount = trim($amount);
			if (preg_match('/^\d+(\.\d+)?$/', $amount) !== 1) {
				throw new InvalidArgumentException('Un montant en lettres est un nombre décimal positif ou nul.');
			}

			$digits = $this->fractionDigits($currency);
			/* Arrondi commercial à la précision de la devise : on ajoute une demi-unité du dernier chiffre, puis bcadd tronque */
			$rounded = bcadd($amount, $digits > 0 ? '0.' . str_repeat('0', $digits) . '5' : '0.5', $digits);
			[$whole, $fraction] = array_pad(explode('.', $rounded), 2, '');
			if (strlen($whole) > self::MAX_DIGITS) {
				throw new InvalidArgumentException('Montant trop grand pour être écrit en lettres.');
			}

			$integer = (int)$whole;
			$name    = $this->name($currency, $integer);
			/* « un million de dollars » : « de » (« d' » devant une voyelle) quand les millions ou milliards sont ronds */
			$joint = $integer >= 1_000_000 && $integer % 1_000_000 === 0 ? (preg_match('/^[aeiouyàâäéèêëîïôöùûüh]/iu', $name) === 1 ? ' d\'' : ' de ') : ' ';
			$words = $this->spell($integer) . $joint . $name;

			$parts = (int)$fraction;
			if ($parts > 0) {
				$unit   = self::FRACTIONS[$digits] ?? 'fraction';
				$words .= ' et ' . $this->spell($parts) . ' ' . $unit . ($parts >= 2 ? 's' : '');
			}

			return $words;
		}

		/**
		 * Nombre de décimales de la devise ; 2 si ICU ne la connaît pas.
		 *
		 * @param string $currency Code ISO 4217
		 */
		private function fractionDigits(string $currency): int {
			return Currencies::exists($currency) ? Currencies::getFractionDigits($currency) : 2;
		}

		/**
		 * Nom de la devise, au singulier pour 0 et 1 et au pluriel au-delà, tel que ICU l'écrit en français.
		 *
		 * @param string $currency Code ISO 4217
		 * @param int    $integer  Partie entière du montant
		 *
		 * @return string Nom de la devise, ou son code si ICU ne la connaît pas
		 */
		private function name(string $currency, int $integer): string {
			$this->plural ??= new NumberFormatter('fr', NumberFormatter::CURRENCY_PLURAL);
			$text = $this->plural->formatCurrency((float)$integer, $currency);
			/* « 2,00 dollars des États-Unis » : on retire le nombre, ses séparateurs et l'espace insécable qui le suit */
			$name = is_string($text) ? trim((string)preg_replace('/^[\d\s\x{00A0}\x{202F}.,]+/u', '', $text)) : '';

			return $name !== '' ? $name : $currency;
		}

		/**
		 * Écrit un entier en lettres (ICU, français).
		 *
		 * @param int $number Entier positif ou nul
		 *
		 * @return string Entier en lettres
		 */
		private function spell(int $number): string {
			$this->spellout ??= new NumberFormatter('fr', NumberFormatter::SPELLOUT);
			$text           = $this->spellout->format($number);
			if ($text === false) {
				throw new RuntimeException('NumberFormatter n\'a pas pu écrire le nombre en lettres : ' . $this->spellout->getErrorMessage());
			}

			return $text;
		}
	}
