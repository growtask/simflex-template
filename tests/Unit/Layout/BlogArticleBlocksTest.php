<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Blog\Layout\Components\Blog\BlogHighlight\BlogHighlightBackground\BlogHighlightBackgroundType;
use Simflex\Blog\Layout\Components\Blog\BlogHighlight\BlogHighlightBackground\Layout as Background;
use Simflex\Blog\Layout\Components\Blog\BlogHighlight\BlogHighlightCallout\BlogHighlightCalloutType;
use Simflex\Blog\Layout\Components\Blog\BlogHighlight\BlogHighlightCallout\Layout as Callout;
use Simflex\Blog\Layout\Components\Blog\BlogHighlight\BlogHighlightFacts\Layout as Facts;
use Simflex\Blog\Layout\Components\Blog\BlogHighlight\BlogHighlightProsCons\Layout as ProsCons;
use Simflex\Blog\Layout\Components\Blog\BlogLayout\BlogLayoutColumns\Layout as Columns;
use Simflex\Blog\Layout\Components\Blog\BlogLayout\BlogLayoutLine\BlogLayoutLineTheme;
use Simflex\Blog\Layout\Components\Blog\BlogLayout\BlogLayoutLine\Layout as Line;
use Simflex\Blog\Layout\Components\Blog\BlogList\BlogListChecklist\Layout as Checklist;
use Simflex\Blog\Layout\Components\Blog\BlogList\BlogListSteps\Layout as Steps;
use Simflex\Blog\Layout\Components\Blog\BlogTable\BlogTableMain\Layout as Table;
use Simflex\Blog\Layout\Components\Blog\BlogText\BlogTextBody\BlogTextBodyType;
use Simflex\Blog\Layout\Components\Blog\BlogText\BlogTextBody\Layout as Body;
use Simflex\Blog\Layout\Components\Blog\BlogText\BlogTextCode\BlogTextCodeState;
use Simflex\Blog\Layout\Components\Blog\BlogText\BlogTextCode\Layout as Code;
use Simflex\Blog\Layout\Components\Blog\BlogText\BlogTextHeading\BlogTextHeadingType;
use Simflex\Blog\Layout\Components\Blog\BlogText\BlogTextHeading\Layout as Heading;
use Simflex\Blog\Layout\Components\Blog\BlogText\BlogTextQuote\BlogTextQuoteType;
use Simflex\Blog\Layout\Components\Blog\BlogText\BlogTextQuote\Layout as Quote;
use Simflex\Core\System\Container;

/**
 * Отрисовка блоков статьи Blog/BlogText, Highlight, List, Table и Layout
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
        $this->assertSame('', Heading::drawBlogTextHeading(' '));
        $html = Heading::drawBlogTextHeading('A<b>', BlogTextHeadingType::H3, id: 'part-1');
        $this->assertStringContainsString('<h3 ', $html);
        $this->assertStringContainsString('id="part-1"', $html);
        $this->assertStringContainsString('A&lt;b&gt;', $html);
    }

    public function testBodyTypes(): void
    {
        $this->assertSame('', Body::drawBlogTextBody());
        $this->assertSame('', Body::drawBlogTextBody('x', type: BlogTextBodyType::List));
        $this->assertStringContainsString('<p ', Body::drawBlogTextBody('Текст <a href="#">ссылка</a>'));
        $this->assertStringContainsString('<a href="#">ссылка</a>', Body::drawBlogTextBody('Текст <a href="#">ссылка</a>'));
        $this->assertStringContainsString('<ul ', Body::drawBlogTextBody(items: ['a', 'b'], type: BlogTextBodyType::List));
        $this->assertStringContainsString('<ol ', Body::drawBlogTextBody(items: ['a'], type: BlogTextBodyType::ListNumb));
        $this->assertStringContainsString('<blockquote ', Body::drawBlogTextBody('q', type: BlogTextBodyType::Quote));
    }

    public function testQuoteTypes(): void
    {
        $this->assertSame('', Quote::drawBlogTextQuote());
        $author = Quote::drawBlogTextQuote('Текст', 'Анна', 'Редактор');
        $this->assertStringContainsString('blog-quote__author', $author);
        $this->assertStringContainsString('Редактор', $author);
        $pull = Quote::drawBlogTextQuote('Текст', 'Анна', 'Редактор', type: BlogTextQuoteType::Pull);
        $this->assertStringContainsString('blog-quote__mark', $pull);
        $this->assertStringContainsString('Анна, Редактор', $pull);
        $this->assertStringNotContainsString('blog-quote__author', Quote::drawBlogTextQuote('Текст'));
    }

    public function testBackgroundAndCode(): void
    {
        $this->assertSame('', Background::drawBlogHighlightBackground(''));
        $html = Background::drawBlogHighlightBackground("a<1\nb", BlogHighlightBackgroundType::Code);
        $this->assertStringContainsString('<span>2</span>', $html);
        $this->assertStringContainsString('a&lt;1', $html);
        $this->assertStringContainsString('blog-background__footnote', Background::drawBlogHighlightBackground('x', BlogHighlightBackgroundType::Footnote));

        $this->assertSame('', Code::drawBlogTextCode(''));
        $default = Code::drawBlogTextCode('echo 1;', 'php');
        $this->assertStringContainsString('data-blog-code-copy', $default);
        $this->assertStringContainsString('blog-code-state_default', $default);
        $this->assertStringContainsString('blog-code-state_copied', Code::drawBlogTextCode('echo 1;', 'php', BlogTextCodeState::Copied));
    }

    public function testCalloutStyles(): void
    {
        $this->assertSame('', Callout::drawBlogHighlightCallout());
        foreach (BlogHighlightCalloutType::cases() as $type) {
            $this->assertStringContainsString('blog-callout-type_' . $type->value, Callout::drawBlogHighlightCallout('T', 'x', $type));
        }
    }

    public function testFactsAndProsCons(): void
    {
        $this->assertSame('', Facts::drawBlogHighlightFacts([['label' => 'нет числа']]));
        $facts = array_fill(0, 6, ['value' => '1', 'label' => 'x']);
        $this->assertSame(4, substr_count(Facts::drawBlogHighlightFacts($facts), 'blog-facts__fact"'));

        $this->assertSame('', ProsCons::drawBlogHighlightProsCons());
        $html = ProsCons::drawBlogHighlightProsCons(['a<'], []);
        $this->assertStringContainsString('blog-proscons__column_pros', $html);
        $this->assertStringNotContainsString('blog-proscons__column_cons', $html);
        $this->assertStringContainsString('a&lt;', $html);
    }

    public function testChecklistAndSteps(): void
    {
        $this->assertSame('', Checklist::drawBlogListChecklist());
        $html = Checklist::drawBlogListChecklist([['text' => 'Один', 'checked' => true], 'Два']);
        $this->assertSame(2, substr_count($html, 'type="checkbox"'));
        $this->assertSame(1, substr_count($html, 'checked="checked"'));

        $this->assertSame('', Steps::drawBlogListSteps());
        $steps = Steps::drawBlogListSteps([['title' => 'A', 'text' => 'a'], ['title' => 'B']]);
        $this->assertSame(1, substr_count($steps, 'blog-steps__line'));
        $this->assertSame(2, substr_count($steps, 'blog-steps__step"'));
    }

    public function testTableColumnsLine(): void
    {
        $this->assertSame('', Table::drawBlogTableMain());
        $html = Table::drawBlogTableMain(['A'], [['<x>']], 'Опис');
        $this->assertStringContainsString('<th scope="col"', $html);
        $this->assertStringContainsString('&lt;x&gt;', $html);
        $this->assertStringContainsString('blog-table__description', $html);
        $this->assertStringContainsString('tabindex="0"', $html);
        $this->assertStringNotContainsString('tabindex', Table::drawBlogTableMain(['A'], [], scroll: false));

        $this->assertSame('', Columns::drawBlogLayoutColumns());
        $this->assertStringContainsString('blog-columns-count_2', Columns::drawBlogLayoutColumns([['title' => 'A']]));
        $three = Columns::drawBlogLayoutColumns(array_fill(0, 5, ['title' => 'A', 'text' => 'b']));
        $this->assertStringContainsString('blog-columns-count_3', $three);
        $this->assertSame(3, substr_count($three, 'blog-columns__column"'));

        $this->assertStringContainsString('blog-line-theme_dark', Line::drawBlogLayoutLine(BlogLayoutLineTheme::Dark));
    }
}
