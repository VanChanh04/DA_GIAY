<?php

namespace App\Http\Controllers;

use App\Models\Wishlist;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    public function addToWishlist(Request $request)
    {
        try {
            $request->validate([
                'user_id' => 'required|exists:users,id',
                'product_id' => 'required|exists:products,id'
            ]);

            $existingWishlist = Wishlist::where('user_id', $request->user_id)
                                      ->where('product_id', $request->product_id)
                                      ->first();

            if ($existingWishlist) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sản phẩm đã có trong danh sách yêu thích'
                ], 400);
            }

            $wishlist = Wishlist::create([
                'user_id' => $request->user_id,
                'product_id' => $request->product_id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Đã thêm vào danh sách yêu thích',
                'data' => $wishlist
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function removeFromWishlist(Request $request)
    {
        try {
            $request->validate([
                'user_id' => 'required|exists:users,id',
                'product_id' => 'required|exists:products,id'
            ]);

            $wishlist = Wishlist::where('user_id', $request->user_id)
                               ->where('product_id', $request->product_id)
                               ->first();

            if (!$wishlist) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sản phẩm không có trong danh sách yêu thích'
                ], 404);
            }

            $wishlist->delete();

            return response()->json([
                'success' => true,
                'message' => 'Đã xóa khỏi danh sách yêu thích'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getAllWishlist(Request $request)
    {
        try {
            $request->validate([
                'user_id' => 'required|exists:users,id'
            ]);

            $wishlists = Wishlist::with(['product.images', 'product.category'])
                                ->where('user_id', $request->user_id)
                                ->get();

            return response()->json([
                'success' => true,
                'wishlist' => $wishlists
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function checkWishlist(Request $request)
    {
        try {
            $request->validate([
                'user_id' => 'required|exists:users,id',
                'product_id' => 'required|exists:products,id'
            ]);

            $exists = Wishlist::where('user_id', $request->user_id)
                             ->where('product_id', $request->product_id)
                             ->exists();

            return response()->json([
                'success' => true,
                'exists' => $exists
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    public function deleteWishlist(Request $request)
    {
        try {
            $request->validate([
                'user_id' => 'required|exists:users,id',
                'product_id' => 'required|exists:products,id'
            ]);

            $deleted = Wishlist::where('user_id', $request->user_id)
                              ->where('product_id', $request->product_id)
                              ->delete();

            if ($deleted) {
                return response()->json([
                    'success' => true,
                    'message' => 'Đã xóa sản phẩm khỏi danh sách yêu thích'
                ], 200);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy sản phẩm trong danh sách yêu thích'
                ], 404);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }
}