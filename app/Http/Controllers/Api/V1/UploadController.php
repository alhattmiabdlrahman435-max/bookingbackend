<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Services\UploadService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly UploadService $uploadService
    ) {}

    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'bucket' => ['required', 'string', 'in:properties,avatars,banners,cities,categories,rooms'],
            'folder' => ['nullable', 'string', 'max:120', 'regex:/^[a-zA-Z0-9_\-\/]+$/'],
        ]);

        $bucket = $validated['bucket'];
        $user = $request->user();
        $role = $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role;

        if ($bucket !== 'avatars' && !in_array($role, [UserRole::Admin->value, UserRole::Owner->value], true)) {
            return $this->forbiddenResponse('غير مصرح لك برفع ملفات في هذا المجلد');
        }

        $folder = $validated['folder'] ?? ($bucket === 'avatars' ? $user->id : null);

        try {
            $url = $this->uploadService->upload(
                $request->file('file'),
                $bucket,
                $folder
            );

            return $this->successResponse(['url' => $url], 'تم رفع الملف بنجاح', 201);
        } catch (\Throwable $e) {
            return $this->errorResponse('فشل في رفع الملف: ' . $e->getMessage(), 500);
        }
    }
}
