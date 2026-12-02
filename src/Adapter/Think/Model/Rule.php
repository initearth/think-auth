<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Adapter\Think\Model;

use think\Model;

/**
 * 权限规则。
 *
 * @property int    $id
 * @property string $condition
 * @property int    $status
 */
class Rule extends Model
{
    /** @var string */
    protected $name = 'auth_rule';

    /** @var string */
    protected $pk = 'id';

    public static function onAfterDelete(Model $rule): void
    {
        RoleRule::where('rule_id', $rule->getData('id'))->delete();
    }
}
