<?php

function parseProductSpecsInput(array $specNames, array $specValues, string $bulkText): array
{
    $specs = [];

    $appendSpec = static function ($rawName, $rawValue) use (&$specs): void {
        if (!is_scalar($rawName) || !is_scalar($rawValue)) {
            throw new InvalidArgumentException('Invalid product attributes.');
        }

        $name = trim((string) $rawName);
        $value = trim((string) $rawValue);

        if ($name === '' && $value === '') {
            return;
        }

        if ($name === '' || $value === '') {
            throw new InvalidArgumentException('Each specification needs both a name and a value.');
        }

        if (strlen($name) > 100 || strlen($value) > 255) {
            throw new InvalidArgumentException('Specification names must be at most 100 characters and values at most 255 characters.');
        }

        $specs[] = [$name, $value];
        if (count($specs) > 100) {
            throw new InvalidArgumentException('A product can have at most 100 specifications.');
        }
    };

    $bulkText = trim($bulkText);
    if ($bulkText !== '') {
        if (strlen($bulkText) > 50000) {
            throw new InvalidArgumentException('The pasted specifications are too long.');
        }

        foreach (preg_split('/\r\n|\r|\n/', $bulkText) as $lineNumber => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $name = '';
            $value = '';

            if (strpos($line, "\t") !== false) {
                [$name, $value] = explode("\t", $line, 2);
                $value = preg_replace('/\t+/', ' ', $value);
            } elseif (strpos($line, ':') !== false) {
                [$name, $value] = explode(':', $line, 2);
            } elseif (preg_match('/^(.+?)\s{2,}(.+)$/u', $line, $matches)) {
                $name = $matches[1];
                $value = $matches[2];
            } else {
                $normalizedHeader = strtolower($line);
                if (in_array($normalizedHeader, ['specification', 'specifications', 'product specifications'], true)) {
                    continue;
                }

                throw new InvalidArgumentException(
                    'Could not parse pasted specification on line ' . ($lineNumber + 1) .
                    '. Use “Name: Value” or two tab-separated columns.'
                );
            }

            $normalizedName = strtolower(trim($name));
            $normalizedValue = strtolower(trim($value));
            if (
                in_array($normalizedName, ['specification', 'specifications', 'spec name', 'attribute name'], true) &&
                in_array($normalizedValue, ['value', 'spec value', 'attribute value'], true)
            ) {
                continue;
            }

            $appendSpec($name, $value);
        }

        return $specs;
    }

    if (count($specNames) !== count($specValues) || count($specNames) > 100) {
        throw new InvalidArgumentException('Invalid product attributes.');
    }

    foreach ($specNames as $index => $name) {
        $appendSpec($name, $specValues[$index]);
    }

    return $specs;
}
