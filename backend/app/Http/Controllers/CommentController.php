<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Comment;
use App\Models\Product;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommentController extends Controller
{
    public function sendComment($product_code, $user_code, Request $request)
    {
        try {
            $validated = $request->validate([
                "comment_content" => "required|string|max:1000"
            ], [
                'comment_content.required' => 'Vui lòng nhập nội dung bình luận',
                'comment_content.max' => 'Bình luận không được vượt quá 1000 ký tự'
            ]);

            $comment = Comment::create([
                'user_id' => $user_code,
                'product_id' => $product_code,
                'status' => 'Hiện thị',
                'comment_content' => $validated['comment_content'],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Đã gửi bình luận thành công',
                'comment' => $comment
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error sending comment: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gửi bình luận thất bại'
            ], 500);
        }
    }

    public function getCommentByIdProduct($product_id) 
    {
        try {
            $comments = Comment::with('user:id,name_user')
                ->where('product_id', $product_id)
                ->whereNull('parent_id')
                ->where('status', 'Hiện thị')
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($comment) {
                    return [
                        'id' => $comment->id,
                        'user_id' => $comment->user_id,
                        'product_id' => $comment->product_id,
                        'comment_content' => $comment->comment_content,
                        'status' => $comment->status,
                        'created_at' => $comment->created_at,
                        'updated_at' => $comment->updated_at,
                        'name_user' => $comment->user->name_user ?? 'Người dùng ẩn danh',
                        'has_admin_reply' => $comment->has_admin_reply,
                        'admin_replied_at' => $comment->admin_replied_at
                    ];
                });

            return response()->json($comments);
        } catch (\Exception $e) {
            Log::error('Error getting comments: ' . $e->getMessage());
            return response()->json([]);
        }
    }

    public function sendReply(Request $request)
    {
        try {
            $validated = $request->validate([
                'user_id' => 'required|integer',
                'comment_content' => 'required|string|max:1000',
                'product_id' => 'required|exists:products,id',
                'parent_id' => 'required|exists:comments,id',
            ], [
                'comment_content.required' => 'Vui lòng nhập nội dung trả lời',
                'comment_content.max' => 'Trả lời không được vượt quá 1000 ký tự',
                'parent_id.required' => 'Không tìm thấy bình luận gốc',
                'parent_id.exists' => 'Bình luận gốc không tồn tại'
            ]);

            $comment = Comment::create([
                'user_id' => $validated['user_id'],
                'product_id' => $validated['product_id'],
                'parent_id' => $validated['parent_id'],
                'comment_content' => $validated['comment_content'],
                'status' => 'Hiện thị'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Gửi trả lời thành công',
                'reply' => $comment
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error sending reply: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gửi trả lời thất bại'
            ], 500);
        }
    }

    public function getRepliesByProduct(Request $request) 
    {
        try {
            $productId = $request->query('product_id');
            $parentId = $request->query('parent_id');

            $query = Comment::with(['user:id,name_user'])
                ->whereNotNull('parent_id')
                ->where('status', 'Hiện thị');

            if ($productId) {
                $query->where('product_id', $productId);
            }

            if ($parentId) {
                $query->where('parent_id', $parentId);
            }

            $replies = $query->orderBy('created_at', 'asc')->get();

            $repliesWithParentInfo = $replies->map(function ($reply) {
                $parentComment = Comment::with('user:id,name_user')->find($reply->parent_id);
                
                return [
                    'id' => $reply->id,
                    'user_id' => $reply->user_id,
                    'product_id' => $reply->product_id,
                    'parent_id' => $reply->parent_id,
                    'comment_content' => $reply->comment_content,
                    'status' => $reply->status,
                    'created_at' => $reply->created_at,
                    'updated_at' => $reply->updated_at,
                    'current_user_name' => $reply->user->name_user ?? 'Người dùng ẩn danh',
                    'parent_user_name' => $parentComment->user->name_user ?? 'Người dùng ẩn danh'
                ];
            });

            return response()->json($repliesWithParentInfo);

        } catch (\Exception $e) {
            Log::error('Error getting replies: ' . $e->getMessage());
            return response()->json([]);
        }
    }

    public function getAdminRepliesForComment($comment_id) 
    {
        try {
            if (!Schema::hasTable('admin_replies')) {
                return response()->json([]);
            }

            $adminReplies = DB::table('admin_replies as ar')
                ->join('users as u', 'ar.admin_id', '=', 'u.id')
                ->where('ar.comment_id', $comment_id)
                ->where('ar.status', 'Hiện thị')
                ->select(
                    'ar.id',
                    'ar.reply_content as comment_content',
                    'ar.created_at',
                    'ar.updated_at',
                    'u.name_user as admin_name'
                )
                ->orderBy('ar.created_at', 'asc')
                ->get();

            return response()->json($adminReplies);

        } catch (\Exception $e) {
            Log::error('Error getting admin replies: ' . $e->getMessage());
            return response()->json([]);
        }
    }

    public function getCommentsWithReplies($product_id)
    {
        try {
            $comments = Comment::with(['user:id,name_user', 'replies.user:id,name_user'])
                ->where('product_id', $product_id)
                ->whereNull('parent_id')
                ->where('status', 'Hiện thị')
                ->orderBy('created_at', 'desc')
                ->get();

            $commentsData = $comments->map(function ($comment) {
                $replies = $comment->replies->map(function ($reply) {
                    return [
                        'id' => $reply->id,
                        'user_id' => $reply->user_id,
                        'product_id' => $reply->product_id,
                        'parent_id' => $reply->parent_id,
                        'comment_content' => $reply->comment_content,
                        'status' => $reply->status,
                        'created_at' => $reply->created_at,
                        'updated_at' => $reply->updated_at,
                        'current_user_name' => $reply->user->name_user ?? 'Người dùng ẩn danh',
                        'parent_user_name' => $comment->user->name_user ?? 'Người dùng ẩn danh'
                    ];
                });

                return [
                    'id' => $comment->id,
                    'user_id' => $comment->user_id,
                    'product_id' => $comment->product_id,
                    'comment_content' => $comment->comment_content,
                    'status' => $comment->status,
                    'created_at' => $comment->created_at,
                    'updated_at' => $comment->updated_at,
                    'name_user' => $comment->user->name_user ?? 'Người dùng ẩn danh',
                    'has_admin_reply' => $comment->has_admin_reply,
                    'admin_replied_at' => $comment->admin_replied_at,
                    'replies' => $replies
                ];
            });

            return response()->json($commentsData);

        } catch (\Exception $e) {
            Log::error('Error getting comments with replies: ' . $e->getMessage());
            return response()->json([]);
        }
    }
}