<?php

namespace App\Http\Controllers;

use App\Models\Ai\SourceDocument;
use App\Models\Ai\SourceElement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SourceElementReviewController extends Controller
{
    public function index(SourceDocument $doc)
    {
        $elements = $doc->elements()
            ->orderBy('page_number')
            ->orderBy('reading_order')
            ->orderBy('element_index')
            ->paginate(100)
            ->withQueryString();

        $elementStats = [
            'total' => (int) $doc->elements()->count(),
            'approved' => (int) $doc->elements()->where('status', 'approved')->count(),
            'reviewed' => (int) $doc->elements()->where('status', 'reviewed')->count(),
            'inactive' => (int) $doc->elements()->where('status', 'inactive')->count(),
            'headings' => (int) $doc->elements()->whereIn('element_type', ['heading', 'subheading'])->count(),
            'tables' => (int) $doc->elements()->where('element_type', 'table')->count(),
            'figures' => (int) $doc->elements()->whereIn('element_type', ['figure', 'equation'])->count(),
        ];

        return view('admin.ai.elements.index', compact('doc', 'elements', 'elementStats'));
    }

    public function update(Request $request, SourceDocument $doc, SourceElement $element)
    {
        $this->assertElementBelongsToDoc($doc, $element);

        $data = $request->validate([
            'element_type' => 'required|string|in:heading,subheading,paragraph,list,list_item,table,figure,caption,equation,activity,question,answer,note,callout,example',
            'title' => 'nullable|string|max:500',
            'text' => 'nullable|string',
            'normalized_text' => 'nullable|string',
            'hierarchy_path' => 'nullable|string|max:2000',
            'heading_level' => 'nullable|integer|min:1|max:10',
            'page_number' => 'required|integer|min:1',
            'is_structural' => 'nullable|boolean',
            'is_instructional' => 'nullable|boolean',
            'is_assessment_content' => 'nullable|boolean',
            'review_notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($doc, $element, $data) {
            $metadata = $element->metadata ?? [];
            $metadata['review_notes'] = $data['review_notes'] ?? null;

            $normalizedText = trim((string) ($data['normalized_text'] ?? ''));
            if ($normalizedText === '') {
                $normalizedText = trim((string) ($data['text'] ?? ''));
            }

            $element->update([
                'element_type' => $data['element_type'],
                'title' => $data['title'] ?: null,
                'text' => array_key_exists('text', $data) ? ($data['text'] !== '' ? $data['text'] : null) : $element->text,
                'normalized_text' => $normalizedText !== '' ? $normalizedText : null,
                'hierarchy_path' => $data['hierarchy_path'] ?: null,
                'heading_level' => $data['heading_level'] ?? null,
                'page_number' => (int) $data['page_number'],
                'is_structural' => $this->toBool($data['is_structural'] ?? $element->is_structural ?? false),
                'is_instructional' => $this->toBool($data['is_instructional'] ?? $element->is_instructional ?? true),
                'is_assessment_content' => $this->toBool($data['is_assessment_content'] ?? $element->is_assessment_content ?? false),
                'status' => 'reviewed',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'metadata' => $metadata,
            ]);

            $this->markRelatedChunksForReembedding($element);

            $doc->update([
                'review_status' => 'in_review',
                'retrieval_readiness' => 'partial',
                'last_reviewed_pass_at' => now(),
            ]);
        });

        return back()->with('status', "Element #{$element->id} updated.");
    }

    public function approve(SourceDocument $doc, SourceElement $element)
    {
        $this->assertElementBelongsToDoc($doc, $element);

        DB::transaction(function () use ($doc, $element) {
            $element->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            $this->markRelatedChunksForReembedding($element);

            $doc->update([
                'review_status' => 'in_review',
                'retrieval_readiness' => 'partial',
                'last_reviewed_pass_at' => now(),
            ]);
        });

        return back()->with('status', "Element #{$element->id} approved.");
    }

    public function deactivate(SourceDocument $doc, SourceElement $element)
    {
        $this->assertElementBelongsToDoc($doc, $element);

        DB::transaction(function () use ($doc, $element) {
            $element->update([
                'status' => 'inactive',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            $this->markRelatedChunksForReembedding($element);

            $doc->update([
                'review_status' => 'in_review',
                'retrieval_readiness' => 'partial',
                'last_reviewed_pass_at' => now(),
            ]);
        });

        return back()->with('status', "Element #{$element->id} deactivated.");
    }

    public function reactivate(SourceDocument $doc, SourceElement $element)
    {
        $this->assertElementBelongsToDoc($doc, $element);

        DB::transaction(function () use ($doc, $element) {
            $element->update([
                'status' => 'reviewed',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            $this->markRelatedChunksForReembedding($element);

            $doc->update([
                'review_status' => 'in_review',
                'retrieval_readiness' => 'partial',
                'last_reviewed_pass_at' => now(),
            ]);
        });

        return back()->with('status', "Element #{$element->id} reactivated.");
    }

    protected function assertElementBelongsToDoc(SourceDocument $doc, SourceElement $element): void
    {
        if ((int) $element->source_document_id !== (int) $doc->id) {
            abort(404);
        }
    }

    protected function toBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
        }

        return (bool) $value;
    }

    protected function markRelatedChunksForReembedding(SourceElement $element): void
    {
        $chunkIds = DB::table('ai.source_chunks')
            ->where(function ($q) use ($element) {
                $q->where('source_element_start_id', $element->id)
                  ->orWhere('source_element_end_id', $element->id);
            })
            ->pluck('id')
            ->map(fn ($v) => (int) $v)
            ->all();

        if (empty($chunkIds)) {
            return;
        }

        DB::table('ai.source_chunks')
            ->whereIn('id', $chunkIds)
            ->update([
                'needs_reembedding' => true,
                'updated_at' => now(),
            ]);

        DB::table('ai.chunk_embeddings')
            ->whereIn('chunk_id', $chunkIds)
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);
    }
}