<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin\Comment;
use App\Models\Admin\AdminReply;
use App\Models\Admin\User;
use App\Models\Admin\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AdminComments extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            Log::info('AdminComments index called', $request->all());

            $query = Comment::query();

            // Safe relationships loading
            try {
                $with = ['user:id,name_user,email'];
                
                // Check if product relationship exists - sửa tên trường
                if (method_exists(Comment::class, 'product')) {
                    $with[] = 'product:id,product_name';
                }
                
                // Check if adminReplies relationship exists and table exists
                if (Schema::hasTable('admin_replies') && method_exists(Comment::class, 'adminReplies')) {
                    $with['adminReplies'] = function($q) {
                        $q->with('admin:id,name_user,email')->where('status', 'Hiện thị');
                    };
                }
                
                $query = $query->with($with);
            } catch (\Exception $e) {
                Log::warning('Error loading relationships: ' . $e->getMessage());
                // Continue without relationships
            }

            $query->orderBy('created_at', 'desc');

            // Filters
            if ($request->has('status') && in_array($request->status, ['Hiện thị', 'Ẩn'])) {
                $query->where('status', $request->status);
            }

            if ($request->has('product_id')) {
                $query->where('product_id', $request->product_id);
            }

            if ($request->has('user_id')) {
                $query->where('user_id', $request->user_id);
            }

            // Admin reply filter
            if ($request->has('replied')) {
                if (Schema::hasColumn('comments', 'has_admin_reply')) {
                    if ($request->replied === 'yes') {
                        $query->where('has_admin_reply', true);
                    } elseif ($request->replied === 'no') {
                        $query->where('has_admin_reply', false);
                    }
                }
            }

            // Search
            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('comment_content', 'like', '%' . $search . '%');
                    
                    // Safe user search
                    try {
                        $q->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name_user', 'like', '%' . $search . '%')
                                     ->orWhere('email', 'like', '%' . $search . '%');
                        });
                    } catch (\Exception $e) {
                        Log::warning('User search failed: ' . $e->getMessage());
                    }
                });
            }

            $perPage = min($request->get('per_page', 15), 100);
            $comments = $query->paginate($perPage);

            Log::info('Comments fetched successfully', ['count' => $comments->count()]);

            return response()->json([
                'success' => true,
                'data' => $comments
            ]);

        } catch (\Exception $e) {
            Log::error('AdminComments index error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy danh sách bình luận',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error'
            ], 500);
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $query = Comment::query();
            
            try {
                $with = ['user:id,name_user,email'];
                
                if (method_exists(Comment::class, 'product')) {
                    $with[] = 'product:id,product_name';
                }
                
                if (Schema::hasTable('admin_replies') && method_exists(Comment::class, 'adminReplies')) {
                    $with[] = 'adminReplies.admin:id,name_user,email';
                }
                
                $query = $query->with($with);
            } catch (\Exception $e) {
                Log::warning('Error loading show relationships: ' . $e->getMessage());
            }
            
            $comment = $query->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $comment
            ]);

        } catch (\Exception $e) {
            Log::error('AdminComments show error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy bình luận',
                'error' => config('app.debug') ? $e->getMessage() : 'Not Found'
            ], 404);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'user_id' => 'required|exists:users,id',
                'product_id' => 'required|exists:products,id',
                'comment_content' => 'required|string|max:1000',
                'status' => 'nullable|in:Hiện thị,Ẩn'
            ]);

            $validatedData['status'] = $validatedData['status'] ?? 'Hiện thị';
            $comment = Comment::create($validatedData);
            
            try {
                $comment->load(['user', 'product']);
            } catch (\Exception $e) {
                Log::warning('Error loading store relationships: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Tạo bình luận thành công',
                'data' => $comment
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('AdminComments store error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi tạo bình luận',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error'
            ], 500);
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        try {
            $comment = Comment::findOrFail($id);
            
            $validatedData = $request->validate([
                'comment_content' => 'sometimes|required|string|max:1000',
                'status' => 'sometimes|required|in:Hiện thị,Ẩn'
            ]);

            $comment->update($validatedData);
            
            try {
                $comment->load(['user', 'product']);
            } catch (\Exception $e) {
                Log::warning('Error loading update relationships: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật bình luận thành công',
                'data' => $comment
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('AdminComments update error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi cập nhật bình luận',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error'
            ], 500);
        }
    }

    public function hide($id): JsonResponse
    {
        return $this->updateStatus($id, 'Ẩn', 'ẩn');
    }

    public function showComment($id): JsonResponse
    {
        return $this->updateStatus($id, 'Hiện thị', 'hiển thị');
    }

    public function approve($id): JsonResponse
    {
        return $this->updateStatus($id, 'Hiện thị', 'duyệt');
    }

    private function updateStatus($id, $status, $action): JsonResponse
    {
        try {
            $comment = Comment::findOrFail($id);
            $comment->update(['status' => $status]);

            return response()->json([
                'success' => true,
                'message' => "Đã {$action} bình luận thành công",
                'data' => $comment
            ]);

        } catch (\Exception $e) {
            Log::error("AdminComments {$action} error: " . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => "Lỗi khi {$action} bình luận",
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error'
            ], 500);
        }
    }

    public function bulkUpdateStatus(Request $request): JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'exists:comments,id',
                'status' => 'required|in:Hiện thị,Ẩn'
            ]);

            $updatedCount = Comment::whereIn('id', $validatedData['ids'])
                ->update(['status' => $validatedData['status']]);

            return response()->json([
                'success' => true,
                'message' => "Đã cập nhật trạng thái cho {$updatedCount} bình luận",
                'updated_count' => $updatedCount
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('AdminComments bulkUpdateStatus error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi cập nhật hàng loạt',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error'
            ], 500);
        }
    }

    public function destroy($id): JsonResponse
    {
        try {
            $comment = Comment::findOrFail($id);
            
            DB::beginTransaction();
            
            if (Schema::hasTable('admin_replies')) {
                try {
                    AdminReply::where('comment_id', $id)->delete();
                } catch (\Exception $e) {
                    Log::warning('Error deleting admin replies: ' . $e->getMessage());
                }
            }
            
            $comment->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Đã xóa bình luận thành công'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('AdminComments destroy error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi xóa bình luận',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error'
            ], 500);
        }
    }

    public function replyToComment(Request $request, $commentId): JsonResponse
    {
        if (!Schema::hasTable('admin_replies')) {
            return response()->json([
                'success' => false,
                'message' => 'Tính năng trả lời chưa được cài đặt'
            ], 400);
        }

        try {
            $request->validate([
                'reply_content' => 'required|string|min:1|max:1000'
            ]);

            $comment = Comment::findOrFail($commentId);
            $adminId = Auth::id();

            DB::beginTransaction();

            $adminReply = AdminReply::create([
                'comment_id' => $commentId,
                'admin_id' => $adminId,
                'reply_content' => $request->reply_content,
                'status' => 'Hiện thị'
            ]);

            if (Schema::hasColumn('comments', 'has_admin_reply')) {
                $comment->update([
                    'has_admin_reply' => true,
                    'admin_replied_at' => now()
                ]);
            }

            DB::commit();

            try {
                $adminReply->load(['admin:id,name_user,email', 'comment.user:id,name_user,email']);
            } catch (\Exception $e) {
                Log::warning('Error loading reply relationships: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'data' => $adminReply,
                'message' => 'Trả lời comment thành công'
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('AdminComments replyToComment error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi trả lời comment',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error'
            ], 500);
        }
    }

    public function getCommentReplies($commentId): JsonResponse
    {
        if (!Schema::hasTable('admin_replies')) {
            return response()->json([
                'success' => true,
                'data' => [],
                'message' => 'Không có phản hồi nào'
            ]);
        }

        try {
            $replies = AdminReply::with(['admin:id,name_user,email'])
                ->where('comment_id', $commentId)
                ->orderBy('created_at', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $replies,
                'message' => 'Lấy danh sách phản hồi thành công'
            ]);

        } catch (\Exception $e) {
            Log::error('AdminComments getCommentReplies error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy danh sách phản hồi',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error'
            ], 500);
        }
    }

    public function updateReply(Request $request, $replyId): JsonResponse
    {
        if (!Schema::hasTable('admin_replies')) {
            return response()->json([
                'success' => false,
                'message' => 'Tính năng trả lời chưa được cài đặt'
            ], 400);
        }

        try {
            $request->validate([
                'reply_content' => 'sometimes|required|string|min:1|max:1000',
                'status' => 'sometimes|required|in:Hiện thị,Ẩn'
            ]);

            $reply = AdminReply::findOrFail($replyId);
            $reply->update($request->only(['reply_content', 'status']));

            try {
                $reply->load(['admin:id,name_user,email']);
            } catch (\Exception $e) {
                Log::warning('Error loading reply update relationships: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'data' => $reply,
                'message' => 'Cập nhật phản hồi thành công'
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('AdminComments updateReply error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi cập nhật phản hồi',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error'
            ], 500);
        }
    }

    public function deleteReply($replyId): JsonResponse
    {
        if (!Schema::hasTable('admin_replies')) {
            return response()->json([
                'success' => false,
                'message' => 'Tính năng trả lời chưa được cài đặt'
            ], 400);
        }

        try {
            $reply = AdminReply::findOrFail($replyId);
            
            DB::beginTransaction();
            
            $commentId = $reply->comment_id;
            $reply->delete();

            if (Schema::hasColumn('comments', 'has_admin_reply')) {
                $remainingReplies = AdminReply::where('comment_id', $commentId)->count();
                if ($remainingReplies === 0) {
                    Comment::where('id', $commentId)->update([
                        'has_admin_reply' => false,
                        'admin_replied_at' => null
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Xóa phản hồi thành công'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('AdminComments deleteReply error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi xóa phản hồi',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error'
            ], 500);
        }
    }

    public function getStats(): JsonResponse
    {
        try {
            $stats = [
                'total' => Comment::count(),
                'approved' => Comment::where('status', 'Hiện thị')->count(),
                'hidden' => Comment::where('status', 'Ẩn')->count(),
                'replied' => 0,
                'pending_reply' => 0,
                'today' => Comment::whereDate('created_at', today())->count(),
                'this_week' => Comment::whereBetween('created_at', [
                    now()->startOfWeek(),
                    now()->endOfWeek()
                ])->count(),
                'this_month' => Comment::whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)->count(),
                'total_admin_replies' => 0
            ];

            if (Schema::hasColumn('comments', 'has_admin_reply')) {
                try {
                    $stats['replied'] = Comment::where('has_admin_reply', true)->count();
                    $stats['pending_reply'] = Comment::where('has_admin_reply', false)->count();
                } catch (\Exception $e) {
                    Log::warning('Error counting admin replies: ' . $e->getMessage());
                }
            } else {
                $stats['pending_reply'] = $stats['total'];
            }

            if (Schema::hasTable('admin_replies')) {
                try {
                    $stats['total_admin_replies'] = AdminReply::count();
                } catch (\Exception $e) {
                    Log::warning('Error counting admin replies table: ' . $e->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('AdminComments getStats error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi lấy thống kê',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error'
            ], 500);
        }
    }
}