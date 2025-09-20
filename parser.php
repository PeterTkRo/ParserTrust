<?php
require 'boot.php';

use Symfony\Component\DomCrawler\Crawler;

try {
    match (true) {
        $_ENV['URL_TYPE'] == "file" => $urls = file($_ENV['URL_LIST'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
        $_ENV['URL_TYPE'] == "google-docs" => $urls = getDataFromGoogle($_ENV['URL_LIST']),
    };
} catch (Exception $e) {
    error_log("Bad initiation please check for correctness Url Source. Source:"
        . $_ENV['URL_LIST'] . PHP_EOL, 3, "parser_error.log");
    exit(1);
}

if (count($urls) == 0) {
    error_log("Bad initiation please check for correctness Url Source. Source:"
        . $_ENV['URL_LIST'] . PHP_EOL, 3, "parser_error.log");
    exit(1);
}

foreach ($urls as $url) {
    if (!preg_match('~^https://www\.trustpilot\.com/review/[^/]+$~', $url)) {
        error_log("Skip not trustpilot url - $url" . PHP_EOL, 3, "parser.log");
        continue;
    }
    try {
        echo "Parse: $url\n";
        error_log("Start parse $url" . PHP_EOL, 3, "parser.log");

        // Find or create page
        $page = Page::query()->firstOrCreate(['url' => $url]);

        // set latest review date
        $latestReviewDate = $page->last_review_time;

        // set parameters for pagination
        $nextPageExists = false;
        $currentPage = 1;

        // set parameter for only new
        $thisIsOld = false;

        // do first page then in end check if exists more
        do {
            // Prepare page
            $html = fetchHtml($url);
            if (!$html) {
                error_log("Skip bad url - $url" . PHP_EOL, 3, "parser.log");
                continue;
            }

            $crawler = new Crawler($html);
            $reviewsBlock = $crawler->filter('div[data-reviews-list-start]');
            $reviews = $reviewsBlock->filter('article');

            if ($reviews->count() === 0) {
                error_log("Not found review on $url" . PHP_EOL, 3, "parser_error.log");
                unset($crawler, $html, $reviews);
                gc_collect_cycles();
                continue;
            }

            // counter for not found params
            $reviewNumber = 1;

            // start review parsing
            $reviews->each(function (Crawler $node) use (&$reviewNumber, &$latestReviewDate, &$thisIsOld, $page) {

                // get review date at UTC+00:00
                $reviewDateRaw = $node->filter('time[data-service-review-date-time-ago]')
                    ->first()->attr('datetime');
                $reviewDate = date("Y-m-d H:i:s", strtotime($reviewDateRaw));

                // compare last review date on page with exists and calculate lat date for page
                if ($page->last_review_time >= $reviewDate) {
                    // set true for param to prevent parsing existed reviews
                    $thisIsOld = true;
                    return false;
                } else {
                    $latestReviewDate = max($reviewDate, $latestReviewDate);
                }

                // get user_id from user link or create artificial
                $userUrl = $node->filter('a[data-consumer-profile-link]')->first()->attr('href');
                if ($userUrl) {
                    $path = parse_url($userUrl, PHP_URL_PATH);
                    $segments = explode('/', trim($path, '/'));
                    $userId = end($segments);
                } else {
                    $userId = $page->url . 'id' . $reviewNumber;
                    error_log("Not found user_id set $userId" . PHP_EOL, 3, "parser.log");
                }

                // Find or create new author by it id
                $author = Author::query()->firstOrNew(["user_id" => $userId]);

                // if new author parse name and country
                if (!$author->id) {
                    // get author name
                    $author->name = $node->filter('span[data-consumer-name-typography]')->first()->text();

                    // get author country
                    $author->country = $node->filter('span[data-consumer-country-typography]')->first()->text();
                }
                // download\re-download user avatar
                if ($node->filter('img[data-consumer-avatar-image]')->count() !== 0) {
                    $avatarUrl = $node->filter('img[data-consumer-avatar-image]')->first()->attr('src');
                }
                if (isset($avatarUrl)) {
                    $author->avatar = saveAvatar($avatarUrl, $userId);
                } else {
                    $author->avatar = null;
                }

                // get author reviews count
                $author->reviews_count = (int)strtok($node->filter('span[data-consumer-reviews-count-typography]')
                    ->first()->text(), ' ');

                // Create\Update Author
                $author->save();

                // Get review for author in current page or create new
                $review = Review::query()->firstOrNew(["author_id" => $author->id, "page_id" => $page->id]);

                // if review does not exist parse review
                if (!$review->id) {
                    // set review date
                    $review->review_date = $reviewDate;

                    // get review rating
                    $review->stars = $node->filter('div[data-service-review-rating]')
                        ->first()->attr('data-service-review-rating');

                    // get review title
                    $review->title = ($node->filter('a[data-review-title-typography]')->first()->text());

                    // get review
                    if ($node->filter('p[data-service-review-text-typography]')->count() !== 0) {
                        $review->review = $node->filter('p[data-service-review-text-typography]')->first()->text();
                    }

                    // get experience date
                    $experienceDateRaw = $node->filter('div[data-testid="review-badge-date"]')->first()->text();
                    $review->experience_date = date("Y-m-d", strtotime($experienceDateRaw));

                    // save review
                    $review->save();
                }

                // increment counter
                $reviewNumber++;
            });

            // check for next page
            $nextPageButtonDisabled = (bool)$crawler->filter('a[data-pagination-button-next-link]')
                ->first()->attr('aria-disabled');
            $nextPageExists = !$nextPageButtonDisabled;

            // if new page exists change current url
            if ($nextPageExists) {
                $url = explode('?', $url, 2)[0] . '?page=' . ++$currentPage;
            }

            // clear data
            unset($crawler, $html, $reviews);
            gc_collect_cycles();

            // Memory tracking
            $used = round(memory_get_usage(true) / 1024 / 1024, 2);
            if ($used > 800) {
                error_log("You used more than 800MB! Used: {$used}MB" . PHP_EOL,
                    3, "parser_error.log");
            }
            error_log("Page $url parsed, memory: {$used}MB" . PHP_EOL, 3, "parser.log");

        } while ($nextPageExists === true && !$thisIsOld); // Repeat if next page exists and last reviews are not old

        // renew last review date in page
        $page->last_review_time = $latestReviewDate;
        $page->save();
    } catch (Exception $exception) {
        error_log("Get Exception message " . $exception->getMessage() . ", in page - " . $url . PHP_EOL,
            3, "parser_error.log");
    }
}