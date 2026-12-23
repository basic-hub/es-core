<?php

namespace BasicHub\EsCore\Model\Admin;

use EasySwoole\ORM\AbstractModel;
use BasicHub\EsCore\Common\Classes\Tree;
use BasicHub\EsCore\Model\BaseModelTrait;

/**
 * @mixin BaseModelTrait
 */
trait MenuModelTrait
{
    protected function setBaseTraitProtected()
    {
        $this->sort = ['sort' => 'asc', 'id' => 'desc'];
    }

    protected function setRedirectAttr($data, $alldata)
    {
        return $data ? '/' . ltrim($data, '/') : '';
    }

    /*protected function setComponentAttr($data, $alldata)
    {
        return ltrim($data, '/');
    }*/

    protected function setNameAttr($data, $alldata)
    {
        return ucfirst(ltrim($data, '/'));
    }

    // 如果是第一级路由，path必须以 / 开头
    protected function setPathAttr($data, $alldata)
    {
        $value = ltrim($data, '/');
        if (intval($alldata['pid']) === 0) {
            $value = '/' . $value;
        }
        return $value;
    }

    /**
     * 菜单树
     * @param array $where
     * @param array $options
     * @return array
     */
    public function getTree($where = [], array $options = [])
    {
        if ($where) {
            $this->where($where);
        }
        $data = $this->setOrder()->all();
        $Tree = new Tree($options + ['data' => $data]);
        return $Tree->treeData();
    }

    public function getHomePage($id)
    {
        $data = $this->where(['type' => [[0, 1], 'in']])->setOrder()->all();
        $Tree = new Tree(['data' => $data, 'filterIds' => $id]);
        return $Tree->getHomePage();
    }

    /**
     * 角色组权限码
     * @param array $role
     * @return array
     * @throws \EasySwoole\Mysqli\Exception\Exception
     * @throws \EasySwoole\ORM\Exception\Exception
     * @throws \Throwable
     */
    public function permCode($role): array
    {
        $where = ['permission' => ['', '<>']];

        // 非超管 && 限菜单权限，则需要根据 菜单id去查询。 chk_menu:0-无限制，1-权限校验
        if ( ! is_super($role['id']) && $role['chk_menu'] === 1) {
            $menuIds = is_array($role['menu']) ? $role['menu'] : explode(',', $role['menu']);
            if (empty($menuIds)) {
                return [];
            }

            $where['id'] = [$menuIds, 'in'];
        }
        $permission = $this->where($where)->column('permission');
        return is_array($permission) ? $permission : [];
    }
}
