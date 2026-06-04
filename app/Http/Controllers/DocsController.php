<?php

namespace App\Http\Controllers;

use App\Support\Docs;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class DocsController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->render($request, Docs::defaultSlug());
    }

    public function show(Request $request, string $slug): Response
    {
        return $this->render($request, $slug);
    }

    protected function render(Request $request, string $slug): Response
    {
        $page = Docs::findPage($slug);

        if ($page === null) {
            throw new NotFoundHttpException("Docs page [{$slug}] not found.");
        }

        $rendered = Docs::render($page['file']);

        return Inertia::render('docs/show', [
            'navigation' => Docs::navigation(),
            'page' => [
                'slug' => $page['slug'],
                'title' => $page['title'],
                'section' => $page['section'],
                'html' => $rendered['html'],
                'toc' => $rendered['toc'],
                'prev' => $page['prev'],
                'next' => $page['next'],
            ],
            'inAdmin' => $request->user() !== null
                && str_starts_with($request->path(), 'admin/docs'),
        ]);
    }
}
