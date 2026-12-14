<?php

namespace App\Livewire\Segments;

use App\Models\Segment;
use App\Models\SegmentEffort;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Component;
use Livewire\WithPagination;

class SegmentIndex extends Component
{
    use WithPagination;

    public $search = '';

    public $sportType = '';

    public $perPage = 10;

    public $selected = [];

    public $selectAll = false;

    // Leaderboard modal
    public $showLeaderboardModal = false;

    public $selectedSegment = null;

    // Delete confirmation
    public $confirmingDeletion = false;

    public $segmentId;

    // Formulário (criar/editar). Início e fim são digitados como "latitude, longitude" (formato do Google Maps).
    public const SPORTS = ['Corrida', 'Trail running', 'Ciclismo', 'Caminhada'];

    public $editingId = null;

    public $name = '';

    public $sport_type = 'Corrida';

    public $start = '';

    public $end = '';

    public $radius_m = 40;

    protected $queryString = ['search'];

    private function getSegmentsQuery()
    {
        return Segment::with('creator')
            ->withCount('efforts')
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%'.$this->search.'%');
            })
            ->when($this->sportType, function ($query) {
                $query->where('sport_type', $this->sportType);
            })
            ->latest();
    }

    public function updatedPerPage()
    {
        $this->resetPage();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingSportType()
    {
        $this->resetPage();
    }

    public function toggleSelectAll()
    {
        if (! is_array($this->selected)) {
            $this->selected = [];
        }

        $perPage = $this->perPage == -1 ? 100000 : $this->perPage;

        if (count($this->selected) > 0) {
            $this->selected = [];
            $this->selectAll = false;
        } else {
            $this->selected = $this->getSegmentsQuery()
                ->paginate($perPage)
                ->pluck('id')
                ->toArray();
            $this->selectAll = true;
        }
    }

    public function selectAllMatching()
    {
        $this->selected = $this->getSegmentsQuery()->pluck('id')->toArray();
        $this->selectAll = true;
    }

    public function clearSelection()
    {
        $this->selected = [];
        $this->selectAll = false;
    }

    public function deleteSelected()
    {
        SegmentEffort::whereIn('segment_id', $this->selected)->delete();
        Segment::whereIn('id', $this->selected)->delete();

        $this->selected = [];
        $this->selectAll = false;

        $this->dispatch('toast', ['type' => 'success', 'message' => 'Segmentos selecionados foram excluídos com sucesso!']);
    }

    protected function rules()
    {
        $coordinates = function (string $attribute, $value, $fail) {
            if (self::parseCoordinates((string) $value) === null) {
                $fail('Informe as coordenadas como "latitude, longitude", por exemplo -23.5874, -46.6576.');
            }
        };

        return [
            'name' => 'required|string|max:255',
            'sport_type' => 'required|string|max:50',
            'start' => ['required', 'string', $coordinates],
            'end' => ['required', 'string', $coordinates],
            'radius_m' => 'required|integer|min:10|max:200',
        ];
    }

    protected function validationAttributes()
    {
        return ['name' => 'nome', 'sport_type' => 'esporte', 'start' => 'início', 'end' => 'fim', 'radius_m' => 'raio'];
    }

    /** "-23.5874, -46.6576" (como o Google Maps copia) -> [lat, lng]; null se não for um par válido. */
    public static function parseCoordinates(string $value): ?array
    {
        if (! preg_match('/^\s*(-?\d{1,3}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', $value, $m)) {
            return null;
        }

        [$lat, $lng] = [(float) $m[1], (float) $m[2]];

        return abs($lat) <= 90 && abs($lng) <= 180 ? [$lat, $lng] : null;
    }

    public function create()
    {
        $this->reset(['editingId', 'name', 'start', 'end']);
        $this->sport_type = 'Corrida';
        $this->radius_m = 40;
        $this->resetValidation();

        $this->dispatch('open-modal', 'segment-form');
    }

    public function edit($id)
    {
        $segment = Segment::findOrFail($id);

        $this->editingId = $segment->id;
        $this->name = $segment->name;
        $this->sport_type = $segment->sport_type;
        $this->start = $segment->start_lat.', '.$segment->start_lng;
        $this->end = $segment->end_lat.', '.$segment->end_lng;
        $this->radius_m = $segment->radius_m;
        $this->resetValidation();

        $this->dispatch('open-modal', 'segment-form');
    }

    public function save()
    {
        $this->validate();

        [$startLat, $startLng] = self::parseCoordinates($this->start);
        [$endLat, $endLng] = self::parseCoordinates($this->end);

        if ($this->distanceInMeters($startLat, $startLng, $endLat, $endLng) < 10) {
            $this->addError('end', 'O fim precisa ficar em outro ponto, diferente do início.');

            return;
        }

        $data = [
            'name' => $this->name,
            'sport_type' => $this->sport_type,
            'start_lat' => $startLat,
            'start_lng' => $startLng,
            'end_lat' => $endLat,
            'end_lng' => $endLng,
            'radius_m' => (int) $this->radius_m,
        ];

        if ($this->editingId) {
            Segment::findOrFail($this->editingId)->update($data);
            $message = 'Segmento atualizado com sucesso!';
        } else {
            Segment::create($data + ['created_by' => auth()->id()]);
            $message = 'Segmento criado com sucesso!';
        }

        $this->reset(['editingId', 'name', 'start', 'end']);

        $this->dispatch('close-modal', 'segment-form');
        $this->dispatch('toast', ['type' => 'success', 'message' => $message]);
    }

    private function distanceInMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371000 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public function viewLeaderboard($id)
    {
        $this->selectedSegment = Segment::with('creator')
            ->withCount('efforts')
            ->findOrFail($id);

        $this->showLeaderboardModal = true;

        $this->dispatch('open-modal', 'segment-leaderboard');
    }

    public function closeLeaderboardModal()
    {
        $this->showLeaderboardModal = false;
        $this->selectedSegment = null;

        $this->dispatch('close-modal', 'segment-leaderboard');
    }

    public function confirmDelete($id)
    {
        $this->segmentId = $id;
        $this->confirmingDeletion = true;
    }

    public function delete()
    {
        if ($this->segmentId) {
            SegmentEffort::where('segment_id', $this->segmentId)->delete();
            Segment::findOrFail($this->segmentId)->delete();

            $this->confirmingDeletion = false;
            $this->segmentId = null;

            $this->dispatch('toast', [
                'type' => 'error',
                'message' => 'O segmento foi removido do sistema!',
                'title' => 'Segmento excluído',
            ]);
        }
    }

    public function cancelDelete()
    {
        $this->confirmingDeletion = false;
        $this->segmentId = null;
    }

    public function render()
    {
        $sportTypes = Segment::query()
            ->select('sport_type')
            ->distinct()
            ->orderBy('sport_type')
            ->pluck('sport_type');

        if ($this->perPage == -1) {
            $segments = $this->getSegmentsQuery()->get();

            $segments = new LengthAwarePaginator(
                $segments,
                $segments->count(),
                $segments->count(),
                1,
                ['path' => request()->url()]
            );
        } else {
            $segments = $this->getSegmentsQuery()->paginate($this->perPage);
        }

        $leaderboard = collect();

        if ($this->selectedSegment) {
            $leaderboard = SegmentEffort::with('user')
                ->where('segment_id', $this->selectedSegment->id)
                ->orderBy('duration_seconds')
                ->get()
                ->values();
        }

        return view('livewire.segments.segment-index', [
            'segments' => $segments,
            'sportTypes' => $sportTypes,
            'leaderboard' => $leaderboard,
            'totalSegments' => Segment::count(),
            'totalEfforts' => SegmentEffort::count(),
        ]);
    }
}
