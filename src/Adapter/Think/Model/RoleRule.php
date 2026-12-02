<?php

declare(strict_types=1);

namespace Initearth\ThinkAuth\Adapter\Think\Model;

use think\Model;
use think\model\relation\HasOne;

/**
 * 角色与规则的关系。
 *
 * @property Rule|null $rule
 */
class RoleRule extends Model
{
    /** @var string */
    protected $name = 'auth_role_rule';

    // 表主键为 (rule_id, role_id) 复合主键，模型 getPk 只能表达单字段。
    // 本包仅用该模型做关联查询，请勿通过模型主键方法更新或删除单条记录。
    /** @var string */
    protected $pk = 'rule_id';

    public function rule(): HasOne
    {
        return $this->hasOne(Rule::class, 'id', 'rule_id');
    }

    /**
     * @deprecated 使用 rule()，下一主版本移除。
     */
    #[\Deprecated(message: '改用 rule()', since: '8.4')]
    public function rules(): HasOne
    {
        return $this->rule();
    }
}
