 <?php

    use App\Http\Controllers\Api\AuthController;
    use App\Http\Controllers\Api\BookController;
    use App\Http\Controllers\Api\ProfileController;
    use App\Http\Controllers\Api\CategoryController;
    use App\Http\Controllers\Api\FavoriteController;
    use App\Http\Controllers\Api\NotificationController;
    use App\Http\Controllers\Api\OrderController;
    use App\Http\Controllers\Api\OwnerOrderController;
    use App\Http\Controllers\Api\ReportController;
    use Illuminate\Support\Facades\Route;

    // عامة (بدون توكن)
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // لأي مستخدم مسجّل دخول
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);

        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/books', [BookController::class, 'index']);
        Route::get('/books/{book}', [BookController::class, 'show']);

        Route::get('/favorites', [FavoriteController::class, 'index']);
        Route::post('/books/{book}/favorite', [FavoriteController::class, 'store']);
        Route::delete('/books/{book}/favorite', [FavoriteController::class, 'destroy']);

        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
        Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
        Route::get('/borrow-history', [OrderController::class, 'history']);
        Route::get('/notifications', [NotificationController::class, 'index']);
    });

    // للمالك فقط
    Route::middleware(['auth:sanctum', 'owner'])->group(function () {
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::post('/books', [BookController::class, 'store']);
        Route::put('/books/{book}', [BookController::class, 'update']);

        Route::prefix('owner')->group(function () {
            Route::get('/orders', [OwnerOrderController::class, 'index']);
            Route::patch('/orders/{order}/status', [OwnerOrderController::class, 'updateStatus']);
            Route::patch('/orders/{order}/payment', [OwnerOrderController::class, 'updatePayment']);
            Route::patch('/order-items/{item}/return', [OwnerOrderController::class, 'returnItem']);
            Route::get('/reports/books', [ReportController::class, 'books']);
            Route::get('/reports/orders', [ReportController::class, 'orders']);
        });
    });
