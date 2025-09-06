<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;

class CategoriesController extends Controller
{
    public function getCollection() {
        $dataCollection = Category::whereIn('id', [4, 5, 6])->get();
        return response()->json($dataCollection);
    }
}
