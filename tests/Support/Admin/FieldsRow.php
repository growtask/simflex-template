<?php

namespace Tests\Support\Admin;

use Simflex\Core\System\ModelBase;

final class FieldsRow extends ModelBase
{
    protected static string $table = 'codecept_fields_row';
    protected static string $primaryKeyName = 'row_id';
}
