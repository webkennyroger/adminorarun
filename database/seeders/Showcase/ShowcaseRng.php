<?php

namespace Database\Seeders\Showcase;

use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Gerador pseudoaleatório determinístico (Mt19937 com semente fixa) do showcase. É isolado do `mt_rand` global,
 * então rodar o seeder não altera o estado aleatório do resto da aplicação.
 */
final class ShowcaseRng
{
    private Randomizer $randomizer;

    public function __construct(private int $seed)
    {
        $this->reseed($seed);
    }

    public function reseed(int $seed): void
    {
        $this->seed = $seed;
        $this->randomizer = new Randomizer(new Mt19937($seed));
    }

    public function seed(): int
    {
        return $this->seed;
    }

    /** Inteiro em [$min, $max] (inclusive). */
    public function int(int $min, int $max): int
    {
        return $min >= $max ? $min : $this->randomizer->getInt($min, $max);
    }

    /** Decimal em [$min, $max] arredondado em $decimals casas. */
    public function float(float $min, float $max, int $decimals = 2): float
    {
        $unit = $this->randomizer->getInt(0, 1_000_000) / 1_000_000;

        return round($min + ($max - $min) * $unit, $decimals);
    }

    /** true com a probabilidade informada (0.0 a 1.0). */
    public function chance(float $probability): bool
    {
        return $this->randomizer->getInt(0, 999_999) < (int) round($probability * 1_000_000);
    }

    /**
     * Um elemento qualquer da lista.
     *
     * @template T
     *
     * @param  non-empty-array<array-key, T>  $items
     * @return T
     */
    public function pick(array $items): mixed
    {
        if ($items === []) {
            throw new \InvalidArgumentException('ShowcaseRng::pick() precisa de uma lista não vazia.');
        }

        $values = array_values($items);

        return $values[$this->randomizer->getInt(0, count($values) - 1)];
    }

    /**
     * $count elementos distintos (ou todos, se houver menos), em ordem sorteada.
     *
     * @return list<mixed>
     */
    public function pickMany(array $items, int $count): array
    {
        return array_slice($this->shuffle($items), 0, max(0, $count));
    }

    /**
     * Embaralha a lista (devolve uma lista nova, sem as chaves originais).
     *
     * @return list<mixed>
     */
    public function shuffle(array $items): array
    {
        return $this->randomizer->shuffleArray(array_values($items));
    }

    /**
     * Sorteia uma chave de `chave => peso` proporcionalmente ao peso.
     *
     * @param  array<int|string, int|float>  $weights
     */
    public function weighted(array $weights): int|string
    {
        $total = array_sum(array_filter($weights, fn ($weight) => $weight > 0));
        if ($total <= 0) {
            throw new \InvalidArgumentException('ShowcaseRng::weighted() precisa de ao menos um peso positivo.');
        }

        $target = $this->float(0, (float) $total, 6);
        $acc = 0.0;
        $last = array_key_first($weights);
        foreach ($weights as $key => $weight) {
            if ($weight <= 0) {
                continue;
            }
            $acc += $weight;
            $last = $key;
            if ($target < $acc) {
                return $key;
            }
        }

        return $last;
    }
}
