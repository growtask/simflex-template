<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Blog\Layout\Components\Blog\BlogArticle\BlogArticleAuthor\Layout as Author;
use Simflex\Blog\Layout\Components\Blog\BlogArticle\BlogArticleControls\Layout as Controls;
use Simflex\Blog\Layout\Components\Blog\BlogArticle\BlogArticlePager\Layout as Pager;
use Simflex\Blog\Layout\Components\Blog\BlogArticle\BlogArticleRelated\Layout as Related;
use Simflex\Blog\Layout\Components\Blog\BlogArticle\BlogArticleStatus\BlogArticleStatusState;
use Simflex\Blog\Layout\Components\Blog\BlogArticle\BlogArticleStatus\Layout as Status;
use Simflex\Blog\Layout\Components\Blog\BlogArticle\BlogArticleTags\Layout as Tags;
use Simflex\Blog\Layout\Components\Blog\BlogFs\BlogFsArticle\Layout as FsArticle;
use Simflex\Blog\Layout\Components\Blog\BlogFs\BlogFsVideo\Layout as FsVideo;
use Simflex\Blog\Layout\Components\Blog\BlogPanel\BlogPanelActions\BlogPanelActionsType;
use Simflex\Blog\Layout\Components\Blog\BlogPanel\BlogPanelActions\Layout as Actions;
use Simflex\Blog\Layout\Components\Blog\BlogPanel\BlogPanelFilter\BlogPanelFilterType;
use Simflex\Blog\Layout\Components\Blog\BlogPanel\BlogPanelFilter\Layout as Filter;
use Simflex\Blog\Layout\Components\Blog\BlogPanel\BlogPanelMain\Layout as Panel;
use Simflex\Core\Layout\Components\UI\UINavigation\UINavigationProgress\Layout as Progress;
use Simflex\Core\Layout\LayoutManager;

/**
 * Блоки статьи Blog, часть 9e: элементы страницы записи (Article, Panel, Fs)
 */
class BlogPageElementsTest extends Unit
{
    public function testEmptyDataGivesNoMarkup(): void
    {
        $this->assertSame('', Author::drawBlogArticleAuthor());
        $this->assertSame('', Tags::drawBlogArticleTags());
        $this->assertSame('', Related::drawBlogArticleRelated());
        $this->assertSame('', Pager::drawBlogArticlePager());
        $this->assertSame('', Filter::drawBlogPanelFilter());
        $this->assertSame('', FsArticle::drawBlogFsArticle());
        $this->assertSame('', FsVideo::drawBlogFsVideo());
    }

    public function testAuthorAndTagsEscapeData(): void
    {
        $author = Author::drawBlogArticleAuthor('<b>Анна</b>', socials: [['icon' => 'send', 'link' => '#', 'label' => 'Telegram']]);
        $this->assertStringContainsString('&lt;b&gt;Анна', $author);
        $this->assertStringContainsString('aria-label="Telegram"', $author);
        $tags = Tags::drawBlogArticleTags([['text' => '<i>x</i>', 'link' => '/blog?tag=x']]);
        $this->assertStringContainsString('&lt;i&gt;x', $tags);
        $this->assertStringContainsString('href="/blog?tag=x"', $tags);
    }

    public function testPagerWithOneNeighbour(): void
    {
        $html = Pager::drawBlogArticlePager(next: ['title' => 'Дальше', 'link' => '/blog/next']);
        $this->assertStringContainsString('rel="next"', $html);
        $this->assertStringNotContainsString('rel="prev"', $html);
    }

    public function testProgressTracksOnlyWhenAsked(): void
    {
        $this->assertStringContainsString('data-navigation-progress="#post"', Progress::drawUINavigationProgress(target: '#post'));
        $static = Progress::drawUINavigationProgress(40, fixed: false, track: false);
        $this->assertStringNotContainsString('data-navigation-progress', $static);
        $this->assertStringContainsString('aria-valuenow="40"', $static);
    }

    public function testStatusStates(): void
    {
        $this->assertStringNotContainsString('data-blog-status-retry', Status::drawBlogArticleStatus());
        $this->assertStringContainsString('data-blog-status-retry', Status::drawBlogArticleStatus(BlogArticleStatusState::Error));
    }

    public function testSaveActionState(): void
    {
        $html = Actions::drawBlogPanelActions(BlogPanelActionsType::Save, saved: true);
        $this->assertStringContainsString('aria-pressed="true"', $html);
        $this->assertStringContainsString('btn-primary', $html);
        $this->assertStringContainsString('Сохранено', $html);
        $icon = Actions::drawBlogPanelActions(BlogPanelActionsType::Print, iconOnly: true);
        $this->assertStringContainsString('aria-label="Печать"', $icon);
    }

    public function testControlsAndPanelWithoutOptionalParts(): void
    {
        $controls = Controls::drawBlogArticleControls(backLink: null);
        $this->assertStringNotContainsString('data-blog-action="back"', $controls);
        $this->assertStringNotContainsString('blog-controls__info', $controls);
        $panel = Panel::drawBlogPanelMain(backLink: '/blog', category: 'Гиды', categoryLink: '/blog?category=guides');
        $this->assertStringContainsString('href="/blog"', $panel);
        $this->assertStringContainsString('href="/blog?category=guides"', $panel);
    }

    public function testBackOnlyPanelLoadsActionsScript(): void
    {
        $used = new \ReflectionProperty(LayoutManager::class, 'usedLayouts');
        $used->setValue(null, []);
        Panel::drawBlogPanelMain(actions: []);
        $this->assertContains(Actions::class, $used->getValue());
    }

    public function testFilterModalMarksActive(): void
    {
        $html = Filter::drawBlogPanelFilter([['text' => 'Все', 'count' => 10, 'active' => true], ['text' => 'Тип']], BlogPanelFilterType::Modal);
        $this->assertStringContainsString('aria-pressed="true"', $html);
        $this->assertStringContainsString('#icon-chevron-m-right', $html);
    }
}
