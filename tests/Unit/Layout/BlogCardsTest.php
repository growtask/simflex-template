<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsArticle\BlogCardsArticleState;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsArticle\BlogCardsArticleType;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsArticle\Layout as Article;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsAuthor\Layout as Author;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsBadges\BlogCardsBadgesSize;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsBadges\Layout as Badges;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsCategory\BlogCardsCategoryType;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsCategory\Layout as Category;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsMain\BlogCardsMainState;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsMain\BlogCardsMainType;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsMain\Layout as CardMain;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsSmall\BlogCardsSmallType;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsSmall\Layout as Small;
use Simflex\Blog\Layout\Components\Blog\BlogCards\BlogCardsVideo\Layout as Video;
use Simflex\Blog\Layout\Components\Blog\BlogSearch\BlogSearchArticleCard\BlogSearchArticleCardState;
use Simflex\Blog\Layout\Components\Blog\BlogSearch\BlogSearchArticleCard\Layout as SearchArticle;
use Simflex\Blog\Layout\Components\Blog\BlogSearch\BlogSearchAuthorCard\Layout as SearchAuthor;
use Simflex\Blog\Layout\Components\Blog\BlogSearch\BlogSearchCategoryCard\Layout as SearchCategory;
use Simflex\Core\System\Container;

/**
 * Отрисовка Blog/BlogCards и Blog/BlogSearch (карточки блога и строки поиска)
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
        $this->assertSame('', Badges::drawBlogCardsBadges());
        $html = Badges::drawBlogCardsBadges(true, true, '24.10.2024', 'Кат<');
        // Размер default собран из UI/UIBadges/UIBadgesMain m, small остался своим
        $this->assertStringContainsString('badge-success badge-size_m blog-badges__item', $html);
        $this->assertStringContainsString('badge-secondary', $html);
        $this->assertStringContainsString('Кат&lt;', $html);
        $this->assertStringNotContainsString('Кат<', $html);
        $small = Badges::drawBlogCardsBadges(true, false, '', '', size: BlogCardsBadgesSize::Small);
        $this->assertStringContainsString('blog-badges__item_new', $small);
    }

    public function testMainCard(): void
    {
        $html = CardMain::drawBlogCardsMain('Заголовок <b>', '/blog/a', 'x.jpg', 'Описание', 'Категория', '24.10.2024', true, false, 'Анна Петрова', '', '5 мин', '1.2K', '128', true, type: BlogCardsMainType::Slider);
        $this->assertStringContainsString('blog-card-main-type_slider', $html);
        $this->assertStringContainsString('href="/blog/a"', $html);
        $this->assertStringContainsString('Заголовок &lt;b&gt;', $html);
        $this->assertStringContainsString('blog-card-main__play', $html);
        $this->assertStringContainsString('data-blog-save', $html);
        $this->assertStringContainsString('blog-meta-style_wrap', $html);
        $this->assertSame('', CardMain::drawBlogCardsMain(''));
    }

    public function testMainLoadingHasNoLink(): void
    {
        $html = CardMain::drawBlogCardsMain(state: BlogCardsMainState::Loading);
        $this->assertStringContainsString('aria-busy="true"', $html);
        $this->assertStringNotContainsString('<a ', $html);
    }

    public function testArticleAndVideo(): void
    {
        $page = Article::drawBlogCardsArticle('Статья', '/a', description: 'Текст', save: false, type: BlogCardsArticleType::Page);
        $this->assertStringContainsString('blog-card-article-type_page', $page);
        $this->assertStringContainsString('blog-card-article__line', $page);
        $this->assertStringNotContainsString('data-blog-save', $page);
        $wide = Article::drawBlogCardsArticle('Статья', type: BlogCardsArticleType::Wide, line: false);
        $this->assertStringContainsString('blog-card-article-type_wide', $wide);
        $this->assertStringNotContainsString('blog-card-article__line', $wide);
        $loading = Article::drawBlogCardsArticle(state: BlogCardsArticleState::Loading);
        $this->assertStringContainsString('blog-card-article-state_loading', $loading);

        $video = Video::drawBlogCardsVideo('Видео', '/v');
        $this->assertStringContainsString('blog-card-article__play', $video);
        $this->assertStringContainsString('Смотреть', $video);
    }

    public function testSmallSavesInMeta(): void
    {
        $html = Small::drawBlogCardsSmall('Малая', '/s', author: 'Иван Иванов', views: '10', type: BlogCardsSmallType::Related, saved: true);
        $this->assertStringContainsString('blog-card-small-type_related', $html);
        $this->assertStringContainsString('aria-pressed="true"', $html);
        $this->assertStringContainsString('blog-badges', Small::drawBlogCardsSmall('М', date: '1.1.2025'));
    }

    public function testAuthorAndCategory(): void
    {
        $author = Author::drawBlogCardsAuthor('Анна Петрова', '/a', 'Редактор', stats: ['1', '2', '3']);
        $this->assertStringContainsString('data-blog-follow', $author);
        $this->assertSame(2, substr_count($author, 'badge-size_m blog-card-author__stat'));
        $this->assertSame('', Author::drawBlogCardsAuthor(''));

        $main = Category::drawBlogCardsCategory('Доставка', '/c', '24 статьи', children: [['title' => 'Курьеры', 'link' => '/c/k'], 'Оплата']);
        $this->assertStringContainsString('href="/c/k"', $main);
        $this->assertStringContainsString('<span class="blog-card-category__child">Оплата', $main);
        $child = Category::drawBlogCardsCategory('Курьеры', '/k', '12', type: BlogCardsCategoryType::Child);
        $this->assertStringContainsString('blog-card-category-type_child', $child);
        $this->assertStringNotContainsString('blog-card-category__image', $child);
    }

    public function testSearchRowsHighlightAndDisable(): void
    {
        $html = SearchArticle::drawBlogSearchArticleCard('Тест статья <i>', '/a', '24 окт', match: 'тест');
        $this->assertStringContainsString('<mark class="blog-search-row__match">Тест</mark>', $html);
        $this->assertStringContainsString('&lt;i&gt;', $html);
        $this->assertStringContainsString('href="/a"', $html);

        $off = SearchArticle::drawBlogSearchArticleCard('Тест', '/a', state: BlogSearchArticleCardState::Disabled);
        $this->assertStringContainsString('aria-disabled="true"', $off);
        $this->assertStringNotContainsString('href=', $off);

        $this->assertStringContainsString('blog-search-row-row_category', SearchCategory::drawBlogSearchCategoryCard('Кат', '/c', '3 статьи'));
        $author = SearchAuthor::drawBlogSearchAuthorCard('Анна Петрова', '/a', '12 статей');
        $this->assertStringContainsString('blog-search-row-row_author', $author);
        $this->assertStringContainsString('АП', $author);
    }
}
