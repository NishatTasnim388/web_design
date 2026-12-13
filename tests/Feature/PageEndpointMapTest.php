<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

/**
 * Day 51: how the Blade pages and the Laravel routes are connected.
 *
 * With the demo data, the main pages of the customer, the team member and the admin are opened.
 * Every form on them must point to a route that exists with the form's method (POST, PUT, DELETE),
 * and every link to another page of this website must open without an error.
 * The map of page -> route -> controller is in docs/code_review_day51_pages_and_endpoints.md.
 */
class PageEndpointMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_form_and_link_on_the_customer_pages_goes_to_a_real_route(): void
    {
        $this->seed();
        $customer = User::where('email', 'tanvir@demo.test')->firstOrFail();

        $pages = ['/customer', '/customer/orders', '/customer/orders/new', '/customer/assistant'];
        foreach (Order::where('customer_id', $customer->id)->get() as $order) {
            $pages[] = '/customer/orders/'.$order->id;
            if ($order->status == Order::PREVIEW_SENT) {
                $pages[] = '/customer/orders/'.$order->id.'/preview';
            }
        }

        $this->checkPages($customer, $pages, 3);
    }

    public function test_every_form_and_link_on_the_team_pages_goes_to_a_real_route(): void
    {
        $this->seed();
        $member = User::where('email', 'team@webdesign.test')->firstOrFail();

        $pages = ['/team'];
        foreach ($member->assignedTasks as $task) {
            $pages[] = '/team/tasks/'.$task->id;
        }

        $this->checkPages($member, $pages, 2);
    }

    public function test_every_form_and_link_on_the_admin_pages_goes_to_a_real_route(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@webdesign.test')->firstOrFail();

        $pages = ['/admin', '/admin/orders', '/admin/projects', '/admin/revisions', '/admin/portfolio', '/admin/team'];
        foreach (Order::all() as $order) {
            $pages[] = '/admin/orders/'.$order->id; // an order in every status the demo data has
        }
        foreach (\App\Models\Project::all() as $project) {
            $pages[] = '/admin/projects/'.$project->id;
        }
        foreach (\App\Models\Task::all() as $task) {
            $pages[] = '/admin/tasks/'.$task->id.'/edit';
        }

        $this->checkPages($admin, $pages, 12);
    }

    /** Regression for Day 51: "Need your action" must also count an order waiting for the 70% payment. */
    public function test_an_order_waiting_for_the_final_payment_needs_the_customers_action(): void
    {
        $this->seed();
        $customer = User::where('email', 'tanvir@demo.test')->firstOrFail();
        $order = Order::where('customer_id', $customer->id)->where('status', Order::PREVIEW_SENT)->firstOrFail();
        $before = $this->actionCount($customer);

        // The customer approves the preview: now the 70% is waiting for him, so the count stays the same
        $order->update(['status' => Order::PREVIEW_APPROVED]);
        $this->assertEquals($before, $this->actionCount($customer));

        // Once everything is paid or delivered it no longer needs him
        $order->update(['status' => Order::FULLY_PAID]);
        $this->assertEquals($before - 1, $this->actionCount($customer));
    }

    // ---------------------------------------------------------------------

    private function actionCount(User $customer): int
    {
        $html = $this->actingAs($customer)->get('/customer')->assertOk()->getContent();
        $xpath = $this->xpath($html);
        $label = $xpath->query("//*[normalize-space(text())='Need your action']")->item(0);
        $this->assertNotNull($label, 'The "Need your action" card is missing.');

        // The number is in the same card, in the element after the label
        preg_match('/Need your action\s*<\/[^>]+>\s*<[^>]+>\s*(\d+)/s', $html, $m);

        return (int) ($m[1] ?? -1);
    }

    /** Opens each page as this user and checks its forms and links. $minForms = how many forms all pages together must have. */
    private function checkPages(User $user, array $pages, int $minForms): void
    {
        $forms = 0;
        $links = [];

        foreach ($pages as $page) {
            $response = $this->actingAs($user)->get($page);
            $this->assertTrue(in_array($response->getStatusCode(), [200]), "$page gave ".$response->getStatusCode());
            $xpath = $this->xpath($response->getContent());

            foreach ($xpath->query('//main//form | //aside//form | //header//form') as $form) {
                $path = $this->localPath($form->getAttribute('action'));
                $this->assertNotNull($path, "A form on $page has an address outside this website.");

                $method = strtoupper($form->getAttribute('method') ?: 'GET');
                $spoof = $xpath->query('.//input[@name="_method"]', $form)->item(0);
                if ($spoof) {
                    $method = strtoupper($spoof->getAttribute('value'));
                }

                $this->assertRouteExists($path, $method, "form on $page");
                $forms++;
            }

            foreach ($xpath->query('//a[@href]') as $a) {
                $path = $this->localPath($a->getAttribute('href'));
                if ($path !== null && $path !== '' && ! str_starts_with($path, '/attachments')) {
                    $links[$path] = $page;
                }
            }
        }

        $this->assertGreaterThanOrEqual($minForms, $forms, 'The pages should have forms to check.');

        // Every link opens (a redirect to the user's own page is fine; a 404 or 500 is not)
        foreach ($links as $path => $foundOn) {
            $status = $this->actingAs($user)->get($path)->getStatusCode();
            $this->assertLessThan(400, $status, "The link $path (on $foundOn) gave $status.");
        }
    }

    private function assertRouteExists(string $path, string $method, string $where): void
    {
        try {
            Route::getRoutes()->match(Request::create($path, $method));
            $this->addToAssertionCount(1);
        } catch (HttpExceptionInterface $e) {
            $this->fail("$method $path ($where) has no route: ".get_class($e));
        }
    }

    /** The path of an address on this website ("/customer/orders/3"), or null for another website, a mail link or "#". */
    private function localPath(string $url): ?string
    {
        if ($url === '' || str_starts_with($url, '#') || str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:')) {
            return null;
        }

        $parts = parse_url($url);
        $host = parse_url(config('app.url'), PHP_URL_HOST);
        if (isset($parts['host']) && $parts['host'] !== $host) {
            return null;
        }

        return ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
    }

    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument();
        @$dom->loadHTML($html);

        return new DOMXPath($dom);
    }
}
