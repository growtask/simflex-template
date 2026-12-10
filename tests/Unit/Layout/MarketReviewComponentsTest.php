<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Core\System\Container;
use Simflex\Core\System\Location;
use Simflex\Ecom\Layout\Components\Market\Questions\QuestionBlock\Layout as Summary;
use Simflex\Ecom\Layout\Components\Market\Questions\QuestionForm\Layout as QuestionForm;
use Simflex\Ecom\Layout\Components\Market\Questions\QuestionForm\QuestionFormState;
use Simflex\Ecom\Layout\Components\Market\Questions\QuestionItem\Layout as Question;
use Simflex\Ecom\Layout\Components\Market\Reviews\ReviewBlock\Layout as Block;
use Simflex\Ecom\Layout\Components\Market\Reviews\ReviewBlock\ReviewBlockContent;
use Simflex\Ecom\Layout\Components\Market\Reviews\ReviewBlock\ReviewBlockType;
use Simflex\Ecom\Layout\Components\Market\Reviews\ReviewForm\Layout as ReviewForm;
use Simflex\Ecom\Layout\Components\Market\Reviews\ReviewForm\ReviewFormState;
use Simflex\Ecom\Layout\Components\Market\Reviews\ReviewItem\Layout as Item;
use Simflex\Ecom\Layout\Components\Market\Reviews\ReviewItem\ReviewItemType;
use Simflex\Ecom\Layout\Components\Market\Reviews\ReviewProduct\Layout as Product;
use Simflex\Ecom\Layout\Components\Market\Reviews\ReviewProduct\ReviewProductType;
use Simflex\Ecom\Layout\Components\Market\Reviews\ReviewRating\Layout as Rating;
use Simflex\Ecom\Layout\Components\Market\Reviews\ReviewSort\Layout as Sort;
use Simflex\Ecom\Layout\Components\Market\Reviews\ReviewSort\ReviewSortType;

/**
 * Компоненты магазина, часть 6d плана дизайн-системы (Figma Market/Reviews, Questions)
 */
class MarketReviewComponentsTest extends Unit
{
    private mixed $configBackup;

    protected function _before(): void
    {
        $this->configBackup = Container::isSet('config') ? Container::get('config') : null;
        Container::set('config', (object)['theme' => 'default', 'devMode' => true]);
        Container::set('location', Location::Site);
    }

    protected function _after(): void
    {
        Container::set('config', $this->configBackup);
    }

    public function testRatingAndStars(): void
    {
        $html = Rating::drawReviewRating(4.9, [5 => 3, 4 => 1], 95);
        $this->assertStringContainsString('<b>4.9</b>', $html);
        $this->assertStringContainsString('width: 75%', $html);
        $this->assertStringContainsString('data-sf-review-all', $html);
        $empty = Rating::drawReviewRating();
        $this->assertStringContainsString('Станьте первым', $empty);
        $this->assertStringNotContainsString('data-sf-review-rate', $empty);
        $this->assertStringNotContainsString('data-sf-review-all', $empty);
        $this->assertStringContainsString('review-stars__half', Rating::drawStars(2.5));
        $this->assertStringContainsString('4/5', Rating::drawStarsInput(4));
    }

    public function testItem(): void
    {
        $photos = array_fill(0, 8, '/photo.png');
        $html = Item::drawReviewItem(7, 'Иван <Петров>', rating: 5, pros: '<b>', images: $photos, verified: true);
        $this->assertStringContainsString('data-sf-review="7"', $html);
        $this->assertStringContainsString('&lt;Петров&gt;', $html);
        $this->assertStringContainsString('+3', $html);
        $this->assertStringContainsString('data-sf-review-menu="report"', $html);
        $own = Item::drawReviewItem(7, 'Иван', own: true);
        $this->assertStringContainsString('Ваш отзыв', $own);
        $this->assertStringNotContainsString('data-sf-review-menu="report"', $own);
        $window = Item::drawReviewItem(7, 'Иван', images: $photos, type: ReviewItemType::Window);
        $this->assertSame(8, substr_count($window, 'data-sf-review-photo'));
        $this->assertStringNotContainsString('data-sf-review-vote', $window);
    }

    public function testProductFormsAndQuestion(): void
    {
        $this->assertStringNotContainsString('data-sf-product-cart', Product::drawReviewProduct(1, 'Товар'));
        $this->assertStringContainsString('data-sf-product-cart', Product::drawReviewProduct(1, 'Товар', price: 100));
        $linked = Product::drawReviewProduct(1, 'Товар', price: 100, type: ReviewProductType::Link);
        $this->assertStringContainsString('data-sf-product-action', $linked);
        $form = ReviewForm::drawReviewForm(state: ReviewFormState::Error, bonus: 50);
        $this->assertStringContainsString('Поставьте оценку', $form);
        $this->assertStringContainsString('name="photos[]"', $form);
        $this->assertStringContainsString('+50 бонусов', $form);
        $question = QuestionForm::drawQuestionForm(state: QuestionFormState::Error);
        $this->assertStringContainsString('Напишите вопрос', $question);
        $item = Question::drawQuestionItem(3, 'Иван', 'Есть?', answers: [['type' => 'x', 'text' => 'Да']]);
        $this->assertStringContainsString('Ответ магазина:', $item);
        $this->assertStringContainsString('data-sf-question-subscribe', $item);
        $this->assertStringNotContainsString('data-sf-review-all', Summary::drawQuestionBlock());
    }

    public function testBlockAndSort(): void
    {
        $block = Block::drawReviewBlock(items: ['<i>row</i>'], reviews: 2, images: ['/a.png']);
        $this->assertStringContainsString('<i>row</i>', $block);
        $this->assertStringContainsString('data-sf-review-filter="photo"', $block);
        $questions = Block::drawReviewBlock(content: ReviewBlockContent::Questions);
        $this->assertStringNotContainsString('data-sf-review-filter', $questions);
        $empty = Block::drawReviewBlock(items: ['<i>row</i>'], type: ReviewBlockType::Empty);
        $this->assertStringNotContainsString('<i>row</i>', $empty);
        $this->assertStringNotContainsString('data-sf-review-sort', $empty);
        $this->assertStringContainsString('data-sf-review-retry', Block::drawReviewBlock(type: ReviewBlockType::Error));
        $this->assertStringContainsString('data-modal="s"', Sort::drawReviewSort('new', ReviewSortType::Modal, 's'));
    }
}
