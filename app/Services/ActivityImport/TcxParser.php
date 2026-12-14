<?php

namespace App\Services\ActivityImport;

use XMLReader;

class TcxParser extends TrackParser
{
    public function parse(string $xml): array
    {
        $activities = [];
        $activity = null;
        $point = null;

        $this->walk(
            $xml,
            function (XMLReader $r, string $element, string $parent) use (&$activity, &$point) {
                if ($element === 'Activity') {
                    $activity = [
                        'name' => null,
                        'type' => $r->getAttribute('Sport'),
                        'start' => null,
                        'id_time' => null,
                        'lap_seconds' => null,
                        'calories' => null,
                        'points' => [],
                    ];

                    return;
                }
                if ($activity === null) {
                    return;
                }
                switch ($element) {
                    case 'Id':
                        if ($parent === 'Activity') {
                            $activity['id_time'] = $this->toTimestamp($r->readString());
                        }
                        break;
                    case 'Notes':
                        if ($parent === 'Activity') {
                            $notes = trim($r->readString());
                            $activity['name'] = $notes !== '' ? mb_substr($notes, 0, 255) : null;
                        }
                        break;
                    case 'TotalTimeSeconds':
                        if ($parent === 'Lap' && ($v = $this->toFloat($r->readString())) !== null) {
                            $activity['lap_seconds'] = ($activity['lap_seconds'] ?? 0) + $v;
                        }
                        break;
                    case 'Calories':
                        if ($parent === 'Lap' && ($v = $this->toFloat($r->readString())) !== null) {
                            $activity['calories'] = ($activity['calories'] ?? 0) + $v;
                        }
                        break;
                    case 'Trackpoint':
                        $point = ['lat' => null, 'lng' => null, 'ele' => null, 't' => null];
                        break;
                    case 'Time':
                        if ($point !== null && $parent === 'Trackpoint') {
                            $point['t'] = $this->toTimestamp($r->readString());
                        }
                        break;
                    case 'LatitudeDegrees':
                        if ($point !== null) {
                            $point['lat'] = $r->readString();
                        }
                        break;
                    case 'LongitudeDegrees':
                        if ($point !== null) {
                            $point['lng'] = $r->readString();
                        }
                        break;
                    case 'AltitudeMeters':
                        if ($point !== null && $parent === 'Trackpoint') {
                            $point['ele'] = $this->toFloat($r->readString());
                        }
                        break;
                }
            },
            function (string $element) use (&$activity, &$point, &$activities) {
                if ($element === 'Trackpoint' && $point !== null && $activity !== null) {
                    $valid = $this->makePoint($point['lat'], $point['lng'], $point['ele'], $point['t']);
                    if ($valid !== null) {
                        $activity['points'][] = $valid;
                    }
                    $point = null;
                } elseif ($element === 'Activity' && $activity !== null) {
                    $range = TrackMetrics::timeRange($activity['points']);
                    $activity['start'] = $range[0] ?? $activity['id_time'];
                    unset($activity['id_time']);
                    $activities[] = $activity;
                    $activity = null;
                }
            },
        );

        return $activities;
    }
}
