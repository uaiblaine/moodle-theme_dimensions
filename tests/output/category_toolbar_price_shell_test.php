<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Theme Dimensions - The toolbar's hidden price shell and the shelf of the price orders
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_dimensions\output;

use PHPUnit\Framework\Attributes\CoversClass;
use theme_dimensions\local\category\branding;
use theme_dimensions\local\category\criteria;
use theme_dimensions\local\category\population;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../local/category/fixture.php');

/**
 * A flat page drawn without the price offer still hands the client the price group and the two price orders, hidden,
 * so an answer that brings the offer shows them with no reload; nothing of it reaches the form a reader submits.
 *
 * @package    theme_dimensions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(category_toolbar::class)]
final class category_toolbar_price_shell_test extends \advanced_testcase {
    use \theme_dimensions\local\category\fixture;

    /**
     * A site selling through enrol_fee, with a category whose default is the flat A-Z list, a free course in it and
     * a paid one hidden from the reader until a test shows it.
     *
     * @return array [category id, paid course id]
     */
    private function site(): array {
        $this->resetAfterTest();
        $this->enable_enrol('fee');
        $this->enable_enrol('self');
        set_config('currency', 'BRL', 'enrol_fee');
        set_config('cost', 0, 'enrol_fee');
        set_config(population::SETTING_STATESORT, '1', 'theme_dimensions');
        $categoryid = (int) self::getDataGenerator()->create_category()->id;
        branding::save($categoryid, (object) ['defaultsort' => criteria::SORT_NAME]);
        $free = self::getDataGenerator()->create_course(['category' => $categoryid, 'fullname' => 'Free']);
        $this->enable_instance((int) $free->id, 'self', ['customint6' => 1]);
        $paid = self::getDataGenerator()->create_course(['category' => $categoryid, 'fullname' => 'Paid', 'visible' => 0]);
        enrol_get_plugin('fee')->add_instance($paid, ['cost' => 290, 'currency' => 'BRL', 'roleid' => 5]);
        $this->become(self::getDataGenerator()->create_user());
        return [$categoryid, (int) $paid->id];
    }

    /**
     * The toolbar of one request, its context and its markup.
     *
     * @param int $categoryid The category.
     * @param array $options The request's options.
     * @return array [context, DOMXPath over the markup]
     */
    private function draw(int $categoryid, array $options): array {
        global $PAGE;
        $PAGE = new \moodle_page();
        self::forget();
        $criteria = new criteria($categoryid, $options);
        $result = population::resolve($criteria);
        $toolbar = new category_toolbar($categoryid, $criteria, $result, category_toolbar::VIEW_CARDS);
        $context = $toolbar->export_for_template($PAGE->get_renderer('core'));
        $html = $PAGE->get_renderer('core')->render_from_template('theme_dimensions/category_toolbar', $context);
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>');
        libxml_clear_errors();
        return [$context, new \DOMXPath($dom)];
    }

    /**
     * The price group's fieldset, or null.
     *
     * @param \DOMXPath $xpath The markup.
     * @return \DOMElement|null
     */
    private static function price_group(\DOMXPath $xpath): ?\DOMElement {
        $found = $xpath->query('//fieldset[@data-region="dim-vitrine-group"][@data-name="price"]');
        return $found->length === 1 ? $found->item(0) : null;
    }

    /**
     * The values of the price orders: those items of "Sort by", and those on the shelf.
     *
     * @param \DOMXPath $xpath The markup.
     * @return array [in the menu, on the shelf]
     */
    private static function price_orders(\DOMXPath $xpath): array {
        $values = static function (\DOMNodeList $nodes): array {
            $out = [];
            foreach ($nodes as $node) {
                $out[] = $node->getAttribute('value');
            }
            return $out;
        };
        $item = 'button[@data-action="dim-organise"][@name="sort"][@value="lowprice" or @value="highprice"]';
        return [
            $values($xpath->query('//div[@data-region="dim-organise-group"][@data-name="sort"]/' . $item)),
            $values($xpath->query('//template[@data-region="dim-price-orders"]/' . $item)),
        ];
    }

    /**
     * A flat page with no price on offer draws the group as a hidden shell with no radio and the two orders on the
     * shelf; once a paid course is shown, the group is the real one, shown, and the orders are items of "Sort by".
     */
    public function test_a_flat_page_without_the_offer_hands_the_client_a_hidden_shell(): void {
        global $DB;
        [$categoryid, $paidid] = $this->site();

        [$context, $xpath] = $this->draw($categoryid, ['sort' => criteria::SORT_NAME]);
        $this->assertSame([], $context->pricefacets, 'The precondition: the page offers no price.');
        $shell = self::price_group($xpath);
        $this->assertNotNull($shell, 'The shell is drawn.');
        $this->assertTrue($shell->hasAttribute('hidden'), 'Hidden until an answer brings the facet.');
        $this->assertSame('Price', trim($xpath->query('./legend', $shell)->item(0)->textContent));
        $this->assertSame(1, $xpath->query('./div[@data-region="dim-pill-track"]', $shell)->length, 'The track the client fills.');
        $this->assertSame(0, $xpath->query('.//input', $shell)->length, 'No radio: nothing of it is posted.');
        $fields = $xpath->query('//input[@name="' . criteria::PARAM_PRICE . '"]');
        $this->assertSame(0, $fields->length, 'No price field in the form.');
        $this->assertTrue(
            $xpath->query('//details[@data-region="dim-filters"]')->item(0)->hasAttribute('hidden'),
            'The shell alone keeps the Filters control hidden.'
        );
        $this->assertSame([[], [criteria::SORT_LOWPRICE, criteria::SORT_HIGHPRICE]], self::price_orders($xpath));

        // The control: the offer, the real group and the items, and neither shell nor shelf.
        $DB->set_field('course', 'visible', 1, ['id' => $paidid]);
        [$context, $xpath] = $this->draw($categoryid, ['sort' => criteria::SORT_NAME]);
        $this->assertNotSame([], $context->pricefacets);
        $group = self::price_group($xpath);
        $this->assertNotNull($group, 'One price group, the shell not beside it.');
        $this->assertFalse($group->hasAttribute('hidden'));
        $this->assertGreaterThan(0, $xpath->query('.//input[@name="price"]', $group)->length);
        $this->assertSame([[criteria::SORT_LOWPRICE, criteria::SORT_HIGHPRICE], []], self::price_orders($xpath));
    }

    /**
     * Neither the grouped page (whose change to a flat one is a page load) nor a site without a selling plugin is
     * handed a shell or a shelf: no answer there can bring the offer.
     */
    public function test_no_shell_where_no_answer_can_offer_a_price(): void {
        [$categoryid] = $this->site();
        [, $xpath] = $this->draw($categoryid, ['sort' => criteria::SORT_CATEGORY]);
        $this->assertNull(self::price_group($xpath), 'The grouped page.');
        $this->assertSame([[], []], self::price_orders($xpath));

        // The control: the same category's flat page has both.
        [, $xpath] = $this->draw($categoryid, ['sort' => criteria::SORT_NAME]);
        $this->assertNotNull(self::price_group($xpath));
        $this->assertSame([[], [criteria::SORT_LOWPRICE, criteria::SORT_HIGHPRICE]], self::price_orders($xpath));

        set_config('enrol_plugins_enabled', 'manual,self');
        [, $xpath] = $this->draw($categoryid, ['sort' => criteria::SORT_NAME]);
        $this->assertNull(self::price_group($xpath), 'No selling plugin enabled.');
        $this->assertSame([[], []], self::price_orders($xpath));
    }
}
