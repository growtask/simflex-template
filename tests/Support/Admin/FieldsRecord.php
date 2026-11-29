<?php

namespace Tests\Support\Admin;

use Simflex\Core\System\ModelBase;

final class FieldsRecord extends ModelBase
{
    protected static string $table = 'codecept_fields';
    protected static string $primaryKeyName = 'fields_id';
}
