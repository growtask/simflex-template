<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardArticle\BlogCardArticleState;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardArticle\BlogCardArticleType;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardArticle\Layout as Article;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardAuthor\Layout as Author;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardBadges\BlogCardBadgesSize;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardBadges\Layout as Badges;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardCategory\BlogCardCategoryType;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardCategory\Layout as Category;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardMain\BlogCardMainState;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardMain\BlogCardMainType;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardMain\Layout as CardMain;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardSmall\BlogCardSmallType;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardSmall\Layout as Small;
use Simflex\Blog\Layout\Components\Blog\Cards\BlogCardVideo\Layout as Video;
use Simflex\Blog\Layout\Components\Blog\Search\BlogSearchArticle\BlogSearchArticleState;
use Simflex\Blog\Layout\Components\Blog\Search\BlogSearchArticle\Layout as SearchArticle;
use Simflex\Blog\Layout\Components\Blog\Search\BlogSearchAuthor\Layout as SearchAuthor;
use Simflex\Blog\Layout\Components\Blog\Search\BlogSearchCategory\Layout as SearchCategory;
use Simflex\Core\System\Container;

/**
 * Отрисовка Blog/Cards и Blog/Search (карточки блога и строки поиска)
 */
class BlogCardsTest extends Unit
{
    private mixed $config = null;

    protected function _before(): void
    {
        $this->config = Container::get('config');
        Container::set('config', (object)['theme' => 'default']);
    }

    protected function _after(): void
    {
        Container::set('config', $this->config);
    }

    public function testBadgesEmptyAndFilled(): void
    {
        $this->assertSame('', Badges::drawBlogCardBadges());
        $html = Badges::drawBlogCardBadges(true, true, '24.10.2024', 'Кат<');
        // Размер default собран из UI/Badge m, small остался своим
        $this->assertStringContainsString('badge-success badge-size_m blog-badges__item', $html);
        $this->assertStringContainsString('badge-secondary', $html);
        $this->assertStringContainsString('Кат&lt;', $html);
        $this->assertStringNotContainsString('Кат<', $html);
        $small = Badges::drawBlogCardBadges(true, false, '', '', size: BlogCardBadgesSize::Small);
        $this->assertStringContainsString('blog-badges__item_new', $small);
    }

    public function testMainCard(): void
    {
        $html = CardMain::drawBlogCardMain('Заголовок <b>', '/blog/a', 'x.jpg', 'Описание', 'Категория', '24.10.2024', true, false, 'Анна Петрова', '', '5 мин', '1.2K', '128', true, type: BlogCardMainType::Slider);
        $this->assertStringContainsString('blog-card-main-type_slider', $html);
        $this->assertStringContainsString('href="/blog/a"', $html);
        $this->assertStringContainsString('Заголовок &lt;b&gt;', $html);
        $this->assertStringContainsString('blog-card-main__play', $html);
        $this->assertStringContainsString('data-blog-save', $html);
        $this->assertStringContainsString('blog-meta-style_wrap', $html);
        $this->assertSame('', CardMain::drawBlogCardMain(''));
    }

    public function testMainLoadingHasNoLink(): void
    {
        $html = CardMain::drawBlogCardMain(state: BlogCardMainState::Loading);
        $this->assertStringContainsString('aria-busy="true"', $html);
        $this->assertStringNotContainsString('<a ', $html);
    }

    public function testArticleAndVideo(): void
    {
        $page = Article::drawBlogCardArticle('Статья', '/a', description: 'Текст', save: false, type: BlogCardArticleType::Page);
        $this->assertStringContainsString('blog-card-article-type_page', $page);
        $this->assertStringContainsString('blog-card-article__line', $page);
        $this->assertStringNotContainsString('data-blog-save', $page);
        $wide = Article::drawBlogCardArticle('Статья', type: BlogCardArticleType::Wide, line: false);
        $this->assertStringContainsString('blog-card-article-type_wide', $wide);
        $this->assertStringNotContainsString('blog-card-article__line', $wide);
        $loading = Article::drawBlogCardArticle(state: BlogCardArticleState::Loading);
        $this->assertStringContainsString('blog-card-article-state_loading', $loading);

        $video = Video::drawBlogCardVideo('Видео', '/v');
        $this->assertStringContainsString('blog-card-article__play', $video);
        $this->assertStringContainsString('Смотреть', $video);
    }

    public function testSmallSavesInMeta(): void
    {
        $html = Small::drawBlogCardSmall('Малая', '/s', author: 'Иван Иванов', views: '10', type: BlogCardSmallType::Related, saved: true);
        $this->assertStringContainsString('blog-card-small-type_related', $html);
        $this->assertStringContainsString('aria-pressed="true"', $html);
        $this->assertStringContainsString('blog-badges', Small::drawBlogCardSmall('М', date: '1.1.2025'));
    }

    public function testAuthorAndCategory(): void
    {
        $author = Author::drawBlogCardAuthor('Анна Петрова', '/a', 'Редактор', stats: ['1', '2', '3']);
        $this->assertStringContainsString('data-blog-follow', $author);
        $this->assertSame(2, substr_count($author, 'badge-size_m blog-card-author__stat'));
        $this->assertSame('', Author::drawBlogCardAuthor(''));

        $main = Category::drawBlogCardCategory('Доставка', '/c', '24 статьи', children: [['title' => 'Курьеры', 'link' => '/c/k'], 'Оплата']);
        $this->assertStringContainsString('href="/c/k"', $main);
        $this->assertStringContainsString('<span class="blog-card-category__child">Оплата', $main);
        $child = Category::drawBlogCardCategory('Курьеры', '/k', '12', type: BlogCardCategoryType::Child);
        $this->assertStringContainsString('blog-card-category-type_child', $child);
        $this->assertStringNotContainsString('blog-card-category__image', $child);
    }

    public function testSearchRowsHighlightAndDisable(): void
    {
        $html = SearchArticle::drawBlogSearchArticle('Тест статья <i>', '/a', '24 окт', match: 'тест');
        $this->assertStringContainsString('<mark class="blog-search-row__match">Тест</mark>', $html);
        $this->assertStringContainsString('&lt;i&gt;', $html);
        $this->assertStringContainsString('href="/a"', $html);

        $off = SearchArticle::drawBlogSearchArticle('Тест', '/a', state: BlogSearchArticleState::Disabled);
        $this->assertStringContainsString('aria-disabled="true"', $off);
        $this->assertStringNotContainsString('href=', $off);

        $this->assertStringContainsString('blog-search-row-row_category', SearchCategory::drawBlogSearchCategory('Кат', '/c', '3 статьи'));
        $author = SearchAuthor::drawBlogSearchAuthor('Анна Петрова', '/a', '12 статей');
        $this->assertStringContainsString('blog-search-row-row_author', $author);
        $this->assertStringContainsString('АП', $author);
    }
}
