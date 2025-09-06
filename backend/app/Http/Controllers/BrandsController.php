<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Brand;

class BrandsController extends Controller
{
    public function getBrands() {
        $dataBrands = Brand::all();
        return response()->json($dataBrands);
    }
}
