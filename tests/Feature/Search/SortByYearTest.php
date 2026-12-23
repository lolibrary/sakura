<?php

namespace Tests\Feature\Search;

use App\Enums\Status;
use App\Models\Brand;
use App\Models\Item;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SortByYearTest extends TestCase
{
    use DatabaseTransactions;

    private const int RESULTS_PER_PAGE = 24;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_newest_years_come_first_with_unknown_years_last(): void
    {
        $brand = $this->createBrand();
        $this->createItemsForYears($brand, [2010, null, 2020, 1995]);

        $this->search($brand, ['sort' => 'year_new'])
            ->assertSeeInOrder(['Dress 2020', 'Dress 2010', 'Dress 1995', 'Dress unknown']);
    }

    public function test_oldest_years_come_first_with_unknown_years_last(): void
    {
        $brand = $this->createBrand();
        $this->createItemsForYears($brand, [2010, null, 2020, 1995]);

        $this->search($brand, ['sort' => 'year_old'])
            ->assertSeeInOrder(['Dress 1995', 'Dress 2010', 'Dress 2020', 'Dress unknown']);
    }

    public function test_sorting_respects_search_text_and_filters(): void
    {
        $brand = $this->createBrand();
        $this->createItemsForYears($brand, [2010, null, 2020, 1995]);
        $this->createItem($brand, 'Skirt 2015', 2015);
        $this->createItemsForYears($this->createBrand(), [2012]);

        $this->search($brand, ['sort' => 'year_old', 'search' => 'Dress', 'year' => '2000,2020'])
            ->assertSeeInOrder(['Dress 2010', 'Dress 2020'])
            ->assertDontSee(['Dress 1995', 'Dress 2012', 'Dress unknown', 'Skirt 2015']);
    }

    #[DataProvider('yearSorts')]
    public function test_every_item_appears_exactly_once_across_pages(string $sort): void
    {
        $brand = $this->createBrand();
        $itemCount = self::RESULTS_PER_PAGE * 2 + 1;

        foreach (range(1, $itemCount) as $itemNumber) {
            $this->createItem($brand, "Dress number $itemNumber.", 2010);
        }

        $pages = array_map(
            fn (int $page): string => $this->search($brand, ['sort' => $sort, 'page' => $page])->getContent(),
            [1, 2, 3],
        );

        preg_match_all('/title="(Dress number \d+\.)"/', implode($pages), $matches);

        $this->assertCount($itemCount, $matches[1]);
        $this->assertCount($itemCount, array_unique($matches[1]));
        $this->assertSame(Item::where('brand_id', $brand->id)->orderBy('id')->pluck('english_name')->all(), $matches[1]);
    }

    #[DataProvider('yearSorts')]
    public function test_page_links_and_selected_option_keep_the_sort(string $sort): void
    {
        $brand = $this->createBrand();
        $this->createItemsForYears($brand, array_fill(0, self::RESULTS_PER_PAGE + 1, 2010));

        $this->search($brand, ['sort' => $sort])
            ->assertSee("sort=$sort&amp;page=2", false)
            ->assertSee("<option value=\"$sort\" selected>", false);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    #[DataProvider('missingOrInvalidSorts')]
    public function test_missing_or_invalid_sort_falls_back_to_newest_added(array $parameters): void
    {
        $brand = $this->createBrand();
        $this->createItemsForYears($brand, [2010, null, 2020]);

        $this->search($brand, $parameters)
            ->assertSeeInOrder(['Dress 2020', 'Dress unknown', 'Dress 2010'])
            ->assertSee('<option value="added_new" selected>', false);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function yearSorts(): array
    {
        return [
            'newest first' => ['year_new'],
            'oldest first' => ['year_old'],
        ];
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function missingOrInvalidSorts(): array
    {
        return [
            'missing' => [[]],
            'unknown' => [['sort' => 'year; drop table items']],
            'array' => [['sort' => ['year_new']]],
        ];
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function search(Brand $brand, array $parameters): TestResponse
    {
        return $this->get(route('search', ['brands' => [$brand->slug], ...$parameters]))->assertOk();
    }

    private function createBrand(): Brand
    {
        $slug = Str::uuid()->toString();
        $brand = (new Brand)->forceFill(['slug' => $slug, 'short_name' => $slug, 'name' => 'Brand']);
        $brand->save();

        return $brand;
    }

    /**
     * @param  list<?int>  $years
     */
    private function createItemsForYears(Brand $brand, array $years): void
    {
        foreach ($years as $secondsAfterFirstItem => $year) {
            $this->createItem($brand, 'Dress '.($year ?? 'unknown'), $year, $secondsAfterFirstItem);
        }
    }

    private function createItem(Brand $brand, string $name, ?int $year, int $secondsAfterFirstItem = 0): void
    {
        (new Item)->forceFill([
            'english_name' => $name,
            'slug' => Str::uuid()->toString(),
            'year' => $year,
            'status' => Status::Published,
            'brand_id' => $brand->id,
            'user_id' => Str::uuid()->toString(),
            'images' => [],
            'created_at' => now()->startOfDay()->addSeconds($secondsAfterFirstItem),
        ])->saveQuietly();
    }
}
