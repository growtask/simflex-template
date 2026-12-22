<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Blog\Layout\Components\Blog\Highlight\BlogBackground\BlogBackgroundType;
use Simflex\Blog\Layout\Components\Blog\Highlight\BlogBackground\Layout as Background;
use Simflex\Blog\Layout\Components\Blog\Highlight\BlogCallout\BlogCalloutType;
use Simflex\Blog\Layout\Components\Blog\Highlight\BlogCallout\Layout as Callout;
use Simflex\Blog\Layout\Components\Blog\Highlight\BlogFacts\Layout as Facts;
use Simflex\Blog\Layout\Components\Blog\Highlight\BlogProsCons\Layout as ProsCons;
use Simflex\Blog\Layout\Components\Blog\Layout\BlogColumns\Layout as Columns;
use Simflex\Blog\Layout\Components\Blog\Layout\BlogLine\BlogLineTheme;
use Simflex\Blog\Layout\Components\Blog\Layout\BlogLine\Layout as Line;
use Simflex\Blog\Layout\Components\Blog\List\BlogChecklist\Layout as Checklist;
use Simflex\Blog\Layout\Components\Blog\List\BlogSteps\Layout as Steps;
use Simflex\Blog\Layout\Components\Blog\Table\BlogTable\Layout as Table;
use Simflex\Blog\Layout\Components\Blog\Text\BlogBody\BlogBodyType;
use Simflex\Blog\Layout\Components\Blog\Text\BlogBody\Layout as Body;
use Simflex\Blog\Layout\Components\Blog\Text\BlogCode\BlogCodeState;
use Simflex\Blog\Layout\Components\Blog\Text\BlogCode\Layout as Code;
use Simflex\Blog\Layout\Components\Blog\Text\BlogHeading\BlogHeadingType;
use Simflex\Blog\Layout\Components\Blog\Text\BlogHeading\Layout as Heading;
use Simflex\Blog\Layout\Components\Blog\Text\BlogQuote\BlogQuoteType;
use Simflex\Blog\Layout\Components\Blog\Text\BlogQuote\Layout as Quote;
use Simflex\Core\System\Container;

/**
 * Отрисовка блоков статьи Blog/Text, Highlight, List, Table и Layout
 */
class BlogArticleBlocksTest extends Unit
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

    public function testHeadingTagAndEscaping(): void
    {
        $this->assertSame('', Heading::drawBlogHeading(' '));
        $html = Heading::drawBlogHeading('A<b>', BlogHeadingType::H3, id: 'part-1');
        $this->assertStringContainsString('<h3 ', $html);
        $this->assertStringContainsString('id="part-1"', $html);
        $this->assertStringContainsString('A&lt;b&gt;', $html);
    }

    public function testBodyTypes(): void
    {
        $this->assertSame('', Body::drawBlogBody());
        $this->assertSame('', Body::drawBlogBody('x', type: BlogBodyType::List));
        $this->assertStringContainsString('<p ', Body::drawBlogBody('Текст <a href="#">ссылка</a>'));
        $this->assertStringContainsString('<a href="#">ссылка</a>', Body::drawBlogBody('Текст <a href="#">ссылка</a>'));
        $this->assertStringContainsString('<ul ', Body::drawBlogBody(items: ['a', 'b'], type: BlogBodyType::List));
        $this->assertStringContainsString('<ol ', Body::drawBlogBody(items: ['a'], type: BlogBodyType::ListNumb));
        $this->assertStringContainsString('<blockquote ', Body::drawBlogBody('q', type: BlogBodyType::Quote));
    }

    public function testQuoteTypes(): void
    {
        $this->assertSame('', Quote::drawBlogQuote());
        $author = Quote::drawBlogQuote('Текст', 'Анна', 'Редактор');
        $this->assertStringContainsString('blog-quote__author', $author);
        $this->assertStringContainsString('Редактор', $author);
        $pull = Quote::drawBlogQuote('Текст', 'Анна', 'Редактор', type: BlogQuoteType::Pull);
        $this->assertStringContainsString('blog-quote__mark', $pull);
        $this->assertStringContainsString('Анна, Редактор', $pull);
        $this->assertStringNotContainsString('blog-quote__author', Quote::drawBlogQuote('Текст'));
    }

    public function testBackgroundAndCode(): void
    {
        $this->assertSame('', Background::drawBlogBackground(''));
        $html = Background::drawBlogBackground("a<1\nb", BlogBackgroundType::Code);
        $this->assertStringContainsString('<span>2</span>', $html);
        $this->assertStringContainsString('a&lt;1', $html);
        $this->assertStringContainsString('blog-background__footnote', Background::drawBlogBackground('x', BlogBackgroundType::Footnote));

        $this->assertSame('', Code::drawBlogCode(''));
        $default = Code::drawBlogCode('echo 1;', 'php');
        $this->assertStringContainsString('data-blog-code-copy', $default);
        $this->assertStringContainsString('blog-code-state_default', $default);
        $this->assertStringContainsString('blog-code-state_copied', Code::drawBlogCode('echo 1;', 'php', BlogCodeState::Copied));
    }

    public function testCalloutStyles(): void
    {
        $this->assertSame('', Callout::drawBlogCallout());
        foreach (BlogCalloutType::cases() as $type) {
            $this->assertStringContainsString('blog-callout-type_' . $type->value, Callout::drawBlogCallout('T', 'x', $type));
        }
    }

    public function testFactsAndProsCons(): void
    {
        $this->assertSame('', Facts::drawBlogFacts([['label' => 'нет числа']]));
        $facts = array_fill(0, 6, ['value' => '1', 'label' => 'x']);
        $this->assertSame(4, substr_count(Facts::drawBlogFacts($facts), 'blog-facts__fact"'));

        $this->assertSame('', ProsCons::drawBlogProsCons());
        $html = ProsCons::drawBlogProsCons(['a<'], []);
        $this->assertStringContainsString('blog-proscons__column_pros', $html);
        $this->assertStringNotContainsString('blog-proscons__column_cons', $html);
        $this->assertStringContainsString('a&lt;', $html);
    }

    public function testChecklistAndSteps(): void
    {
        $this->assertSame('', Checklist::drawBlogChecklist());
        $html = Checklist::drawBlogChecklist([['text' => 'Один', 'checked' => true], 'Два']);
        $this->assertSame(2, substr_count($html, 'type="checkbox"'));
        $this->assertSame(1, substr_count($html, 'checked="checked"'));

        $this->assertSame('', Steps::drawBlogSteps());
        $steps = Steps::drawBlogSteps([['title' => 'A', 'text' => 'a'], ['title' => 'B']]);
        $this->assertSame(1, substr_count($steps, 'blog-steps__line'));
        $this->assertSame(2, substr_count($steps, 'blog-steps__step"'));
    }

    public function testTableColumnsLine(): void
    {
        $this->assertSame('', Table::drawBlogTable());
        $html = Table::drawBlogTable(['A'], [['<x>']], 'Опис');
        $this->assertStringContainsString('<th scope="col"', $html);
        $this->assertStringContainsString('&lt;x&gt;', $html);
        $this->assertStringContainsString('blog-table__description', $html);
        $this->assertStringContainsString('tabindex="0"', $html);
        $this->assertStringNotContainsString('tabindex', Table::drawBlogTable(['A'], [], scroll: false));

        $this->assertSame('', Columns::drawBlogColumns());
        $this->assertStringContainsString('blog-columns-count_2', Columns::drawBlogColumns([['title' => 'A']]));
        $three = Columns::drawBlogColumns(array_fill(0, 5, ['title' => 'A', 'text' => 'b']));
        $this->assertStringContainsString('blog-columns-count_3', $three);
        $this->assertSame(3, substr_count($three, 'blog-columns__column"'));

        $this->assertStringContainsString('blog-line-theme_dark', Line::drawBlogLine(BlogLineTheme::Dark));
    }
}
