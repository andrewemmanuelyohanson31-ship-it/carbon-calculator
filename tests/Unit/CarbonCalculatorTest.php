<?php

namespace Tests\Unit;

use App\Services\CarbonCalculator;
use PHPUnit\Framework\TestCase;

class CarbonCalculatorTest extends TestCase
{
    private array $input = [
        'categories' => ['household', 'transport', 'others'],
        'household_size' => 2,
        'electricity_kwh' => 200, 'lpg_kg' => 3,                                    // 1140 + 105.84
        'car_km_week' => 100, 'car_km_per_litre' => 10, 'car_fuel' => 'petrol',     // 520 L * 2.31 / 0.95
        'flight_hours_year' => 2,                                                   // 180
        'clothing_items_month' => 2, 'electronics_year' => 1,                       // 360 + 100
        'recycles' => ['paper', 'plastic'],                                         // (314 - 79.9) * 2
    ];

    public function test_calculates_each_category(): void
    {
        $result = (new CarbonCalculator)->calculate($this->input);

        $this->assertEqualsWithDelta(1245.84, $result['household'], 0.01);
        $this->assertEqualsWithDelta(1444.42, $result['transport'], 0.01);
        $this->assertEqualsWithDelta(928.20, $result['others'], 0.01);
    }

    public function test_country_changes_electricity_diesel_and_motorbike_factors(): void
    {
        $in = ['categories' => ['household', 'transport'], 'household_size' => 1, 'electricity_kwh' => 100,
            'car_km_week' => 100, 'car_km_per_litre' => 10, 'car_fuel' => 'diesel', 'motorbike_km_week' => 100];
        $calc = new CarbonCalculator;
        // household = 1200 kWh × factor; transport = 520 L diesel × factor / 0.95 + 5200 km × motorbike
        $expected = [
            'id' => [816, 520 * 1.74 / 0.95 + 5200 * 0.058],
            'uk' => [248.4, 520 * 2.68 / 0.95 + 5200 * 0.114],
            'us' => [447.6, 520 * 2.68 / 0.95 + 5200 * 0.114],
        ];

        foreach ($expected as $country => [$household, $transport]) {
            $result = $calc->calculate(['country' => $country] + $in);
            $this->assertEqualsWithDelta($household, $result['household'], 0.01, $country);
            $this->assertEqualsWithDelta($transport, $result['transport'], 0.01, $country);
        }
    }

    public function test_only_chosen_categories_are_calculated(): void
    {
        $result = (new CarbonCalculator)->calculate(['categories' => ['transport']] + $this->input);

        $this->assertSame(['transport'], array_keys($result));
    }

    public function test_rating_bands_per_person(): void
    {
        $calc = new CarbonCalculator;

        $this->assertSame('Low', $calc->rating(0)['label']);
        $this->assertSame('Low', $calc->rating(1999)['label']);
        $this->assertSame('Moderate', $calc->rating(2000)['label']);
        $this->assertSame('High', $calc->rating(4700)['label']);
        $this->assertSame('Very high', $calc->rating(10000)['label']);
        $this->assertSame('Very high', $calc->rating(50000)['label']);
    }

    public function test_recommendations_are_sorted_and_skip_what_is_already_done(): void
    {
        $tips = (new CarbonCalculator)->recommendations($this->input);
        $titles = array_column($tips, 'title');

        $this->assertContains('Start recycling metal', $titles);
        $this->assertNotContains('Start recycling paper', $titles);
        $savings = array_column($tips, 'saving');
        $sorted = $savings;
        rsort($sorted);
        $this->assertSame($sorted, $savings);
    }
}
