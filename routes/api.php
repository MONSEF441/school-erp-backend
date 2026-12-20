<?php
use App\Http\Controllers\Api\GradeController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\TermController;
use App\Http\Controllers\Api\ImportBatchController;
use App\Http\Controllers\Api\AuditLogController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn() => response()->json(['ok' => true]));

Route::middleware(['tenant.context'])->group(function () {
    Route::get('/tenant', fn() => response()->json(['status' => 'ok']));

    Route::post('/auth/login', function (Request $request) {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $tenantId = app()->bound('tenant_id')
            ? app('tenant_id')
            : $request->attributes->get('tenant_id');

        $user = User::query()
            ->where('email', $data['email'])
            ->when($tenantId, fn($q) => $q->where('tenant_id', $tenantId))
            ->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'tenant_id' => $user->tenant_id,
                'email' => $user->email,
            ],
        ]);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', fn(Request $request) => response()->json($request->user()));

        Route::post('/auth/logout', function (Request $request) {
            $request->user()?->currentAccessToken()?->delete();

            return response()->json(['message' => 'Logged out']);
        });

        Route::get('/academic-years', [AcademicYearController::class, 'index']);
        Route::get('/terms', [TermController::class, 'index']);
        Route::get('/enrollments', [EnrollmentController::class, 'index']);
        Route::get('/grades', [GradeController::class, 'index']);
        Route::get('/attendance-records', [AttendanceController::class, 'index']);

        Route::middleware('tenant.role:admin,director,teacher')->group(function () {
            Route::post('/grades', [GradeController::class, 'store']);
            Route::delete('/grades/{id}', [GradeController::class, 'destroy']);

            Route::post('/attendance-records', [AttendanceController::class, 'store']);
            Route::delete('/attendance-records/{id}', [AttendanceController::class, 'destroy']);
        });
        Route::middleware('tenant.role:admin,director')->group(function () {
            Route::post('/academic-years', [AcademicYearController::class, 'store']);
            Route::patch('/academic-years/{id}', [AcademicYearController::class, 'update']);
            Route::delete('/academic-years/{id}', [AcademicYearController::class, 'destroy']);

            Route::post('/terms', [TermController::class, 'store']);
            Route::patch('/terms/{id}', [TermController::class, 'update']);
            Route::delete('/terms/{id}', [TermController::class, 'destroy']);
            Route::post('/terms/{id}/set-current', [TermController::class, 'setCurrent']);

            Route::post('/enrollments', [EnrollmentController::class, 'store']);
            Route::delete('/enrollments/{id}', [EnrollmentController::class, 'destroy']);

            Route::get('/import-batches', [ImportBatchController::class, 'index']);
            Route::get('/import-batches/{id}', [ImportBatchController::class, 'show']);
            Route::post('/import-batches', [ImportBatchController::class, 'store']);
            Route::get('/audit-logs', [AuditLogController::class, 'index']);
        });


    });
});