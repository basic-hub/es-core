<?php

namespace BasicHub\EsCore\HttpController\Admin;

trait RoleTrait
{
    protected function __search()
    {
        $where = [];

        empty($this->get['name']) or $where['name'] = ["%{$this->get['name']}%", 'like'];
        isset($this->get['status']) && $this->get['status'] !== '' && $where['status'] = $this->get['status'];

        return $this->_search($where);
    }

    final public function _options($return = false)
    {
        $options = $this->Model->order('sort', 'asc')->field(['id', 'name'])->where('status', 1)->all();
        $result = [];
        foreach ($options as $option) {
            $id = $option->getAttr('id');
            $name = $option->getAttr('name');
            $result[] = [
                'label' => "$id-$name",
                'value' => $id,
            ];
        }
        return $return ? $result : $this->success($result);
    }

    final public function _showAdmin($return = false)
    {
        $id = $this->get['id'];
        $Admin = model_admin('admin');
        $list = $Admin->getAdminByRid($id);
        return $return ? $list : $this->success($list);
    }
}
