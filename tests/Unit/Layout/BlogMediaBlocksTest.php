<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Blog\Layout\Components\Blog\BlogEmbed\BlogEmbedMain\BlogEmbedMainType;
use Simflex\Blog\Layout\Components\Blog\BlogEmbed\BlogEmbedMain\Layout as Embed;
use Simflex\Blog\Layout\Components\Blog\BlogEmbed\BlogEmbedIframe\Layout as Iframe;
use Simflex\Blog\Layout\Components\Blog\BlogFile\BlogFileMain\Layout as File;
use Simflex\Blog\Layout\Components\Blog\BlogFile\BlogFileCard\Layout as FileCard;
use Simflex\Blog\Layout\Components\Blog\BlogMedia\BlogMediaAudio\Layout as Audio;
use Simflex\Blog\Layout\Components\Blog\BlogMedia\BlogMediaGallery\BlogMediaGalleryType;
use Simflex\Blog\Layout\Components\Blog\BlogMedia\BlogMediaGallery\Layout as Gallery;
use Simflex\Blog\Layout\Components\Blog\BlogMedia\BlogMediaImage\Layout as Image;
use Simflex\Blog\Layout\Components\Blog\BlogMedia\BlogMediaVideo\Layout as Video;
use Simflex\Blog\Layout\Components\Blog\BlogMedia\BlogMediaVideoPlayer\Layout as Player;

/**
 * Блоки статьи Blog, часть 9c: медиа, вставки и файлы
 */
class BlogMediaBlocksTest extends Unit
{
    public function testImageEscapesCaptionAndHasPlaceholder(): void
    {
        $html = Image::drawBlogMediaImage('', 'Alt', '<b>Подпись</b>');
        $this->assertStringContainsString('blog-image__frame', $html);
        $this->assertStringContainsString('&lt;b&gt;Подпись&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('blog-image__caption', Image::drawBlogMediaImage());
    }

    public function testGalleryTypes(): void
    {
        $this->assertSame('', Gallery::drawBlogMediaGallery());
        $this->assertSame('', Gallery::drawBlogMediaGallery([['src' => '']], BlogMediaGalleryType::Compare));
        $cell = ['src' => '', 'alt' => 'a', 'caption' => 'Подпись'];
        $grid = Gallery::drawBlogMediaGallery([$cell, $cell, $cell], BlogMediaGalleryType::Grid3);
        $this->assertSame(3, substr_count($grid, 'blog-gallery__cell"'));
        $this->assertStringContainsString('blog-gallery-type_grid3', $grid);
        $compare = Gallery::drawBlogMediaGallery([$cell, $cell], BlogMediaGalleryType::Compare);
        $this->assertStringContainsString('role="slider"', $compare);
        $this->assertStringContainsString('aria-valuenow="50"', $compare);
        $this->assertStringContainsString('badge-dark', $compare);
        $slider = Gallery::drawBlogMediaGallery([$cell, $cell, $cell], BlogMediaGalleryType::Slider, 'Общая');
        $this->assertSame(3, substr_count($slider, 'data-blog-gallery-dot='));
        $this->assertStringContainsString('data-blog-gallery-left', $slider);
        $this->assertStringContainsString('Общая', $slider);
        $one = Gallery::drawBlogMediaGallery([$cell], BlogMediaGalleryType::Slider);
        $this->assertStringNotContainsString('data-blog-gallery-left', $one);
    }

    public function testVideoPlayerStatesAndActive(): void
    {
        $html = Player::drawBlogMediaVideoPlayer('', '/v.mp4', 'Ролик');
        $this->assertStringContainsString('data-blog-video-play=""', $html);
        $this->assertStringContainsString('aria-label="Смотреть видео: Ролик"', $html);
        $this->assertStringContainsString('blog-video-player-grid_1-2', $html);
        $active = Player::drawBlogMediaVideoPlayer('', '/v.mp4', 'Ролик', active: true);
        $this->assertStringContainsString('<video ', $active);
        $this->assertStringNotContainsString('Смотреть видео', $active);
        $this->assertStringContainsString('blog-video__caption', Video::drawBlogMediaVideo('', '', 'Т', 'Подпись'));
    }

    public function testAudioNeedsSrc(): void
    {
        $this->assertSame('', Audio::drawBlogMediaAudio());
        $html = Audio::drawBlogMediaAudio('/a.mp3', 'Название', caption: 'Описание');
        $this->assertStringContainsString('data-sf-player', $html);
        $this->assertStringContainsString('blog-audio__caption', $html);
    }

    public function testEmbed(): void
    {
        $post = Embed::drawBlogEmbedMain(BlogEmbedMainType::Post, 'Simflex Shop', '@simflex', text: '<i>x</i>', views: '1.2K', likes: '128', link: '/p');
        $this->assertStringContainsString('blog-embed-type_post', $post);
        $this->assertStringContainsString('blog-meta__pill_views', $post);
        $this->assertStringContainsString('Открыть пост', $post);
        $this->assertStringContainsString('rel="noopener noreferrer"', $post);
        $this->assertStringNotContainsString('<i>', $post);
        $map = Embed::drawBlogEmbedMain(BlogEmbedMainType::Map, address: 'ул. Горького, 83', link: '/r');
        $this->assertStringContainsString('blog-embed__pin', $map);
        $this->assertStringContainsString('Маршрут', $map);
        $this->assertStringNotContainsString('blog-embed__link', Embed::drawBlogEmbedMain(BlogEmbedMainType::Map, address: 'a'));
    }

    public function testIframe(): void
    {
        $empty = Iframe::drawBlogEmbedIframe();
        $this->assertStringContainsString('blog-iframe__loader', $empty);
        $this->assertStringNotContainsString('<iframe', $empty);
        $html = Iframe::drawBlogEmbedIframe('https://example.com/w', 'Виджет', 'Описание');
        $this->assertStringContainsString('<iframe', $html);
        $this->assertStringContainsString('title="Виджет"', $html);
        $this->assertStringContainsString('sandbox="', $html);
    }

    public function testFiles(): void
    {
        $this->assertSame('', FileCard::drawBlogFileCard());
        $link = FileCard::drawBlogFileCard('a.pdf', '/f/a.pdf');
        $this->assertStringContainsString('<a ', $link);
        $this->assertStringContainsString(' download', $link);
        $this->assertStringContainsString('<div ', FileCard::drawBlogFileCard('a.pdf'));
        $this->assertSame('', File::drawBlogFileMain([['name' => '']]));
        $block = File::drawBlogFileMain([['name' => 'a.pdf', 'link' => '/a'], ['name' => 'b.pdf']], 'Описание');
        $this->assertSame(2, substr_count($block, 'blog-file-card '));
        $this->assertStringContainsString('blog-file__caption', $block);
    }
}
