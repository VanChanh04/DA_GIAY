<?php
// app/Http/Controllers/ContactController.php

namespace App\Http\Controllers;

use App\Http\Requests\ContactMessageRequest;
use App\Models\ContactMessage;
use App\Mail\ContactNotificationMail;
use App\Mail\ContactConfirmationMail;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class ContactController extends Controller
{
    public function store(ContactMessageRequest $request): JsonResponse
    {
        try {
            // Rate limiting - 5 tin nhắn mỗi giờ per IP
            $key = 'contact-message:' . $request->ip();
            
            if (RateLimiter::tooManyAttempts($key, 10)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn đã gửi quá nhiều tin nhắn. Vui lòng thử lại sau 1 giờ.'
                ], 429);
            }

            // Lưu tin nhắn vào database
            $contactMessage = ContactMessage::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'subject' => $request->subject,
                'message' => $request->message,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // Increment rate limiter
            RateLimiter::hit($key, 3600); // 1 giờ

            try {
                // Gửi email thông báo cho admin (phath321@gmail.com)
                Mail::to('phath321@gmail.com')->send(
                    new ContactNotificationMail($contactMessage)
                );
                Log::info('Admin notification email sent successfully to phath321@gmail.com');
            } catch (\Exception $mailError) {
                Log::error('Failed to send admin notification email: ' . $mailError->getMessage(), [
                    'error' => $mailError->getMessage(),
                    'trace' => $mailError->getTraceAsString()
                ]);
                // Không dừng quá trình nếu gửi mail thất bại
            }

            try {
                // Gửi email xác nhận cho khách hàng
                Log::info('Attempting to send confirmation email to: ' . $contactMessage->email);
                
                Mail::to($contactMessage->email)->send(
                    new ContactConfirmationMail($contactMessage)
                );
                
                Log::info('Confirmation email sent successfully to ' . $contactMessage->email);
            } catch (\Exception $mailError) {
                Log::error('Failed to send confirmation email: ' . $mailError->getMessage(), [
                    'error' => $mailError->getMessage(),
                    'trace' => $mailError->getTraceAsString(),
                    'to_email' => $contactMessage->email,
                    'contact_id' => $contactMessage->id
                ]);
                // Không dừng quá trình nếu gửi mail thất bại
            }

            return response()->json([
                'success' => true,
                'message' => 'Tin nhắn đã được gửi thành công! Chúng tôi sẽ phản hồi sớm nhất có thể.',
                'contact_id' => $contactMessage->id
            ]);

        } catch (\Exception $e) {
            Log::error('Contact message error: ' . $e->getMessage(), [
                'request_data' => $request->all(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi gửi tin nhắn. Vui lòng thử lại sau.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    // Lấy danh sách tin nhắn (cho admin)
    public function index(Request $request): JsonResponse
    {
        try {
            $query = ContactMessage::query();

            // Filter theo status
            if ($request->has('status') && $request->status !== 'all') {
                $query->where('status', $request->status);
            }

            // Search theo name hoặc email
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('email', 'LIKE', "%{$search}%")
                      ->orWhere('subject', 'LIKE', "%{$search}%");
                });
            }

            // Pagination
            $messages = $query->recent()
                            ->paginate($request->get('per_page', 15));

            return response()->json([
                'success' => true,
                'data' => $messages
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching contact messages: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi khi tải danh sách tin nhắn.'
            ], 500);
        }
    }

    // Xem chi tiết tin nhắn
    public function show(ContactMessage $contactMessage): JsonResponse
    {
        try {
            // Đánh dấu đã đọc nếu chưa đọc
            if ($contactMessage->status === 'unread') {
                $contactMessage->markAsRead(auth()->user()->name ?? 'Admin');
            }

            return response()->json([
                'success' => true,
                'data' => $contactMessage
            ]);

        } catch (\Exception $e) {
            Log::error('Error showing contact message: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi khi tải tin nhắn.'
            ], 500);
        }
    }

    // Cập nhật status tin nhắn
    public function updateStatus(Request $request, ContactMessage $contactMessage): JsonResponse
    {
        try {
            $request->validate([
                'status' => 'required|in:unread,read,replied',
                'replied_by' => 'nullable|string|max:255'
            ]);

            if ($request->status === 'replied') {
                $contactMessage->markAsReplied($request->replied_by ?? auth()->user()->name ?? 'Admin');
            } else {
                $contactMessage->update([
                    'status' => $request->status,
                    'replied_by' => $request->replied_by
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật trạng thái thành công.',
                'data' => $contactMessage->fresh()
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating contact message status: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi khi cập nhật trạng thái.'
            ], 500);
        }
    }

    // Xóa tin nhắn
    public function destroy(ContactMessage $contactMessage): JsonResponse
    {
        try {
            $contactMessage->delete();

            return response()->json([
                'success' => true,
                'message' => 'Tin nhắn đã được xóa thành công.'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting contact message: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi khi xóa tin nhắn.'
            ], 500);
        }
    }

    // Thống kê tin nhắn
    public function stats(): JsonResponse
    {
        try {
            $stats = [
                'total' => ContactMessage::count(),
                'unread' => ContactMessage::unread()->count(),
                'read' => ContactMessage::read()->count(),
                'replied' => ContactMessage::replied()->count(),
                'today' => ContactMessage::whereDate('created_at', today())->count(),
                'this_week' => ContactMessage::whereBetween('created_at', [
                    now()->startOfWeek(), 
                    now()->endOfWeek()
                ])->count(),
                'this_month' => ContactMessage::whereMonth('created_at', now()->month)
                                            ->whereYear('created_at', now()->year)
                                            ->count()
            ];

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting contact stats: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi khi tải thống kê.'
            ], 500);
        }
    }
}