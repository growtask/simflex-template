<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Blog\Layout\Components\Blog\Comments\BlogComment\BlogCommentType;
use Simflex\Blog\Layout\Components\Blog\Comments\BlogComment\Layout as Comment;
use Simflex\Blog\Layout\Components\Blog\Comments\BlogComments\BlogCommentsState;
use Simflex\Blog\Layout\Components\Blog\Comments\BlogComments\Layout as Comments;

/**
 * Комментарии статьи Blog, часть 9f (Comments/comment, Comments/comments)
 */
class BlogCommentsTest extends Unit
{
    public function testCommentEscapesData(): void
    {
        $this->assertSame('', Comment::drawBlogComment());
        $html = Comment::drawBlogComment('<b>Анна</b>', "<i>x</i>\nвторая", type: BlogCommentType::Nested, replyTo: '<u>');
        $this->assertStringContainsString('&lt;b&gt;Анна', $html);
        $this->assertStringContainsString('&lt;i&gt;x', $html);
        $this->assertStringContainsString('@&lt;u&gt;', $html);
        $this->assertStringContainsString('<br />', $html);
    }

    public function testTypesDecideActions(): void
    {
        $removed = Comment::drawBlogComment('Иван', 'секрет', '2 ч назад', BlogCommentType::Removed);
        $this->assertStringNotContainsString('секрет', $removed);
        $this->assertStringNotContainsString('2 ч назад', $removed);
        $this->assertStringNotContainsString('data-blog-comment-like', $removed);

        $pending = Comment::drawBlogComment('Иван', 'текст', type: BlogCommentType::Pending);
        $this->assertStringContainsString('data-blog-comment-like', $pending);
        $this->assertStringNotContainsString('data-blog-comment-reply', $pending);

        $own = Comment::drawBlogComment('Анна', 'текст', type: BlogCommentType::Own);
        $this->assertStringContainsString('data-blog-comment-action="delete"', $own);
        $this->assertStringNotContainsString('data-blog-comment-action="report"', $own);
    }

    public function testThreadsCountAndOpenReply(): void
    {
        $html = Comments::drawBlogComments([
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
        $this->assertStringContainsString('Комментариев пока нет', Comments::drawBlogComments());
        $this->assertStringContainsString('icon-messages-circle', Comments::drawBlogComments());
        $loading = Comments::drawBlogComments(state: BlogCommentsState::Loading);
        $this->assertStringContainsString('aria-busy="true"', $loading);
        $this->assertStringContainsString('data-blog-comment-retry', Comments::drawBlogComments(state: BlogCommentsState::Error));
    }
}
