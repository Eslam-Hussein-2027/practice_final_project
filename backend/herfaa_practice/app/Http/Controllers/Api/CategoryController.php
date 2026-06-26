<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;

class CategoryController extends Controller
{
    use ApiResponse;

    public function index()
    {
        return $this->success(CategoryResource::collection(Category::orderBy('name')->get()));
    }
}
