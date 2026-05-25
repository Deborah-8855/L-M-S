<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SourceDocumentController;
use App\Http\Controllers\SourceChunkReviewController;
use App\Http\Controllers\SourceTableReviewController;
use App\Http\Controllers\SourceVisualReviewController;
use App\Http\Controllers\SourceElementReviewController;
use App\Http\Controllers\RetrievalTesterController;
use App\Http\Controllers\AdminAiGenerationController;
use App\Http\Controllers\ContentSetController;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::prefix('admin/ai')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Documents
    |--------------------------------------------------------------------------
    */
    Route::get('documents', [SourceDocumentController::class, 'index'])->name('ai.docs.index');
    Route::get('documents/create', [SourceDocumentController::class, 'create'])->name('ai.docs.create');
    Route::post('documents', [SourceDocumentController::class, 'store'])->name('ai.docs.store');
    Route::get('documents/{doc}', [SourceDocumentController::class, 'show'])->name('ai.docs.show');
    Route::post('documents/{doc}/enqueue', [SourceDocumentController::class, 'enqueue'])->name('ai.docs.enqueue');

    /*
    |--------------------------------------------------------------------------
    | Document review / chunk review
    |--------------------------------------------------------------------------
    */
    Route::prefix('documents/{doc}/review')->group(function () {
        // Chunk review / editing
        Route::post('chunks/manual', [SourceChunkReviewController::class, 'storeManual'])
            ->name('ai.docs.review.chunks.manual');

        Route::get('chunks/{chunk}', [SourceChunkReviewController::class, 'show'])
    ->name('ai.docs.review.chunks.show');

        Route::patch('chunks/{chunk}', [SourceChunkReviewController::class, 'update'])
            ->name('ai.docs.review.chunks.update');

        Route::post('chunks/{chunk}/split', [SourceChunkReviewController::class, 'split'])
            ->name('ai.docs.review.chunks.split');

        Route::post('chunks/{chunk}/merge', [SourceChunkReviewController::class, 'merge'])
            ->name('ai.docs.review.chunks.merge');

        Route::post('chunks/{chunk}/deactivate', [SourceChunkReviewController::class, 'deactivate'])
            ->name('ai.docs.review.chunks.deactivate');

        Route::post('chunks/{chunk}/reactivate', [SourceChunkReviewController::class, 'reactivate'])
            ->name('ai.docs.review.chunks.reactivate');

        Route::post('chunks/{chunk}/approve', [SourceChunkReviewController::class, 'approve'])
            ->name('ai.docs.review.chunks.approve');

        Route::post('mark-reviewed', [SourceChunkReviewController::class, 'markDocumentReviewed'])
            ->name('ai.docs.review.mark_reviewed');

        Route::post('mark-approved', [SourceChunkReviewController::class, 'markDocumentApproved'])
            ->name('ai.docs.review.mark_approved');
    });

    /*
    |--------------------------------------------------------------------------
    | Tables
    |--------------------------------------------------------------------------
    */
    Route::prefix('documents/{doc}/tables')->group(function () {
        Route::post('manual', [SourceTableReviewController::class, 'storeManual'])
            ->name('ai.docs.tables.manual');

        Route::get('{table}', [SourceTableReviewController::class, 'show'])
            ->name('ai.docs.tables.show');

        Route::patch('{table}', [SourceTableReviewController::class, 'update'])
            ->name('ai.docs.tables.update');

        Route::patch('{table}/cells', [SourceTableReviewController::class, 'updateCells'])
            ->name('ai.docs.tables.cells.update');

        Route::put('{table}/cells/replace', [SourceTableReviewController::class, 'replaceCells'])
            ->name('ai.docs.tables.cells.replace');

        Route::post('{table}/approve', [SourceTableReviewController::class, 'approve'])
            ->name('ai.docs.tables.approve');

        Route::post('{table}/deactivate', [SourceTableReviewController::class, 'deactivate'])
            ->name('ai.docs.tables.deactivate');

        Route::post('{table}/reactivate', [SourceTableReviewController::class, 'reactivate'])
            ->name('ai.docs.tables.reactivate');
    });

    /*
    |--------------------------------------------------------------------------
    | Visuals
    |--------------------------------------------------------------------------
    */
    Route::prefix('documents/{doc}/visuals')->group(function () {
        Route::post('manual', [SourceVisualReviewController::class, 'storeManual'])
            ->name('ai.docs.visuals.manual');

        Route::get('{visual}/preview', [SourceVisualReviewController::class, 'preview'])
            ->name('ai.docs.visuals.preview');

        Route::get('{visual}', [SourceVisualReviewController::class, 'show'])
            ->name('ai.docs.visuals.show');

        Route::patch('{visual}', [SourceVisualReviewController::class, 'update'])
            ->name('ai.docs.visuals.update');

        Route::post('{visual}/replace-image', [SourceVisualReviewController::class, 'replaceImage'])
            ->name('ai.docs.visuals.replace_image');

        Route::post('{visual}/approve', [SourceVisualReviewController::class, 'approve'])
            ->name('ai.docs.visuals.approve');

        Route::post('{visual}/deactivate', [SourceVisualReviewController::class, 'deactivate'])
            ->name('ai.docs.visuals.deactivate');

        Route::post('{visual}/reactivate', [SourceVisualReviewController::class, 'reactivate'])
            ->name('ai.docs.visuals.reactivate');
    });

    /*
    |--------------------------------------------------------------------------
    | Elements
    |--------------------------------------------------------------------------
    */
    Route::prefix('documents/{doc}/elements')->group(function () {
        Route::get('/', [SourceElementReviewController::class, 'index'])
            ->name('ai.docs.elements.index');

        Route::patch('{element}', [SourceElementReviewController::class, 'update'])
            ->name('ai.docs.elements.update');

        Route::post('{element}/approve', [SourceElementReviewController::class, 'approve'])
            ->name('ai.docs.elements.approve');

        Route::post('{element}/deactivate', [SourceElementReviewController::class, 'deactivate'])
            ->name('ai.docs.elements.deactivate');

        Route::post('{element}/reactivate', [SourceElementReviewController::class, 'reactivate'])
            ->name('ai.docs.elements.reactivate');
    });

    /*
    |--------------------------------------------------------------------------
    | Content sets
    |--------------------------------------------------------------------------
    */
    Route::get('content-sets', [ContentSetController::class, 'index'])->name('ai.sets.index');
    Route::get('content-sets/create', [ContentSetController::class, 'create'])->name('ai.sets.create');
    Route::post('content-sets', [ContentSetController::class, 'store'])->name('ai.sets.store');
    Route::get('content-sets/{set}', [ContentSetController::class, 'show'])->name('ai.sets.show');
    Route::post('content-sets/{set}/attach', [ContentSetController::class, 'attachDocument'])->name('ai.sets.attach');
    Route::delete('content-sets/{set}/items/{item}', [ContentSetController::class, 'detachDocument'])->name('ai.sets.detach');
    Route::post('content-sets/{set}/enqueue-all', [ContentSetController::class, 'enqueueAll'])->name('ai.sets.enqueue_all');

    /*
    |--------------------------------------------------------------------------
    | Retrieval
    |--------------------------------------------------------------------------
    */
    Route::get('retrieval', [RetrievalTesterController::class, 'index'])->name('ai.retrieval.index');
    Route::post('retrieval', [RetrievalTesterController::class, 'run'])->name('ai.retrieval.run');

    /*
    |--------------------------------------------------------------------------
    | Generation
    |--------------------------------------------------------------------------
    */
    Route::get('generate', [AdminAiGenerationController::class, 'index'])->name('ai.generate.index');
    Route::post('generate/preview', [AdminAiGenerationController::class, 'preview'])->name('ai.generate.preview');
    Route::post('generate/save', [AdminAiGenerationController::class, 'save'])->name('ai.generate.save');
    Route::get('artifacts/{artifact}', [AdminAiGenerationController::class, 'showArtifact'])->name('ai.artifacts.show');
});