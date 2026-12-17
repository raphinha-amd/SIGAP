<?php

namespace App\Livewire;

use App\Models\KomentarLaporan;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LaporanComments extends Component
{
    #[Locked]
    public int|string $laporanId;

    #[Locked]
    public int $commentsLimit = 10;

    public string $isi = '';

    public ?int $editingCommentId = null;

    public string $editIsi = '';

    public function mount(int|string $laporanId): void
    {
        $this->laporanId = $laporanId;

        $this->getAccessibleReport();
    }

    public function submit(): void
    {
        $laporan = $this->getAccessibleReport();
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        Gate::authorize('create', [KomentarLaporan::class, $laporan]);

        $validated = $this->validate([
            'isi' => ['required', 'string', 'max:1000'],
        ], [
            'isi.required' => 'Komentar wajib diisi.',
            'isi.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        $attempts = RateLimiter::increment('komentar-laporan:'.$user->getKey(), 60);

        if ($attempts > 5) {
            $this->addError('isi', 'Maksimal 5 komentar per menit. Silakan coba lagi sebentar.');

            return;
        }

        $laporan->komentarLaporan()->create([
            'user_id' => $user->getKey(),
            'isi' => $validated['isi'],
        ]);

        $this->reset('isi');
        $this->resetErrorBag('isi');
    }

    public function startEditing(int $commentId): void
    {
        $comment = $this->findComment($commentId);

        Gate::authorize('update', $comment);

        $this->editingCommentId = (int) $comment->getKey();
        $this->editIsi = $comment->isi;
    }

    public function saveEdit(): void
    {
        abort_if($this->editingCommentId === null, 404);

        $comment = $this->findComment($this->editingCommentId);

        Gate::authorize('update', $comment);

        $validated = $this->validate([
            'editIsi' => ['required', 'string', 'max:1000'],
        ], [
            'editIsi.required' => 'Komentar wajib diisi.',
            'editIsi.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        $comment->update([
            'isi' => $validated['editIsi'],
        ]);

        $this->reset('editingCommentId', 'editIsi');
    }

    public function cancelEditing(): void
    {
        $this->reset('editingCommentId', 'editIsi');
    }

    public function deleteComment(int $commentId): void
    {
        $comment = $this->findComment($commentId);

        Gate::authorize('delete', $comment);

        $comment->delete();

        if ($this->editingCommentId === $commentId) {
            $this->reset('editingCommentId', 'editIsi');
        }
    }

    public function loadMore(): void
    {
        $laporan = $this->getAccessibleReport();
        $this->commentsLimit = min(
            $this->commentsLimit + 10,
            $laporan->komentar_laporan_count,
        );
    }

    public function render(): View
    {
        $laporan = $this->getAccessibleReport();
        $comments = $laporan->komentarLaporan()
            ->with('user:id,name,role')
            ->latest('created_at')
            ->latest('id')
            ->limit($this->commentsLimit)
            ->get();

        return view('livewire.laporan-comments', [
            'comments' => $comments,
            'hasMoreComments' => $laporan->komentar_laporan_count > $comments->count(),
            'canComment' => Gate::allows('create', [KomentarLaporan::class, $laporan]),
        ]);
    }

    private function getAccessibleReport(): Laporan
    {
        $laporan = Laporan::query()
            ->withCount('komentarLaporan')
            ->findOrFail($this->laporanId);

        Gate::authorize('view', $laporan);

        return $laporan;
    }

    private function findComment(int $commentId): KomentarLaporan
    {
        return $this->getAccessibleReport()
            ->komentarLaporan()
            ->findOrFail($commentId);
    }
}
