<?php
/**
 * Уровень меню: пункты Tab, пункты с подпунктами - UIDropdownTab. Активный пункт (текущая страница или раздел)
 * отмечается состоянием active компонента. Подпункты выводит сам UIDropdownTab, поэтому рекурсии нет.
 *
 * @var \App\Extensions\Menu\Menu $this
 * @var int $pid
 * @var int $lvl
 */

use Simflex\Core\Layout\Components\Common\CommonHeader\Layout as CommonHeader;

?>
<?= CommonHeader::drawNav(CommonHeader::getMenuItems($this->menu, $pid, (int)$this->params['max_level']), 'menu-' . $pid) ?>
