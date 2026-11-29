<?php

namespace App\Http\Controllers;

use App\Services\CongregationHubApi;
use App\Support\DataTransformer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class WebsiteController extends Controller
{
    public function __construct(
        protected CongregationHubApi $api,
        protected DataTransformer $transformer,
    ) {}

    public function home()
    {
        $data = $this->api->homepage();
        App::setLocale($data['locale'] ?? 'en');
        $viewData = $this->transformer->transformHomepage($data);
        $viewData['googleAnalyticsId'] = $data['theme']['googleAnalyticsId'] ?? null;
        $theme = $data['theme']['name'] ?? config('website.theme');

        return $this->render("themes::pages.{$theme}.home", $viewData);
    }

    public function page(Request $request, string $path)
    {
        $query = $request->only(['year', 'month', 'search', 'speaker', 'series', 'book', 'page']);
        $data = $this->api->page($path, $query);
        App::setLocale($data['locale'] ?? 'en');
        $status = $data['_status'] ?? 200;
        $template = $data['_template'] ?? 'page';
        $theme = $data['theme']['name'] ?? config('website.theme');

        if ($status === 200 && $template === 'content-page' && ! empty($data['useDocument']) && ! empty($data['documentUrl'])) {
            $documentUrl = $data['documentUrl'];
            if (filter_var($documentUrl, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($documentUrl, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true)) {
                return redirect()->away($documentUrl);
            }
        }

        [$viewName, $viewData] = $this->transformer->transformPage($template, $path, $data);
        $viewData['googleAnalyticsId'] = $data['theme']['googleAnalyticsId'] ?? null;

        return $this->render("themes::pages.{$theme}.{$viewName}", $viewData, $status);
    }

    protected function render(string $themeView, array $viewData, int $status = 200)
    {
        return response()->view('layouts.app', [
            'themeView' => $themeView,
            'themeData' => $viewData,
            'siteTitle' => $viewData['siteTitle'] ?? null,
            'siteName' => $viewData['siteName'] ?? null,
        ], $status);
    }
}
