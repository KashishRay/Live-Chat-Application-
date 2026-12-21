
<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('chat.index');
    }

    return redirect()->route('register');
});

Route::get('/dashboard', function () {
    return redirect()->route('chat.index');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    Route::get('/chat', [ChatController::class, 'index'])
        ->name('chat.index');

    Route::get('/chat/unread-counts', [ChatController::class, 'unreadCounts'])
        ->name('chat.unread-counts');

    Route::get('/chat/start/{userId}', [ChatController::class, 'startConversation'])
        ->name('chat.start');

    Route::get('/chat/{conversationId}/messages', [ChatController::class, 'syncMessages'])
        ->name('chat.messages');

    Route::get('/chat/{conversationId}', [ChatController::class, 'show'])
        ->name('chat.show');

    Route::post('/chat/{conversationId}/send', [ChatController::class, 'sendMessage'])
        ->name('chat.send');

    Route::post('/message/{messageId}/delivered', [ChatController::class, 'markDelivered'])
        ->name('message.delivered');

    Route::post('/chat/{conversationId}/read', [ChatController::class, 'markRead'])
        ->name('chat.read');
});

require __DIR__.'/auth.php';
