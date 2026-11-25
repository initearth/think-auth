<?php

declare(strict_types=1);

namespace Initearth\auth\model;

use think\Model;
use think\model\relation\HasOne;

/**
 * 角色与规则的关系
 */
class RoleRule extends Model
{
    protected $name = 'auth_role_rule';

    // 表主键为 (rule_id, role_id) 复合主键，模型 getPk 只能表达单字段。
    // 本包仅用该模型做关联查询，请勿通过模型主键方法更新或删除单条记录。
    protected $pk = 'rule_id';

    /**
     * 对应的规则
     */
    public function rule(): HasOne
    {
        return $this->hasOne(Rule::class, 'id', 'rule_id');
    }

    /**
     * 兼容旧关联名称
     */
    public function rules(): HasOne
    {
        return $this->rule();
    }
}