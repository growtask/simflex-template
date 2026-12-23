<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Blog\Layout\Components\Blog\Article\BlogAuthor\Layout as Author;
use Simflex\Blog\Layout\Components\Blog\Article\BlogControls\Layout as Controls;
use Simflex\Blog\Layout\Components\Blog\Article\BlogPager\Layout as Pager;
use Simflex\Blog\Layout\Components\Blog\Article\BlogRelated\Layout as Related;
use Simflex\Blog\Layout\Components\Blog\Article\BlogStatus\BlogStatusState;
use Simflex\Blog\Layout\Components\Blog\Article\BlogStatus\Layout as Status;
use Simflex\Blog\Layout\Components\Blog\Article\BlogTags\Layout as Tags;
use Simflex\Blog\Layout\Components\Blog\Fs\BlogFsArticle\Layout as FsArticle;
use Simflex\Blog\Layout\Components\Blog\Fs\BlogFsVideo\Layout as FsVideo;
use Simflex\Blog\Layout\Components\Blog\Panel\BlogActions\BlogAction;
use Simflex\Blog\Layout\Components\Blog\Panel\BlogActions\Layout as Actions;
use Simflex\Blog\Layout\Components\Blog\Panel\BlogFilter\BlogFilterType;
use Simflex\Blog\Layout\Components\Blog\Panel\BlogFilter\Layout as Filter;
use Simflex\Blog\Layout\Components\Blog\Panel\BlogPanel\Layout as Panel;
use Simflex\Core\Layout\Components\UI\Navigation\NavigationProgress\Layout as Progress;
use Simflex\Core\Layout\LayoutManager;

/**
 * Блоки статьи Blog, часть 9e: элементы страницы записи (Article, Panel, Fs)
 */
class BlogPageElementsTest extends Unit
{
    public function testEmptyDataGivesNoMarkup(): void
    {
        $this->assertSame('', Author::drawBlogAuthor());
        $this->assertSame('', Tags::drawBlogTags());
        $this->assertSame('', Related::drawBlogRelated());
        $this->assertSame('', Pager::drawBlogPager());
        $this->assertSame('', Filter::drawBlogFilter());
        $this->assertSame('', FsArticle::drawBlogFsArticle());
        $this->assertSame('', FsVideo::drawBlogFsVideo());
    }

    public function testAuthorAndTagsEscapeData(): void
    {
        $author = Author::drawBlogAuthor('<b>Анна</b>', socials: [['icon' => 'send', 'link' => '#', 'label' => 'Telegram']]);
        $this->assertStringContainsString('&lt;b&gt;Анна', $author);
        $this->assertStringContainsString('aria-label="Telegram"', $author);
        $tags = Tags::drawBlogTags([['text' => '<i>x</i>', 'link' => '/blog?tag=x']]);
        $this->assertStringContainsString('&lt;i&gt;x', $tags);
        $this->assertStringContainsString('href="/blog?tag=x"', $tags);
    }

    public function testPagerWithOneNeighbour(): void
    {
        $html = Pager::drawBlogPager(next: ['title' => 'Дальше', 'link' => '/blog/next']);
        $this->assertStringContainsString('rel="next"', $html);
        $this->assertStringNotContainsString('rel="prev"', $html);
    }

    public function testProgressTracksOnlyWhenAsked(): void
    {
        $this->assertStringContainsString('data-navigation-progress="#post"', Progress::drawNavigationProgress(target: '#post'));
        $static = Progress::drawNavigationProgress(40, fixed: false, track: false);
        $this->assertStringNotContainsString('data-navigation-progress', $static);
        $this->assertStringContainsString('aria-valuenow="40"', $static);
    }

    public function testStatusStates(): void
    {
        $this->assertStringNotContainsString('data-blog-status-retry', Status::drawBlogStatus());
        $this->assertStringContainsString('data-blog-status-retry', Status::drawBlogStatus(BlogStatusState::Error));
    }

    public function testSaveActionState(): void
    {
        $html = Actions::drawBlogAction(BlogAction::Save, saved: true);
        $this->assertStringContainsString('aria-pressed="true"', $html);
        $this->assertStringContainsString('btn-primary', $html);
        $this->assertStringContainsString('Сохранено', $html);
        $icon = Actions::drawBlogAction(BlogAction::Print, iconOnly: true);
        $this->assertStringContainsString('aria-label="Печать"', $icon);
    }

    public function testControlsAndPanelWithoutOptionalParts(): void
    {
        $controls = Controls::drawBlogControls(backLink: null);
        $this->assertStringNotContainsString('data-blog-action="back"', $controls);
        $this->assertStringNotContainsString('blog-controls__info', $controls);
        $panel = Panel::drawBlogPanel(backLink: '/blog', category: 'Гиды', categoryLink: '/blog?category=guides');
        $this->assertStringContainsString('href="/blog"', $panel);
        $this->assertStringContainsString('href="/blog?category=guides"', $panel);
    }

    public function testBackOnlyPanelLoadsActionsScript(): void
    {
        $used = new \ReflectionProperty(LayoutManager::class, 'usedLayouts');
        $used->setValue(null, []);
        Panel::drawBlogPanel(actions: []);
        $this->assertContains(Actions::class, $used->getValue());
    }

    public function testFilterModalMarksActive(): void
    {
        $html = Filter::drawBlogFilter([['text' => 'Все', 'count' => 10, 'active' => true], ['text' => 'Тип']], BlogFilterType::Modal);
        $this->assertStringContainsString('aria-pressed="true"', $html);
        $this->assertStringContainsString('#icon-chevron-m-right', $html);
    }
}
