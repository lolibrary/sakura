<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\SearchController as ApiSearchController;
use App\Http\Requests\Api\SearchRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Feature;
use App\Models\Filters\VisibilityFilter;
use App\Models\Item;
use App\Models\Tag;
use Illuminate\Support\Facades\App;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(SearchRequest $request)
    {
        $items = $this->post($request);
        $filters = $this->filters($request);

        return view('search', ['filters' => $filters, 'items' => $items, 'sort' => $request->sort]);
    }

    public function post(SearchRequest $request): View
    {
        $query = Item::query();
        $search = new ApiSearchController;
        $items = $search->search($request, $query);

        return view('components.search-results', ['items' => $items, 'max_year' => ((int)date('Y') + 3)]);
    }

    protected function filters(SearchRequest $request): string
    {
        // Closure so we don't have to edit this multiple places if things change
        $make_filters = function () {
            return view('components.filters', ['sections' => [
                'categories' => Category::cached()->filter(new VisibilityFilter)->sortBy('name'),
                'brands' => Brand::cached()->filter(new VisibilityFilter)->sortBy('name'),
                'features' => Feature::cached()->filter(new VisibilityFilter)->sortBy('name'),
                'colors' => Color::cached()->filter(new VisibilityFilter)->sortBy('name'),
                'tags' => Tag::cached()->filter(new VisibilityFilter)->sortBy('name'),
            ]])->render();
        };

        // Check if there are any filters set. If not, we can use cached renders.
        // 'search' doesn't count because it doesn't affect the filter view.
        $params = $request->all();
        $count = count($params);

        if ($count == 0 || ($count == 1 && array_key_exists('search', $params))) {
            $locale = App::getLocale();
            $filters = cache()->tags(['filters'])->get($locale);
            if (!$filters) {
                $filters = $make_filters();
                cache()->tags(['filters'])->forever($locale, $filters);

                return $filters;
            } else {
                return $filters;
            }
        } else {
            return $make_filters();
        }
    }
}
