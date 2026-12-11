<?php

namespace App\Services\ActivityImport;

use DateTimeImmutable;
use XMLReader;

/**
 * Base dos leitores de GPX/TCX. Usa XMLReader (streaming) sem resolver
 * entidades nem rede, e recusa qualquer documento com DOCTYPE (XXE e
 * "billion laughs").
 *
 * parse() devolve uma lista de atividades:
 * ['name' => ?string, 'type' => ?string, 'start' => ?int, 'lap_seconds' => ?float,
 *  'calories' => ?float, 'points' => list<['lat','lng','ele','t']>]
 */
abstract class TrackParser
{
    abstract public function parse(string $xml): array;

    protected function open(string $xml): XMLReader
    {
        $previous = libxml_use_internal_errors(true);
        $reader = new XMLReader;
        $opened = $reader->XML($xml, null, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_use_internal_errors($previous);

        if (! $opened) {
            throw new ImportException('XML inválido.');
        }

        return $reader;
    }

    /**
     * Executa $handler(XMLReader $r, string $name, string $parent) em cada
     * elemento de abertura e $onEnd(string $name) em cada fechamento.
     */
    protected function walk(string $xml, callable $onStart, callable $onEnd): void
    {
        $reader = $this->open($xml);
        $previous = libxml_use_internal_errors(true);
        $path = [];

        try {
            while ($reader->read()) {
                switch ($reader->nodeType) {
                    case XMLReader::DOC_TYPE:
                    case XMLReader::ENTITY_REF:
                    case XMLReader::ENTITY:
                        throw new ImportException('DOCTYPE/entidades não são permitidos.');
                    case XMLReader::ELEMENT:
                        $name = $reader->localName;
                        $parent = $path ? end($path) : '';
                        $empty = $reader->isEmptyElement;
                        $onStart($reader, $name, $parent);
                        if ($empty) {
                            $onEnd($name);
                        } else {
                            $path[] = $name;
                        }
                        break;
                    case XMLReader::END_ELEMENT:
                        array_pop($path);
                        $onEnd($reader->localName);
                        break;
                }
            }
            if (libxml_get_errors()) {
                throw new ImportException('XML malformado.');
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            $reader->close();
        }
    }

    protected function toTimestamp(?string $value): ?int
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        try {
            return (new DateTimeImmutable($value))->getTimestamp();
        } catch (\Exception) {
            return null;
        }
    }

    protected function toFloat(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    /** Ponto válido: lat/lng numéricos dentro dos limites do globo. */
    protected function makePoint(mixed $lat, mixed $lng, ?float $ele, ?int $t): ?array
    {
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return null;
        }
        $lat = (float) $lat;
        $lng = (float) $lng;
        if (abs($lat) > 90 || abs($lng) > 180) {
            return null;
        }

        return ['lat' => $lat, 'lng' => $lng, 'ele' => $ele, 't' => $t];
    }
}
