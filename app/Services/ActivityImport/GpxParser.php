<?php

namespace App\Services\ActivityImport;

use XMLReader;

class GpxParser extends TrackParser
{
    public function parse(string $xml): array
    {
        $trackPoints = [];
        $routePoints = [];
        $current = null;
        $name = null;
        $type = null;
        $metaTime = null;

        $this->walk(
            $xml,
            function (XMLReader $r, string $element, string $parent) use (&$current, &$name, &$type, &$metaTime) {
                switch ($element) {
                    case 'trkpt':
                    case 'rtept':
                        $current = [
                            'lat' => $r->getAttribute('lat'),
                            'lng' => $r->getAttribute('lon'),
                            'ele' => null,
                            't' => null,
                        ];
                        break;
                    case 'ele':
                        if ($current !== null && in_array($parent, ['trkpt', 'rtept'], true)) {
                            $current['ele'] = $this->toFloat($r->readString());
                        }
                        break;
                    case 'time':
                        if ($current !== null && in_array($parent, ['trkpt', 'rtept'], true)) {
                            $current['t'] = $this->toTimestamp($r->readString());
                        } elseif ($parent === 'metadata') {
                            $metaTime = $this->toTimestamp($r->readString());
                        }
                        break;
                    case 'name':
                        if ($parent === 'trk' && $name === null) {
                            $name = trim($r->readString());
                        }
                        break;
                    case 'type':
                        if ($parent === 'trk' && $type === null) {
                            $type = trim($r->readString());
                        }
                        break;
                }
            },
            function (string $element) use (&$current, &$trackPoints, &$routePoints) {
                if (($element === 'trkpt' || $element === 'rtept') && $current !== null) {
                    $point = $this->makePoint($current['lat'], $current['lng'], $current['ele'], $current['t']);
                    if ($point !== null) {
                        if ($element === 'trkpt') {
                            $trackPoints[] = $point;
                        } else {
                            $routePoints[] = $point;
                        }
                    }
                    $current = null;
                }
            },
        );

        $points = $trackPoints ?: $routePoints;
        $range = TrackMetrics::timeRange($points);

        return [[
            'name' => $name !== '' ? $name : null,
            'type' => $type !== '' ? $type : null,
            'start' => $range[0] ?? $metaTime,
            'lap_seconds' => null,
            'calories' => null,
            'points' => $points,
        ]];
    }
}
