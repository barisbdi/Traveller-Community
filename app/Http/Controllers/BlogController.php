<?php

namespace App\Http\Controllers;

use App\Services\Blog;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Blog $blog): View
    {
        return view('blog.index', ['posts' => $blog->posts()]);
    }

    public function show(Blog $blog, string $slug): View
    {
        $posts = $blog->posts();

        return view('blog.show', [
            'post' => $posts->firstWhere('slug', $slug) ?? abort(404),
            'others' => $posts->where('slug', '!=', $slug)->take(2),
        ]);
    }
}
