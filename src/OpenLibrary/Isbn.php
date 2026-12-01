<?php

declare(strict_types=1);

namespace App\OpenLibrary;

final class Isbn
{
    public const MAX_BATCH_SIZE = 10;

    /**
     * @return list<string>
     */
    public static function parseList(string $raw): array
    {
        if (strlen($raw) > 500) {
            throw new \InvalidArgumentException('La liste est trop longue. Limitez chaque lot à dix ISBN.');
        }

        $entries = preg_split('/[\r\n,;]+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY);
        $normalized = [];
        foreach ($entries as $entry) {
            if (trim($entry) === '') {
                continue;
            }

            $isbn = self::normalize($entry);
            if ($isbn === null) {
                throw new \InvalidArgumentException(sprintf('ISBN invalide « %s ». Vérifiez le numéro et son chiffre de contrôle.', trim($entry)));
            }
            $normalized[] = $isbn;
        }

        $normalized = array_values(array_unique($normalized));
        if ($normalized === [] || count($normalized) > self::MAX_BATCH_SIZE) {
            throw new \InvalidArgumentException('Saisissez entre un et dix ISBN distincts.');
        }

        return $normalized;
    }

    public static function normalize(string $value): ?string
    {
        $value = strtoupper(preg_replace('/[\s-]+/', '', $value) ?? '');

        if (preg_match('/^[0-9]{9}[0-9X]$/D', $value) === 1) {
            $sum = 0;
            for ($index = 0; $index < 10; ++$index) {
                $digit = $value[$index] === 'X' ? 10 : (int) $value[$index];
                $sum += $digit * (10 - $index);
            }

            if ($sum % 11 !== 0) {
                return null;
            }

            $prefix = '978'.substr($value, 0, 9);

            return $prefix.self::checkDigit($prefix);
        }

        if (preg_match('/^(978[0-9]{10}|979[1-9][0-9]{9})$/D', $value) === 1 && self::checkDigit(substr($value, 0, 12)) === (int) $value[12]) {
            return $value;
        }

        return null;
    }

    private static function checkDigit(string $prefix): int
    {
        $sum = 0;
        for ($index = 0; $index < 12; ++$index) {
            $sum += (int) $prefix[$index] * ($index % 2 === 0 ? 1 : 3);
        }

        return (10 - $sum % 10) % 10;
    }
}
