<?php

namespace Tests\Support\Admin;

use Simflex\Core\Admin\Fields\FieldDateTime;
use Simflex\Core\Admin\Fields\FieldString;
use Simflex\Core\Admin\Fields\FieldTags;
use Simflex\Core\Admin\Fields\FieldVirtualTable;
use Simflex\Core\Admin\Table\FieldDefinition;
use Simflex\Core\Admin\Table\Presets\IdField;
use Simflex\Core\Admin\Table\Table;
use Simflex\Core\Http\Api\ApiException;

final class FieldsSection extends Table
{
    protected static string $model = FieldsRecord::class;

    public function __construct()
    {
        parent::__construct();
        $this->actionHandlers += [
            'vtGet' => ['method' => 'vtGet'],
            'vtAdd' => ['method' => 'vtAdd'],
            'vtEdit' => ['method' => 'vtEdit'],
            'vtDelete' => ['method' => 'vtDelete'],
        ];
    }

    public static function getFields(): array
    {
        return [
            new IdField(name: 'fields_id'),
            new FieldDefinition(name: 'name', class: FieldString::class, label: 'Название', width: '1'),
            new FieldDefinition(name: 'start', class: FieldDateTime::class, label: 'Начало', width: '200', filter: true),
            new FieldDefinition(name: 'tags', class: FieldTags::class, label: 'Теги'),
            new FieldDefinition(name: 'images', class: FieldVirtualTable::class, label: 'Фото'),
        ];
    }

    protected function initTable(): void
    {
        parent::initTable();
        $images = $this->getImages();
        $images->query = FieldsRow::findAdv()->select('row_id AS __id, path AS img')
            ->where(['fields_id' => $this->getFieldsId()])
            ->orderBy('row_id');
        $images->cols = [
            ['n' => '__id', 't' => '', 'l' => '', 'v' => '__NO_EDIT__', 'e' => ''],
            ['n' => 'img', 't' => 'image', 'l' => 'Фото', 'v' => '', 'e' => ''],
        ];
    }

    protected function vtGet(): never
    {
        $this->sendJson(fn() => [
            'total' => $this->getImages()->getCount(),
            'v' => $this->getImages()->getValue(),
        ]);
    }

    protected function vtAdd(): never
    {
        $this->sendJson(function (): array {
            if (!FieldsRow::insert(['fields_id' => $this->getFieldsId(), 'path' => $this->request->post('img')])) {
                throw new ApiException('Строка не добавлена', 500);
            }
            return [];
        });
    }

    protected function vtEdit(): never
    {
        $this->sendJson(function (): array {
            if (!FieldsRow::bulkUpdate(['path' => $this->request->post('img')], $this->getRowCondition())) {
                throw new ApiException('Строка не изменена', 500);
            }
            return [];
        });
    }

    protected function vtDelete(): never
    {
        $this->sendJson(function (): array {
            if (!FieldsRow::bulkDelete($this->getRowCondition())) {
                throw new ApiException('Строка не удалена', 500);
            }
            return [];
        });
    }

    private function getFieldsId(): int
    {
        return (int)$this->request->request('fields_id', 0);
    }

    private function getRowCondition(): array
    {
        return ['fields_id' => $this->getFieldsId(), 'row_id' => (int)$this->request->request('id', 0)];
    }

    private function getImages(): FieldVirtualTable
    {
        return $this->fields['images'];
    }
}
