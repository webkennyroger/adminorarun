<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\ModeratesContent;
use App\Models\Supabase\Report;
use App\Support\AccountStatus;
use App\Support\AuditLogger;
use App\Support\AuthorLookup;
use App\Support\ContentModeration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Denúncias do app (public.reports). O snapshot da denúncia é a evidência: o painel não consulta o conteúdo
 * original (e, nas mensagens de chat, nunca lê a conversa além do que a denúncia guardou).
 */
class ReportIndex extends Component
{
    use ModeratesContent;

    public const TARGET_TYPES = [
        'post' => 'Post / enquete',
        'activity' => 'Atividade',
        'comment' => 'Comentário',
        'story' => 'Story',
        'message' => 'Mensagem',
        'club' => 'Clube',
        'user' => 'Usuário',
    ];

    public const STATUSES = [
        'pending' => 'Pendente',
        'resolved' => 'Resolvida',
        'reviewed' => 'Descartada',
    ];

    public string $typeFilter = '';

    public string $statusFilter = '';

    public ?int $viewingId = null;

    public string $actionNote = '';

    protected $queryString = ['search', 'typeFilter', 'statusFilter'];

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function view(int $id): void
    {
        $this->resetValidation();
        $this->actionNote = '';
        $this->viewingId = $id;
    }

    public function closeView(): void
    {
        $this->resetValidation();
        $this->actionNote = '';
        $this->viewingId = null;
    }

    /** Marca a denúncia como resolvida (providência tomada ou conteúdo já tratado). */
    public function resolve(): void
    {
        $this->closeWith('resolved', 'report.resolve', 'Denúncia resolvida.');
    }

    /** Descarta a denúncia por improcedente (status reviewed: sem providência sobre o conteúdo). */
    public function dismiss(): void
    {
        $this->closeWith('reviewed', 'report.dismiss', 'Denúncia descartada.');
    }

    /** Remove (ou oculta, no caso de clube) o conteúdo denunciado e resolve a denúncia. */
    public function removeContent(): void
    {
        $this->ensureCanModerate();
        $note = $this->validatedReason('actionNote');

        $this->attempt(function () use ($note) {
            $report = $this->findViewing();
            if ($report === null) {
                return;
            }

            if (! in_array($report->target_type, ContentModeration::TYPES, true)) {
                $this->toast('error', 'Este tipo de denúncia não tem conteúdo que possa ser removido.');

                return;
            }

            $result = ContentModeration::remove($report->target_type, $report->target_id, $note, ['report_id' => $report->id]);
            $this->reportRemoval($result, 'Conteúdo removido e denúncia resolvida.');

            if ($result['removed']) {
                $this->finish($report, 'resolved', 'report.resolve', $note, ['content_removed' => true]);
            }
        });
    }

    /** Suspende a conta do autor do conteúdo denunciado e resolve a denúncia. */
    public function suspendAuthor(): void
    {
        $this->ensureCanModerate();
        $note = $this->validatedReason('actionNote');

        $this->attempt(function () use ($note) {
            $report = $this->findViewing();
            if ($report === null) {
                return;
            }

            $authorId = $this->authorIdOf($report);
            if ($authorId === null) {
                $this->toast('error', 'O autor desta denúncia não existe mais.');

                return;
            }

            $suspended = AccountStatus::suspend($authorId, $note, ['report_id' => $report->id]);
            $this->toast($suspended ? 'success' : 'info', $suspended ? 'Conta do autor suspensa e denúncia resolvida.' : 'A conta do autor já estava suspensa. Denúncia resolvida.');
            $this->finish($report, 'resolved', 'report.resolve', $note, ['author_suspended' => $suspended]);
        });
    }

    private function closeWith(string $status, string $action, string $message): void
    {
        $this->ensureCanModerate();
        $note = $this->validatedReason('actionNote');

        $this->attempt(function () use ($status, $action, $note, $message) {
            $report = $this->findViewing();
            if ($report === null) {
                return;
            }

            $this->finish($report, $status, $action, $note);
            $this->toast('success', $message);
        });
    }

    private function finish(Report $report, string $status, string $action, string $note, array $details = []): void
    {
        Report::query()->whereKey($report->id)->update(['status' => $status]);

        AuditLogger::record($action, 'report', $report->id, [
            'note' => $note,
            'target_type' => $report->target_type,
            'target_id' => $report->target_id,
            'previous_status' => $report->status,
        ] + $details);

        $this->closeView();
    }

    private function findViewing(): ?Report
    {
        $report = $this->viewingId ? Report::query()->find($this->viewingId) : null;

        if ($report === null) {
            $this->toast('error', 'Denúncia não encontrada.');
            $this->closeView();
        }

        return $report;
    }

    private function authorIdOf(Report $report): ?string
    {
        $authorId = $report->snapshot['author_id'] ?? $report->reported_user_id;

        return is_string($authorId) && Str::isUuid($authorId) && AuthorLookup::find([$authorId]) !== [] ? $authorId : null;
    }

    /** Linha de resumo do conteúdo denunciado, tirada do snapshot. */
    public function previewOf(Report $report): string
    {
        $s = $report->snapshot ?? [];

        $text = match ($report->target_type) {
            'post' => trim(($s['title'] ?? '').' '.($s['content'] ?? '')),
            'activity' => trim(($s['title'] ?? '').' '.($s['description'] ?? '')),
            'comment' => $s['body'] ?? '',
            'message' => $s['content'] ?? '',
            'club' => $s['name'] ?? '',
            'user' => trim(($s['name'] ?? '').' '.($s['last_name'] ?? '')),
            'story' => 'Story ('.(($s['media_type'] ?? 'image') === 'video' ? 'vídeo' : 'imagem').')',
            default => '',
        };

        return Str::limit(trim(strip_tags((string) $text)), 80) ?: '(sem texto)';
    }

    private function filteredQuery(): Builder
    {
        return Report::query()
            ->when($this->typeFilter !== '' && isset(self::TARGET_TYPES[$this->typeFilter]), fn (Builder $q) => $q->where('target_type', $this->typeFilter))
            ->when($this->statusFilter !== '' && isset(self::STATUSES[$this->statusFilter]), fn (Builder $q) => $q->where('status', $this->statusFilter))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $like = $this->likePattern($this->search);

                $q->where(function (Builder $q) use ($like) {
                    $q->whereRaw('reason ilike ?', [$like])
                        ->orWhereRaw('details ilike ?', [$like])
                        ->orWhereRaw("(target_type <> 'message' and (snapshot->>'title' ilike ? or snapshot->>'content' ilike ? or snapshot->>'body' ilike ? or snapshot->>'description' ilike ? or snapshot->>'name' ilike ?))", [$like, $like, $like, $like, $like])
                        ->orWhereIn('reported_user_id', fn ($sub) => $sub->select('id')->from('profiles')->whereRaw("(coalesce(name, '') || ' ' || coalesce(last_name, '')) ilike ?", [$like]));
                });
            });
    }

    public function render()
    {
        $reports = $this->paginateSafely(fn (int $perPage) => $this->filteredQuery()
            ->orderByRaw("case status when 'pending' then 0 when 'resolved' then 1 else 2 end")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage));

        $viewing = null;
        $contentExists = false;

        if (! $this->connectionError && $this->viewingId !== null) {
            try {
                $viewing = Report::query()->find($this->viewingId);
                $contentExists = $viewing !== null && ContentModeration::exists($viewing->target_type, $viewing->target_id);
            } catch (QueryException) {
                $this->connectionError = true;
            }
        }

        $authors = $this->connectionError ? [] : AuthorLookup::find(
            collect($reports->items())->flatMap(fn (Report $r) => [$r->snapshot['author_id'] ?? null, $r->reporter_id])
                ->merge($viewing ? [$viewing->snapshot['author_id'] ?? null, $viewing->reporter_id] : [])
        );

        return view('livewire.reports.report-index', [
            'reports' => $reports,
            'viewing' => $viewing,
            'contentExists' => $contentExists,
            'authors' => $authors,
        ]);
    }
}
