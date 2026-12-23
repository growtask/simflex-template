<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Blog\Layout\Components\Blog\BlogComments\BlogCommentsItem\BlogCommentsItemType;
use Simflex\Blog\Layout\Components\Blog\BlogComments\BlogCommentsItem\Layout as Comment;
use Simflex\Blog\Layout\Components\Blog\BlogComments\BlogCommentsList\BlogCommentsListState;
use Simflex\Blog\Layout\Components\Blog\BlogComments\BlogCommentsList\Layout as Comments;

/**
 * Комментарии статьи Blog, часть 9f (Comments/comment, Comments/comments)
 */
class BlogCommentsTest extends Unit
{
    public function testCommentEscapesData(): void
    {
        $this->assertSame('', Comment::drawBlogCommentsItem());
        $html = Comment::drawBlogCommentsItem('<b>Анна</b>', "<i>x</i>\nвторая", type: BlogCommentsItemType::Nested, replyTo: '<u>');
        $this->assertStringContainsString('&lt;b&gt;Анна', $html);
        $this->assertStringContainsString('&lt;i&gt;x', $html);
        $this->assertStringContainsString('@&lt;u&gt;', $html);
        $this->assertStringContainsString('<br />', $html);
    }

    public function testTypesDecideActions(): void
    {
        $removed = Comment::drawBlogCommentsItem('Иван', 'секрет', '2 ч назад', BlogCommentsItemType::Removed);
        $this->assertStringNotContainsString('секрет', $removed);
        $this->assertStringNotContainsString('2 ч назад', $removed);
        $this->assertStringNotContainsString('data-blog-comment-like', $removed);

        $pending = Comment::drawBlogCommentsItem('Иван', 'текст', type: BlogCommentsItemType::Pending);
        $this->assertStringContainsString('data-blog-comment-like', $pending);
        $this->assertStringNotContainsString('data-blog-comment-reply', $pending);

        $own = Comment::drawBlogCommentsItem('Анна', 'текст', type: BlogCommentsItemType::Own);
        $this->assertStringContainsString('data-blog-comment-action="delete"', $own);
        $this->assertStringNotContainsString('data-blog-comment-action="report"', $own);
    }

    public function testThreadsCountAndOpenReply(): void
    {
        $html = Comments::drawBlogCommentsList([
            ['id' => 1, 'author' => 'Иван', 'text' => 'вопрос', 'replies' => [['id' => 2, 'author' => 'Магазин', 'text' => 'ответ']]],
        ], replying: 2, fields: ['csrf' => 'a"b']);
        $this->assertStringContainsString('blog-comment-type_reply', $html);
        $this->assertMatchesRegularExpression('~blog-comments__count[^>]*>\s*(<[^>]+>\s*)*2\s*<~', $html);
        $this->assertStringContainsString('data-blog-comment-reply-form', $html);
        $this->assertStringContainsString('name="parent" value="2"', $html);
        $this->assertStringContainsString('a&quot;b', $html);
    }

    public function testStates(): void
    {
        $this->assertStringContainsString('Комментариев пока нет', Comments::drawBlogCommentsList());
        $this->assertStringContainsString('icon-messages-circle', Comments::drawBlogCommentsList());
        $loading = Comments::drawBlogCommentsList(state: BlogCommentsListState::Loading);
        $this->assertStringContainsString('aria-busy="true"', $loading);
        $this->assertStringContainsString('data-blog-comment-retry', Comments::drawBlogCommentsList(state: BlogCommentsListState::Error));
    }
}
