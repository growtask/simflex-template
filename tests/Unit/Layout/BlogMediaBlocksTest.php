<?php

namespace Tests\Unit\Layout;

use Codeception\Test\Unit;
use Simflex\Blog\Layout\Components\Blog\Embed\BlogEmbed\BlogEmbedType;
use Simflex\Blog\Layout\Components\Blog\Embed\BlogEmbed\Layout as Embed;
use Simflex\Blog\Layout\Components\Blog\Embed\BlogIframe\Layout as Iframe;
use Simflex\Blog\Layout\Components\Blog\File\BlogFile\Layout as File;
use Simflex\Blog\Layout\Components\Blog\File\BlogFileCard\Layout as FileCard;
use Simflex\Blog\Layout\Components\Blog\Media\BlogAudio\Layout as Audio;
use Simflex\Blog\Layout\Components\Blog\Media\BlogGallery\BlogGalleryType;
use Simflex\Blog\Layout\Components\Blog\Media\BlogGallery\Layout as Gallery;
use Simflex\Blog\Layout\Components\Blog\Media\BlogImage\Layout as Image;
use Simflex\Blog\Layout\Components\Blog\Media\BlogVideo\Layout as Video;
use Simflex\Blog\Layout\Components\Blog\Media\BlogVideoPlayer\Layout as Player;

/**
 * Блоки статьи Blog, часть 9c: медиа, вставки и файлы
 */
class BlogMediaBlocksTest extends Unit
{
    public function testImageEscapesCaptionAndHasPlaceholder(): void
    {
        $html = Image::drawBlogImage('', 'Alt', '<b>Подпись</b>');
        $this->assertStringContainsString('blog-image__frame', $html);
        $this->assertStringContainsString('&lt;b&gt;Подпись&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('blog-image__caption', Image::drawBlogImage());
    }

    public function testGalleryTypes(): void
    {
        $this->assertSame('', Gallery::drawBlogGallery());
        $this->assertSame('', Gallery::drawBlogGallery([['src' => '']], BlogGalleryType::Compare));
        $cell = ['src' => '', 'alt' => 'a', 'caption' => 'Подпись'];
        $grid = Gallery::drawBlogGallery([$cell, $cell, $cell], BlogGalleryType::Grid3);
        $this->assertSame(3, substr_count($grid, 'blog-gallery__cell"'));
        $this->assertStringContainsString('blog-gallery-type_grid3', $grid);
        $compare = Gallery::drawBlogGallery([$cell, $cell], BlogGalleryType::Compare);
        $this->assertStringContainsString('role="slider"', $compare);
        $this->assertStringContainsString('aria-valuenow="50"', $compare);
        $this->assertStringContainsString('badge-dark', $compare);
        $slider = Gallery::drawBlogGallery([$cell, $cell, $cell], BlogGalleryType::Slider, 'Общая');
        $this->assertSame(3, substr_count($slider, 'data-blog-gallery-dot='));
        $this->assertStringContainsString('data-blog-gallery-left', $slider);
        $this->assertStringContainsString('Общая', $slider);
        $one = Gallery::drawBlogGallery([$cell], BlogGalleryType::Slider);
        $this->assertStringNotContainsString('data-blog-gallery-left', $one);
    }

    public function testVideoPlayerStatesAndActive(): void
    {
        $html = Player::drawBlogVideoPlayer('', '/v.mp4', 'Ролик');
        $this->assertStringContainsString('data-blog-video-play=""', $html);
        $this->assertStringContainsString('aria-label="Смотреть видео: Ролик"', $html);
        $this->assertStringContainsString('blog-video-player-grid_1-2', $html);
        $active = Player::drawBlogVideoPlayer('', '/v.mp4', 'Ролик', active: true);
        $this->assertStringContainsString('<video ', $active);
        $this->assertStringNotContainsString('Смотреть видео', $active);
        $this->assertStringContainsString('blog-video__caption', Video::drawBlogVideo('', '', 'Т', 'Подпись'));
    }

    public function testAudioNeedsSrc(): void
    {
        $this->assertSame('', Audio::drawBlogAudio());
        $html = Audio::drawBlogAudio('/a.mp3', 'Название', caption: 'Описание');
        $this->assertStringContainsString('data-sf-player', $html);
        $this->assertStringContainsString('blog-audio__caption', $html);
    }

    public function testEmbed(): void
    {
        $post = Embed::drawBlogEmbed(BlogEmbedType::Post, 'Simflex Shop', '@simflex', text: '<i>x</i>', views: '1.2K', likes: '128', link: '/p');
        $this->assertStringContainsString('blog-embed-type_post', $post);
        $this->assertStringContainsString('blog-meta__pill_views', $post);
        $this->assertStringContainsString('Открыть пост', $post);
        $this->assertStringContainsString('rel="noopener noreferrer"', $post);
        $this->assertStringNotContainsString('<i>', $post);
        $map = Embed::drawBlogEmbed(BlogEmbedType::Map, address: 'ул. Горького, 83', link: '/r');
        $this->assertStringContainsString('blog-embed__pin', $map);
        $this->assertStringContainsString('Маршрут', $map);
        $this->assertStringNotContainsString('blog-embed__link', Embed::drawBlogEmbed(BlogEmbedType::Map, address: 'a'));
    }

    public function testIframe(): void
    {
        $empty = Iframe::drawBlogIframe();
        $this->assertStringContainsString('blog-iframe__loader', $empty);
        $this->assertStringNotContainsString('<iframe', $empty);
        $html = Iframe::drawBlogIframe('https://example.com/w', 'Виджет', 'Описание');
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
        $this->assertSame('', File::drawBlogFile([['name' => '']]));
        $block = File::drawBlogFile([['name' => 'a.pdf', 'link' => '/a'], ['name' => 'b.pdf']], 'Описание');
        $this->assertSame(2, substr_count($block, 'blog-file-card '));
        $this->assertStringContainsString('blog-file__caption', $block);
    }
}
